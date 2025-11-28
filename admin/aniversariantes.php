<?php
require_once __DIR__ . '/includes/security.php';
require_admin();

$db = new Database();
$pdo = $db->pdo();

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        die('Token CSRF inválido');
    }
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'verify_birthday') {
        $stmt = $pdo->prepare('UPDATE aniversariantes SET verificado = 1, verificado_por = ?, verificado_em = NOW() WHERE id = ?');
        $stmt->execute([$_SESSION['admin_user_id'], $_POST['aniversariante_id']]);
        log_admin_action($db, $_SESSION['admin_user_id'], 'verificar_aniversariante', 'Verificou aniversariante ID: ' . $_POST['aniversariante_id']);
        
    } elseif ($action === 'reject_birthday') {
        $stmt = $pdo->prepare('UPDATE aniversariantes SET verificado = 0, verificado_por = ?, verificado_em = NOW() WHERE id = ?');
        $stmt->execute([$_SESSION['admin_user_id'], $_POST['aniversariante_id']]);
        log_admin_action($db, $_SESSION['admin_user_id'], 'rejeitar_aniversariante', 'Rejeitou aniversariante ID: ' . $_POST['aniversariante_id']);
        
    } elseif ($action === 'add_promotion') {
        $stmt = $pdo->prepare('INSERT INTO promocoes_aniversario (nome, descricao, desconto_percentual, produto_id, categoria_id, data_inicio, data_fim) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $_POST['nome'],
            $_POST['descricao'],
            $_POST['desconto_percentual'],
            $_POST['produto_id'] ?: null,
            $_POST['categoria_id'] ?: null,
            $_POST['data_inicio'],
            $_POST['data_fim']
        ]);
        log_admin_action($db, $_SESSION['admin_user_id'], 'adicionar_promocao', 'Adicionou promoção de aniversário: ' . $_POST['nome']);
    }
    
    header('Location: /admin/aniversariantes.php');
    exit;
}

