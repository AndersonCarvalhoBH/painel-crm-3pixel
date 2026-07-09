<?php
/**
 * Seção de Integrações IA - Versão Final Corrigida
 */

$success = '';
$error = '';
$geminiKey = '';
$openaiKey = '';
$stats = ['total' => 0, 'completed' => 0];

// Processar ações AJAX inline
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    
    try {
        require_once __DIR__ . '/config/database.php';
        $pdo = Database::getInstance()->getConnection();
        
        // Salvar chaves de API
        if ($_POST['ajax_action'] === 'save_keys') {
            $geminiKey = $_POST['gemini_api_key'] ?? '';
            $openaiKey = $_POST['openai_api_key'] ?? '';
            
            if (!empty($geminiKey)) {
                $stmt = $pdo->prepare("INSERT INTO system_config (config_key, config_value) VALUES ('gemini_api_key', ?) ON DUPLICATE KEY UPDATE config_value = ?");
                $stmt->execute([$geminiKey, $geminiKey]);
            }
            
            if (!empty($openaiKey)) {
                $stmt = $pdo->prepare("INSERT INTO system_config (config_key, config_value) VALUES ('openai_api_key', ?) ON DUPLICATE KEY UPDATE config_value = ?");
                $stmt->execute([$openaiKey, $openaiKey]);
            }
            
            echo json_encode(['success' => true, 'message' => 'Chaves de API salvas com sucesso!']);
            exit;
        }
        
        // Testar Gemini
        if ($_POST['ajax_action'] === 'test_gemini') {
            $apiKey = $_POST['api_key'] ?? '';
            
            if (empty($apiKey)) {
                throw new Exception('API Key não fornecida');
            }
            
            $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=" . $apiKey;
            
            $data = [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => 'Responda apenas: OK']
                        ]
                    ]
                ]
            ];
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200) {
                $result = json_decode($response, true);
                if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Conexão com Gemini estabelecida com sucesso!',
                        'response' => $result['candidates'][0]['content']['parts'][0]['text']
                    ]);
                    exit;
                }
            }
            
            throw new Exception('Falha ao conectar com Gemini. Código: ' . $httpCode);
        }
        
        // Testar OpenAI
        if ($_POST['ajax_action'] === 'test_openai') {
            $apiKey = $_POST['api_key'] ?? '';
            
            if (empty($apiKey)) {
                throw new Exception('API Key não fornecida');
            }
            
            $url = "https://api.openai.com/v1/chat/completions";
            
            $data = [
                'model' => 'gpt-4-turbo-preview',
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => 'Responda apenas: OK'
                    ]
                ],
                'max_tokens' => 10
            ];
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200) {
                $result = json_decode($response, true);
                if (isset($result['choices'][0]['message']['content'])) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Conexão com OpenAI estabelecida com sucesso!',
                        'response' => $result['choices'][0]['message']['content']
                    ]);
                    exit;
                }
            }
            
            throw new Exception('Falha ao conectar com OpenAI. Código: ' . $httpCode);
        }
        
        // Salvar prompts
        if ($_POST['ajax_action'] === 'save_prompts') {
            $promptTypes = ['pdr', 'structure', 'layout', 'copy', 'proposal', 'contract'];
            $saved = 0;
            
            foreach ($promptTypes as $type) {
                if (isset($_POST["prompt_$type"])) {
                    $stmt = $pdo->prepare("INSERT INTO system_config (config_key, config_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE config_value = ?");
                    $key = "ai_prompt_$type";
                    $value = $_POST["prompt_$type"];
                    $stmt->execute([$key, $value, $value]);
                    $saved++;
                }
            }
            
            echo json_encode(['success' => true, 'message' => "$saved prompts salvos com sucesso!"]);
            exit;
        }
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Carregar configurações
try {
    require_once __DIR__ . '/config/database.php';
    $pdo = Database::getInstance()->getConnection();
    
    $stmt = $pdo->query("SELECT config_key, config_value FROM system_config WHERE config_key LIKE 'gemini_api_key' OR config_key LIKE 'openai_api_key' OR config_key LIKE 'ai_prompt_%'");
    $configs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $geminiKey = $configs['gemini_api_key'] ?? '';
    $openaiKey = $configs['openai_api_key'] ?? '';
    
    // Prompts
    $prompts = [
        'pdr' => $configs['ai_prompt_pdr'] ?? '',
        'structure' => $configs['ai_prompt_structure'] ?? '',
        'layout' => $configs['ai_prompt_layout'] ?? '',
        'copy' => $configs['ai_prompt_copy'] ?? '',
        'proposal' => $configs['ai_prompt_proposal'] ?? '',
        'contract' => $configs['ai_prompt_contract'] ?? ''
    ];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total, SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed FROM ai_processing_queue");
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $geminiKey = '';
    $openaiKey = '';
    $prompts = ['pdr' => '', 'structure' => '', 'layout' => '', 'copy' => '', 'proposal' => '', 'contract' => ''];
    $stats = ['total' => 0, 'completed' => 0];
}

