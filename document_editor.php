<?php
// document_editor.php - Editor de Documentos (Contratos e Propostas)
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

require_once __DIR__ . '/config/database.php';

$id = $_GET['id'] ?? 0;
$type = $_GET['type'] ?? '';

if (!$id || !$type) {
    die("Documento não especificado.");
}

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    die("Erro de conexão.");
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Editor de Documento | HostManager</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    
    <!-- JS -->
    <script src="https://code.jquery.com/jquery-3.4.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; }
        .note-editor { background: white; border-radius: 8px !important; border: 1px solid #e5e7eb !important; }
        .note-toolbar { background: #f3f4f6 !important; border-bottom: 1px solid #e5e7eb !important; border-top-left-radius: 8px !important; border-top-right-radius: 8px !important; }
    </style>
</head>
<body class="min-h-screen py-8">

    <div class="max-w-5xl mx-auto px-4">
        <!-- Header -->
        <div class="flex items-center justify-between mb-8">
            <div class="flex items-center gap-4">
                <a href="javascript:history.back()" class="w-10 h-10 flex items-center justify-center bg-white rounded-full border border-gray-200 text-gray-400 hover:text-gray-600 hover:shadow-sm transition">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <div>
                    <h1 class="text-2xl font-bold text-gray-900" id="docDisplayTitle">Carregando...</h1>
                    <p class="text-sm text-gray-500">Editando <?= $type === 'CONTRACT' ? 'Contrato' : ($type === 'PROPOSAL' ? 'Proposta' : 'Checklist') ?></p>
                </div>
            </div>
            <div class="flex gap-3">
                <button onclick="saveDocument()" class="px-6 py-2.5 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 shadow-sm hover:shadow-md transition flex items-center gap-2">
                    <i class="fas fa-save"></i> Salvar Alterações
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
            <!-- Sidebar Config -->
            <div class="lg:col-span-1 space-y-6">
                <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                    <h3 class="font-semibold text-gray-900 mb-4 border-b pb-2">Configurações</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Título</label>
                            <input type="text" id="docTitle" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 text-sm">
                        </div>
                        
                        <?php if($type !== 'CHECKLIST'): ?>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Valor (R$)</label>
                            <input type="number" step="0.01" id="docAmount" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 text-sm">
                        </div>
                        <?php endif; ?>

                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Status</label>
                            <select id="docStatus" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 text-sm">
                                <option value="DRAFT">Rascunho</option>
                                <option value="SENT">Enviado</option>
                                <option value="ACCEPTED">Aceito / Assinado</option>
                                <option value="REJECTED">Recusado</option>
                                <option value="CANCELED">Cancelado</option>
                            </select>
                        </div>

                        <?php if($type === 'PROPOSAL'): ?>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Validade / Prazo</label>
                            <input type="date" id="docValidUntil" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 text-sm">
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="bg-blue-50 p-4 rounded-xl border border-blue-100 italic text-xs text-blue-700 leading-relaxed">
                    <i class="fas fa-info-circle mr-1"></i> Você pode usar variáveis como {{client_name}}, {{total_value}}, etc. no conteúdo. Elas serão substituídas ao visualizar o link público.
                </div>
            </div>

            <!-- Editor -->
            <div class="lg:col-span-3">
                <?php if($type === 'CHECKLIST'): ?>
                <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm" id="checklistFormContainer">
                    <div class="flex justify-between items-center mb-4 border-b pb-2">
                        <p class="text-sm font-medium text-gray-600">Editor de Estrutura do Checklist (JSON)</p>
                        <button type="button" onclick="loadExampleJson()" class="text-xs text-blue-600 hover:underline">Carregar Exemplo de SEO/Segurança</button>
                    </div>
                    <textarea id="checklistJsonEditor" class="w-full h-[600px] font-mono text-sm bg-slate-800 text-green-400 p-4 rounded-lg outline-none" spellcheck="false"></textarea>
                </div>
                <?php else: ?>
                <div id="summernote"></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        const docId = <?= json_encode($id) ?>;
        const docType = <?= json_encode($type) ?>;

        $(document).ready(function() {
            // Initialize Editor if not checklist
            if (docType !== 'CHECKLIST') {
                $('#summernote').summernote({
                    placeholder: 'Escreva o conteúdo do documento aqui...',
                    tabsize: 2,
                    height: 600,
                    lang: 'pt-BR',
                    toolbar: [
                        ['style', ['style']],
                        ['font', ['bold', 'underline', 'clear']],
                        ['color', ['color']],
                        ['para', ['ul', 'ol', 'paragraph']],
                        ['table', ['table']],
                        ['insert', ['link', 'picture', 'video']],
                        ['view', ['fullscreen', 'codeview', 'help']]
                    ]
                });
            }

            // Load Data
            loadDocumentData();
        });

        function loadDocumentData() {
            fetch(`api_client_documents.php?action=get&id=${docId}&type=${docType}`)
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        const doc = data.document;
                        document.getElementById('docDisplayTitle').innerText = doc.title;
                        document.getElementById('docTitle').value = doc.title;
                        if (document.getElementById('docAmount')) {
                            document.getElementById('docAmount').value = doc.amount || 0;
                        }
                        document.getElementById('docStatus').value = doc.status;
                        
                        if (docType === 'PROPOSAL' && doc.valid_until) {
                            document.getElementById('docValidUntil').value = doc.valid_until;
                        }

                        if (docType === 'PROPOSAL' && doc.valid_until) {
                            document.getElementById('docValidUntil').value = doc.valid_until;
                        }

                        if (docType === 'CHECKLIST') {
                            let formattedJson = doc.content_html;
                            try {
                                formattedJson = JSON.stringify(JSON.parse(doc.content_html), null, 4);
                            } catch(e) {}
                            document.getElementById('checklistJsonEditor').value = formattedJson;
                        } else {
                            $('#summernote').summernote('code', doc.content_html);
                        }
                    } else {
                        Swal.fire('Erro', data.message, 'error');
                    }
                })
                .catch(err => {
                    console.error(err);
                    Swal.fire('Erro', 'Falha ao carregar documento', 'error');
                });
        }
        
        function loadExampleJson() {
            const example = [
                {
                    "id": "seo_1",
                    "label": "SEO - PROGRAMADOR",
                    "options": [
                        "VERIFICAR SE EXISTE OU CRIAR EMAIL DO GOOGLE",
                        "INSTALAR O PLUGIN YOAST SEO",
                        "Analytics, Search Console, AdSense, Speed",
                        "Linkar o site kit by google com email.",
                        "Cadastrar o site no Google Search Console?",
                        "Configurou o Google Analytics?",
                        "Após publicação habilitou a indexação?",
                        "Enviou o sitemap para os buscadores?"
                    ],
                    "type": "checkbox",
                    "required": false
                },
                {
                    "id": "perf_1",
                    "label": "PERFORMANCE",
                    "options": [
                        "Instalar plugin Smush Pro",
                        "Otimizou todas imagens?",
                        "Instalar WebP Express",
                        "Habilitar cache para dispositivos móveis"
                    ],
                    "type": "checkbox",
                    "required": false
                }
            ];
            document.getElementById('checklistJsonEditor').value = JSON.stringify(example, null, 4);
        }

        function saveDocument() {
            const payload = {
                id: docId,
                type: docType,
                title: document.getElementById('docTitle').value,
                status: document.getElementById('docStatus').value
            };
            
            if (document.getElementById('docAmount')) {
                payload.amount = document.getElementById('docAmount').value;
            }

            if (docType === 'PROPOSAL') {
                payload.valid_until = document.getElementById('docValidUntil').value;
            }

            if (docType === 'CHECKLIST') {
                const jsonText = document.getElementById('checklistJsonEditor').value;
                try {
                    JSON.parse(jsonText);
                    payload.content_html = jsonText;
                    // We don't overwrite check_data (the answers) here since the agency is editing the structure,
                    // although we might need to be careful if IDs changed.
                } catch(e) {
                    Swal.fire('Erro', 'O formato JSON do Checklist é inválido.', 'error');
                    return;
                }
            } else {
                payload.content_html = $('#summernote').summernote('code');
            }

            Swal.fire({
                title: 'Salvando...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            fetch('api_client_documents.php?action=update', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(payload)
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Salvo!',
                        text: 'Documento atualizado com sucesso.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                    document.getElementById('docDisplayTitle').innerText = payload.title;
                } else {
                    Swal.fire('Erro', data.message, 'error');
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire('Erro', 'Falha ao salvar', 'error');
            });
        }
    </script>
</body>
</html>
