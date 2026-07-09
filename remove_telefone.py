import os

def process_file(filepath):
    with open(filepath, 'r', encoding='utf-8') as f:
        content = f.read()

    # Change "Telefone" string for view mode in ficha_cliente
    search_view = """                                    <p class="text-sm text-gray-600">Telefone</p>
                                    <p class="font-medium"><?= htmlspecialchars($client['mobile_phone'] ?? $client['phone'] ?? 'Não informado') ?></p>"""
    replace_view = """                                    <p class="text-sm text-gray-600">Celular</p>
                                    <p class="font-medium"><?= htmlspecialchars($client['mobile_phone'] ?? $client['phone'] ?? 'Não informado') ?></p>"""
    content = content.replace(search_view, replace_view)
    
    # Remove Telefone field from edit form in ficha_cliente
    search_form = """                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Telefone</label>
                                    <input type="text" name="phone" id="phone" value="<?= htmlspecialchars($client['phone'] ?? '') ?>"
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                           placeholder="(00) 0000-0000">
                                </div>"""
    content = content.replace(search_form, "")

    with open(filepath, 'w', encoding='utf-8') as f:
        f.write(content)

process_file('ficha_cliente.php')

def process_clientes(filepath):
    with open(filepath, 'r', encoding='utf-8') as f:
        content = f.read()
    
    search_form2 = """                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Telefone</label>
                        <input type="text" name="phone" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>"""
    content = content.replace(search_form2, "")

    with open(filepath, 'w', encoding='utf-8') as f:
        f.write(content)

process_clientes('clientes.php')
