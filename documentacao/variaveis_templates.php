<?php
// Proteção de acesso - Apenas usuários autenticados
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Variáveis de Templates - Documentação</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .variable-tag {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 4px 12px;
            border-radius: 6px;
            font-family: 'Courier New', monospace;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 2px 4px rgba(102, 126, 234, 0.3);
        }
        .variable-tag:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(102, 126, 234, 0.4);
        }
        .variable-tag:active {
            transform: scale(0.95);
        }
        .copied-toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #10b981;
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            animation: slideIn 0.3s ease-out;
            z-index: 9999;
        }
        @keyframes slideIn {
            from { transform: translateX(400px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        .category-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border-left: 4px solid;
            transition: all 0.2s;
        }
        .category-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .category-cliente { border-left-color: #3b82f6; }
        .category-projeto { border-left-color: #8b5cf6; }
        .category-valores { border-left-color: #10b981; }
        .category-empresa { border-left-color: #f59e0b; }
        
        table { border-collapse: separate; border-spacing: 0; }
        th { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        tr:hover { background: #f9fafb; }
        .example-box {
            background: #f3f4f6;
            border-left: 3px solid #667eea;
            padding: 16px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-gradient-to-r from-purple-600 to-indigo-700 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-6 py-8">
            <div class="flex items-center gap-4 mb-4">
                <div class="w-14 h-14 bg-white/20 rounded-xl flex items-center justify-center">
                    <i class="fas fa-code text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold">Variáveis de Templates</h1>
                    <p class="text-purple-200 text-sm mt-1">Referência completa para criação de contratos e propostas</p>
                </div>
            </div>
            <div class="flex gap-3 flex-wrap">
                <a href="../admin.php" class="bg-white/20 hover:bg-white/30 backdrop-blur px-4 py-2 rounded-lg text-sm font-medium transition flex items-center gap-2">
                    <i class="fas fa-arrow-left"></i> Voltar para o Painel
                </a>
                <button onclick="window.print()" class="bg-white text-purple-700 hover:bg-purple-50 px-4 py-2 rounded-lg text-sm font-medium transition flex items-center gap-2">
                    <i class="fas fa-print"></i> Imprimir
                </button>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-6 py-8">
        
        <!-- Intro -->
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-6 mb-8">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 bg-blue-500 rounded-lg flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-info-circle text-white text-xl"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-blue-900 mb-2">Como usar as variáveis</h2>
                    <p class="text-blue-800 mb-3">As variáveis são placeholders que serão substituídos automaticamente pelos dados reais ao gerar um documento. Clique em qualquer variável abaixo para copiar.</p>
                    <div class="bg-white rounded-lg p-4 border border-blue-200">
                        <p class="text-sm text-gray-600 mb-2"><strong>Exemplo:</strong></p>
                        <p class="text-sm">Digite no editor: <code class="bg-gray-100 px-2 py-1 rounded">Prezado(a) {{client_name}},</code></p>
                        <p class="text-sm mt-2">Resultado final: <code class="bg-green-50 px-2 py-1 rounded text-green-800">Prezado(a) João Silva Ltda,</code></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Variáveis por Categoria -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            
            <!-- Categoria: Cliente -->
            <div class="category-card category-cliente">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-user text-blue-600"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800">Dados do Cliente</h3>
                </div>
                <table class="w-full text-sm">
                    <thead>
                        <tr>
                            <th class="text-left px-3 py-2 rounded-tl-lg">Variável</th>
                            <th class="text-left px-3 py-2 rounded-tr-lg">Descrição</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b border-gray-100">
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{client_name}}')">{{client_name}}</span></td>
                            <td class="px-3 py-3 text-gray-600">Nome Cliente/Empresa</td>
                        </tr>
                        <tr class="border-b border-gray-100">
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{client_document}}')">{{client_document}}</span></td>
                            <td class="px-3 py-3 text-gray-600">CPF/CNPJ</td>
                        </tr>
                        <tr class="border-b border-gray-100">
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{client_email}}')">{{client_email}}</span></td>
                            <td class="px-3 py-3 text-gray-600">E-mail Cliente</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{client_address}}')">{{client_address}}</span></td>
                            <td class="px-3 py-3 text-gray-600">Endereço Completo</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Categoria: Projeto -->
            <div class="category-card category-projeto">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-folder-open text-purple-600"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800">Dados do Projeto</h3>
                </div>
                <table class="w-full text-sm">
                    <thead>
                        <tr>
                            <th class="text-left px-3 py-2 rounded-tl-lg">Variável</th>
                            <th class="text-left px-3 py-2 rounded-tr-lg">Descrição</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b border-gray-100">
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{project_name}}')">{{project_name}}</span></td>
                            <td class="px-3 py-3 text-gray-600">Nome do Projeto</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{project_domain}}')">{{project_domain}}</span></td>
                            <td class="px-3 py-3 text-gray-600">Domínio</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Categoria: Valores e Datas -->
            <div class="category-card category-valores">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-dollar-sign text-green-600"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800">Valores e Datas</h3>
                </div>
                <table class="w-full text-sm">
                    <thead>
                        <tr>
                            <th class="text-left px-3 py-2 rounded-tl-lg">Variável</th>
                            <th class="text-left px-3 py-2 rounded-tr-lg">Descrição</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b border-gray-100">
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{total_value}}')">{{total_value}}</span></td>
                            <td class="px-3 py-3 text-gray-600">Valor Total</td>
                        </tr>
                        <tr class="border-b border-gray-100">
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{current_date}}')">{{current_date}}</span></td>
                            <td class="px-3 py-3 text-gray-600">Data Atual</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{valid_until}}')">{{valid_until}}</span></td>
                            <td class="px-3 py-3 text-gray-600">Validade Proposta</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Categoria: Empresa -->
            <div class="category-card category-empresa">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-building text-orange-600"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800">Dados da Empresa</h3>
                </div>
                <table class="w-full text-sm">
                    <thead>
                        <tr>
                            <th class="text-left px-3 py-2 rounded-tl-lg">Variável</th>
                            <th class="text-left px-3 py-2 rounded-tr-lg">Descrição</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b border-gray-100">
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{company_name}}')">{{company_name}}</span></td>
                            <td class="px-3 py-3 text-gray-600">Nome da Empresa</td>
                        </tr>
                        <tr class="border-b border-gray-100">
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{company_email}}')">{{company_email}}</span></td>
                            <td class="px-3 py-3 text-gray-600">E-mail da Empresa</td>
                        </tr>
                        <tr class="border-b border-gray-100">
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{company_cnpj}}')">{{company_cnpj}}</span></td>
                            <td class="px-3 py-3 text-gray-600">CNPJ da Empresa</td>
                        </tr>
                        <tr class="border-b border-gray-100">
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{company_address}}')">{{company_address}}</span></td>
                            <td class="px-3 py-3 text-gray-600">Endereço da Empresa</td>
                        </tr>
                        <tr class="border-b border-gray-100">
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{company_phone}}')">{{company_phone}}</span></td>
                            <td class="px-3 py-3 text-gray-600">Telefone da Empresa</td>
                        </tr>
                        <tr class="border-b border-gray-100">
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{company_website}}')">{{company_website}}</span></td>
                            <td class="px-3 py-3 text-gray-600">Website da Empresa</td>
                        </tr>
                        <tr class="border-b border-gray-100">
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{company_logo}}')">{{company_logo}}</span></td>
                            <td class="px-3 py-3 text-gray-600">Logo da Empresa (URL)</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-3"><span class="variable-tag" onclick="copyVariable('{{company_footer_text}}')">{{company_footer_text}}</span></td>
                            <td class="px-3 py-3 text-gray-600">Texto Rodapé Empresa</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Exemplo Completo -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-8">
            <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                <i class="fas fa-lightbulb text-yellow-500"></i> Exemplo de Template Completo
            </h3>
            <div class="example-box">
                <pre class="whitespace-pre-wrap text-gray-700">
