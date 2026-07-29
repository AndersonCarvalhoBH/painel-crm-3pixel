<?php
// classes/GoogleMeetService.php
require_once __DIR__ . '/../vendor/autoload.php';

class GoogleMeetService {
    private $client;
    private $pdo;
    private $userId;

    public function __construct($pdo, $userId) {
        $this->pdo = $pdo;
        $this->userId = $userId;
        
        // Load config
        $config = require __DIR__ . '/../config/config.php';
        $googleConfig = $config['google'] ?? [];

        $this->client = new Google\Client();
        
        $clientId = $googleConfig['client_id'] ?? '';
        $clientSecret = $googleConfig['client_secret'] ?? '';

        // Discard .env value if it's invalid (e.g. email)
        if (filter_var($clientId, FILTER_VALIDATE_EMAIL)) {
            $clientId = '';
            $clientSecret = '';
        }

        // Fallback to database if empty in .env/config
        if (empty($clientId) || empty($clientSecret)) {
            $stmt = $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key = 'google_creds'");
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $dbCreds = json_decode($row['setting_value'], true);
                if ($dbCreds) {
                    $dbClientId = $dbCreds['client_id'] ?? '';
                    // Only load if the database Client ID is not an email
                    if (!empty($dbClientId) && !filter_var($dbClientId, FILTER_VALIDATE_EMAIL)) {
                        $clientId = $dbClientId;
                        $clientSecret = !empty($dbCreds['client_secret']) ? $dbCreds['client_secret'] : $clientSecret;
                    }
                }
            }
        }

        $this->client->setClientId($clientId);
        $this->client->setClientSecret($clientSecret);
        $this->client->setRedirectUri($googleConfig['redirect_uri'] ?? '');
        
        // Scopes needed for Calendar and Meet
        $this->client->addScope(Google\Service\Calendar::CALENDAR);
        $this->client->setAccessType('offline');
        $this->client->setPrompt('select_account consent');

        $this->loadToken();
    }

    /**
     * Loads the token from the database and refreshes it if necessary.
     */
    private function loadToken() {
        $stmt = $this->pdo->prepare("SELECT * FROM google_auth_tokens WHERE user_id = ?");
        $stmt->execute([$this->userId]);
        $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($tokenData) {
            $accessToken = json_decode($tokenData['access_token'], true);
            $this->client->setAccessToken($accessToken);

            if ($this->client->isAccessTokenExpired()) {
                if ($tokenData['refresh_token']) {
                    $newToken = $this->client->fetchAccessTokenWithRefreshToken($tokenData['refresh_token']);
                    if (!isset($newToken['error'])) {
                        $this->saveToken($newToken);
                    }
                }
            }
        }
    }

    /**
     * Saves or updates the token in the database.
     */
    public function saveToken($token) {
        $refreshToken = $token['refresh_token'] ?? null;
        $accessTokenJson = json_encode($token);
        $expiresIn = $token['expires_in'] ?? null;

        // Note: Using a standard REPLACE INTO or INSERT ... ON DUPLICATE KEY
        $stmt = $this->pdo->prepare("
            INSERT INTO google_auth_tokens (user_id, access_token, refresh_token, expires_in, updated_at) 
            VALUES (:uid, :at, :rt, :exp, NOW())
            ON DUPLICATE KEY UPDATE 
            access_token = VALUES(access_token),
            refresh_token = COALESCE(VALUES(refresh_token), refresh_token),
            expires_in = VALUES(expires_in),
            updated_at = NOW()
        ");
        
        $stmt->execute([
            ':uid' => $this->userId,
            ':at' => $accessTokenJson,
            ':rt' => $refreshToken,
            ':exp' => $expiresIn
        ]);
    }

    /**
     * Returns the URL to redirect the user to for authentication.
     */
    public function getAuthUrl() {
        return $this->client->createAuthUrl();
    }

    /**
     * Authenticates with the code received from Google.
     */
    public function authenticate($code) {
        $token = $this->client->fetchAccessTokenWithAuthCode($code);
        if (isset($token['error'])) {
            throw new Exception("Falha na autenticação: " . ($token['error_description'] ?? $token['error']));
        }
        $this->saveToken($token);
        return $token;
    }

    /**
     * Checks if the service is connected and the token is valid.
     */
    public function isConnected() {
        $token = $this->client->getAccessToken();
        return $token && !$this->client->isAccessTokenExpired();
    }

    /**
     * Creates a Google Meet meeting.
     * @param array $data ['title', 'description', 'start_time', 'end_time', 'email']
     */
    public function createMeeting($data) {
        if (!$this->isConnected()) {
            throw new Exception("Agenda Google não conectada ou token expirado.");
        }

        $service = new Google\Service\Calendar($this->client);

        $event = new Google\Service\Calendar\Event([
            'summary' => $data['title'],
            'description' => ($data['description'] ?? '') . "\n\nAgendado via CRM 3 Pixel",
            'start' => [
                'dateTime' => date('c', strtotime($data['start_time'])), 
                'timeZone' => 'America/Sao_Paulo',
            ],
            'end' => [
                'dateTime' => date('c', strtotime($data['end_time'])),
                'timeZone' => 'America/Sao_Paulo',
            ],
            'conferenceData' => [
                'createRequest' => [
                    'requestId' => uniqid(),
                    'conferenceSolutionKey' => ['type' => 'hangoutsMeet']
                ]
            ],
            'attendees' => !empty($data['email']) ? [['email' => $data['email']]] : [],
        ]);

        $optParams = ['conferenceDataVersion' => 1];
        $event = $service->events->insert('primary', $event, $optParams);

        if (!$event->hangoutLink) {
            // Tentativa de buscar novamente o link caso não venha de imediato (raro)
            $event = $service->events->get('primary', $event->id);
        }

        return [
            'event_id' => $event->id,
            'meet_link' => $event->hangoutLink,
            'html_link' => $event->htmlLink,
            'status' => $event->status
        ];
    }

    /**
     * Retorna os intervalos ocupados (busy) do calendário primário no período informado.
     * @param string $startTime formato aceito por strtotime
     * @param string $endTime formato aceito por strtotime
     * @return array lista de ['start' => ISO8601, 'end' => ISO8601]
     */
    public function getBusyTimes($startTime, $endTime) {
        if (!$this->isConnected()) {
            throw new Exception("Agenda Google não conectada ou token expirado.");
        }

        $service = new Google\Service\Calendar($this->client);
        $query = new Google\Service\Calendar\FreeBusyRequest([
            'timeMin' => date('c', strtotime($startTime)),
            'timeMax' => date('c', strtotime($endTime)),
            'items' => [['id' => 'primary']],
        ]);

        $response = $service->freebusy->query($query);
        $calendars = $response->getCalendars();
        $busy = $calendars['primary']->getBusy() ?? [];

        $result = [];
        foreach ($busy as $period) {
            $result[] = ['start' => $period->getStart(), 'end' => $period->getEnd()];
        }
        return $result;
    }

    /**
     * Deletes a Google Calendar event.
     * @param string $eventId
     */
    public function deleteMeeting($eventId) {
        if (!$this->isConnected()) return false;
        $service = new Google\Service\Calendar($this->client);
        try {
            $service->events->delete('primary', $eventId);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}
