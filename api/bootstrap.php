<?php
header('Content-Type: application/json; charset=utf-8');
// CORS restrito por origem permitida
$allowedOrigin = getenv('ALLOWED_ORIGIN') ?: '';
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
if ($allowedOrigin && $origin === $allowedOrigin) {
    header('Access-Control-Allow-Origin: ' . $allowedOrigin);
} else {
    // fallback: permitir apenas mesma origem
    header('Access-Control-Allow-Origin: ' . (isset($_SERVER['HTTP_HOST']) ? (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] : ''));
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
// HSTS apenas quando HTTPS
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { echo json_encode(['ok' => true]); exit; }

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/controllers/AuthController.php';

function json_response($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function input($key) {
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : null;
}

function sanitize_phone($value) {
    return preg_replace('/\D+/', '', (string)$value);
}

function require_fields($fields) {
    foreach ($fields as $k) { if (!input($k)) { json_response(['ok' => false, 'msg' => 'Campo obrigatório: '.$k], 400); } }
}

function normalize_cep($cep) { return preg_replace('/\D+/', '', (string)$cep); }

function viacep_lookup($cepDigits) {
    if (!$cepDigits || strlen($cepDigits) !== 8) return null;
    $url = 'https://viacep.com.br/ws/' . $cepDigits . '/json/';
    try {
        $ctx = stream_context_create(['http' => ['timeout' => 3]]);
        $resp = @file_get_contents($url, false, $ctx);
        if (!$resp) return null;
        $data = json_decode($resp, true);
        if (!$data || isset($data['erro'])) return null;
        return [
            'logradouro' => $data['logradouro'] ?? '',
            'bairro' => $data['bairro'] ?? '',
            'cidade' => $data['localidade'] ?? '',
            'estado' => $data['uf'] ?? ''
        ];
    } catch (Throwable $e) { return null; }
}

function api_log($action, $details) {
    $dir = __DIR__ . '/../logs';
    if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
    $filename = $dir . '/api_' . date('Ymd') . '.log';
    $line = date('c') . '|' . $action . '|' . (is_string($details) ? $details : json_encode($details)) . "\n";
    @file_put_contents($filename, $line, FILE_APPEND);
}

function client_ip() {
    $keys = ['HTTP_CF_CONNECTING_IP','HTTP_X_FORWARDED_FOR','HTTP_X_REAL_IP','REMOTE_ADDR'];
    foreach ($keys as $k) { if (!empty($_SERVER[$k])) { $ip = $_SERVER[$k]; break; } }
    return isset($ip) ? explode(',', $ip)[0] : '0.0.0.0';
}

function rate_limit_check($action, $key, $limit, $windowSeconds) {
    $dir = __DIR__ . '/../logs/ratelimit';
    if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
    $file = $dir . '/' . preg_replace('/[^a-zA-Z0-9_-]/','_', $action . '_' . $key) . '.json';
    $now = time();
    $events = [];
    if (file_exists($file)) {
        $raw = @file_get_contents($file);
        $events = $raw ? json_decode($raw, true) : [];
    }
    $events = array_values(array_filter($events, function($ts) use ($now, $windowSeconds) { return ($now - (int)$ts) <= $windowSeconds; }));
    if (count($events) >= $limit) { return true; }
    $events[] = $now;
    @file_put_contents($file, json_encode($events));
    return false;
}

function block_ip_check($ip) {
    $file = __DIR__ . '/../logs/blocked_ips.json';
    $now = time();
    $list = file_exists($file) ? (json_decode(@file_get_contents($file), true) ?: []) : [];
    foreach ($list as $item) {
        if (($item['ip'] ?? '') === $ip && ($item['until'] ?? 0) > $now) { return true; }
    }
    return false;
}

function block_ip_add($ip, $minutes = 10) {
    $file = __DIR__ . '/../logs/blocked_ips.json';
    $now = time();
    $list = file_exists($file) ? (json_decode(@file_get_contents($file), true) ?: []) : [];
    $list = array_values(array_filter($list, function($i) use ($now){ return ($i['until'] ?? 0) > $now; }));
    $list[] = ['ip' => $ip, 'until' => $now + ($minutes * 60)];
    @file_put_contents($file, json_encode($list));
}