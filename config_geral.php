<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$activeMenu = 'configuracoes';
require_once 'config/database.php';

// Valores padrão
$companySettings = [
    'company_name' => '', 'company_cnpj' => '', 'company_email' => '', 'company_phone' => '', 
    'company_address' => '', 'company_city' => '', 'company_state' => '', 'company_zip' => '',
    'company_website' => '', 'company_footer_text' => '', 'company_logo' => ''
];

try {
    $pdo = Database::getInstance()->getConnection();
    // Busca todas as configs que começam com 'company_'
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM app_settings WHERE setting_key LIKE 'company_%'");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Se o valor estiver JSON encoded (ex: logo), tenta decodificar? Não, geralmente string simples.
        // A tabela app_settings geralmente armazena string direta.
        $companySettings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    // Log error
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações Gerais - Painel Administrativo</title>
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
                        <h1 class="text-2xl font-bold text-gray-900">Configurações Gerais</h1>
                        <p class="text-sm text-gray-500 mt-1">Identidade visual e informações da empresa</p>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-8 relative">
            <div class="max-w-4xl mx-auto space-y-6">
                 <form id="companySettingsForm" onsubmit="saveCompanySettings(event)" class="space-y-6">
                        <!-- Identidade Visual -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-6 pb-2 border-b border-gray-100">Identidade Visual</h3>
                            <div class="flex flex-col md:flex-row gap-8 items-start">
                                <div class="w-full md:w-auto flex flex-col items-center">
                                    <div class="w-32 h-32 rounded-lg border-2 border-dashed border-gray-300 flex items-center justify-center bg-gray-50 relative overflow-hidden group">
                                        <img id="companyLogoPreview" src="<?= htmlspecialchars($companySettings['company_logo']) ?>" class="<?= empty($companySettings['company_logo']) ? 'hidden' : '' ?> w-full h-full object-contain">
                                        <div id="logoPlaceholder" class="<?= !empty($companySettings['company_logo']) ? 'hidden' : '' ?> text-center p-4">
                                            <i class="fas fa-cloud-upload-alt text-2xl text-gray-400 mb-2"></i>
                                            <span class="text-xs text-gray-500 block">Upload Logo</span>
                                        </div>
                                        <input type="file" name="company_logo" id="companyLogoInput" accept="image/*" class="absolute inset-0 opacity-0 cursor-pointer" onchange="previewLogo(this)">
                                    </div>
                                    <p class="text-xs text-gray-500 mt-2 text-center">PNG, JPG ou SVG<br>Max 2MB</p>
                                </div>
                                <div class="flex-1 space-y-4 w-full">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Nome da Empresa / Fantasia</label>
                                        <input type="text" name="company_name" value="<?= htmlspecialchars($companySettings['company_name']) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 transition-colors">
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">CNPJ</label>
                                            <input type="text" name="company_cnpj" value="<?= htmlspecialchars($companySettings['company_cnpj']) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 transition-colors">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Website</label>
                                            <input type="text" name="company_website" value="<?= htmlspecialchars($companySettings['company_website']) ?>" placeholder="https://..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 transition-colors">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Contato & Endereço -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-6 pb-2 border-b border-gray-100">Contato & Endereço</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">E-mail Principal</label>
                                    <input type="email" name="company_email" value="<?= htmlspecialchars($companySettings['company_email']) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Telefone / WhatsApp</label>
                                    <input type="text" name="company_phone" value="<?= htmlspecialchars($companySettings['company_phone']) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Endereço Completo</label>
                                    <input type="text" name="company_address" value="<?= htmlspecialchars($companySettings['company_address']) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                </div>
                                <div class="grid grid-cols-3 gap-4 md:col-span-2">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Cidade</label>
                                        <input type="text" name="company_city" value="<?= htmlspecialchars($companySettings['company_city']) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Estado (UF)</label>
                                        <input type="text" name="company_state" value="<?= htmlspecialchars($companySettings['company_state']) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg" maxlength="2">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">CEP</label>
                                        <input type="text" name="company_zip" value="<?= htmlspecialchars($companySettings['company_zip']) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Rodapé -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4 pb-2 border-b border-gray-100">Rodapé de Documentos</h3>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Texto do Rodapé (HTML permitido)</label>
                                <textarea name="company_footer_text" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"><?= htmlspecialchars($companySettings['company_footer_text']) ?></textarea>
                            </div>
                        </div>

                        <div class="flex justify-end pt-4">
                            <button type="submit" class="px-8 py-3 bg-blue-600 text-white rounded-xl shadow-lg hover:bg-blue-700 hover:shadow-xl transition-all font-medium flex items-center">
                                <i class="fas fa-save mr-2"></i>Salvar Configurações
                            </button>
                        </div>
                    </form>
            </div>
        </div>
    </div>

    <script>
        function previewLogo(input) {
             if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('companyLogoPreview').src = e.target.result;
                    document.getElementById('companyLogoPreview').classList.remove('hidden');
                    document.getElementById('logoPlaceholder').classList.add('hidden');
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        async function saveCompanySettings(e) {
            e.preventDefault();
            const form = document.getElementById('companySettingsForm');
            const formData = new FormData(form);
            
            try {
                const res = await fetch('api_settings.php?action=save', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                if(data.success) {
                    Swal.fire({ icon: 'success', title: 'Salvo!', timer: 1500, showConfirmButton: false });
                } else throw new Error(data.message);
            } catch(err) {
                Swal.fire('Erro', 'Falha ao salvar: ' + err.message, 'error');
            }
        }
    </script>
</body>
</html>
