
<!-- Modal Agendar Reunião -->
<div id="modalScheduleMeeting" class="fixed inset-0 z-[60] flex items-center justify-center bg-gray-900 bg-opacity-75 hidden transition-opacity duration-300">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-md mx-4 overflow-hidden border border-gray-200">
        <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-white sticky top-0 z-10">
            <h3 class="text-lg font-bold text-gray-800"><i class="fab fa-google text-red-600 mr-2"></i>Agendar Meet</h3>
            <button onclick="document.getElementById('modalScheduleMeeting').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 focus:outline-none">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <form id="formScheduleMeeting" onsubmit="submitMeeting(event); return false;" class="p-6 space-y-4">
            <input type="hidden" id="meetingLeadId" name="lead_id">
            <input type="hidden" id="meetingClientId" name="client_id">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1 font-bold italic">Título da Reunião</label>
                <input type="text" id="meetingTitle" name="title" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Ex: Reunião de Briefing - 3 Pixel">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1 font-bold italic">Início</label>
                    <input type="datetime-local" id="meetingStart" name="start_time" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1 font-bold italic">Fim</label>
                    <input type="datetime-local" id="meetingEnd" name="end_time" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1 font-bold italic">Descrição (Opcional)</label>
                <textarea id="meetingDescription" name="description" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500" placeholder="O que será discutido?"></textarea>
            </div>

            <div class="pt-2 flex flex-col gap-3">
                <button type="submit" id="btnSubmitMeeting" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-2.5 rounded-lg shadow-md transition flex items-center justify-center gap-2">
                    <i class="fas fa-calendar-plus text-red-500"></i> Agendar e Criar Link
                </button>
                <p class="text-[10px] text-gray-400 text-center uppercase tracking-wider font-bold">O convite será enviado por e-mail automaticamente.</p>
            </div>
        </form>
    </div>
</div>

<script>
async function submitMeeting(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitMeeting');
    const originalText = btn.innerHTML;
    
    // Validar datas
    const start = new Date(document.getElementById('meetingStart').value);
    const end = new Date(document.getElementById('meetingEnd').value);
    
    if (end <= start) {
        Swal.fire('Aviso', 'A data de término deve ser após o início.', 'warning');
        return;
    }

    const data = {
        lead_id: document.getElementById('meetingLeadId').value,
        client_id: document.getElementById('meetingClientId').value,
        title: document.getElementById('meetingTitle').value,
        description: document.getElementById('meetingDescription').value,
        start_time: document.getElementById('meetingStart').value,
        end_time: document.getElementById('meetingEnd').value
    };

    try {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Criando Link no Google...';
        
        const res = await fetch('api_calendar.php?action=schedule_meeting', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        });
        
        const result = await res.json();
        if (result.success) {
            Swal.fire({
                icon: 'success',
                title: 'Reunião Agendada!',
                text: 'O link do Meet foi gerado e o convite enviado.',
                footer: `<a href="${result.meet_link}" target="_blank" class="text-blue-600 font-bold underline">Link do Meet: ${result.meet_link}</a>`
            }).then(() => {
                document.getElementById('modalScheduleMeeting').classList.add('hidden');
                // Se houver função de recarregar leads, chama-a
                if (typeof loadLeadInteractions === 'function' && data.lead_id) {
                    loadLeadInteractions(data.lead_id);
                } else if (typeof loadActivityTimeline === 'function') {
                    loadActivityTimeline();
                }
            });
        } else {
            throw new Error(result.message);
        }
    } catch (err) {
        Swal.fire('Erro', err.message, 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

function openScheduleMeetingModal(type, id, title = '', email = '') {
    const modal = document.getElementById('modalScheduleMeeting');
    if (!modal) return;
    
    document.getElementById('formScheduleMeeting').reset();
    document.getElementById('meetingLeadId').value = (type === 'lead') ? id : '';
    document.getElementById('meetingClientId').value = (type === 'client') ? id : '';
    document.getElementById('meetingTitle').value = title ? `Reunião: ${title}` : '';
    
    // Set default dates (1h from now)
    const now = new Date();
    const inOneHour = new Date(now.getTime() + (60 * 60 * 1000));
    const inTwoHours = new Date(now.getTime() + (120 * 60 * 1000));
    
    document.getElementById('meetingStart').value = inOneHour.toISOString().slice(0, 16);
    document.getElementById('meetingEnd').value = inTwoHours.toISOString().slice(0, 16);
    
    modal.classList.remove('hidden');
}
</script>
