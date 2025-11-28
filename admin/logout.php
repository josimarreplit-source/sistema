<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/includes/access_control.php';

// Verify admin session before logout
if (isset($_SESSION['user_id']) && isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'admin') {
    try {
        // Log admin logout activity
        $stmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, acao, detalhes, ip_address, user_agent, criado_em) VALUES (?, 'ADMIN_LOGOUT', 'Admin logged out from admin panel', ?, ?, NOW())");
        $stmt->execute([$_SESSION['user_id'], $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
    } catch (Exception $e) {
        error_log("Admin logout logging error: " . $e->getMessage());
    }
}

// Clear admin-specific session data
unset($_SESSION['admin_user_id']);
unset($_SESSION['admin_last_activity']);
unset($_SESSION['admin_activity_count']);
unset($_SESSION['admin_activity_start']);
unset($_SESSION['admin_2fa_verified']);

// Clear main session data
$_SESSION = array();

// Delete session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to admin login with success message
header("Location: /login.php?logout=admin_success");
exit;