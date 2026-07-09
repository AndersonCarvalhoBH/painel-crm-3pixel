// Função para editar contato
function editarContato(userId) {
    // Buscar dados do contato
    fetch(`api_client_users.php?action=get&id=${userId}`)
        .then(res => res.json())
        .then(data => {
            if (!data.success) throw new Error(data.message || 'Erro ao buscar contato');
            
            const user = data.user;
            
            // Preencher modal de edição
            document.getElementById('editContactId').value = user.id;
            document.getElementById('editContactName').value = user.name || '';
            document.getElementById('editContactEmail').value = user.email || '';
            document.getElementById('editContactPhone').value = user.phone || '';
            document.getElementById('editContactMobile').value = user.mobile_phone || '';
            document.getElementById('editContactRole').value = user.role || '';
            
            // Mostrar modal
            document.getElementById('modalEditarContato').classList.remove('hidden');
            document.getElementById('modalEditarContato').classList.add('flex');
        })
        .catch(err => {
            alert('Erro ao carregar contato: ' + err.message);
        });
}

// Função para fechar modal de edição
function fecharModalEditarContato() {
    document.getElementById('modalEditarContato').classList.add('hidden');
    document.getElementById('modalEditarContato').classList.remove('flex');
}

// Função para salvar edição de contato
function salvarEdicaoContato() {
    const userId = document.getElementById('editContactId').value;
    const data = {
        id: userId,
        name: document.getElementById('editContactName').value,
        email: document.getElementById('editContactEmail').value,
        phone: document.getElementById('editContactPhone').value,
        mobile_phone: document.getElementById('editContactMobile').value,
        role: document.getElementById('editContactRole').value
    };
    
    fetch('api_client_users.php?action=update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(result => {
        if (!result.success) throw new Error(result.message || 'Erro ao salvar');
        
        alert('Contato atualizado com sucesso!');
        fecharModalEditarContato();
        location.reload(); // Recarregar página para mostrar mudanças
    })
    .catch(err => {
        alert('Erro ao salvar contato: ' + err.message);
    });
}
