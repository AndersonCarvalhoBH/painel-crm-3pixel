<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// section_settings_new.php
// Professional Settings Dashboard
?>

<div id="section-configuracoes" class="section-content hidden h-full flex flex-col bg-gray-50">
    <!-- Header -->
    <header class="bg-white border-b border-gray-200 px-8 py-4 flex-shrink-0">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Configurações do Sistema</h1>
                <p class="text-sm text-gray-500 mt-1">Gerencie identidade, integrações e manutenção</p>
            </div>
        </div>
    </header>

    <div class="flex flex-1 overflow-hidden">
        <!-- Sidebar Navigation -->
        <!-- Mobile Navigation (Dropdown) -->
        <div class="md:hidden p-4 border-b border-gray-200">
            <label for="settings-mobile-nav" class="sr-only">Navegar</label>
            <select id="settings-mobile-nav" onchange="openSettingsTab(this.value)" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="geral">Empresa & Marca</option>
                <option value="integracoes">Integrações</option>
                <option value="departamentos">Departamentos</option>
                <option value="financeiro">Financeiro</option>
                <option value="backup">Backup & Manutenção</option>
                <option value="logs">Logs & Eventos</option>
            </select>
        </div>

        <div class="w-64 bg-white border-r border-gray-200 flex-col hidden md:flex">
            <nav class="p-4 space-y-1">
                <button onclick="openSettingsTab('geral')" id="tab-btn-geral" class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-lg bg-blue-50 text-blue-700 transition-colors">
                    <i class="fas fa-building w-6 text-center mr-2"></i>
                    Empresa & Marca
                </button>
                <button onclick="openSettingsTab('integracoes')" id="tab-btn-integracoes" class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                    <i class="fas fa-plug w-6 text-center mr-2"></i>
                    Integrações
                </button>
                <button onclick="openSettingsTab('departamentos')" id="tab-btn-departamentos" class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                    <i class="fas fa-users-cog w-6 text-center mr-2"></i>
                    Departamentos
                </button>
                <button onclick="openSettingsTab('financeiro')" id="tab-btn-financeiro" class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                    <i class="fas fa-coins w-6 text-center mr-2"></i>
                    Financeiro
                </button>
                <button onclick="openSettingsTab('backup')" id="tab-btn-backup" class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                    <i class="fas fa-database w-6 text-center mr-2"></i>
                    Backup & Manutenção
                </button>
                <button onclick="openSettingsTab('logs')" id="tab-btn-logs" class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                    <i class="fas fa-shield-alt w-6 text-center mr-2"></i>
                    Logs & Eventos
                </button>
            </nav>
        </div>

        <!-- Content Area -->
        <div class="flex-1 overflow-y-auto p-8 relative">
            
            <!-- TAB: GERAL (EMPRESA) -->
            <div id="settings-tab-geral" class="max-w-4xl mx-auto space-y-6">
                
                <form id="companySettingsForm" onsubmit="saveCompanySettings(event)" class="space-y-6">
                    <!-- Cards Identity -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-6 pb-2 border-b border-gray-100">Identidade Visual</h3>
                        
                        <div class="flex flex-col md:flex-row gap-8 items-start">
                            <div class="w-full md:w-auto flex flex-col items-center">
                                <div class="w-32 h-32 rounded-lg border-2 border-dashed border-gray-300 flex items-center justify-center bg-gray-50 relative overflow-hidden group">
                                    <img id="companyLogoPreview" src="" class="w-full h-full object-contain hidden">
                                    <div id="logoPlaceholder" class="text-center p-4">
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
                                    <input type="text" name="company_name" id="set_company_name" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                    <p class="text-xs text-gray-500 mt-1">Usado em {{company_name}}</p>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">CNPJ</label>
                                        <input type="text" name="company_cnpj" id="set_company_cnpj" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                        <p class="text-xs text-gray-500 mt-1">Usado em {{company_cnpj}}</p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Website</label>
                                        <input type="text" name="company_website" id="set_company_website" placeholder="https://..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                        <p class="text-xs text-gray-500 mt-1">Usado em {{company_website}}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cards Contact -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-6 pb-2 border-b border-gray-100">Contato & Endereço</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">E-mail Principal</label>
                                <input type="email" name="company_email" id="set_company_email" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <p class="text-xs text-gray-500 mt-1">Usado em {{company_email}}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Telefone / WhatsApp</label>
                                <input type="text" name="company_phone" id="set_company_phone" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <p class="text-xs text-gray-500 mt-1">Usado em {{company_phone}}</p>
                            </div>
                            
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Endereço Completo</label>
                                <input type="text" name="company_address" id="set_company_address" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <p class="text-xs text-gray-500 mt-1">Usado em {{company_address}}</p>
                            </div>

                            <div class="grid grid-cols-3 gap-4 md:col-span-2">
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Cidade</label>
                                    <input type="text" name="company_city" id="set_company_city" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Estado (UF)</label>
                                    <input type="text" name="company_state" id="set_company_state" class="w-full px-3 py-2 border border-gray-300 rounded-lg" maxlength="2">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">CEP</label>
                                    <input type="text" name="company_zip" id="set_company_zip" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Text -->
                     <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4 pb-2 border-b border-gray-100">Rodapé de Documentos</h3>
                        <div>
                             <label class="block text-sm font-medium text-gray-700 mb-1">Texto do Rodapé (HTML permitido)</label>
                             <textarea name="company_footer_text" id="set_company_footer_text" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                             <p class="text-xs text-gray-500 mt-1">Usado em {{company_footer_text}}. Aparece em recibos e PDFs.</p>
                        </div>
                     </div>

                    <div class="flex justify-end pt-4">
                        <button type="submit" class="px-8 py-3 bg-blue-600 text-white rounded-xl shadow-lg hover:bg-blue-700 hover:shadow-xl transition-all font-medium flex items-center">
                            <i class="fas fa-save mr-2"></i>Salvar Configurações
                        </button>
                    </div>
                </form>
            </div>

            <!-- TAB: INTEGRAÇÕES -->
            <div id="settings-tab-integracoes" class="hidden space-y-6">
                 <!-- Includes the forms from the old section-integracoes inline here -->
                 <!-- Asaas -->
                 <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-dollar-sign text-blue-600 text-xl"></i>
                                </div>
                                <div>
                                    <h3 class="text-lg font-bold text-gray-900">Asaas Payment Gateway</h3>
                                    <p class="text-sm text-gray-500">Cobranças automáticas, boletos e PIX</p>
                                </div>
                            </div>
                            <button onclick="testAsaasConfig()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition">
                                <i class="fas fa-plug mr-2"></i>Testar Conexão
                            </button>
                        </div>
                        <div class="p-4 bg-gray-50 rounded-lg border border-gray-100 mb-4 text-sm text-gray-600">
                            Configure sua API Key obtida no painel do Asaas. Mantenha em segurança.
                        </div>
                        <div class="flex flex-col sm:flex-row gap-3">
                             <a href="config_asaas.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium inline-block text-center">
                                 Acessar Configuração Completa
                             </a>
                        </div>
                 </div>

                 <!-- SMTP -->
                 <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                     <!-- Reusing the exact IDs from admin.php so saveSmtpConfig works -->
                      <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-gray-100 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-paper-plane text-gray-600 text-xl"></i>
                                </div>
                                <div>
                                    <h3 class="text-lg font-bold text-gray-900">SMTP Email (Resend)</h3>
                                    <p class="text-sm text-gray-500">Servidor de envio de e-mails transacionais</p>
                                </div>
                            </div>
                             <span id="smtpStatusBadge" class="px-3 py-1 rounded-full text-xs font-medium <?= $smtpConnected ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' ?>">
                                <?= $smtpConnected ? 'Conectado' : 'Desconectado' ?>
                            </span>
                        </div>
                        
                        <form id="smtpForm" onsubmit="saveSmtpConfig(event); return false;" class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">Host</label>
                                    <input type="text" id="smtpHost" value="<?= htmlspecialchars($smtpHost) ?>" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">Porta</label>
                                    <input type="number" id="smtpPort" value="<?= htmlspecialchars((string)$smtpPort) ?>" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">Usuário</label>
                                    <input type="text" id="smtpUser" value="<?= htmlspecialchars($smtpUser) ?>" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">Senha</label>
                                    <input type="password" id="smtpPass" placeholder="<?= !empty($smtpPass) ? '********' : 'Digite a senha' ?>" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm" <?= !empty($smtpPass) ? 'disabled' : '' ?>>
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">From Email</label>
                                    <input type="email" id="smtpFromEmail" value="<?= htmlspecialchars($smtpFromEmail) ?>" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">From Name</label>
                                    <input type="text" id="smtpFromName" value="<?= htmlspecialchars($smtpFromName) ?>" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                            </div>
                            
                            <div class="flex items-center gap-2">
                                <input type="checkbox" id="smtpKeepPass" checked onchange="toggleSmtpKeepPass()">
                                <label for="smtpKeepPass" class="text-sm text-gray-600">Manter senha atual</label>
                            </div>

                            <div class="pt-4 flex justify-between items-center border-t border-gray-100">
                                <div class="flex gap-2">
                                    <input type="email" id="smtpTestEmail" value="<?= htmlspecialchars($_SESSION['user_email'] ?? '') ?>" class="px-3 py-2 border border-gray-300 rounded-lg text-sm w-64" placeholder="Teste de envio para...">
                                    <button type="button" onclick="testSmtpConfig()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition">Testar</button>
                                </div>
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg text-sm font-medium transition">Salvar SMTP</button>
                            </div>
                        </form>
                 </div>

                 <!-- Google reCAPTCHA -->
                 <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-shield-alt text-green-600 text-xl"></i>
                                </div>
                                <div>
                                    <h3 class="text-lg font-bold text-gray-900">Google reCAPTCHA</h3>
                                    <p class="text-sm text-gray-500">Proteção contra bots e spam</p>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-medium <?= $recaptchaConnected ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' ?>">
                                <?= $recaptchaConnected ? 'Conectado' : 'Desconectado' ?>
                            </span>
                        </div>
                        <form id="recaptchaForm" onsubmit="saveRecaptchaConfig(event); return false;" class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">Versão</label>
                                    <select id="recaptchaVersion" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                        <option value="v2" <?= $recaptchaVersion === 'v2' ? 'selected' : '' ?>>reCAPTCHA v2 (Checkbox)</option>
                                        <option value="v2-invisible" <?= $recaptchaVersion === 'v2-invisible' ? 'selected' : '' ?>>reCAPTCHA v2 Invisível</option>
                                        <option value="v3" <?= $recaptchaVersion === 'v3' ? 'selected' : '' ?>>reCAPTCHA v3</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">Site Key</label>
                                    <input type="text" id="recaptchaSiteKey" value="<?= htmlspecialchars($recaptchaSiteKey) ?>" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                                <div class="md:col-span-2">
                                    <label class="text-xs font-bold text-gray-500 uppercase">Secret Key</label>
                                    <input type="password" id="recaptchaSecretKey" value="<?= htmlspecialchars($recaptchaSecretKey) ?>" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                            </div>
                            <div class="pt-4 flex justify-end">
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg text-sm font-medium transition">Salvar reCAPTCHA</button>
                            </div>
                        </form>
                 </div>

                   <!-- WHM -->
                 <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                      <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-server text-indigo-600 text-xl"></i>
                                </div>
                                <div>
                                    <h3 class="text-lg font-bold text-gray-900">WHM Integrator</h3>
                                    <p class="text-sm text-gray-500">Gerenciamento de hospedagem e suspensão</p>
                                </div>
                            </div>
                             <span class="px-3 py-1 rounded-full text-xs font-medium <?= $whmConnected ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' ?>">
                                <?= $whmConnected ? 'Conectado' : 'Desconectado' ?>
                            </span>
                        </div>
                        <form id="whmForm" onsubmit="saveWhmConfig(event); return false;" class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2">
                                    <label class="text-xs font-bold text-gray-500 uppercase">WHM URL</label>
                                    <input type="text" id="whmBaseUrl" value="<?= htmlspecialchars($whmBaseUrl) ?>" placeholder="https://server.com:2087" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">Username</label>
                                    <input type="text" id="whmApiUser" value="<?= htmlspecialchars($whmApiUser) ?>" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-gray-500 uppercase">API Token</label>
                                    <input type="password" id="whmApiToken" placeholder="Preencha para alterar" class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>
                            </div>
                            <div class="pt-4 flex justify-end gap-3">
                                <button type="button" onclick="testWhmConfig()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition">Testar Conexão</button>
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg text-sm font-medium transition">Salvar WHM</button>
                            </div>
                        </form>
                 </div>
            </div>

            <!-- TAB: DEPARTAMENTOS -->
            <div id="settings-tab-departamentos" class="hidden space-y-6">
                <!-- Wrapper for departments management -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center justify-between mb-6">
                             <div>
                                 <h3 class="text-lg font-bold text-gray-900">Departamentos</h3>
                                 <p class="text-sm text-gray-500">Áreas de atendimento para tickets e notificações</p>
                             </div>
                             <button onclick="openDepartmentModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium shadow-sm">
                                 <i class="fas fa-plus mr-2"></i>Novo
                             </button>
                        </div>

                         <div class="overflow-hidden rounded-lg border border-gray-200">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-500 uppercase">Nome</th>
                                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-500 uppercase">Email</th>
                                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-500 uppercase">Telefone</th>
                                        <th class="text-center py-3 px-4 text-xs font-semibold text-gray-500 uppercase">Ações</th>
                                    </tr>
                                </thead>
                                <tbody id="departmentsTableBody" class="divide-y divide-gray-200 bg-white">
                                    <!-- Populated by JS -->
                                </tbody>
                            </table>
                        </div>
                </div>
            </div>

            <!-- TAB: FINANCEIRO -->
             <div id="settings-tab-financeiro" class="hidden space-y-6">
                 <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4">Configurações Financeiras</h3>
                        <form id="billingSettingsForm" onsubmit="saveBillingSettings(event); return false;">
                            <div class="space-y-4 max-w-lg">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Dias de tolerância (Padrão)</label>
                                    <div class="flex items-center gap-2">
                                        <input type="number" min="0" id="billingGraceDays" value="<?= (int)($billingGraceDaysDefault ?? 5) ?>" class="w-24 px-3 py-2 border border-gray-300 rounded-lg text-center">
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


            <!-- TAB: BACKUP -->
            <div id="settings-tab-backup" class="hidden space-y-6">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                     <div class="flex items-center justify-between mb-6">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">Backup do Sistema</h3>
                            <p class="text-sm text-gray-500">Cópias de segurança do banco de dados e arquivos</p>
                        </div>
                        <div class="flex gap-2">
                            <button onclick="createBackup()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium shadow-sm">
                                <i class="fas fa-plus mr-2"></i>Gerar Backup Agora
                            </button>
                             <button onclick="loadBackups()" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition text-sm font-medium">
                                <i class="fas fa-sync mr-2"></i>Atualizar
                            </button>
                        </div>
                    </div>
                    
                    <div class="rounded-lg border border-gray-200 overflow-hidden">
                         <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-500 uppercase">Data/Hora</th>
                                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-500 uppercase">Arquivo</th>
                                        <th class="text-left py-3 px-4 text-xs font-semibold text-gray-500 uppercase">Tamanho</th>
                                        <th class="text-right py-3 px-4 text-xs font-semibold text-gray-500 uppercase">Ações</th>
                                    </tr>
                                </thead>
                                <tbody id="backupTableBody" class="divide-y divide-gray-200 bg-white">
                                    <!-- Populated by existing JS loadBackups -->
                                </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB: LOGS -->
            <div id="settings-tab-logs" class="hidden h-full">
                 <!-- Embedding the logs section content cleanly -->
                 <?php include __DIR__ . '/section_logs_new.php'; ?>
                 <!-- Note: The section_logs_new.php has its own ID wrapping. We might need CSS to make it fit well inside this tab or relying on JS to show/hide.
                      Better: we can inject a script to 'unwrap' it or adjust styles. For now, since it has 'hidden' class by default, we just need to remove 'hidden' when this tab is active.
                  -->
            </div>
            
        </div>
    </div>
