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
    case 'listar':
        listarBebidas();
        break;
    case 'categorias':
        listarCategorias();
        break;
    case 'selecionar':
        selecionarBebida();
        break;
    case 'remover':
        removerBebida();
        break;
    case 'atualizar_quantidade':
    case 'update_quantity':
        atualizarQuantidade();
        break;
    case 'carrinho':
    case 'get_cart':
        obterCarrinho();
        break;
    case 'add_to_cart':
        adicionarAoCarrinho();
        break;
    case 'remove_from_cart':
        removerDoCarrinho();
        break;
    case 'clear_cart':
        limparCarrinho();
        break;
    case 'historico':
        obterHistorico();
        break;
    case 'sugestoes':
        obterSugestoes();
        break;
    default:
        echo json_encode(['erro' => 'Ação inválida']);
}

function listarBebidas() {
    global $pdo;
    
    $categoria = $_GET['categoria'] ?? '';
    $busca = $_GET['busca'] ?? '';
    $preco_min = $_GET['preco_min'] ?? 0;
    $preco_max = $_GET['preco_max'] ?? 999;
    $ordem = $_GET['ordem'] ?? 'nome';
    $destaque = $_GET['destaque'] ?? false;
    
    $sql = "SELECT b.*, c.icone as categoria_icone, c.cor as categoria_cor 
            FROM bebidas b 
            LEFT JOIN bebidas_categorias c ON c.nome = b.categoria 
            WHERE b.ativo = 1 AND b.estoque > 0 
            AND b.preco BETWEEN ? AND ?";
    
    $params = [$preco_min, $preco_max];
    
    if ($categoria) {
        $sql .= " AND b.categoria = ?";
        $params[] = $categoria;
    }
    
    if ($busca) {
        $sql .= " AND (b.nome LIKE ? OR b.descricao LIKE ?)";
        $params[] = "%{$busca}%";
        $params[] = "%{$busca}%";
    }
    
    if ($destaque) {
        $sql .= " AND b.destaque = 1";
    }
    
    // Ordenação
    switch ($ordem) {
        case 'preco_asc':
            $sql .= " ORDER BY b.preco ASC";
            break;
        case 'preco_desc':
            $sql .= " ORDER BY b.preco DESC";
            break;
        case 'nome':
        default:
            $sql .= " ORDER BY b.ordem_exibicao ASC, b.nome ASC";
            break;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bebidas = $stmt->fetchAll();
    
    // Verificar se bebidas estão no carrinho do usuário
    $sessao_id = session_id();
    $usuario_id = $_SESSION['user_id'];
    
    $stmt = $pdo->prepare("SELECT bebida_id, quantidade FROM bebidas_selecao_historico WHERE (usuario_id = ? OR sessao_id = ?) AND acao = 'adicionar' AND pedido_id IS NULL");
    $stmt->execute([$usuario_id, $sessao_id]);
    $carrinho = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Adicionar informações do carrinho às bebidas
    foreach ($bebidas as &$bebida) {
        $bebida['no_carrinho'] = isset($carrinho[$bebida['id']]) ? $carrinho[$bebida['id']] : 0;
        $bebida['preco_formatado'] = 'R$ ' . number_format($bebida['preco'], 2, ',', '.');
        $bebida['volume_formatado'] = $bebida['volume'];
    }
    
    echo json_encode(['sucesso' => true, 'bebidas' => $bebidas]);
}

function listarCategorias() {
    global $pdo;
    
    $stmt = $pdo->query("SELECT * FROM bebidas_categorias WHERE ativo = 1 ORDER BY ordem_exibicao ASC");
    $categorias = $stmt->fetchAll();
    
    // Adicionar contagem de bebidas por categoria
    foreach ($categorias as &$categoria) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bebidas WHERE categoria = ? AND ativo = 1 AND estoque > 0");
        $stmt->execute([$categoria['nome']]);
        $categoria['quantidade_bebidas'] = $stmt->fetchColumn();
    }
    
    echo json_encode(['sucesso' => true, 'categorias' => $categorias]);
}

