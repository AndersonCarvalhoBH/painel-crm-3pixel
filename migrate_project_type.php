<?php
// Migração pontual: adiciona coluna project_type na tabela projects.
// Referência: migrations/010_add_project_type.sql
// Executar UMA vez logado como admin. É idempotente (não faz nada se a coluna já existir).
session_start();
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Apenas admin logado pode executar esta migracao.']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    $col = $pdo->query("SHOW COLUMNS FROM projects LIKE 'project_type'")->fetch();
    if ($col) {
        echo json_encode(['success' => true, 'message' => 'Coluna project_type ja existe. Nada a fazer.']);
        exit;
    }
    $pdo->exec("ALTER TABLE projects ADD COLUMN project_type VARCHAR(20) NOT NULL DEFAULT 'WEBSITE' AFTER name");
    echo json_encode(['success' => true, 'message' => 'Coluna project_type criada com sucesso.']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
