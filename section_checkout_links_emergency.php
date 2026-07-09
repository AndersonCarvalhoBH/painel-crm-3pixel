<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * Versão de Emergência - Links de Checkout
 * Sem dependências, funcionalidade básica
 */
?>
<div class="bg-white rounded-lg shadow-lg p-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">
                <i class="fas fa-shopping-cart text-green-600 mr-2"></i>
                Links de Checkout
            </h2>
            <p class="text-sm text-gray-600 mt-1">Gere e gerencie links de checkout para cada plano</p>
        </div>
        <div class="flex gap-2">
            <span class="bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full text-sm font-semibold">
                <i class="fas fa-exclamation-triangle mr-1"></i>Modo Emergência
            </span>
        </div>
    </div>

    <!-- Mensagem de Status -->
    <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6">
        <p class="text-yellow-700">
            <i class="fas fa-info-circle mr-2"></i>
            <strong>Modo de Emergência Ativado</strong><br>
            Esta é uma versão simplificada. Para funcionalidade completa, verifique os logs do sistema.
        </p>
    </div>

    <!-- Estatísticas -->
    <div class="grid md:grid-cols-4 gap-4 mb-8">
        <div class="bg-green-50 p-4 rounded-lg">
            <div class="text-2xl font-bold text-green-600">3</div>
            <div class="text-sm text-gray-600">Planos Ativos</div>
        </div>
        <div class="bg-blue-50 p-4 rounded-lg">
            <div class="text-2xl font-bold text-blue-600">0</div>
            <div class="text-sm text-gray-600">Checkouts</div>
        </div>
        <div class="bg-yellow-50 p-4 rounded-lg">
            <div class="text-2xl font-bold text-yellow-600">0</div>
            <div class="text-sm text-gray-600">Pendentes</div>
        </div>
        <div class="bg-purple-50 p-4 rounded-lg">
            <div class="text-2xl font-bold text-purple-600">R$0</div>
            <div class="text-sm text-gray-600">Receita</div>
        </div>
    </div>

    <!-- Lista de Planos -->
    <div class="space-y-6">
        <!-- Plano 1 -->
        <div class="border border-gray-200 rounded-lg p-6 hover:shadow-lg transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-xl font-bold text-gray-800">Plano Básico</h3>
                    <p class="text-2xl font-bold text-green-600">R$97/mês</p>
                </div>
                <div class="text-right">
                    <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm font-semibold">
                        Ativo
                    </span>
                </div>
            </div>
            
            <div class="grid md:grid-cols-2 gap-4 mb-4">
                <div class="text-sm text-gray-600">
                    <p><strong>Checkouts:</strong> 0</p>
                    <p><strong>Aprovados:</strong> 0</p>
                </div>
                <div class="text-sm text-gray-600">
                    <p><strong>Pendentes:</strong> 0</p>
                    <p><strong>Projetos:</strong> 0</p>
                </div>
            </div>
            
            <div class="bg-gray-50 p-3 rounded-lg mb-4">
                <div class="flex items-center justify-between">
                    <code class="text-sm text-gray-700">https://seusite.com.br/checkout.php?plan_id=1</code>
                    <div class="flex gap-2">
                        <button class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                            <i class="fas fa-copy mr-1"></i>Copiar
                        </button>
                        <button class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">
                            <i class="fas fa-qrcode mr-1"></i>QR Code
                        </button>
                        <button class="bg-purple-600 text-white px-3 py-1 rounded text-sm hover:bg-purple-700">
                            <i class="fas fa-share mr-1"></i>Compartilhar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Plano 2 -->
        <div class="border border-gray-200 rounded-lg p-6 hover:shadow-lg transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-xl font-bold text-gray-800">Plano Profissional</h3>
                    <p class="text-2xl font-bold text-green-600">R$197/mês</p>
                </div>
                <div class="text-right">
                    <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm font-semibold">
                        Ativo
                    </span>
                </div>
            </div>
            
            <div class="grid md:grid-cols-2 gap-4 mb-4">
                <div class="text-sm text-gray-600">
                    <p><strong>Checkouts:</strong> 0</p>
                    <p><strong>Aprovados:</strong> 0</p>
                </div>
                <div class="text-sm text-gray-600">
                    <p><strong>Pendentes:</strong> 0</p>
                    <p><strong>Projetos:</strong> 0</p>
                </div>
            </div>
            
            <div class="bg-gray-50 p-3 rounded-lg mb-4">
                <div class="flex items-center justify-between">
                    <code class="text-sm text-gray-700">https://seusite.com.br/checkout.php?plan_id=2</code>
                    <div class="flex gap-2">
                        <button class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                            <i class="fas fa-copy mr-1"></i>Copiar
                        </button>
                        <button class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">
                            <i class="fas fa-qrcode mr-1"></i>QR Code
                        </button>
                        <button class="bg-purple-600 text-white px-3 py-1 rounded text-sm hover:bg-purple-700">
                            <i class="fas fa-share mr-1"></i>Compartilhar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Plano 3 -->
        <div class="border border-gray-200 rounded-lg p-6 hover:shadow-lg transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-xl font-bold text-gray-800">Plano Enterprise</h3>
                    <p class="text-2xl font-bold text-green-600">R$397/mês</p>
                </div>
                <div class="text-right">
                    <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm font-semibold">
                        Ativo
                    </span>
                </div>
            </div>
            
            <div class="grid md:grid-cols-2 gap-4 mb-4">
                <div class="text-sm text-gray-600">
                    <p><strong>Checkouts:</strong> 0</p>
                    <p><strong>Aprovados:</strong> 0</p>
                </div>
                <div class="text-sm text-gray-600">
                    <p><strong>Pendentes:</strong> 0</p>
                    <p><strong>Projetos:</strong> 0</p>
                </div>
            </div>
            
            <div class="bg-gray-50 p-3 rounded-lg mb-4">
                <div class="flex items-center justify-between">
                    <code class="text-sm text-gray-700">https://seusite.com.br/checkout.php?plan_id=3</code>
                    <div class="flex gap-2">
                        <button class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                            <i class="fas fa-copy mr-1"></i>Copiar
                        </button>
                        <button class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">
                            <i class="fas fa-qrcode mr-1"></i>QR Code
                        </button>
                        <button class="bg-purple-600 text-white px-3 py-1 rounded text-sm hover:bg-purple-700">
                            <i class="fas fa-share mr-1"></i>Compartilhar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Link para Debug -->
    <div class="mt-6 p-4 bg-gray-100 rounded-lg">
        <p class="text-sm text-gray-600">
            <i class="fas fa-tools mr-2"></i>
            Para diagnóstico completo, <a href="debug_sections.php" class="text-blue-600 hover:underline">clique aqui</a>
        </p>
    </div>
</div>
