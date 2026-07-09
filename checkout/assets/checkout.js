/**
 * JavaScript para o sistema de checkout
 */

document.addEventListener('DOMContentLoaded', function () {

    // Elementos do formulário
    const form = document.getElementById('checkoutForm');
    const cepInput = document.getElementById('cep');
    const passwordInput = document.getElementById('password');
    const passwordConfirmInput = document.getElementById('password_confirm');

    // Máscaras de input
    applyMasks();

    // Busca de CEP
    if (cepInput) {
        cepInput.addEventListener('blur', buscarCEP);
    }

    // Toggle para opções de pagamento (Cartão de Crédito)
    const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
    const ccDataBlock = document.getElementById('creditCardData');

    if (paymentRadios.length > 0 && ccDataBlock) {
        paymentRadios.forEach(radio => {
            radio.addEventListener('change', function () {
                if (this.value === 'credit_card') {
                    ccDataBlock.classList.remove('hidden');
                    document.getElementById('cc_holder_name').setAttribute('required', 'true');
                    document.getElementById('cc_number').setAttribute('required', 'true');
                    document.getElementById('cc_expiry').setAttribute('required', 'true');
                    document.getElementById('cc_cvv').setAttribute('required', 'true');
                } else {
                    ccDataBlock.classList.add('hidden');
                    document.getElementById('cc_holder_name').removeAttribute('required');
                    document.getElementById('cc_number').removeAttribute('required');
                    document.getElementById('cc_expiry').removeAttribute('required');
                    document.getElementById('cc_cvv').removeAttribute('required');
                }
            });
        });
    }

    // Validação de senha
    if (passwordConfirmInput) {
        passwordConfirmInput.addEventListener('blur', validarSenhas);
    }

    // Validação do formulário
    if (form) {
        form.addEventListener('submit', handleSubmit);
    }

});

/**
 * Aplicar máscaras nos inputs
 */
function applyMasks() {
    // Máscara de telefone
    const phoneInput = document.querySelector('input[name="phone"]');
    if (phoneInput) {
        phoneInput.addEventListener('input', function (e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length <= 11) {
                value = value.replace(/^(\d{2})(\d)/g, '($1) $2');
                value = value.replace(/(\d)(\d{4})$/, '$1-$2');
            }
            e.target.value = value;
        });
    }

    // Máscara de CPF/CNPJ
    const cpfCnpjInput = document.querySelector('input[name="cpf_cnpj"]');
    if (cpfCnpjInput) {
        cpfCnpjInput.addEventListener('input', function (e) {
            let value = e.target.value.replace(/\D/g, '');

            if (value.length <= 11) {
                // CPF
                value = value.replace(/(\d{3})(\d)/, '$1.$2');
                value = value.replace(/(\d{3})(\d)/, '$1.$2');
                value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
            } else {
                // CNPJ
                value = value.replace(/^(\d{2})(\d)/, '$1.$2');
                value = value.replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3');
                value = value.replace(/\.(\d{3})(\d)/, '.$1/$2');
                value = value.replace(/(\d{4})(\d)/, '$1-$2');
            }

            e.target.value = value;
        });
    }

    // Máscara de CEP
    const cepInput = document.querySelector('input[name="cep"]');
    if (cepInput) {
        cepInput.addEventListener('input', function (e) {
            let value = e.target.value.replace(/\D/g, '');
            value = value.replace(/^(\d{5})(\d)/, '$1-$2');
            e.target.value = value;
        });
    }

    // Máscara de Cartão de Crédito (Número)
    const ccNumberInput = document.getElementById('cc_number');
    if (ccNumberInput) {
        ccNumberInput.addEventListener('input', function (e) {
            let value = e.target.value.replace(/\D/g, '');
            value = value.replace(/(\d{4})(?=\d)/g, '$1 ');
            e.target.value = value;
        });
    }

    // Máscara de Validade do Cartão (MM/AAAA)
    const ccExpiryInput = document.getElementById('cc_expiry');
    if (ccExpiryInput) {
        ccExpiryInput.addEventListener('input', function (e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 2) {
                value = value.replace(/^(\d{2})(\d{1,4})$/, '$1/$2');
            }
            e.target.value = value;
        });
    }

    // Máscara CVV
    const ccCvvInput = document.getElementById('cc_cvv');
    if (ccCvvInput) {
        ccCvvInput.addEventListener('input', function (e) {
            e.target.value = e.target.value.replace(/\D/g, '');
        });
    }
}

/**
 * Buscar endereço pelo CEP
 */
async function buscarCEP() {
    const cep = this.value.replace(/\D/g, '');

    if (cep.length !== 8) {
        return;
    }

    // Adicionar classe de loading
    this.classList.add('loading-cep');

    try {
        const response = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
        const data = await response.json();

        if (data.erro) {
            showError(this, 'CEP não encontrado');
            return;
        }

        // Preencher campos
        document.getElementById('street').value = data.logradouro || '';
        document.getElementById('neighborhood').value = data.bairro || '';
        document.getElementById('city').value = data.localidade || '';
        document.getElementById('state').value = data.uf || '';

        // Focar no campo número
        document.querySelector('input[name="number"]').focus();

    } catch (error) {
        console.error('Erro ao buscar CEP:', error);
        showError(this, 'Erro ao buscar CEP. Tente novamente.');
    } finally {
        this.classList.remove('loading-cep');
    }
}

