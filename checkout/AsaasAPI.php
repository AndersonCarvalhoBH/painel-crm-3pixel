<?php
/**
 * Classe para integração com a API do Asaas
 * Documentação: https://docs.asaas.com
 */

class AsaasAPI {
    private $apiKey;
    private $apiUrl;
    private $sandbox;
    
    public function __construct($apiKey = null, $sandbox = false) {
        $this->apiKey = $apiKey ?? getenv('ASAAS_API_KEY');
        $this->sandbox = $sandbox;
        $this->apiUrl = $sandbox ? 
            'https://sandbox.asaas.com/api/v3' : 
            'https://www.asaas.com/api/v3';
    }
    
    /**
     * Criar cliente no Asaas
     */
    public function createCustomer($data) {
        // Suporta campos diretos (name, email, cpfCnpj, etc.)
        // OU legado com $data['address'] array
        $payload = [
            'name'             => $data['name'],
            'email'            => $data['email'] ?? '',
            'phone'            => $data['phone'] ?? '',
            'mobilePhone'      => $data['mobilePhone'] ?? $data['phone'] ?? '',
            'cpfCnpj'          => $data['cpfCnpj'] ?? $data['cpf_cnpj'] ?? '',
            'postalCode'       => $data['postalCode'] ?? $data['address']['cep'] ?? '',
            'address'          => $data['address'] ?? $data['address']['street'] ?? '',
            'addressNumber'    => $data['addressNumber'] ?? $data['address']['number'] ?? '',
            'complement'       => $data['complement'] ?? $data['address']['complement'] ?? '',
            'province'         => $data['province'] ?? $data['address']['neighborhood'] ?? '',
            'externalReference'=> $data['externalReference'] ?? $data['external_reference'] ?? null,
        ];

        // Remover campos vazios antes de enviar
        $payload = array_filter($payload, fn($v) => $v !== '' && $v !== null);
        
        return $this->request('POST', '/customers', $payload);
    }
    
    /**
     * Buscar cliente por CPF/CNPJ
     */
    public function findCustomerByCpfCnpj($cpfCnpj) {
        if (empty($cpfCnpj)) return null;
        $response = $this->request('GET', '/customers?cpfCnpj=' . urlencode($cpfCnpj));
        
        if (isset($response['data']) && count($response['data']) > 0) {
            return $response['data'][0];
        }
        
        return null;
    }

    /**
     * Buscar cliente por e-mail
     */
    public function findCustomerByEmail($email) {
        if (empty($email)) return null;
        $response = $this->request('GET', '/customers?email=' . urlencode($email));

        if (isset($response['data']) && count($response['data']) > 0) {
            return $response['data'][0];
        }

        return null;
    }
    
    /**
     * Criar cobrança única
     */
    public function createPayment($customerId, $data) {
        $payload = [
            'customer' => $customerId,
            'billingType' => $data['billing_type'], // CREDIT_CARD, PIX, BOLETO
            'value' => $data['value'],
            'dueDate' => $data['due_date'] ?? date('Y-m-d'),
            'description' => $data['description'] ?? '',
            'externalReference' => $data['external_reference'] ?? null
        ];
        
        // Dados do cartão de crédito (se aplicável)
        if ($data['billing_type'] === 'CREDIT_CARD' && isset($data['credit_card'])) {
            $payload['creditCard'] = [
                'holderName' => $data['credit_card']['holder_name'],
                'number' => $data['credit_card']['number'],
                'expiryMonth' => $data['credit_card']['expiry_month'],
                'expiryYear' => $data['credit_card']['expiry_year'],
                'ccv' => $data['credit_card']['ccv']
            ];
            
            $payload['creditCardHolderInfo'] = [
                'name' => $data['credit_card']['holder_name'],
                'email' => $data['credit_card']['email'] ?? '',
                'cpfCnpj' => $data['credit_card']['cpf_cnpj'] ?? '',
                'postalCode' => $data['credit_card']['postal_code'] ?? '',
                'addressNumber' => $data['credit_card']['address_number'] ?? '',
                'phone' => $data['credit_card']['phone'] ?? ''
            ];
        }
        
        return $this->request('POST', '/payments', $payload);
    }
    
