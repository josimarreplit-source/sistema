<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../config/session.php';

header('Content-Type: application/json');

// Verificar autenticação do usuário
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['erro' => 'Usuário não autenticado']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get_status':
        obterStatusPedido();
        break;
    case 'atualizar_status':
        atualizarStatusPedido();
        break;
    case 'listar_pedidos':
        listarPedidosUsuario();
        break;
    case 'detalhes_pedido':
        obterDetalhesPedido();
        break;
    case 'criar_pedido':
        criarPedido();
        break;
    case 'cancelar_pedido':
        cancelarPedido();
        break;
    default:
        echo json_encode(['erro' => 'Ação inválida']);
        break;
}

/**
 * Obter status de um pedido específico
 */
function obterStatusPedido() {
    global $pdo;
    
    $pedido_id = $_GET['id'] ?? 0;
    $usuario_id = $_SESSION['user_id'];
    
    if (!$pedido_id) {
        http_response_code(400);
        echo json_encode(['erro' => 'ID do pedido não fornecido']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                p.id,
                p.status_id,
                ep.nome as status_nome,
                ep.slug as status_slug,
                p.created_at,
                p.updated_at,
                p.total,
                p.subtotal,
                p.taxa_entrega
            FROM pedidos p
            LEFT JOIN pedido_status ep ON p.status_id = ep.id
            WHERE p.id = ? AND p.usuario_id = ?
        ");
        $stmt->execute([$pedido_id, $usuario_id]);
        $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$pedido) {
            http_response_code(404);
            echo json_encode(['erro' => 'Pedido não encontrado']);
            return;
        }
        
        echo json_encode([
            'ok' => true,
            'status' => $pedido['status_slug'],
            'status_nome' => $pedido['status_nome'],
            'status_id' => $pedido['status_id'],
            'pedido_id' => $pedido['id'],
            'created_at' => $pedido['created_at'],
            'updated_at' => $pedido['updated_at'],
            'total' => $pedido['total'],
            'subtotal' => $pedido['subtotal'],
            'taxa_entrega' => $pedido['taxa_entrega']
        ]);
        
    } catch (PDOException $e) {
        error_log('Erro ao obter status do pedido: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['erro' => 'Erro ao verificar status do pedido']);
    }
}

/**
 * Atualizar status de um pedido (para uso interno/admin)
 */
function atualizarStatusPedido() {
    global $pdo;
    
    // Verificar se é admin ou usuário com permissão
    if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
        http_response_code(403);
        echo json_encode(['erro' => 'Acesso negado']);
        return;
    }
    
    $pedido_id = $_POST['pedido_id'] ?? 0;
    $novo_status_id = $_POST['status_id'] ?? 0;
    
    if (!$pedido_id || !$novo_status_id) {
        http_response_code(400);
        echo json_encode(['erro' => 'Dados incompletos']);
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Atualizar status do pedido
        $stmt = $pdo->prepare("
            UPDATE pedidos 
            SET status_id = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$novo_status_id, $pedido_id]);
        
        // Registrar mudança de status no histórico
        $stmt_historico = $pdo->prepare("
            INSERT INTO pedido_status_historico (pedido_id, status_id, data_hora, usuario_id)
            VALUES (?, ?, NOW(), ?)
        ");
        $stmt_historico->execute([$pedido_id, $novo_status_id, $_SESSION['user_id']]);
        
        $pdo->commit();
        
        echo json_encode(['ok' => true, 'mensagem' => 'Status atualizado com sucesso']);
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('Erro ao atualizar status do pedido: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['erro' => 'Erro ao atualizar status do pedido']);
    }
}

/**
 * Listar todos os pedidos do usuário
 */
function listarPedidosUsuario() {
    global $pdo;
    
    $usuario_id = $_SESSION['user_id'];
    $limite = $_GET['limite'] ?? 10;
    $offset = $_GET['offset'] ?? 0;
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                p.id,
                p.created_at,
                p.total,
                p.status_id,
                ep.nome as status_nome,
                ep.slug as status_slug,
                COUNT(pb.id) as total_itens,
                e.logradouro,
                e.numero,
                e.bairro
            FROM pedidos p
            LEFT JOIN pedido_status ep ON p.status_id = ep.id
            LEFT JOIN pedido_bebidas pb ON p.id = pb.pedido_id
            LEFT JOIN enderecos e ON p.endereco_id = e.id
            WHERE p.usuario_id = ?
            GROUP BY p.id
            ORDER BY p.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$usuario_id, $limite, $offset]);
        $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'ok' => true,
            'pedidos' => $pedidos,
            'total' => count($pedidos)
        ]);
        
    } catch (PDOException $e) {
        error_log('Erro ao listar pedidos: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['erro' => 'Erro ao listar pedidos']);
    }
}

