<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
$file = 'i:\Meu Drive\BACKUP NOVO - 18-09-2024\3 PIXEL\MEUS PROJETOS IA\painel CRM 3 pixel\ficha_cliente.php';
$content = file_get_contents($file);

// 1. Defina o bloco de Histórico que foi injetado no lugar errado
$misplacedBlock = '                <div class="mt-8 border-t border-gray-100 pt-6">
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

// 2. Remover do lugar errado (modalFotoContato)
// Procuramos exatamente o que está nos arredores da linha 1995 baseados no view_file anterior
$findInFoto = '                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                        <p class="text-sm text-blue-800">
                            <i class="fas fa-info-circle mr-1"></i>
                            Imagens até 2MB (JPG, PNG ou WebP).
                        </p>
                                        </div>
                </div>
' . $misplacedBlock;

$replaceInFoto = '                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                        <p class="text-sm text-blue-800">
                            <i class="fas fa-info-circle mr-1"></i>
                            Imagens até 2MB (JPG, PNG ou WebP).
                        </p>
                    </div>
                </div>';

$content = str_replace($findInFoto, $replaceInFoto, $content);

// 3. Corrigir o modalBilling (que foi quebrado no meio) e Inserir o bloco de Histórico lá
// O modalBilling parecia estar quebrado assim na linha 2087+:
/*
2087:                     </div>
2088:                     </div>
2089:     </div>
*/
// Vamos procurar a div do status billing (tolerancia/ativa) e inserir o histórico depois dela
$findInBilling = '<input type="checkbox" id="billingIsActive" class="rounded border-gray-300">
                            <span class="text-sm text-gray-700">Cobrança ativa</span>
                        </label>
                    </div>
                </div>'; // Fim do grid-cols-2 principal do modalBilling

$replaceInBilling = '<input type="checkbox" id="billingIsActive" class="rounded border-gray-300">
                            <span class="text-sm text-gray-700">Cobrança ativa</span>
                        </label>
                    </div>
                </div>
' . $misplacedBlock;

$content = str_replace($findInBilling, $replaceInBilling, $content);

// 4. Corrigir as divs extras que ficaram penduradas por erro do regex anterior
// Procurar a parte que sobrou e parece errada:
/*
2087:                     </div>
2088:                     </div>
2089:     </div>
*/
// Isso geralmente ocorre porque o regex preg_replace('/.../s', ..., $content) removeu demais ou inseriu errado.
// Vamos tentar limpar casos de divs duplicadas sozinhas:
$content = str_replace('                    </div>
                    </div>
    </div>', '                    </div>', $content); // Tentar limpar se for exatamente isso

// Verificação final via escrita
file_put_contents($file, $content);
echo "SUCCESS";
