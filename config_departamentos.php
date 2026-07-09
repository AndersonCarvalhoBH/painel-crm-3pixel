<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$activeMenu = 'config-departamentos';
require_once 'config/database.php';
try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Departamentos - Painel Administrativo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 h-screen flex overflow-hidden">

    <?php include 'partials/admin_sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="bg-white border-b border-gray-200 px-8 py-4 flex-shrink-0">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <button onclick="toggleSidebar()" class="lg:hidden text-gray-500 hover:text-gray-700 mr-4 focus:outline-none">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Departamentos</h1>
                        <p class="text-sm text-gray-500 mt-1">Gerencie as áreas de atendimento para tickets e notificações</p>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-8 relative">
            <div class="max-w-4xl mx-auto space-y-6">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center justify-between mb-6">
                         <div>
                             <h3 class="text-lg font-bold text-gray-900">Lista de Departamentos</h3>
                             <p class="text-sm text-gray-500">Defina quem recebe notificações de cada área</p>
                         </div>
                         <button onclick="openDepartmentModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium shadow-sm">
                             <i class="fas fa-plus mr-2"></i>Novo Departamento
                         </button>
                    </div>

                     <div class="overflow-hidden rounded-lg border border-gray-200">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="text-left py-3 px-4 text-xs font-semibold text-gray-500 uppercase">Nome</th>
                                    <th class="text-left py-3 px-4 text-xs font-semibold text-gray-500 uppercase">Email Responsável</th>
                                    <th class="text-center py-3 px-4 text-xs font-semibold text-gray-500 uppercase">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="departmentsTableBody" class="divide-y divide-gray-200 bg-white">
                                <!-- Populated by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', loadDepartments);

        async function loadDepartments() {
            try {
                const res = await fetch('api_settings.php?action=list_departments');
                const data = await res.json();
                const tbody = document.getElementById('departmentsTableBody');
                tbody.innerHTML = '';
                
                if(data.success && data.departments) {
                    if(data.departments.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="3" class="text-center py-4 text-gray-500">Nenhum departamento encontrado.</td></tr>';
                        return;
                    }

                    data.departments.forEach(d => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td class="py-3 px-4 text-sm text-gray-900 font-medium">${d.name}</td>
                            <td class="py-3 px-4 text-sm text-gray-500">${d.email || '-'}</td>
                            <td class="py-3 px-4 text-center">
                                <button onclick="deleteDepartment(${d.id})" class="text-red-600 hover:text-red-900 transition"><i class="fas fa-trash"></i></button>
                            </td>
                        `;
                        tbody.appendChild(tr);
                    });
                }
            } catch(e) { console.error(e); }
        }

        async function openDepartmentModal() {
            const { value: formValues } = await Swal.fire({
                title: 'Novo Departamento',
                html: '<input id="swal-input1" class="swal2-input" placeholder="Nome do Departamento">' +
                      '<input id="swal-input2" class="swal2-input" placeholder="Email (opcional)">',
                focusConfirm: false,
                preConfirm: () => {
                    return [
                        document.getElementById('swal-input1').value,
                        document.getElementById('swal-input2').value
                    ]
                }
            });

            if (formValues && formValues[0]) {
                const res = await fetch('api_settings.php?action=save_department', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ name: formValues[0], email: formValues[1] })
                });
                const result = await res.json();
                if(result.success) {
                    Swal.fire('Criado!', '', 'success');
                    loadDepartments();
                } else Swal.fire('Erro', result.message, 'error');
            }
        }

        async function deleteDepartment(id) {
            const prompt = await Swal.fire({
                title: 'Tem certeza?',
                text: "Não será possível reverter!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sim, excluir'
            });

            if(prompt.isConfirmed) {
                const res = await fetch(`api_settings.php?action=delete_department&id=${id}`);
                const result = await res.json();
                if(result.success) {
                    Swal.fire('Excluído!', '', 'success');
                    loadDepartments();
                } else Swal.fire('Erro', result.message, 'error');
            }
        }
    </script>
</body>
</html>
