<?php
// Customer access control and security
require_once __DIR__ . '/../config/security.php';

class CustomerAccess {
    private $pdo;
    private $userId;
    private $userData;
    
    public function __construct($pdo, $userId) {
        $this->pdo = $pdo;
        $this->userId = $userId;
        $this->loadUserData();
    }
    
    private function loadUserData() {
        $stmt = $this->pdo->prepare("SELECT * FROM usuarios WHERE id = ? AND tipo = 'cliente' AND ativo = 1");
        $stmt->execute([$this->userId]);
        $this->userData = $stmt->fetch();
        
        if (!$this->userData) {
            session_destroy();
            header('Location: /login.php?error=invalid_user');
            exit;
        }
    }
    
    public function getUserData() {
        return $this->userData;
    }
    
    public function checkBirthdayPromotion() {
        $stmt = $this->pdo->prepare("SELECT * FROM promocoes_aniversario pa JOIN aniversariantes a ON a.id = pa.aniversariante_id WHERE a.usuario_id = ? AND pa.ativo = 1 AND pa.valido_ate >= CURDATE()");
        $stmt->execute([$this->userId]);
        return $stmt->fetch();
    }
    
    public function getOrderHistory($limit = 10) {
        $stmt = $this->pdo->prepare("SELECT p.*, s.nome as status_nome FROM pedidos p JOIN status_pedido s ON s.id = p.status_id WHERE p.usuario_id = ? ORDER BY p.criado_em DESC LIMIT ?");
        $stmt->execute([$this->userId, $limit]);
        return $stmt->fetchAll();
    }
    
    public function getAddresses() {
        $stmt = $this->pdo->prepare("SELECT * FROM enderecos WHERE usuario_id = ? ORDER BY principal DESC, criado_em DESC");
        $stmt->execute([$this->userId]);
        return $stmt->fetchAll();
    }
    
    public function canPlaceOrder() {
        // Check if user has any restrictions
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM pedidos WHERE usuario_id = ? AND status_id = (SELECT id FROM status_pedido WHERE nome = 'Pendente')");
        $stmt->execute([$this->userId]);
        $pendingOrders = $stmt->fetchColumn();
        
        if ($pendingOrders > 0) {
            return ['can_order' => false, 'reason' => 'Você já tem um pedido pendente'];
        }
        
        return ['can_order' => true, 'reason' => ''];
    }
    
    public function logActivity($action, $details = '') {
        $stmt = $this->pdo->prepare("INSERT INTO customer_logs (usuario_id, acao, detalhes, ip_address, user_agent, criado_em) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $this->userId,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT']
        ]);
    }
    
    public function updateProfile($data) {
        // Sanitize and validate data
        $allowedFields = ['nome', 'telefone', 'email'];
        $updateData = [];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = sanitizeInput($data[$field]);
            }
        }
        
        if (empty($updateData)) {
            return ['success' => false, 'message' => 'Nenhum dado válido para atualizar'];
        }
        
        try {
            $setParts = [];
            foreach ($updateData as $field => $value) {
                $setParts[] = "$field = ?";
            }
            
            $sql = "UPDATE usuarios SET " . implode(', ', $setParts) . ", atualizado_em = NOW() WHERE id = ?";
            $params = array_merge(array_values($updateData), [$this->userId]);
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            $this->logActivity('PROFILE_UPDATED', 'Profile updated: ' . implode(', ', array_keys($updateData)));
            
            return ['success' => true, 'message' => 'Perfil atualizado com sucesso'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao atualizar perfil: ' . $e->getMessage()];
        }
    }
}

// Customer authentication check
function checkCustomerAuth() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] !== 'cliente') {
        header('Location: /login.php?error=customer_required');
        exit;
    }
    
    // Create customer access object
    global $customerAccess;
    $customerAccess = new CustomerAccess($GLOBALS['pdo'], $_SESSION['user_id']);
    
    // Log customer activity
    $customerAccess->logActivity('CUSTOMER_ACCESS', 'Accessed customer area: ' . $_SERVER['REQUEST_URI']);
}

