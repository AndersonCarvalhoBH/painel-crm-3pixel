<?php

class ClientService {
    private $pdo;
    private $asaasApiKey;
    private $asaasBaseUrl;
    private $asaasEnv;

    public function __construct($pdo, $config = []) {
        $this->pdo = $pdo;
        $this->asaasApiKey = $config['asaas']['api_key'] ?? '';
        $this->asaasEnv = strtolower($config['asaas']['env'] ?? 'production');
        $this->asaasBaseUrl = $config['asaas']['base_url'] ?? ($this->asaasEnv === 'production'
            ? 'https://www.asaas.com/api/v3'
            : 'https://sandbox.asaas.com/api/v3');
    }

    /**
     * Create a new client (System + Asaas + User)
     */
    public function createClient($data) {
        // Validate required fields
        $required = ['name', 'cpfCnpj', 'email', 'mobilePhone'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception("Campo obrigatório: $field");
            }
        }

        // Validate CPF/CNPJ
        $personType = $data['personType'] ?? 'FISICA';
        if ($personType === 'FISICA') {
            if (!$this->validarCPF($data['cpfCnpj'])) {
                throw new Exception('CPF inválido');
            }
        } else {
            if (!$this->validarCNPJ($data['cpfCnpj'])) {
                throw new Exception('CNPJ inválido');
            }
        }

        // Check if exists
        try {
            if ($this->existsByCpfCnpj($data['cpfCnpj'])) {
                throw new Exception('CPF/CNPJ já cadastrado');
            }
            if ($this->existsByEmail($data['email'])) {
                throw new Exception('E-mail já cadastrado');
            }
            if ($this->userExistsByEmail($data['email'])) {
                throw new Exception('E-mail já cadastrado como usuário');
            }
        } catch (Exception $e) {
            throw $e;
        }

        // 1. Create on Asaas
        $asaasId = null;
        if (!empty($this->asaasApiKey)) {
            try {
                $asaasId = $this->createAsaasCustomer($data);
            } catch (Exception $e) {
                // Log error but continue? No, Asaas creation is critical for consistency usually.
                // But in original code, it returns 400 if Asaas fails.
                throw $e;
            }
        }