</div>

<script>
    // Settings Tab Switching Logic
    function openSettingsTab(tabName) {
        // Hide all tab contents
        const tabs = ['geral', 'integracoes', 'departamentos', 'financeiro', 'backup', 'logs'];
        
        tabs.forEach(t => {
            const content = document.getElementById('settings-tab-' + t);
            if(content) content.classList.add('hidden');
            
            const btn = document.getElementById('tab-btn-' + t);
            if(btn) {
                btn.classList.remove('bg-blue-50', 'text-blue-700');
                btn.classList.add('text-gray-700', 'hover:bg-gray-50');
            }
        });

        // Show selected tab
        const activeContent = document.getElementById('settings-tab-' + tabName);
        if(activeContent) activeContent.classList.remove('hidden');

        // Highlight button
        const activeBtn = document.getElementById('tab-btn-' + tabName);
        if(activeBtn) {
            activeBtn.classList.remove('text-gray-700', 'hover:bg-gray-50');
            activeBtn.classList.add('bg-blue-50', 'text-blue-700');
        }

        // Sync Mobile Dropdown
        const mobileNav = document.getElementById('settings-mobile-nav');
        if(mobileNav) mobileNav.value = tabName;

        // Special handling for Logs which is an included section causing nesting issues usually
        if(tabName === 'logs') {
            // Ensure the inner #section-logs is visible if it was hidden by its own logic
            const logSection = document.getElementById('section-logs');
            if(logSection) {
                logSection.classList.remove('hidden', 'section-content'); // Remove section-content to avoid sidebar conflict if global CSS applies
                logSection.style.display = 'block';
                // Trigger refresh to render charts size correctly
                if(typeof logsManager !== 'undefined') logsManager.init();
            }
        } else {
             // Hide the inner log section explicitly if leaving tabs
             const logSection = document.getElementById('section-logs');
            if(logSection) logSection.classList.add('hidden');
        }

        if(tabName === 'departamentos') {
            loadDepartments();
        }
        
        if(tabName === 'backup') {
            loadBackups();
        }
    }

    // Image Preview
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

    // Save Company Settings
    async function saveCompanySettings(e) {
        e.preventDefault();
        const form = document.getElementById('companySettingsForm');
        const formData = new FormData(form);
        
        const btn = form.querySelector('button[type="submit"]');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Salvando...';

        try {
            const res = await fetch('api_settings.php?action=save', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            
            if(data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Salvo!',
                    text: 'Configurações atualizadas com sucesso.',
                    timer: 1500,
                    showConfirmButton: false
                });
            } else {
                throw new Error(data.message || 'Erro desconhecido');
            }
        } catch(err) {
            Swal.fire('Erro', 'Falha ao salvar: ' + err.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    }

    // Load Settings on Init
    async function loadSettings() {
        try {
            const res = await fetch('api_settings.php?action=get');
            const data = await res.json();
            
            if(data.success && data.settings) {
                const s = data.settings;
                
                // Populate inputs
                const fields = [
                    'company_name', 'company_cnpj', 'company_email', 'company_phone', 
                    'company_address', 'company_city', 'company_state', 'company_zip',
                    'company_website', 'company_footer_text'
                ];
                
                fields.forEach(f => {
                    const el = document.getElementById('set_' + f);
                    if(el) el.value = s[f] || '';
                });

                // Logo
                if(s.company_logo) {
                    const img = document.getElementById('companyLogoPreview');
                    img.src = s.company_logo;
                    img.classList.remove('hidden');
                    document.getElementById('logoPlaceholder').classList.add('hidden');
                }
            }
        } catch(e) {
            console.error('Failed to load settings', e);
        }
    }

    // Initialize
    document.addEventListener('DOMContentLoaded', () => {
        loadSettings();
    });
</script>
