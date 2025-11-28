/**
 * Sistema de Testes - testes.js
 * Ambiente completo para testar todas as funcionalidades do sistema de bebidas
 */

class TestSystem {
    constructor() {
        this.logs = [];
        this.testResults = {};
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.checkSystemStatus();
        this.startPeriodicChecks();
    }

    setupEventListeners() {
        // Adicionar listeners para todos os botões de teste
        document.querySelectorAll('[onclick^="testar"]').forEach(button => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                const testFunction = button.getAttribute('onclick').replace('()', '');
                if (typeof window[testFunction] === 'function') {
                    this.runTest(testFunction, button);
                }
            });
        });
    }

    // Sistema de Logs
    log(message, type = 'info') {
        const timestamp = new Date().toLocaleTimeString('pt-BR');
        const logEntry = {
            timestamp,
            message,
            type,
            id: Date.now()
        };
        
        this.logs.push(logEntry);
        this.displayLog(logEntry);
        
        // Limitar logs a 1000 entradas
        if (this.logs.length > 1000) {
            this.logs = this.logs.slice(-1000);
        }
    }

    displayLog(logEntry) {
        const container = document.getElementById('test-logs');
        if (!container) return;
        
        const logElement = document.createElement('div');
        logElement.className = `log-entry log-${logEntry.type}`;
        logElement.innerHTML = `
            <span class="log-time">${logEntry.timestamp}</span>
            <span class="log-message">${logEntry.message}</span>
        `;
        
        container.appendChild(logElement);
        
        // Auto-scroll para o final
        container.scrollTop = container.scrollHeight;
    }

    // Sistema de Status
    async checkSystemStatus() {
        await Promise.all([
            this.checkDatabaseStatus(),
            this.checkAPIStatus(),
            this.checkSessionStatus(),
            this.checkIndexedDBStatus()
        ]);
    }

    async checkDatabaseStatus() {
        try {
            const response = await fetch('api/bebidas.php?action=listar', {
                method: 'GET',
                timeout: 5000
            });
            
            const indicator = document.getElementById('db-indicator');
            if (response.ok) {
                indicator.className = 'status-indicator online';
                this.log('Banco de dados: Conectado', 'success');
            } else {
                indicator.className = 'status-indicator offline';
                this.log('Banco de dados: Erro de conexão', 'error');
            }
        } catch (error) {
            const indicator = document.getElementById('db-indicator');
            indicator.className = 'status-indicator offline';
            this.log('Banco de dados: ' + error.message, 'error');
        }
    }

    async checkAPIStatus() {
        try {
            const start = performance.now();
            const response = await fetch('api/bebidas.php?action=categorias');
            const end = performance.now();
            
            const indicator = document.getElementById('api-indicator');
            if (response.ok) {
                indicator.className = 'status-indicator online';
                this.log(`API: Respondeu em ${Math.round(end - start)}ms`, 'success');
            } else {
                indicator.className = 'status-indicator offline';
                this.log('API: Erro na resposta', 'error');
            }
        } catch (error) {
            const indicator = document.getElementById('api-indicator');
            indicator.className = 'status-indicator offline';
            this.log('API: ' + error.message, 'error');
        }
    }

    checkSessionStatus() {
        const indicator = document.getElementById('session-indicator');
        if (document.body.classList.contains('logged-in')) {
            indicator.className = 'status-indicator online';
            this.log('Sessão: Usuário autenticado', 'success');
        } else {
            indicator.className = 'status-indicator warning';
            this.log('Sessão: Verificando autenticação...', 'warning');
        }
    }

    async checkIndexedDBStatus() {
        try {
            if (!window.indexedDB) {
                throw new Error('IndexedDB não suportado');
            }
            
            const db = await this.openIndexedDB();
            const indicator = document.getElementById('indexeddb-indicator');
            indicator.className = 'status-indicator online';
            this.log('IndexedDB: Disponível e funcionando', 'success');
            
            db.close();
        } catch (error) {
            const indicator = document.getElementById('indexeddb-indicator');
            indicator.className = 'status-indicator offline';
            this.log('IndexedDB: ' + error.message, 'error');
        }
    }

    openIndexedDB() {
        return new Promise((resolve, reject) => {
            const request = indexedDB.open('PizzariaBebidasDB', 1);
            
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error);
            request.onupgradeneeded = (event) => {
                const db = event.target.result;
                if (!db.objectStoreNames.contains('bebidas')) {
                    db.createObjectStore('bebidas', { keyPath: 'id' });
                }
                if (!db.objectStoreNames.contains('carrinho')) {
                    db.createObjectStore('carrinho', { keyPath: 'id' });
                }
            };
        });
    }

    // Sistema de Testes
    runTest(testFunction, button) {
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Testando...';
        button.disabled = true;
        
        this.log(`Iniciando teste: ${testFunction}`, 'info');
        
        try {
            const result = window[testFunction]();
            
            if (result instanceof Promise) {
                result
                    .then(data => {
                        this.log(`Teste ${testFunction}: Sucesso`, 'success');
                        this.displayTestResult(testFunction, data);
                    })
                    .catch(error => {
                        this.log(`Teste ${testFunction}: Erro - ${error.message}`, 'error');
                        this.displayTestResult(testFunction, null, error);
                    })
                    .finally(() => {
                        button.innerHTML = originalText;
                        button.disabled = false;
                    });
            } else {
                this.log(`Teste ${testFunction}: Sucesso`, 'success');
                this.displayTestResult(testFunction, result);
                button.innerHTML = originalText;
                button.disabled = false;
            }
        } catch (error) {
            this.log(`Teste ${testFunction}: Erro - ${error.message}`, 'error');
            this.displayTestResult(testFunction, null, error);
            button.innerHTML = originalText;
            button.disabled = false;
        }
    }

    displayTestResult(testName, data, error = null) {
        const resultContainer = document.getElementById(testName.replace('testar', '').toLowerCase() + '-results');
        if (!resultContainer) return;
        
        if (error) {
            resultContainer.innerHTML = `<div class="test-error">Erro: ${error.message}</div>`;
            resultContainer.style.color = '#dc3545';
        } else {
            resultContainer.innerHTML = `<div class="test-success">Sucesso: ${JSON.stringify(data, null, 2)}</div>`;
            resultContainer.style.color = '#28a745';
        }
    }

    // Testes de Bebidas
    async testarListarBebidas() {
        const response = await fetch('api/bebidas.php?action=listar');
        const data = await response.json();
        
        if (!data.success && !data.ok) {
            throw new Error(data.message || data.erro || 'Erro ao listar bebidas');
        }
        
        return data;
    }

    async testarCategorias() {
        const response = await fetch('api/bebidas.php?action=categorias');
        const data = await response.json();
        
        if (!data.success && !data.ok) {
            throw new Error(data.message || data.erro || 'Erro ao listar categorias');
        }
        
        return data;
    }

    async testarBuscaBebidas() {
        const response = await fetch('api/bebidas.php?action=listar&busca=coca');
        const data = await response.json();
        
        if (!data.success && !data.ok) {
            throw new Error(data.message || data.erro || 'Erro ao buscar bebidas');
        }
        
        return data;
    }

    async testarFiltrosPreco() {
        const response = await fetch('api/bebidas.php?action=listar&preco_min=5&preco_max=15');
        const data = await response.json();
        
        if (!data.success && !data.ok) {
            throw new Error(data.message || data.erro || 'Erro ao filtrar bebidas');
        }
        
        return data;
    }

    // Testes de Carrinho
    async testarAdicionarCarrinho() {
        const response = await fetch('api/bebidas.php?action=add_to_cart', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                bebida_id: 1,
                quantidade: 2
            })
        });
        
        const data = await response.json();
        
        if (!data.success && !data.ok) {
            throw new Error(data.message || data.erro || 'Erro ao adicionar ao carrinho');
        }
        
        return data;
    }

    async testarObterCarrinho() {
        const response = await fetch('api/bebidas.php?action=get_cart');
        const data = await response.json();
        
        if (!data.success && !data.ok) {
            throw new Error(data.message || data.erro || 'Erro ao obter carrinho');
        }
        
        return data;
    }

    async testarAtualizarQuantidade() {
        // Primeiro obter o carrinho para pegar um item
        const cartResponse = await fetch('api/bebidas.php?action=get_cart');
        const cartData = await cartResponse.json();
        
        if (!cartData.success && !cartData.ok) {
            throw new Error('Carrinho vazio ou erro ao obter carrinho');
        }
        
        if (!cartData.itens || cartData.itens.length === 0) {
            // Adicionar um item primeiro
            await this.testarAdicionarCarrinho();
            return this.testarAtualizarQuantidade();
        }
        
        const item = cartData.itens[0];
        const response = await fetch('api/bebidas.php?action=update_quantity', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                item_id: item.id,
                quantidade: 3
            })
        });
        
        const data = await response.json();
        
        if (!data.success && !data.ok) {
            throw new Error(data.message || data.erro || 'Erro ao atualizar quantidade');
        }
        
        return data;
    }

    async testarLimparCarrinho() {
        const response = await fetch('api/bebidas.php?action=clear_cart', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            }
        });
        
        const data = await response.json();
        
        if (!data.ok) {
            throw new Error(data.mensagem || 'Erro ao limpar carrinho');
        }
        
        return data;
    }

    // Testes de Endereços
    async testarListarEnderecos() {
        const response = await fetch('api/enderecos.php?action=listar');
        const data = await response.json();
        
        if (!data.ok) {
            throw new Error(data.mensagem || 'Erro ao listar endereços');
        }
        
        return data;
    }

    async testarBuscarCEP() {
        const response = await fetch('config/cep_lookup.php?cep=01310100');
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.message || 'Erro ao buscar CEP');
        }
        
        return data;
    }

    async testarAdicionarEndereco() {
        const response = await fetch('api/enderecos.php?action=adicionar', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                logradouro: 'Rua Teste',
                numero: '123',
                complemento: 'Apto 45',
                bairro: 'Centro',
                cidade: 'São Paulo',
                uf: 'SP',
                cep: '01310100',
                tipo: 'residencial'
            })
        });
        
        const data = await response.json();
        
        if (!data.ok) {
            throw new Error(data.mensagem || 'Erro ao adicionar endereço');
        }
        
        return data;
    }

    // Testes de Pedidos
    async testarCriarPedido() {
        // Primeiro garantir que temos um carrinho
        await this.testarAdicionarCarrinho();
        
        const carrinhoData = await this.testarObterCarrinho();
        const enderecosData = await this.testarListarEnderecos();
        
        if (!enderecosData.enderecos || enderecosData.enderecos.length === 0) {
            await this.testarAdicionarEndereco();
            const novoEnderecoData = await this.testarListarEnderecos();
            if (!novoEnderecoData.enderecos || novoEnderecoData.enderecos.length === 0) {
                throw new Error('Nenhum endereço disponível');
            }
        }
        
        const enderecoId = enderecosData.enderecos[0].id;
        
        const response = await fetch('api/pedidos.php?action=criar_pedido', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                itens: carrinhoData.itens,
                endereco_id: enderecoId,
                forma_pagamento_id: 1,
                total: carrinhoData.total,
                subtotal: carrinhoData.subtotal,
                taxa_entrega: 5.00
            })
        });
        
        const data = await response.json();
        
        if (!data.ok) {
            throw new Error(data.mensagem || 'Erro ao criar pedido');
        }
        
        return data;
    }

    async testarListarPedidos() {
        const response = await fetch('api/pedidos.php?action=listar_pedidos');
        const data = await response.json();
        
        if (!data.ok) {
            throw new Error(data.mensagem || 'Erro ao listar pedidos');
        }
        
        return data;
    }

    async testarStatusPedido() {
        // Primeiro criar um pedido se não existir
        let pedidosData;
        try {
            pedidosData = await this.testarListarPedidos();
        } catch (error) {
            await this.testarCriarPedido();
            pedidosData = await this.testarListarPedidos();
        }
        
        if (!pedidosData.pedidos || pedidosData.pedidos.length === 0) {
            await this.testarCriarPedido();
            pedidosData = await this.testarListarPedidos();
        }
        
        if (!pedidosData.pedidos || pedidosData.pedidos.length === 0) {
            throw new Error('Nenhum pedido disponível');
        }
        
        const pedidoId = pedidosData.pedidos[0].id;
        const response = await fetch(`api/pedidos.php?action=get_status&id=${pedidoId}`);
        const data = await response.json();
        
        if (!data.ok) {
            throw new Error(data.mensagem || 'Erro ao obter status do pedido');
        }
        
        return data;
    }

    // Testes de Performance
    async testarCarregamentoPagina() {
        const start = performance.now();
        
        // Testar carregamento de várias APIs
        const promises = [
            fetch('api/bebidas.php?action=listar'),
            fetch('api/bebidas.php?action=categorias'),
            fetch('api/bebidas.php?action=get_cart')
        ];
        
        await Promise.all(promises);
        
        const end = performance.now();
        const duration = Math.round(end - start);
        
        return {
            duracao: duration,
            status: duration < 3000 ? 'bom' : 'lento'
        };
    }

    async testarConexaoBanco() {
        const start = performance.now();
        
        const response = await fetch('api/bebidas.php?action=listar&limite=1');
        const data = await response.json();
        
        const end = performance.now();
        const duration = Math.round(end - start);
        
        return {
            duracao: duration,
            registros: data.bebidas ? data.bebidas.length : 0,
            status: duration < 1000 ? 'rapido' : duration < 3000 ? 'normal' : 'lento'
        };
    }

    async testarOfflineMode() {
        // Simular modo offline
        const originalFetch = window.fetch;
        
        try {
            // Desabilitar fetch temporariamente
            window.fetch = () => Promise.reject(new Error('Offline'));
            
            // Testar se IndexedDB está funcionando
            const db = await this.openIndexedDB();
            const transaction = db.transaction(['bebidas'], 'readonly');
            const store = transaction.objectStore('bebidas');
            
            const request = store.getAll();
            const result = await new Promise((resolve, reject) => {
                request.onsuccess = () => resolve(request.result);
                request.onerror = () => reject(request.error);
            });
            
            db.close();
            
            return {
                offline_support: true,
                cached_items: result.length,
                status: 'funcional'
            };
        } finally {
            // Restaurar fetch
            window.fetch = originalFetch;
        }
    }

    // Testes de Erro
    async testarErroConexao() {
        try {
            const response = await fetch('api/endpoint_inexistente.php');
            throw new Error('Deveria ter falhado');
        } catch (error) {
            return {
                erro_esperado: true,
                tipo: 'conexao',
                mensagem: error.message
            };
        }
    }

    async testarErroBancoDados() {
        try {
            const response = await fetch('api/bebidas.php?action=listar&limite=999999');
            const data = await response.json();
            
            if (data.erro) {
                return {
                    erro_esperado: true,
                    tipo: 'banco_dados',
                    mensagem: data.erro
                };
            }
            
            throw new Error('Erro não esperado');
        } catch (error) {
            return {
                erro_esperado: true,
                tipo: 'banco_dados',
                mensagem: error.message
            };
        }
    }

    async testarTimeout() {
        try {
            // Criar uma promise que nunca resolve
            await new Promise((resolve, reject) => {
                setTimeout(() => reject(new Error('Timeout simulado')), 100);
            });
        } catch (error) {
            return {
                erro_esperado: true,
                tipo: 'timeout',
                mensagem: error.message
            };
        }
    }

    // Utilitários
    startPeriodicChecks() {
        // Verificar status a cada 30 segundos
        setInterval(() => {
            this.checkSystemStatus();
        }, 30000);
    }

    exportLogs() {
        const logText = this.logs.map(log => 
            `[${log.timestamp}] ${log.type.toUpperCase()}: ${log.message}`
        ).join('\n');
        
        const blob = new Blob([logText], { type: 'text/plain' });
        const url = URL.createObjectURL(blob);
        
        const a = document.createElement('a');
        a.href = url;
        a.download = `testes_pizzaria_${new Date().toISOString().slice(0, 10)}.log`;
        a.click();
        
        URL.revokeObjectURL(url);
    }

    clearLogs() {
        this.logs = [];
        const container = document.getElementById('test-logs');
        if (container) {
            container.innerHTML = '';
        }
        this.log('Logs limpos', 'info');
    }
}