        try {
            $this->pdo->beginTransaction();

            // 2. Create System User (Login)
            $defaultPassword = $data['password'] ?? preg_replace('/[^0-9]/', '', $data['cpfCnpj']);
            $hashedPassword = password_hash($defaultPassword, PASSWORD_DEFAULT);
            $userId = $this->createUser($data['name'], $data['email'], $hashedPassword, 'client');

            // 3. Create Client Record
            $clientId = $this->createClientRecord($data, $userId, $asaasId);

            // 4. Create Client User (Sub-user logic, often same as primary)
            $primaryUserId = $this->createClientUser($clientId, $data, $hashedPassword);

            // Update client with primary user id
            if ($this->columnExists('clients', 'primary_user_id')) {
                $stmt = $this->pdo->prepare("UPDATE clients SET primary_user_id = ? WHERE id = ?");
                $stmt->execute([$primaryUserId, $clientId]);
            }

            $this->pdo->commit();

            return [
                'success' => true,
                'client_id' => $clientId,
                'user_id' => $userId,
                'primary_user_id' => $primaryUserId,
                'asaas_id' => $asaasId,
                'default_password' => $defaultPassword,
                'email' => $data['email'],
                'name' => $data['name']
            ];

        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw new Exception("Erro ao salvar no banco: " . $e->getMessage());
        }
    }

    private function createAsaasCustomer($data) {
        $asaasData = [
            'name' => $data['name'],
            'cpfCnpj' => $data['cpfCnpj'],
            'email' => $data['email'],
            'mobilePhone' => preg_replace('/[^0-9]/', '', $data['mobilePhone']),
            'personType' => $data['personType'] ?? 'FISICA'
        ];
        
        if (!empty($data['phone'])) $asaasData['phone'] = preg_replace('/[^0-9]/', '', $data['phone']);
        if (!empty($data['postalCode'])) $asaasData['postalCode'] = preg_replace('/[^0-9]/', '', $data['postalCode']);
        if (!empty($data['address'])) $asaasData['address'] = $data['address'];
        if (!empty($data['addressNumber'])) $asaasData['addressNumber'] = $data['addressNumber'];
        if (!empty($data['complement'])) $asaasData['complement'] = $data['complement'];
        if (!empty($data['province'])) $asaasData['province'] = $data['province'];
        if (!empty($data['city'])) $asaasData['city'] = $data['city'];
        if (!empty($data['state'])) $asaasData['state'] = $data['state'];

        $ch = curl_init($this->asaasBaseUrl . '/customers');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($asaasData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'access_token: ' . $this->asaasApiKey
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
             throw new Exception("Erro de conexão com Asaas: " . $curlError);
        }

        $resp = json_decode($response, true);

        if ($httpCode === 200 || $httpCode === 201) {
            return $resp['id'] ?? null;
        } else {
            $msg = $resp['errors'][0]['description'] ?? 'Erro desconhecido no Asaas';
            throw new Exception("Falha ao criar no Asaas: $msg");
        }
    }

    private function createUser($name, $email, $password, $role) {
        $columns = ['name', 'email', 'password', 'role'];
        $params = [$name, $email, $password, $role];

        if ($this->columnExists('users', 'status')) {
            $columns[] = 'status';
            $params[] = 'active';
        }
        if ($this->columnExists('users', 'must_change_password')) {
            $columns[] = 'must_change_password';
            $params[] = 1;
        }

        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $stmt = $this->pdo->prepare("INSERT INTO users (" . implode(', ', $columns) . ") VALUES ($placeholders)");
        $stmt->execute($params);
        return $this->pdo->lastInsertId();
    }

    private function createClientRecord($data, $userId, $asaasId) {
        $columns = [];
        $params = [];

        // Dynamic Columns
        $columns[] = 'asaas_id';
        $params[] = $asaasId;

        if ($this->columnExists('clients', 'user_id')) {
            $columns[] = 'user_id';
            $params[] = $userId;
        }
        if ($this->columnExists('clients', 'asaas_customer_id')) {
            $columns[] = 'asaas_customer_id';
            $params[] = $asaasId;
        }

        // Static Columns
        $staticCols = [
            'name', 'email', 'cpf_cnpj', 'phone', 'mobile_phone', 
            'postal_code', 'address', 'city', 'state', 'status', 
            'origin', 'created_at', 'updated_at'
        ];
        
        $columns = array_merge($columns, $staticCols);

        $params[] = $data['name'];
        $params[] = $data['email'];
        $params[] = $data['cpfCnpj'];
        $params[] = $data['phone'] ?? null;
        $params[] = $data['mobilePhone'];
        $params[] = $data['postalCode'] ?? null;
        $params[] = $this->formatAddress($data);
        $params[] = $data['city'] ?? null;
        $params[] = $data['state'] ?? null;
        $params[] = 'active';
        $params[] = (!empty($asaasId) ? 'asaas' : 'manual'); // Origin
        $params[] = date('Y-m-d H:i:s');
        $params[] = date('Y-m-d H:i:s');

        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $sql = "INSERT INTO clients (" . implode(', ', $columns) . ") VALUES ($placeholders)";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $this->pdo->lastInsertId();
    }

    private function createClientUser($clientId, $data, $password) {
        $columns = ['client_id', 'name', 'email', 'phone', 'mobile_phone', 'password', 'role', 'is_primary', 'is_active', 'created_at', 'updated_at'];
        $params = [
            $clientId,
            $data['name'],
            $data['email'],
            $data['phone'] ?? null,
            $data['mobilePhone'],
            $password,
            'principal',
            1,
            1,
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s')
        ];

        if ($this->columnExists('client_users', 'must_change_password')) {
            $columns[] = 'must_change_password';
            $params[] = 1;
        }

        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $stmt = $this->pdo->prepare("INSERT INTO client_users (" . implode(', ', $columns) . ") VALUES ($placeholders)");
        $stmt->execute($params);
        return $this->pdo->lastInsertId();
    }

    private function formatAddress($data) {
        $full = $data['address'] ?? '';
        if (!empty($data['addressNumber'])) $full .= ', ' . $data['addressNumber'];
        if (!empty($data['complement'])) $full .= ' - ' . $data['complement'];
        if (!empty($data['province'])) $full .= ', ' . $data['province'];
        return $full ?: null;
    }

    private function existsByCpfCnpj($cpfCnpj) {
        $stmt = $this->pdo->prepare("SELECT id FROM clients WHERE cpf_cnpj = ?");
        $stmt->execute([$cpfCnpj]);
        return (bool)$stmt->fetch();
    }

    private function existsByEmail($email) {
        $stmt = $this->pdo->prepare("SELECT id FROM clients WHERE email = ?");
        $stmt->execute([$email]);
        return (bool)$stmt->fetch();
    }

    private function userExistsByEmail($email) {
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return (bool)$stmt->fetch();
    }
    
    // Column Cache to avoid repetitive queries if multiple checks
    private $columnCache = [];

    private function columnExists($table, $column) {
         $key = $table;
         if (!isset($this->columnCache[$key])) {
             try {
                $stmt = $this->pdo->query("SHOW COLUMNS FROM `$table`");
                $this->columnCache[$key] = $stmt->fetchAll(PDO::FETCH_COLUMN);
             } catch (Throwable $e) {
                $this->columnCache[$key] = [];
             }
         }
         return in_array($column, $this->columnCache[$key]);
    }

    // Validation Helpers
    private function validarCPF($cpf) {
        $cpf = preg_replace('/[^0-9]/', '', $cpf);
        if (strlen($cpf) != 11) return false;
        if (preg_match('/(\d)\1{10}/', $cpf)) return false;
        
        $soma = 0;
        for ($i = 0; $i < 9; $i++) $soma += $cpf[$i] * (10 - $i);
        $resto = $soma % 11;
        $digito1 = ($resto < 2) ? 0 : 11 - $resto;
        if ($cpf[9] != $digito1) return false;
        
        $soma = 0;
        for ($i = 0; $i < 10; $i++) $soma += $cpf[$i] * (11 - $i);
        $resto = $soma % 11;
        $digito2 = ($resto < 2) ? 0 : 11 - $resto;
        if ($cpf[10] != $digito2) return false;
        
        return true;
    }

    private function validarCNPJ($cnpj) {
        $cnpj = preg_replace('/[^0-9]/', '', $cnpj);
        if (strlen($cnpj) != 14) return false;
        if (preg_match('/(\d)\1{13}/', $cnpj)) return false;
        
        $soma = 0;
        $peso = 5;
        for ($i = 0; $i < 12; $i++) {
            $soma += $cnpj[$i] * $peso;
            $peso = ($peso == 2) ? 9 : $peso - 1;
        }
        $resto = $soma % 11;
        $digito1 = ($resto < 2) ? 0 : 11 - $resto;
        if ($cnpj[12] != $digito1) return false;
        
        $soma = 0;
        $peso = 6;
        for ($i = 0; $i < 13; $i++) {
            $soma += $cnpj[$i] * $peso;
            $peso = ($peso == 2) ? 9 : $peso - 1;
        }
        $resto = $soma % 11;
        $digito2 = ($resto < 2) ? 0 : 11 - $resto;
        if ($cnpj[13] != $digito2) return false;
        
        return true;
    }
}
?>
