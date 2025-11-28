<?php
require_once __DIR__ . '/../api/bootstrap.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$db = new Database();
$controller = new AuthController($db);

try {
    $cep = input('cep');
    $cepDigits = normalize_cep($cep);
    if ($cep && strlen($cepDigits) !== 8) {
        json_response(['ok' => false, 'msg' => 'CEP inválido: use 00000-000'], 400);
    }

    $street = input('street');
    $neighborhood = input('neighborhood');
    $city = input('city');
    $state = input('state');

    if ($cepDigits && (!$street || !$neighborhood || !$city || !$state)) {
        $via = viacep_lookup($cepDigits);
        if ($via) {
            if (!$street) $street = $via['logradouro'];
            if (!$neighborhood) $neighborhood = $via['bairro'];
            if (!$city) $city = $via['cidade'];
            if (!$state) $state = $via['estado'];
        }
    }

    $data = [
        'user_id' => input('user_id'),
        'name' => input('name'),
        'phone' => input('phone'),
        'street' => $street,
        'number' => input('number'),
        'neighborhood' => $neighborhood,
        'cep' => $cep,
        'city' => $city,
        'state' => $state,
        'reference' => input('reference'),
        'password' => input('password')
    ];

    $result = $controller->updateProfile($data);
    json_response($result, $result['ok'] ? 200 : 400);
} catch (Throwable $e) {
    api_log('update_profile_error', $e->getMessage());
    json_response(['ok' => false, 'msg' => 'Erro ao atualizar perfil'], 500);
}