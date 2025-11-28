<?php
require_once __DIR__.'/../../config/database.php';
require_once __DIR__.'/../../config/session.php';

header('Content-Type: application/json');

// Verificar se é admin
if (!isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['erro' => 'Acesso negado']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'clientes_frequentes':
        clientesFrequentes();
        break;
    case 'vendas_periodo':
        vendasPorPeriodo();
        break;
    case 'produtos_mais_vendidos':
        produtosMaisVendidos();
        break;
    case 'taxa_conversao':
        taxaConversao();
        break;
    case 'desempenho_entregas':
        desempenhoEntregas();
        break;
    case 'faturamento_mensal':
        faturamentoMensal();
        break;
    default:
        echo json_encode(['erro' => 'Ação inválida']);
}

function clientesFrequentes() {
    global $pdo;
    
    $periodo = $_GET['periodo'] ?? '30';
    $min_pedidos = $_GET['min_pedidos'] ?? '3';
    
    $sql = "SELECT u.id, u.nome, u.email, u.telefone, 
            COUNT(p.id) as total_pedidos, 
            SUM(p.total) as total_gasto, 
            AVG(p.total) as ticket_medio,
            MAX(p.criado_em) as ultimo_pedido,
            DATEDIFF(CURDATE(), MAX(p.criado_em)) as dias_ultimo_pedido
            FROM usuarios u 
            LEFT JOIN pedidos p ON p.usuario_id = u.id AND p.status_id != (SELECT id FROM status_pedido WHERE nome = 'Cancelado')
            WHERE u.tipo = 'cliente' AND p.criado_em >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY u.id 
            HAVING total_pedidos >= ? 
            ORDER BY total_pedidos DESC, total_gasto DESC 
            LIMIT 50";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$periodo, $min_pedidos]);
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['sucesso' => true, 'clientes' => $clientes]);
}

function vendasPorPeriodo() {
    global $pdo;
    
    $data_inicio = $_GET['data_inicio'] ?? date('Y-m-d', strtotime('-30 days'));
    $data_fim = $_GET['data_fim'] ?? date('Y-m-d');
    
    $sql = "SELECT DATE(p.criado_em) as data, 
            COUNT(p.id) as total_pedidos, 
            SUM(p.total) as valor_total,
            AVG(p.total) as ticket_medio
            FROM pedidos p 
            WHERE p.criado_em BETWEEN ? AND ? 
            AND p.status_id != (SELECT id FROM status_pedido WHERE nome = 'Cancelado')
            GROUP BY DATE(p.criado_em)
            ORDER BY data";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$data_inicio, $data_fim]);
    $vendas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['sucesso' => true, 'vendas' => $vendas]);
}

function produtosMaisVendidos() {
    global $pdo;
    
    $periodo = $_GET['periodo'] ?? '30';
    $limite = $_GET['limite'] ?? '20';
    
    $sql = "SELECT p.id, p.nome, p.descricao, p.preco, p.categoria,
            COUNT(pp.id) as quantidade_vendida,
            SUM(pp.quantidade) as total_quantidade,
            SUM(pp.quantidade * pp.preco_unitario) as faturamento_total
            FROM produtos p
            JOIN pedido_produtos pp ON pp.produto_id = p.id
            JOIN pedidos ped ON ped.id = pp.pedido_id
            WHERE ped.criado_em >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            AND ped.status_id != (SELECT id FROM status_pedido WHERE nome = 'Cancelado')
            GROUP BY p.id
            ORDER BY quantidade_vendida DESC
            LIMIT ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$periodo, $limite]);
    $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['sucesso' => true, 'produtos' => $produtos]);
}

function taxaConversao() {
    global $pdo;
    
    $periodo = $_GET['periodo'] ?? '30';
    
    // Total de visitas (simulado - em produção viria de analytics)
    $total_visitas = 1000;
    
    // Total de pedidos finalizados
    $sql = "SELECT COUNT(*) as total_pedidos
            FROM pedidos p
            WHERE p.criado_em >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            AND p.status_id IN (SELECT id FROM status_pedido WHERE nome IN ('Confirmado', 'Preparando', 'Saiu para Entrega', 'Entregue'))";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$periodo]);
    $total_pedidos = $stmt->fetch(PDO::FETCH_ASSOC)['total_pedidos'];
    
    // Taxa de conversão
    $taxa_conversao = $total_visitas > 0 ? ($total_pedidos / $total_visitas) * 100 : 0;
    
    echo json_encode(['sucesso' => true, 'taxa_conversao' => $taxa_conversao, 'total_visitas' => $total_visitas, 'total_pedidos' => $total_pedidos]);
}

function desempenhoEntregas() {
    global $pdo;
    
    $periodo = $_GET['periodo'] ?? '30';
    
    $sql = "SELECT 
            COUNT(CASE WHEN status_entrega = 'entregue' THEN 1 END) as entregues,
            COUNT(CASE WHEN status_entrega = 'cancelada' THEN 1 END) as canceladas,
            COUNT(CASE WHEN status_entrega IN ('atribuida', 'coletada', 'em_transito') THEN 1 END) as em_andamento,
            AVG(CASE WHEN status_entrega = 'entregue' THEN TIMESTAMPDIFF(MINUTE, e.criado_em, e.data_entrega) END) as tempo_medio_entrega,
            COUNT(*) as total_entregas
            FROM entregas e
            WHERE e.criado_em >= DATE_SUB(CURDATE(), INTERVAL ? DAY)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$periodo]);
    $desempenho = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Taxa de sucesso
    $taxa_sucesso = $desempenho['total_entregas'] > 0 ? ($desempenho['entregues'] / $desempenho['total_entregas']) * 100 : 0;
    
    echo json_encode(['sucesso' => true, 'desempenho' => array_merge($desempenho, ['taxa_sucesso' => $taxa_sucesso])]);
}

function faturamentoMensal() {
    global $pdo;
    
    $ano = $_GET['ano'] ?? date('Y');
    
    $sql = "SELECT 
            MONTH(p.criado_em) as mes,
            MONTHNAME(p.criado_em) as nome_mes,
            COUNT(p.id) as total_pedidos,
            SUM(p.total) as faturamento_total,
            AVG(p.total) as ticket_medio
            FROM pedidos p
            WHERE YEAR(p.criado_em) = ? 
            AND p.status_id != (SELECT id FROM status_pedido WHERE nome = 'Cancelado')
            GROUP BY MONTH(p.criado_em)
            ORDER BY mes";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$ano]);
    $faturamento = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['sucesso' => true, 'faturamento' => $faturamento, 'ano' => $ano]);
}