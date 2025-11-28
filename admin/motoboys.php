<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/access_control.php';

// Protect admin area with motoboys permission
protectAdminArea('motoboys');

$db = new Database();
$pdo = $db->pdo();

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        die('Token CSRF inválido');
    }
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_motoboy') {
        $stmt = $pdo->prepare('INSERT INTO motoboys (nome, telefone, cnh, placa_moto, modelo_moto, cor_moto) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $_POST['nome'],
            $_POST['telefone'],
            $_POST['cnh'],
            $_POST['placa_moto'],
            $_POST['modelo_moto'],
            $_POST['cor_moto']
        ]);
        global $adminAccess;
        $adminAccess->logActivity('ADD_MOTOBOY', 'Added motoboy: ' . $_POST['nome']);
        
    } elseif ($action === 'update_status') {
        $stmt = $pdo->prepare('UPDATE motoboys SET ativo = ?, disponivel = ? WHERE id = ?');
        $stmt->execute([$_POST['ativo'], $_POST['disponivel'], $_POST['motoboy_id']]);
        log_admin_action($db, $_SESSION['admin_user_id'], 'atualizar_status_motoboy', 'Atualizou status do motoboy ID: ' . $_POST['motoboy_id']);
        
    } elseif ($action === 'assign_delivery') {
        $stmt = $pdo->prepare('UPDATE entregas SET motoboy_id = ?, status_entrega = "atribuida", atribuida_em = NOW() WHERE id = ?');
        $stmt->execute([$_POST['motoboy_id'], $_POST['entrega_id']]);
        log_admin_action($db, $_SESSION['admin_user_id'], 'atribuir_entrega', 'Atribuiu entrega ID: ' . $_POST['entrega_id'] . ' ao motoboy ID: ' . $_POST['motoboy_id']);
    }
    
    header('Location: /admin/motoboys.php');
    exit;
}

// Buscar motoboys
$stmt = $pdo->query('SELECT m.*, COUNT(e.id) as entregas_ativas FROM motoboys m LEFT JOIN entregas e ON e.motoboy_id = m.id AND e.status_entrega IN ("atribuida", "coletada", "em_transito") GROUP BY m.id ORDER BY m.nome');
$motoboys = $stmt->fetchAll();

// Buscar entregas pendentes
$stmt = $pdo->query('SELECT e.*, p.numero_pedido, u.nome as cliente_nome, u.telefone as cliente_telefone, end.bairro, end.logradouro, end.numero FROM entregas e JOIN pedidos p ON e.pedido_id = p.id JOIN usuarios u ON p.usuario_id = u.id JOIN enderecos end ON p.endereco_id = end.id WHERE e.status_entrega = "pendente" ORDER BY e.criado_em');
$entregas_pendentes = $stmt->fetchAll();

