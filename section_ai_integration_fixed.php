<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * Seção de Integrações IA - Versão Corrigida
 * Com AJAX, notificações e testes de API
 */

$geminiKey = '';
$openaiKey = '';
$stats = ['total' => 0, 'completed' => 0];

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

// Prompts padrão (mesmos de antes)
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

**IMPORTANTE:** Use o template de proposta existente no sistema como base. Preencha as variáveis do template com os dados do briefing.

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

**IMPORTANTE:** Use o template de contrato existente no sistema como base. Preencha as cláusulas com os dados específicos do projeto.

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
            <button onclick="showAITab('templates')" id="ai-tab-templates" class="px-4 py-2 border-b-2 border-transparent text-gray-600 hover:text-gray-800 font-semibold">
                <i class="fas fa-file-alt mr-2"></i>Templates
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

        <!-- Formulário de APIs com AJAX -->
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

    <!-- Tab: Prompts (mesmo conteúdo de antes, mas com AJAX) -->
    <div id="ai-content-prompts" class="hidden">
        <div class="mb-6">
            <div class="bg-blue-50 border-l-4 border-blue-400 p-4">
                <p class="text-blue-800">
                    <i class="fas fa-info-circle mr-2"></i>
                    <strong>Personalize os prompts:</strong> Você pode editar cada prompt para ajustar como a IA gera os documentos. Use as variáveis <code class="bg-blue-100 px-2 py-1 rounded">{briefing_text}</code>, <code class="bg-blue-100 px-2 py-1 rounded">{company_name}</code> e <code class="bg-blue-100 px-2 py-1 rounded">{project_name}</code> nos seus prompts.
                </p>
                <p class="text-blue-800 mt-2">
                    <i class="fas fa-lightbulb mr-2"></i>
                    <strong>Templates:</strong> Para Proposta e Contrato, a IA usará os templates existentes na aba "Templates" como base.
                </p>
            </div>
        </div>

        <form id="ai-prompts-form" class="space-y-6">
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
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-3 mb-3">
                    <p class="text-sm text-yellow-800">
                        <i class="fas fa-lightbulb mr-2"></i>
                        <strong>Dica:</strong> A IA usará o template de proposta da aba "Templates" como base
                    </p>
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
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-3 mb-3">
                    <p class="text-sm text-yellow-800">
                        <i class="fas fa-lightbulb mr-2"></i>
                        <strong>Dica:</strong> A IA usará o template de contrato da aba "Templates" como base
                    </p>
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

    <!-- Tab: Templates -->
    <div id="ai-content-templates" class="hidden">
        <div class="bg-blue-50 border-l-4 border-blue-400 p-4 mb-6">
            <p class="text-blue-800">
                <i class="fas fa-info-circle mr-2"></i>
                <strong>Templates de Documentos:</strong> Gerencie os templates de Proposta e Contrato que a IA usará como base para gerar documentos personalizados.
            </p>
        </div>

        <div class="grid md:grid-cols-2 gap-6">
            <!-- Card Propostas -->
            <div class="border border-gray-200 rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">
                        <i class="fas fa-file-invoice-dollar text-indigo-600 mr-2"></i>
                        Templates de Proposta
                    </h3>
                    <button onclick="manageTemplates('PROPOSAL')" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                        <i class="fas fa-edit mr-2"></i>Gerenciar
                    </button>
                </div>
                <p class="text-sm text-gray-600 mb-4">
                    Templates de propostas comerciais que a IA usará como estrutura base.
                </p>
                <div id="proposal-templates-list" class="space-y-2">
                    <p class="text-sm text-gray-500">Carregando...</p>
                </div>
            </div>

            <!-- Card Contratos -->
            <div class="border border-gray-200 rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">
                        <i class="fas fa-file-contract text-red-600 mr-2"></i>
                        Templates de Contrato
                    </h3>
                    <button onclick="manageTemplates('CONTRACT')" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                        <i class="fas fa-edit mr-2"></i>Gerenciar
                    </button>
                </div>
                <p class="text-sm text-gray-600 mb-4">
                    Templates de contratos jurídicos que a IA usará como estrutura base.
                </p>
                <div id="contract-templates-list" class="space-y-2">
                    <p class="text-sm text-gray-500">Carregando...</p>
                </div>
            </div>
        </div>

        <div class="mt-6 p-6 bg-yellow-50 rounded-lg border border-yellow-200">
            <h3 class="text-lg font-bold text-yellow-900 mb-4">
                <i class="fas fa-lightbulb mr-2"></i>Como Funciona a Integração
            </h3>
            
            <div class="space-y-3 text-sm text-yellow-800">
                <div class="flex items-start gap-3">
                    <i class="fas fa-check-circle text-yellow-600 mt-1"></i>
                    <div>
                        <strong>1. Template como Base:</strong> A IA carrega o template de Proposta ou Contrato
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <i class="fas fa-check-circle text-yellow-600 mt-1"></i>
                    <div>
                        <strong>2. Dados do Briefing:</strong> Informações do cliente são extraídas do briefing
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <i class="fas fa-check-circle text-yellow-600 mt-1"></i>
                    <div>
                        <strong>3. IA Personaliza:</strong> O template é preenchido com dados específicos do projeto
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <i class="fas fa-check-circle text-yellow-600 mt-1"></i>
                    <div>
                        <strong>4. Documento Final:</strong> Proposta ou Contrato pronto para revisão e envio
                    </div>
                </div>
            </div>
        </div>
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
    ['apis', 'prompts', 'templates', 'stats'].forEach(tab => {
        document.getElementById('ai-content-' + tab).classList.add('hidden');
        document.getElementById('ai-tab-' + tab).classList.remove('border-blue-600', 'text-blue-600');
        document.getElementById('ai-tab-' + tab).classList.add('border-transparent', 'text-gray-600');
    });
    
    // Mostrar aba selecionada
    document.getElementById('ai-content-' + tabName).classList.remove('hidden');
    document.getElementById('ai-tab-' + tabName).classList.remove('border-transparent', 'text-gray-600');
    document.getElementById('ai-tab-' + tabName).classList.add('border-blue-600', 'text-blue-600');
    
    // Carregar templates se necessário
    if (tabName === 'templates') {
        loadTemplates();
    }
}

