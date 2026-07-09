<?php
// config_service_types.php - Gerenciamento de Tipos de Serviço
header('Content-Type: text/html; charset=UTF-8');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';
try { $pdo = Database::getInstance()->getConnection(); } catch(Exception $e) {}
$pageTitle = "Configuração - Tipos de Serviço";
$activeMenu = 'config-service-types';
$userName = $_SESSION['user_name'] ?? 'Admin';

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="theme-color" content="#2563eb">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    <style>body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }</style>
</head>
<body class="flex h-screen overflow-hidden bg-gray-50">

    <?php include __DIR__ . '/partials/admin_sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <!-- Header -->
        <header class="bg-white border-b border-gray-200 h-16 flex items-center justify-between px-4 md:px-6 shrink-0">
            <div class="flex items-center gap-3">
                <button onclick="window.toggleSidebar()" class="lg:hidden text-gray-500 hover:text-gray-700 p-2 rounded-lg hover:bg-gray-100 transition">
                    <i class="fas fa-bars text-lg"></i>
                </button>
                <h1 class="text-lg md:text-xl font-bold text-gray-800">Tipos de Serviço</h1>
            </div>
            <button onclick="openModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-2 md:px-4 rounded-lg text-sm font-medium flex items-center gap-1">
                <i class="fas fa-plus"></i>
                <span class="hidden sm:inline ml-1">Novo Tipo</span>
            </button>
        </header>

        <!-- Content -->
        <div class="flex-1 overflow-y-auto p-4 md:p-6">
            <div class="max-w-5xl mx-auto">
                <div class="bg-white shadow-sm rounded-xl border border-gray-200 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nome</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">Descrição</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden sm:table-cell">Valor Padrão</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200" id="tableBody">
                                <!-- Loaded via JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div id="modalType" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900 bg-opacity-50 hidden">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-md mx-4 p-6">
            <h3 class="text-lg font-bold mb-4" id="modalTitle">Novo Tipo de Serviço</h3>
            <form id="formType">
                <input type="hidden" name="id" id="typeId">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Nome *</label>
                    <input type="text" name="name" id="typeName" required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm h-10 px-3 focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Valor Padrão (R$)</label>
                    <input type="text" name="default_price" id="typePrice" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm h-10 px-3 focus:ring-blue-500 focus:border-blue-500 money-mask">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Descrição</label>
                    <textarea name="description" id="typeDesc" rows="3" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
                </div>
                <div class="mb-4 flex items-center">
                    <input type="checkbox" name="active" id="typeActive" value="1" checked class="h-4 w-4 text-blue-600 border-gray-300 rounded">
                    <label for="typeActive" class="ml-2 block text-sm text-gray-900">Ativo</label>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 border rounded text-gray-700 hover:bg-gray-50">Cancelar</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Salvar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            $('.money-mask').mask('#.##0,00', {reverse: true});
            loadTypes();
            
            $('#formType').on('submit', function(e) {
                e.preventDefault();
                saveType();
            });
        });

        function loadTypes() {
            $.get('api_service_types.php?action=list', function(res) {
                if (res.success) {
                    const tbody = $('#tableBody');
                    tbody.empty();
                    res.data.forEach(type => {
                        const price = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(type.default_price || 0);

                        tbody.append(`
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-3 text-sm font-medium text-gray-900">${type.name}</td>
                                <td class="px-4 py-3 text-sm text-gray-500 max-w-xs truncate hidden md:table-cell">${type.description || '-'}</td>
                                <td class="px-4 py-3 text-sm text-gray-700 hidden sm:table-cell">${price}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${type.active == 1 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}">
                                        ${type.active == 1 ? 'Ativo' : 'Inativo'}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right text-sm font-medium">
                                    <button onclick='editType(${JSON.stringify(type)})' class="text-blue-600 hover:text-blue-900 mr-2 p-1 rounded hover:bg-blue-50 transition"><i class="fas fa-edit"></i></button>
                                    <button onclick="toggleStatus(${type.id})" class="text-gray-500 hover:text-gray-900 mr-2 p-1 rounded hover:bg-gray-100 transition">
                                        <i class="fas ${type.active == 1 ? 'fa-toggle-on text-green-600' : 'fa-toggle-off text-gray-400'} text-base"></i>
                                    </button>
                                    <button onclick="deleteType(${type.id})" class="text-red-500 hover:text-red-700 p-1 rounded hover:bg-red-50 transition"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                        `);
                    });
                }
            }, 'json');
        }

        function openModal() {
            $('#formType')[0].reset();
            $('#typeId').val('');
            $('#typePrice').val('');
            $('#modalTitle').text('Novo Tipo de Serviço');
            $('#typeActive').prop('checked', true);
            $('#modalType').removeClass('hidden');
        }

        function closeModal() {
            $('#modalType').addClass('hidden');
        }

        function editType(type) {
            $('#typeId').val(type.id);
            $('#typeName').val(type.name);
            // Format price for input
            let price = type.default_price || 0;
            // Convert to PT-BR string format without symbol
            let val = parseFloat(price).toFixed(2).replace('.', ',');
            // Add thousand separator logic if needed, but simple comma replace works for mask usually if simpler
            // But mask expects #.##0,00 so 1.000,00
            // Let's use clean JS
            val = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2 }).format(price);
            
            $('#typePrice').val(val);
            $('#typeDesc').val(type.description);
            $('#typeActive').prop('checked', type.active == 1);
            $('#modalTitle').text('Editar Tipo de Serviço');
            $('#modalType').removeClass('hidden');
        }

        function saveType() {
            const id = $('#typeId').val();
            const action = id ? 'update' : 'create';
            
            // Convert price from PT-BR to float
            let priceStr = $('#typePrice').val();
            let price = 0;
            if(priceStr) {
                price = parseFloat(priceStr.replace(/\./g, '').replace(',', '.'));
            }

            const data = {
                id: id,
                name: $('#typeName').val(),
                description: $('#typeDesc').val(),
                default_price: price,
                active: $('#typeActive').is(':checked') ? 1 : 0
            };

            $.ajax({
                url: 'api_service_types.php?action=' + action,
                method: 'POST',
                data: JSON.stringify(data),
                contentType: 'application/json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire('Sucesso', res.message, 'success');
                        closeModal();
                        loadTypes();
                    } else {
                        Swal.fire('Erro', res.message, 'error');
                    }
                }
            });
        }

        function deleteType(id) {
            Swal.fire({
                title: 'Tem certeza?',
                text: "Esta ação não pode ser desfeita.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sim, excluir'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: 'api_service_types.php?action=delete',
                        method: 'POST',
                        data: JSON.stringify({ id: id }),
                        contentType: 'application/json',
                        success: function(res) {
                            if (res.success) {
                                Swal.fire('Deletado!', res.message, 'success');
                                loadTypes();
                            } else {
                                Swal.fire('Erro', res.message, 'error');
                            }
                        }
                    });
                }
            });
        }
        
        function toggleStatus(id) {
             $.ajax({
                url: 'api_service_types.php?action=toggle_status',
                method: 'POST',
                data: JSON.stringify({ id: id }),
                contentType: 'application/json',
                success: function(res) {
                    loadTypes();
                }
            });
        }
    </script>
</body>
</html>
