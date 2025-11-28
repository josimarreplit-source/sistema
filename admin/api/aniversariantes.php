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
        listarAniversariantes();
        break;
    case 'aprovar':
        aprovarAniversariante();
        break;
    case 'rejeitar':
        rejeitarAniversariante();
        break;
    case 'upload_documento':
        uploadDocumento();
        break;
    default:
        echo json_encode(['erro' => 'Ação inválida']);
}

function listarAniversariantes() {
    global $pdo;
    
    $status = $_GET['status'] ?? 'pendente';
    
    $sql = "SELECT a.*, u.nome as usuario_nome, u.email as usuario_email, u.telefone as usuario_telefone, 
            DATE_FORMAT(u.data_nascimento, '%d/%m/%Y') as data_nascimento_formatada
            FROM aniversariantes a 
            JOIN usuarios u ON u.id = a.usuario_id 
            WHERE 1=1";
    
    if ($status === 'pendente') {
        $sql .= " AND a.verificado = 0 AND a.ativo = 1";
    } elseif ($status === 'aprovados') {
        $sql .= " AND a.verificado = 1 AND a.ativo = 1";
    } elseif ($status === 'rejeitados') {
        $sql .= " AND a.verificado = -1 AND a.ativo = 1";
    }
    
    $sql .= " ORDER BY a.criado_em DESC";
    
    $stmt = $pdo->query($sql);
    $aniversariantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['sucesso' => true, 'aniversariantes' => $aniversariantes]);
}

function aprovarAniversariante() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    
    if (!$id) {
        echo json_encode(['erro' => 'ID inválido']);
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Atualizar status do aniversariante
        $stmt = $pdo->prepare("UPDATE aniversariantes SET verificado = 1, verificado_por = ?, verificado_em = NOW() WHERE id = ?");
        $stmt->execute([$_SESSION['user_id'], $id]);
        
        // Criar promoção de aniversário
        $stmt = $pdo->prepare("INSERT INTO promocoes_aniversario (aniversariante_id, desconto_percentual, valido_ate, ativo) VALUES (?, 15, DATE_ADD(CURDATE(), INTERVAL 30 DAY), 1)");
        $stmt->execute([$id]);
        
        // Buscar dados do usuário para notificação
        $stmt = $pdo->prepare("SELECT u.nome, u.email FROM usuarios u JOIN aniversariantes a ON a.usuario_id = u.id WHERE a.id = ?");
        $stmt->execute([$id]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $pdo->commit();
        
        echo json_encode(['sucesso' => true, 'mensagem' => 'Aniversariante aprovado com sucesso']);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['erro' => 'Erro ao aprovar aniversariante: ' . $e->getMessage()]);
    }
}

function rejeitarAniversariante() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    $motivo = $data['motivo'] ?? '';
    
    if (!$id) {
        echo json_encode(['erro' => 'ID inválido']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE aniversariantes SET verificado = -1, verificado_por = ?, verificado_em = NOW(), motivo_rejeicao = ? WHERE id = ?");
        $stmt->execute([$_SESSION['user_id'], $motivo, $id]);
        
        echo json_encode(['sucesso' => true, 'mensagem' => 'Aniversariante rejeitado com sucesso']);
        
    } catch (Exception $e) {
        echo json_encode(['erro' => 'Erro ao rejeitar aniversariante: ' . $e->getMessage()]);
    }
}

function uploadDocumento() {
    global $pdo;
    
    $aniversariante_id = $_POST['aniversariante_id'] ?? 0;
    $tipo = $_POST['tipo'] ?? '';
    
    if (!$aniversariante_id || !in_array($tipo, ['documento', 'cnh'])) {
        echo json_encode(['erro' => 'Dados inválidos']);
        return;
    }
    
    if (!isset($_FILES['arquivo'])) {
        echo json_encode(['erro' => 'Nenhum arquivo enviado']);
        return;
    }
    
    $upload_dir = __DIR__.'/../../uploads/documentos/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $arquivo = $_FILES['arquivo'];
    $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
    $nome_arquivo = 'aniversariante_'.$aniversariante_id.'_'.$tipo.'_'.time().'.'.$extensao;
    $caminho = $upload_dir.$nome_arquivo;
    
    if (!in_array($extensao, ['jpg', 'jpeg', 'png', 'pdf'])) {
        echo json_encode(['erro' => 'Formato de arquivo inválido. Use JPG, PNG ou PDF']);
        return;
    }
    
    if ($arquivo['size'] > 5 * 1024 * 1024) { // 5MB
        echo json_encode(['erro' => 'Arquivo muito grande. Máximo 5MB']);
        return;
    }
    
    if (move_uploaded_file($arquivo['tmp_name'], $caminho)) {
        try {
            $campo = $tipo === 'documento' ? 'foto_documento' : 'foto_cnh';
            $stmt = $pdo->prepare("UPDATE aniversariantes SET $campo = ? WHERE id = ?");
            $stmt->execute([$nome_arquivo, $aniversariante_id]);
            
            echo json_encode(['sucesso' => true, 'mensagem' => 'Documento enviado com sucesso', 'arquivo' => $nome_arquivo]);
            
        } catch (Exception $e) {
            unlink($caminho);
            echo json_encode(['erro' => 'Erro ao salvar documento: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['erro' => 'Erro ao fazer upload do arquivo']);
    }
}