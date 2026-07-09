<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Cliente - CRM 3 Pixel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <aside class="w-64 bg-gradient-to-b from-green-600 to-teal-700 text-white">
            <div class="p-6">
                <div class="flex items-center space-x-3 mb-8">
                    <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center">
                        <i class="fas fa-user text-green-600"></i>
                    </div>
                    <span class="text-xl font-bold">CRM 3 Pixel</span>
                </div>

                <nav class="space-y-2">
                    <a href="/client/dashboard" class="flex items-center space-x-3 bg-white/20 rounded-lg px-4 py-3">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="#" class="flex items-center space-x-3 hover:bg-white/10 rounded-lg px-4 py-3 transition opacity-50 cursor-not-allowed">
                        <i class="fas fa-file-invoice"></i>
                        <span>Faturas</span>
                    </a>
                    <a href="#" class="flex items-center space-x-3 hover:bg-white/10 rounded-lg px-4 py-3 transition opacity-50 cursor-not-allowed">
                        <i class="fas fa-credit-card"></i>
                        <span>Pagamentos</span>
                    </a>
                    <a href="#" class="flex items-center space-x-3 hover:bg-white/10 rounded-lg px-4 py-3 transition opacity-50 cursor-not-allowed">
                        <i class="fas fa-user-circle"></i>
                        <span>Perfil</span>
                    </a>
                </nav>
            </div>

            <div class="absolute bottom-0 w-64 p-6 border-t border-white/20">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-white/20 rounded-full flex items-center justify-center">
                            <i class="fas fa-user"></i>
                        </div>
                        <div>
                            <p class="text-sm font-semibold"><?= htmlspecialchars($user_name) ?></p>
                            <p class="text-xs text-white/70">Cliente</p>
                        </div>
                    </div>
                    <a href="/logout" class="text-white/70 hover:text-white transition">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 overflow-y-auto">
            <div class="p-8">
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800">Olá, <?= htmlspecialchars($user_name) ?>!</h1>
                    <p class="text-gray-600 mt-2">Bem-vindo ao seu painel</p>
                </div>

                <!-- Welcome Card -->
                <div class="bg-gradient-to-r from-green-500 to-teal-600 rounded-xl shadow-lg p-8 text-white mb-8">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-2xl font-bold mb-2">Painel em Desenvolvimento</h2>
                            <p class="text-green-100 mb-4">Estamos trabalhando para trazer novas funcionalidades para você!</p>
                            <div class="flex items-center space-x-2">
                                <i class="fas fa-info-circle"></i>
                                <span class="text-sm">Funcionalidades em breve</span>
                            </div>
                        </div>
                        <div class="hidden md:block">
                            <i class="fas fa-rocket text-8xl opacity-20"></i>
                        </div>
                    </div>
                </div>

                <!-- Info Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div class="bg-white rounded-xl shadow-md p-6">
                        <div class="flex items-center space-x-4 mb-4">
                            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-user text-green-600 text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">Informações Pessoais</h3>
                            </div>
                        </div>
                        <div class="space-y-3">
                            <div class="flex items-center justify-between py-2 border-b border-gray-100">
                                <span class="text-gray-600 text-sm">Nome:</span>
                                <span class="text-gray-800 font-medium"><?= htmlspecialchars($user_name) ?></span>
                            </div>
                            <div class="flex items-center justify-between py-2 border-b border-gray-100">
                                <span class="text-gray-600 text-sm">E-mail:</span>
                                <span class="text-gray-800 font-medium"><?= htmlspecialchars($user_email) ?></span>
                            </div>
                            <div class="flex items-center justify-between py-2">
                                <span class="text-gray-600 text-sm">Status:</span>
                                <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                    <?= htmlspecialchars($status) ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl shadow-md p-6">
                        <div class="flex items-center space-x-4 mb-4">
                            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-bell text-blue-600 text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">Notificações</h3>
                            </div>
                        </div>
                        <div class="text-center py-8">
                            <i class="fas fa-inbox text-gray-300 text-4xl mb-3"></i>
                            <p class="text-gray-500">Nenhuma notificação no momento</p>
                            <p class="text-gray-400 text-sm mt-2">Funcionalidade em breve</p>
                        </div>
                    </div>
                </div>

                <!-- Coming Soon Features -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-6">Funcionalidades em Breve</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="p-4 border border-gray-200 rounded-lg text-center hover:border-green-500 transition">
                            <i class="fas fa-file-invoice text-3xl text-gray-400 mb-3"></i>
                            <h4 class="font-semibold text-gray-700">Faturas</h4>
                            <p class="text-sm text-gray-500 mt-2">Visualize suas faturas</p>
                        </div>
                        <div class="p-4 border border-gray-200 rounded-lg text-center hover:border-green-500 transition">
                            <i class="fas fa-credit-card text-3xl text-gray-400 mb-3"></i>
                            <h4 class="font-semibold text-gray-700">Pagamentos</h4>
                            <p class="text-sm text-gray-500 mt-2">Gerencie seus pagamentos</p>
                        </div>
                        <div class="p-4 border border-gray-200 rounded-lg text-center hover:border-green-500 transition">
                            <i class="fas fa-chart-line text-3xl text-gray-400 mb-3"></i>
                            <h4 class="font-semibold text-gray-700">Relatórios</h4>
                            <p class="text-sm text-gray-500 mt-2">Acompanhe seu histórico</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