// Customer area protection
function protectCustomerArea() {
    checkCustomerAuth();
    
    global $customerAccess;
    
    // Additional security checks
    if (!isset($_SESSION['customer_last_activity'])) {
        $_SESSION['customer_last_activity'] = time();
    }
    
    // Check for session timeout (30 minutes)
    if (time() - $_SESSION['customer_last_activity'] > 1800) {
        session_destroy();
        header('Location: /login.php?error=session_timeout');
        exit;
    }
    
    $_SESSION['customer_last_activity'] = time();
}

// Customer logout function
function customerLogout() {
    global $customerAccess;
    if (isset($customerAccess)) {
        $customerAccess->logActivity('CUSTOMER_LOGOUT', 'Customer logged out');
    }
    
    session_destroy();
    header('Location: /login.php?logout=success');
    exit;
}

// Customer registration validation
function validateCustomerRegistration($data) {
    $errors = [];
    
    // Name validation
    if (empty($data['nome']) || strlen($data['nome']) < 3) {
        $errors[] = 'Nome deve ter pelo menos 3 caracteres';
    }
    
    // Email validation
    if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email inválido';
    }
    
    // Phone validation (Brazilian format)
    if (empty($data['telefone']) || !preg_match('/^\(\d{2}\) \d{4,5}-\d{4}$/', $data['telefone'])) {
        $errors[] = 'Telefone inválido. Use o formato (XX) XXXXX-XXXX';
    }
    
    // CPF validation
    if (empty($data['cpf']) || !validarCPF($data['cpf'])) {
        $errors[] = 'CPF inválido';
    }
    
    // Password validation
    if (empty($data['senha']) || strlen($data['senha']) < 6) {
        $errors[] = 'Senha deve ter pelo menos 6 caracteres';
    }
    
    // Birthday validation (must be 18+)
    if (empty($data['data_nascimento'])) {
        $errors[] = 'Data de nascimento é obrigatória';
    } else {
        $birthDate = new DateTime($data['data_nascimento']);
        $today = new DateTime();
        $age = $today->diff($birthDate)->y;
        
        if ($age < 18) {
            $errors[] = 'Você deve ter pelo menos 18 anos';
        }
    }
    
    return $errors;
}

// CPF validation function
function validarCPF($cpf) {
    // Remove non-numeric characters
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    
    // Check if CPF has 11 digits
    if (strlen($cpf) != 11) {
        return false;
    }
    
    // Check for repeated digits (invalid CPF)
    if (preg_match('/(\d)\1{10}/', $cpf)) {
        return false;
    }
    
    // Validate check digits
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d) {
            return false;
        }
    }
    
    return true;
}

// Customer activity monitoring
function monitorCustomerActivity() {
    global $customerAccess;
    
    if (!isset($_SESSION['customer_activity_count'])) {
        $_SESSION['customer_activity_count'] = 0;
        $_SESSION['customer_activity_start'] = time();
    }
    
    $_SESSION['customer_activity_count']++;
    
    // Check for suspicious activity patterns
    $timeDiff = time() - $_SESSION['customer_activity_start'];
    
    if ($timeDiff < 60 && $_SESSION['customer_activity_count'] > 30) {
        // Too many requests in short time
        logSecurityEvent('CUSTOMER_SUSPICIOUS_ACTIVITY', 'High activity rate detected');
        $customerAccess->logActivity('SUSPICIOUS_ACTIVITY_BLOCKED', 'Rate limit exceeded');
        
        session_destroy();
        header('Location: /login.php?error=suspicious_activity');
        exit;
    }
    
    // Reset counter every 5 minutes
    if ($timeDiff > 300) {
        $_SESSION['customer_activity_count'] = 0;
        $_SESSION['customer_activity_start'] = time();
    }
}