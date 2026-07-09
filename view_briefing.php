<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Briefing de Projeto | 3 Pixel Design</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- PDF Lib -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .form-control:focus { ring: 2px solid #3b82f6; outline: none; }
    </style>
</head>
<body class="min-h-screen flex flex-col">

    <!-- Header -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-30">
        <div class="max-w-4xl mx-auto px-4 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <img src="https://painel.3pixeldesign.com.br/assets/img/logo.png" onerror="this.src='https://via.placeholder.com/40'" class="h-8 w-auto">
                <div class="h-6 w-px bg-gray-300 mx-2"></div>
                <h1 class="font-bold text-gray-800 text-lg hidden sm:block" id="header-title">Carregando...</h1>
            </div>
            <div id="status-badge" class="hidden">
                <!-- Status badge injected via JS -->
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 w-full max-w-4xl mx-auto px-4 py-8">
        
        <div id="loading" class="text-center py-20">
            <i class="fas fa-circle-notch fa-spin text-blue-600 text-4xl mb-4"></i>
            <p class="text-gray-500">Carregando seu briefing...</p>
        </div>

        <div id="content" class="hidden space-y-6">
            
            <!-- Intro Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 text-center" id="intro-card">
                <h2 class="text-2xl font-bold text-gray-900 mb-2" id="briefing-title">Titulo</h2>
                <p class="text-gray-600 mb-6" id="briefing-desc">Descrição</p>
                <div class="flex justify-center text-sm text-gray-400 space-x-4">
                    <span><i class="fas fa-user mr-1"></i> <span id="client-name">Cliente</span></span>
                    <span><i class="fas fa-calendar mr-1"></i> <span id="date-created">Data</span></span>
                </div>
            </div>

            <!-- Form Container -->
            <form id="briefing-form" class="space-y-6">
                <!-- Dynamic Fields Injected Here -->
            </form>

            <!-- Actions -->
            <div class="flex flex-col sm:flex-row justify-center gap-4 mt-8 pb-12" id="action-buttons">
                <!-- Injected via JS -->
            </div>

        </div>
    </main>

    <!-- Success Modal -->
    <div id="success-modal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 backdrop-blur-sm">
        <div class="bg-white rounded-2xl p-8 max-w-sm w-full text-center shadow-2xl transform transition-all scale-100">
            <div class="w-16 h-16 bg-green-100 text-green-600 rounded-full flex items-center justify-center text-3xl mx-auto mb-4">
                <i class="fas fa-check"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-900 mb-2">Briefing Enviado!</h3>
            <p class="text-gray-600 mb-6 font-sm">Suas respostas foram salvas e nossa equipe já foi notificada. Obrigado!</p>
            <button onclick="window.location.reload()" class="bg-blue-600 text-white px-6 py-2 rounded-lg w-full font-medium hover:bg-blue-700">OK</button>
        </div>
    </div>

    <script>
        const urlParams = new URLSearchParams(window.location.search);
        const token = urlParams.get('token');
        let briefingData = null;
        let isReadOnly = false;

        document.addEventListener('DOMContentLoaded', init);

        async function init() {
            if(!token) {
                document.body.innerHTML = '<div class="h-screen flex items-center justify-center text-red-500">Token inválido ou expirado.</div>';
                return;
            }

            try {
                const res = await fetch(`api_briefing.php?action=get_briefing_data&token=${token}`);
                const data = await res.json();
                
                if(!data.success) throw new Error(data.message);
                
                briefingData = data.briefing;
                render();
            } catch(e) {
                document.getElementById('loading').innerHTML = `
                    <div class="text-red-500 p-8 bg-white rounded-xl shadow-lg border border-red-100">
                        <i class="fas fa-exclamation-triangle text-3xl mb-4"></i><br>
                        ${e.message}
                    </div>`;
            }
        }

        function render() {
            document.getElementById('loading').classList.add('hidden');
            document.getElementById('content').classList.remove('hidden');

            const b = briefingData;
            isReadOnly = b.status === 'completed';

            // Header Info
            document.getElementById('header-title').innerText = b.template_title;
            document.getElementById('briefing-title').innerText = b.template_title;
            document.getElementById('briefing-desc').innerText = b.template_desc || 'Por favor, preencha as informações abaixo com atenção.';
            document.getElementById('client-name').innerText = b.client_name;
            document.getElementById('date-created').innerText = new Date(b.created_at).toLocaleDateString('pt-BR');

            // Status Badge
            const statusBadge = document.getElementById('status-badge');
            statusBadge.classList.remove('hidden');
            if(isReadOnly) {
                statusBadge.innerHTML = `<span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide border border-green-200">Finalizado</span>`;
            } else {
                statusBadge.innerHTML = `<span class="bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide border border-blue-200">Em Aberto</span>`;
            }

            // Parse Schema and Answers
            let schema = [];
            try { schema = JSON.parse(b.structure_json); } catch(e){}
            
            let answers = {};
            try { answers = JSON.parse(b.answers_json) || {}; } catch(e){}

            // Build Form
            const form = document.getElementById('briefing-form');
            form.innerHTML = '';

            schema.forEach((field, index) => {
                const wrapper = document.createElement('div');
                wrapper.className = "bg-white p-6 rounded-xl shadow-sm border border-gray-200 transition hover:border-blue-200 hover:shadow-md";
                
                const label = document.createElement('label');
                label.className = "block text-base font-semibold text-gray-800 mb-2 flex items-center justify-between";
                label.innerHTML = `<span>${index + 1}. ${field.label} ${field.required ? '<span class="text-red-500">*</span>' : ''}</span>`;
                wrapper.appendChild(label);

                if(field.description) {
                    const desc = document.createElement('p');
                    desc.className = "text-sm text-gray-500 mb-3";
                    desc.innerText = field.description;
                    wrapper.appendChild(desc);
                }

                const value = answers[field.id] || '';
                const disabled = isReadOnly ? 'disabled' : '';
                const bgClass = isReadOnly ? 'bg-gray-50 text-gray-600' : 'bg-white';

                let inputHtml = '';

                switch(field.type) {
                    case 'textarea':
                        inputHtml = `<textarea name="${field.id}" rows="4" class="w-full border border-gray-300 rounded-lg p-3 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 ${bgClass}" placeholder="${field.placeholder || ''}" ${disabled}>${value}</textarea>`;
                        break;
                    case 'select':
                        let options = field.options || [];
                        inputHtml = `<select name="${field.id}" class="w-full border border-gray-300 rounded-lg p-3 ${bgClass}" ${disabled}>`;
                        inputHtml += `<option value="">Selecione...</option>`;
                        options.forEach(opt => {
                            const selected = value === opt ? 'selected' : '';
                            inputHtml += `<option value="${opt}" ${selected}>${opt}</option>`;
                        });
                        inputHtml += `</select>`;
                        break;
                    case 'checkbox': // Simple approach for array storage
                        let opts = field.options || [];
                        // value might be array
                        // For simplicity in this render, handling single select or comma separated if array not implemented fully in schema
                        inputHtml = `<div class="space-y-2">`;
                        opts.forEach(opt => {
                           // If stored as array/string loop
                           // Simplified:
                           inputHtml += `<div class="flex items-center"><input type="checkbox" name="${field.id}[]" value="${opt}" class="w-4 h-4 text-blue-600 border-gray-300 rounded" ${disabled}> <span class="ml-2 text-gray-700">${opt}</span></div>`; 
                        });
                        inputHtml += `</div>`;
                        // Note: checkbox values handling in save logic would need array parsing
                        break;
                    default: // Text
                        inputHtml = `<input type="text" name="${field.id}" value="${value}" class="w-full border border-gray-300 rounded-lg p-3 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 ${bgClass}" placeholder="${field.placeholder || ''}" ${disabled}>`;
                }

                const inputContainer = document.createElement('div');
                inputContainer.innerHTML = inputHtml;
                wrapper.appendChild(inputContainer);

                form.appendChild(wrapper);
            });

            // Action Buttons
            const actions = document.getElementById('action-buttons');
            if(isReadOnly) {
                actions.innerHTML = `
                   <button onclick="exportPDF()" type="button" class="bg-purple-600 hover:bg-purple-700 text-white px-8 py-3 rounded-xl shadow-lg flex items-center text-lg font-medium transition transform hover:-translate-y-1">
                        <i class="fas fa-file-pdf mr-2"></i> Baixar PDF
                    </button>
                    <div class="text-gray-400 text-sm mt-2 w-full text-center">Este formulário já foi enviado e não pode ser alterado.</div>
                `;
            } else {
                actions.innerHTML = `
                    <button onclick="submitForm(false)" type="button" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-6 py-3 rounded-xl font-medium transition">
                        <i class="fas fa-save mr-2"></i> Salvar Rascunho
                    </button>
                    <button onclick="submitForm(true)" type="button" class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 rounded-xl shadow-lg flex items-center text-lg font-medium transition transform hover:-translate-y-1">
                        <i class="fas fa-paper-plane mr-2"></i> Finalizar Briefing
                    </button>
                `;
            }
        }

        async function submitForm(isFinal) {
            if(isFinal && !confirm("Tem certeza que deseja finalizar? Você não poderá alterar as respostas depois.")) return;

            // Collect Data
            const form = document.getElementById('briefing-form');
            const formData = new FormData(form);
            let answers = {};
            
            // Basic serialization
            for(let [key, value] of formData.entries()) {
                answers[key] = value;
            }

            // Loading UI
            const btn = event.currentTarget;
            const originalText = btn.innerHTML;
            btn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Salvando...`;
            btn.disabled = true;

            const payload = new FormData();
            payload.append('token', token);
            payload.append('submit', isFinal);
            payload.append('answers_json', JSON.stringify(answers));

            try {
                const res = await fetch('api_briefing.php?action=save_briefing_answers', {
                    method: 'POST',
                    body: payload
                });
                const data = await res.json();

                if(data.success) {
                    if(isFinal) {
                        document.getElementById('success-modal').classList.remove('hidden');
                        document.getElementById('success-modal').classList.add('flex');
                    } else {
                        btn.innerHTML = `<i class="fas fa-check"></i> Salvo!`;
                        setTimeout(() => { 
                            btn.innerHTML = originalText; 
                            btn.disabled = false; 
                        }, 2000);
                    }
                } else {
                    alert('Erro: ' + data.message);
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            } catch(e) {
                alert('Erro de conexão');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }

        function exportPDF() {
            const element = document.querySelector('main');
            const opt = {
              margin:       10,
              filename:     `Briefing-${briefingData.client_name}.pdf`,
              image:        { type: 'jpeg', quality: 0.98 },
              html2canvas:  { scale: 2 },
              jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };
            
            // Hide buttons for PDF
            document.getElementById('action-buttons').style.display = 'none';
            
            html2pdf().set(opt).from(element).save().then(() => {
                document.getElementById('action-buttons').style.display = 'flex';
            });
        }
    </script>
</body>
</html>
