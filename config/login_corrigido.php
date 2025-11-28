<?php
require_once __DIR__ . '/../api/bootstrap.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$db = new Database();
$controller = new AuthController($db);
require_fields(['phone','password']);

try {
    $ip = client_ip();
    if (block_ip_check($ip)) { json_response(['ok'=>false,'msg'=>'IP temporariamente bloqueado'], 429); }
    $limited = rate_limit_check('login', $ip, 5, 60);
    if ($limited) { api_log('login_ratelimited', ['ip'=>$ip,'phone'=>input('phone')]); json_response(['ok'=>false,'msg'=>'Muitas tentativas. Aguarde um minuto.'], 429); }

    $phone = input('phone');
    $password = input('password');
    $result = $controller->login($phone, $password);
    if ($result['ok']) {
        $_SESSION['user_id'] = $result['user']['id'];
        $_SESSION['user_tipo'] = $result['user']['tipo'] ?? 'cliente';
        api_log('login_success', ['ip'=>$ip,'phone'=>$phone]);
        $redirect = ($_SESSION['user_tipo'] === 'admin') ? '/admin/index.php' : '/cardapio/';
        json_response(['ok'=>true,'user'=>$result['user'],'redirect'=>$redirect], 200);
    } else {
        api_log('login_failed', ['ip'=>$ip,'phone'=>$phone,'msg'=>$result['msg'] ?? '']);
        json_response($result, 401);
    }
} catch (Throwable $e) {
    api_log('login_error', $e->getMessage());
    json_response(['ok' => false, 'msg' => 'Erro ao fazer login'], 500);
}