$geminiConfigured = !empty($geminiKey);
$openaiConfigured = !empty($openaiKey);

// Prompts padrão
$defaultPrompts = [
    'pdr' => 'Você é um analista de sistemas especializado em desenvolvimento web. Com base no briefing abaixo, crie um PDR (Plano de Desenvolvimento e Requisitos) completo e profissional.

{briefing_text}

Crie um PDR detalhado seguindo esta estrutura:

# PDR - {project_name}
## Cliente: {company_name}

### 1. VISÃO GERAL DO PROJETO
- Resumo executivo
- Objetivos principais
- Público-alvo

### 2. ANÁLISE DO BRIEFING
- Entendimento das necessidades
- Pontos-chave identificados

### 3. REQUISITOS FUNCIONAIS
- Lista detalhada de funcionalidades
- Priorização (essencial, importante, desejável)

### 4. REQUISITOS TÉCNICOS
- Tecnologias recomendadas
- Integrações necessárias

Seja detalhado, técnico mas compreensível.',

    'structure' => 'Você é um arquiteto de informação especializado em UX. Com base no briefing abaixo, crie a estrutura completa do site.

{briefing_text}

Crie uma estrutura de site detalhada seguindo este formato:

# ESTRUTURA DO SITE - {project_name}
## Cliente: {company_name}

### 1. MAPA DO SITE
### 2. DETALHAMENTO DAS PÁGINAS

Seja específico sobre cada seção e funcionalidade.',

    'layout' => 'Você é um designer de interfaces especializado em web design. Com base no briefing, crie uma descrição detalhada do layout visual.

{briefing_text}

Crie uma descrição de layout seguindo este formato:

# LAYOUT VISUAL - {project_name}
## Cliente: {company_name}

### 1. IDENTIDADE VISUAL
### 2. LAYOUT DA HOME

Seja muito descritivo visualmente.',

    'copy' => 'Você é um copywriter especializado em marketing digital e SEO. Com base no briefing, crie todos os textos do site.

{briefing_text}

Crie os textos completos focados em conversão e SEO.',

    'proposal' => 'Você é um consultor comercial especializado em projetos web. Com base no briefing, crie uma proposta comercial completa.

{briefing_text}

**IMPORTANTE:** Use o template de proposta existente no sistema como base.

Seja profissional, detalhado e persuasivo.',

    'contract' => 'Você é um advogado especializado em contratos de TI. Com base no briefing, crie um contrato completo.

{briefing_text}

**IMPORTANTE:** Use o template de contrato existente no sistema como base.

Crie um contrato juridicamente sólido.'
];

// Usar prompts do banco ou padrão
foreach ($prompts as $key => $value) {
    if (empty($value)) {
        $prompts[$key] = $defaultPrompts[$key];
    }
}
?>

<!-- Notificação Toast -->
<div id="ai-toast" class="fixed top-4 right-4 z-50 hidden">
    <div class="bg-white rounded-lg shadow-xl border-l-4 p-4 max-w-md">
        <div class="flex items-center gap-3">
            <div id="ai-toast-icon"></div>
            <div class="flex-1">
                <p id="ai-toast-message" class="font-semibold"></p>
            </div>
            <button onclick="hideToast()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
</div>