// Prompts padrão
const defaultPrompts = <?= json_encode($defaultPrompts) ?>;

// Restaurar prompt padrão
function resetPrompt(type) {
    if (confirm('Tem certeza que deseja restaurar o prompt padrão? Suas alterações serão perdidas.')) {
        document.getElementById('prompt_' + type).value = defaultPrompts[type];
    }
}

// Toast notification
function showToast(message, type = 'success') {
    const toast = document.getElementById('ai-toast');
    const icon = document.getElementById('ai-toast-icon');
    const msg = document.getElementById('ai-toast-message');
    
    // Ícones e cores
    const config = {
        success: {
            icon: '<i class="fas fa-check-circle text-green-600 text-2xl"></i>',
            border: 'border-green-500'
        },
        error: {
            icon: '<i class="fas fa-exclamation-circle text-red-600 text-2xl"></i>',
            border: 'border-red-500'
        },
        info: {
            icon: '<i class="fas fa-info-circle text-blue-600 text-2xl"></i>',
            border: 'border-blue-500'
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
        setTimeout(() => {
            toast.classList.add('hidden');
        }, 5000);
    }
}

function hideToast() {
    document.getElementById('ai-toast').classList.add('hidden');
}

// Salvar APIs com AJAX
document.getElementById('ai-api-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const geminiKey = document.getElementById('gemini_api_key').value;
    const openaiKey = document.getElementById('openai_api_key').value;
    
    showToast('Salvando configurações...', 'loading');
    
    try {
        const response = await fetch('api_ai_config.php?action=save_keys', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                gemini_api_key: geminiKey,
                openai_api_key: openaiKey
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(data.message, 'success');
            // Recarregar página após 2 segundos para atualizar status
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
        showToast('Por favor, insira a API Key do Gemini primeiro', 'error');
        return;
    }
    
    showToast('Testando conexão com Gemini...', 'loading');
    
    try {
        const response = await fetch('api_ai_config.php?action=test_gemini', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({api_key: apiKey})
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
        showToast('Por favor, insira a API Key do OpenAI primeiro', 'error');
        return;
    }
    
    showToast('Testando conexão com OpenAI...', 'loading');
    
    try {
        const response = await fetch('api_ai_config.php?action=test_openai', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({api_key: apiKey})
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

// Salvar prompts com AJAX
document.getElementById('ai-prompts-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = {};
    formData.forEach((value, key) => data[key] = value);
    
    showToast('Salvando prompts...', 'loading');
    
    try {
        const response = await fetch('api_ai_config.php?action=save_prompts', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast(result.message, 'success');
        } else {
            showToast(result.message, 'error');
        }
    } catch (error) {
        showToast('Erro ao salvar prompts: ' + error.message, 'error');
    }
});

// Carregar templates
async function loadTemplates() {
    try {
        // Carregar propostas
        const proposalResponse = await fetch('api_document_templates.php?action=list&type=PROPOSAL');
        const proposalData = await proposalResponse.json();
        
        const proposalList = document.getElementById('proposal-templates-list');
        if (proposalData.success && proposalData.templates.length > 0) {
            proposalList.innerHTML = proposalData.templates.map(t => `
                <div class="flex items-center justify-between p-2 bg-gray-50 rounded">
                    <span class="text-sm">${t.name}</span>
                    <span class="text-xs ${t.is_active ? 'text-green-600' : 'text-gray-400'}">
                        ${t.is_active ? 'Ativo' : 'Inativo'}
                    </span>
                </div>
            `).join('');
        } else {
            proposalList.innerHTML = '<p class="text-sm text-gray-500">Nenhum template encontrado</p>';
        }
        
        // Carregar contratos
        const contractResponse = await fetch('api_document_templates.php?action=list&type=CONTRACT');
        const contractData = await contractResponse.json();
        
        const contractList = document.getElementById('contract-templates-list');
        if (contractData.success && contractData.templates.length > 0) {
            contractList.innerHTML = contractData.templates.map(t => `
                <div class="flex items-center justify-between p-2 bg-gray-50 rounded">
                    <span class="text-sm">${t.name}</span>
                    <span class="text-xs ${t.is_active ? 'text-green-600' : 'text-gray-400'}">
                        ${t.is_active ? 'Ativo' : 'Inativo'}
                    </span>
                </div>
            `).join('');
        } else {
            contractList.innerHTML = '<p class="text-sm text-gray-500">Nenhum template encontrado</p>';
        }
    } catch (error) {
        console.error('Erro ao carregar templates:', error);
    }
}

// Gerenciar templates (redirecionar para seção específica)
function manageTemplates(type) {
    // Aqui você pode implementar um modal ou redirecionar para uma página específica
    showToast('Funcionalidade de gerenciamento de templates em desenvolvimento', 'info');
    // TODO: Implementar modal ou redirecionamento
}
</script>
