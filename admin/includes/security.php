<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') { header('Strict-Transport-Security: max-age=31536000; includeSubDomains'); }
require_once __DIR__ . '/../../api/Database.php';
function admin_logged_in() { return isset($_SESSION['admin_user_id']); }
function require_admin() { if (!admin_logged_in()) { header('Location: /admin/login.php'); exit; } }
function csrf_token() { if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); } return $_SESSION['csrf']; }
function verify_csrf($t) { return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t); }
function log_admin_action($db, $userId, $action, $details) { try { $pdo = $db->pdo(); $stmt = $pdo->prepare('INSERT INTO admin_logs (usuario_id, acao, detalhes) VALUES (?, ?, ?)'); $stmt->execute([$userId, $action, $details]); } catch (Throwable $e) { $line = date('c').'|'.$userId.'|'.$action.'|'.$details."\n"; @file_put_contents(__DIR__.'/../logs/activity.log', $line, FILE_APPEND); } }