<div class="bg-white rounded-lg shadow-lg p-6">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">
                <i class="fas fa-robot text-purple-600 mr-2"></i>
                Integrações com IA
            </h2>
            <p class="text-sm text-gray-600 mt-1">Configure APIs e personalize prompts de geração de documentos</p>
        </div>
        <div class="flex gap-2">
            <?php if ($geminiConfigured): ?>
                <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm font-semibold">
                    <i class="fas fa-check-circle mr-1"></i>Gemini Configurado
                </span>
            <?php endif; ?>
            <?php if ($openaiConfigured): ?>
                <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm font-semibold">
                    <i class="fas fa-check-circle mr-1"></i>GPT-4 Configurado
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tabs -->
    <div class="border-b border-gray-200 mb-6">
        <nav class="flex space-x-4">
            <button onclick="showAITab('apis')" id="ai-tab-apis" class="px-4 py-2 border-b-2 border-blue-600 text-blue-600 font-semibold">
                <i class="fas fa-key mr-2"></i>APIs
            </button>
            <button onclick="showAITab('prompts')" id="ai-tab-prompts" class="px-4 py-2 border-b-2 border-transparent text-gray-600 hover:text-gray-800 font-semibold">
                <i class="fas fa-edit mr-2"></i>Prompts (6)
            </button>
            <button onclick="showAITab('stats')" id="ai-tab-stats" class="px-4 py-2 border-b-2 border-transparent text-gray-600 hover:text-gray-800 font-semibold">
                <i class="fas fa-chart-bar mr-2"></i>Estatísticas
            </button>
        </nav>
    </div>

    <!-- Tab: APIs -->
    <div id="ai-content-apis">
        <!-- Estatísticas -->
        <div class="grid md:grid-cols-3 gap-4 mb-8">
            <div class="bg-purple-50 p-4 rounded-lg">
                <div class="text-2xl font-bold text-purple-600"><?= $stats['total'] ?? 0 ?></div>
                <div class="text-sm text-gray-600">Total de Documentos</div>
            </div>
            <div class="bg-green-50 p-4 rounded-lg">
                <div class="text-2xl font-bold text-green-600"><?= $stats['completed'] ?? 0 ?></div>
                <div class="text-sm text-gray-600">Documentos Gerados</div>
            </div>
            <div class="bg-blue-50 p-4 rounded-lg">
                <div class="text-2xl font-bold text-blue-600"><?= $stats['total'] - ($stats['completed'] ?? 0) ?></div>
                <div class="text-sm text-gray-600">Na Fila</div>
            </div>
        </div>

        <!-- Cards de Status -->
        <div class="grid md:grid-cols-2 gap-6 mb-8">
            <!-- Gemini -->
            <div class="border rounded-lg p-6 <?= $geminiConfigured ? 'border-green-500 bg-green-50' : 'border-gray-300' ?>">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">
                        <i class="fab fa-google text-2xl mr-2"></i>Google Gemini
                    </h3>
                    <span class="<?= $geminiConfigured ? 'bg-green-500' : 'bg-gray-400' ?> text-white px-3 py-1 rounded-full text-sm">
                        <i class="fas <?= $geminiConfigured ? 'fa-check' : 'fa-times' ?> mr-1"></i>
                        <?= $geminiConfigured ? 'Configurado' : 'Não Configurado' ?>
                    </span>
                </div>
                
                <div class="space-y-2 text-sm mb-4">
                    <p><strong>Modelo:</strong> gemini-pro</p>
                    <p><strong>Custo:</strong> <span class="text-green-600 font-bold">Gratuito</span></p>
                    <p><strong>Limite:</strong> 60 requisições/minuto</p>
                    <p><strong>Prioridade:</strong> Principal (usa primeiro)</p>
                </div>
            </div>

            <!-- GPT-4 -->
            <div class="border rounded-lg p-6 <?= $openaiConfigured ? 'border-blue-500 bg-blue-50' : 'border-gray-300' ?>">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">
                        <i class="fas fa-brain text-2xl mr-2"></i>OpenAI GPT-4
                    </h3>
                    <span class="<?= $openaiConfigured ? 'bg-blue-500' : 'bg-gray-400' ?> text-white px-3 py-1 rounded-full text-sm">
                        <i class="fas <?= $openaiConfigured ? 'fa-check' : 'fa-times' ?> mr-1"></i>
                        <?= $openaiConfigured ? 'Configurado' : 'Não Configurado' ?>
                    </span>
                </div>
                
                <div class="space-y-2 text-sm mb-4">
                    <p><strong>Modelo:</strong> gpt-4-turbo-preview</p>
                    <p><strong>Custo:</strong> ~$0.03/1K tokens</p>
                    <p><strong>Uso:</strong> Fallback (opcional)</p>
                    <p><strong>Prioridade:</strong> Secundária (se Gemini falhar)</p>
                </div>
            </div>
        </div>

        <!-- Formulário de APIs -->
        <form id="ai-api-form" class="space-y-6">
            <div class="bg-gray-50 p-6 rounded-lg">
                <h3 class="text-lg font-bold mb-4">
                    <i class="fab fa-google mr-2 text-purple-600"></i>Google Gemini API Key
                </h3>
                <input type="text" id="gemini_api_key" name="gemini_api_key" value="<?= htmlspecialchars($geminiKey) ?>"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 font-mono text-sm mb-3"
                       placeholder="AIzaSy...">
                <p class="text-sm text-gray-600 mb-3">
                    <i class="fas fa-info-circle mr-1"></i>
                    Obtenha gratuitamente em: <a href="https://makersuite.google.com/app/apikey" target="_blank" class="text-blue-600 hover:underline font-semibold">makersuite.google.com/app/apikey</a>
                </p>
                <button type="button" onclick="testGemini()" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition">
                    <i class="fas fa-vial mr-2"></i>Testar Conexão
                </button>
            </div>

            <div class="bg-gray-50 p-6 rounded-lg">
                <h3 class="text-lg font-bold mb-4">
                    <i class="fas fa-brain mr-2 text-blue-600"></i>OpenAI GPT-4 API Key (Opcional)
                </h3>
                <input type="text" id="openai_api_key" name="openai_api_key" value="<?= htmlspecialchars($openaiKey) ?>"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 font-mono text-sm mb-3"
                       placeholder="sk-...">
                <p class="text-sm text-gray-600 mb-3">
                    <i class="fas fa-info-circle mr-1"></i>
                    Obtenha em: <a href="https://platform.openai.com/api-keys" target="_blank" class="text-blue-600 hover:underline font-semibold">platform.openai.com/api-keys</a>
                </p>
                <button type="button" onclick="testOpenAI()" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition">
                    <i class="fas fa-vial mr-2"></i>Testar Conexão
                </button>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="bg-purple-600 hover:bg-purple-700 text-white px-6 py-3 rounded-lg font-semibold transition">
                    <i class="fas fa-save mr-2"></i>Salvar Configurações de API
                </button>
            </div>
        </form>
    </div>

    <!-- Tab: Prompts -->
    <div id="ai-content-prompts" class="hidden">
        <div class="mb-6">
            <div class="bg-blue-50 border-l-4 border-blue-400 p-4">
                <p class="text-blue-800">
                    <i class="fas fa-info-circle mr-2"></i>
                    <strong>Personalize os prompts:</strong> Você pode editar cada prompt. Use as variáveis <code class="bg-blue-100 px-2 py-1 rounded">{briefing_text}</code>, <code class="bg-blue-100 px-2 py-1 rounded">{company_name}</code> e <code class="bg-blue-100 px-2 py-1 rounded">{project_name}</code>.
                </p>
            </div>
        </div>

        <form id="ai-prompts-form" class="space-y-6">
            <?php
            $promptConfigs = [
                ['id' => 'pdr', 'title' => 'PDR (Plano de Desenvolvimento)', 'icon' => 'file-alt', 'color' => 'blue', 'desc' => 'Gera análise técnica, requisitos e arquitetura'],
                ['id' => 'structure', 'title' => 'Estrutura do Site', 'icon' => 'sitemap', 'color' => 'green', 'desc' => 'Gera mapa do site, páginas e navegação'],
                ['id' => 'layout', 'title' => 'Descrição de Layout', 'icon' => 'paint-brush', 'color' => 'purple', 'desc' => 'Gera identidade visual, cores e tipografia'],
                ['id' => 'copy', 'title' => 'Copy (Textos do Site)', 'icon' => 'pen-fancy', 'color' => 'yellow', 'desc' => 'Gera textos persuasivos e SEO'],
                ['id' => 'proposal', 'title' => 'Proposta Comercial', 'icon' => 'file-invoice-dollar', 'color' => 'indigo', 'desc' => 'Gera proposta com escopo e valores'],
                ['id' => 'contract', 'title' => 'Contrato', 'icon' => 'file-contract', 'color' => 'red', 'desc' => 'Gera contrato jurídico completo']
            ];
            
            foreach ($promptConfigs as $index => $config):
            ?>
            <div class="border border-gray-200 rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-<?= $config['icon'] ?> text-<?= $config['color'] ?>-600 mr-2"></i>
                        <?= $index + 1 ?>. <?= $config['title'] ?>
                    </h3>
                    <button type="button" onclick="resetPrompt('<?= $config['id'] ?>')" class="text-sm text-gray-600 hover:text-gray-800">
                        <i class="fas fa-undo mr-1"></i>Restaurar Padrão
                    </button>
                </div>
                <textarea name="prompt_<?= $config['id'] ?>" id="prompt_<?= $config['id'] ?>" rows="8" 
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-<?= $config['color'] ?>-500 font-mono text-sm"
                          placeholder="Digite o prompt..."><?= htmlspecialchars($prompts[$config['id']]) ?></textarea>
                <p class="text-xs text-gray-500 mt-2"><?= $config['desc'] ?></p>
            </div>
            <?php endforeach; ?>

            <div class="flex justify-end gap-3">
                <button type="button" onclick="showAITab('apis')" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-6 py-3 rounded-lg font-semibold transition">
                    <i class="fas fa-arrow-left mr-2"></i>Voltar
                </button>
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg font-semibold transition">
                    <i class="fas fa-save mr-2"></i>Salvar Todos os Prompts
                </button>
            </div>
        </form>
    </div>

    <!-- Tab: Estatísticas -->
    <div id="ai-content-stats" class="hidden">
        <div class="grid md:grid-cols-2 gap-6">
            <div class="bg-white border border-gray-200 rounded-lg p-6">
                <h3 class="text-lg font-bold mb-4">
                    <i class="fas fa-chart-line text-blue-600 mr-2"></i>
                    Uso da IA
                </h3>
                <div class="space-y-4">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Total Processado:</span>
                        <span class="text-2xl font-bold text-blue-600"><?= $stats['total'] ?? 0 ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Concluídos:</span>
                        <span class="text-2xl font-bold text-green-600"><?= $stats['completed'] ?? 0 ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Na Fila:</span>
                        <span class="text-2xl font-bold text-yellow-600"><?= $stats['total'] - ($stats['completed'] ?? 0) ?></span>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-lg p-6">
                <h3 class="text-lg font-bold mb-4">
                    <i class="fas fa-info-circle text-purple-600 mr-2"></i>
                    Como Funciona
                </h3>
                <div class="space-y-3 text-sm">
                    <div class="flex items-start gap-2">
                        <i class="fas fa-check-circle text-green-600 mt-1"></i>
                        <div>
                            <strong>1. Cliente preenche briefing</strong>
                            <p class="text-gray-600">Dados coletados via formulário</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fas fa-check-circle text-green-600 mt-1"></i>
                        <div>
                            <strong>2. Sistema processa</strong>
                            <p class="text-gray-600">Prompts montados com dados</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fas fa-check-circle text-green-600 mt-1"></i>
                        <div>
                            <strong>3. IA gera documentos</strong>
                            <p class="text-gray-600">6 documentos criados automaticamente</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fas fa-check-circle text-green-600 mt-1"></i>
                        <div>
                            <strong>4. Revisão e entrega</strong>
                            <p class="text-gray-600">Documentos prontos para uso</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Alternar entre abas