function selecionarBebida() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    $bebida_id = $data['bebida_id'] ?? 0;
    $quantidade = $data['quantidade'] ?? 1;
    $observacao = $data['observacao'] ?? '';
    
    if (!$bebida_id || $quantidade <= 0) {
        echo json_encode(['erro' => 'Dados inválidos']);
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Verificar se bebida existe e tem estoque
        $stmt = $pdo->prepare("SELECT * FROM bebidas WHERE id = ? AND ativo = 1 AND estoque >= ?");
        $stmt->execute([$bebida_id, $quantidade]);
        $bebida = $stmt->fetch();
        
        if (!$bebida) {
            echo json_encode(['erro' => 'Bebida não disponível ou estoque insuficiente']);
            return;
        }
        
        $sessao_id = session_id();
        $usuario_id = $_SESSION['user_id'];
        $preco_total = $bebida['preco'] * $quantidade;
        
        // Registrar seleção no histórico
        $stmt = $pdo->prepare("INSERT INTO bebidas_selecao_historico (usuario_id, sessao_id, bebida_id, quantidade, preco_unitario, preco_total, acao, endereco_ip, user_agent) VALUES (?, ?, ?, ?, ?, ?, 'adicionar', ?, ?)");
        $stmt->execute([$usuario_id, $sessao_id, $bebida_id, $quantidade, $bebida['preco'], $preco_total, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
        
        // Atualizar preferências do usuário
        $stmt = $pdo->prepare("INSERT INTO usuario_bebidas_preferencias (usuario_id, bebida_id, frequencia, ultima_compra, total_compras) VALUES (?, ?, 'frequentemente', NOW(), 1) ON DUPLICATE KEY UPDATE frequencia = 'frequentemente', ultima_compra = NOW(), total_compras = total_compras + 1");
        $stmt->execute([$usuario_id, $bebida_id]);
        
        $pdo->commit();
        
        echo json_encode(['sucesso' => true, 'mensagem' => 'Bebida adicionada ao carrinho', 'bebida' => $bebida, 'quantidade' => $quantidade, 'preco_total' => $preco_total]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['erro' => 'Erro ao adicionar bebida: ' . $e->getMessage()]);
    }
}

function removerBebida() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    $bebida_id = $data['bebida_id'] ?? 0;
    
    if (!$bebida_id) {
        echo json_encode(['erro' => 'ID inválido']);
        return;
    }
    
    try {
        $sessao_id = session_id();
        $usuario_id = $_SESSION['user_id'];
        
        // Obter informações da bebida
        $stmt = $pdo->prepare("SELECT preco_unitario FROM bebidas_selecao_historico WHERE (usuario_id = ? OR sessao_id = ?) AND bebida_id = ? AND acao = 'adicionar' AND pedido_id IS NULL ORDER BY timestamp DESC LIMIT 1");
        $stmt->execute([$usuario_id, $sessao_id, $bebida_id]);
        $bebida_info = $stmt->fetch();
        
        if (!$bebida_info) {
            echo json_encode(['erro' => 'Bebida não encontrada no carrinho']);
            return;
        }
        
        // Registrar remoção no histórico
        $stmt = $pdo->prepare("INSERT INTO bebidas_selecao_historico (usuario_id, sessao_id, bebida_id, quantidade, preco_unitario, preco_total, acao, endereco_ip, user_agent) VALUES (?, ?, ?, 0, ?, 0, 'remover', ?, ?)");
        $stmt->execute([$usuario_id, $sessao_id, $bebida_id, $bebida_info['preco_unitario'], $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
        
        echo json_encode(['sucesso' => true, 'mensagem' => 'Bebida removida do carrinho']);
        
    } catch (Exception $e) {
        echo json_encode(['erro' => 'Erro ao remover bebida: ' . $e->getMessage()]);
    }
}

function atualizarQuantidade() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    $bebida_id = $data['bebida_id'] ?? 0;
    $quantidade = $data['quantidade'] ?? 1;
    
    if (!$bebida_id || $quantidade <= 0) {
        echo json_encode(['erro' => 'Dados inválidos']);
        return;
    }
    
    try {
        $sessao_id = session_id();
        $usuario_id = $_SESSION['user_id'];
        
        // Obter informações da bebida
        $stmt = $pdo->prepare("SELECT preco FROM bebidas WHERE id = ? AND ativo = 1");
        $stmt->execute([$bebida_id]);
        $bebida = $stmt->fetch();
        
        if (!$bebida) {
            echo json_encode(['erro' => 'Bebida não encontrada']);
            return;
        }
        
        $preco_total = $bebida['preco'] * $quantidade;
        
        // Registrar atualização no histórico
        $stmt = $pdo->prepare("INSERT INTO bebidas_selecao_historico (usuario_id, sessao_id, bebida_id, quantidade, preco_unitario, preco_total, acao, endereco_ip, user_agent) VALUES (?, ?, ?, ?, ?, ?, 'atualizar', ?, ?)");
        $stmt->execute([$usuario_id, $sessao_id, $bebida_id, $quantidade, $bebida['preco'], $preco_total, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
        
        echo json_encode(['sucesso' => true, 'mensagem' => 'Quantidade atualizada', 'quantidade' => $quantidade, 'preco_total' => $preco_total]);
        
    } catch (Exception $e) {
        echo json_encode(['erro' => 'Erro ao atualizar quantidade: ' . $e->getMessage()]);
    }
}

function obterCarrinho() {
    global $pdo;
    
    $sessao_id = session_id();
    $usuario_id = $_SESSION['user_id'];
    
    // Obter itens do carrinho
    $sql = "SELECT b.id, b.nome, b.descricao, b.categoria, b.volume, b.preco, b.imagem,
            h.quantidade, h.preco_total, h.timestamp, h.observacao
            FROM bebidas_selecao_historico h
            JOIN bebidas b ON b.id = h.bebida_id
            WHERE (h.usuario_id = ? OR h.sessao_id = ?) 
            AND h.acao = 'adicionar' 
            AND h.pedido_id IS NULL
            AND h.timestamp = (
                SELECT MAX(timestamp) 
                FROM bebidas_selecao_historico 
                WHERE bebida_id = h.bebida_id 
                AND (usuario_id = ? OR sessao_id = ?) 
                AND pedido_id IS NULL
            )
            ORDER BY h.timestamp DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$usuario_id, $sessao_id, $usuario_id, $sessao_id]);
    $carrinho = $stmt->fetchAll();
    
    // Calcular total
    $total = 0;
    foreach ($carrinho as $item) {
        $total += $item['preco_total'];
    }
    
    echo json_encode([
        'sucesso' => true, 
        'carrinho' => $carrinho, 
        'total' => $total,
        'total_formatado' => 'R$ ' . number_format($total, 2, ',', '.')
    ]);
}

function obterHistorico() {
    global $pdo;
    
    $usuario_id = $_SESSION['user_id'];
    $data_inicio = $_GET['data_inicio'] ?? date('Y-m-d', strtotime('-30 days'));
    $data_fim = $_GET['data_fim'] ?? date('Y-m-d');
    $categoria = $_GET['categoria'] ?? '';
    
    $sql = "SELECT b.nome, b.categoria, b.volume, h.quantidade, h.preco_unitario, h.preco_total, 
            h.acao, h.timestamp, h.observacao
            FROM bebidas_selecao_historico h
            JOIN bebidas b ON b.id = h.bebida_id
            WHERE h.usuario_id = ? AND DATE(h.timestamp) BETWEEN ? AND ?";
    
    $params = [$usuario_id, $data_inicio, $data_fim];
    
    if ($categoria) {
        $sql .= " AND b.categoria = ?";
        $params[] = $categoria;
    }
    
    $sql .= " ORDER BY h.timestamp DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $historico = $stmt->fetchAll();
    
    // Agrupar por data
    $historico_agrupado = [];
    foreach ($historico as $item) {
        $data = date('d/m/Y', strtotime($item['timestamp']));
        if (!isset($historico_agrupado[$data])) {
            $historico_agrupado[$data] = [];
        }
        $historico_agrupado[$data][] = $item;
    }
    
    echo json_encode(['sucesso' => true, 'historico' => $historico_agrupado]);
}

function verificarAtualizacoes() {
    global $pdo;
    
    $usuario_id = $_SESSION['user_id'];
    $last_update = $_GET['last_update'] ?? 0;
    $last_update_time = date('Y-m-d H:i:s', $last_update / 1000);
    
    try {
        // Verificar se há atualizações nas bebidas
        $sql = "SELECT COUNT(*) as total FROM bebidas WHERE updated_at > ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$last_update_time]);
        $beverage_updates = $stmt->fetch()['total'];
        
        // Verificar se há atualizações no carrinho
        $sql = "SELECT COUNT(*) as total FROM bebidas_carrinho WHERE usuario_id = ? AND updated_at > ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$usuario_id, $last_update_time]);
        $cart_updates = $stmt->fetch()['total'];
        
        // Verificar se há mudanças de preço
        $sql = "SELECT COUNT(*) as total FROM bebidas_precos_historico WHERE created_at > ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$last_update_time]);
        $price_updates = $stmt->fetch()['total'];
        
        $has_updates = ($beverage_updates > 0 || $cart_updates > 0 || $price_updates > 0);
        
        echo json_encode([
            'sucesso' => true,
            'has_updates' => $has_updates,
            'beverage_updates' => $beverage_updates,
            'cart_updates' => $cart_updates,
            'price_updates' => $price_updates,
            'timestamp' => time() * 1000
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['sucesso' => false, 'erro' => 'Erro ao verificar atualizações']);
    }
}

function obterSugestoes() {
    global $pdo;
    
    $usuario_id = $_SESSION['user_id'];
    $limite = $_GET['limite'] ?? 5;
    
    // Obter bebidas mais frequentes do usuário
    $sql = "SELECT b.*, p.frequencia, p.total_compras, p.ultima_compra,
            c.icone as categoria_icone, c.cor as categoria_cor
            FROM usuario_bebidas_preferencias p
            JOIN bebidas b ON b.id = p.bebida_id
            LEFT JOIN bebidas_categorias c ON c.nome = b.categoria
            WHERE p.usuario_id = ? AND b.ativo = 1 AND b.estoque > 0
            ORDER BY p.total_compras DESC, p.ultima_compra DESC
            LIMIT ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$usuario_id, $limite]);
    $sugestoes = $stmt->fetchAll();
    
    echo json_encode(['sucesso' => true, 'sugestoes' => $sugestoes]);
}

