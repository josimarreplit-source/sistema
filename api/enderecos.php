<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Verificar autenticação
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado']);
    exit;
}

$usuario_id = $_SESSION['user_id'];
header('Content-Type: application/json');

try {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'list':
            listarEnderecos($pdo, $usuario_id);
            break;
            
        case 'add':
            adicionarEndereco($pdo, $usuario_id);
            break;
            
        case 'update':
            atualizarEndereco($pdo, $usuario_id);
            break;
            
        case 'delete':
            excluirEndereco($pdo, $usuario_id);
            break;
            
        case 'set_default':
            definirEnderecoPadrao($pdo, $usuario_id);
            break;
            
        case 'get':
            obterEndereco($pdo, $usuario_id);
            break;
        case 'taxa':
            obterTaxaPorBairro($pdo);
            break;
        case 'bairros':
            buscarBairros($pdo);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Ação inválida']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro interno: ' . $e->getMessage()]);
}

/**
 * Listar endereços do usuário
 */
function listarEnderecos($pdo, $usuario_id) {
    try {
        $stmt = $pdo->prepare("
            SELECT id, apelido, logradouro, numero, complemento, bairro, cidade, uf, cep, padrao, ativo
            FROM enderecos 
            WHERE usuario_id = ? AND ativo = 1
            ORDER BY padrao DESC, apelido ASC
        ");
        $stmt->execute([$usuario_id]);
        $enderecos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => $enderecos
        ]);
        
    } catch (PDOException $e) {
        throw new Exception('Erro ao listar endereços: ' . $e->getMessage());
    }
}

/**
 * Adicionar novo endereço
 */
function adicionarEndereco($pdo, $usuario_id) {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Validar dados obrigatórios
        $campos_obrigatorios = ['apelido', 'cep', 'logradouro', 'numero', 'bairro', 'cidade', 'uf'];
        foreach ($campos_obrigatorios as $campo) {
            if (empty($data[$campo])) {
                throw new Exception("Campo obrigatório: $campo");
            }
        }
        
        // Validar CEP
        if (!preg_match('/^\d{5}-?\d{3}$/', $data['cep'])) {
            throw new Exception('CEP inválido');
        }
        
        // Validar UF
        $ufs_validas = ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];
        if (!in_array(strtoupper($data['uf']), $ufs_validas)) {
            throw new Exception('UF inválida');
        }
        
        // Se for definir como padrão, remover padrão dos outros endereços
        if (!empty($data['padrao'])) {
            $stmt = $pdo->prepare("UPDATE enderecos SET padrao = 0 WHERE usuario_id = ?");
            $stmt->execute([$usuario_id]);
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO enderecos (
                usuario_id, apelido, cep, logradouro, numero, complemento, 
                bairro, cidade, uf, padrao
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $usuario_id,
            $data['apelido'],
            $data['cep'],
            $data['logradouro'],
            $data['numero'],
            $data['complemento'] ?? null,
            $data['bairro'],
            $data['cidade'],
            strtoupper($data['uf']),
            !empty($data['padrao']) ? 1 : 0
        ]);
        
        $endereco_id = $pdo->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'message' => 'Endereço adicionado com sucesso',
            'data' => ['id' => $endereco_id]
        ]);
        
    } catch (PDOException $e) {
        throw new Exception('Erro ao adicionar endereço: ' . $e->getMessage());
    }
}

/**
 * Atualizar endereço existente
 */
function atualizarEndereco($pdo, $usuario_id) {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['id'])) {
            throw new Exception('ID do endereço é obrigatório');
        }
        
        $endereco_id = $data['id'];
        
        // Verificar se o endereço pertence ao usuário
        $stmt = $pdo->prepare("SELECT id FROM enderecos WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$endereco_id, $usuario_id]);
        if ($stmt->rowCount() === 0) {
            throw new Exception('Endereço não encontrado ou não pertence ao usuário');
        }
        
        // Validar dados
        if (!empty($data['cep']) && !preg_match('/^\d{5}-?\d{3}$/', $data['cep'])) {
            throw new Exception('CEP inválido');
        }
        
        if (!empty($data['uf'])) {
            $ufs_validas = ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];
            if (!in_array(strtoupper($data['uf']), $ufs_validas)) {
                throw new Exception('UF inválida');
            }
        }
        
        // Se for definir como padrão, remover padrão dos outros endereços
        if (!empty($data['padrao'])) {
            $stmt = $pdo->prepare("UPDATE enderecos SET padrao = 0 WHERE usuario_id = ?");
            $stmt->execute([$usuario_id]);
        }
        
        // Construir query dinâmica
        $campos = [];
        $valores = [];
        
        $campos_permitidos = ['apelido', 'cep', 'logradouro', 'numero', 'complemento', 'bairro', 'cidade', 'uf', 'padrao'];
        foreach ($campos_permitidos as $campo) {
            if (isset($data[$campo])) {
                $campos[] = "$campo = ?";
                if ($campo === 'uf') {
                    $valores[] = strtoupper($data[$campo]);
                } else {
                    $valores[] = $data[$campo];
                }
            }
        }
        
        if (empty($campos)) {
            throw new Exception('Nenhum campo para atualizar');
        }
        
        $valores[] = $endereco_id;
        $valores[] = $usuario_id;
        
        $sql = "UPDATE enderecos SET " . implode(', ', $campos) . ", atualizado_em = CURRENT_TIMESTAMP WHERE id = ? AND usuario_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($valores);
        
        echo json_encode([
            'success' => true,
            'message' => 'Endereço atualizado com sucesso'
        ]);
        
    } catch (PDOException $e) {
        throw new Exception('Erro ao atualizar endereço: ' . $e->getMessage());
    }
}

