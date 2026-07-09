<?php
// proposals.php - Gerenciamento de Propostas
require_once __DIR__ . '/config/database.php';
$pdo = Database::getInstance()->getConnection();

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$pageTitle = "Propostas Comerciais";
$activeMenu = 'proposals';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <!-- Styles -->
    <meta name="theme-color" content="#2563eb">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }</style>
</head>
<body class="flex h-screen overflow-hidden bg-gray-50">

    <?php include __DIR__ . '/partials/admin_sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <!-- Header -->
        <!-- Mobile Header (Visible only on mobile) -->
        <header class="lg:hidden bg-white border-b border-gray-200 h-16 flex items-center justify-between px-4 shrink-0 sticky top-0 z-20">
            <button onclick="window.toggleSidebar()" class="text-gray-500 hover:text-gray-700 focus:outline-none p-2 rounded-md">
                <i class="fas fa-bars text-xl"></i>
            </button>
            
            <div class="flex items-center justify-center flex-1 mx-4 overflow-hidden h-8">
                <?php if(!empty($companyLogo)): ?>
                    <img src="<?= htmlspecialchars($companyLogo) ?>" class="h-full object-contain" alt="Logo">
                <?php else: ?>
                    <span class="font-bold text-gray-900 truncate"><?= htmlspecialchars($pageTitle) ?></span>
                <?php endif; ?>
            </div>

            <div class="w-8 h-8 flex-shrink-0">
                <div class="w-8 h-8 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold text-xs">
                    <?= strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 2)) ?>
                </div>
            </div>
        </header>

        <!-- Page Toolbar -->
        <header class="bg-white border-b border-gray-200 py-4 px-6 shrink-0 flex flex-col md:flex-row md:items-center justify-between gap-4">
             <div class="flex flex-col md:flex-row md:items-center">
                 <h1 class="text-xl font-bold text-gray-800 mr-4">Propostas</h1>
                 <p class="text-sm text-gray-500 hidden md:inline">Gerencie suas propostas comerciais</p>
             </div>
             <button onclick="openNewProposalModal()" class="w-full md:w-auto bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors shadow-sm flex items-center justify-center">
                <i class="fas fa-plus mr-2"></i> Nova Proposta
             </button>
        </header>

        <!-- Content -->
        <div class="flex-1 overflow-y-auto p-6">
            
            <!-- Quick Stats -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                <button onclick="filterByStatus('')" class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm hover:border-blue-500 transition text-left group">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Total</p>
                    <div class="flex items-center justify-between">
                        <span class="text-2xl font-black text-gray-900" id="stat-total">0</span>
                        <div class="w-8 h-8 rounded-lg bg-gray-50 flex items-center justify-center text-gray-400 group-hover:bg-blue-50 group-hover:text-blue-600">
                            <i class="fas fa-list-ul"></i>
                        </div>
                    </div>
                </button>
                <button onclick="filterByStatus('sent')" class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm hover:border-blue-500 transition text-left group">
                    <p class="text-xs font-bold text-blue-400 uppercase tracking-wider mb-1">Enviadas</p>
                    <div class="flex items-center justify-between">
                        <span class="text-2xl font-black text-gray-900" id="stat-sent">0</span>
                        <div class="w-8 h-8 rounded-lg bg-blue-50 flex items-center justify-center text-blue-500">
                            <i class="fas fa-paper-plane"></i>
                        </div>
                    </div>
                </button>
                <button onclick="filterByStatus('accepted')" class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm hover:border-green-500 transition text-left group">
                    <p class="text-xs font-bold text-green-400 uppercase tracking-wider mb-1">Aceitas</p>
                    <div class="flex items-center justify-between">
                        <span class="text-2xl font-black text-gray-900" id="stat-accepted">0</span>
                        <div class="w-8 h-8 rounded-lg bg-green-50 flex items-center justify-center text-green-500">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </button>
                <button onclick="filterByStatus('draft')" class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm hover:border-gray-400 transition text-left group">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Rascunhos</p>
                    <div class="flex items-center justify-between">
                        <span class="text-2xl font-black text-gray-900" id="stat-draft">0</span>
                        <div class="w-8 h-8 rounded-lg bg-gray-50 flex items-center justify-center text-gray-400">
                            <i class="fas fa-edit"></i>
                        </div>
                    </div>
                </button>
            </div>

            <!-- Filters -->
            <div class="mb-6 flex flex-col md:flex-row gap-4">
                <div class="relative flex-1">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" id="searchProposal" placeholder="Buscar por título, cliente ou lead..." class="w-full border border-gray-300 rounded-lg pl-10 pr-4 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 outline-none transition">
                </div>
                <select id="filterStatus" class="border border-gray-300 rounded-lg px-4 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 w-full md:w-auto outline-none transition bg-white">
                    <option value="">Todos os Status</option>
                    <option value="draft">Rascunho</option>
                    <option value="sent">Enviado</option>
                    <option value="accepted">Aceito</option>
                    <option value="rejected">Recusado</option>
                </select>
            </div>

            <!-- List -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="proposalsList">
                <!-- Loaded via JS -->
            </div>
            
            <!-- Empty State -->
            <div id="emptyState" class="hidden text-center py-12">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-blue-100 mb-4">
                    <i class="fas fa-file-contract text-blue-600 text-2xl"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900">Nenhuma proposta encontrada</h3>
                <p class="text-gray-500 mt-1">Crie sua primeira proposta clicando no botão acima.</p>
            </div>
        </div>
    </div>

    <!-- Modal Nova Proposta -->
    <div id="modalNewProposal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900 bg-opacity-50 hidden transition-opacity">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-lg mx-4 p-6 relative">
            <button onclick="closeNewProposalModal()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
            
            <h3 class="text-xl font-bold text-gray-800 mb-6">Nova Proposta</h3>
            
            <form id="formNewProposal" class="space-y-5">
                
                <!-- Step 1: Target Type -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Para quem é a proposta?</label>
                    <div class="flex space-x-4">
                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="target_type" value="lead" checked class="peer sr-only">
                            <div class="p-3 border rounded-lg text-center hover:bg-gray-50 peer-checked:border-blue-500 peer-checked:bg-blue-50 peer-checked:text-blue-700 transition">
                                <i class="fas fa-user-clock mb-1 block text-lg"></i>
                                <span class="font-medium">Lead</span>
                            </div>
                        </label>
                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="target_type" value="client" class="peer sr-only">
                            <div class="p-3 border rounded-lg text-center hover:bg-gray-50 peer-checked:border-blue-500 peer-checked:bg-blue-50 peer-checked:text-blue-700 transition">
                                <i class="fas fa-user-check mb-1 block text-lg"></i>
                                <span class="font-medium">Cliente</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Step 2: Select Name -->
                <div class="relative">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nome do <span id="targetLabel">Lead</span></label>
                    <input type="text" id="paramsSearch" placeholder="Digite para buscar..." class="block w-full border border-gray-300 rounded-md shadow-sm h-10 px-3 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <input type="hidden" name="target_id" id="targetId">
                    
                    <!-- Autocomplete Dropdown -->
                    <div id="searchResults" class="absolute z-10 w-full bg-white shadow-lg border border-gray-200 rounded-md mt-1 max-h-48 overflow-y-auto hidden"></div>
                </div>

                <!-- Step 3: Template -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Modelo de Proposta</label>
                    <select name="template_id" id="templateSelect" class="block w-full border border-gray-300 rounded-md shadow-sm h-10 px-3 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        <option value="">Carregando...</option>
                    </select>
                </div>

                <div class="pt-4 flex justify-end">
                    <button type="submit" class="w-full bg-blue-600 text-white rounded-lg px-4 py-3 font-medium hover:bg-blue-700 transition shadow-sm flex justify-center items-center">
                        <span id="btnCreateText">Criar Proposta</span>
                        <i id="btnCreateLoading" class="fas fa-spinner fa-spin ml-2 hidden"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            loadProposals();
            loadTemplates();
            
            // Filter actions
            $('#searchProposal').on('input', function() {
                loadProposals();
            });

            $('#filterStatus').on('change', function() {
                loadProposals();
            });
            
            // Toggle label based on radio
            $('input[name="target_type"]').change(function() {
                const type = $(this).val();
                $('#targetLabel').text(type === 'lead' ? 'Lead' : 'Cliente');
                $('#paramsSearch').val('');
                $('#targetId').val('');
                $('#searchResults').addClass('hidden');
            });

            // Search Logic for modal
            let debounceTimer;
            $('#paramsSearch').on('input', function() {
                const term = $(this).val();
                const type = $('input[name="target_type"]:checked').val();
                
                clearTimeout(debounceTimer);
                if (term.length < 2) {
                    $('#searchResults').addClass('hidden');
                    return;
                }

                debounceTimer = setTimeout(() => {
                    $.get('api_documents.php', { action: 'search_leads_clients', term: term }, function(res) {
                         let data = res; 
                         if(typeof res === 'string') data = JSON.parse(res);
                         
                         const filtered = data.filter(item => item.type === type);
                         
                         const dropdown = $('#searchResults');
                         dropdown.empty();
                         
                         if(filtered.length === 0) {
                             dropdown.append('<div class="p-3 text-sm text-gray-500">Nenhum resultado encontrado</div>');
                         } else {
                             filtered.forEach(item => {
                                 dropdown.append(`
                                    <div class="px-3 py-2 hover:bg-gray-100 cursor-pointer text-sm text-gray-700" onclick="selectTarget('${item.id}', '${item.name}')">
                                        <i class="fas fa-${type === 'lead' ? 'user-clock' : 'user-check'} mr-2 text-gray-400"></i>
                                        ${item.name}
                                    </div>
                                 `);
                             });
                         }
                         dropdown.removeClass('hidden');
                    });
                }, 300);
            });
            
            $('#formNewProposal').submit(createProposal);
            
            // Close dropdowns on click outside
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.dropdown').length) {
                    $('.dropdown-menu').addClass('hidden');
                }
            });
        });

        function filterByStatus(status) {
            $('#filterStatus').val(status).trigger('change');
        }

        function selectTarget(id, name) {
            $('#targetId').val(id);
            $('#paramsSearch').val(name);
            $('#searchResults').addClass('hidden');
        }

        function loadProposals() {
            const search = $('#searchProposal').val();
            const statusFilter = $('#filterStatus').val();

            $.get('api_documents.php?action=list&type=proposal', { search: search }, function(response) {
                const list = $('#proposalsList');
                list.empty();
                
                if (response.success && response.documents.length > 0) {
                    // Stats Calculation
                    const stats = { total: 0, sent: 0, accepted: 0, draft: 0 };
                    response.documents.forEach(d => {
                        stats.total++;
                        if (stats.hasOwnProperty(d.status)) stats[d.status]++;
                    });

                    $('#stat-total').text(stats.total);
                    $('#stat-sent').text(stats.sent);
                    $('#stat-accepted').text(stats.accepted);
                    $('#stat-draft').text(stats.draft);

                    // Filter by status if selected
                    let docs = response.documents;
                    if (statusFilter) {
                        docs = docs.filter(d => d.status === statusFilter);
                    }

                    if (docs.length === 0) {
                        $('#emptyState').removeClass('hidden');
                        return;
                    }

                    $('#emptyState').addClass('hidden');
                    docs.forEach(doc => {
                        const date = new Date(doc.created_at).toLocaleDateString('pt-BR');
                        const value = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(doc.value || 0);
                        
                        let badgeColor = 'bg-gray-100 text-gray-800';
                        let statusIcon = 'fa-file-alt';
                        
                        if(doc.status === 'sent') {
                            badgeColor = 'bg-blue-50 text-blue-700 border border-blue-100';
                            statusIcon = 'fa-paper-plane';
                        } else if(doc.status === 'accepted') {
                            badgeColor = 'bg-green-50 text-green-700 border border-green-100';
                            statusIcon = 'fa-check-circle';
                        } else if(doc.status === 'rejected') {
                            badgeColor = 'bg-red-50 text-red-700 border border-red-100';
                            statusIcon = 'fa-times-circle';
                        } else if(doc.status === 'draft') {
                            badgeColor = 'bg-gray-50 text-gray-600 border border-gray-200';
                            statusIcon = 'fa-edit';
                        }

                        let statusLabel = {
                            'draft': 'Rascunho', 'sent': 'Enviado', 'accepted': 'Aceito', 'rejected': 'Recusado'
                        }[doc.status] || doc.status;

                        const typeIcon = doc.target_type === 'lead' ? 'fa-user-clock' : 'fa-user-tie';
                        const typeLabel = doc.target_type === 'lead' ? 'Lead' : 'Cliente';
                        const publicLink = window.location.origin + '/view_document.php?h=' + doc.hash;

                        list.append(`
                            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-0 hover:shadow-md transition duration-200 group">
                                <div class="p-5">
                                    <div class="flex justify-between items-start mb-4">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold ${badgeColor}">
                                            <i class="fas ${statusIcon} mr-1.5"></i>
                                            ${statusLabel}
                                        </span>
                                        <div class="relative dropdown">
                                            <button onclick="toggleDropdown(event, ${doc.id})" class="p-1 px-2 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-md transition">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <div id="dropdown-${doc.id}" class="dropdown-menu hidden absolute right-0 mt-2 w-48 bg-white border border-gray-200 rounded-lg shadow-lg z-10 overflow-hidden">
                                                <div class="py-1">
                                                    <p class="px-4 py-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">Ações</p>
                                                    <button onclick="copyProposalLink('${publicLink}')" class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                                        <i class="fas fa-link w-5 text-gray-400"></i> Copiar Link
                                                    </button>
                                                    <div class="border-t border-gray-100 my-1"></div>
                                                    <p class="px-4 py-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">Alterar Status</p>
                                                    <button onclick="updateStatus(${doc.id}, 'draft')" class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 ${doc.status === 'draft' ? 'bg-blue-50 text-blue-700' : ''}">
                                                        <i class="fas fa-edit w-5 text-gray-400"></i> Rascunho
                                                    </button>
                                                    <button onclick="updateStatus(${doc.id}, 'sent')" class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 ${doc.status === 'sent' ? 'bg-blue-50 text-blue-700' : ''}">
                                                        <i class="fas fa-paper-plane w-5 text-gray-400"></i> Enviado
                                                    </button>
                                                    <button onclick="updateStatus(${doc.id}, 'accepted')" class="flex items-center w-full px-4 py-2 text-sm text-green-600 hover:bg-green-50 ${doc.status === 'accepted' ? 'bg-green-100' : ''}">
                                                        <i class="fas fa-check-circle w-5"></i> Aceito
                                                    </button>
                                                    <button onclick="updateStatus(${doc.id}, 'rejected')" class="flex items-center w-full px-4 py-2 text-sm text-red-600 hover:bg-red-50 ${doc.status === 'rejected' ? 'bg-red-100' : ''}">
                                                        <i class="fas fa-times-circle w-5"></i> Recusado
                                                    </button>
                                                    <div class="border-t border-gray-100 my-1"></div>
                                                    <button onclick="deleteProposal(${doc.id})" class="flex items-center w-full px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                                        <i class="fas fa-trash-alt w-5"></i> Excluir Proposta
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <h3 class="text-base font-bold text-gray-900 mb-1 group-hover:text-blue-600 transition-colors line-clamp-2" title="${doc.title}">${doc.title}</h3>
                                    
                                    <div class="flex items-center text-sm text-gray-500 mb-4">
                                        <i class="fas ${typeIcon} mr-2 text-gray-400"></i>
                                        <span class="truncate font-medium">${doc.target_name}</span>
                                        <span class="mx-2 text-gray-300">•</span>
                                        <span class="text-[10px] bg-gray-100 px-1.5 py-0.5 rounded uppercase font-bold text-gray-500">${typeLabel}</span>
                                    </div>
                                    
                                    <div class="flex items-center justify-between mt-auto">
                                        <div>
                                            <p class="text-[10px] text-gray-400 uppercase font-semibold">Valor</p>
                                            <p class="text-lg font-extrabold text-gray-900">${value}</p>
                                        </div>
                                        <div class="flex space-x-2">
                                            <button onclick="copyProposalLink('${publicLink}')" class="inline-flex items-center justify-center p-2 rounded-lg bg-gray-50 text-gray-600 hover:bg-blue-50 hover:text-blue-600 transition shadow-sm" title="Copiar Link">
                                                <i class="fas fa-link text-sm"></i>
                                            </button>
                                            <a href="document_edit.php?id=${doc.id}" class="inline-flex items-center justify-center p-2 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 transition shadow-sm" title="Editar">
                                                <i class="fas fa-pencil-alt text-sm"></i>
                                            </a>
                                            <a href="view_document.php?h=${doc.hash}" target="_blank" class="inline-flex items-center justify-center p-2 rounded-lg bg-gray-50 text-gray-600 hover:bg-gray-100 transition shadow-sm" title="Visualizar">
                                                <i class="fas fa-external-link-alt text-sm"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <div class="bg-gray-50 px-5 py-3 border-t border-gray-100 flex justify-between items-center rounded-b-xl">
                                    <span class="text-xs text-gray-400 flex items-center">
                                        <i class="far fa-calendar-alt mr-1.5"></i> ${date}
                                    </span>
                                    <a href="document_edit.php?id=${doc.id}" class="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center">
                                        GERENCIAR <i class="fas fa-chevron-right ml-1"></i>
                                    </a>
                                </div>
                            </div>
                        `);
                    });
                } else {
                    $('#emptyState').removeClass('hidden');
                }
            }, 'json');
        }

        function copyProposalLink(link) {
            navigator.clipboard.writeText(link).then(() => {
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true
                });
                Toast.fire({
                    icon: 'success',
                    title: 'Link copiado!'
                });
            });
        }

        function toggleDropdown(e, id) {
            e.stopPropagation();
            $('.dropdown-menu').not(`#dropdown-${id}`).addClass('hidden');
            $(`#dropdown-${id}`).toggleClass('hidden');
        }

        function updateStatus(id, newStatus) {
            const statusLabels = {
                'draft': 'Rascunho', 'sent': 'Enviado', 'accepted': 'Aceito', 'rejected': 'Recusado'
            };

            $.ajax({
                url: 'api_documents.php?action=update',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ id: id, status: newStatus }),
                success: function(res) {
                    if (res.success) {
                        const Toast = Swal.mixin({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true
                        });
                        Toast.fire({
                            icon: 'success',
                            title: `Status atualizado para ${statusLabels[newStatus]}`
                        });
                        loadProposals();
                    } else {
                        Swal.fire('Erro', res.message, 'error');
                    }
                }
            });
        }

        function loadTemplates() {
            $.get('api_documents.php?action=list_templates&type=proposal', function(response) {
                if (response.success) {
                    const select = $('#templateSelect');
                    select.empty();
                    select.append('<option value="">Selecione um modelo...</option>');
                    response.templates.forEach(tpl => {
                        select.append(`<option value="${tpl.id}">${tpl.name}</option>`);
                    });
                }
            }, 'json');
        }

        function createProposal(e) {
            e.preventDefault();
            
            const targetId = $('#targetId').val();
            const templateId = $('#templateSelect').val();
            
            if(!targetId) {
                Swal.fire('Atenção', 'Selecione um Cliente ou Lead.', 'warning');
                return;
            }
            if(!templateId) {
                Swal.fire('Atenção', 'Selecione um modelo.', 'warning');
                return;
            }

            const btn = $(e.target).find('button');
            const text = $('#btnCreateText');
            const load = $('#btnCreateLoading');

            text.text('Criando...');
            load.removeClass('hidden');
            btn.prop('disabled', true);

            const data = {
                type: 'proposal',
                template_id: templateId,
                target_type: $('input[name="target_type"]:checked').val(),
                target_id: targetId
            };

            $.ajax({
                url: 'api_documents.php?action=create',
                method: 'POST',
                data: JSON.stringify(data),
                contentType: 'application/json',
                success: function(res) {
                    if (res.success) {
                        window.location.href = 'document_edit.php?id=' + res.id;
                    } else {
                        Swal.fire('Erro', res.message, 'error');
                        resetBtn();
                    }
                },
                error: function() {
                    Swal.fire('Erro', 'Falha na conexão.', 'error');
                    resetBtn();
                }
            });
            
            function resetBtn() {
                text.text('Criar Proposta');
                load.addClass('hidden');
                btn.prop('disabled', false);
            }
        }

        function openNewProposalModal() {
            $('#modalNewProposal').removeClass('hidden');
        }

        function closeNewProposalModal() {
            $('#modalNewProposal').addClass('hidden');
        }

        function deleteProposal(id) {
            $('.dropdown-menu').addClass('hidden');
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
                        data: JSON.stringify({ id: id }),
                        success: function(res) {
                            if (res.success) {
                                Swal.fire({
                                    title: 'Excluído!',
                                    text: 'A proposta foi removida.',
                                    icon: 'success',
                                    timer: 1500,
                                    showConfirmButton: false
                                });
                                loadProposals();
                            } else {
                                Swal.fire('Erro', res.message, 'error');
                            }
                        }
                    });
                }
            });
        }
    </script>
</body>
</html>
