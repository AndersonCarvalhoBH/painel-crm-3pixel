<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
/**
 * Versão de Emergência - Integrações IA
 * Sem dependências, funcionalidade básica
 */

// Simplesmente mostrar HTML sem processamento PHP complexo
?>
<div class="bg-white rounded-lg shadow-lg p-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">
                <i class="fas fa-robot text-purple-600 mr-2"></i>
                Integrações com IA
            </h2>
            <p class="text-sm text-gray-600 mt-1">Configure as APIs de IA para geração automática de documentos</p>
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

    <!-- Cards de Status -->
    <div class="grid md:grid-cols-2 gap-6 mb-8">
        <!-- Gemini -->
        <div class="border border-gray-300 rounded-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold">
                    <i class="fab fa-google text-2xl mr-2"></i>Google Gemini
                </h3>
                <span class="bg-gray-400 text-white px-3 py-1 rounded-full text-sm">
                    <i class="fas fa-times mr-1"></i>Não Configurado
                </span>
            </div>
            
            <div class="space-y-2 text-sm">
                <p><strong>Modelo:</strong> gemini-pro</p>
                <p><strong>Custo:</strong> <span class="text-green-600 font-bold">Gratuito</span></p>
                <p><strong>Limite:</strong> 60 requisições/minuto</p>
                <p><strong>Prioridade:</strong> Principal (usa primeiro)</p>
            </div>
        </div>

        <!-- GPT-4 -->
        <div class="border border-gray-300 rounded-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold">
                    <i class="fas fa-brain text-2xl mr-2"></i>OpenAI GPT-4
                </h3>
                <span class="bg-gray-400 text-white px-3 py-1 rounded-full text-sm">
                    <i class="fas fa-times mr-1"></i>Não Configurado
                </span>
            </div>
            
            <div class="space-y-2 text-sm">
                <p><strong>Modelo:</strong> gpt-4-turbo-preview</p>
                <p><strong>Custo:</strong> ~$0.03/1K tokens</p>
                <p><strong>Uso:</strong> Fallback (opcional)</p>
                <p><strong>Prioridade:</strong> Secundária (se Gemini falhar)</p>
            </div>
        </div>
    </div>

    <!-- Formulário Simples -->
    <div class="bg-gray-50 p-6 rounded-lg mb-6">
        <h3 class="text-lg font-bold mb-4">
            <i class="fab fa-google mr-2 text-purple-600"></i>Configurar API Gemini
        </h3>
        <form method="POST" action="debug_sections.php">
            <input type="hidden" name="action" value="save_gemini_key">
            <input type="text" name="gemini_api_key" 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 font-mono text-sm mb-3"
                   placeholder="AIzaSy...">
            <p class="text-sm text-gray-600 mb-3">
                <i class="fas fa-info-circle mr-1"></i>
                Obtenha gratuitamente em: <a href="https://makersuite.google.com/app/apikey" target="_blank" class="text-blue-600 hover:underline font-semibold">makersuite.google.com/app/apikey</a>
            </p>
            <button type="submit" class="bg-purple-600 hover:bg-purple-700 text-white px-6 py-3 rounded-lg font-semibold transition">
                <i class="fas fa-save mr-2"></i>Salvar Configuração
            </button>
        </form>
    </div>

    <!-- Informações -->
    <div class="mt-8 p-6 bg-blue-50 rounded-lg border border-blue-200">
        <h3 class="text-lg font-bold text-blue-900 mb-4">
            <i class="fas fa-lightbulb mr-2"></i>Como Funciona
        </h3>
        
        <div class="space-y-3 text-sm text-blue-800">
            <div class="flex items-start gap-3">
                <i class="fas fa-check-circle text-blue-600 mt-1"></i>
                <div>
                    <strong>Gemini (Gratuito):</strong> Usado como principal. Gera documentos sem custo.
                </div>
            </div>
            <div class="flex items-start gap-3">
                <i class="fas fa-check-circle text-blue-600 mt-1"></i>
                <div>
                    <strong>GPT-4 (Pago):</strong> Usado apenas se Gemini falhar. Backup opcional.
                </div>
            </div>
            <div class="flex items-start gap-3">
                <i class="fas fa-check-circle text-blue-600 mt-1"></i>
                <div>
                    <strong>Automático:</strong> Sistema escolhe automaticamente a melhor opção.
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