/**
 * Validar senhas
 */
function validarSenhas() {
    const password = document.getElementById('password').value;
    const passwordConfirm = this.value;

    if (password !== passwordConfirm) {
        showError(this, 'As senhas não coincidem');
        return false;
    }

    if (password.length < 8) {
        showError(document.getElementById('password'), 'A senha deve ter no mínimo 8 caracteres');
        return false;
    }

    clearError(this);
    clearError(document.getElementById('password'));
    return true;
}

/**
 * Validar CPF
 */
function validarCPF(cpf) {
    cpf = cpf.replace(/\D/g, '');

    if (cpf.length !== 11) return false;

    // Verifica se todos os dígitos são iguais
    if (/^(\d)\1+$/.test(cpf)) return false;

    // Validação do primeiro dígito
    let soma = 0;
    for (let i = 0; i < 9; i++) {
        soma += parseInt(cpf.charAt(i)) * (10 - i);
    }
    let resto = 11 - (soma % 11);
    let digito1 = resto >= 10 ? 0 : resto;

    if (digito1 !== parseInt(cpf.charAt(9))) return false;

    // Validação do segundo dígito
    soma = 0;
    for (let i = 0; i < 10; i++) {
        soma += parseInt(cpf.charAt(i)) * (11 - i);
    }
    resto = 11 - (soma % 11);
    let digito2 = resto >= 10 ? 0 : resto;

    return digito2 === parseInt(cpf.charAt(10));
}

/**
 * Validar CNPJ
 */
function validarCNPJ(cnpj) {
    cnpj = cnpj.replace(/\D/g, '');

    if (cnpj.length !== 14) return false;

    // Verifica se todos os dígitos são iguais
    if (/^(\d)\1+$/.test(cnpj)) return false;

    // Validação dos dígitos verificadores
    let tamanho = cnpj.length - 2;
    let numeros = cnpj.substring(0, tamanho);
    let digitos = cnpj.substring(tamanho);
    let soma = 0;
    let pos = tamanho - 7;

    for (let i = tamanho; i >= 1; i--) {
        soma += numeros.charAt(tamanho - i) * pos--;
        if (pos < 2) pos = 9;
    }

    let resultado = soma % 11 < 2 ? 0 : 11 - (soma % 11);
    if (resultado != digitos.charAt(0)) return false;

    tamanho = tamanho + 1;
    numeros = cnpj.substring(0, tamanho);
    soma = 0;
    pos = tamanho - 7;

    for (let i = tamanho; i >= 1; i--) {
        soma += numeros.charAt(tamanho - i) * pos--;
        if (pos < 2) pos = 9;
    }

    resultado = soma % 11 < 2 ? 0 : 11 - (soma % 11);
    return resultado == digitos.charAt(1);
}

/**
 * Validar e-mail
 */
function validarEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

/**
 * Handle submit do formulário
 */
