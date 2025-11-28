<?php
/**
 * GET /config/cep_lookup.php?cep=XXXXX-XXX
 * Retorna JSON: { ok: true, cep: '00000-000', street, neighborhood, city, state }
 * Erros: { ok: false, msg }, códigos HTTP: 400 (inválido), 404 (não encontrado), 500 (erro)
 */
require_once __DIR__ . '/../api/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $cep = isset($_GET['cep']) ? $_GET['cep'] : '';
    $cepDigits = normalize_cep($cep);
    if (!$cepDigits || strlen($cepDigits) !== 8) {
        json_response(['ok' => false, 'msg' => 'CEP inválido: use 00000-000'], 400);
    }
    $via = viacep_lookup($cepDigits);
    if (!$via) { json_response(['ok' => false, 'msg' => 'CEP não encontrado'], 404); }
    json_response([
        'ok' => true,
        'cep' => substr($cepDigits,0,5) . '-' . substr($cepDigits,5),
        'street' => $via['logradouro'],
        'neighborhood' => $via['bairro'],
        'city' => $via['cidade'],
        'state' => $via['estado']
    ], 200);
} catch (Throwable $e) {
    api_log('cep_lookup_error', $e->getMessage());
    json_response(['ok' => false, 'msg' => 'Erro interno ao consultar CEP'], 500);
}