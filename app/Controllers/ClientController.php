<?php

class ClientController {
    private $clientModel;
    
    public function __construct() {
        $this->clientModel = new Client();
    }
    
    public function dashboard() {
        requireClient();
        
        $clientData = $this->clientModel->findByEmail($_SESSION['user_email']);
        
        view('client/dashboard', [
            'user_name' => $_SESSION['user_name'],
            'user_email' => $_SESSION['user_email'],
            'client' => $clientData,
            'status' => $clientData['status'] ?? 'active'
        ]);
    }
}
