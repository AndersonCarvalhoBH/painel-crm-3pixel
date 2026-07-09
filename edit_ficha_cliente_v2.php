<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
$file = 'i:\Meu Drive\BACKUP NOVO - 18-09-2024\3 PIXEL\MEUS PROJETOS IA\painel CRM 3 pixel\ficha_cliente.php';
$content = file_get_contents($file);

// 1. Cleanup projectBillingMode (Novo Projeto)
$replace1 = '<select id="projectBillingMode" name="billing_mode" onchange="toggleCreateBillingFields()" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="PLAN">Plano (Asaas Auto)</option>
                                    <option value="MANUAL">Manual (Asaas Auto)</option>
                                    <option value="NONE">Sem cobrança</option>
                                    <option value="PIX">PIX / Manual (Fora Asaas)</option>
                                </select>';
$content = preg_replace('/<select id="projectBillingMode"[^>]*>.*?<\/select>/s', $replace1, $content);

// 2. Cleanup billingMode (Billing Modal) and ADD R$ prefix to fields
$replace2 = '<select id="billingMode" name="mode" onchange="toggleBillingFields()" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="PLAN">Plano (Asaas Auto)</option>
                            <option value="MANUAL">Manual (Asaas Auto)</option>
                            <option value="NONE">Sem cobrança</option>
                            <option value="PIX">PIX / Manual (Fora Asaas)</option>
                        </select>';
$content = preg_replace('/<select id="billingMode"[^>]*>.*?<\/select>/s', $replace2, $content);

// 3. Update tracking fields in Billing Modal to look like Nova Projeto (with R$ prefix)
$trackingFieldsUI = '<div class="md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-4 border-t border-gray-100 pt-4 mt-2">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Valor Total</label>
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-gray-400 text-xs">R$</span>
                                <input type="number" step="0.01" id="billingProjectTotalValue" oninput="calculateRemainingBilling()" class="w-full pl-8 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Valor Pago</label>
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-gray-400 text-xs">R$</span>
                                <input type="number" step="0.01" id="billingProjectPaidValue" oninput="calculateRemainingBilling()" class="w-full pl-8 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" readonly>
                            </div>
                            <p class="text-[10px] text-gray-500 mt-1">Soma das parcelas abaixo</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Restante</label>
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-gray-400 text-xs">R$</span>
                                <input type="number" step="0.01" id="billingProjectRemainingValue" readonly class="w-full pl-8 pr-3 py-2 border border-gray-200 bg-gray-50 rounded-lg cursor-not-allowed">
                            </div>
                        </div>
                    </div>';

$content = preg_replace('/<div class="md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-4 border-t border-gray-100 pt-4 mt-2">.*?<\/div>\s*<\/div>\s*<\/div>/s', $trackingFieldsUI . "\n                    </div>", $content);

// 4. Add Installments UI (Flexible match)
$installmentsUI = '
                <div class="mt-8 border-t border-gray-100 pt-6">
                    <h3 class="text-sm font-bold text-gray-900 mb-4 flex items-center">
                        <i class="fas fa-history mr-2 text-blue-500"></i>
                        Histórico de Pagamentos (Parcelas)
                    </h3>
                    
                    <div id="projectPaymentsList" class="space-y-2 mb-4 max-h-48 overflow-y-auto pr-2">
                        <!-- Carregado via JS -->
                    </div>

                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-xs font-semibold text-gray-600 mb-3 uppercase tracking-wider">Adicionar Novo Pagamento</p>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div class="md:col-span-2">
                                <input type="text" id="newPaymentDesc" placeholder="Ex: Entrada 50%" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <div class="relative">
                                    <span class="absolute left-2 top-2 text-gray-400 text-xs text-nowrap">R$</span>
                                    <input type="number" step="0.01" id="newPaymentAmount" placeholder="0.00" class="w-full pl-7 pr-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <input type="date" id="newPaymentDate" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                            <button type="button" onclick="addProjectPayment()" class="px-3 py-2 bg-green-600 text-white text-xs rounded-lg hover:bg-green-700 transition font-medium">
                                <i class="fas fa-plus mr-1"></i>Adicionar
                            </button>
                        </div>
                    </div>
                </div>';

$content = preg_replace('/<\/div>\s*<\/div>\s*<div class="flex justify-end space-x-3 mt-6">/s', '                    </div>' . "\n                </div>" . $installmentsUI . "\n\n                <div class=\"flex justify-end space-x-3 mt-6\">", $content);

file_put_contents($file, $content);
echo "SUCCESS";
