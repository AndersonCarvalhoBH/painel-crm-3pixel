<?php

class AdminController {
    private $clientModel;
    
    public function __construct() {
        $this->clientModel = new Client();
    }
    
    public function dashboard() {
        requireAdmin();
        
        $totalClients = $this->clientModel->count();
        $totalAsaasClients = $this->clientModel->count('asaas');
        $clients = $this->clientModel->getAll(50);
        
        view('admin/dashboard', [
            'user_name' => $_SESSION['user_name'],
            'total_clients' => $totalClients,
            'total_asaas_clients' => $totalAsaasClients,
            'clients' => $clients,
            'csrf_token' => generateCsrfToken()
        ]);
    }
    
    public function syncAsaas() {
        requireAdmin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/admin/dashboard');
        }
        
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido';
            redirect('/admin/dashboard');
        }
        
        try {
            $asaasController = new AsaasController();
            $result = $asaasController->syncCustomers();
            
            $_SESSION['success'] = "Sincronização concluída! {$result['imported']} clientes importados, {$result['updated']} atualizados.";
        } catch (Exception $e) {
            $_SESSION['error'] = 'Erro na sincronização: ' . $e->getMessage();
        }
        
        redirect('/admin/dashboard');
    }
}
