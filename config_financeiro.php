<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$activeMenu = 'config-financeiro';
require_once 'config/database.php';

// Carregar config atual se existir
$billingGraceDays = 5; // default
try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key = 'billing_grace_days'");
    if($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $billingGraceDays = (int)$row['setting_value'];
    }
} catch(Exception $e) {}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações Financeiras - Painel Administrativo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 h-screen flex overflow-hidden">

    <?php include 'partials/admin_sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="bg-white border-b border-gray-200 px-8 py-4 flex-shrink-0">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <button onclick="toggleSidebar()" class="lg:hidden text-gray-500 hover:text-gray-700 mr-4 focus:outline-none">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Configurações Financeiras</h1>
                        <p class="text-sm text-gray-500 mt-1">Definições globais de faturamento e cobrança</p>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-8 relative">
            <div class="max-w-4xl mx-auto space-y-6">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Padrões de Cobrança</h3>
                    <form id="billingSettingsForm" onsubmit="saveBillingSettings(event); return false;">
                        <div class="space-y-4 max-w-lg">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Dias de tolerância (Padrão)</label>
                                <div class="flex items-center gap-2">
                                    <input type="number" min="0" id="billingGraceDays" value="<?= htmlspecialchars((string)$billingGraceDays) ?>" class="w-24 px-3 py-2 border border-gray-300 rounded-lg text-center font-medium">
                                    <span class="text-sm text-gray-500">dias após o vencimento</span>
                                </div>
                                <p class="text-xs text-gray-500 mt-2">Define quantos dias o serviço permanece ativo após o vencimento da fatura, caso não seja especificado no projeto.</p>
                            </div>
                            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                                Salvar Padrões
                            </button>
                        </div>
                    </form>
                 </div>
            </div>
        </div>
    </div>
    
    <script>
        async function saveBillingSettings(e) {
            e.preventDefault();
            const graceDays = document.getElementById('billingGraceDays').value;
            
            try {
                const res = await fetch('api_settings.php?action=save_billing', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ grace_days: graceDays })
                });
                const result = await res.json();
                
                if(result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Salvo!',
                        text: 'Configurações financeiras atualizadas.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                } else throw new Error(result.message);
            } catch(err) {
                 Swal.fire('Erro', 'Falha ao salvar: ' + err.message, 'error');
            }
        }
    </script>
</body>
</html>
