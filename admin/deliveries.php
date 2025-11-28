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
    
    if ($action === 'update_delivery_status') {
        $stmt = $pdo->prepare('UPDATE entregas SET status_entrega = ?, observacoes = ? WHERE id = ?');
        $stmt->execute([$_POST['status'], $_POST['observacoes'] ?? '', $_POST['entrega_id']]);
        
        // Registrar no histórico
        $stmt = $pdo->prepare('INSERT INTO entrega_status_historico (entrega_id, status_anterior, status_novo, observacao) VALUES (?, ?, ?, ?)');
        $stmt->execute([$_POST['entrega_id'], $_POST['status_anterior'], $_POST['status'], $_POST['observacoes'] ?? '']);
        
        log_admin_action($db, $_SESSION['admin_user_id'], 'atualizar_status_entrega', 'Atualizou entrega ID: ' . $_POST['entrega_id'] . ' para status: ' . $_POST['status']);
    }
    
    header('Location: /admin/deliveries.php');
    exit;
}

// Buscar entregas com filtros
$status_filter = $_GET['status'] ?? 'all';
$date_filter = $_GET['date'] ?? '';

$where_conditions = [];
$params = [];

if ($status_filter !== 'all') {
    $where_conditions[] = 'e.status_entrega = ?';
    $params[] = $status_filter;
}

if ($date_filter) {
    $where_conditions[] = 'DATE(e.criado_em) = ?';
    $params[] = $date_filter;
}

