<?php
// Security middleware for admin access control
function requireAdmin() {
    if (!isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] !== 'admin') {
        header('HTTP/1.1 403 Forbidden');
        header('Location: /login.php?error=admin_required');
        exit;
    }
}

function requireCustomer() {
    if (!isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] !== 'cliente') {
        header('HTTP/1.1 403 Forbidden');
        header('Location: /login.php?error=customer_required');
        exit;
    }
}

function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        header('HTTP/1.1 401 Unauthorized');
        header('Location: /login.php?error=auth_required');
        exit;
    }
}

function checkSessionSecurity() {
    // Prevent session fixation
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } elseif (time() - $_SESSION['created'] > 1800) {
        // Regenerate session ID every 30 minutes
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
    
    // Check for session hijacking
    if (isset($_SESSION['user_agent'])) {
        if ($_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
            session_destroy();
            header('Location: /login.php?error=session_invalid');
            exit;
        }
    } else {
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
    }
    
    // Check for IP changes (optional, can be problematic with mobile networks)
    if (isset($_SESSION['ip_address'])) {
        if ($_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
            session_destroy();
            header('Location: /login.php?error=session_invalid');
            exit;
        }
    } else {
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
    }
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function validateCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        header('HTTP/1.1 403 Forbidden');
        echo json_encode(['erro' => 'Token CSRF inválido']);
        exit;
    }
}

function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function rateLimitCheck($identifier, $maxAttempts = 5, $timeWindow = 3600) {
    $key = 'rate_limit_' . $identifier;
    $attempts = isset($_SESSION[$key]) ? $_SESSION[$key] : 0;
    $lastAttempt = isset($_SESSION[$key . '_time']) ? $_SESSION[$key . '_time'] : 0;
    
    $currentTime = time();
    
    // Reset counter if time window has passed
    if ($currentTime - $lastAttempt > $timeWindow) {
        $attempts = 0;
    }
    
    if ($attempts >= $maxAttempts) {
        header('HTTP/1.1 429 Too Many Requests');
        echo json_encode(['erro' => 'Muitas tentativas. Tente novamente mais tarde.']);
        exit;
    }
    
    $_SESSION[$key] = $attempts + 1;
    $_SESSION[$key . '_time'] = $currentTime;
}

function logSecurityEvent($event, $details = '') {
    $logFile = __DIR__ . '/../logs/security.log';
    $timestamp = date('Y-m-d H:i:s');
    $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'anonymous';
    $ip = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    
    $logEntry = "[$timestamp] User: $userId | IP: $ip | Event: $event | Details: $details | UA: $userAgent\n";
    
    // Create logs directory if it doesn't exist
    $logDir = dirname($logFile);
    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

function checkAdminPermissions($requiredPermission = null) {
    requireAdmin();
    
    // Additional permission checks can be implemented here
    if ($requiredPermission) {
        // Check if admin has specific permission
        // This would typically query a permissions table
        return true;
    }
    
    return true;
}

function blockSuspiciousActivity() {
    $suspiciousPatterns = [
        '/<script.*?>.*?<\/script>/i', // Script injection
        '/javascript:/i', // JavaScript protocol
        '/on\w+\s*=/i', // Event handlers
        '/\.\.\//', // Directory traversal
        '/union.*select/i', // SQL injection
        '/drop.*table/i', // SQL injection
        '/insert.*into/i', // SQL injection
        '/delete.*from/i', // SQL injection
    ];
    
    $userInput = implode(' ', $_GET) . ' ' . implode(' ', $_POST) . ' ' . implode(' ', $_COOKIE);
    
    foreach ($suspiciousPatterns as $pattern) {
        if (preg_match($pattern, $userInput)) {
            logSecurityEvent('BLOCKED_SUSPICIOUS_ACTIVITY', 'Pattern: ' . $pattern);
            header('HTTP/1.1 403 Forbidden');
            echo json_encode(['erro' => 'Atividade suspeita detectada']);
            exit;
        }
    }
}

// Initialize security checks
checkSessionSecurity();
blockSuspiciousActivity();