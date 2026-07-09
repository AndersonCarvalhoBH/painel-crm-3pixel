<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * Seção de Integrações IA com Editor de Prompts
 */

$success = '';
$error = '';
$geminiKey = '';
$openaiKey = '';
$stats = ['total' => 0, 'completed' => 0];

// Salvar configurações de API
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_ai_config') {
    try {
        require_once __DIR__ . '/config/database.php';
        $pdo = Database::getInstance()->getConnection();
        
        if (!empty($_POST['gemini_api_key'])) {
            $stmt = $pdo->prepare("INSERT INTO system_config (config_key, config_value) VALUES ('gemini_api_key', :value) ON DUPLICATE KEY UPDATE config_value = :value");
            $stmt->execute(['value' => $_POST['gemini_api_key']]);
        }
        
        if (!empty($_POST['openai_api_key'])) {
            $stmt = $pdo->prepare("INSERT INTO system_config (config_key, config_value) VALUES ('openai_api_key', :value) ON DUPLICATE KEY UPDATE config_value = :value");
            $stmt->execute(['value' => $_POST['openai_api_key']]);
        }
        
        $success = 'Configurações de API salvas com sucesso!';
    } catch (Exception $e) {
        $error = 'Erro ao salvar: ' . $e->getMessage();
    }
}