$where_sql = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$stmt = $pdo->prepare("
    SELECT 
        e.*,
        p.numero_pedido,
        u.nome as cliente_nome,
        u.telefone as cliente_telefone,
        u.email as cliente_email,
        end.logradouro,
        end.numero,
        end.bairro,
        end.complemento,
        m.nome as motoboy_nome,
        m.telefone as motoboy_telefone
    FROM entregas e
    JOIN pedidos p ON p.id = e.pedido_id
    JOIN usuarios u ON u.id = p.usuario_id
    JOIN enderecos end ON end.id = p.endereco_id
    LEFT JOIN motoboys m ON m.id = e.motoboy_id
    $where_sql
    ORDER BY e.criado_em DESC
    LIMIT 100
");

$stmt->execute($params);
$entregas = $stmt->fetchAll();

// Buscar estatísticas de entregas
$stats_stmt = $pdo->query('
    SELECT 
        status_entrega,
        COUNT(*) as total,
        AVG(TIMESTAMPDIFF(MINUTE, e.atribuida_em, e.entregue_em)) as tempo_medio
    FROM entregas e
    WHERE e.criado_em >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY status_entrega
    ORDER BY total DESC
');
$delivery_stats = $stats_stmt->fetchAll();

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestão de Entregas - Admin</title>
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
                <a href="/admin/deliveries.php" class="active">Entregas</a>
                <a href="/admin/aniversariantes.php">Aniversariantes</a>
                <a href="/admin/reports.php">Relatórios</a>
                <a href="/admin/logs.php">Logs</a>
                <a href="/admin/logout.php">Sair</a>
            </nav>
        </header>

        <main class="admin-main">
            <div class="admin-content">
                <div class="page-header">
                    <h2>Gestão de Entregas</h2>
                    <div class="filters">
                        <form method="GET" class="filter-form">
                            <select name="status" class="form-select" onchange="this.form.submit()">
                                <option value="all">Todos os Status</option>
                                <option value="pendente" <?php echo $status_filter == 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                                <option value="atribuida" <?php echo $status_filter == 'atribuida' ? 'selected' : ''; ?>>Atribuída</option>
                                <option value="coletada" <?php echo $status_filter == 'coletada' ? 'selected' : ''; ?>>Coletada</option>
                                <option value="em_transito" <?php echo $status_filter == 'em_transito' ? 'selected' : ''; ?>>Em Trânsito</option>
                                <option value="entregue" <?php echo $status_filter == 'entregue' ? 'selected' : ''; ?>>Entregue</option>
                                <option value="cancelada" <?php echo $status_filter == 'cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                            </select>
                            <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($date_filter); ?>" onchange="this.form.submit()">
                            <button type="button" class="btn btn-secondary" onclick="window.location.href='/admin/deliveries.php'">Limpar Filtros</button>
                        </form>
                    </div>
                </div>

                <!-- Estatísticas de Entregas -->
                <div class="stats-grid">
                    <?php foreach ($delivery_stats as $stat): ?>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stat['total']; ?></div>
                        <div class="stat-label"><?php echo ucfirst(str_replace('_', ' ', $stat['status_entrega'])); ?></div>
                        <?php if ($stat['tempo_medio'] && $stat['status_entrega'] == 'entregue'): ?>
                        <small><?php echo round($stat['tempo_medio']); ?> min média</small>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Lista de Entregas -->
                <div class="admin-section">
                    <h3>Entregas (<?php echo count($entregas); ?> encontradas)</h3>
                    <div class="table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Pedido</th>
                                    <th>Cliente</th>
                                    <th>Endereço</th>
                                    <th>Motoboy</th>
                                    <th>Status</th>
                                    <th>Criado</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($entregas as $entrega): ?>
                                <tr>
                                    <td>#<?php echo $entrega['numero_pedido']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($entrega['cliente_nome']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($entrega['cliente_telefone']); ?></small>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($entrega['logradouro'] . ', ' . $entrega['numero']); ?><br>
                                        <small><?php echo htmlspecialchars($entrega['bairro']); ?></small>
                                        <?php if ($entrega['complemento']): ?>
                                        <br><small><?php echo htmlspecialchars($entrega['complemento']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($entrega['motoboy_nome']): ?>
                                            <strong><?php echo htmlspecialchars($entrega['motoboy_nome']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($entrega['motoboy_telefone']); ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">Não atribuído</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $entrega['status_entrega']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $entrega['status_entrega'])); ?>
                                        </span>
                                        <?php if ($entrega['observacoes']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars(substr($entrega['observacoes'], 0, 30)); ?>...</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo date('d/m/Y H:i', strtotime($entrega['criado_em'])); ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-info" onclick="viewDeliveryDetails(<?php echo $entrega['id']; ?>)">Detalhes</button>
                                        <?php if (in_array($entrega['status_entrega'], ['pendente', 'atribuida', 'coletada', 'em_transito'])): ?>
                                        <button class="btn btn-sm btn-primary" onclick="updateDeliveryStatus(<?php echo $entrega['id']; ?>, '<?php echo $entrega['status_entrega']; ?>')">Atualizar</button>
                                        <?php endif; ?>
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

    <!-- Modal de Detalhes da Entrega -->
    <div id="deliveryDetailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Detalhes da Entrega</h3>
                <span class="close" onclick="closeModal('deliveryDetailsModal')">&times;</span>
            </div>
            <div id="deliveryDetailsContent" class="modal-body">
                <!-- Conteúdo será carregado via AJAX -->
            </div>
        </div>
    </div>

    <!-- Modal de Atualização de Status -->
    <div id="updateStatusModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Atualizar Status da Entrega</h3>
                <span class="close" onclick="closeModal('updateStatusModal')">&times;</span>
            </div>
            <form method="POST" id="updateStatusForm">
                <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                <input type="hidden" name="action" value="update_delivery_status">
                <input type="hidden" name="entrega_id" id="entrega_id">
                <input type="hidden" name="status_anterior" id="status_anterior">
                
                <div class="modal-body">
                    <div class="form-group">
                        <label>Novo Status</label>
                        <select name="status" id="novo_status" class="form-control" required>
                            <option value="">Selecione o novo status</option>
                            <option value="pendente">Pendente</option>
                            <option value="atribuida">Atribuída</option>
                            <option value="coletada">Coletada</option>
                            <option value="em_transito">Em Trânsito</option>
                            <option value="entregue">Entregue</option>
                            <option value="cancelada">Cancelada</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Observações</label>
                        <textarea name="observacoes" class="form-control" rows="3" placeholder="Observações sobre a entrega..."></textarea>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('updateStatusModal')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Atualizar Status</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function viewDeliveryDetails(entregaId) {
        fetch(`/admin/api/delivery_details.php?id=${entregaId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const entrega = data.entrega;
                    document.getElementById('deliveryDetailsContent').innerHTML = `
                        <div class="delivery-details">
                            <h4>Pedido #${entrega.numero_pedido}</h4>
                            <div class="detail-row">
                                <strong>Cliente:</strong> ${entrega.cliente_nome}<br>
                                <strong>Telefone:</strong> ${entrega.cliente_telefone}<br>
                                <strong>Email:</strong> ${entrega.cliente_email}
                            </div>
                            <div class="detail-row">
                                <strong>Endereço:</strong><br>
                                ${entrega.logradouro}, ${entrega.numero}<br>
                                ${entrega.bairro}${entrega.complemento ? ' - ' + entrega.complemento : ''}<br>
                                ${entrega.cidade} - ${entrega.estado}
                            </div>
                            <div class="detail-row">
                                <strong>Motoboy:</strong> ${entrega.motoboy_nome || 'Não atribuído'}<br>
                                <strong>Status:</strong> <span class="status-badge status-${entrega.status_entrega}">${entrega.status_entrega.replace('_', ' ').toUpperCase()}</span>
                            </div>
                            <div class="detail-row">
                                <strong>Observações:</strong><br>
                                ${entrega.observacoes || 'Sem observações'}
                            </div>
                            <div class="detail-row">
                                <strong>Timeline:</strong><br>
                                Criado: ${new Date(entrega.criado_em).toLocaleString('pt-BR')}<br>
                                ${entrega.atribuida_em ? 'Atribuído: ' + new Date(entrega.atribuida_em).toLocaleString('pt-BR') + '<br>' : ''}
                                ${entrega.coletada_em ? 'Coletado: ' + new Date(entrega.coletada_em).toLocaleString('pt-BR') + '<br>' : ''}
                                ${entrega.entregue_em ? 'Entregue: ' + new Date(entrega.entregue_em).toLocaleString('pt-BR') : ''}
                            </div>
                        </div>
                    `;
                    document.getElementById('deliveryDetailsModal').style.display = 'block';
                } else {
                    alert('Erro ao carregar detalhes: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                alert('Erro ao carregar detalhes da entrega.');
            });
    }

    function updateDeliveryStatus(entregaId, statusAtual) {
        document.getElementById('entrega_id').value = entregaId;
        document.getElementById('status_anterior').value = statusAtual;
        document.getElementById('updateStatusModal').style.display = 'block';
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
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