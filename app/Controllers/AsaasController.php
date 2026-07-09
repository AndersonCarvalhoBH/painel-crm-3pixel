<?php

class AsaasController {
    private $apiKey;
    private $baseUrl;
    private $clientModel;
    
    public function __construct() {
        $config = require __DIR__ . '/../../config/config.php';
        $this->apiKey = $config['asaas']['api_key'];
        $this->baseUrl = $config['asaas']['base_url'];
        $this->clientModel = new Client();
    }
    
    private function makeRequest($endpoint, $method = 'GET', $data = null) {
        $url = $this->baseUrl . $endpoint;
        
        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'access_token: ' . $this->apiKey,
            'Content-Type: application/json'
        ]);
        
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception("API Error: HTTP $httpCode - $response");
        }
        
        return json_decode($response, true);
    }
    
    public function getCustomers($limit = 100, $offset = 0) {
        $endpoint = "/customers?limit=$limit&offset=$offset";
        return $this->makeRequest($endpoint);
    }
    
    public function syncCustomers() {
        $imported = 0;
        $updated = 0;
        $offset = 0;
        $limit = 100;
        $hasMore = true;
        
        while ($hasMore) {
            try {
                $response = $this->getCustomers($limit, $offset);
                
                if (!isset($response['data']) || empty($response['data'])) {
                    $hasMore = false;
                    break;
                }
                
                foreach ($response['data'] as $customer) {
                    $clientData = [
                        'asaas_id' => $customer['id'],
                        'name' => $customer['name'],
                        'email' => $customer['email'] ?? null,
                        'cpf_cnpj' => $customer['cpfCnpj'] ?? null,
                        'phone' => $customer['phone'] ?? null,
                        'mobile_phone' => $customer['mobilePhone'] ?? null,
                        'address' => $customer['address'] ?? null,
                        'city' => $customer['city'] ?? null,
                        'state' => $customer['state'] ?? null,
                        'postal_code' => $customer['postalCode'] ?? null,
                        'status' => strtolower($customer['status'] ?? 'active'),
                        'origin' => 'asaas'
                    ];
                    
                    $existing = $this->clientModel->findByAsaasId($customer['id']);
                    
                    if ($existing) {
                        unset($clientData['asaas_id']);
                        $this->clientModel->updateByAsaasId($customer['id'], $clientData);
                        $updated++;
                    } else {
                        $this->clientModel->create($clientData);
                        $imported++;
                    }
                }
                
                if (!$response['hasMore']) {
                    $hasMore = false;
                } else {
                    $offset += $limit;
                }
                
            } catch (Exception $e) {
                throw new Exception("Erro ao sincronizar clientes: " . $e->getMessage());
            }
        }
        
        return [
            'imported' => $imported,
            'updated' => $updated,
            'total' => $imported + $updated
        ];
    }
}
