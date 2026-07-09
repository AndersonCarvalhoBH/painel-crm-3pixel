            <!-- Dashboard Section - REDESIGNED -->
            <div id="dashboard-section" class="section-content">
                <!-- 1. HEADER HERO COM STATUS -->
                <div class="relative bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-800 rounded-2xl overflow-hidden mb-8 shadow-2xl">
                    <!-- Decorative circles -->
                    <div class="absolute top-0 right-0 w-64 h-64 bg-white opacity-5 rounded-full -mr-32 -mt-16"></div>
                    <div class="absolute bottom-0 left-0 w-96 h-96 bg-white opacity-5 rounded-full -ml-48 -mb-48"></div>
                    
                    <div class="relative z-10 p-8 md:p-10">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                            <!-- Boas-vindas -->
                            <div class="flex-1">
                                <div class="flex items-center gap-4 mb-3">
                                    <div class="w-16 h-16 rounded-2xl bg-white/20 backdrop-blur-md border border-white/30 flex items-center justify-center">
                                        <span class="text-2xl font-bold text-white"><?= strtoupper(substr($client['name'], 0, 2)) ?></span>
                                    </div>
                                    <div>
                                        <h1 class="text-3xl md:text-4xl font-bold text-white mb-1">
                                            Olá, <?= htmlspecialchars(explode(' ', $client['name'])[0]) ?>! 👋
                                        </h1>
                                        <p class="text-blue-100 text-sm md:text-base">
                                            <?php 
                                            $hora = date('H');
                                            if ($hora >= 6 && $hora < 12) echo "Bom dia";
                                            elseif ($hora >= 12 && $hora < 18) echo "Boa tarde";
                                            else echo "Boa noite";
                                            ?>, seja bem-vindo(a) de volta!
                                        </p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Status Cards -->
                            <div class="flex gap-3">
                                <!-- Status da Conta -->
                                <div class="bg-white/10 backdrop-blur-md border border-white/20 rounded-xl px-6 py-4 text-center min-w-[120px]">
                                    <p class="text-xs text-blue-100 uppercase tracking-wider mb-1.5">Status</p>
                                    <div class="flex items-center justify-center gap-2">
                                        <?php if ($client['status'] === 'active'): ?>
                                            <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></div>
                                            <span class="text-white font-bold text-sm">Ativa</span>
                                        <?php else: ?>
                                            <div class="w-2 h-2 bg-yellow-400 rounded-full"></div>
                                            <span class="text-white font-bold text-sm"><?= ucfirst($client['status']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Próximo Vencimento -->
                                <?php if ($subscription && $subscription['next_billing_date']): ?>
                                <div class="bg-white/10 backdrop-blur-md border border-white/20 rounded-xl px-6 py-4 text-center min-w-[120px]">
                                    <p class="text-xs text-blue-100 uppercase tracking-wider mb-1.5">Vencimento</p>
                                    <div class="text-white font-bold text-lg">
                                        <?= date('d/m', strtotime($subscription['next_billing_date'])) ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. ALERTAS E NOTIFICAÇÕES -->
                <?php 
                $alerts = [];
                // Verificar fatura vencendo
                if ($subscription && $subscription['next_billing_date']) {
                    $diasVenc = (strtotime($subscription['next_billing_date']) - time()) / (60*60*24);
                    if ($diasVenc <= 3 && $diasVenc >= 0) {
                        $alerts[] = [
                            'type' => 'warning',
                            'icon' => 'fa-exclamation-triangle',
                            'title' => 'Fatura vencendo em '.ceil($diasVenc).' dias',
                            'message' => 'Valor: R$ '.number_format($subscription['amount'], 2, ',', '.'),
                            'action' => 'showSection(\'invoices\')',
                            'actionLabel' => 'Ver Fatura'
                        ];
                    }
                }
                // Verificar chamados aguardando
                if ($openTickets > 0) {
                    $alerts[] = [
                        'type' => 'info',
                        'icon' => 'fa-headset',
                        'title' => $openTickets.' chamado(s) em andamento',
                        'message' => 'Acompanhe o status dos seus tickets',
                        'action' => 'showSection(\'tickets\')',
                        'actionLabel' => 'Ver Chamados'
                    ];
                }
                ?>
                
                <?php if (!empty($alerts)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
                    <?php foreach ($alerts as $alert): ?>
                    <div class="bg-gradient-to-r <?= $alert['type'] === 'warning' ? 'from-amber-50 to-orange-50 border-amber-200' : 'from-blue-50 to-indigo-50 border-blue-200' ?> border-2 rounded-xl p-5 shadow-sm hover:shadow-md transition-all">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 rounded-full <?= $alert['type'] === 'warning' ? 'bg-amber-100 text-amber-600' : 'bg-blue-100 text-blue-600' ?> flex items-center justify-center flex-shrink-0">
                                <i class="fas <?= $alert['icon'] ?> text-xl"></i>
                            </div>
                            <div class="flex-1">
                                <h3 class="font-bold text-gray-900 mb-1"><?= $alert['title'] ?></h3>
                                <p class="text-sm text-gray-600 mb-3"><?= $alert['message'] ?></p>
                                <button onclick="<?= $alert['action'] ?>" class="text-sm font-medium <?= $alert['type'] === 'warning' ? 'text-amber-600 hover:text-amber-700' : 'text-blue-600 hover:text-blue-700' ?> flex items-center gap-2 group">
                                    <?= $alert['actionLabel'] ?>
                                    <i class="fas fa-arrow-right text-xs group-hover:translate-x-1 transition-transform"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- 3. KPIs E AÇÕES RÁPIDAS -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                    <!-- KPIs -->
                    <div class="lg:col-span-2">
                        <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <i class="fas fa-chart-line text-blue-600"></i>
                            Resumo da Conta
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- Mensalidade -->
                            <div class="bg-gradient-to-br from-green-500 to-emerald-600 rounded-xl p-6 text-white shadow-lg hover:shadow-xl transition-all">
                                <div class="flex items-center justify-between mb-3">
                                    <i class="fas fa-dollar-sign text-2xl opacity-80"></i>
                                    <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-arrow-up text-sm"></i>
                                    </div>
                                </div>
                                <p class="text-sm opacity-90 mb-1">Mensalidade</p>
                                <p class="text-3xl font-bold kpi-monthly-value">R$ <?= $subscription ? number_format($subscription['amount'], 2, ',', '.') : '0,00' ?></p>
                                <p class="text-xs opacity-75 mt-2"><?= $subscription ? $subscription['plan_name'] : 'Sem plano' ?></p>
                            </div>
                            
                            <!-- Chamados -->
                            <div class="bg-white border-2 border-gray-200 rounded-xl p-6 shadow-sm hover:shadow-md hover:border-blue-300 transition-all group">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                        <i class="fas fa-headset text-blue-600 text-xl"></i>
                                    </div>
                                    <?php if ($openTickets > 0): ?>
                                    <span class="px-2.5 py-1 bg-blue-600 text-white text-xs font-bold rounded-full"><?= $openTickets ?></span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-sm text-gray-600 mb-1">Chamados</p>
                                <p class="text-3xl font-bold text-gray-900"><?= $openTickets ?></p>
                                <button onclick="showSection('tickets')" class="text-xs text-blue-600 font-medium mt-2 hover:underline">Ver todos →</button>
                            </div>
                            
                            <!-- Projetos -->
                            <div class="bg-white border-2 border-gray-200 rounded-xl p-6 shadow-sm hover:shadow-md hover:border-purple-300 transition-all group">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                        <i class="fas fa-project-diagram text-purple-600 text-xl"></i>
                                    </div>
                                    <span id="dashboard-projects-count-badge" class="px-2.5 py-1 bg-purple-600 text-white text-xs font-bold rounded-full hidden">0</span>
                                </div>
                                <p class="text-sm text-gray-600 mb-1">Projetos Ativos</p>
                                <p id="dashboard-projects-count" class="text-3xl font-bold text-gray-900">...</p>
                                <button onclick="showSection('projects')" class="text-xs text-purple-600 font-medium mt-2 hover:underline">Ver todos →</button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Ações Rápidas -->
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <i class="fas fa-bolt text-amber-500"></i>
                            Ações Rápidas
                        </h3>
                        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-1 gap-3">
                            <button onclick="openTicketModal()" class="bg-white border-2 border-gray-200 rounded-xl p-4 hover:border-blue-500 hover:bg-blue-50 transition-all text-left group">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
                                        <i class="fas fa-plus text-sm"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-semibold text-gray-900 text-sm">Novo Chamado</p>
                                        <p class="text-xs text-gray-500">Precisa de ajuda?</p>
                                    </div>
                                </div>
                            </button>
                            
                            <button onclick="showSection('invoices')" class="bg-white border-2 border-gray-200 rounded-xl p-4 hover:border-green-500 hover:bg-green-50 transition-all text-left group">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-green-100 text-green-600 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
                                        <i class="fas fa-file-invoice text-sm"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-semibold text-gray-900 text-sm">Faturas</p>
                                        <p class="text-xs text-gray-500">2ª via e histórico</p>
                                    </div>
                                </div>
                            </button>
                            
                            <a href="https://wa.me/55YYXXXXXXXXX" target="_blank" class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl p-4 hover:from-green-600 hover:to-green-700 transition-all text-left group">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-white/20 text-white rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform">
                                        <i class="fab fa-whatsapp text-lg"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-semibold text-white text-sm">WhatsApp</p>
                                        <p class="text-xs text-green-100">Fale conosco</p>
                                    </div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- 4. PROJETOS EM ANDAMENTO -->
                <div class="mb-8">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-folder-open text-purple-600"></i>
                            Projetos em Andamento
                        </h3>
                        <button onclick="showSection('projects')" class="text-sm text-blue-600 hover:text-blue-700 font-medium flex items-center gap-2">
                            Ver todos
                            <i class="fas fa-arrow-right text-xs"></i>
                        </button>
                    </div>
                    
                    <div id="dashboard-projects-list" class="space-y-4">
                        <!-- Loading -->
                        <div class="bg-white rounded-xl border border-gray-200 p-8 text-center">
                            <i class="fas fa-spinner fa-spin text-gray-300 text-2xl mb-2"></i>
                            <p class="text-gray-500 text-sm">Carregando projetos...</p>
                        </div>
                    </div>
                </div>

                <!-- 5. ÚLTIMA SEÇÃO: FINANCEIRO E ATIVIDADES -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Resumo Financeiro Melhorado -->
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <i class="fas fa-wallet text-green-600"></i>
                            Financeiro
                        </h3>
                        <div class="bg-gradient-to-br from-white to-gray-50 border-2 border-gray-200 rounded-xl p-6 shadow-sm">
                            <?php 
                            $nextPayment = null;
                            $paidCount = 0;
                            $overdueCount = 0;
                            
                            foreach ($payments as $p) {
                                if ($p['status'] === 'RECEIVED' || $p['status'] === 'CONFIRMED') {
                                    $paidCount++;
                                } elseif ($p['status'] === 'OVERDUE') {
                                    $overdueCount++;
                                    if (!$nextPayment) $nextPayment = $p;
                                } elseif ($p['status'] === 'PENDING' && !$nextPayment) {
                                    $nextPayment = $p;
                                }
                            }
                            ?>
                            
                            <?php if ($nextPayment): ?>
                            <div class="mb-6">
                                <p class="text-sm text-gray-600 mb-2">Próxima Fatura</p>
                                <div class="flex items-baseline gap-2 mb-1">
                                    <span class="text-3xl font-bold text-gray-900">R$ <?= number_format($nextPayment['value'], 2, ',', '.') ?></span>
                                    <?php if ($nextPayment['status'] === 'OVERDUE'): ?>
                                    <span class="px-2 py-1 bg-red-100 text-red-700 text-xs font-bold rounded">VENCIDA</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-xs text-gray-500">Vencimento: <?= date('d/m/Y', strtotime($nextPayment['dueDate'])) ?></p>
                                
                                <?php if (isset($nextPayment['invoiceUrl']) || isset($nextPayment['bankSlipUrl'])): ?>
                                <a href="<?= $nextPayment['invoiceUrl'] ?? $nextPayment['bankSlipUrl'] ?>" target="_blank" class="mt-4 w-full bg-gradient-to-r from-green-600 to-emerald-600 text-white py-3 px-4 rounded-lg font-semibold hover:from-green-700 hover:to-emerald-700 transition-all flex items-center justify-center gap-2 shadow-lg hover:shadow-xl">
                                    <i class="fas fa-check-circle"></i>
                                    Pagar Agora
                                </a>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="border-t border-gray-200 pt-4">
                                <p class="text-sm font-semibold text-gray-700 mb-3">Histórico</p>
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="text-center p-3 bg-green-50 rounded-lg">
                                        <p class="text-2xl font-bold text-green-700"><?= $paidCount ?></p>
                                        <p class="text-xs text-gray-600">Pagas</p>
                                    </div>
                                    <div class="text-center p-3 bg-gray-100 rounded-lg">
                                        <p class="text-2xl font-bold text-gray-700"><?= $overdueCount ?></p>
                                        <p class="text-xs text-gray-600">Pendentes</p>
                                    </div>
                                </div>
                            </div>
                            
                            <button onclick="showSection('invoices')" class="mt-4 w-full text-sm text-blue-600 hover:text-blue-700 font-medium py-2">
                                Ver histórico completo →
                            </button>
                        </div>
                    </div>
                    
                    <!-- Chamados Recentes -->
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                            <i class="fas fa-ticket-alt text-blue-600"></i>
                            Meus Chamados
                        </h3>
                        <div id="dashboard-tickets-list" class="bg-white border-2 border-gray-200 rounded-xl p-6 shadow-sm">
                            <!-- Loading -->
                            <div class="text-center py-4">
                                <i class="fas fa-spinner fa-spin text-gray-300 text-xl mb-2"></i>
                                <p class="text-gray-500 text-sm">Carregando chamados...</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
