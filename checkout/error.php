<?php
/**
 * Página de Erro do Checkout
 */

$error = $_GET['error'] ?? 'Ocorreu um erro inesperado';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Erro no Checkout | 3 Pixel Design</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    
    <div class="min-h-screen flex items-center justify-center px-4">
        <div class="max-w-md w-full">
            
            <div class="bg-white rounded-lg shadow-xl p-8 text-center">
                
                <!-- Ícone de Erro -->
                <div class="mb-6">
                    <div class="mx-auto w-20 h-20 bg-red-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-times text-4xl text-red-600"></i>
                    </div>
                </div>
                
                <!-- Título -->
                <h1 class="text-3xl font-bold text-gray-900 mb-4">
                    Ops! Algo deu errado
                </h1>
                
                <!-- Mensagem de Erro -->
                <p class="text-gray-600 mb-8">
                    <?= htmlspecialchars($error) ?>
                </p>
                
                <!-- Botões -->
                <div class="flex flex-col gap-4">
                    <button onclick="window.history.back()" 
                            class="bg-blue-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Tentar Novamente
                    </button>
                    
                    <a href="mailto:contato@3pixeldesign.com.br" 
                       class="bg-gray-200 text-gray-700 px-8 py-3 rounded-lg font-semibold hover:bg-gray-300 transition">
                        <i class="fas fa-envelope mr-2"></i>
                        Falar com Suporte
                    </a>
                </div>
                
            </div>
            
            <p class="text-center text-gray-600 text-sm mt-8">
                © <?= date('Y') ?> 3 Pixel Design. Todos os direitos reservados.
            </p>
            
        </div>
    </div>
    
</body>
</html>
