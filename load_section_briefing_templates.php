<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('default_charset', 'UTF-8');
// load_section_briefing_templates.php
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<div class="flex-1 overflow-y-auto bg-gray-50 h-full p-8">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Templates de Briefing</h1>
            <p class="text-sm text-gray-500 mt-1">Gerencie perguntas padrão para os briefings</p>
        </div>
        <button class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm font-medium">
            + Novo Template
        </button>
    </div>

    <div class="bg-white p-12 rounded-xl border border-gray-200 text-center shadow-sm">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-blue-50 mb-4">
            <i class="fas fa-clipboard-list text-3xl text-blue-500"></i>
        </div>
        <h3 class="text-lg font-medium text-gray-900">Gerenciador de Templates</h3>
        <p class="text-gray-500 mt-2 max-w-sm mx-auto">Em breve você poderá criar formulários personalizados.</p>
        <div class="mt-6">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                Em Desenvolvimento
            </span>
        </div>
    </div>
</div>
