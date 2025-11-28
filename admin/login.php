<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/../api/controllers/AuthController.php';
require_once __DIR__ . '/includes/totp.php';
$db = new Database();
$auth = new AuthController($db);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $step = isset($_POST['step']) ? $_POST['step'] : 'password';
    if ($step === 'password') {
        $phone = isset($_POST['phone']) ? $_POST['phone'] : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $res = $auth->login($phone, $password);
        if ($res['ok'] && isset($res['user'])) {
            $pdo = $db->pdo();
            $stmt = $pdo->prepare('SELECT id, tipo FROM usuarios WHERE id = ?');
            $stmt->execute([$res['user']['id']]);
            $u = $stmt->fetch();
            if ($u && $u['tipo'] === 'admin') {
                $_SESSION['pending_admin_user_id'] = (int)$u['id'];
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
            } else { $error = 'Acesso restrito a administradores.'; }
        } else { $error = 'Credenciais inválidas.'; }
    } elseif ($step === 'totp') {
        $code = isset($_POST['code']) ? $_POST['code'] : '';
        $secret = getenv('ADMIN_TOTP_SECRET') ?: '';
        if (!empty($_SESSION['pending_admin_user_id']) && $secret && totp_verify($secret, $code)) {
            $_SESSION['admin_user_id'] = (int)$_SESSION['pending_admin_user_id'];
            unset($_SESSION['pending_admin_user_id']);
            header('Location: /admin/index.php');
            exit;
        } else { $error = 'Código de verificação inválido.'; }
    }
}
?><!doctype html><html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Painel Administrativo</title><link rel="stylesheet" href="/assets/css/style.css"></head><body><div class="app-container"><section class="login-section"><div class="login-card"><h2>Admin</h2><?php if($error){ echo '<div class="error-banner">'.$error.'</div>'; } if(empty($_SESSION['pending_admin_user_id'])){ echo '<form method="post"><input type="hidden" name="step" value="password"><div class="form-group"><label>Telefone</label><input name="phone" required></div><div class="form-group"><label>Senha</label><input type="password" name="password" required></div><button class="btn-primary" type="submit">Entrar</button></form>'; } else { echo '<form method="post"><input type="hidden" name="step" value="totp"><div class="form-group"><label>Código 2FA</label><input name="code" required></div><button class="btn-primary" type="submit">Verificar</button></form>'; } ?></div></section></div></body></html>