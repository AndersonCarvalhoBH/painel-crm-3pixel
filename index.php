<?php
session_start();

require_once __DIR__ . '/config/database.php';
$appSettings = [];
try {
   $pdoSet = Database::getInstance()->getConnection();
   $stmtSet = $pdoSet->query("SELECT `key`, `value` FROM app_settings");
   while($row = $stmtSet->fetch(PDO::FETCH_ASSOC)){
       $appSettings[$row['key']] = $row['value'];
   }
} catch(Exception $e){}
$companyLogo = $appSettings['company_logo'] ?? '';
$companyName = $appSettings['company_name'] ?? '3 Pixel Design';
$footerText = $appSettings['company_footer_text'] ?? '© '.date('Y').' 3 Pixel Design. Todos os direitos reservados.';

// Se j? est? logado, redireciona para o dashboard correto
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin');
    } else {
        header('Location: dashboard_cliente');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($companyName) ?> - CRM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-4xl">
        <!-- Header -->
        <div class="text-center mb-12">
            <div class="w-20 h-20 bg-white rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-xl overflow-hidden p-2">
                <?php if(!empty($companyLogo)): ?>
                    <img src="<?= htmlspecialchars($companyLogo) ?>" class="w-full h-full object-contain">
                <?php else: ?>
                    <span class="text-3xl font-bold text-purple-600">3P</span>
                <?php endif; ?>
            </div>
            <h1 class="text-4xl font-bold text-white mb-4"><?= htmlspecialchars($companyName) ?></h1>
            <p class="text-xl text-purple-100">Sistema de Gestão de Clientes</p>
        </div>

        <!-- Cards de Login -->
        <div class="grid md:grid-cols-2 gap-8">
            <!-- Card Admin -->
            <div class="bg-white rounded-2xl shadow-xl p-8 card-hover">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-shield-alt text-purple-600 text-2xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">Administrador</h2>
                    <p class="text-gray-600">Acesso completo ao sistema</p>
                </div>

                <div class="space-y-4 mb-6">
                    <div class="flex items-center text-sm text-gray-600">
                        <i class="fas fa-check text-green-500 mr-3"></i>
                        Gerenciar clientes
                    </div>
                    <div class="flex items-center text-sm text-gray-600">
                        <i class="fas fa-check text-green-500 mr-3"></i>
                        Controlar planos e assinaturas
                    </div>
                    <div class="flex items-center text-sm text-gray-600">
                        <i class="fas fa-check text-green-500 mr-3"></i>
                        Visualizar financeiro
                    </div>
                    <div class="flex items-center text-sm text-gray-600">
                        <i class="fas fa-check text-green-500 mr-3"></i>
                        Relatórios completos
                    </div>
                </div>

                <a href="login"
                   class="w-full bg-purple-600 text-white py-3 rounded-lg hover:bg-purple-700 transition font-medium text-center block">
                    <i class="fas fa-sign-in-alt mr-2"></i>Entrar como Admin
                </a>
            </div>

            <!-- Card Cliente -->
            <div class="bg-white rounded-2xl shadow-xl p-8 card-hover">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-user text-blue-600 text-2xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">Cliente</h2>
                    <p class="text-gray-600">Acesso à sua conta pessoal</p>
                </div>

                <div class="space-y-4 mb-6">
                    <div class="flex items-center text-sm text-gray-600">
                        <i class="fas fa-check text-green-500 mr-3"></i>
                        Ver dados cadastrais
                    </div>
                    <div class="flex items-center text-sm text-gray-600">
                        <i class="fas fa-check text-green-500 mr-3"></i>
                        Consultar pagamentos
                    </div>
                    <div class="flex items-center text-sm text-gray-600">
                        <i class="fas fa-check text-green-500 mr-3"></i>
                        Baixar boletos
                    </div>
                    <div class="flex items-center text-sm text-gray-600">
                        <i class="fas fa-check text-green-500 mr-3"></i>
                        Status da assinatura
                    </div>
                </div>

                <a href="login_cliente"
                   class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 transition font-medium text-center block">
                    <i class="fas fa-sign-in-alt mr-2"></i>Entrar como Cliente
                </a>
            </div>
        </div>

        <!-- Footer -->
        <div class="text-center mt-12">
            <p class="text-purple-100 text-sm">
                <?= htmlspecialchars($footerText) ?>
            </p>
            <div class="mt-4 flex justify-center space-x-6">
                <a href="#" class="text-purple-200 hover:text-white text-sm transition">
                    <i class="fas fa-question-circle mr-2"></i>Suporte
                </a>
                <a href="#" class="text-purple-200 hover:text-white text-sm transition">
                    <i class="fas fa-phone mr-2"></i>Contato
                </a>
            </div>
        </div>
    </div>
</body>
</html>