// Salvar prompts
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_prompts') {
    try {
        require_once __DIR__ . '/config/database.php';
        $pdo = Database::getInstance()->getConnection();
        
        $promptTypes = ['pdr', 'structure', 'layout', 'copy', 'proposal', 'contract'];
        
        foreach ($promptTypes as $type) {
            if (isset($_POST["prompt_$type"])) {
                $stmt = $pdo->prepare("INSERT INTO system_config (config_key, config_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE config_value = ?");
                $key = "ai_prompt_$type";
                $value = $_POST["prompt_$type"];
                $stmt->execute([$key, $value, $value]);
            }
        }
        
        $success = 'Prompts salvos com sucesso!';
    } catch (Exception $e) {
        $error = 'Erro ao salvar prompts: ' . $e->getMessage();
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

// Prompts padrão se não existirem no banco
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
- Desafios e oportunidades

### 3. REQUISITOS FUNCIONAIS
- Lista detalhada de funcionalidades
- Priorização (essencial, importante, desejável)

### 4. REQUISITOS TÉCNICOS
- Tecnologias recomendadas
- Integrações necessárias
- Requisitos de hospedagem

### 5. ARQUITETURA PROPOSTA
- Estrutura técnica
- Fluxo de dados
- Segurança

### 6. CRONOGRAMA ESTIMADO
- Fases do projeto
- Prazos estimados
- Marcos importantes

### 7. CONSIDERAÇÕES FINAIS
- Recomendações técnicas
- Próximos passos

Seja detalhado, técnico mas compreensível. Use markdown para formatação.',

    'structure' => 'Você é um arquiteto de informação especializado em UX. Com base no briefing abaixo, crie a estrutura completa do site.

{briefing_text}

Crie uma estrutura de site detalhada seguindo este formato:

# ESTRUTURA DO SITE - {project_name}
## Cliente: {company_name}

### 1. MAPA DO SITE
```
Home
├── Sobre
│   ├── Nossa História
│   └── Equipe
├── Serviços
│   ├── Serviço 1
│   └── Serviço 2
├── Portfólio
├── Blog
└── Contato
```

### 2. DETALHAMENTO DAS PÁGINAS

#### HOME
- Hero Section
- Sobre resumido
- Serviços em destaque
- Depoimentos
- CTA principal

Seja específico sobre cada seção e funcionalidade.',

    'layout' => 'Você é um designer de interfaces especializado em web design. Com base no briefing, crie uma descrição detalhada do layout visual.

{briefing_text}

Crie uma descrição de layout seguindo este formato:

# LAYOUT VISUAL - {project_name}
## Cliente: {company_name}

### 1. IDENTIDADE VISUAL

#### Paleta de Cores
- Cor primária: [sugestão baseada no briefing]
- Cor secundária: [sugestão]
- Cores de apoio: [sugestões]
- Justificativa das escolhas

#### Tipografia
- Fonte principal (títulos): [sugestão]
- Fonte secundária (textos): [sugestão]
- Hierarquia tipográfica

### 2. LAYOUT DA HOME

#### Hero Section
- Descrição visual detalhada
- Elementos principais
- Posicionamento
- Imagens/vídeos sugeridos

Seja muito descritivo visualmente.',

    'copy' => 'Você é um copywriter especializado em marketing digital e SEO. Com base no briefing, crie todos os textos do site.

{briefing_text}

Crie os textos completos seguindo este formato:

# COPY DO SITE - {project_name}
## Cliente: {company_name}

### HOME

#### Hero Section
**Título Principal:** [Título impactante e persuasivo]
**Subtítulo:** [Complemento do título]
**CTA:** [Texto do botão]

#### Sobre (Resumo)
[Parágrafo envolvente sobre a empresa]

### SEO
**Meta Title (Home):** 
**Meta Description (Home):** 
**Keywords principais:** 

Todos os textos devem ser:
- Persuasivos e profissionais
- Otimizados para SEO
- Adaptados ao tom de voz da marca
- Focados em conversão',

    'proposal' => 'Você é um consultor comercial especializado em projetos web. Com base no briefing, crie uma proposta comercial completa e profissional.

{briefing_text}

Crie uma proposta seguindo este formato:

# PROPOSTA COMERCIAL
## {project_name}
### Cliente: {company_name}

---

## 1. APRESENTAÇÃO

Prezado(a) [Nome do Cliente],

[Parágrafo de apresentação da 3 Pixel Design]

## 2. ENTENDIMENTO DO PROJETO

Com base nas informações fornecidas, entendemos que:

[Resumo do briefing]

## 3. OBJETIVOS DO PROJETO

- [Objetivo 1]
- [Objetivo 2]
- [Objetivo 3]

## 4. ESCOPO DO PROJETO

### 4.1 Páginas e Funcionalidades

[Lista detalhada]

## 5. METODOLOGIA DE TRABALHO

### Fase 1: Planejamento (X dias)
- [Atividades]

## 6. CRONOGRAMA

**Prazo Total Estimado:** [X] semanas

## 7. INVESTIMENTO

**Valor do Projeto:** R$ [VALOR]

Seja profissional, detalhado e persuasivo.',

    'contract' => 'Você é um advogado especializado em contratos de prestação de serviços de TI. Com base no briefing e proposta, crie um contrato completo.

{briefing_text}

Crie um contrato seguindo este formato:

# CONTRATO DE PRESTAÇÃO DE SERVIÇOS
## Desenvolvimento de Website

**CONTRATO Nº:** [GERAR_NUMERO]

---

## PARTES

**CONTRATANTE:**
- **Nome/Razão Social:** {company_name}
- **CPF/CNPJ:** [A_PREENCHER]

**CONTRATADA:**
- **Razão Social:** 3 Pixel Design Ltda
- **CNPJ:** [CNPJ_DA_EMPRESA]

---

## CLÁUSULA 1ª - DO OBJETO

O presente contrato tem por objeto a prestação de serviços de desenvolvimento de website.

**Projeto:** {project_name}

## CLÁUSULA 2ª - DAS ESPECIFICAÇÕES TÉCNICAS

2.1. O website será desenvolvido com as seguintes características:
- [Característica 1]
- [Característica 2]

## CLÁUSULA 3ª - DO VALOR E FORMA DE PAGAMENTO

3.1. O valor total dos serviços é de **R$ [VALOR]**.

Crie um contrato juridicamente sólido, claro e profissional.'
];

