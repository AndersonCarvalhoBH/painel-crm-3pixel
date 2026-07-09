<?php

class WhmService {
    private $baseUrl;
    private $apiUser;
    private $apiToken;

    public function __construct($baseUrl, $apiUser, $apiToken) {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiUser = $apiUser;
        $this->apiToken = $apiToken;
    }

    public function suspendAccount($accountRef, $reason = '') {
        return $this->call('suspendacct', [
            'user' => $accountRef,
            'reason' => $reason
        ]);
    }

    public function unsuspendAccount($accountRef) {
        return $this->call('unsuspendacct', [
            'user' => $accountRef
        ]);
    }

    public function listAccounts($search = null) {
        $params = [];
        if ($search !== null && $search !== '') {
            $params['search'] = $search;
            $params['searchtype'] = 'user';
        }
        return $this->call('listaccts', $params);
    }

    public function listPackages() {
        return $this->call('listpkgs');
    }

    public function createAccount($params) {
        // Parâmetros obrigatórios: username, domain, password, plan
        // Parâmetros opcionais: contactemail, cpmod, maxftp, maxsql, maxpop, maxlst, maxsub, maxpark, maxaddon, bwlimit, hasshell, etc.
        return $this->call('createacct', $params);
    }

    public function getAccountLimits() {
        // Retorna informações sobre limites de contas cPanel
        return $this->call('getaccountlimits');
    }

    public function getAccountInfo($username) {
        return $this->call('accountsummary', ['user' => $username]);
    }

    /**
     * Termina (deleta) permanentemente uma conta cPanel via WHM.
     * Usa o endpoint removeacct da WHM API.
     * @param string $accountRef - username da conta WHM
     * @param bool $keepDns - opcional: manter zona DNS após remoção
     * @return array
     */
    public function terminateAccount($accountRef, $keepDns = false) {
        return $this->call('removeacct', [
            'user'    => $accountRef,
            'keepdns' => $keepDns ? 1 : 0
        ]);
    }

    private function call($function, $params = []) {
        if ($this->baseUrl === '' || $this->apiUser === '' || $this->apiToken === '') {
            return ['success' => false, 'error' => 'WHM config incompleta'];
        }

        $query = http_build_query(array_merge(['api.version' => 1], $params));
        $url = $this->baseUrl . '/json-api/' . $function . '?' . $query;

        $attempts = 3;
        $delays = [0, 200000, 500000];
        $lastError = null;
        $lastData = null;

        $lastHttpCode = null;
        $lastRaw = null;
        for ($i = 0; $i < $attempts; $i++) {
            if ($i > 0) {
                usleep($delays[$i] ?? 800000);
            }

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: whm ' . $this->apiUser . ':' . $this->apiToken
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            $lastHttpCode = $httpCode;
            $lastRaw = $response;

            if ($error) {
                $lastError = $error;
                $this->log('error', 'WHM request error', [
                    'function' => $function,
                    'attempt' => $i + 1,
                    'error' => $error
                ]);
                continue;
            }

            $data = json_decode($response, true);
            $lastData = $data;

            if ($httpCode >= 200 && $httpCode < 300) {
                $this->log('info', 'WHM request success', [
                    'function' => $function,
                    'attempt' => $i + 1,
                    'http_code' => $httpCode
                ]);
                return ['success' => true, 'data' => $data, 'http_code' => $httpCode];
            }

            $lastError = $data['metadata']['reason'] ?? $response;
            $this->log('warning', 'WHM request failed', [
                'function' => $function,
                'attempt' => $i + 1,
                'http_code' => $httpCode,
                'error' => $lastError
            ]);

            if ($httpCode >= 500 || $httpCode === 0) {
                continue;
            }

            break;
        }

        return [
            'success' => false,
            'error' => $lastError ?? 'Erro desconhecido',
            'data' => $lastData,
            'http_code' => $lastHttpCode,
            'raw' => $lastRaw
        ];
    }

    private function log($level, $message, $context = []) {
        $payload = [
            'level' => $level,
            'message' => $message,
            'context' => $context
        ];
        error_log('[WHM] ' . json_encode($payload));
    }
}

?>