// Buscar entregas em andamento
$stmt = $pdo->query('SELECT e.*, p.numero_pedido, u.nome as cliente_nome, m.nome as motoboy_nome FROM entregas e JOIN pedidos p ON e.pedido_id = p.id JOIN usuarios u ON p.usuario_id = u.id LEFT JOIN motoboys m ON e.motoboy_id = m.id WHERE e.status_entrega IN ("atribuida", "coletada", "em_transito") ORDER BY e.atribuida_em DESC');
$entregas_andamento = $stmt->fetchAll();

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestão de Motoboys - Admin</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/pages/admin.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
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
                <a href="/admin/motoboys.php" class="active">Motoboys</a>
                <a href="/admin/deliveries.php">Entregas</a>
                <a href="/admin/aniversariantes.php">Aniversariantes</a>
                <a href="/admin/reports.php">Relatórios</a>
                <a href="/admin/logs.php">Logs</a>
                <a href="/admin/logout.php">Sair</a>
            </nav>
        </header>

        <main class="admin-main">
            <div class="admin-content">
                <div class="page-header">
                    <h2>Gestão de Motoboys</h2>
                    <button class="btn btn-primary" onclick="showAddMotoboyModal()">+ Novo Motoboy</button>
                </div>

                <!-- Resumo Rápido -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count(array_filter($motoboys, function($m) { return $m['ativo'] && $m['disponivel']; })); ?></div>
                        <div class="stat-label">Disponíveis</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count(array_filter($motoboys, function($m) { return $m['ativo'] && !$m['disponivel']; })); ?></div>
                        <div class="stat-label">Em Rota</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($entregas_pendentes); ?></div>
                        <div class="stat-label">Entregas Pendentes</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($entregas_andamento); ?></div>
                        <div class="stat-label">Em Andamento</div>
                    </div>
                </div>

                <!-- Mapa de Rastreamento -->
                <div class="admin-section">
                    <h3>Rastreamento em Tempo Real</h3>
                    <div id="tracking-map" style="height: 400px; border-radius: 8px; margin-bottom: 20px;"></div>
                </div>

                <!-- Lista de Motoboys -->
                <div class="admin-section">
                    <h3>Motoboys Cadastrados</h3>
                    <div class="table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Telefone</th>
                                    <th>CNH</th>
                                    <th>Moto</th>
                                    <th>Placa</th>
                                    <th>Status</th>
                                    <th>Entregas Ativas</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($motoboys as $motoboy): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($motoboy['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($motoboy['telefone']); ?></td>
                                    <td><?php echo htmlspecialchars($motoboy['cnh']); ?></td>
                                    <td><?php echo htmlspecialchars($motoboy['modelo_moto']); ?></td>
                                    <td><?php echo htmlspecialchars($motoboy['placa_moto']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $motoboy['ativo'] ? ($motoboy['disponivel'] ? 'status-available' : 'status-busy') : 'status-inactive'; ?>">
                                            <?php echo $motoboy['ativo'] ? ($motoboy['disponivel'] ? 'Disponível' : 'Em Rota') : 'Inativo'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $motoboy['entregas_ativas']; ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-secondary" onclick="toggleMotoboyStatus(<?php echo $motoboy['id']; ?>, <?php echo $motoboy['ativo'] ? '0' : '1'; ?>, <?php echo $motoboy['disponivel'] ? '0' : '1'; ?>)">
                                            <?php echo $motoboy['ativo'] ? 'Desativar' : 'Ativar'; ?>
                                        </button>
                                        <button class="btn btn-sm btn-info" onclick="viewMotoboyLocation(<?php echo $motoboy['id']; ?>)">Localização</button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Entregas Pendentes -->
                <div class="admin-section">
                    <h3>Entregas Pendentes</h3>
                    <div class="table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Pedido</th>
                                    <th>Cliente</th>
                                    <th>Telefone</th>
                                    <th>Endereço</th>
                                    <th>Tempo</th>
                                    <th>Atribuir</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($entregas_pendentes as $entrega): ?>
                                <tr>
                                    <td>#<?php echo $entrega['numero_pedido']; ?></td>
                                    <td><?php echo htmlspecialchars($entrega['cliente_nome']); ?></td>
                                    <td><?php echo htmlspecialchars($entrega['cliente_telefone']); ?></td>
                                    <td><?php echo htmlspecialchars($entrega['logradouro'] . ', ' . $entrega['numero'] . ' - ' . $entrega['bairro']); ?></td>
                                    <td><?php echo date('H:i', strtotime($entrega['criado_em'])); ?></td>
                                    <td>
                                        <select class="form-select" onchange="assignDelivery(<?php echo $entrega['id']; ?>, this.value)">
                                            <option value="">Selecionar motoboy</option>
                                            <?php foreach ($motoboys as $motoboy): ?>
                                                <?php if ($motoboy['ativo'] && $motoboy['disponivel']): ?>
                                                <option value="<?php echo $motoboy['id']; ?>"><?php echo htmlspecialchars($motoboy['nome']); ?></option>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Entregas em Andamento -->
                <div class="admin-section">
                    <h3>Entregas em Andamento</h3>
                    <div class="table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Pedido</th>
                                    <th>Cliente</th>
                                    <th>Motoboy</th>
                                    <th>Status</th>
                                    <th>Atribuído</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($entregas_andamento as $entrega): ?>
                                <tr>
                                    <td>#<?php echo $entrega['numero_pedido']; ?></td>
                                    <td><?php echo htmlspecialchars($entrega['cliente_nome']); ?></td>
                                    <td><?php echo htmlspecialchars($entrega['motoboy_nome'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $entrega['status_entrega']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $entrega['status_entrega'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('H:i', strtotime($entrega['atribuida_em'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-info" onclick="viewDeliveryRoute(<?php echo $entrega['id']; ?>)">Ver Rota</button>
                                        <button class="btn btn-sm btn-success" onclick="markDelivered(<?php echo $entrega['id']; ?>)">Entregue</button>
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

    <!-- Modal Adicionar Motoboy -->
    <div id="addMotoboyModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Adicionar Novo Motoboy</h3>
                <span class="close" onclick="closeModal('addMotoboyModal')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                <input type="hidden" name="action" value="add_motoboy">
                
                <div class="form-group">
                    <label>Nome Completo</label>
                    <input type="text" name="nome" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Telefone</label>
                    <input type="text" name="telefone" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>CNH</label>
                    <input type="text" name="cnh" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Placa da Moto</label>
                    <input type="text" name="placa_moto" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Modelo da Moto</label>
                    <input type="text" name="modelo_moto" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Cor da Moto</label>
                    <input type="text" name="cor_moto" class="form-control">
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addMotoboyModal')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Adicionar Motoboy</button>
                </div>
            </form>
        </div>
    </div>

    <script src="/assets/js/admin/motoboys.js"></script>
</body>
</html>