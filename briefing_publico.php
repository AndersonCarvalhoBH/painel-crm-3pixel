<?php
// briefing_publico.php - Página pública para clientes preencherem briefing
require_once __DIR__ . '/config/database.php';

$token = $_GET['token'] ?? '';
$error = '';
$briefing = null;
$templateSnapshot = null;
$savedAnswers = [];

if (!$token) {
    $error = 'Token inválido';
} else {
    try {
        $pdo = Database::getInstance()->getConnection();
        
        // Buscar briefing pelo token (Unified Table)
        $stmt = $pdo->prepare("
            SELECT b.*, p.name as project_name, c.name as client_name, c.email as client_email
            FROM briefings b
            JOIN projects p ON b.project_id = p.id
            JOIN clients c ON p.client_id = c.id
            WHERE b.unique_token = ?
        ");
        $stmt->execute([$token]);
        $briefing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$briefing) {
            $error = 'Briefing não encontrado ou link expirado';
        } else {
            // Extract Snapshot
            $templateSnapshot = json_decode($briefing['template_snapshot'], true);
            
            // Extract Answers
            if ($briefing['answers_json']) {
                $savedAnswers = json_decode($briefing['answers_json'], true);
            }
        }
    } catch (Exception $e) {
        $error = 'Erro ao carregar briefing: ' . $e->getMessage();
    }
}

