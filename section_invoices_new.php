
            <!-- Invoices Section - REDESIGNED -->
            <div id="invoices-section" class="section-content hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-file-invoice-dollar text-green-600"></i>
                            Minhas Faturas
                        </h2>
                        <p class="text-gray-500 text-sm mt-1">Histórico completo de pagamentos e cobranças</p>
                    </div>
                </div>
                
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                     <?php 
                        $totalPaid = 0;
                        $totalPending = 0;
                        $countOverdue = 0;
                        foreach ($payments as $p) {
                            if ($p['status'] === 'RECEIVED' || $p['status'] === 'CONFIRMED') {
                                $totalPaid += $p['value'];
                            } elseif ($p['status'] === 'PENDING') {
                                $totalPending += $p['value'];
                            } elseif ($p['status'] === 'OVERDUE') {
                                $totalPending += $p['value'];
                                $countOverdue++;
                            }
                        }
                    ?>
                    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                        <div class="flex items-center justify-between mb-2">
                            <p class="text-sm font-medium text-gray-500">Total Pago</p>
                            <div class="w-8 h-8 rounded-full bg-green-50 text-green-600 flex items-center justify-center">
                                <i class="fas fa-check"></i>
                            </div>
                        </div>
                        <p class="text-2xl font-bold text-gray-900">R$ <?= number_format($totalPaid, 2, ',', '.') ?></p>
                    </div>
                    
                    <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                        <div class="flex items-center justify-between mb-2">
                            <p class="text-sm font-medium text-gray-500">Em Aberto</p>
                            <div class="w-8 h-8 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center">
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                        <p class="text-2xl font-bold text-gray-900">R$ <?= number_format($totalPending, 2, ',', '.') ?></p>
                    </div>
                    
                    <?php if ($countOverdue > 0): ?>
                    <div class="bg-red-50 rounded-xl border border-red-200 p-6 shadow-sm animate-pulse">
                        <div class="flex items-center justify-between mb-2">
                            <p class="text-sm font-bold text-red-700">Vencidas</p>
                            <div class="w-8 h-8 rounded-full bg-red-100 text-red-600 flex items-center justify-center">
                                <i class="fas fa-exclamation"></i>
                            </div>
                        </div>
                        <p class="text-2xl font-bold text-red-700"><?= $countOverdue ?> fatura(s)</p>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
                    <?php if (empty($payments)): ?>
                        <div class="text-center py-16 text-gray-500">
                            <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-file-invoice text-4xl text-gray-300"></i>
                            </div>
                            <h3 class="text-lg font-medium text-gray-900">Nenhuma fatura encontrada</h3>
                            <p class="mt-1">Você ainda não tem cobranças registradas.</p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50 border-b border-gray-200">
                                    <tr>
                                        <th class="text-left py-4 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Descrição / ID</th>
                                        <th class="text-left py-4 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Vencimento</th>
                                        <th class="text-left py-4 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Valor</th>
                                        <th class="text-center py-4 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="text-right py-4 px-6 text-xs font-semibold text-gray-500 uppercase tracking-wider">Ações</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <?php foreach ($payments as $payment): 
                                        $statusClass = 'bg-gray-100 text-gray-800';
                                        $statusLabel = $payment['status'];
                                        $statusIcon = 'fa-circle';
                                        
                                        if ($payment['status'] === 'RECEIVED' || $payment['status'] === 'CONFIRMED') {
                                            $statusClass = 'bg-green-100 text-green-700 border border-green-200';
                                            $statusLabel = 'Pago';
                                            $statusIcon = 'fa-check';
                                        } elseif ($payment['status'] === 'overdue' || $payment['status'] === 'OVERDUE') {
                                            $statusClass = 'bg-red-100 text-red-700 border border-red-200';
                                            $statusLabel = 'Vencido';
                                            $statusIcon = 'fa-exclamation-circle';
                                        } elseif ($payment['status'] === 'pending' || $payment['status'] === 'PENDING') {
                                            $statusClass = 'bg-yellow-100 text-yellow-700 border border-yellow-200';
                                            $statusLabel = 'Pendente';
                                            $statusIcon = 'fa-clock';
                                        }
                                        
                                        $dueDate = date('d/m/Y', strtotime($payment['dueDate']));
                                        $paymentDate = isset($payment['paymentDate']) ? date('d/m/Y', strtotime($payment['paymentDate'])) : null;
                                    ?>
                                        <tr class="hover:bg-gray-50 transition-colors group">
                                            <td class="py-4 px-6">
                                                <div class="flex items-center">
                                                    <div class="flex-shrink-0 h-10 w-10 rounded-lg bg-gray-50 flex items-center justify-center text-gray-500 group-hover:bg-blue-50 group-hover:text-blue-600 transition-colors">
                                                        <i class="fas fa-file-alt"></i>
                                                    </div>
                                                    <div class="ml-4">
                                                        <p class="text-sm font-medium text-gray-900"><?= $payment['description'] ?? 'Assinatura' ?></p>
                                                        <p class="text-xs text-gray-500">ID: <?= substr($payment['id'], -8) ?></p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-4 px-6">
                                                <p class="text-sm text-gray-900 font-medium"><?= $dueDate ?></p>
                                                <?php if ($paymentDate): ?>
                                                    <p class="text-xs text-green-600">Pago em <?= $paymentDate ?></p>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-4 px-6">
                                                <p class="text-sm font-bold text-gray-900">R$ <?= number_format($payment['value'], 2, ',', '.') ?></p>
                                            </td>
                                            <td class="py-4 px-6 text-center">
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium <?= $statusClass ?>">
                                                    <i class="fas <?= $statusIcon ?> mr-1.5 text-[10px]"></i>
                                                    <?= $statusLabel ?>
                                                </span>
                                            </td>
                                            <td class="py-4 px-6 text-right">
                                                <?php if (isset($payment['invoiceUrl']) || isset($payment['bankSlipUrl'])): ?>
                                                    <a href="<?= $payment['invoiceUrl'] ?? $payment['bankSlipUrl'] ?>" target="_blank" 
                                                       class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white transition-all transform hover:scale-110 shadow-sm"
                                                       title="Visualizar Fatura/Boleto">
                                                        <i class="fas fa-external-link-alt text-xs"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-gray-300 cursor-not-allowed" title="Indisponível">
                                                        <i class="fas fa-slash"></i>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