// Usar prompts do banco ou padrão
foreach ($prompts as $key => $value) {
    if (empty($value)) {
        $prompts[$key] = $defaultPrompts[$key];
    }
}
?>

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

    <?php if ($success): ?>
        <div class="bg-green-50 border-l-4 border-green-400 p-4 mb-6">
            <p class="text-green-700"><i class="fas fa-check-circle mr-2"></i><?= htmlspecialchars($success) ?></p>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bg-red-50 border-l-4 border-red-400 p-4 mb-6">
            <p class="text-red-700"><i class="fas fa-exclamation-triangle mr-2"></i><?= htmlspecialchars($error) ?></p>
        </div>
    <?php endif; ?>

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
                
                <div class="space-y-2 text-sm">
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
                
                <div class="space-y-2 text-sm">
                    <p><strong>Modelo:</strong> gpt-4-turbo-preview</p>
                    <p><strong>Custo:</strong> ~$0.03/1K tokens</p>
                    <p><strong>Uso:</strong> Fallback (opcional)</p>
                    <p><strong>Prioridade:</strong> Secundária (se Gemini falhar)</p>
                </div>
            </div>
        </div>

        <!-- Formulário de APIs -->
        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="save_ai_config">
            
            <div class="bg-gray-50 p-6 rounded-lg">
                <h3 class="text-lg font-bold mb-4">
                    <i class="fab fa-google mr-2 text-purple-600"></i>Google Gemini API Key
                </h3>
                <input type="text" name="gemini_api_key" value="<?= htmlspecialchars($geminiKey) ?>"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 font-mono text-sm"
                       placeholder="AIzaSy...">
                <p class="text-sm text-gray-600 mt-2">
                    <i class="fas fa-info-circle mr-1"></i>
                    Obtenha gratuitamente em: <a href="https://makersuite.google.com/app/apikey" target="_blank" class="text-blue-600 hover:underline font-semibold">makersuite.google.com/app/apikey</a>
                </p>
            </div>

            <div class="bg-gray-50 p-6 rounded-lg">
                <h3 class="text-lg font-bold mb-4">
                    <i class="fas fa-brain mr-2 text-blue-600"></i>OpenAI GPT-4 API Key (Opcional)
                </h3>
                <input type="text" name="openai_api_key" value="<?= htmlspecialchars($openaiKey) ?>"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 font-mono text-sm"
                       placeholder="sk-...">
                <p class="text-sm text-gray-600 mt-2">
                    <i class="fas fa-info-circle mr-1"></i>
                    Obtenha em: <a href="https://platform.openai.com/api-keys" target="_blank" class="text-blue-600 hover:underline font-semibold">platform.openai.com/api-keys</a>
                </p>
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
                    <strong>Personalize os prompts:</strong> Você pode editar cada prompt para ajustar como a IA gera os documentos. Use as variáveis <code class="bg-blue-100 px-2 py-1 rounded">{briefing_text}</code>, <code class="bg-blue-100 px-2 py-1 rounded">{company_name}</code> e <code class="bg-blue-100 px-2 py-1 rounded">{project_name}</code> nos seus prompts.
                </p>
            </div>
        </div>

        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="save_prompts">
            
            <!-- Prompt PDR -->
            <div class="border border-gray-200 rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-file-alt text-blue-600 mr-2"></i>
                        1. PDR (Plano de Desenvolvimento e Requisitos)
                    </h3>
                    <button type="button" onclick="resetPrompt('pdr')" class="text-sm text-gray-600 hover:text-gray-800">
                        <i class="fas fa-undo mr-1"></i>Restaurar Padrão
                    </button>
                </div>
                <textarea name="prompt_pdr" id="prompt_pdr" rows="12" 
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 font-mono text-sm"
                          placeholder="Digite o prompt para PDR..."><?= htmlspecialchars($prompts['pdr']) ?></textarea>
                <p class="text-xs text-gray-500 mt-2">Gera análise técnica, requisitos e arquitetura do projeto</p>
            </div>

            <!-- Prompt Estrutura -->
            <div class="border border-gray-200 rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-sitemap text-green-600 mr-2"></i>
                        2. Estrutura do Site
                    </h3>
                    <button type="button" onclick="resetPrompt('structure')" class="text-sm text-gray-600 hover:text-gray-800">
                        <i class="fas fa-undo mr-1"></i>Restaurar Padrão
                    </button>
                </div>
                <textarea name="prompt_structure" id="prompt_structure" rows="12" 
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 font-mono text-sm"
                          placeholder="Digite o prompt para Estrutura..."><?= htmlspecialchars($prompts['structure']) ?></textarea>
                <p class="text-xs text-gray-500 mt-2">Gera mapa do site, páginas e navegação</p>
            </div>

            <!-- Prompt Layout -->
            <div class="border border-gray-200 rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-paint-brush text-purple-600 mr-2"></i>
                        3. Descrição de Layout
                    </h3>
                    <button type="button" onclick="resetPrompt('layout')" class="text-sm text-gray-600 hover:text-gray-800">
                        <i class="fas fa-undo mr-1"></i>Restaurar Padrão
                    </button>
                </div>
                <textarea name="prompt_layout" id="prompt_layout" rows="12" 
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 font-mono text-sm"
                          placeholder="Digite o prompt para Layout..."><?= htmlspecialchars($prompts['layout']) ?></textarea>
                <p class="text-xs text-gray-500 mt-2">Gera identidade visual, cores, tipografia e componentes UI</p>
            </div>

            <!-- Prompt Copy -->
            <div class="border border-gray-200 rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-pen-fancy text-yellow-600 mr-2"></i>
                        4. Copy (Textos do Site)
                    </h3>
                    <button type="button" onclick="resetPrompt('copy')" class="text-sm text-gray-600 hover:text-gray-800">
                        <i class="fas fa-undo mr-1"></i>Restaurar Padrão
                    </button>
                </div>
                <textarea name="prompt_copy" id="prompt_copy" rows="12" 
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-yellow-500 font-mono text-sm"
                          placeholder="Digite o prompt para Copy..."><?= htmlspecialchars($prompts['copy']) ?></textarea>
                <p class="text-xs text-gray-500 mt-2">Gera todos os textos persuasivos e otimizados para SEO</p>
            </div>

            <!-- Prompt Proposta -->
            <div class="border border-gray-200 rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-file-invoice-dollar text-indigo-600 mr-2"></i>
                        5. Proposta Comercial
                    </h3>
                    <button type="button" onclick="resetPrompt('proposal')" class="text-sm text-gray-600 hover:text-gray-800">
                        <i class="fas fa-undo mr-1"></i>Restaurar Padrão
                    </button>
                </div>
                <textarea name="prompt_proposal" id="prompt_proposal" rows="12" 
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 font-mono text-sm"
                          placeholder="Digite o prompt para Proposta..."><?= htmlspecialchars($prompts['proposal']) ?></textarea>
                <p class="text-xs text-gray-500 mt-2">Gera proposta comercial completa com escopo e valores</p>
            </div>

            <!-- Prompt Contrato -->
            <div class="border border-gray-200 rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-file-contract text-red-600 mr-2"></i>
                        6. Contrato
                    </h3>
                    <button type="button" onclick="resetPrompt('contract')" class="text-sm text-gray-600 hover:text-gray-800">
                        <i class="fas fa-undo mr-1"></i>Restaurar Padrão
                    </button>
                </div>
                <textarea name="prompt_contract" id="prompt_contract" rows="12" 
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 font-mono text-sm"
                          placeholder="Digite o prompt para Contrato..."><?= htmlspecialchars($prompts['contract']) ?></textarea>
                <p class="text-xs text-gray-500 mt-2">Gera contrato jurídico completo com cláusulas</p>
            </div>

            <div class="flex justify-end gap-3">
                <button type="button" onclick="showAITab('apis')" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-6 py-3 rounded-lg font-semibold transition">
                    <i class="fas fa-arrow-left mr-2"></i>Voltar para APIs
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
                            <p class="text-gray-600">Dados são coletados via formulário</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fas fa-check-circle text-green-600 mt-1"></i>
                        <div>
                            <strong>2. Sistema processa</strong>
                            <p class="text-gray-600">Prompts são montados com os dados</p>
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
    // Esconder todas as abas
    document.getElementById('ai-content-apis').classList.add('hidden');
    document.getElementById('ai-content-prompts').classList.add('hidden');
    document.getElementById('ai-content-stats').classList.add('hidden');
    
    // Remover active de todos os botões
    document.getElementById('ai-tab-apis').classList.remove('border-blue-600', 'text-blue-600');
    document.getElementById('ai-tab-apis').classList.add('border-transparent', 'text-gray-600');
    document.getElementById('ai-tab-prompts').classList.remove('border-blue-600', 'text-blue-600');
    document.getElementById('ai-tab-prompts').classList.add('border-transparent', 'text-gray-600');
    document.getElementById('ai-tab-stats').classList.remove('border-blue-600', 'text-blue-600');
    document.getElementById('ai-tab-stats').classList.add('border-transparent', 'text-gray-600');
    
    // Mostrar aba selecionada
    document.getElementById('ai-content-' + tabName).classList.remove('hidden');
    document.getElementById('ai-tab-' + tabName).classList.remove('border-transparent', 'text-gray-600');
    document.getElementById('ai-tab-' + tabName).classList.add('border-blue-600', 'text-blue-600');
}

// Prompts padrão
const defaultPrompts = <?= json_encode($defaultPrompts) ?>;

// Restaurar prompt padrão
function resetPrompt(type) {
    if (confirm('Tem certeza que deseja restaurar o prompt padrão? Suas alterações serão perdidas.')) {
        document.getElementById('prompt_' + type).value = defaultPrompts[type];
    }
}
</script>
