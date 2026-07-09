<?php

class Client {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function findByAsaasId($asaasId) {
        $stmt = $this->db->prepare("SELECT * FROM clients WHERE asaas_id = ? LIMIT 1");
        $stmt->execute([$asaasId]);
        return $stmt->fetch();
    }
    
    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM clients WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    public function findByEmail($email) {
        $stmt = $this->db->prepare("SELECT * FROM clients WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }
    
    public function create($data) {
        $stmt = $this->db->prepare("
            INSERT INTO clients (
                asaas_id, name, email, cpf_cnpj, phone, mobile_phone, 
                address, city, state, postal_code, status, origin
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([
            $data['asaas_id'] ?? null,
            $data['name'],
            $data['email'] ?? null,
            $data['cpf_cnpj'] ?? null,
            $data['phone'] ?? null,
            $data['mobile_phone'] ?? null,
            $data['address'] ?? null,
            $data['city'] ?? null,
            $data['state'] ?? null,
            $data['postal_code'] ?? null,
            $data['status'] ?? 'active',
            $data['origin'] ?? 'manual'
        ]);
    }
    
    public function update($id, $data) {
        $fields = [];
        $values = [];
        
        foreach ($data as $key => $value) {
            $fields[] = "$key = ?";
            $values[] = $value;
        }
        
        $values[] = $id;
        
        $sql = "UPDATE clients SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($values);
    }
    
    public function updateByAsaasId($asaasId, $data) {
        $fields = [];
        $values = [];
        
        foreach ($data as $key => $value) {
            $fields[] = "$key = ?";
            $values[] = $value;
        }
        
        $values[] = $asaasId;
        
        $sql = "UPDATE clients SET " . implode(', ', $fields) . " WHERE asaas_id = ?";
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($values);
    }
    
    public function getAll($limit = null, $offset = 0) {
        $sql = "SELECT * FROM clients ORDER BY created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT $limit OFFSET $offset";
        }
        
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
    
    public function count($origin = null) {
        if ($origin) {
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM clients WHERE origin = ?");
            $stmt->execute([$origin]);
        } else {
            $stmt = $this->db->query("SELECT COUNT(*) as total FROM clients");
        }
        
        $result = $stmt->fetch();
        return $result['total'];
    }
    
    public function createOrUpdate($data) {
        $existing = $this->findByAsaasId($data['asaas_id']);
        
        if ($existing) {
            unset($data['asaas_id']);
            return $this->updateByAsaasId($existing['asaas_id'], $data);
        } else {
            return $this->create($data);
        }
    }
}
