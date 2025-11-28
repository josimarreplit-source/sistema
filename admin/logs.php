<?php
require_once __DIR__ . '/includes/security.php';
require_admin();
$db = new Database();
$pdo = $db->pdo();
$rows = $pdo->query('SELECT id, usuario_id, acao, detalhes, criado_em FROM admin_logs ORDER BY id DESC LIMIT 200')->fetchAll();
?><!doctype html><html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Logs</title><link rel="stylesheet" href="/assets/css/style.css"></head><body><div class="app-container"><header class="app-header"><div class="logo">Logs</div><nav><a href="/admin/index.php">Início</a></nav></header><main class="dashboard-section"><div class="table-responsive"><table class="data-table"><thead><tr><th>ID</th><th>Usuário</th><th>Ação</th><th>Detalhes</th><th>Data</th></tr></thead><tbody><?php foreach($rows as $r){ echo '<tr><td>'.$r['id'].'</td><td>'.$r['usuario_id'].'</td><td>'.htmlspecialchars($r['acao']).'</td><td>'.htmlspecialchars($r['detalhes']).'</td><td>'.$r['criado_em'].'</td></tr>'; } ?></tbody></table></div></main></div></body></html>