<?php
require_once __DIR__ . '/../api/bootstrap.php';
$db = new Database();
$controller = new AuthController($db);
require_fields(['phone','name']);
$result = $controller->resetRequest(input('phone'), input('name'));
json_response($result, $result['ok'] ? 200 : 400);