function showAITab(tabName) {
    ['apis', 'prompts', 'stats'].forEach(tab => {
        document.getElementById('ai-content-' + tab).classList.add('hidden');
        document.getElementById('ai-tab-' + tab).classList.remove('border-blue-600', 'text-blue-600');
        document.getElementById('ai-tab-' + tab).classList.add('border-transparent', 'text-gray-600');
    });
    
    document.getElementById('ai-content-' + tabName).classList.remove('hidden');
    document.getElementById('ai-tab-' + tabName).classList.remove('border-transparent', 'text-gray-600');
    document.getElementById('ai-tab-' + tabName).classList.add('border-blue-600', 'text-blue-600');
}

// Prompts padrão
const defaultPrompts = <?= json_encode($defaultPrompts) ?>;

// Restaurar prompt padrão
function resetPrompt(type) {
    if (confirm('Restaurar prompt padrão? Suas alterações serão perdidas.')) {
        document.getElementById('prompt_' + type).value = defaultPrompts[type];
    }
}

// Toast notification
function showToast(message, type = 'success') {
    const toast = document.getElementById('ai-toast');
    const icon = document.getElementById('ai-toast-icon');
    const msg = document.getElementById('ai-toast-message');
    
    const config = {
        success: {
            icon: '<i class="fas fa-check-circle text-green-600 text-2xl"></i>',
            border: 'border-green-500'
        },
        error: {
            icon: '<i class="fas fa-exclamation-circle text-red-600 text-2xl"></i>',
            border: 'border-red-500'
        },
        loading: {
            icon: '<i class="fas fa-spinner fa-spin text-blue-600 text-2xl"></i>',
            border: 'border-blue-500'
        }
    };
    
    icon.innerHTML = config[type].icon;
    msg.textContent = message;
    toast.querySelector('.bg-white').className = `bg-white rounded-lg shadow-xl border-l-4 ${config[type].border} p-4 max-w-md`;
    
    toast.classList.remove('hidden');
    
    if (type !== 'loading') {
        setTimeout(() => toast.classList.add('hidden'), 5000);
    }
}