// Buscar aniversariantes pendentes de verificação
$stmt = $pdo->query('
    SELECT 
        a.*,
        u.nome as usuario_nome,
        u.email as usuario_email,
        u.telefone as usuario_telefone
    FROM aniversariantes a
    JOIN usuarios u ON u.id = a.usuario_id
    WHERE a.verificado = 0 AND a.ativo = 1
    ORDER BY a.criado_em DESC
');
$aniversariantes_pendentes = $stmt->fetchAll();

// Buscar aniversariantes verificados
$stmt = $pdo->query('
    SELECT 
        a.*,
        u.nome as usuario_nome,
        u.email as usuario_email,
        u.telefone as usuario_telefone,
        v.nome as verificado_por_nome
    FROM aniversariantes a
    JOIN usuarios u ON u.id = a.usuario_id
    LEFT JOIN usuarios v ON v.id = a.verificado_por
    WHERE a.verificado = 1 AND a.ativo = 1
    ORDER BY a.verificado_em DESC
');
$aniversariantes_verificados = $stmt->fetchAll();

// Buscar promoções ativas
$stmt = $pdo->query('
    SELECT 
        p.*,
        prod.nome as produto_nome,
        cat.nome as categoria_nome
    FROM promocoes_aniversario p
    LEFT JOIN produtos prod ON prod.id = p.produto_id
    LEFT JOIN categorias cat ON cat.id = p.categoria_id
    WHERE p.ativo = 1 
    AND p.data_inicio <= CURDATE() 
    AND p.data_fim >= CURDATE()
    ORDER BY p.desconto_percentual DESC
');
$promocoes_ativas = $stmt->fetchAll();

// Buscar clientes que farão aniversário este mês
$stmt = $pdo->query('
    SELECT 
        u.id,
        u.nome,
        u.email,
        u.telefone,
        u.data_nascimento,
        DAY(u.data_nascimento) as dia_aniversario,
        MONTH(u.data_nascimento) as mes_aniversario,
        COUNT(p.id) as total_pedidos,
        SUM(p.total) as total_gasto
    FROM usuarios u
    LEFT JOIN pedidos p ON p.usuario_id = u.id
    WHERE MONTH(u.data_nascimento) = MONTH(CURDATE())
    AND u.tipo = "cliente"
    GROUP BY u.id
    ORDER BY DAY(u.data_nascimento)
');
$aniversariantes_mes = $stmt->fetchAll();

// Buscar produtos e categorias para o formulário de promoção
$stmt = $pdo->query('SELECT id, nome FROM produtos WHERE disponivel = 1 ORDER BY nome');
$produtos = $stmt->fetchAll();

$stmt = $pdo->query('SELECT id, nome FROM categorias WHERE ativo = 1 ORDER BY nome');
$categorias = $stmt->fetchAll();

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestão de Aniversariantes - Admin</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/pages/admin.css">
</head>
<body>
    <div class="admin-container">
        <header class="admin-header">
            <div class="admin-logo">
                <h1>Painel Admin</h1>
            </div>
            <nav class="admin-nav">
                <a href="/admin/">Dashboard</a>
                <a href="/admin/users.php">Clientes</a>
                <a href="/admin/motoboys.php">Motoboys</a>
                <a href="/admin/deliveries.php">Entregas</a>
                <a href="/admin/aniversariantes.php" class="active">Aniversariantes</a>
                <a href="/admin/reports.php">Relatórios</a>
                <a href="/admin/logs.php">Logs</a>
                <a href="/admin/logout.php">Sair</a>
            </nav>
        </header>

        <main class="admin-main">
            <div class="admin-content">
                <div class="page-header">
                    <h2>Gestão de Aniversariantes</h2>
                    <button class="btn btn-primary" onclick="showAddPromotionModal()">+ Nova Promoção</button>
                </div>

                <!-- Resumo Rápido -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($aniversariantes_pendentes); ?></div>
                        <div class="stat-label">Pendentes</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($aniversariantes_verificados); ?></div>
                        <div class="stat-label">Verificados</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($promocoes_ativas); ?></div>
                        <div class="stat-label">Promoções Ativas</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($aniversariantes_mes); ?></div>
                        <div class="stat-label">Aniversariantes do Mês</div>
                    </div>
                </div>

                <!-- Aniversariantes Pendentes -->
                <div class="admin-section">
                    <h3>Aniversariantes Pendentes de Verificação</h3>
                    <div class="table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Cliente</th>
                                    <th>Email</th>
                                    <th>Telefone</th>
                                    <th>Data Nascimento</th>
                                    <th>Documento</th>
                                    <th>Fotos</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($aniversariantes_pendentes as $aniversariante): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($aniversariante['usuario_nome']); ?></td>
                                    <td><?php echo htmlspecialchars($aniversariante['usuario_email']); ?></td>
                                    <td><?php echo htmlspecialchars($aniversariante['usuario_telefone']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($aniversariante['data_nascimento'])); ?></td>
                                    <td>
                                        <strong><?php echo strtoupper($aniversariante['documento_tipo']); ?></strong><br>
                                        <?php echo htmlspecialchars($aniversariante['documento_numero']); ?>
                                    </td>
                                    <td>
                                        <?php if ($aniversariante['documento_frente']): ?>
                                            <a href="<?php echo $aniversariante['documento_frente']; ?>" target="_blank" class="btn btn-sm btn-info">Frente</a>
                                        <?php endif; ?>
                                        <?php if ($aniversariante['documento_verso']): ?>
                                            <a href="<?php echo $aniversariante['documento_verso']; ?>" target="_blank" class="btn btn-sm btn-info">Verso</a>
                                        <?php endif; ?>
                                        <?php if ($aniversariante['selfie_documento']): ?>
                                            <a href="<?php echo $aniversariante['selfie_documento']; ?>" target="_blank" class="btn btn-sm btn-info">Selfie</a>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-success" onclick="verifyBirthday(<?php echo $aniversariante['id']; ?>)">Aprovar</button>
                                        <button class="btn btn-sm btn-danger" onclick="rejectBirthday(<?php echo $aniversariante['id']; ?>)">Rejeitar</button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Promoções Ativas -->
                <div class="admin-section">
                    <h3>Promoções de Aniversário Ativas</h3>
                    <div class="table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Descrição</th>
                                    <th>Desconto</th>
                                    <th>Produto/Categoria</th>
                                    <th>Período</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($promocoes_ativas as $promocao): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($promocao['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($promocao['descricao']); ?></td>
                                    <td><?php echo $promocao['desconto_percentual']; ?>%</td>
                                    <td>
                                        <?php if ($promocao['produto_nome']): ?>
                                            Produto: <?php echo htmlspecialchars($promocao['produto_nome']); ?>
                                        <?php elseif ($promocao['categoria_nome']): ?>
                                            Categoria: <?php echo htmlspecialchars($promocao['categoria_nome']); ?>
                                        <?php else: ?>
                                            Todos os produtos
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo date('d/m/Y', strtotime($promocao['data_inicio'])); ?> - 
                                        <?php echo date('d/m/Y', strtotime($promocao['data_fim'])); ?>
                                    </td>
                                    <td><span class="status-badge status-available">Ativa</span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Aniversariantes do Mês -->
                <div class="admin-section">
                    <h3>Clientes que Fazem Aniversário Este Mês</h3>
                    <div class="table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Cliente</th>
                                    <th>Email</th>
                                    <th>Telefone</th>
                                    <th>Dia do Aniversário</th>
                                    <th>Total Pedidos</th>
                                    <th>Total Gasto</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($aniversariantes_mes as $cliente): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($cliente['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($cliente['email']); ?></td>
                                    <td><?php echo htmlspecialchars($cliente['telefone']); ?></td>
                                    <td><?php echo $cliente['dia_aniversario']; ?>/<?php echo str_pad($cliente['mes_aniversario'], 2, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo $cliente['total_pedidos']; ?></td>
                                    <td>R$ <?php echo number_format($cliente['total_gasto'] ?? 0, 2, ',', '.'); ?></td>
                                    <td>
                                        <?php 
                                        $verificado = false;
                                        foreach ($aniversariantes_verificados as $verif) {
                                            if ($verif['usuario_id'] == $cliente['id']) {
                                                $verificado = true;
                                                break;
                                            }
                                        }
                                        ?>
                                        <span class="status-badge <?php echo $verificado ? 'status-available' : 'status-pendente'; ?>">
                                            <?php echo $verificado ? 'Verificado' : 'Pendente'; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Adicionar Promoção -->
    <div id="addPromotionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Nova Promoção de Aniversário</h3>
                <span class="close" onclick="closeModal('addPromotionModal')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                <input type="hidden" name="action" value="add_promotion">
                
                <div class="form-group">
                    <label>Nome da Promoção</label>
                    <input type="text" name="nome" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Descrição</label>
                    <textarea name="descricao" class="form-control" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <label>Desconto (%)</label>
                    <input type="number" name="desconto_percentual" class="form-control" min="1" max="100" required>
                </div>
                
                <div class="form-group">
                    <label>Produto Específico (opcional)</label>
                    <select name="produto_id" class="form-select">
                        <option value="">Todos os produtos</option>
                        <?php foreach ($produtos as $produto): ?>
                        <option value="<?php echo $produto['id']; ?>"><?php echo htmlspecialchars($produto['nome']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Categoria (opcional)</label>
                    <select name="categoria_id" class="form-select">
                        <option value="">Todas as categorias</option>
                        <?php foreach ($categorias as $categoria): ?>
                        <option value="<?php echo $categoria['id']; ?>"><?php echo htmlspecialchars($categoria['nome']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Data Início</label>
                    <input type="date" name="data_inicio" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Data Fim</label>
                    <input type="date" name="data_fim" class="form-control" required>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addPromotionModal')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Criar Promoção</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function showAddPromotionModal() {
        document.getElementById('addPromotionModal').style.display = 'block';
    }
    
    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    
    function verifyBirthday(aniversarianteId) {
        if (confirm('Aprovar este aniversariante?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                <input type="hidden" name="action" value="verify_birthday">
                <input type="hidden" name="aniversariante_id" value="${aniversarianteId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    function rejectBirthday(aniversarianteId) {
        if (confirm('Rejeitar este aniversariante?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                <input type="hidden" name="action" value="reject_birthday">
                <input type="hidden" name="aniversariante_id" value="${aniversarianteId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    // Fechar modal ao clicar fora
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    }
    </script>
</body>
</html>