/**
 * Obter detalhes completos de um pedido
 */
function obterDetalhesPedido() {
    global $pdo;
    
    $pedido_id = $_GET['id'] ?? 0;
    $usuario_id = $_SESSION['user_id'];
    
    if (!$pedido_id) {
        http_response_code(400);
        echo json_encode(['erro' => 'ID do pedido não fornecido']);
        return;
    }
    
    try {
        // Buscar dados do pedido
        $stmt = $pdo->prepare("
            SELECT 
                p.*,
                ep.nome as status_nome,
                ep.slug as status_slug,
                fp.nome as forma_pagamento_nome,
                e.logradouro,
                e.numero,
                e.complemento,
                e.bairro,
                e.cidade,
                e.uf,
                e.cep
            FROM pedidos p
            LEFT JOIN pedido_status ep ON p.status_id = ep.id
            LEFT JOIN forma_pagamento fp ON p.forma_pagamento_id = fp.id
            LEFT JOIN enderecos e ON p.endereco_id = e.id
            WHERE p.id = ? AND p.usuario_id = ?
        ");
        $stmt->execute([$pedido_id, $usuario_id]);
        $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$pedido) {
            http_response_code(404);
            echo json_encode(['erro' => 'Pedido não encontrado']);
            return;
        }
        
        // Buscar itens do pedido
        $stmt_itens = $pdo->prepare("
            SELECT 
                pb.*,
                b.nome as bebida_nome,
                b.descricao as bebida_descricao,
                b.imagem_url,
                c.nome as categoria_nome
            FROM pedido_bebidas pb
            JOIN bebidas b ON pb.bebida_id = b.id
            LEFT JOIN bebidas_categorias c ON b.categoria_id = c.id
            WHERE pb.pedido_id = ?
            ORDER BY pb.id
        ");
        $stmt_itens->execute([$pedido_id]);
        $itens = $stmt_itens->fetchAll(PDO::FETCH_ASSOC);
        
        // Buscar histórico de status
        $stmt_historico = $pdo->prepare("
            SELECT 
                psh.data_hora,
                ps.nome as status_nome,
                ps.slug as status_slug
            FROM pedido_status_historico psh
            JOIN pedido_status ps ON psh.status_id = ps.id
            WHERE psh.pedido_id = ?
            ORDER BY psh.data_hora DESC
        ");
        $stmt_historico->execute([$pedido_id]);
        $historico = $stmt_historico->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'ok' => true,
            'pedido' => $pedido,
            'itens' => $itens,
            'historico_status' => $historico
        ]);
        
    } catch (PDOException $e) {
        error_log('Erro ao obter detalhes do pedido: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['erro' => 'Erro ao obter detalhes do pedido']);
    }
}

/**
 * Criar novo pedido
 */
function criarPedido() {
    global $pdo;
    
    $usuario_id = $_SESSION['user_id'];
    $dados = json_decode(file_get_contents('php://input'), true);
    
    if (!$dados) {
        http_response_code(400);
        echo json_encode(['erro' => 'Dados inválidos']);
        return;
    }
    
    $required_fields = ['itens', 'endereco_id', 'forma_pagamento_id', 'total', 'subtotal'];
    foreach ($required_fields as $field) {
        if (!isset($dados[$field])) {
            http_response_code(400);
            echo json_encode(['erro' => 'Campo obrigatório faltando: ' . $field]);
            return;
        }
    }
    
    try {
        $pdo->beginTransaction();
        
        // Criar pedido
        $stmt = $pdo->prepare("
            INSERT INTO pedidos (
                usuario_id, endereco_id, forma_pagamento_id, 
                total, subtotal, taxa_entrega, status_id, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())
        ");
        $stmt->execute([
            $usuario_id,
            $dados['endereco_id'],
            $dados['forma_pagamento_id'],
            $dados['total'],
            $dados['subtotal'],
            $dados['taxa_entrega'] ?? 0
        ]);
        
        $pedido_id = $pdo->lastInsertId();
        
        // Adicionar itens do pedido
        $stmt_item = $pdo->prepare("
            INSERT INTO pedido_bebidas (pedido_id, bebida_id, quantidade, preco_unitario, preco_total)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        foreach ($dados['itens'] as $item) {
            $stmt_item->execute([
                $pedido_id,
                $item['bebida_id'],
                $item['quantidade'],
                $item['preco_unitario'],
                $item['preco_total']
            ]);
        }
        
        // Registrar status inicial no histórico
        $stmt_historico = $pdo->prepare("
            INSERT INTO pedido_status_historico (pedido_id, status_id, data_hora, usuario_id)
            VALUES (?, 1, NOW(), ?)
        ");
        $stmt_historico->execute([$pedido_id, $usuario_id]);
        
        $pdo->commit();
        
        // Armazenar ID do pedido na sessão
        $_SESSION['pedido_id'] = $pedido_id;
        
        echo json_encode([
            'ok' => true,
            'pedido_id' => $pedido_id,
            'mensagem' => 'Pedido criado com sucesso'
        ]);
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('Erro ao criar pedido: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['erro' => 'Erro ao criar pedido']);
    }
}

/**
 * Cancelar pedido
 */
function cancelarPedido() {
    global $pdo;
    
    $pedido_id = $_POST['pedido_id'] ?? 0;
    $usuario_id = $_SESSION['user_id'];
    
    if (!$pedido_id) {
        http_response_code(400);
        echo json_encode(['erro' => 'ID do pedido não fornecido']);
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Verificar se o pedido existe e pertence ao usuário
        $stmt = $pdo->prepare("
            SELECT status_id FROM pedidos 
            WHERE id = ? AND usuario_id = ?
        ");
        $stmt->execute([$pedido_id, $usuario_id]);
        $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$pedido) {
            http_response_code(404);
            echo json_encode(['erro' => 'Pedido não encontrado']);
            return;
        }
        
        // Verificar se o pedido pode ser cancelado (status 6 = cancelado)
        if ($pedido['status_id'] == 6) {
            http_response_code(400);
            echo json_encode(['erro' => 'Pedido já está cancelado']);
            return;
        }
        
        // Atualizar status para cancelado
        $stmt = $pdo->prepare("
            UPDATE pedidos 
            SET status_id = 6, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$pedido_id]);
        
        // Registrar mudança de status no histórico
        $stmt_historico = $pdo->prepare("
            INSERT INTO pedido_status_historico (pedido_id, status_id, data_hora, usuario_id)
            VALUES (?, 6, NOW(), ?)
        ");
        $stmt_historico->execute([$pedido_id, $usuario_id]);
        
        $pdo->commit();
        
        echo json_encode(['ok' => true, 'mensagem' => 'Pedido cancelado com sucesso']);
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('Erro ao cancelar pedido: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['erro' => 'Erro ao cancelar pedido']);
    }
}