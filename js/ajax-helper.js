/**
 * AJAX Helper - Sistema de requisições AJAX blindado contra falhas
 * 
 * Este helper garante:
 * - Tratamento de erro padrão em todas as requisições
 * - Logs claros no console para debug
 * - Validação de resposta JSON
 * - Feedback visual de erros
 * - Timeout configurável
 * 
 * @version 1.0.0
 * @author Sistema CRM 3 Pixel
 */

const AjaxHelper = {
    
    /**
     * Configurações padrão
     */
    config: {
        timeout: 30000, // 30 segundos
        debug: true, // Ativar logs detalhados
        showAlerts: true // Mostrar alertas de erro
    },

    /**
     * Realizar requisição AJAX com tratamento completo de erros
     * 
     * @param {Object} options - Opções da requisição
     * @param {string} options.url - URL do endpoint
     * @param {string} options.method - Método HTTP (GET, POST, PUT, DELETE)
     * @param {Object} options.data - Dados a enviar (opcional)
     * @param {Function} options.success - Callback de sucesso
     * @param {Function} options.error - Callback de erro (opcional)
     * @param {boolean} options.showLoader - Mostrar loader (opcional)
     * @returns {Promise}
     */
    request: function(options) {
        const self = this;
        const startTime = Date.now();
        
        // Validar parâmetros obrigatórios
        if (!options.url) {
            console.error('[AjaxHelper] URL é obrigatória');
            return Promise.reject(new Error('URL é obrigatória'));
        }
        
        if (!options.method) {
            options.method = 'GET';
        }
        
        // Log de início
        if (self.config.debug) {
            console.log(`[AjaxHelper] 🚀 ${options.method} ${options.url}`, {
                data: options.data,
                timestamp: new Date().toISOString()
            });
        }
        
        // Mostrar loader se solicitado
        if (options.showLoader) {
            self.showLoader();
        }
        
        // Configurar requisição
        const ajaxConfig = {
            url: options.url,
            method: options.method,
            dataType: 'json',
            timeout: options.timeout || self.config.timeout,
            
            success: function(response) {
                const duration = Date.now() - startTime;
                
                // Log de sucesso
                if (self.config.debug) {
                    console.log(`[AjaxHelper] ✅ ${options.method} ${options.url} (${duration}ms)`, response);
                }
                
                // Ocultar loader
                if (options.showLoader) {
                    self.hideLoader();
                }
                
                // Validar estrutura da resposta
                if (!self.validateResponse(response)) {
                    console.error('[AjaxHelper] ⚠️ Resposta com estrutura inválida:', response);
                    
                    if (options.error) {
                        options.error({
                            success: false,
                            message: 'Resposta do servidor com formato inválido'
                        });
                    }
                    return;
                }
                
                // Verificar se foi sucesso
                if (response.success === false) {
                    console.warn('[AjaxHelper] ⚠️ Requisição retornou success=false:', response.message);
                    
                    if (self.config.showAlerts && response.message) {
                        self.showError(response.message);
                    }
                    
                    if (options.error) {
                        options.error(response);
                    }
                    return;
                }
                
                // Executar callback de sucesso
                if (options.success) {
                    options.success(response);
                }
            },
            
            error: function(xhr, status, error) {
                const duration = Date.now() - startTime;
                
                // Ocultar loader
                if (options.showLoader) {
                    self.hideLoader();
                }
                
                // Montar objeto de erro detalhado
                const errorDetails = {
                    status: xhr.status,
                    statusText: xhr.statusText,
                    error: error,
                    ajaxStatus: status,
                    responseText: xhr.responseText,
                    duration: duration
                };
                
                // Log de erro
                console.error(`[AjaxHelper] ❌ ${options.method} ${options.url} (${duration}ms)`, errorDetails);
                
                // Tentar parsear resposta JSON do erro
                let errorMessage = 'Erro ao processar requisição';
                try {
                    const jsonResponse = JSON.parse(xhr.responseText);
                    if (jsonResponse.message) {
                        errorMessage = jsonResponse.message;
                    }
                } catch (e) {
                    // Resposta não é JSON válido
                    if (xhr.status === 0) {
                        errorMessage = 'Erro de conexão. Verifique sua internet.';
                    } else if (xhr.status === 401) {
                        errorMessage = 'Sessão expirada. Faça login novamente.';
                    } else if (xhr.status === 403) {
                        errorMessage = 'Acesso negado.';
                    } else if (xhr.status === 404) {
                        errorMessage = 'Endpoint não encontrado.';
                    } else if (xhr.status === 500) {
                        errorMessage = 'Erro interno do servidor.';
                    } else if (status === 'timeout') {
                        errorMessage = 'Tempo de requisição esgotado.';
                    } else if (status === 'parsererror') {
                        errorMessage = 'Erro ao processar resposta do servidor (JSON inválido).';
                        console.error('[AjaxHelper] 🔴 RESPOSTA NÃO É JSON:', xhr.responseText.substring(0, 500));
                    }
                }
                
                // Mostrar erro ao usuário
                if (self.config.showAlerts) {
                    self.showError(errorMessage);
                }
                
                // Executar callback de erro customizado
                if (options.error) {
                    options.error({
                        success: false,
                        message: errorMessage,
                        details: errorDetails
                    });
                }
            }
        };
        
        // Adicionar dados se for POST/PUT
        if (options.method === 'POST' || options.method === 'PUT') {
            ajaxConfig.contentType = 'application/json';
            ajaxConfig.data = JSON.stringify(options.data || {});
        }
        
        // Executar requisição
        return $.ajax(ajaxConfig);
    },
    
    /**
     * Validar estrutura da resposta JSON
     */
    validateResponse: function(response) {
        if (typeof response !== 'object') {
            return false;
        }
        
        // Deve ter pelo menos a propriedade 'success'
        if (!response.hasOwnProperty('success')) {
            return false;
        }
        
        return true;
    },
    
    /**
     * Mostrar mensagem de erro
     */
    showError: function(message) {
        // Tentar usar Swal se disponível
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Erro',
                text: message,
                confirmButtonColor: '#dc3545'
            });
        } else {
            alert('Erro: ' + message);
        }
    },
    
    /**
     * Mostrar mensagem de sucesso
     */
    showSuccess: function(message) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: 'Sucesso',
                text: message,
                confirmButtonColor: '#28a745',
                timer: 2000
            });
        } else {
            alert(message);
        }
    },
    
    /**
     * Mostrar loader
     */
    showLoader: function() {
        if ($('#ajax-loader').length === 0) {
            $('body').append(`
                <div id="ajax-loader" style="
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0,0,0,0.5);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    z-index: 9999;
                ">
                    <div style="
                        background: white;
                        padding: 20px;
                        border-radius: 8px;
                        text-align: center;
                    ">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Carregando...</span>
                        </div>
                        <p style="margin-top: 10px; margin-bottom: 0;">Processando...</p>
                    </div>
                </div>
            `);
        } else {
            $('#ajax-loader').show();
        }
    },
    
    /**
     * Ocultar loader
     */
    hideLoader: function() {
        $('#ajax-loader').hide();
    },
    
    /**
     * Atalho para GET
     */
    get: function(url, success, error) {
        return this.request({
            url: url,
            method: 'GET',
            success: success,
            error: error
        });
    },
    
    /**
     * Atalho para POST
     */
    post: function(url, data, success, error) {
        return this.request({
            url: url,
            method: 'POST',
            data: data,
            success: success,
            error: error
        });
    },
    
    /**
     * Atalho para PUT
     */
    put: function(url, data, success, error) {
        return this.request({
            url: url,
            method: 'PUT',
            data: data,
            success: success,
            error: error
        });
    },
    
    /**
     * Atalho para DELETE
     */
    delete: function(url, success, error) {
        return this.request({
            url: url,
            method: 'DELETE',
            success: success,
            error: error
        });
    }
};

// Tornar disponível globalmente
window.AjaxHelper = AjaxHelper;

// Log de carregamento
console.log('[AjaxHelper] ✅ Helper carregado com sucesso');
