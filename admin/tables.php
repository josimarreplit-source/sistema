<?php
require_once __DIR__ . '/includes/security.php';
require_admin();
$db = new Database();
$pdo = $db->pdo();
$tables = ['usuarios','enderecos','categorias','produtos','status_pedido','pedidos','pedido_itens','pedido_status_historico','password_reset_tokens','admin_logs'];
$t = $_GET['t'] ?? 'usuarios';
if (!in_array($t, $tables, true)) { $t = 'usuarios'; }
$msg = '';
// paginação e filtros
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = min(100, max(10, (int)($_GET['limit'] ?? 20)));
$offset = ($page - 1) * $limit;
$sort = preg_replace('/[^a-zA-Z0-9_]/','', $_GET['sort'] ?? 'id');
$dir = strtoupper($_GET['dir'] ?? 'DESC');
if (!in_array($dir, ['ASC','DESC'])) $dir = 'DESC';
$q = trim($_GET['q'] ?? '');
$dateFrom = $_GET['from'] ?? '';
$dateTo = $_GET['to'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(403); exit; }
    $id = (int)($_POST['id'] ?? 0);
    $data = $_POST; unset($data['csrf'],$data['id']);
    $cols = array_keys($data);
    $set = implode(',', array_map(fn($c)=>"$c = ?", $cols));
    $stmt = $pdo->prepare("UPDATE $t SET $set WHERE id = ?");
    $vals = array_map(fn($c)=>$data[$c], $cols);
    $vals[] = $id;
    $stmt->execute($vals);
    $msg = 'Registro atualizado.'; log_admin_action($db, $_SESSION['admin_user_id'], 'update_'.$t, json_encode(['id'=>$id]));
}
$columns = [];
$sample = $pdo->query("SELECT * FROM $t LIMIT 1")->fetch();
if ($sample) { $columns = array_keys($sample); }
$where = [];
$params = [];
if ($q && $columns) {
    $likeCols = array_filter($columns, fn($c)=>!in_array($c,['id']) && !preg_match('/_id$/',$c));
    if ($likeCols) {
        $w = [];
        foreach($likeCols as $c){ $w[] = "$c LIKE ?"; $params[] = '%'.$q.'%'; }
        $where[] = '(' . implode(' OR ', $w) . ')';
    }
}
if ($dateFrom && in_array('criado_em', $columns)) { $where[] = 'criado_em >= ?'; $params[] = $dateFrom; }
if ($dateTo && in_array('criado_em', $columns)) { $where[] = 'criado_em <= ?'; $params[] = $dateTo; }
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
$stmt = $pdo->prepare("SELECT COUNT(*) c FROM $t $whereSql");
$stmt->execute($params);
$total = (int)($stmt->fetch()['c'] ?? 0);
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="'.$t.'_'.date('Ymd_His').'.csv"');
    $out = fopen('php://output', 'w');
    if ($columns) { fputcsv($out, $columns); }
    $stmt = $pdo->prepare("SELECT * FROM $t $whereSql ORDER BY $sort $dir");
    $stmt->execute($params);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) { fputcsv($out, $row); }
    fclose($out);
    exit;
}
$stmt = $pdo->prepare("SELECT * FROM $t $whereSql ORDER BY $sort $dir LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();
?><!doctype html><html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Tabelas</title><link rel="stylesheet" href="/assets/css/style.css"></head><body><div class="app-container"><header class="app-header"><div class="logo">Tabelas</div><nav><a href="/admin/index.php">Início</a></nav></header><main class="dashboard-section"><div class="toolbar"><form method="get"><select name="t"><?php foreach($tables as $x){ echo '<option value="'.$x.'"'.($t===$x?' selected':'').'>'.$x.'</option>'; } ?></select><input name="q" placeholder="Buscar" value="<?php echo htmlspecialchars($q); ?>"><input type="date" name="from" value="<?php echo htmlspecialchars($dateFrom); ?>"><input type="date" name="to" value="<?php echo htmlspecialchars($dateTo); ?>"><select name="sort"><?php foreach($columns as $c){ echo '<option value="'.$c.'"'.($sort===$c?' selected':'').'>'.$c.'</option>'; } ?></select><select name="dir"><option value="ASC"<?php echo $dir==='ASC'?' selected':''; ?>>ASC</option><option value="DESC"<?php echo $dir==='DESC'?' selected':''; ?>>DESC</option></select><select name="limit"><option value="20"<?php echo $limit==20?' selected':''; ?>>20</option><option value="50"<?php echo $limit==50?' selected':''; ?>>50</option><option value="100"<?php echo $limit==100?' selected':''; ?>>100</option></select><button class="btn-primary" type="submit">Filtrar</button><a class="btn-secondary" href="?t=<?php echo urlencode($t); ?>&export=csv&q=<?php echo urlencode($q); ?>&from=<?php echo urlencode($dateFrom); ?>&to=<?php echo urlencode($dateTo); ?>&sort=<?php echo urlencode($sort); ?>&dir=<?php echo urlencode($dir); ?>">Exportar CSV</a></form></div><?php if($msg) echo '<div class="success-banner">'.$msg.'</div>'; ?><div class="table-responsive"><table class="data-table"><thead><tr><?php foreach($columns as $c){ $link = '?t='.urlencode($t).'&q='.urlencode($q).'&from='.urlencode($dateFrom).'&to='.urlencode($dateTo).'&sort='.$c.'&dir='.(($sort===$c && $dir==='ASC')?'DESC':'ASC').'&page='.$page.'&limit='.$limit; echo '<th><a href="'.$link.'">'.htmlspecialchars($c).'</a></th>'; } ?><th>Ações</th></tr></thead><tbody><?php foreach($rows as $r){ echo '<tr>'; foreach($r as $c=>$v){ echo '<td>'.htmlspecialchars((string)$v).'</td>'; } echo '<td><details><summary>Editar</summary><form method="post"><input type="hidden" name="csrf" value="'.csrf_token().'"><input type="hidden" name="id" value="'.$r['id'].'">'; foreach($r as $c=>$v){ if($c==='id') continue; echo '<div class="form-group"><label>'.htmlspecialchars($c).'</label><input name="'.$c.'" value="'.htmlspecialchars((string)$v).'"></div>'; } echo '<button class="btn-primary" type="submit">Salvar</button></form></details></td>'; echo '</tr>'; } ?></tbody></table></div><div class="pagination"><?php $pages = max(1, ceil($total / $limit)); echo '<span>Total: '.$total.' • Página '.$page.' de '.$pages.'</span> '; for($p=1;$p<=$pages;$p++){ $link='?t='.urlencode($t).'&q='.urlencode($q).'&from='.urlencode($dateFrom).'&to='.urlencode($dateTo).'&sort='.urlencode($sort).'&dir='.urlencode($dir).'&page='.$p.'&limit='.$limit; echo '<a class="'.($p==$page?'active':'').'" href="'.$link.'">'.$p.'</a> '; } ?></div></main></div></body></html>