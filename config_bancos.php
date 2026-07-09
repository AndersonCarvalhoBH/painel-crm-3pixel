<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$activeMenu = 'config-bancos';
require_once 'config/database.php';
try { $pdo = Database::getInstance()->getConnection(); } catch(Exception $e) {}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contas Bancarias - Painel Administrativo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 h-screen flex overflow-hidden">

    <?php include 'partials/admin_sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="bg-white border-b border-gray-200 px-4 md:px-8 py-4 flex-shrink-0">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <button onclick="window.toggleSidebar()" class="lg:hidden text-gray-500 hover:text-gray-700 p-2 rounded-lg hover:bg-gray-100 transition">
                        <i class="fas fa-bars text-lg"></i>
                    </button>
                    <div>
                        <h1 class="text-xl font-bold text-gray-900">Contas Bancarias</h1>
                        <p class="text-sm text-gray-500 mt-1 hidden sm:block">Gerencie bancos externos para vincular a receitas Pix e despesas</p>
                    </div>
                </div>
                <button onclick="abrirFormBanco()" class="flex items-center px-3 py-2 md:px-4 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition text-sm font-medium shadow-sm">
                    <i class="fas fa-plus mr-0 md:mr-2"></i><span class="hidden md:inline">Nova Conta</span>
                </button>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-8">
            <div class="max-w-4xl mx-auto space-y-6">

                <!-- Lista de bancos -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div id="listaBancos" class="space-y-3">
                        <div class="text-center py-8 text-gray-400">
                            <i class="fas fa-circle-notch fa-spin text-2xl"></i>
                            <p class="mt-2 text-sm">Carregando contas...</p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Modal Banco -->
    <div id="modalBancario" class="fixed inset-0 z-[9999] flex items-start justify-center bg-gray-900 bg-opacity-60 hidden overflow-y-auto py-8">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl mx-4 p-6 relative my-auto">
            <button onclick="fecharFormBanco()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 text-lg"><i class="fas fa-times"></i></button>
            <h3 id="tituloBanco" class="text-xl font-bold text-gray-800 mb-6 flex items-center">
                <i class="fas fa-university text-indigo-500 mr-2"></i>Nova Conta Bancaria
            </h3>
            <form id="formBancario" onsubmit="salvarBanco(event)" class="space-y-5">
                <input type="hidden" id="banco_id" value="">

                <!-- Identificacao -->
                <div class="bg-gray-50 rounded-xl p-4 space-y-3">
                    <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Identificacao</h4>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Apelido da Conta *</label>
                            <input type="text" id="banco_name" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder='Ex: "Nubank PJ", "Caixa Principal"'>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Banco / Instituicao *</label>
                            <input type="text" id="banco_bank_name" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Nubank, Bradesco, Asaas...">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tipo de Conta</label>
                            <select id="banco_account_type" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="pix">PIX</option>
                                <option value="corrente">Conta Corrente</option>
                                <option value="poupanca">Poupanca</option>
                                <option value="carteira">Carteira Digital</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Dados Bancarios -->
                <div class="bg-gray-50 rounded-xl p-4 space-y-3">
                    <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Dados Bancarios</h4>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Agencia</label>
                            <input type="text" id="banco_agency" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="0001">
                        </div>
                        <div class="flex gap-2 items-end">
                            <div class="flex-1">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Numero da Conta</label>
                                <input type="text" id="banco_account_number" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="000000">
                            </div>
                            <div class="w-16">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Digito</label>
                                <input type="text" id="banco_account_digit" maxlength="2" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="0">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Titular da Conta</label>
                            <input type="text" id="banco_holder_name" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Nome do titular">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">CPF / CNPJ do Titular</label>
                            <input type="text" id="banco_holder_doc" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="000.000.000-00">
                        </div>
                    </div>
                </div>

                <!-- Chave PIX -->
                <div class="bg-blue-50 rounded-xl p-4 space-y-3">
                    <h4 class="text-xs font-semibold text-blue-600 uppercase tracking-wider"><i class="fas fa-qrcode mr-1"></i>Chave PIX</h4>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tipo da Chave</label>
                            <select id="banco_pix_key_type" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">-- Nao usa PIX --</option>
                                <option value="cpf">CPF</option>
                                <option value="cnpj">CNPJ</option>
                                <option value="email">E-mail</option>
                                <option value="celular">Celular</option>
                                <option value="aleatoria">Chave Aleatoria</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Chave PIX</label>
                            <input type="text" id="banco_pix_key" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-blue-500 focus:border-blue-500" placeholder="CPF, email, celular ou chave aleatoria">
                        </div>
                    </div>
                </div>

                <!-- Extra -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Descricao (opcional)</label>
                        <input type="text" id="banco_description" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Uso pessoal, conta PJ, etc.">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Cor de Identificacao</label>
                        <div class="flex items-center gap-3 mt-1">
                            <input type="color" id="banco_color" value="#6366f1" class="h-10 w-16 rounded-lg border border-gray-300 cursor-pointer">
                            <span class="text-xs text-gray-400">Cor no card</span>
                        </div>
                    </div>
                    <div class="col-span-2">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" id="banco_is_default" class="h-4 w-4 text-indigo-600 border-gray-300 rounded">
                            <span class="text-sm text-gray-700">Definir como conta padrao (pre-selecionada nos lancamentos)</span>
                        </label>
                    </div>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="fecharFormBanco()" class="flex-1 border border-gray-300 text-gray-700 py-2 rounded-lg font-medium hover:bg-gray-50 transition">Cancelar</button>
                    <button type="submit" id="btnSalvarBanco" class="flex-1 bg-indigo-600 text-white py-2 rounded-lg font-medium hover:bg-indigo-700 transition shadow-sm"><i class="fas fa-save mr-1"></i>Salvar Conta</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Carregar ao abrir a página
        document.addEventListener('DOMContentLoaded', carregarContasBancarias);

        function carregarContasBancarias() {
            const el = document.getElementById('listaBancos');
            el.innerHTML = '<div class="text-center py-8 text-gray-400"><i class="fas fa-circle-notch fa-spin text-2xl"></i><p class="mt-2 text-sm">Carregando...</p></div>';
            fetch('api_financeiro.php?action=list_banks')
                .then(r => r.json())
                .then(data => renderizarBancos(data.banks || []))
                .catch(() => { el.innerHTML = '<p class="text-red-500 p-4 text-center">Erro ao carregar. Verifique se esta logado.</p>'; });
        }

        function renderizarBancos(banks) {
            const container = document.getElementById('listaBancos');
            if (!banks.length) {
                container.innerHTML = '<div class="text-center py-12 text-gray-400"><i class="fas fa-university text-4xl mb-3"></i><p class="font-medium">Nenhuma conta cadastrada</p><p class="text-sm mt-1">Clique em "+ Nova Conta" para comecar.</p></div>';
                return;
            }
            const typeLabel = { pix:'PIX', corrente:'Conta Corrente', poupanca:'Poupanca', carteira:'Carteira Digital' };
            container.innerHTML = banks.map(b => {
                const safeb = encodeURIComponent(JSON.stringify(b));
                const activeClass = b.active == 1 ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-500';
                const defaultBadge = b.is_default == 1
                    ? '<span class="text-xs px-2 py-0.5 rounded-full font-medium bg-indigo-50 text-indigo-700 ml-1"><i class="fas fa-star text-[10px] mr-0.5"></i>Padrao</span>'
                    : '';
                let details = [];
                if (b.agency)         details.push('Ag: ' + b.agency);
                if (b.account_number) details.push('CC: ' + b.account_number + (b.account_digit ? '-' + b.account_digit : ''));
                if (b.pix_key)        details.push('<i class="fas fa-qrcode mr-1"></i>' + escHtml(b.pix_key));
                if (b.holder_name)    details.push('<i class="fas fa-user mr-1"></i>' + escHtml(b.holder_name));
                return `
                <div class="bg-white border border-gray-200 rounded-xl p-4 flex items-start gap-4 shadow-sm hover:shadow-md transition-shadow">
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center text-white text-xl flex-shrink-0" style="background:${b.color||'#6366f1'}">
                        <i class="fas ${b.icon||'fa-university'}"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-1 flex-wrap">
                            <h4 class="font-semibold text-gray-900">${escHtml(b.name)}</h4>
                            <span class="text-xs px-2 py-0.5 rounded-full font-medium ${activeClass}">${b.active==1?'Ativo':'Inativo'}</span>
                            ${defaultBadge}
                        </div>
                        <p class="text-sm text-gray-500 mt-0.5">${escHtml(b.bank_name)} &bull; ${typeLabel[b.account_type]||b.account_type}</p>
                        ${details.length ? '<p class="text-xs text-gray-400 mt-1">' + details.join(' &nbsp;|&nbsp; ') + '</p>' : ''}
                        ${b.description ? '<p class="text-xs text-gray-400 mt-0.5 italic">' + escHtml(b.description) + '</p>' : ''}
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        <button onclick="editarBanco(this)" data-banco="${safeb}" class="p-2 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Editar"><i class="fas fa-edit"></i></button>
                        <button onclick="toggleBanco(${b.id},${b.active==1?0:1})" class="p-2 hover:bg-gray-100 rounded-lg transition" title="${b.active==1?'Desativar':'Ativar'}">
                            <i class="fas ${b.active==1?'fa-toggle-on text-green-500':'fa-toggle-off text-gray-400'} text-lg"></i>
                        </button>
                        ${b.is_default!=1 ? '<button onclick="excluirBanco('+b.id+')" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="Excluir"><i class="fas fa-trash"></i></button>' : ''}
                    </div>
                </div>`;
            }).join('');
        }

        function escHtml(str) {
            return String(str||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }

        function abrirFormBanco(banco) {
            document.getElementById('formBancario').reset();
            document.getElementById('banco_color').value = '#6366f1';
            document.getElementById('banco_id').value = '';
            document.getElementById('tituloBanco').innerHTML = '<i class="fas fa-university text-indigo-500 mr-2"></i>Nova Conta Bancaria';
            if (banco) {
                document.getElementById('tituloBanco').innerHTML = '<i class="fas fa-edit text-indigo-500 mr-2"></i>Editar Conta';
                const fields = {
                    banco_id: banco.id, banco_name: banco.name, banco_bank_name: banco.bank_name,
                    banco_account_type: banco.account_type, banco_agency: banco.agency,
                    banco_account_number: banco.account_number, banco_account_digit: banco.account_digit,
                    banco_holder_name: banco.holder_name, banco_holder_doc: banco.holder_doc,
                    banco_pix_key_type: banco.pix_key_type, banco_pix_key: banco.pix_key,
                    banco_description: banco.description, banco_color: banco.color || '#6366f1'
                };
                Object.entries(fields).forEach(([id, val]) => {
                    const el = document.getElementById(id);
                    if (el) el.value = val || '';
                });
                const def = document.getElementById('banco_is_default');
                if (def) def.checked = banco.is_default == 1;
            }
            document.getElementById('modalBancario').classList.remove('hidden');
        }

        function fecharFormBanco() {
            document.getElementById('modalBancario').classList.add('hidden');
        }

        function editarBanco(el) {
            try {
                const banco = JSON.parse(decodeURIComponent(el.dataset.banco));
                abrirFormBanco(banco);
            } catch(e) { console.error(e); }
        }

        async function salvarBanco(e) {
            e.preventDefault();
            const g = id => document.getElementById(id);
            const payload = {
                id:             parseInt(g('banco_id').value) || 0,
                name:           g('banco_name').value.trim(),
                bank_name:      g('banco_bank_name').value.trim(),
                account_type:   g('banco_account_type').value,
                agency:         g('banco_agency').value.trim(),
                account_number: g('banco_account_number').value.trim(),
                account_digit:  g('banco_account_digit').value.trim(),
                holder_name:    g('banco_holder_name').value.trim(),
                holder_doc:     g('banco_holder_doc').value.trim(),
                pix_key_type:   g('banco_pix_key_type').value,
                pix_key:        g('banco_pix_key').value.trim(),
                description:    g('banco_description').value.trim(),
                color:          g('banco_color').value,
                is_default:     g('banco_is_default').checked ? 1 : 0,
                active:         1
            };
            const btn = document.getElementById('btnSalvarBanco');
            if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Salvando...'; }
            try {
                const res = await fetch('api_financeiro.php?action=save_bank', {
                    method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    fecharFormBanco();
                    Swal.fire({ icon:'success', title:'Salvo!', timer:1200, showConfirmButton:false });
                    carregarContasBancarias();
                } else {
                    Swal.fire('Erro', data.message || 'Falha ao salvar', 'error');
                }
            } catch(err) {
                Swal.fire('Erro', 'Falha na conexao.', 'error');
            } finally {
                if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-save mr-1"></i>Salvar Conta'; }
            }
        }

        async function toggleBanco(id, newActive) {
            const res = await fetch('api_financeiro.php?action=save_bank', {
                method: 'POST', headers: {'Content-Type':'application/json'},
                body: JSON.stringify({ id, active: newActive })
            });
            const data = await res.json();
            if (data.success) carregarContasBancarias();
            else Swal.fire('Erro', data.message, 'error');
        }

        async function excluirBanco(id) {
            const conf = await Swal.fire({
                title: 'Excluir conta?', text: 'Esta acao nao pode ser desfeita.',
                icon: 'warning', showCancelButton: true,
                confirmButtonColor: '#ef4444', confirmButtonText: 'Excluir', cancelButtonText: 'Cancelar'
            });
            if (!conf.isConfirmed) return;
            const res = await fetch('api_financeiro.php?action=delete_bank', {
                method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ id })
            });
            const data = await res.json();
            if (data.success) {
                Swal.fire({ icon:'success', title:'Excluido!', timer:1000, showConfirmButton:false });
                carregarContasBancarias();
            } else {
                Swal.fire('Erro', data.message, 'error');
            }
        }
    </script>
</body>
</html>