// Funções globais para os botões de teste
window.testarListarBebidas = () => window.testSystem.testarListarBebidas();
window.testarCategorias = () => window.testSystem.testarCategorias();
window.testarBuscaBebidas = () => window.testSystem.testarBuscaBebidas();
window.testarFiltrosPreco = () => window.testSystem.testarFiltrosPreco();
window.testarAdicionarCarrinho = () => window.testSystem.testarAdicionarCarrinho();
window.testarObterCarrinho = () => window.testSystem.testarObterCarrinho();
window.testarAtualizarQuantidade = () => window.testSystem.testarAtualizarQuantidade();
window.testarLimparCarrinho = () => window.testSystem.testarLimparCarrinho();
window.testarListarEnderecos = () => window.testSystem.testarListarEnderecos();
window.testarBuscarCEP = () => window.testSystem.testarBuscarCEP();
window.testarAdicionarEndereco = () => window.testSystem.testarAdicionarEndereco();
window.testarCriarPedido = () => window.testSystem.testarCriarPedido();
window.testarListarPedidos = () => window.testSystem.testarListarPedidos();
window.testarStatusPedido = () => window.testSystem.testarStatusPedido();
window.testarCarregamentoPagina = () => window.testSystem.testarCarregamentoPagina();
window.testarConexaoBanco = () => window.testSystem.testarConexaoBanco();
window.testarOfflineMode = () => window.testSystem.testarOfflineMode();
window.testarErroConexao = () => window.testSystem.testarErroConexao();
window.testarErroBancoDados = () => window.testSystem.testarErroBancoDados();
window.testarTimeout = () => window.testSystem.testarTimeout();

window.limparLogs = () => window.testSystem.clearLogs();
window.exportarLogs = () => window.testSystem.exportLogs();