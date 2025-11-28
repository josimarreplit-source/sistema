<?php
require_once __DIR__ . '/../../admin/includes/security.php';
require_admin();

header('Content-Type: application/json');

try {
    $db = new Database();
    $pdo = $db->pdo();
    
    // Buscar localizações mais recentes dos motoboys ativos
    $stmt = $pdo->query('
        SELECT 
            m.id as motoboy_id,
            m.nome as motoboy_nome,
            m.ativo,
            m.disponivel,
            mr.latitude,
            mr.longitude,
            mr.velocidade,
            mr.bateria,
            mr.timestamp,
            CASE 
                WHEN m.ativo = 0 THEN "Inativo"
                WHEN m.disponivel = 1 THEN "Disponível"
                ELSE "Em Rota"
            END as status
        FROM motoboys m
        LEFT JOIN motoboy_rastreamento mr ON mr.motoboy_id = m.id
        AND mr.timestamp = (
            SELECT MAX(timestamp) 
            FROM motoboy_rastreamento 
            WHERE motoboy_id = m.id
        )
        WHERE m.ativo = 1
        ORDER BY m.nome
    ');
    
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Se não houver localização, usar coordenadas padrão de São Paulo
    foreach ($locations as &$location) {
        if (empty($location['latitude']) || empty($location['longitude'])) {
            $location['latitude'] = -23.5505;
            $location['longitude'] = -46.6333;
            $location['velocidade'] = 0;
            $location['bateria'] = 100;
            $location['timestamp'] = date('Y-m-d H:i:s');
        }
    }
    
    echo json_encode([
        'success' => true,
        'locations' => $locations,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar localizações: ' . $e->getMessage()
    ]);
}