function hideToast() {
    document.getElementById('ai-toast').classList.add('hidden');
}

// Salvar APIs com AJAX para api_ai_config.php
document.getElementById('ai-api-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const geminiKey = document.getElementById('gemini_api_key').value;
    const openaiKey = document.getElementById('openai_api_key').value;
    
    showToast('Salvando configurações...', 'loading');
    
    try {
        const response = await fetch('api_ai_config.php?action=save_keys', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                gemini_api_key: geminiKey,
                openai_api_key: openaiKey
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => location.reload(), 2000);
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        showToast('Erro ao salvar: ' + error.message, 'error');
    }
});

// Testar Gemini
async function testGemini() {
    const apiKey = document.getElementById('gemini_api_key').value;
    
    if (!apiKey) {
        showToast('Insira a API Key do Gemini primeiro', 'error');
        return;
    }
    
    showToast('Testando conexão com Gemini...', 'loading');
    
    try {
        const response = await fetch('api_ai_config.php?action=test_gemini', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                api_key: apiKey
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('✅ ' + data.message, 'success');
        } else {
            showToast('❌ ' + data.message, 'error');
        }
    } catch (error) {
        showToast('Erro ao testar: ' + error.message, 'error');
    }
}

// Testar OpenAI
async function testOpenAI() {
    const apiKey = document.getElementById('openai_api_key').value;
    
    if (!apiKey) {
        showToast('Insira a API Key do OpenAI primeiro', 'error');
        return;
    }
    
    showToast('Testando conexão com OpenAI...', 'loading');
    
    try {
        const response = await fetch('api_ai_config.php?action=test_openai', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                api_key: apiKey
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('✅ ' + data.message, 'success');
        } else {
            showToast('❌ ' + data.message, 'error');
        }
    } catch (error) {
        showToast('Erro ao testar: ' + error.message, 'error');
    }
}

// Salvar prompts
document.getElementById('ai-prompts-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const formObject = {};
    formData.forEach((value, key) => {
        formObject[key] = value;
    });
    
    showToast('Salvando prompts...', 'loading');
    
    try {
        const response = await fetch('api_ai_config.php?action=save_prompts', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formObject)
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(data.message, 'success');
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        showToast('Erro ao salvar: ' + error.message, 'error');
    }
});
</script>
