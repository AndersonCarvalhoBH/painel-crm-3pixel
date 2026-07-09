<?php

class AuthController {
    private $userModel;
    
    public function __construct() {
        $this->userModel = new User();
    }
    
    public function showLogin() {
        if (isLoggedIn()) {
            if (isAdmin()) {
                redirect('/admin/dashboard');
            } else {
                redirect('/client/dashboard');
            }
        }
        
        view('auth/login', [
            'csrf_token' => generateCsrfToken()
        ]);
    }
    
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/login');
        }
        
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido';
            redirect('/login');
        }
        
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            $_SESSION['error'] = 'E-mail e senha são obrigatórios';
            redirect('/login');
        }
        
        $user = $this->userModel->verifyPassword($email, $password);
        
        if (!$user) {
            $_SESSION['error'] = 'E-mail ou senha inválidos';
            redirect('/login');
        }
        
        if ($user['status'] !== 'active') {
            $_SESSION['error'] = 'Usuário inativo';
            redirect('/login');
        }
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        
        if ($user['role'] === 'admin') {
            redirect('/admin/dashboard');
        } else {
            redirect('/client/dashboard');
        }
    }
    
    public function logout() {
        session_destroy();
        redirect('/login');
    }
}