<strong>CONTRATO DE PRESTAÇÃO DE SERVIÇOS</strong>

<strong>CONTRATANTE:</strong> {{client_name}}
<strong>CPF/CNPJ:</strong> {{client_document}}
<strong>E-mail:</strong> {{client_email}}
<strong>Endereço:</strong> {{client_address}}

<strong>CONTRATADA:</strong> {{company_name}}
<strong>CNPJ:</strong> {{company_cnpj}}
<strong>E-mail:</strong> {{company_email}}
<strong>Telefone:</strong> {{company_phone}}
<strong>Website:</strong> {{company_website}}

<strong>OBJETO DO CONTRATO</strong>
Desenvolvimento e manutenção do projeto: <strong>{{project_name}}</strong>
Domínio: {{project_domain}}

<strong>VALOR</strong>
Valor total dos serviços: <strong>R$ {{total_value}}</strong>

<strong>VIGÊNCIA</strong>
Este contrato entra em vigor na data: {{current_date}}

{{company_footer_text}}
                </pre>
            </div>
        </div>

        <!-- Dicas -->
        <div class="bg-gradient-to-r from-purple-50 to-indigo-50 border border-purple-200 rounded-xl p-6">
            <h3 class="text-lg font-bold text-purple-900 mb-3 flex items-center gap-2">
                <i class="fas fa-magic"></i> Dicas Avançadas
            </h3>
            <ul class="space-y-2 text-purple-800">
                <li class="flex items-start gap-2">
                    <i class="fas fa-check-circle text-purple-600 mt-1"></i>
                    <span>Use <code class="bg-white px-2 py-0.5 rounded">{{company_logo}}</code> em tags <code class="bg-white px-2 py-0.5 rounded">&lt;img&gt;</code> para inserir o logo da empresa</span>
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-check-circle text-purple-600 mt-1"></i>
                    <span>Combine variáveis com formatação HTML para criar documentos profissionais</span>
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-check-circle text-purple-600 mt-1"></i>
                    <span>Os valores da empresa vêm das <a href="../admin.php#configuracoes" class="underline font-semibold">Configurações do Sistema</a></span>
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-check-circle text-purple-600 mt-1"></i>
                    <span>Variáveis não encontradas serão substituídas por texto vazio</span>
                </li>
            </ul>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 mt-12 py-6">
        <div class="max-w-7xl mx-auto px-6 text-center text-gray-500 text-sm">
            <p>© 2026 3 Pixel Design - Sistema de Gestão CRM</p>
            <p class="mt-1">Última atualização: <?= date('d/m/Y') ?></p>
        </div>
    </footer>

    <!-- Toast Container -->
    <div id="toast-container"></div>

    <!-- JavaScript -->
    <script>
        function copyVariable(variable) {
            // Copy to clipboard
            navigator.clipboard.writeText(variable).then(() => {
                showToast(`✅ Copiado: ${variable}`);
            }).catch(err => {
                // Fallback for older browsers
                const textarea = document.createElement('textarea');
                textarea.value = variable;
                document.body.appendChild(textarea);
                textarea.select();
                document.execCommand('copy');
                document.body.removeChild(textarea);
                showToast(`✅ Copiado: ${variable}`);
            });
        }

        function showToast(message) {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = 'copied-toast';
            toast.innerHTML = `<i class="fas fa-check-circle mr-2"></i>${message}`;
            container.appendChild(toast);

            setTimeout(() => {
                toast.style.animation = 'slideIn 0.3s ease-out reverse';
                setTimeout(() => toast.remove(), 300);
            }, 2000);
        }

        // Print styles
        window.addEventListener('beforeprint', () => {
            document.querySelectorAll('.variable-tag').forEach(tag => {
                tag.style.background = '#667eea';
                tag.style.color = 'white';
            });
        });
    </script>
</body>
</html>