async function handleSubmit(e) {
    e.preventDefault();

    // Limpar erros anteriores
    document.querySelectorAll('.error').forEach(el => el.classList.remove('error'));
    document.querySelectorAll('.error-message').forEach(el => el.remove());

    // Validações
    let isValid = true;

    // Validar e-mail
    const emailInput = document.querySelector('input[name="email"]');
    if (!validarEmail(emailInput.value)) {
        showError(emailInput, 'E-mail inválido');
        isValid = false;
    }

    // Validar CPF/CNPJ
    const cpfCnpjInput = document.querySelector('input[name="cpf_cnpj"]');
    const cpfCnpj = cpfCnpjInput.value.replace(/\D/g, '');

    if (cpfCnpj.length === 11) {
        if (!validarCPF(cpfCnpj)) {
            showError(cpfCnpjInput, 'CPF inválido');
            isValid = false;
        }
    } else if (cpfCnpj.length === 14) {
        if (!validarCNPJ(cpfCnpj)) {
            showError(cpfCnpjInput, 'CNPJ inválido');
            isValid = false;
        }
    } else {
        showError(cpfCnpjInput, 'CPF/CNPJ inválido');
        isValid = false;
    }

    // Validar senhas
    if (!validarSenhas.call(document.getElementById('password_confirm'))) {
        isValid = false;
    }

    // Validar método de pagamento
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
    if (!paymentMethod) {
        alert('Por favor, selecione um método de pagamento');
        isValid = false;
    }

    if (!isValid) {
        // Scroll para o primeiro erro
        const firstError = document.querySelector('.error');
        if (firstError) {
            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        return;
    }

    // Desabilitar botão e mostrar loading
    const submitBtn = e.target.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.classList.add('loading');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Processando...';

    // Executar reCAPTCHA v3
    let recaptchaToken = '';
    if (typeof grecaptcha !== 'undefined') {
        try {
            recaptchaToken = await grecaptcha.execute('6LcExample_SITE_KEY', { action: 'checkout' });
        } catch (error) {
            console.warn('reCAPTCHA não disponível:', error);
        }
    }

    // Enviar formulário
    try {
        const formData = new FormData(e.target);
        if (recaptchaToken) {
            formData.append('recaptcha_token', recaptchaToken);
        }

        const response = await fetch('process.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            // Pagamento Concluído ou em Processamento
            if (result.boleto_url) {
                mostrarBoleto(result);
            } else if (result.pix_qrcode) {
                mostrarPIX(result);
            } else if (result.redirect) {
                window.location.href = result.redirect;
            } else {
                window.location.href = 'success.php?session=' + result.session_token;
            }
        } else {
            alert(result.message || 'Erro ao processar pagamento. Tente novamente.');
            submitBtn.disabled = false;
            submitBtn.classList.remove('loading');
            submitBtn.innerHTML = '<i class="fas fa-lock mr-2"></i> Finalizar Compra';
        }

    } catch (error) {
        console.error('Erro:', error);
        alert('Erro ao processar pagamento. Tente novamente.');
        submitBtn.disabled = false;
        submitBtn.classList.remove('loading');
        submitBtn.innerHTML = '<i class="fas fa-lock mr-2"></i> Finalizar Compra';
    }
}

/**
 * Mostrar erro em campo
 */
function showError(input, message) {
    input.classList.add('error');

    // Remover mensagem de erro anterior
    const existingError = input.parentElement.querySelector('.error-message');
    if (existingError) {
        existingError.remove();
    }

    // Adicionar nova mensagem
    const errorDiv = document.createElement('div');
    errorDiv.className = 'error-message';
    errorDiv.textContent = message;
    input.parentElement.appendChild(errorDiv);
}

/**
 * Limpar erro de campo
 */
function clearError(input) {
    input.classList.remove('error');
    const errorMsg = input.parentElement.querySelector('.error-message');
    if (errorMsg) {
        errorMsg.remove();
    }
}

/**
 * Mostrar modal com QR Code do PIX
 */
function mostrarPIX(data) {
    // Criar modal
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
            <h2 class="text-2xl font-bold text-gray-900 mb-4 text-center">
                Pagamento via PIX
            </h2>
            
            <div class="text-center mb-6">
                <img src="${data.pix_qrcode}" alt="QR Code PIX" class="mx-auto mb-4" style="max-width: 300px;">
                
                <p class="text-gray-600 mb-4">
                    Escaneie o QR Code acima com o app do seu banco ou copie o código abaixo:
                </p>
                
                <div class="bg-gray-100 p-3 rounded-lg mb-4">
                    <code class="text-sm break-all">${data.pix_code}</code>
                </div>
                
                <button onclick="copiarPIX('${data.pix_code}')" 
                        class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-copy mr-2"></i> Copiar Código PIX
                </button>
            </div>
            
            <div class="border-t pt-4">
                <p class="text-sm text-gray-600 text-center mb-4">
                    Após o pagamento, você receberá um e-mail de confirmação em até 5 minutos.
                </p>
                
                <button onclick="window.location.href='success.php?session=${data.session_token}'" 
                        class="w-full bg-gray-200 text-gray-700 py-2 rounded-lg hover:bg-gray-300 transition">
                    Já Paguei
                </button>
            </div>
        </div>
    `;

    document.body.appendChild(modal);
}

/**
 * Copiar código PIX
 */
function copiarPIX(code) {
    navigator.clipboard.writeText(code).then(() => {
        alert('Código PIX copiado!');
    }).catch(err => {
        console.error('Erro ao copiar:', err);
    });
}

/**
 * Mostrar modal com o Link do Boleto
 */
function mostrarBoleto(data) {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
            <h2 class="text-2xl font-bold text-gray-900 mb-4 text-center">
                Pedido Gerado com Sucesso!
            </h2>
            
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-barcode text-blue-600 text-3xl"></i>
                </div>
                
                <p class="text-gray-600 mb-4">
                    O seu boleto foi gerado e está pronto para o pagamento. O prazo de compensação é de 1 a 3 dias úteis.
                </p>
                
                <a href="${data.boleto_url}" target="_blank"
                   class="inline-block bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-medium mb-4 shadow-sm w-full">
                    <i class="fas fa-print mr-2"></i> Abrir / Imprimir Boleto
                </a>
            </div>
            
            <div class="border-t pt-4 text-center">
                <button onclick="window.location.href='success.php?session=${data.session_token}'" 
                        class="w-full bg-gray-200 text-gray-700 py-3 rounded-lg hover:bg-gray-300 transition font-medium">
                    Acompanhar Pedido
                </button>
            </div>
        </div>
    `;

    document.body.appendChild(modal);
}

