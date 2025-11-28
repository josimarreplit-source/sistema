<?php
require_once __DIR__ . '/../../admin/includes/security.php';
require_admin();

header('Content-Type: application/json');

try {
    $entregaId = $_GET['id'] ?? 0;
    
    if (!$entregaId) {
        throw new Exception('ID da entrega não fornecido');
    }
    
    $db = new Database();
    $pdo = $db->pdo();
    
    // Buscar informações da entrega
    $stmt = $pdo->prepare('
        SELECT 
            e.id,
            e.pedido_id,
            e.motoboy_id,
            e.status_entrega,
            e.latitude_entrega,
            e.longitude_entrega,
            p.numero_pedido,
            u.nome as cliente_nome,
            m.nome as motoboy_nome
        FROM entregas e
        JOIN pedidos p ON e.pedido_id = p.id
        JOIN usuarios u ON p.usuario_id = u.id
        LEFT JOIN motoboys m ON e.motoboy_id = m.id
        WHERE e.id = ?
    ');
    
    $stmt->execute([$entregaId]);
    $entrega = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$entrega) {
        throw new Exception('Entrega não encontrada');
    }
    
    // Coordenadas do endereço de entrega
    $route = [
        'lat' => $entrega['latitude_entrega'] ?? -23.5505,
        'lng' => $entrega['longitude_entrega'] ?? -46.6333
    ];
    
    echo json_encode([
        'success' => true,
        'entrega' => [
            'id' => $entrega['id'],
            'numero_pedido' => $entrega['numero_pedido'],
            'cliente_nome' => $entrega['cliente_nome'],
            'motoboy_nome' => $entrega['motoboy_nome'],
            'status' => ucfirst(str_replace('_', ' ', $entrega['status_entrega']))
        ],
        'route' => $route
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar rota: ' . $e->getMessage()
    ]);
}