<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/../api/controllers/AuthController.php';
require_admin();
$db = new Database();
$pdo = $db->pdo();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(403); exit; }
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $auth = new AuthController($db);
        $data = [
            'name'=>$_POST['name']??'',
            'phone'=>$_POST['phone']??'',
            'street'=>$_POST['street']??'',
            'number'=>$_POST['number']??'',
            'neighborhood'=>$_POST['neighborhood']??'',
            'cep'=>$_POST['cep']??'',
            'reference'=>$_POST['reference']??'',
            'password'=>$_POST['password']??''
        ];
        $res = $auth->register($data);
        if ($res['ok']) { $msg = 'Usuário criado.'; log_admin_action($db, $_SESSION['admin_user_id'], 'create_user', json_encode($data)); }
        else { $msg = $res['msg'] ?? 'Erro.'; }
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = $_POST['name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $tipo = $_POST['tipo'] ?? '';
        $stmt = $pdo->prepare('UPDATE usuarios SET nome = ?, telefone = ?, tipo = ? WHERE id = ?');
        $stmt->execute([$name, preg_replace('/\D+/','',$phone), $tipo, $id]);
        $msg = 'Usuário atualizado.'; log_admin_action($db, $_SESSION['admin_user_id'], 'update_user', json_encode(['id'=>$id]));
    } elseif ($action === 'deactivate') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE usuarios SET ativo = 0 WHERE id = ?');
        $stmt->execute([$id]);
        $msg = 'Usuário desativado.'; log_admin_action($db, $_SESSION['admin_user_id'], 'deactivate_user', json_encode(['id'=>$id]));
    }
}
$q = $_GET['q'] ?? '';
if ($q) { $stmt = $pdo->prepare('SELECT id,nome,telefone,tipo,ativo FROM usuarios WHERE nome LIKE ? OR telefone LIKE ? ORDER BY id DESC LIMIT 100'); $stmt->execute(['%'.$q.'%','%'.$q.'%']); $users = $stmt->fetchAll(); }
else { $users = $pdo->query('SELECT id,nome,telefone,tipo,ativo FROM usuarios ORDER BY id DESC LIMIT 100')->fetchAll(); }
?><!doctype html><html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Usuários</title><link rel="stylesheet" href="/assets/css/style.css"></head><body><div class="app-container"><header class="app-header"><div class="logo">Usuários</div><nav><a href="/admin/index.php">Início</a></nav></header><main class="dashboard-section"><div class="toolbar"><form method="get"><input name="q" placeholder="Buscar" value="<?php echo htmlspecialchars($q); ?>"><button class="btn-primary" type="submit">Buscar</button></form></div><div><?php if($msg) echo '<div class="success-banner">'.$msg.'</div>'; ?></div><section class="form-section"><h3>Novo Usuário</h3><form method="post"><input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>"><input type="hidden" name="action" value="create"><div class="grid-2"><div class="form-group"><label>Nome</label><input name="name" required></div><div class="form-group"><label>Telefone</label><input name="phone" required></div><div class="form-group"><label>Rua</label><input name="street"></div><div class="form-group"><label>Número</label><input name="number"></div><div class="form-group"><label>Bairro</label><input name="neighborhood"></div><div class="form-group"><label>CEP</label><input name="cep"></div><div class="form-group"><label>Referência</label><input name="reference"></div><div class="form-group"><label>Senha</label><input type="password" name="password" required></div></div><button class="btn-primary" type="submit">Criar</button></form></section><div class="cards-grid"><?php foreach($users as $u){ echo '<div class="card"><h3>'.htmlspecialchars($u['nome']).'</h3><p>'.htmlspecialchars($u['telefone']).'</p><p>'.htmlspecialchars($u['tipo']).'</p><p>'.($u['ativo']?'Ativo':'Inativo').'</p><details><summary>Editar</summary><form method="post"><input type="hidden" name="csrf" value="'.csrf_token().'"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="'.$u['id'].'"><div class="form-group"><label>Nome</label><input name="name" value="'.htmlspecialchars($u['nome']).'"></div><div class="form-group"><label>Telefone</label><input name="phone" value="'.htmlspecialchars($u['telefone']).'"></div><div class="form-group"><label>Tipo</label><select name="tipo"><option value="cliente"'.($u['tipo']==='cliente'?' selected':'').'>Cliente</option><option value="admin"'.($u['tipo']==='admin'?' selected':'').'>Admin</option></select></div><button class="btn-primary" type="submit">Salvar</button></form><form method="post" style="margin-top:8px"><input type="hidden" name="csrf" value="'.csrf_token().'"><input type="hidden" name="action" value="deactivate"><input type="hidden" name="id" value="'.$u['id'].'"><button class="btn-danger" type="submit">Desativar</button></form></details></div>'; } ?></div></main></div></body></html>