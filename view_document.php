<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// view_document.php - Public View
require_once __DIR__ . '/config/database.php';

$hash = $_GET['h'] ?? '';

if (!$hash) {
    die("Documento inválido.");
}

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    die("Erro interno.");
}

$doc = null;

// Buscar checklist
try {
    if (!$doc) {
        $stmt = $pdo->prepare("SELECT id, project_id, title, status, content_html as content, check_data, amount as value, valid_until, created_at, hash, 'CHECKLIST' as type, accepted_at, accepted_ip FROM project_checklists WHERE hash = ?");
        $stmt->execute([$hash]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    // Silently ignore schema/query errors on legacy checklists
}

// Buscar das tabelas velhas apenas por compatibilidade (se houver, senão vai checar os de projeto que estão migrados)
try {
    if (!$doc) {
         $stmt = $pdo->prepare("SELECT id, project_id, title, status, content_html as content, amount as value, valid_until, created_at, hash, 'PROPOSAL' as type FROM project_proposals WHERE hash = ?");
         $stmt->execute([$hash]);
         $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    // Silently ignore schema/query errors on legacy proposals
}

try {
    if (!$doc) {
         $stmt = $pdo->prepare("SELECT id, project_id, title, status, content_html as content, amount as value, NULL as valid_until, created_at, hash, 'CONTRACT' as type FROM project_contracts WHERE hash = ?");
         $stmt->execute([$hash]);
         $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    // Silently ignore schema/query errors on legacy contracts
}

// Compatibilidade reversa caso exista algum velho `documents` não migrado
try {
    if (!$doc) {
        $stmt = $pdo->prepare("SELECT *, 'OLD' as type FROM documents WHERE hash = ?");
        $stmt->execute([$hash]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    // Silently ignore schema/query errors on documents
}

if (!$doc) {
    die("Documento não encontrado ou expirado.");
}

// Fetch Branding
$settings = [];
try {
    $keys = [
        'company_name', 'company_logo', 'company_cnpj', 'company_email', 
        'company_phone', 'company_address', 'company_city', 'company_state', 
        'company_zip', 'company_website', 'company_footer_text'
    ];
    $in  = str_repeat('?,', count($keys) - 1) . '?';
    $st = $pdo->prepare("SELECT setting_key, setting_value FROM app_settings WHERE setting_key IN ($in)");
    $st->execute($keys);
    $settings = $st->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Exception $e) {}

$companyName = $settings['company_name'] ?? '3Pixel Design';
$companyLogo = $settings['company_logo'] ?? '';
$companyCnpj = $settings['company_cnpj'] ?? '';
$companyEmail = $settings['company_email'] ?? '';
$companyPhone = $settings['company_phone'] ?? '';
$companyAddress = $settings['company_address'] ?? '';
$companyCity = $settings['company_city'] ?? '';
$companyState = $settings['company_state'] ?? '';
$companyZip = $settings['company_zip'] ?? '';
$companyWebsite = $settings['company_website'] ?? '';
$companyFooterText = $settings['company_footer_text'] ?? '';

// Styling based on status
$statusColor = 'bg-gray-100 text-gray-800';
$statusLabel = 'Rascunho';
switch($doc['status']) {
    case 'accepted': 
        $statusColor = 'bg-green-100 text-green-800 border-green-200'; 
        $statusLabel = 'Aceito';
        break;
    case 'rejected': 
        $statusColor = 'bg-red-100 text-red-800 border-red-200'; 
        $statusLabel = 'Recusado';
        break;
    case 'sent': 
        $statusColor = 'bg-blue-100 text-blue-800 border-blue-200'; 
        $statusLabel = 'Enviado';
        break;
}

// Format Data
$valueFormatted = "R$ " . number_format($doc['value'], 2, ',', '.');
$date = date('d/m/Y', strtotime($doc['created_at']));
$validUntil = $doc['valid_until'] ? date('d/m/Y', strtotime($doc['valid_until'])) : 'Indeterminado';

// On-the-fly Variable Replacement
$content = $doc['content'];
$replacements = [
    '{{project_name}}' => $doc['title'],
    '{{total_value}}' => $valueFormatted,
    '{{value}}' => $valueFormatted,
    '{{valid_until}}' => $validUntil,
    '{{created_at}}' => $date
];

if (strpos($content, '{{client_name}}') !== false || strpos($content, '{{site_url}}') !== false || $doc['type'] === 'CHECKLIST') {
    // Tenta pelo project_id se tem
    if (!empty($doc['project_id'])) {
        $stmt = $pdo->prepare("SELECT c.name, p.main_url, p.domain FROM clients c JOIN projects p ON p.client_id = c.id WHERE p.id = ?");
        $stmt->execute([$doc['project_id']]);
        $projectData = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($projectData) {
            $replacements['{{client_name}}'] = $projectData['name'];
            $replacements['{{site_url}}'] = $projectData['main_url'] ?: $projectData['domain'] ?: '#';
        }
    } elseif (!empty($doc['client_id'])) {
        $stmt = $pdo->prepare("SELECT name FROM clients WHERE id = ?");
        $stmt->execute([$doc['client_id']]);
        $clientName = $stmt->fetchColumn();
        if ($clientName) $replacements['{{client_name}}'] = $clientName;
    } elseif (!empty($doc['lead_id'])) {
        $stmt = $pdo->prepare("SELECT name FROM leads WHERE id = ?");
        $stmt->execute([$doc['lead_id']]);
        $leadName = $stmt->fetchColumn();
        if ($leadName) $replacements['{{client_name}}'] = $leadName;
    }
}

foreach ($replacements as $key => $val) {
    $content = str_replace($key, $val, $content);
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($doc['title']) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
        
        /* Print Styles */
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
            .print-container { width: 100%; max-width: none; box-shadow: none; padding: 0; margin: 0; }
            .sidebar { display: none; }
            .content-area { width: 100%; padding: 0; }
        }
        
        /* Layout */
        .layout-container { display: flex; min-height: 100vh; }
        .content-area { flex: 1; padding: 2rem; overflow-y: auto; display: flex; justify-content: center; }
        .document-paper { width: 100%; max-width: 800px; background: white; padding: 40px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); min-height: 1000px; position: relative; display: flex; flex-direction: column; }
        .sidebar { width: 300px; background: white; border-left: 1px solid #e5e7eb; padding: 2rem; display: flex; flex-direction: column; position: sticky; top: 0; height: 100vh; overflow-y: auto; }
        
        @media (max-width: 1024px) {
            .layout-container { flex-direction: column-reverse; }
            .sidebar { width: 100%; height: auto; border-left: none; border-bottom: 1px solid #e5e7eb; position: relative; }
            .content-area { padding: 1rem; }
            .document-paper { padding: 20px; }
        }
        
        /* Content Styling */
        .document-content { font-size: 14px; line-height: 1.6; color: #374151; }
        /* Re-apply styles inside prose if needed */
        .prose h1 { font-size: 2em; font-weight: bold; margin-bottom: 0.5em; color: #111827; }
        .prose h2 { font-size: 1.5em; font-weight: bold; margin-bottom: 0.5em; margin-top: 1.5em; color: #374151; }
        .prose h3 { font-size: 1.25em; font-weight: bold; margin-bottom: 0.5em; margin-top: 1.25em; color: #4b5563; }
        .prose ul { list-style-type: disc; padding-left: 1.5em; margin-bottom: 1em; }
        .prose ol { list-style-type: decimal; padding-left: 1.5em; margin-bottom: 1em; }
        .prose table { border-collapse: collapse; width: 100%; margin-bottom: 1.5em; border: 1px solid #e5e7eb; }
        .prose td, .prose th { border: 1px solid #e5e7eb; padding: 10px; text-align: left; }
        .prose th { background-color: #f9fafb; font-weight: 600; color: #374151; }
        
        /* Helpers */
        .text-justify { text-align: justify; }
    </style>
</head>
<body>
 
    <div class="layout-container">
        
        <!-- Document Content (Left/Center) -->
        <main class="content-area print-container">
            <div id="element-to-print" class="document-paper document-content">
                <!-- Branding Header -->
                <div class="flex justify-between items-center mb-10 pb-6 border-b border-gray-100">
                    <div>
                        <?php if ($companyLogo && file_exists(__DIR__ . '/' . $companyLogo)): ?>
                            <img src="<?= $companyLogo ?>" alt="<?= htmlspecialchars($companyName) ?>" style="height: 50px;">
                        <?php else: ?>
                            <div class="text-2xl font-bold text-indigo-900"><?= htmlspecialchars($companyName) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="text-right">
                        <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Documento</div>
                        <div class="text-gray-900 font-medium">#<?= $doc['id'] ?></div>
                    </div>
                </div>
                
                <!-- Main Content -->
                <div class="prose max-w-none text-gray-700 flex-grow">
                    <?php if($doc['type'] === 'CHECKLIST'): 
                        $checklistJson = json_decode($content, true);
                        $checkDataJson = json_decode($doc['check_data'] ?? '{}', true) ?: [];
                        
                        if (is_array($checklistJson)): ?>
                            <div class="mb-10 p-6 bg-blue-50 border border-blue-100 rounded-xl">
                                <h1 class="text-2xl font-bold text-blue-900 mb-4">📦 Entrega Oficial do Projeto – <?= htmlspecialchars($replacements['{{project_name}}'] ?? 'Projeto') ?></h1>
                                <p class="text-gray-800 mb-4">Olá <strong><?= htmlspecialchars($replacements['{{client_name}}'] ?? 'Cliente') ?></strong>,</p>
                                <p class="text-gray-700 mb-4 italic">É com satisfação que informamos que o projeto <strong><?= htmlspecialchars($replacements['{{project_name}}'] ?? 'Projeto') ?></strong> foi finalizado e está oficialmente publicado.</p>
                                
                                <div class="bg-white p-4 rounded-lg border border-blue-200 mb-6 font-medium text-blue-800">
                                    🔗 Acesso ao site: <a href="<?= htmlspecialchars($replacements['{{site_url}}'] ?? '#') ?>" target="_blank" class="underline hover:text-blue-600"><?= htmlspecialchars($replacements['{{site_url}}'] ?? 'link indisponível') ?></a>
                                </div>
 
                                <div class="space-y-2">
                                    <h3 class="font-bold text-gray-900 flex items-center gap-2">
                                        <span class="text-green-600">✅</span> Escopo Entregue
                                    </h3>
                                    <p class="text-sm text-gray-600">O projeto foi desenvolvido conforme alinhamento inicial, contemplando:</p>
                                    <ul class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-2 text-sm text-gray-700 mt-2 list-none pl-0">
                                        <li class="flex items-center gap-2"><i class="fas fa-check text-green-500 text-xs"></i> Estrutura completa e responsiva</li>
                                        <li class="flex items-center gap-2"><i class="fas fa-check text-green-500 text-xs"></i> Implementação de SEO básico</li>
                                        <li class="flex items-center gap-2"><i class="fas fa-check text-green-500 text-xs"></i> Otimizações de performance</li>
                                        <li class="flex items-center gap-2"><i class="fas fa-check text-green-500 text-xs"></i> Configurações de segurança</li>
                                        <li class="flex items-center gap-2"><i class="fas fa-check text-green-500 text-xs"></i> Integração de formulários e e-mails</li>
                                        <li class="flex items-center gap-2"><i class="fas fa-check text-green-500 text-xs"></i> Ferramentas Google (se contratado)</li>
                                        <li class="flex items-center gap-2"><i class="fas fa-check text-green-500 text-xs"></i> Páginas institucionais (briefing)</li>
                                    </ul>
                                </div>
                            </div>
 
                            <form id="checklistForm" class="space-y-6">
                            <?php foreach($checklistJson as $q): ?>
                                <div class="bg-gray-50 border border-gray-200 rounded-lg p-5">
                                    <h4 class="font-bold text-gray-800 mb-4 pb-2 border-b text-blue-800"><?= htmlspecialchars($q['label'] ?? '') ?></h4>
                                    
                                    <?php if(isset($q['type']) && $q['type'] === 'section'): ?>
                                        <div class="space-y-4">
                                        <?php 
                                            // Handle "section" with "fields"
                                            $fields = $q['fields'] ?? [];
                                            foreach($fields as $index => $field): 
                                                $fieldSlug = preg_replace('/[^a-zA-Z0-9_]/', '_', strtolower($field['label'] ?? ''));
                                                $fieldId = ($q['id'] ?? 'sec') . '_' . $fieldSlug;
                                                $savedValue = $checkDataJson[$fieldId] ?? '';
                                                $savedValueHtml = htmlspecialchars(is_array($savedValue) ? implode(', ', $savedValue) : (string)$savedValue);
                                        ?>
                                                <div>
                                                    <label class="block text-sm font-medium text-gray-700 mb-1"><?= htmlspecialchars($field['label'] ?? '') ?></label>
                                                    <?php if(isset($field['type']) && $field['type'] === 'textarea'): ?>
                                                        <textarea name="<?= htmlspecialchars($fieldId) ?>" rows="3" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm p-2 bg-white border"><?= $savedValueHtml ?></textarea>
                                                    <?php else: ?>
                                                        <input type="<?= htmlspecialchars($field['type'] ?? 'text') ?>" name="<?= htmlspecialchars($fieldId) ?>" value="<?= $savedValueHtml ?>" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm p-2 bg-white border">
                                                    <?php endif; ?>
                                                </div>
                                        <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="space-y-3">
                                        <?php 
                                        $opts = $q['options'] ?? [];
                                        $selected = $checkDataJson[$q['id'] ?? ''] ?? [];
                                        if (!is_array($selected)) $selected = [$selected];
                                        if(is_array($opts)) {
                                            foreach($opts as $opt) {
                                                $isChecked = in_array($opt, $selected) ? 'checked' : '';
                                                echo '
                                                <label class="flex items-start gap-3 p-2 bg-white border-gray-100 hover:bg-gray-50 border rounded-lg shadow-sm transition cursor-pointer">
                                                    <input type="checkbox" name="'.htmlspecialchars($q['id']).'[]" value="'.htmlspecialchars($opt).'" class="mt-1 w-5 h-5 rounded border-gray-300 text-blue-600 focus:ring-blue-500" '.$isChecked.'>
                                                    <span class="text-gray-700 font-medium">'.htmlspecialchars($opt).'</span>
                                                </label>';
                                            }
                                        }
                                        ?>
                                        </div>
                                        
                                        <?php if(isset($q['observation_field'])): 
                                            $obsFieldId = ($q['id'] ?? 'chk') . '_obs';
                                            $savedObsValue = $checkDataJson[$obsFieldId] ?? '';
                                            $savedObsValueHtml = htmlspecialchars(is_array($savedObsValue) ? implode(', ', $savedObsValue) : (string)$savedObsValue);
                                            $obsLabel = $q['observation_field']['label'] ?? 'Observações';
                                        ?>
                                            <div class="mt-4 pt-4 border-t border-gray-200">
                                                <label class="block text-sm font-medium text-gray-700 mb-1"><?= htmlspecialchars($obsLabel) ?></label>
                                                <textarea name="<?= htmlspecialchars($obsFieldId) ?>" rows="2" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm p-2 bg-white border"><?= $savedObsValueHtml ?></textarea>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                            </form>
                        <?php else: ?>
                            <?= $content ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <?= $content ?>
                    <?php endif; ?>
                </div>
                
                <!-- Signature Area -->
                <?php if ($doc['status'] === 'accepted'): ?>
                <div class="mt-12 pt-8 border-t-2 border-green-100 mb-8">
                    <div class="bg-green-50 border border-green-200 rounded-lg p-6 flex flex-col sm:flex-row items-center justify-between">
                        <div class="flex items-center mb-4 sm:mb-0">
                            <i class="fas fa-certificate text-green-600 text-4xl mr-4"></i>
                            <div>
                                <p class="font-bold text-green-800 text-lg">Assinado Digitalmente</p>
                                <p class="text-green-700 text-sm opacity-90">IP: <?= $doc['accepted_ip'] ?></p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-green-600 uppercase font-bold tracking-wide">Data do Aceite</p>
                            <p class="text-green-900 font-medium text-lg"><?= date('d/m/Y H:i', strtotime($doc['accepted_at'])) ?></p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
 
                <!-- Company Footer -->
                <div class="mt-auto pt-8 border-t border-gray-200 text-xs text-gray-500">
                    <div class="flex flex-col md:flex-row justify-between gap-4">
                        <div>
                            <p class="font-bold text-gray-700 text-sm"><?= htmlspecialchars($companyName) ?></p>
                            <?php if($companyAddress): ?>
                                <p><?= htmlspecialchars($companyAddress) ?> 
                                <?= $companyCity ? '- ' . htmlspecialchars($companyCity) : '' ?>
                                <?= $companyState ? '/' . htmlspecialchars($companyState) : '' ?>
                                <?= $companyZip ? '- CEP ' . htmlspecialchars($companyZip) : '' ?></p>
                            <?php endif; ?>
                            <?php if($companyCnpj): ?>
                                <p>CNPJ: <?= htmlspecialchars($companyCnpj) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="md:text-right">
                            <?php if($companyPhone): ?>
                                <p><i class="fas fa-phone mr-1"></i> <?= htmlspecialchars($companyPhone) ?></p>
                            <?php endif; ?>
                            <?php if($companyEmail): ?>
                                <p><i class="fas fa-envelope mr-1"></i> <?= htmlspecialchars($companyEmail) ?></p>
                            <?php endif; ?>
                            <?php if($companyWebsite): ?>
                                <p><i class="fas fa-globe mr-1"></i> <a href="<?= htmlspecialchars($companyWebsite) ?>" target="_blank" class="text-blue-600 hover:underline"><?= htmlspecialchars($companyWebsite) ?></a></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if($companyFooterText): ?>
                        <div class="mt-4 pt-4 border-t border-gray-100 text-center text-gray-400 italic">
                            <?= $companyFooterText ?> <!-- Allow HTML in footer text if intended, or htmlspecialchars if not -->
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
 
        <!-- Sidebar (Right) - Actions -->
        <aside class="sidebar no-print shadow-xl z-20">
            <div class="mb-8">
                <h2 class="text-xl font-bold text-gray-900 leading-tight mb-2"><?= htmlspecialchars($doc['title']) ?></h2>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide <?= $statusColor ?>">
                    <?= $statusLabel ?>
                </span>
            </div>
 
            <div class="space-y-4 mb-10 bg-gray-50 p-4 rounded-lg border border-gray-100">
                <?php if ($doc['type'] !== 'CHECKLIST'): ?>
                <div class="flex justify-between border-b border-gray-200 pb-2">
                    <span class="text-gray-500 text-sm">Valor Total</span>
                    <span class="font-bold text-gray-900"><?= $valueFormatted ?></span>
                </div>
                <?php endif; ?>
                <div class="flex justify-between <?= $doc['type'] !== 'CHECKLIST' ? 'border-b border-gray-200 pb-2' : '' ?>">
                    <span class="text-gray-500 text-sm">Criação</span>
                    <span class="font-medium text-gray-900"><?= $date ?></span>
                </div>
                <?php if ($doc['type'] !== 'CHECKLIST'): ?>
                <div class="flex justify-between">
                    <span class="text-gray-500 text-sm">Validade</span>
                    <span class="font-medium text-gray-900"><?= $validUntil ?></span>
                </div>
                <?php endif; ?>
            </div>
 
            <?php if (in_array(strtoupper($doc['status']), ['DRAFT', 'SENT']) && $doc['type'] !== 'CHECKLIST'): ?>
            <div class="space-y-3 mb-8">
                <button onclick="acceptDocument()" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3.5 px-4 rounded-lg shadow-lg hover:shadow-xl transition-all flex justify-center items-center transform hover:-translate-y-0.5">
                    <i class="fas fa-marker mr-2"></i> <?php echo (isset($doc['type']) && $doc['type'] === 'CONTRACT') ? 'ACEITAR CONTRATO' : 'ACEITAR PROPOSTA'; ?>
                </button>
                <button onclick="rejectDocument()" class="w-full bg-white border border-gray-200 text-gray-600 hover:bg-red-50 hover:text-red-600 hover:border-red-200 font-medium py-3 px-4 rounded-lg transition-colors flex justify-center items-center">
                    <i class="fas fa-times mr-2"></i> Recusar
                </button>
            </div>
            <?php endif; ?>
 
            <?php if ($doc['type'] === 'CHECKLIST'): ?>
            <div class="space-y-3 mb-8">
                <button onclick="saveChecklistToAPI()" id="btnSaveChecklist" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 px-4 rounded-lg shadow-lg hover:shadow-xl transition-all flex justify-center items-center transform hover:-translate-y-0.5">
                    <i class="fas fa-save mr-2"></i> Salvar Checklist
                </button>
            </div>
            <?php endif; ?>
 
            <div class="mt-auto space-y-3">
                <button onclick="downloadPDF()" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-4 rounded-lg transition-colors flex justify-center items-center shadow-sm">
                    <i class="fas fa-file-pdf mr-2"></i> Baixar PDF
                </button>
                <button onclick="window.print()" class="w-full bg-gray-800 hover:bg-gray-900 text-white font-medium py-2 px-4 rounded-lg transition-colors flex justify-center items-center shadow-sm">
                    <i class="fas fa-print mr-2"></i> Imprimir
                </button>
                <div class="text-center mt-6 text-xs text-gray-400">
                    <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($companyName) ?></p>
                </div>
            </div>
        </aside>
 
    </div>
 
    <script>
        const docHash = '<?= $hash ?>';
        const docTitle = '<?= htmlspecialchars($doc['title'], ENT_QUOTES) ?>';
 
        function downloadPDF() {
            const element = document.getElementById('element-to-print');
            const opt = {
                margin:       [5, 5, 5, 5], 
                filename:     docTitle + '.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };
 
            // Use html2pdf to download
            html2pdf().set(opt).from(element).save();
        }
 
        function acceptDocument() {
            Swal.fire({
                title: 'Aceitar Proposta?',
                text: "Ao aceitar, você concorda com todos os termos descritos neste documento.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#16a34a',
                cancelButtonColor: '#9ca3af', 
                confirmButtonText: 'Sim, Aceitar!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    performAction('accept');
                }
            });
        }
 
        function rejectDocument() {
            Swal.fire({
                title: 'Recusar Proposta?',
                text: "Tem certeza que deseja recusar esta proposta? O status será atualizado.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626', 
                cancelButtonColor: '#9ca3af',
                confirmButtonText: 'Sim, Recusar',
                cancelButtonText: 'Cancelar',
                input: 'textarea',
                inputPlaceholder: 'Motivo da recusa (opcional)...'
            }).then((result) => {
                if (result.isConfirmed) {
                    performAction('reject', result.value);
                }
            });
        }
 
        function performAction(action, reason = null) {
            Swal.showLoading();
            
            const payload = { hash: docHash };
            if(reason) payload.reason = reason;
 
            $.ajax({
                url: 'api_public_documents.php?action=' + action,
                method: 'POST',
                data: JSON.stringify(payload),
                contentType: 'application/json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire({
                            title: action === 'accept' ? 'Sucesso!' : 'Registrado',
                            text: res.message,
                            icon: 'success',
                            confirmButtonColor: '#16a34a'
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Erro', res.message, 'error');
                    }
                },
                error: function() {
                    Swal.fire('Erro', 'Falha na conexão.', 'error');
                }
            });
        }
 
        function saveChecklistToAPI() {
            const form = document.getElementById('checklistForm');
            if (!form) return;
            
            const formData = new FormData(form);
            const checkData = {};
            for (let [key, value] of formData.entries()) {
                if (key.endsWith('[]')) {
                    const cleanKey = key.replace('[]', '');
                    if (!checkData[cleanKey]) {
                        checkData[cleanKey] = [];
                    }
                    checkData[cleanKey].push(value);
                } else {
                    checkData[key] = value;
                }
            }
            
            const btn = document.getElementById('btnSaveChecklist');
            const oldTxt = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Salvando...';
 
            $.ajax({
                url: 'api_public_documents.php?action=save_checklist',
                method: 'POST',
                data: JSON.stringify({
                    hash: docHash,
                    check_data: JSON.stringify(checkData)
                }),
                contentType: 'application/json',
                success: function(res) {
                    btn.disabled = false;
                    btn.innerHTML = oldTxt;
                    if (res.success) {
                        Swal.fire({
                            title: 'Salvo!',
                            text: 'As marcações do checklist foram salvas.',
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire('Erro', res.message || 'Falha ao salvar', 'error');
                    }
                },
                error: function() {
                    btn.disabled = false;
                    btn.innerHTML = oldTxt;
                    Swal.fire('Erro', 'Falha na conexão.', 'error');
                }
            });
        }
    </script>
</body>
</html>
