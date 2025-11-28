<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';
require_once 'config/session.php';

// Verificar autenticação
try {
    $usuario_id = $_SESSION['user_id'] ?? null;
    
    if (!$usuario_id) {
        header('Location: login.php');
        exit;
    }
    
    // Buscar dados do usuário
    $stmt = $pdo->prepare("SELECT nome, email FROM usuarios WHERE id = ?");
    $stmt->execute([$usuario_id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$usuario) {
        header('Location: login.php');
        exit;
    }
    
} catch (PDOException $e) {
    error_log('Erro ao buscar dados do usuário: ' . $e->getMessage());
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste do Sistema de Bebidas - Pizzaria</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/pages/testes.css">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Manifest para PWA -->
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#dc2626">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <header class="header">
            <div class="header-content">
                <a href="index.php" class="logo">
                    <i class="fas fa-pizza-slice"></i>
                    <span>Pizzaria</span>
                </a>
                <div class="user-menu">
                    <span class="user-name">Olá, <?php echo htmlspecialchars($usuario['nome']); ?></span>
                    <a href="logout.php" class="btn-logout">
                        <i class="fas fa-sign-out-alt"></i>
                        Sair
                    </a>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="main-content">
            <div class="test-container">
                <h1><i class="fas fa-flask"></i> Teste do Sistema de Bebidas</h1>
                <p class="subtitle">Ambiente de testes para verificar todas as funcionalidades</p>
                
                <!-- Status do Sistema -->
                <div class="system-status">
                    <h2>Status do Sistema</h2>
                    <div class="status-grid">
                        <div class="status-item" id="database-status">
                            <i class="fas fa-database"></i>
                            <span>Banco de Dados</span>
                            <div class="status-indicator" id="db-indicator"></div>
                        </div>
                        <div class="status-item" id="api-status">
                            <i class="fas fa-server"></i>
                            <span>API</span>
                            <div class="status-indicator" id="api-indicator"></div>
                        </div>
                        <div class="status-item" id="session-status">
                            <i class="fas fa-user"></i>
                            <span>Sessão</span>
                            <div class="status-indicator" id="session-indicator"></div>
                        </div>
                        <div class="status-item" id="indexeddb-status">
                            <i class="fas fa-hdd"></i>
                            <span>IndexedDB</span>
                            <div class="status-indicator" id="indexeddb-indicator"></div>
                        </div>
                    </div>
                </div>

                <!-- Testes de Funcionalidades -->
                <div class="test-sections">
                    <!-- Testes de Bebidas -->
                    <div class="test-section">
                        <h2><i class="fas fa-wine-bottle"></i> Testes de Bebidas</h2>
                        <div class="test-buttons">
                            <button onclick="testarListarBebidas()" class="btn btn-primary">
                                <i class="fas fa-list"></i> Listar Bebidas
                            </button>
                            <button onclick="testarCategorias()" class="btn btn-secondary">
                                <i class="fas fa-tags"></i> Listar Categorias
                            </button>
                            <button onclick="testarBuscaBebidas()" class="btn btn-info">
                                <i class="fas fa-search"></i> Testar Busca
                            </button>
                            <button onclick="testarFiltrosPreco()" class="btn btn-warning">
                                <i class="fas fa-filter"></i> Testar Filtros
                            </button>
                        </div>
                        <div class="test-results" id="bebidas-results"></div>
                    </div>

                    <!-- Testes de Carrinho -->
                    <div class="test-section">
                        <h2><i class="fas fa-shopping-cart"></i> Testes de Carrinho</h2>
                        <div class="test-buttons">
                            <button onclick="testarAdicionarCarrinho()" class="btn btn-success">
                                <i class="fas fa-plus"></i> Adicionar ao Carrinho
                            </button>
                            <button onclick="testarObterCarrinho()" class="btn btn-primary">
                                <i class="fas fa-eye"></i> Ver Carrinho
                            </button>
                            <button onclick="testarAtualizarQuantidade()" class="btn btn-info">
                                <i class="fas fa-edit"></i> Atualizar Quantidade
                            </button>
                            <button onclick="testarLimparCarrinho()" class="btn btn-danger">
                                <i class="fas fa-trash"></i> Limpar Carrinho
                            </button>
                        </div>
                        <div class="test-results" id="carrinho-results"></div>
                    </div>

                    <!-- Testes de Endereços -->
                    <div class="test-section">
                        <h2><i class="fas fa-map-marker-alt"></i> Testes de Endereços</h2>
                        <div class="test-buttons">
                            <button onclick="testarListarEnderecos()" class="btn btn-primary">
                                <i class="fas fa-list"></i> Listar Endereços
                            </button>
                            <button onclick="testarBuscarCEP()" class="btn btn-info">
                                <i class="fas fa-search"></i> Buscar CEP
                            </button>
                            <button onclick="testarAdicionarEndereco()" class="btn btn-success">
                                <i class="fas fa-plus"></i> Adicionar Endereço
                            </button>
                        </div>
                        <div class="test-results" id="enderecos-results"></div>
                    </div>

                    <!-- Testes de Pedidos -->
                    <div class="test-section">
                        <h2><i class="fas fa-receipt"></i> Testes de Pedidos</h2>
                        <div class="test-buttons">
                            <button onclick="testarCriarPedido()" class="btn btn-success">
                                <i class="fas fa-plus"></i> Criar Pedido de Teste
                            </button>
                            <button onclick="testarListarPedidos()" class="btn btn-primary">
                                <i class="fas fa-list"></i> Listar Pedidos
                            </button>
                            <button onclick="testarStatusPedido()" class="btn btn-info">
                                <i class="fas fa-sync"></i> Verificar Status
                            </button>
                        </div>
                        <div class="test-results" id="pedidos-results"></div>
                    </div>

                    <!-- Testes de Performance -->
                    <div class="test-section">
                        <h2><i class="fas fa-tachometer-alt"></i> Testes de Performance</h2>
                        <div class="test-buttons">
                            <button onclick="testarCarregamentoPagina()" class="btn btn-primary">
                                <i class="fas fa-clock"></i> Testar Carregamento
                            </button>
                            <button onclick="testarConexaoBanco()" class="btn btn-info">
                                <i class="fas fa-database"></i> Testar Conexão BD
                            </button>
                            <button onclick="testarOfflineMode()" class="btn btn-warning">
                                <i class="fas fa-wifi"></i> Testar Modo Offline
                            </button>
                        </div>
                        <div class="test-results" id="performance-results"></div>
                    </div>

                    <!-- Testes de Erro -->
                    <div class="test-section">
                        <h2><i class="fas fa-bug"></i> Testes de Tratamento de Erros</h2>
                        <div class="test-buttons">
                            <button onclick="testarErroConexao()" class="btn btn-danger">
                                <i class="fas fa-unlink"></i> Simular Erro de Conexão
                            </button>
                            <button onclick="testarErroBancoDados()" class="btn btn-danger">
                                <i class="fas fa-database"></i> Simular Erro BD
                            </button>
                            <button onclick="testarTimeout()" class="btn btn-warning">
                                <i class="fas fa-hourglass-end"></i> Simular Timeout
                            </button>
                        </div>
                        <div class="test-results" id="erros-results"></div>
                    </div>
                </div>

                <!-- Logs de Teste -->
                <div class="logs-section">
                    <h2><i class="fas fa-terminal"></i> Logs de Teste</h2>
                    <div class="logs-container" id="test-logs">
                        <div class="log-entry log-info">
                            <span class="log-time"><?php echo date('H:i:s'); ?></span>
                            <span class="log-message">Sistema de testes inicializado</span>
                        </div>
                    </div>
                    <div class="logs-controls">
                        <button onclick="limparLogs()" class="btn btn-outline">
                            <i class="fas fa-eraser"></i> Limpar Logs
                        </button>
                        <button onclick="exportarLogs()" class="btn btn-outline">
                            <i class="fas fa-download"></i> Exportar Logs
                        </button>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Scripts -->
    <script src="assets/js/testes.js"></script>
    <script>
        // Inicializar sistema de testes
        document.addEventListener('DOMContentLoaded', function() {
            window.testSystem = new TestSystem();
        });
    </script>
</body>
</html>