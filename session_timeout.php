<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
session_start();

// Configuração de timeout (em segundos)
$timeout_duration = 1800; // 30 minutos

// Verificar se o usuário está logado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'not_logged_in']);
    exit;
}

// Verificar timeout
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
    // Destruir sessão por timeout
    session_destroy();
    echo json_encode(['status' => 'timeout']);
    exit;
}

// Atualizar última atividade
$_SESSION['last_activity'] = time();

// Se for requisição para manter conectado
if (isset($_POST['keep_alive'])) {
    echo json_encode(['status' => 'kept_alive', 'remaining_time' => $timeout_duration - (time() - $_SESSION['last_activity'])]);
    exit;
}

// Retornar tempo restante
$remaining_time = $timeout_duration - (time() - $_SESSION['last_activity']);
echo json_encode(['status' => 'active', 'remaining_time' => $remaining_time]);
?>