/**
 * Adicionar bebida ao carrinho (nova versão com tabela carrinho_bebidas)
 */
function adicionarAoCarrinho() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    $bebida_id = $data['bebida_id'] ?? 0;
    $quantidade = $data['quantidade'] ?? 1;
    
    if (!$bebida_id || $quantidade <= 0) {
        echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        $usuario_id = $_SESSION['user_id'];
        
        // Verificar se bebida existe e tem estoque
        $stmt = $pdo->prepare("SELECT * FROM bebidas WHERE id = ? AND ativo = 1 AND estoque >= ?");
        $stmt->execute([$bebida_id, $quantidade]);
        $bebida = $stmt->fetch();
        
        if (!$bebida) {
            echo json_encode(['success' => false, 'message' => 'Bebida não disponível ou estoque insuficiente']);
            return;
        }
        
        // Verificar se já existe no carrinho
        $stmt = $pdo->prepare("SELECT id, quantidade FROM carrinho_bebidas WHERE usuario_id = ? AND bebida_id = ? AND status = 'ativo'");
        $stmt->execute([$usuario_id, $bebida_id]);
        $item_existente = $stmt->fetch();
        
        if ($item_existente) {
            // Atualizar quantidade
            $nova_quantidade = $item_existente['quantidade'] + $quantidade;
            $stmt = $pdo->prepare("UPDATE carrinho_bebidas SET quantidade = ?, data_atualizado = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$nova_quantidade, $item_existente['id']]);
        } else {
            // Adicionar novo item
            $stmt = $pdo->prepare("INSERT INTO carrinho_bebidas (usuario_id, bebida_id, quantidade) VALUES (?, ?, ?)");
            $stmt->execute([$usuario_id, $bebida_id, $quantidade]);
        }
        
        // Registrar no histórico
        $preco_total = $bebida['preco'] * $quantidade;
        $stmt = $pdo->prepare("INSERT INTO bebidas_selecao_historico (usuario_id, bebida_id, quantidade, preco_unitario, preco_total, acao, endereco_ip, user_agent) VALUES (?, ?, ?, ?, ?, 'adicionar', ?, ?)");
        $stmt->execute([$usuario_id, $bebida_id, $quantidade, $bebida['preco'], $preco_total, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Bebida adicionada ao carrinho',
            'bebida' => $bebida,
            'quantidade' => $quantidade,
            'preco_total' => $preco_total
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Erro ao adicionar bebida: ' . $e->getMessage()]);
    }
}

/**
 * Remover bebida do carrinho
 */
function removerDoCarrinho() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    $item_id = $data['item_id'] ?? 0;
    
    if (!$item_id) {
        echo json_encode(['success' => false, 'message' => 'ID do item inválido']);
        return;
    }
    
    try {
        $usuario_id = $_SESSION['user_id'];
        
        // Verificar se o item pertence ao usuário
        $stmt = $pdo->prepare("SELECT cb.id, cb.bebida_id, cb.quantidade, b.preco FROM carrinho_bebidas cb JOIN bebidas b ON cb.bebida_id = b.id WHERE cb.id = ? AND cb.usuario_id = ? AND cb.status = 'ativo'");
        $stmt->execute([$item_id, $usuario_id]);
        $item = $stmt->fetch();
        
        if (!$item) {
            echo json_encode(['success' => false, 'message' => 'Item não encontrado no carrinho']);
            return;
        }
        
        // Remover do carrinho
        $stmt = $pdo->prepare("UPDATE carrinho_bebidas SET status = 'removido' WHERE id = ?");
        $stmt->execute([$item_id]);
        
        // Registrar no histórico
        $preco_total = $item['preco'] * $item['quantidade'];
        $stmt = $pdo->prepare("INSERT INTO bebidas_selecao_historico (usuario_id, bebida_id, quantidade, preco_unitario, preco_total, acao, endereco_ip, user_agent) VALUES (?, ?, 0, ?, 0, 'remover', ?, ?)");
        $stmt->execute([$usuario_id, $item['bebida_id'], $item['preco'], $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Item removido do carrinho'
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro ao remover item: ' . $e->getMessage()]);
    }
}

/**
 * Limpar carrinho do usuário
 */
function limparCarrinho() {
    global $pdo;
    
    try {
        $usuario_id = $_SESSION['user_id'];
        
        // Marcar todos os itens do carrinho como removidos
        $stmt = $pdo->prepare("
            UPDATE carrinho_bebidas 
            SET status = 'removido' 
            WHERE usuario_id = ? AND status = 'ativo'
        ");
        $stmt->execute([$usuario_id]);
        
        echo json_encode([
            'ok' => true,
            'mensagem' => 'Carrinho limpo com sucesso'
        ]);
        
    } catch (Exception $e) {
        error_log('Erro ao limpar carrinho: ' . $e->getMessage());
        echo json_encode(['ok' => false, 'mensagem' => 'Erro ao limpar carrinho']);
    }
}

/**
 * Atualizar quantidade no carrinho (nova versão)
 */
function atualizarQuantidade() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    $item_id = $data['item_id'] ?? 0;
    $quantidade = $data['quantity'] ?? 1;
    
    if (!$item_id || $quantidade <= 0) {
        echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
        return;
    }
    
    try {
        $usuario_id = $_SESSION['user_id'];
        
        // Verificar se o item pertence ao usuário e obter dados
        $stmt = $pdo->prepare("SELECT cb.id, cb.bebida_id, cb.quantidade, b.preco FROM carrinho_bebidas cb JOIN bebidas b ON cb.bebida_id = b.id WHERE cb.id = ? AND cb.usuario_id = ? AND cb.status = 'ativo'");
        $stmt->execute([$item_id, $usuario_id]);
        $item = $stmt->fetch();
        
        if (!$item) {
            echo json_encode(['success' => false, 'message' => 'Item não encontrado no carrinho']);
            return;
        }
        
        // Verificar estoque
        $stmt = $pdo->prepare("SELECT estoque FROM bebidas WHERE id = ? AND estoque >= ?");
        $stmt->execute([$item['bebida_id'], $quantidade]);
        if ($stmt->rowCount() === 0) {
            echo json_encode(['success' => false, 'message' => 'Estoque insuficiente']);
            return;
        }
        
        // Atualizar quantidade
        $stmt = $pdo->prepare("UPDATE carrinho_bebidas SET quantidade = ?, data_atualizado = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$quantidade, $item_id]);
        
        // Registrar no histórico
        $preco_total = $item['preco'] * $quantidade;
        $stmt = $pdo->prepare("INSERT INTO bebidas_selecao_historico (usuario_id, bebida_id, quantidade, preco_unitario, preco_total, acao, endereco_ip, user_agent) VALUES (?, ?, ?, ?, ?, 'atualizar', ?, ?)");
        $stmt->execute([$usuario_id, $item['bebida_id'], $quantidade, $item['preco'], $preco_total, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Quantidade atualizada',
            'quantity' => $quantidade,
            'item_price' => $item['preco'],
            'subtotal' => $preco_total
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro ao atualizar quantidade: ' . $e->getMessage()]);
    }
}

/**
 * Obter carrinho do usuário (nova versão)
 */
function obterCarrinho() {
    global $pdo;
    
    $usuario_id = $_SESSION['user_id'];
    
    try {
        // Obter itens do carrinho com informações completas
        $stmt = $pdo->prepare("
            SELECT 
                cb.id,
                cb.bebida_id,
                cb.quantidade,
                b.nome,
                b.descricao,
                b.preco,
                b.imagem_url,
                b.volume,
                bc.nome as categoria,
                (cb.quantidade * b.preco) as subtotal
            FROM carrinho_bebidas cb
            JOIN bebidas b ON cb.bebida_id = b.id
            JOIN bebidas_categorias bc ON b.categoria_id = bc.id
            WHERE cb.usuario_id = ? AND cb.status = 'ativo'
            ORDER BY cb.data_adicionado DESC
        ");
        $stmt->execute([$usuario_id]);
        $carrinho = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calcular total
        $total = array_sum(array_column($carrinho, 'subtotal'));
        
        echo json_encode([
            'success' => true, 
            'data' => $carrinho,
            'total' => $total,
            'total_formatted' => 'R$ ' . number_format($total, 2, ',', '.')
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro ao obter carrinho: ' . $e->getMessage()]);
    }
}