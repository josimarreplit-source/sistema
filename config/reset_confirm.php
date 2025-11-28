<?php
require_once __DIR__ . '/../api/bootstrap.php';
$db = new Database();
$controller = new AuthController($db);
require_fields(['token','newPassword','confirmPassword']);
$result = $controller->resetConfirm(input('token'), input('newPassword'), input('confirmPassword'));
json_response($result, $result['ok'] ? 200 : 400);