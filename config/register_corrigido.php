<?php
require_once __DIR__ . '/../api/bootstrap.php';
$viaStreet = input('street');
$viaNeighborhood = input('neighborhood');
$viaCity = input('city');
$viaState = input('state');
$db = new Database();
$controller = new AuthController($db);
try {
    $cep = input('cep');
    $cepDigits = normalize_cep($cep);
    if ($cep && strlen($cepDigits) !== 8) {
        json_response(['ok' => false, 'msg' => 'CEP inválido: use 00000-000'], 400);
    }
    if ($cepDigits && (!$viaStreet || !$viaNeighborhood || !$viaCity || !$viaState)) {
        $via = viacep_lookup($cepDigits);
        if ($via) {
            if (!$viaStreet) $viaStreet = $via['logradouro'];
            if (!$viaNeighborhood) $viaNeighborhood = $via['bairro'];
            if (!$viaCity) $viaCity = $via['cidade'];
            if (!$viaState) $viaState = $via['estado'];
        }
    }
    $data = [
        'name' => input('name'),
        'phone' => input('phone'),
        'street' => $viaStreet,
        'number' => input('number'),
        'neighborhood' => $viaNeighborhood,
        'cep' => $cep,
        'city' => $viaCity,
        'state' => $viaState,
        'reference' => input('reference'),
        'password' => input('password'),
    ];
    $result = $controller->register($data);
    json_response($result, $result['ok'] ? 200 : 400);
} catch (Throwable $e) {
    api_log('register_error', $e->getMessage());
    json_response(['ok' => false, 'msg' => 'Erro ao cadastrar'], 500);
}