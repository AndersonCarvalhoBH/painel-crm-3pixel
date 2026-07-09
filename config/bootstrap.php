<?php

session_start();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

function autoload($className) {
    $paths = [
        __DIR__ . '/../app/Models/',
        __DIR__ . '/../app/Controllers/',
    ];
    
    foreach ($paths as $path) {
        $file = $path . $className . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
}

spl_autoload_register('autoload');

function redirect($path) {
    header("Location: $path");
    exit;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isClient() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'client';
}

function requireAuth() {
    if (!isLoggedIn()) {
        redirect('/login');
    }
}

function requireAdmin() {
    requireAuth();
    if (!isAdmin()) {
        redirect('/client/dashboard');
    }
}

function requireClient() {
    requireAuth();
    if (!isClient()) {
        redirect('/admin/dashboard');
    }
}

function generateCsrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function view($template, $data = []) {
    extract($data);
    $viewPath = __DIR__ . '/../app/Views/' . $template . '.php';
    
    if (file_exists($viewPath)) {
        require $viewPath;
    } else {
        die("View not found: $template");
    }
}
