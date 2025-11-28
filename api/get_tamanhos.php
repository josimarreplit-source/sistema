<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';

$response = [
    'success' => false,
    'data' => [],
    'message' => ''
];

try {
    $database = new Database();
    
    $query = "SELECT 
                id,
                nome,
                descricao as fatias,
                icone,
                preco_pequena as preco_pequeno,
                preco_media as preco_medio,
                preco_grande as preco_grande,
                ativo,
                ordem
              FROM tamanhos_pizza 
              WHERE ativo = 1 
              ORDER BY ordem ASC";
    
    $tamanhos = $database->fetchAll($query);
    
    // Converter tipos para o formato esperado pelo JavaScript
    $tamanhosFormatados = array_map(function($row) {
        return [
            'id' => (int)$row['id'],
            'nome' => $row['nome'],
            'fatias' => $row['fatias'],
            'icone' => $row['icone'],
            'preco_pequeno' => (float)$row['preco_pequeno'],
            'preco_medio' => (float)$row['preco_medio'],
            'preco_grande' => (float)$row['preco_grande'],
            'ativo' => (bool)$row['ativo'],
            'ordem' => (int)$row['ordem']
        ];
    }, $tamanhos);
    
    $response['success'] = true;
    $response['data'] = $tamanhosFormatados;
    
} catch (PDOException $e) {
    $response['message'] = 'Erro ao buscar tamanhos: ' . $e->getMessage();
    http_response_code(500);
} catch (Exception $e) {
    $response['message'] = 'Erro: ' . $e->getMessage();
    http_response_code(500);
}

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
