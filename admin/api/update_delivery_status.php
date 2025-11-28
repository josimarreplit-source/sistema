<?php
require_once __DIR__ . '/../../admin/includes/security.php';
require_admin();

header('Content-Type: application/json');

try {
    // Ler dados JSON do corpo da requisição
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['entrega_id']) || !isset($input['status'])) {
        throw new Exception('Dados inválidos');
    }
    
    $entregaId = $input['entrega_id'];
    $newStatus = $input['status'];
    $csrf = $input['csrf'] ?? '';
    
    // Verificar CSRF
    if (!verify_csrf($csrf)) {
        throw new Exception('Token CSRF inválido');
    }
    
    // Validar status
    $validStatuses = ['pendente', 'atribuida', 'coletada', 'em_transito', 'entregue', 'cancelada'];
    if (!in_array($newStatus, $validStatuses)) {
        throw new Exception('Status inválido');
    }
    
    $db = new Database();
    $pdo = $db->pdo();
    
    // Buscar status atual
    $stmt = $pdo->prepare('SELECT status_entrega FROM entregas WHERE id = ?');
    $stmt->execute([$entregaId]);
    $currentStatus = $stmt->fetchColumn();
    
    if (!$currentStatus) {
        throw new Exception('Entrega não encontrada');
    }
    
    // Atualizar status da entrega
    $updateFields = ['status_entrega = ?'];
    $params = [$newStatus, $entregaId];
    
    // Adicionar timestamps baseado no status
    switch ($newStatus) {
        case 'atribuida':
            $updateFields[] = 'atribuida_em = NOW()';
            break;
        case 'coletada':
            $updateFields[] = 'coletada_em = NOW()';
            break;
        case 'entregue':
            $updateFields[] = 'entregue_em = NOW()';
            // Atualizar também o pedido como entregue
            $pedidoStmt = $pdo->prepare('
                UPDATE pedidos p 
                JOIN entregas e ON e.pedido_id = p.id 
                SET p.status_id = (SELECT id FROM status_pedido WHERE nome = "Entregue" LIMIT 1),
                    p.entregue_em = NOW()
                WHERE e.id = ?
            ');
            $pedidoStmt->execute([$entregaId]);
            break;
    }
    
    $sql = 'UPDATE entregas SET ' . implode(', ', $updateFields) . ' WHERE id = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    // Registrar no histórico
    $stmt = $pdo->prepare('INSERT INTO entrega_status_historico (entrega_id, status_anterior, status_novo) VALUES (?, ?, ?)');
    $stmt->execute([$entregaId, $currentStatus, $newStatus]);
    
    // Log da ação
    log_admin_action($db, $_SESSION['admin_user_id'], 'atualizar_status_entrega', 
        "Entrega ID: $entregaId, Status: $currentStatus → $newStatus");
    
    echo json_encode([
        'success' => true,
        'message' => 'Status atualizado com sucesso',
        'new_status' => $newStatus
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}