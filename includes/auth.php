<?php
// Arquivo de autenticação e controle de acesso
// Define funções auxiliares para verificação de login e permissões

// Prevenir acesso direto
if (!defined('PIZZARIA_SYSTEM')) {
    define('PIZZARIA_SYSTEM', true);
}

/**
 * Verifica se o usuário está logado
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Requer que o usuário esteja logado
 * Redireciona para login se não estiver
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /index.html');
        exit;
    }
}

/**
 * Obtém o ID do usuário logado
 * @return int|null
 */
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Obtém o tipo do usuário logado
 * @return string
 */
function getUserType() {
    return $_SESSION['user_tipo'] ?? 'cliente';
}

/**
 * Verifica se o usuário é admin
 * @return bool
 */
function isAdmin() {
    return getUserType() === 'admin';
}

/**
 * Requer que o usuário seja admin
 * Redireciona se não for
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: /cardapio/');
        exit;
    }
}

/**
 * Obtém dados do usuário do banco de dados
 * @param PDO $pdo
 * @param int $userId
 * @return array|false
 */
function getUserData($pdo, $userId) {
    try {
        $stmt = $pdo->prepare('SELECT id, nome, telefone, tipo, ativo FROM usuarios WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Erro ao buscar dados do usuário: ' . $e->getMessage());
        return false;
    }
}

/**
 * Valida a sessão do usuário
 * @param PDO $pdo
 * @return bool
 */
function validateSession($pdo) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $userData = getUserData($pdo, getUserId());
    
    if (!$userData || !$userData['ativo']) {
        session_destroy();
        return false;
    }
    
    return true;
}

/**
 * Sanitiza dados de entrada
 * @param mixed $data
 * @return mixed
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Redireciona para uma URL
 * @param string $url
 */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// Verificar login automaticamente se não estiver em página de login
$current_page = basename($_SERVER['PHP_SELF']);
$public_pages = ['login.php', 'register.php', 'index.html', 'index.php'];

if (!in_array($current_page, $public_pages)) {
    requireLogin();
}
