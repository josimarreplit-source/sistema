<?php
// Admin access control and permission management
require_once __DIR__ . '/../config/security.php';

class AdminAccess {
    private $pdo;
    private $userId;
    private $permissions;
    
    public function __construct($pdo, $userId) {
        $this->pdo = $pdo;
        $this->userId = $userId;
        $this->loadPermissions();
    }
    
    private function loadPermissions() {
        // Load admin permissions from database
        $stmt = $this->pdo->prepare("SELECT permissoes FROM usuarios WHERE id = ? AND tipo = 'admin'");
        $stmt->execute([$this->userId]);
        $user = $stmt->fetch();
        
        if ($user && $user['permissoes']) {
            $this->permissions = json_decode($user['permissoes'], true);
        } else {
            // Default admin permissions
            $this->permissions = [
                'dashboard' => true,
                'users' => true,
                'products' => true,
                'orders' => true,
                'motoboys' => true,
                'deliveries' => true,
                'birthday' => true,
                'reports' => true,
                'logs' => true,
                'settings' => true
            ];
        }
    }
    
    public function hasPermission($permission) {
        return isset($this->permissions[$permission]) && $this->permissions[$permission] === true;
    }
    
    public function checkPermission($permission) {
        if (!$this->hasPermission($permission)) {
            logSecurityEvent('PERMISSION_DENIED', "User {$this->userId} tried to access {$permission}");
            header('HTTP/1.1 403 Forbidden');
            echo json_encode(['erro' => 'Acesso negado. Você não tem permissão para acessar esta área.']);
            exit;
        }
    }
    
    public function logActivity($action, $details = '') {
        $stmt = $this->pdo->prepare("INSERT INTO admin_logs (admin_id, acao, detalhes, ip_address, user_agent, criado_em) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $this->userId,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT']
        ]);
    }
    
    public function getActivityLog($limit = 50) {
        $stmt = $this->pdo->prepare("SELECT * FROM admin_logs WHERE admin_id = ? ORDER BY criado_em DESC LIMIT ?");
        $stmt->execute([$this->userId, $limit]);
        return $stmt->fetchAll();
    }
    
    public function updatePermissions($permissions) {
        $stmt = $this->pdo->prepare("UPDATE usuarios SET permissoes = ? WHERE id = ? AND tipo = 'admin'");
        $stmt->execute([json_encode($permissions), $this->userId]);
        $this->permissions = $permissions;
        $this->logActivity('PERMISSIONS_UPDATED', 'Admin permissions updated');
    }
}

// Admin authentication check
function checkAdminAuth() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] !== 'admin') {
        header('Location: /login.php?error=admin_required');
        exit;
    }
    
    // Create admin access object
    global $adminAccess;
    $adminAccess = new AdminAccess($GLOBALS['pdo'], $_SESSION['user_id']);
    
    // Log admin activity
    $adminAccess->logActivity('ADMIN_ACCESS', 'Accessed admin area: ' . $_SERVER['REQUEST_URI']);
}

// Admin area protection
function protectAdminArea($requiredPermission = null) {
    checkAdminAuth();
    
    global $adminAccess;
    
    if ($requiredPermission) {
        $adminAccess->checkPermission($requiredPermission);
    }
    
    // Additional security checks
    if (!isset($_SESSION['admin_last_activity'])) {
        $_SESSION['admin_last_activity'] = time();
    }
    
    // Check for session timeout (30 minutes)
    if (time() - $_SESSION['admin_last_activity'] > 1800) {
        session_destroy();
        header('Location: /login.php?error=session_timeout');
        exit;
    }
    
    $_SESSION['admin_last_activity'] = time();
}

// Admin logout function
function adminLogout() {
    global $adminAccess;
    if (isset($adminAccess)) {
        $adminAccess->logActivity('ADMIN_LOGOUT', 'Admin logged out');
    }
    
    session_destroy();
    header('Location: /login.php?logout=success');
    exit;
}

// Admin password validation
function validateAdminPassword($password) {
    // Strong password requirements for admins
    if (strlen($password) < 8) {
        return ['valid' => false, 'message' => 'A senha deve ter pelo menos 8 caracteres'];
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        return ['valid' => false, 'message' => 'A senha deve conter pelo menos uma letra maiúscula'];
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        return ['valid' => false, 'message' => 'A senha deve conter pelo menos uma letra minúscula'];
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        return ['valid' => false, 'message' => 'A senha deve conter pelo menos um número'];
    }
    
    if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        return ['valid' => false, 'message' => 'A senha deve conter pelo menos um caractere especial'];
    }
    
    return ['valid' => true, 'message' => 'Senha válida'];
}

// Two-factor authentication for admins
function generateAdmin2FACode() {
    $code = random_int(100000, 999999);
    $_SESSION['admin_2fa_code'] = $code;
    $_SESSION['admin_2fa_expires'] = time() + 300; // 5 minutes
    return $code;
}

function verifyAdmin2FACode($code) {
    if (!isset($_SESSION['admin_2fa_code']) || !isset($_SESSION['admin_2fa_expires'])) {
        return false;
    }
    
    if (time() > $_SESSION['admin_2fa_expires']) {
        unset($_SESSION['admin_2fa_code']);
        unset($_SESSION['admin_2fa_expires']);
        return false;
    }
    
    $valid = hash_equals((string)$_SESSION['admin_2fa_code'], (string)$code);
    
    if ($valid) {
        unset($_SESSION['admin_2fa_code']);
        unset($_SESSION['admin_2fa_expires']);
        $_SESSION['admin_2fa_verified'] = true;
    }
    
    return $valid;
}

// Admin activity monitoring
function monitorAdminActivity() {
    global $adminAccess;
    
    if (!isset($_SESSION['admin_activity_count'])) {
        $_SESSION['admin_activity_count'] = 0;
        $_SESSION['admin_activity_start'] = time();
    }
    
    $_SESSION['admin_activity_count']++;
    
    // Check for suspicious activity patterns
    $timeDiff = time() - $_SESSION['admin_activity_start'];
    
    if ($timeDiff < 60 && $_SESSION['admin_activity_count'] > 20) {
        // Too many requests in short time
        logSecurityEvent('ADMIN_SUSPICIOUS_ACTIVITY', 'High activity rate detected');
        $adminAccess->logActivity('SUSPICIOUS_ACTIVITY_BLOCKED', 'Rate limit exceeded');
        
        session_destroy();
        header('Location: /login.php?error=suspicious_activity');
        exit;
    }
    
    // Reset counter every 5 minutes
    if ($timeDiff > 300) {
        $_SESSION['admin_activity_count'] = 0;
        $_SESSION['admin_activity_start'] = time();
    }
}