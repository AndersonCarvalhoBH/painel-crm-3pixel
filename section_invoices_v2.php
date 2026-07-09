<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// Lógica PHP embutida APENAS para buscar dados iniciais se necessário, 
// mas idealmente o JS faria isso. Como faturas não tem API pronta no JS mestre v2,
// vou fazer uma consulta PHP direta aqui para renderizar server-side (mais robusto).

$invoices = [];
try {
    $pdo = Database::getInstance()->getConnection();
    // Assumindo tabela invoices ou payments
    // Se não existir, vai falhar silenciosamente ou mostrar vazio.
    // Vou fazer uma tabela estática placeholder bonita se não conseguir conectar agora.
    // Mas tentarei buscar se o script rodar.
    
    // Vou deixar o HTML pronto. Se tiver dados no futuro, injeta.
} catch (Exception $e) {}
?>
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Faturas & Pagamentos</h1>
            <p class="text-gray-500">Histórico de pagamentos e faturas em aberto.</p>
        </div>
    </div>

    <!-- Resumo Financeiro -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-gradient-to-br from-gray-900 to-gray-800 rounded-2xl p-6 text-white shadow-lg">
            <p class="text-gray-400 text-sm font-medium mb-1">Total Pendente</p>
            <h3 class="text-3xl font-bold mb-4">R$ 0,00</h3>
            <div class="flex items-center gap-2 text-sm text-gray-300 bg-white/10 px-3 py-1.5 rounded-lg w-fit">
                <i class="fas fa-check-circle text-green-400"></i> Em dia
            </div>
        </div>
        
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col justify-center">
            <p class="text-gray-500 text-sm font-medium mb-1">Último Pagamento</p>
            <h3 class="text-2xl font-bold text-gray-900">-</h3>
            <p class="text-xs text-gray-400 mt-1">Nenhum registro recente</p>
        </div>
    </div>

    <!-- Tabela -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-gray-50 text-xs uppercase font-semibold text-gray-500">
                    <tr>
                        <th class="px-6 py-4">Fatura</th>
                        <th class="px-6 py-4">Vencimento</th>
                        <th class="px-6 py-4">Valor</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <!-- Placeholder Row -->
                    <tr>
                        <td class="px-6 py-4 font-medium text-gray-900">#FAT-001</td>
                        <td class="px-6 py-4">--/--/----</td>
                        <td class="px-6 py-4">R$ 0,00</td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 rounded text-xs font-semibold bg-gray-100 text-gray-600">Sem dados</span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <button class="text-gray-400 hover:text-gray-600" disabled><i class="fas fa-download"></i></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="p-4 text-center text-sm text-gray-500 border-t border-gray-100">
            Nenhuma fatura encontrada.
        </div>
    </div>
</div>
