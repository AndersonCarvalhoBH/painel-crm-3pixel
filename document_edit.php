<?php
// document_edit.php - Editor de Documentos
require_once __DIR__ . '/config/database.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$id = $_GET['id'] ?? 0;
if (!$id) {
    header('Location: proposals.php');
    exit;
}

// Fetch document
try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ?");
    $stmt->execute([$id]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$doc) {
        die("Documento não encontrado.");
    }
} catch (Exception $e) {
    die("Erro: " . $e->getMessage());
}

$pageTitle = "Editar " . ($doc['type'] === 'proposal' ? 'Proposta' : 'Contrato');
$activeMenu = 'proposals';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <!-- Styles -->
    <meta name="theme-color" content="#2563eb">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- TinyMCE (Open Source via JSDelivr) -->
    <script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.2/tinymce.min.js"></script>
    
    <style>body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }</style>
</head>
<body class="flex h-screen overflow-hidden bg-gray-50">

    <?php include __DIR__ . '/partials/admin_sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <!-- Header -->
        <header class="bg-white border-b border-gray-200 h-16 flex items-center justify-between px-6 shrink-0 z-10">
             <div class="flex items-center">
                 <a href="proposals.php" class="text-gray-500 hover:text-gray-700 mr-4"><i class="fas fa-arrow-left"></i></a>
                 <h1 class="text-xl font-bold text-gray-800"><?= htmlspecialchars($doc['title']) ?></h1>
                 <span class="ml-4 px-2 py-0.5 rounded text-xs font-semibold bg-gray-100 text-gray-600 uppercase"><?= $doc['status'] ?></span>
             </div>
             <div class="flex space-x-3">
                 <button onclick="showVariables()" type="button" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-2 rounded-lg text-sm font-medium transition-colors flex items-center shadow-sm" title="Ver Variáveis Disponíveis">
                    <i class="fas fa-code mr-2"></i> Variáveis
                 </button>
                 <button onclick="insertServiceTable()" type="button" class="bg-white border hover:bg-gray-50 text-gray-700 px-3 py-2 rounded-lg text-sm font-medium transition-colors flex items-center shadow-sm">
                    <i class="fas fa-table mr-2"></i> Tabela
                 </button>
                 <button onclick="openEmailModal()" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors flex items-center shadow-sm">
                    <i class="fas fa-paper-plane mr-2"></i> Enviar
                 </button>
                 <a href="view_document.php?h=<?= $doc['hash'] ?>" target="_blank" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition-colors flex items-center shadow-sm">
                    <i class="fas fa-external-link-alt mr-2"></i> Link
                 </a>
                 <button onclick="deleteDocument()" type="button" class="bg-red-50 hover:bg-red-100 text-red-600 px-4 py-2 rounded-lg text-sm font-medium transition-colors flex items-center shadow-sm border border-red-200">
                     <i class="fas fa-trash-alt mr-2"></i> Excluir
                 </button>
                 <button onclick="saveDocument()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors flex items-center shadow-sm">
                    <i class="fas fa-save mr-2"></i> Salvar
                 </button>
             </div>
        </header>

        <!-- Content -->
        <div class="flex-1 overflow-y-auto p-6">
            <div class="max-w-5xl mx-auto space-y-6">
                
                <!-- Settings Card -->
                <div class="bg-white rounded-lg shadow p-6 grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Título</label>
                        <input type="text" id="docTitle" value="<?= htmlspecialchars($doc['title']) ?>" class="block w-full border border-gray-300 rounded-md shadow-sm h-10 px-3 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Valor (R$)</label>
                        <input type="number" step="0.01" id="docValue" value="<?= htmlspecialchars($doc['value']) ?>" class="block w-full border border-gray-300 rounded-md shadow-sm h-10 px-3 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Validade</label>
                        <input type="date" id="docValidUntil" value="<?= htmlspecialchars($doc['valid_until'] ?? '') ?>" class="block w-full border border-gray-300 rounded-md shadow-sm h-10 px-3 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    </div>
                </div>

                <!-- Editor -->
                <div class="bg-white rounded-lg shadow">
                    <textarea id="editor"><?= htmlspecialchars($doc['content']) ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- Email Modal -->
    <div id="modalEmail" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900 bg-opacity-50 hidden">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-md mx-4 p-6">
            <h3 class="text-xl font-bold mb-4">Enviar Proposta</h3>
            <form id="formEmail" onsubmit="sendEmail(event)">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Para (Email)</label>
                    <input type="email" id="emailTo" required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm h-10 px-3">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Link Público (pré-preenchido)</label>
                    <input type="text" id="emailLink" readonly class="mt-1 block w-full bg-gray-50 border border-gray-300 rounded-md shadow-sm h-10 px-3 text-gray-500 text-sm">
                </div>
                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="$('#modalEmail').addClass('hidden')" class="px-4 py-2 border rounded text-gray-700 hover:bg-gray-50">Cancelar</button>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700 flex items-center">
                        <span id="btnSendText">Enviar Email</span>
                        <i id="btnSendLoading" class="fas fa-spinner fa-spin ml-2 hidden"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const publicLink = window.location.origin + '/view_document.php?h=<?= $doc['hash'] ?>';

        function openEmailModal() {
            $('#emailLink').val(publicLink);
            
            if (!$('#emailTo').val()) {
                $.get('api_documents.php', { action: 'get_target_email', id: <?= $id ?> }, function(res) {
                    if (res.success && res.email) {
                        $('#emailTo').val(res.email);
                    }
                }, 'json');
            }
            $('#modalEmail').removeClass('hidden');
        }

        function sendEmail(e) {
            e.preventDefault();
            const btn = $(e.target).find('button[type="submit"]');
            const text = $('#btnSendText');
            const load = $('#btnSendLoading');
            
            text.text('Enviando...');
            load.removeClass('hidden');
            btn.prop('disabled', true);
            
            const data = {
                id: <?= $id ?>,
                email: $('#emailTo').val(),
                link: publicLink
            };
            
            $.ajax({
                url: 'api_documents.php?action=send_email',
                method: 'POST',
                data: JSON.stringify(data),
                contentType: 'application/json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Enviado!',
                            text: 'Email enviado com sucesso.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                        $('#modalEmail').addClass('hidden');
                    } else {
                        Swal.fire('Erro', res.message, 'error');
                    }
                },
                error: function() {
                    Swal.fire('Erro', 'Falha ao enviar.', 'error');
                },
                complete: function() {
                    text.text('Enviar Email');
                    load.addClass('hidden');
                    btn.prop('disabled', false);
                }
            });
        }

        function insertServiceTable() {
            const html = `
                <p>&nbsp;</p>
                <table style="border-collapse: collapse; width: 100%; border: 1px solid #e5e7eb;" border="1">
                    <thead>
                        <tr style="background-color: #f9fafb;">
                            <th style="padding: 12px; border: 1px solid #e5e7eb; text-align: left;">Item / Serviço</th>
                            <th style="padding: 12px; border: 1px solid #e5e7eb; text-align: left;">Descrição</th>
                            <th style="padding: 12px; border: 1px solid #e5e7eb; width: 150px; text-align: right;">Valor (R$)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="padding: 12px; border: 1px solid #e5e7eb;">Serviço Exemplo</td>
                            <td style="padding: 12px; border: 1px solid #e5e7eb;">Detalhes...</td>
                            <td style="padding: 12px; border: 1px solid #e5e7eb; text-align: right;">0,00</td>
                        </tr>
                    </tbody>
                </table>
                <p>&nbsp;</p>
            `;
            tinymce.activeEditor.insertContent(html);
        }

        function showVariables() {
            Swal.fire({
                title: 'Variáveis do Sistema',
                html: `
                    <div class="text-left text-sm space-y-2">
                        <p class="mb-4 text-gray-600">Copie e cole os códigos abaixo no seu documento. Eles serão substituídos automaticamente pelos dados reais ao visualizar.</p>
                        
                        <div class="grid grid-cols-2 gap-2 font-mono bg-gray-50 p-3 rounded">
                            <div class="text-blue-600 font-bold select-all">{{project_name}}</div>
                            <div class="text-gray-500">Nome do Projeto (Título)</div>
                            
                            <div class="text-blue-600 font-bold select-all">{{client_name}}</div>
                            <div class="text-gray-500">Nome do Cliente</div>

                            <div class="text-blue-600 font-bold select-all">{{total_value}}</div>
                            <div class="text-gray-500">Valor Total (Formatado)</div>

                            <div class="text-blue-600 font-bold select-all">{{valid_until}}</div>
                            <div class="text-gray-500">Data de Validade</div>
                            
                            <div class="text-blue-600 font-bold select-all">{{created_at}}</div>
                            <div class="text-gray-500">Data de Criação</div>
                        </div>
                    </div>
                `,
                confirmButtonText: 'Fechar',
                confirmButtonColor: '#4b5563'
            });
        }

        tinymce.init({
            selector: '#editor',
            height: 600,
            plugins: 'autolink lists link image charmap print preview anchor searchreplace visualblocks code fullscreen insertdatetime media table paste help wordcount',
            toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | help | table',
            menubar: false,
            statusbar: false
        });

        function saveDocument() {
            const content = tinymce.get('editor').getContent();
            const data = {
                id: <?= $id ?>,
                title: $('#docTitle').val(),
                value: $('#docValue').val(),
                valid_until: $('#docValidUntil').val(),
                content: content
            };

            $.ajax({
                url: 'api_documents.php?action=update',
                method: 'POST',
                data: JSON.stringify(data),
                contentType: 'application/json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Salvo!',
                            showConfirmButton: false,
                            timer: 1000
                        });
                    } else {
                        Swal.fire('Erro', res.message, 'error');
                    }
                },
                error: function() {
                    Swal.fire('Erro', 'Falha ao salvar.', 'error');
                }
            });
        }

        function deleteDocument() {
            Swal.fire({
                title: 'Excluir Proposta',
                text: 'Tem certeza que deseja excluir esta proposta? Esta ação não pode ser desfeita.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Sim, excluir',
                cancelButtonText: 'Cancelar',
                customClass: {
                    confirmButton: 'rounded-lg',
                    cancelButton: 'rounded-lg'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: 'api_documents.php?action=delete',
                        method: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify({ id: <?= $id ?> }),
                        success: function(res) {
                            if (res.success) {
                                Swal.fire({
                                    title: 'Excluída!',
                                    text: 'A proposta foi removida.',
                                    icon: 'success',
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => {
                                    window.location.href = 'proposals.php';
                                });
                            } else {
                                Swal.fire('Erro', res.message, 'error');
                            }
                        },
                        error: function() {
                            Swal.fire('Erro', 'Falha ao excluir.', 'error');
                        }
                    });
                }
            });
        }
    </script>
</body>
</html>