    /**
     * Criar assinatura recorrente
     */
    public function createSubscription($customerId, $data) {
        $payload = [
            'customer' => $customerId,
            'billingType' => $data['billing_type'],
            'value' => $data['value'],
            'nextDueDate' => $data['next_due_date'] ?? date('Y-m-d', strtotime('+1 month')),
            'cycle' => $data['cycle'], // MONTHLY, YEARLY
            'description' => $data['description'] ?? '',
            'externalReference' => $data['external_reference'] ?? null
        ];
        
        // Dados do cartão (se aplicável)
        if ($data['billing_type'] === 'CREDIT_CARD' && isset($data['credit_card'])) {
            $payload['creditCard'] = [
                'holderName' => $data['credit_card']['holder_name'],
                'number' => $data['credit_card']['number'],
                'expiryMonth' => $data['credit_card']['expiry_month'],
                'expiryYear' => $data['credit_card']['expiry_year'],
                'ccv' => $data['credit_card']['ccv']
            ];
            
            $payload['creditCardHolderInfo'] = [
                'name' => $data['credit_card']['holder_name'],
                'email' => $data['credit_card']['email'] ?? '',
                'cpfCnpj' => $data['credit_card']['cpf_cnpj'] ?? '',
                'postalCode' => $data['credit_card']['postal_code'] ?? '',
                'addressNumber' => $data['credit_card']['address_number'] ?? '',
                'phone' => $data['credit_card']['phone'] ?? ''
            ];
        }
        
        return $this->request('POST', '/subscriptions', $payload);
    }
    
    /**
     * Buscar cobrança por ID
     */
    public function getPayment($paymentId) {
        return $this->request('GET', '/payments/' . $paymentId);
    }
    
    /**
     * Buscar assinatura por ID
     */
    public function getSubscription($subscriptionId) {
        return $this->request('GET', '/subscriptions/' . $subscriptionId);
    }
    
    /**
     * Gerar QR Code PIX
     */
    public function getPixQrCode($paymentId) {
        return $this->request('GET', '/payments/' . $paymentId . '/pixQrCode');
    }
    
    /**
     * Buscar link do boleto
     */
    public function getBoletoUrl($paymentId) {
        $payment = $this->getPayment($paymentId);
        return $payment['bankSlipUrl'] ?? null;
    }
    
    /**
     * Cancelar cobrança
     */
    public function cancelPayment($paymentId) {
        return $this->request('DELETE', '/payments/' . $paymentId);
    }
    
    /**
     * Cancelar assinatura
     */
    public function cancelSubscription($subscriptionId) {
        return $this->request('DELETE', '/subscriptions/' . $subscriptionId);
    }
    
    /**
     * Método público para uso externo (ex: scripts de manutenção)
     */
    public function request_public($method, $endpoint, $data = null) {
        return $this->request($method, $endpoint, $data);
    }

    /**
     * Fazer requisição HTTP para a API
     */
    private function request($method, $endpoint, $data = null) {
        $url = $this->apiUrl . $endpoint;
        
        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'access_token: ' . $this->apiKey
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        } elseif ($method === 'PUT') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        } elseif ($method === 'DELETE') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            throw new Exception('Erro na requisição: ' . $error);
        }
        
        $result = json_decode($response, true);
        
        if ($httpCode >= 400) {
            $errorMessage = 'Erro na API Asaas';
            
            if (isset($result['errors']) && is_array($result['errors'])) {
                $errorMessage = implode(', ', array_map(function($err) {
                    return $err['description'] ?? $err['code'] ?? 'Erro desconhecido';
                }, $result['errors']));
            } elseif (isset($result['error'])) {
                $errorMessage = $result['error'];
            }
            
            throw new Exception($errorMessage);
        }
        
        return $result;
    }
    
    /**
     * Validar webhook do Asaas
     */
    public static function validateWebhook($token) {
        $expectedToken = getenv('ASAAS_WEBHOOK_TOKEN');
        
        if (empty($expectedToken)) {
            return true; // Se não configurado, aceita
        }
        
        return $token === $expectedToken;
    }
    
    /**
     * Converter tipo de pagamento para formato Asaas
     */
    public static function convertPaymentType($type) {
        $map = [
            'pix' => 'PIX',
            'credit_card' => 'CREDIT_CARD',
            'boleto' => 'BOLETO'
        ];
        
        return $map[$type] ?? 'PIX';
    }
    
    /**
     * Converter ciclo de cobrança para formato Asaas
     */
    public static function convertBillingCycle($cycle) {
        $map = [
            'monthly' => 'MONTHLY',
            'yearly' => 'YEARLY'
        ];
        
        return $map[$cycle] ?? 'MONTHLY';
    }
}
?>
