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
    case 'listar':
        listarEntregas();
        break;
    case 'atualizar_status':
        atualizarStatusEntrega();
        break;
    case 'atribuir_motoboy':
        atribuirMotoboy();
        break;
    case 'detalhes':
        detalhesEntrega();
        break;
    case 'historico':
        historicoEntrega();
        break;
    default:
        echo json_encode(['erro' => 'Ação inválida']);
}

function listarEntregas() {
    global $pdo;
    
    $status = $_GET['status'] ?? '';
    $data_inicio = $_GET['data_inicio'] ?? '';
    $data_fim = $_GET['data_fim'] ?? '';
    
    $where = [];
    $params = [];
    
    if ($status) {
        $where[] = "e.status_entrega = ?";
        $params[] = $status;
    }
    
    if ($data_inicio) {
        $where[] = "DATE(e.criado_em) >= ?";
        $params[] = $data_inicio;
    }
    
    if ($data_fim) {
        $where[] = "DATE(e.criado_em) <= ?";
        $params[] = $data_fim;
    }
    
    $where_sql = $where ? "WHERE " . implode(" AND ", $where) : "";
    
    $sql = "SELECT e.*, p.numero_pedido, u.nome as cliente_nome, u.telefone as cliente_telefone, 
            u.email as cliente_email, end.logradouro, end.numero, end.bairro, end.complemento,
            m.nome as motoboy_nome, m.telefone as motoboy_telefone, m.placa_moto,
            s.nome as status_nome, s.cor as status_cor
            FROM entregas e 
            JOIN pedidos p ON p.id = e.pedido_id 
            JOIN usuarios u ON u.id = p.usuario_id 
            JOIN enderecos end ON end.id = p.endereco_id 
            LEFT JOIN motoboys m ON m.id = e.motoboy_id 
            LEFT JOIN status_entrega s ON s.nome = e.status_entrega 
            $where_sql 
            ORDER BY e.criado_em DESC 
            LIMIT 100";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $entregas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['sucesso' => true, 'entregas' => $entregas]);
}

function atualizarStatusEntrega() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    $entrega_id = $data['entrega_id'] ?? 0;
    $novo_status = $data['novo_status'] ?? '';
    $observacao = $data['observacao'] ?? '';
    
    if (!$entrega_id || !$novo_status) {
        echo json_encode(['erro' => 'Dados inválidos']);
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Atualizar status da entrega
        $stmt = $pdo->prepare("UPDATE entregas SET status_entrega = ?, atualizado_em = NOW() WHERE id = ?");
        $stmt->execute([$novo_status, $entrega_id]);
        
        // Registrar no histórico
        $stmt = $pdo->prepare("INSERT INTO entrega_status_historico (entrega_id, status_anterior, status_novo, observacao, usuario_id) VALUES (?, (SELECT status_entrega FROM entregas WHERE id = ?), ?, ?, ?)");
        $stmt->execute([$entrega_id, $entrega_id, $novo_status, $observacao, $_SESSION['user_id']]);
        
        // Se for entregue, atualizar pedido
        if ($novo_status === 'entregue') {
            $stmt = $pdo->prepare("UPDATE pedidos p JOIN entregas e ON e.pedido_id = p.id SET p.status_id = (SELECT id FROM status_pedido WHERE nome = 'Entregue') WHERE e.id = ?");
            $stmt->execute([$entrega_id]);
            
            // Registrar horário de entrega
            $stmt = $pdo->prepare("UPDATE entregas SET data_entrega = NOW() WHERE id = ?");
            $stmt->execute([$entrega_id]);
        }
        
        $pdo->commit();
        
        echo json_encode(['sucesso' => true, 'mensagem' => 'Status atualizado com sucesso']);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['erro' => 'Erro ao atualizar status: ' . $e->getMessage()]);
    }
}

function atribuirMotoboy() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    $entrega_id = $data['entrega_id'] ?? 0;
    $motoboy_id = $data['motoboy_id'] ?? 0;
    
    if (!$entrega_id || !$motoboy_id) {
        echo json_encode(['erro' => 'Dados inválidos']);
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Verificar se o motoboy está disponível
        $stmt = $pdo->prepare("SELECT disponivel FROM motoboys WHERE id = ? AND ativo = 1");
        $stmt->execute([$motoboy_id]);
        $motoboy = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$motoboy || !$motoboy['disponivel']) {
            echo json_encode(['erro' => 'Motoboy não disponível']);
            return;
        }
        
        // Atribuir motoboy à entrega
        $stmt = $pdo->prepare("UPDATE entregas SET motoboy_id = ?, status_entrega = 'atribuida', atualizado_em = NOW() WHERE id = ?");
        $stmt->execute([$motoboy_id, $entrega_id]);
        
        // Tornar motoboy indisponível
        $stmt = $pdo->prepare("UPDATE motoboys SET disponivel = 0 WHERE id = ?");
        $stmt->execute([$motoboy_id]);
        
        // Registrar no histórico
        $stmt = $pdo->prepare("INSERT INTO entrega_status_historico (entrega_id, status_anterior, status_novo, observacao, usuario_id) VALUES (?, 'pendente', 'atribuida', 'Motoboy atribuído', ?)");
        $stmt->execute([$entrega_id, $_SESSION['user_id']]);
        
        $pdo->commit();
        
        echo json_encode(['sucesso' => true, 'mensagem' => 'Motoboy atribuído com sucesso']);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['erro' => 'Erro ao atribuir motoboy: ' . $e->getMessage()]);
    }
}

function detalhesEntrega() {
    global $pdo;
    
    $entrega_id = $_GET['entrega_id'] ?? 0;
    
    if (!$entrega_id) {
        echo json_encode(['erro' => 'ID inválido']);
        return;
    }
    
    $sql = "SELECT e.*, p.numero_pedido, p.total as valor_pedido, p.forma_pagamento,
            u.nome as cliente_nome, u.telefone as cliente_telefone, u.email as cliente_email,
            end.logradouro, end.numero, end.bairro, end.complemento, end.cep,
            m.nome as motoboy_nome, m.telefone as motoboy_telefone, m.placa_moto, m.modelo_moto,
            s.nome as status_nome, s.cor as status_cor
            FROM entregas e 
            JOIN pedidos p ON p.id = e.pedido_id 
            JOIN usuarios u ON u.id = p.usuario_id 
            JOIN enderecos end ON end.id = p.endereco_id 
            LEFT JOIN motoboys m ON m.id = e.motoboy_id 
            LEFT JOIN status_entrega s ON s.nome = e.status_entrega 
            WHERE e.id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$entrega_id]);
    $entrega = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$entrega) {
        echo json_encode(['erro' => 'Entrega não encontrada']);
        return;
    }
    
    echo json_encode(['sucesso' => true, 'entrega' => $entrega]);
}

function historicoEntrega() {
    global $pdo;
    
    $entrega_id = $_GET['entrega_id'] ?? 0;
    
    if (!$entrega_id) {
        echo json_encode(['erro' => 'ID inválido']);
        return;
    }
    
    $sql = "SELECT h.*, u.nome as usuario_nome, s_anterior.nome as status_anterior_nome, s_novo.nome as status_novo_nome
            FROM entrega_status_historico h
            LEFT JOIN usuarios u ON u.id = h.usuario_id
            LEFT JOIN status_entrega s_anterior ON s_anterior.nome = h.status_anterior
            LEFT JOIN status_entrega s_novo ON s_novo.nome = h.status_novo
            WHERE h.entrega_id = ?
            ORDER BY h.criado_em DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$entrega_id]);
    $historico = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['sucesso' => true, 'historico' => $historico]);
}