// API para auto-save e submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if (!$briefing) {
        echo json_encode(['success' => false, 'message' => 'Sessão inválida']);
        exit;
    }
    
    // Obter as respostas do POST
    $answersInput = $_POST['answers'] ?? '{}';
    $answers = json_decode($answersInput, true);
    if (!is_array($answers)) $answers = [];
    $answersJson = json_encode($answers, JSON_UNESCAPED_UNICODE);

    if ($_POST['action'] === 'autosave') {
        try {
            $stmt = $pdo->prepare("UPDATE briefings SET answers_json = ? WHERE unique_token = ?");
            $stmt->execute([$answersJson, $token]);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    if ($_POST['action'] === 'submit') {
        try {
            // Atualizar status e answers
            $stmt = $pdo->prepare("
                UPDATE briefings 
                SET answers_json = ?, completed_at = NOW(), status = 'completed'
                WHERE unique_token = ?
            ");
            $stmt->execute([$answersJson, $token]);
            
            // Sync normalized tables (Optional / Future Work)
            // Ideally we should also populate `briefing_answers` table for internal consistent querying?
            // But `api_briefings.php` (get) reads `briefings` table and doesn't explicitly Join answers table if answers_json is enough?
            // Actually `api_briefings.php` (get) joins NOTHING for answers, assumes answers are where?
            // Let's check `api_briefings.php`...
            // It has logic to fetch answers from specific table? 
            // `api_briefings.php` logic: 
            // It selects `b.*`. If `answers_json` is there, it uses it?
            // Wait, I need to check `api_briefings.php` `get` action.
            
            // NOTIFICATIONS
            $adminEmail = 'contato@3pixeldesign.com.br';
            $subject = 'Novo Briefing Preenchido - ' . ($briefing['project_name'] ?? 'Projeto');
            $message = "Um novo briefing foi preenchido pelo cliente.\n\n";
            $message .= "Cliente: " . ($briefing['client_name'] ?? 'N/A') . "\n";
            $message .= "Projeto: " . ($briefing['project_name'] ?? 'N/A') . "\n";
            $message .= "Template: " . ($templateSnapshot['template_name'] ?? 'N/A') . "\n";
            $message .= "Data: " . date('d/m/Y H:i') . "\n\n";
            $message .= "Acesse o painel para visualizar as respostas.";
            
            $headers = "From: noreply@3pixeldesign.com.br\r\n";
            $headers .= "Reply-To: noreply@3pixeldesign.com.br\r\n";
            
            @mail($adminEmail, $subject, $message, $headers);
            
            
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $templateSnapshot ? htmlspecialchars($templateSnapshot['template_name']) : 'Briefing' ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; }
        ::-webkit-scrollbar-thumb { background: #c1c1c1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #a8a8a8; }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 to-purple-50 min-h-screen py-8 px-4">
    <div class="max-w-3xl mx-auto">
        <!-- Header -->
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-gradient-to-r from-blue-600 to-purple-600 rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg">
                <i class="fas fa-clipboard-list text-white text-2xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-800 mb-2">Briefing</h1>
            <?php if ($briefing): ?>
                <p class="text-gray-600 text-lg">Olá, <span class="font-semibold text-blue-600"><?= htmlspecialchars($briefing['client_name']) ?></span>!</p>
                <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($briefing['project_name']) ?></p>
            <?php endif; ?>
        </div>

        <?php if ($error): ?>
            <!-- Error State -->
            <div class="bg-white rounded-2xl shadow-xl p-8 text-center border-l-4 border-red-500">
                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-exclamation-triangle text-red-600 text-2xl"></i>
                </div>
                <h2 class="text-xl font-bold text-gray-800 mb-2">Ops!</h2>
                <p class="text-gray-600"><?= htmlspecialchars($error) ?></p>
            </div>
        <?php elseif ($briefing && ($briefing['status'] === 'completed' || $briefing['status'] === 'approved')): ?>
            <!-- Completed State -->
            <div class="bg-white rounded-2xl shadow-xl overflow-hidden animate-fade-in-up">
                <div class="bg-gradient-to-r from-green-600 to-emerald-600 px-6 py-6 text-center">
                    <div class="w-16 h-16 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-check-circle text-white text-3xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-white">Briefing Enviado!</h2>
                    <p class="text-green-100 mt-2">Em <?= date('d/m/Y às H:i', strtotime($briefing['completed_at'])) ?></p>
                </div>
                
                <div class="p-8 space-y-6">
                    <div class="bg-green-50 border border-green-200 rounded-xl p-4 flex items-start">
                        <i class="fas fa-info-circle text-green-600 mt-0.5 mr-3"></i>
                        <p class="text-green-800 text-sm">
                            Recebemos suas respostas com sucesso. Nossa equipe analisará e entrará em contato em breve.
                        </p>
                    </div>
                    
                    <div class="border-t border-gray-100 pt-6">
                        <h3 class="font-bold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-list-alt text-gray-400 mr-2"></i>Resumo das Respostas
                        </h3>
                        
                        <div class="space-y-4">
                            <?php
                            $fields = $templateSnapshot['fields'] ?? [];
                            foreach ($fields as $field):
                                $fieldId = $field['field_key'] ?? $field['id'] ?? 'unknown'; // Support field_key
                                $answer = $savedAnswers[$fieldId] ?? '';
                                if (is_array($answer)) $answer = implode(', ', $answer);
                            ?>
                                <div class="group">
                                    <p class="text-sm font-medium text-gray-500 mb-1 group-hover:text-blue-600 transition"><?= htmlspecialchars($field['label']) ?></p>
                                    <div class="text-gray-900 bg-gray-50 rounded-lg p-3 text-sm">
                                        <?= $answer ? nl2br(htmlspecialchars($answer)) : '<em class="text-gray-400">Não respondido</em>' ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php elseif ($briefing): ?>
            <!-- Form -->
            <div class="bg-white rounded-2xl shadow-xl overflow-hidden pb-4">
                <div class="bg-gradient-to-r from-blue-600 to-purple-600 px-6 py-6">
                    <h2 class="text-xl font-bold text-white"><?= htmlspecialchars($templateSnapshot['template_name']) ?></h2>
                    <!-- Description if available in snapshot -->
                </div>

                <form id="briefingForm" class="p-6 space-y-8">
                    <?php
                    $fields = $templateSnapshot['fields'] ?? [];
                    reset($fields); // Ensure iteration starts
                    foreach ($fields as $field):
                        $fieldId = $field['field_key'] ?? $field['id'] ?? uniqid();
                        $required = $field['required'] ?? false;
                        $fieldType = $field['type'] ?? 'text';
                    ?>
                        <div class="bg-gray-50 rounded-xl p-5 border border-gray-100 focus-within:ring-2 focus-within:ring-blue-100 focus-within:border-blue-400 transition-all">
                            <label class="block text-sm font-bold text-gray-700 mb-2">
                                <?= htmlspecialchars($field['label']) ?>
                                <?php if ($required): ?>
                                    <span class="text-red-500 ml-1" title="Obrigatório">*</span>
                                <?php endif; ?>
                            </label>
                            
                            <?php if (isset($field['description']) && $field['description']): ?>
                                <p class="text-xs text-gray-500 mb-3 bg-white p-2 rounded-lg inline-block border border-gray-100">
                                    <i class="far fa-lightbulb text-yellow-500 mr-1"></i>
                                    <?= htmlspecialchars($field['description']) ?>
                                </p>
                            <?php endif; ?>

                            <?php if ($fieldType === 'text'): ?>
                                <input 
                                    type="text" 
                                    name="answers[<?= $fieldId ?>]" 
                                    class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:outline-none transition bg-white"
                                    placeholder="<?= htmlspecialchars($field['placeholder'] ?? '') ?>"
                                    value="<?= htmlspecialchars($savedAnswers[$fieldId] ?? '') ?>"
                                    <?= $required ? 'required' : '' ?>
                                >
                            <?php elseif ($fieldType === 'textarea'): ?>
                                <textarea 
                                    name="answers[<?= $fieldId ?>]" 
                                    rows="4"
                                    class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:outline-none transition bg-white"
                                    placeholder="<?= htmlspecialchars($field['placeholder'] ?? '') ?>"
                                    <?= $required ? 'required' : '' ?>
                                ><?= htmlspecialchars($savedAnswers[$fieldId] ?? '') ?></textarea>
                            <?php elseif ($fieldType === 'select'): ?>
                                <div class="relative">
                                    <select 
                                        name="answers[<?= $fieldId ?>]" 
                                        class="w-full border border-gray-300 rounded-lg px-4 py-3 appearance-none focus:ring-2 focus:ring-blue-500 focus:outline-none transition bg-white"
                                        <?= $required ? 'required' : '' ?>
                                    >
                                        <option value="">Selecione...</option>
                                        <?php foreach ($field['options'] ?? [] as $option): ?>
                                            <option value="<?= htmlspecialchars($option) ?>" <?= ($savedAnswers[$fieldId] ?? '') === $option ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($option) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-gray-500">
                                        <i class="fas fa-chevron-down text-xs"></i>
                                    </div>
                                </div>
                            <?php elseif ($fieldType === 'checkbox'): ?>
                                <div class="space-y-3 bg-white p-3 rounded-lg border border-gray-200">
                                    <?php 
                                    $savedArr = $savedAnswers[$fieldId] ?? [];
                                    if (!is_array($savedArr)) $savedArr = [$savedArr];
                                    foreach ($field['options'] ?? [] as $option): 
                                    ?>
                                        <label class="flex items-center space-x-3 cursor-pointer hover:bg-gray-50 p-1 rounded transition">
                                            <input 
                                                type="checkbox" 
                                                name="answers[<?= $fieldId ?>][]" 
                                                value="<?= htmlspecialchars($option) ?>"
                                                class="w-5 h-5 rounded border-gray-300 text-blue-600 focus:ring-blue-500 transition"
                                                <?= in_array($option, $savedArr) ? 'checked' : '' ?>
                                            >
                                            <span class="text-gray-700 font-medium"><?= htmlspecialchars($option) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php elseif ($fieldType === 'radio'): ?>
                                <div class="space-y-3 bg-white p-3 rounded-lg border border-gray-200">
                                    <?php foreach ($field['options'] ?? [] as $option): ?>
                                        <label class="flex items-center space-x-3 cursor-pointer hover:bg-gray-50 p-1 rounded transition">
                                            <input 
                                                type="radio" 
                                                name="answers[<?= $fieldId ?>]" 
                                                value="<?= htmlspecialchars($option) ?>"
                                                class="w-5 h-5 border-gray-300 text-blue-600 focus:ring-blue-500 transition"
                                                <?= ($savedAnswers[$fieldId] ?? '') === $option ? 'checked' : '' ?>
                                                <?= $required ? 'required' : '' ?>
                                            >
                                            <span class="text-gray-700 font-medium"><?= htmlspecialchars($option) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                    <!-- Footer Actions -->
                    <div class="sticky bottom-0 bg-white/95 backdrop-blur border-t border-gray-200 p-4 -mx-6 -mb-6 mt-8 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.1)] z-10">
                        <div class="flex items-center justify-between">
                            <span id="saveStatus" class="text-sm font-medium text-gray-500 flex items-center">
                                <i class="fas fa-circle text-gray-300 text-xs mr-2"></i>Não salvo
                            </span>
                            <button 
                                type="submit" 
                                id="submitBtn"
                                class="bg-gradient-to-r from-blue-600 to-purple-600 text-white px-8 py-3 rounded-xl font-bold hover:shadow-lg hover:shadow-blue-500/30 transform hover:-translate-y-0.5 transition-all text-sm flex items-center"
                            >
                                <i class="fas fa-paper-plane mr-2"></i>Enviar Briefing
                            </button>
                        </div>
                    </div>
                </form>
                
                <script>
                // Same logic as before, just ensuring selector matches
                let autoSaveTimeout;
                const form = document.getElementById('briefingForm');
                const saveStatus = document.getElementById('saveStatus');
                const submitBtn = document.getElementById('submitBtn');
                
                form.addEventListener('input', () => {
                    clearTimeout(autoSaveTimeout);
                    saveStatus.innerHTML = '<i class="fas fa-circle text-yellow-500 text-xs mr-2 animate-pulse"></i>Salvando...';
                    saveStatus.className = "text-sm font-medium text-yellow-600 flex items-center";
                    
                    autoSaveTimeout = setTimeout(() => {
                        autoSave();
                    }, 2000);
                });
                
                async function autoSave() {
                    const formData = new FormData(form);
                    const answers = {};
                    
                    for (let [key, value] of formData.entries()) {
                        const match = key.match(/answers\[(.+?)\]/);
                        if (match) {
                            const fieldId = match[1];
                            if (answers[fieldId]) {
                                if (!Array.isArray(answers[fieldId])) {
                                    answers[fieldId] = [answers[fieldId]];
                                }
                                answers[fieldId].push(value);
                            } else {
                                answers[fieldId] = value;
                            }
                        }
                    }
                    
                    try {
                        const res = await fetch(window.location.href, {
                            method: 'POST',
                            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                            body: 'action=autosave&answers=' + encodeURIComponent(JSON.stringify(answers))
                        });
                        const data = await res.json();
                        
                        if (data.success) {
                            saveStatus.innerHTML = '<i class="fas fa-check-circle text-green-500 text-xs mr-2"></i>Salvo automaticamente';
                            saveStatus.className = "text-sm font-medium text-green-600 flex items-center";
                        } else {
                            // Silent fail for autosave is often better, but let's show status
                            saveStatus.innerHTML = '<i class="fas fa-exclamation-circle text-red-500 text-xs mr-2"></i>Não salvo';
                        }
                    } catch (e) {
                         // Ignore
                    }
                }
                
                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    if (!confirm('Tem certeza que deseja enviar o briefing? Confirme se preencheu todos os dados corretamente.')) return;
                    
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Enviando...';
                    
                    // Force Autosave First (Synchronously-ish by using same logic but waiting)
                    // Actually, just submit final payload.
                    const formData = new FormData(form);
                    const answers = {};
                    for (let [key, value] of formData.entries()) {
                         const match = key.match(/answers\[(.+?)\]/);
                         if (match) {
                            const fieldId = match[1];
                            if (answers[fieldId]) {
                                if (!Array.isArray(answers[fieldId])) answers[fieldId] = [answers[fieldId]];
                                answers[fieldId].push(value);
                            } else {
                                answers[fieldId] = value;
                            }
                        }
                    }

                    try {
                        const res = await fetch(window.location.href, {
                            method: 'POST',
                            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                            body: 'action=submit&answers=' + encodeURIComponent(JSON.stringify(answers))
                        });
                        const data = await res.json();
                        
                        if (data.success) {
                            window.location.reload();
                        } else {
                            alert('Erro ao enviar: ' + data.message);
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i>Enviar Briefing';
                        }
                    } catch (e) {
                        alert('Erro de conexão ao enviar briefing.');
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i>Enviar Briefing';
                    }
                });
                </script>
            </div>
            
            <p class="text-center text-xs text-gray-400 mt-8 mb-4">
                &copy; <?= date('Y') ?> 3 Pixel Design. Todos os direitos reservados.
            </p>
        <?php endif; ?>
    </div>
</body>
</html>
