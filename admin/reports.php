<?php
require_once __DIR__ . '/includes/security.php';
require_admin();

$db = new Database();
$pdo = $db->pdo();

// Buscar relatórios de clientes frequentes
$stmt = $pdo->query('
    SELECT 
        u.id,
        u.nome,
        u.email,
        u.telefone,
        COUNT(p.id) as total_pedidos,
        SUM(p.total) as total_gasto,
        AVG(p.total) as ticket_medio,
        MAX(p.criado_em) as ultimo_pedido,
        DATEDIFF(CURDATE(), MAX(p.criado_em)) as dias_ultimo_pedido
    FROM usuarios u
    LEFT JOIN pedidos p ON p.usuario_id = u.id AND p.status_id != (SELECT id FROM status_pedido WHERE nome = "Cancelado")
    WHERE u.tipo = "cliente"
    GROUP BY u.id
    HAVING total_pedidos >= 3
    ORDER BY total_pedidos DESC, total_gasto DESC
    LIMIT 20
');
$clientes_frequentes = $stmt->fetchAll();

// Buscar relatório de vendas por período
$periodo = $_GET['periodo'] ?? '30';
$periodos_validos = ['7', '30', '90', '365'];
if (!in_array($periodo, $periodos_validos)) $periodo = '30';

$stmt = $pdo->prepare('
    SELECT 
        DATE(p.criado_em) as data,
        COUNT(p.id) as total_pedidos,
        SUM(p.total) as total_vendas,
        AVG(p.total) as ticket_medio
    FROM pedidos p
    WHERE p.criado_em >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
    AND p.status_id != (SELECT id FROM status_pedido WHERE nome = "Cancelado")
    GROUP BY DATE(p.criado_em)
    ORDER BY data DESC
');
$stmt->execute([$periodo]);
$vendas_periodo = $stmt->fetchAll();

// Buscar produtos mais vendidos
$stmt = $pdo->query('
    SELECT 
        pr.nome as produto_nome,
        c.nome as categoria_nome,
        COUNT(pi.id) as quantidade_vendida,
        SUM(pi.quantidade) as total_quantidade,
        SUM(pi.subtotal) as total_faturado,
        AVG(pi.preco_unitario) as preco_medio
    FROM pedido_itens pi
    JOIN produtos pr ON pr.id = pi.produto_id
    JOIN categorias c ON c.id = pr.categoria_id
    JOIN pedidos p ON p.id = pi.pedido_id
    WHERE p.status_id != (SELECT id FROM status_pedido WHERE nome = "Cancelado")
    AND p.criado_em >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY pr.id, pr.nome, c.nome
    ORDER BY quantidade_vendida DESC
    LIMIT 15
');
$produtos_mais_vendidos = $stmt->fetchAll();

// Buscar análise de entregas
$stmt = $pdo->query('
    SELECT 
        e.status_entrega,
        COUNT(e.id) as total_entregas,
        AVG(TIMESTAMPDIFF(MINUTE, e.atribuida_em, e.entregue_em)) as tempo_medio_entrega
    FROM entregas e
    WHERE e.criado_em >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY e.status_entrega
    ORDER BY total_entregas DESC
');
$analise_entregas = $stmt->fetchAll();

// Buscar performance dos motoboys
$stmt = $pdo->query('
    SELECT 
        m.nome as motoboy_nome,
        COUNT(e.id) as total_entregas,
        COUNT(CASE WHEN e.status_entrega = "entregue" THEN 1 END) as entregas_concluidas,
        AVG(TIMESTAMPDIFF(MINUTE, e.atribuida_em, e.entregue_em)) as tempo_medio_entrega,
        ROUND((COUNT(CASE WHEN e.status_entrega = "entregue" THEN 1 END) * 100.0 / COUNT(e.id)), 1) as taxa_sucesso
    FROM motoboys m
    LEFT JOIN entregas e ON e.motoboy_id = m.id
    WHERE e.criado_em >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY m.id, m.nome
    HAVING total_entregas > 0
    ORDER BY taxa_sucesso DESC, tempo_medio_entrega ASC
');
$performance_motoboys = $stmt->fetchAll();

// Buscar bairros com mais pedidos
$stmt = $pdo->query('
    SELECT 
        e.bairro,
        COUNT(p.id) as total_pedidos,
        SUM(p.total) as total_vendas,
        AVG(p.total) as ticket_medio
    FROM pedidos p
    JOIN enderecos e ON e.id = p.endereco_id
    WHERE p.criado_em >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    AND p.status_id != (SELECT id FROM status_pedido WHERE nome = "Cancelado")
    GROUP BY e.bairro
    ORDER BY total_pedidos DESC
    LIMIT 10
');
$bairros_ranking = $stmt->fetchAll();

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Relatórios - Admin</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/pages/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <a href="/admin/aniversariantes.php">Aniversariantes</a>
                <a href="/admin/reports.php" class="active">Relatórios</a>
                <a href="/admin/logs.php">Logs</a>
                <a href="/admin/logout.php">Sair</a>
            </nav>
        </header>

        <main class="admin-main">
            <div class="admin-content">
                <div class="page-header">
                    <h2>Relatórios e Analytics</h2>
                    <div class="report-filters">
                        <form method="GET" class="filter-form">
                            <select name="periodo" class="form-select" onchange="this.form.submit()">
                                <option value="7" <?php echo $periodo == '7' ? 'selected' : ''; ?>>Últimos 7 dias</option>
                                <option value="30" <?php echo $periodo == '30' ? 'selected' : ''; ?>>Últimos 30 dias</option>
                                <option value="90" <?php echo $periodo == '90' ? 'selected' : ''; ?>>Últimos 90 dias</option>
                                <option value="365" <?php echo $periodo == '365' ? 'selected' : ''; ?>>Último ano</option>
                            </select>
                        </form>
                    </div>
                </div>

                <!-- Resumo Executivo -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($clientes_frequentes); ?></div>
                        <div class="stat-label">Clientes Frequentes</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">R$ <?php echo number_format(array_sum(array_column($vendas_periodo, 'total_vendas')), 2, ',', '.'); ?></div>
                        <div class="stat-label">Total Vendas (<?php echo $periodo; ?>d)</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo array_sum(array_column($vendas_periodo, 'total_pedidos')); ?></div>
                        <div class="stat-label">Total Pedidos (<?php echo $periodo; ?>d)</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">R$ <?php echo number_format(count($vendas_periodo) > 0 ? array_sum(array_column($vendas_periodo, 'total_vendas')) / array_sum(array_column($vendas_periodo, 'total_pedidos')) : 0, 2, ',', '.'); ?></div>
                        <div class="stat-label">Ticket Médio</div>
                    </div>
                </div>

                <!-- Gráfico de Vendas -->
                <div class="admin-section">
                    <h3>Vendas por Dia (Últimos <?php echo $periodo; ?> dias)</h3>
                    <div class="chart-container" style="height: 400px; margin-bottom: 2rem;">
                        <canvas id="vendasChart"></canvas>
                    </div>
                </div>

                <!-- Clientes Frequentes -->
                <div class="admin-section">
                    <h3>Top 20 Clientes Frequentes</h3>
                    <div class="table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Cliente</th>
                                    <th>Email</th>
                                    <th>Telefone</th>
                                    <th>Total Pedidos</th>
                                    <th>Total Gasto</th>
                                    <th>Ticket Médio</th>
                                    <th>Último Pedido</th>
                                    <th>Dias Sem Pedir</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($clientes_frequentes as $cliente): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($cliente['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($cliente['email']); ?></td>
                                    <td><?php echo htmlspecialchars($cliente['telefone']); ?></td>
                                    <td><?php echo $cliente['total_pedidos']; ?></td>
                                    <td>R$ <?php echo number_format($cliente['total_gasto'] ?? 0, 2, ',', '.'); ?></td>
                                    <td>R$ <?php echo number_format($cliente['ticket_medio'] ?? 0, 2, ',', '.'); ?></td>
                                    <td><?php echo $cliente['ultimo_pedido'] ? date('d/m/Y', strtotime($cliente['ultimo_pedido'])) : 'Nunca'; ?></td>
                                    <td>
                                        <?php if ($cliente['dias_ultimo_pedido'] > 30): ?>
                                            <span class="status-badge status-inactive"><?php echo $cliente['dias_ultimo_pedido']; ?> dias</span>
                                        <?php else: ?>
                                            <span class="status-badge status-available"><?php echo $cliente['dias_ultimo_pedido']; ?> dias</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="admin-grid">
                    <!-- Produtos Mais Vendidos -->
                    <div class="admin-section">
                        <h3>Produtos Mais Vendidos (30 dias)</h3>
                        <div class="table-container">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Produto</th>
                                        <th>Categoria</th>
                                        <th>Qtd Vendida</th>
                                        <th>Total Faturado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($produtos_mais_vendidos as $produto): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($produto['produto_nome']); ?></td>
                                        <td><?php echo htmlspecialchars($produto['categoria_nome']); ?></td>
                                        <td><?php echo $produto['total_quantidade']; ?></td>
                                        <td>R$ <?php echo number_format($produto['total_faturado'] ?? 0, 2, ',', '.'); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Performance dos Motoboys -->
                    <div class="admin-section">
                        <h3>Performance dos Motoboys (30 dias)</h3>
                        <div class="table-container">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Motoboy</th>
                                        <th>Entregas</th>
                                        <th>Concluídas</th>
                                        <th>Taxa Sucesso</th>
                                        <th>Tempo Médio</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($performance_motoboys as $motoboy): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($motoboy['motoboy_nome']); ?></td>
                                        <td><?php echo $motoboy['total_entregas']; ?></td>
                                        <td><?php echo $motoboy['entregas_concluidas']; ?></td>
                                        <td>
                                            <span class="status-badge <?php echo $motoboy['taxa_sucesso'] >= 90 ? 'status-available' : 'status-busy'; ?>">
                                                <?php echo $motoboy['taxa_sucesso']; ?>%
                                            </span>
                                        </td>
                                        <td><?php echo round($motoboy['tempo_medio_entrega'] ?? 0); ?> min</td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Bairros com Mais Pedidos -->
                <div class="admin-section">
                    <h3>Top 10 Bairros com Mais Pedidos</h3>
                    <div class="table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Bairro</th>
                                    <th>Total Pedidos</th>
                                    <th>Total Vendas</th>
                                    <th>Ticket Médio</th>
                                    <th>% do Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total_geral = array_sum(array_column($bairros_ranking, 'total_pedidos'));
                                foreach ($bairros_ranking as $bairro): 
                                    $percentual = ($bairro['total_pedidos'] / $total_geral) * 100;
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($bairro['bairro']); ?></td>
                                    <td><?php echo $bairro['total_pedidos']; ?></td>
                                    <td>R$ <?php echo number_format($bairro['total_vendas'] ?? 0, 2, ',', '.'); ?></td>
                                    <td>R$ <?php echo number_format($bairro['ticket_medio'] ?? 0, 2, ',', '.'); ?></td>
                                    <td><?php echo number_format($percentual, 1); ?>%</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Gráfico de Status de Entregas -->
                <div class="admin-section">
                    <h3>Status das Entregas (30 dias)</h3>
                    <div class="chart-container" style="height: 300px; margin-bottom: 2rem;">
                        <canvas id="entregasChart"></canvas>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    // Gráfico de Vendas
    const vendasCtx = document.getElementById('vendasChart').getContext('2d');
    const vendasData = <?php echo json_encode($vendas_periodo); ?>;
    
    new Chart(vendasCtx, {
        type: 'line',
        data: {
            labels: vendasData.map(d => new Date(d.data).toLocaleDateString('pt-BR')),
            datasets: [{
                label: 'Total de Vendas (R$)',
                data: vendasData.map(d => parseFloat(d.total_vendas)),
                borderColor: '#007bff',
                backgroundColor: 'rgba(0, 123, 255, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'Número de Pedidos',
                data: vendasData.map(d => d.total_pedidos),
                borderColor: '#28a745',
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                tension: 0.4,
                yAxisID: 'y1'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Valor (R$)'
                    }
                },
                y1: {
                    type: 'linear',
                    position: 'right',
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Número de Pedidos'
                    },
                    grid: {
                        drawOnChartArea: false,
                    },
                }
            },
            plugins: {
                title: {
                    display: true,
                    text: 'Evolução de Vendas'
                }
            }
        }
    });

    // Gráfico de Status de Entregas
    const entregasCtx = document.getElementById('entregasChart').getContext('2d');
    const entregasData = <?php echo json_encode($analise_entregas); ?>;
    
    new Chart(entregasCtx, {
        type: 'doughnut',
        data: {
            labels: entregasData.map(d => d.status_entrega.replace('_', ' ').toUpperCase()),
            datasets: [{
                data: entregasData.map(d => d.total_entregas),
                backgroundColor: [
                    '#28a745', // entregue
                    '#ffc107', // em_transito
                    '#17a2b8', // coletada
                    '#007bff', // atribuida
                    '#6c757d', // pendente
                    '#dc3545'  // cancelada
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: true,
                    text: 'Distribuição de Status de Entregas'
                },
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Função para exportar relatórios
    function exportReport(type) {
        window.open(`/admin/api/export_report.php?type=${type}&periodo=<?php echo $periodo; ?>`, '_blank');
    }
    </script>
</body>
</html>