/**
 * Excluir endereço (soft delete)
 */
function excluirEndereco($pdo, $usuario_id) {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['id'])) {
            throw new Exception('ID do endereço é obrigatório');
        }
        
        $endereco_id = $data['id'];
        
        // Verificar se o endereço pertence ao usuário
        $stmt = $pdo->prepare("SELECT id, padrao FROM enderecos WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$endereco_id, $usuario_id]);
        $endereco = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$endereco) {
            throw new Exception('Endereço não encontrado ou não pertence ao usuário');
        }
        
        // Verificar se é o único endereço do usuário
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM enderecos WHERE usuario_id = ? AND ativo = 1");
        $stmt->execute([$usuario_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['total'] <= 1) {
            throw new Exception('Não é possível excluir o único endereço cadastrado');
        }
        
        // Se for o endereço padrão, definir outro como padrão
        if ($endereco['padrao']) {
            $stmt = $pdo->prepare("
                UPDATE enderecos SET padrao = 1 
                WHERE usuario_id = ? AND id != ? AND ativo = 1 
                ORDER BY id ASC LIMIT 1
            ");
            $stmt->execute([$usuario_id, $endereco_id]);
        }
        
        // Soft delete
        $stmt = $pdo->prepare("UPDATE enderecos SET ativo = 0, padrao = 0 WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$endereco_id, $usuario_id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Endereço excluído com sucesso'
        ]);
        
    } catch (PDOException $e) {
        throw new Exception('Erro ao excluir endereço: ' . $e->getMessage());
    }
}

/**
 * Definir endereço como padrão
 */
function definirEnderecoPadrao($pdo, $usuario_id) {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['id'])) {
            throw new Exception('ID do endereço é obrigatório');
        }
        
        $endereco_id = $data['id'];
        
        // Verificar se o endereço pertence ao usuário
        $stmt = $pdo->prepare("SELECT id FROM enderecos WHERE id = ? AND usuario_id = ? AND ativo = 1");
        $stmt->execute([$endereco_id, $usuario_id]);
        if ($stmt->rowCount() === 0) {
            throw new Exception('Endereço não encontrado ou não pertence ao usuário');
        }
        
        // Remover padrão de todos os endereços do usuário
        $stmt = $pdo->prepare("UPDATE enderecos SET padrao = 0 WHERE usuario_id = ?");
        $stmt->execute([$usuario_id]);
        
        // Definir novo endereço padrão
        $stmt = $pdo->prepare("UPDATE enderecos SET padrao = 1 WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$endereco_id, $usuario_id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Endereço definido como padrão'
        ]);
        
    } catch (PDOException $e) {
        throw new Exception('Erro ao definir endereço padrão: ' . $e->getMessage());
    }
}

/**
 * Obter dados de um endereço específico
 */
function obterEndereco($pdo, $usuario_id) {
    try {
        $endereco_id = $_GET['id'] ?? '';
        
        if (empty($endereco_id)) {
            throw new Exception('ID do endereço é obrigatório');
        }
        
        $stmt = $pdo->prepare("
            SELECT id, apelido, logradouro, numero, complemento, bairro, cidade, uf, cep, padrao, ativo
            FROM enderecos 
            WHERE id = ? AND usuario_id = ? AND ativo = 1
        ");
        $stmt->execute([$endereco_id, $usuario_id]);
        $endereco = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$endereco) {
            throw new Exception('Endereço não encontrado');
        }
        
        echo json_encode([
            'success' => true,
            'data' => $endereco
        ]);
        
    } catch (PDOException $e) {
        throw new Exception('Erro ao obter endereço: ' . $e->getMessage());
    }
}

function obterTaxaPorBairro($pdo) {
    try {
        $bairro = trim($_GET['bairro'] ?? '');
        if ($bairro === '') {
            echo json_encode(['success' => true, 'taxa' => 1.00]);
            return;
        }
        $stmt = $pdo->prepare("SELECT taxa_entrega FROM bairros WHERE cidade = 'Guarapari' AND uf = 'ES' AND ativo = 1 AND LOWER(nome) = LOWER(?) LIMIT 1");
        $stmt->execute([$bairro]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $taxa = $row ? (float)$row['taxa_entrega'] : 1.00;
        echo json_encode(['success' => true, 'taxa' => $taxa]);
    } catch (PDOException $e) {
        echo json_encode(['success' => true, 'taxa' => 1.00]);
    }
}

function buscarBairros($pdo) {
    try {
        $q = trim($_GET['q'] ?? '');
        $limit = 8;
        if ($q === '') {
            $stmt = $pdo->prepare("SELECT nome FROM bairros WHERE cidade = 'Guarapari' AND uf = 'ES' AND ativo = 1 ORDER BY nome ASC LIMIT $limit");
            $stmt->execute();
        } else {
            $stmt = $pdo->prepare("SELECT nome FROM bairros WHERE cidade = 'Guarapari' AND uf = 'ES' AND ativo = 1 AND nome LIKE ? ORDER BY nome ASC LIMIT $limit");
            $stmt->execute([$q.'%']);
        }
        $nomes = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo json_encode(['success' => true, 'data' => $nomes]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'data' => []]);
    }
}
?>