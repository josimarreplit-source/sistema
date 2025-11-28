<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/access_control.php';

// Protect admin area with dashboard permission
protectAdminArea('dashboard');

$db = new Database();
$pdo = $db->pdo();

// Get admin user ID from session
$adminId = $_SESSION['user_id'];

// Get dashboard statistics
$counts = ['usuarios'=>0,'produtos'=>0,'pedidos'=>0,'motoboys'=>0,'entregas'=>0,'aniversariantes'=>0];
foreach(['usuarios','produtos','pedidos','motoboys'] as $t){ 
    $counts[$t] = (int)$pdo->query('SELECT COUNT(*) c FROM '.$t)->fetch()['c']; 
}
$counts['entregas'] = (int)$pdo->query('SELECT COUNT(*) c FROM entregas WHERE status_entrega IN ("pendente","atribuida","coletada","em_transito")')->fetch()['c'];
$counts['aniversariantes'] = (int)$pdo->query('SELECT COUNT(*) c FROM aniversariantes WHERE verificado = 0 AND ativo = 1')->fetch()['c'];

// Log admin dashboard access
global $adminAccess;
$adminAccess->logActivity('DASHBOARD_ACCESS', 'Accessed admin dashboard');

// Monitor admin activity
monitorAdminActivity(); ?><!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - Admin</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/pages/admin.css">
</head>
<body>
    <div class="admin-container">
        <header class="admin-header">
            <div class="admin-logo">
                <h1>Painel Admin</h1>
            </div>
            <nav class="admin-nav">
                <a href="/admin/" class="active">Dashboard</a>
                <a href="/admin/users.php">Clientes</a>
                <a href="/admin/motoboys.php">Motoboys</a>
                <a href="/admin/deliveries.php">Entregas</a>
                <a href="/admin/aniversariantes.php">Aniversariantes</a>
                <a href="/admin/reports.php">Relatórios</a>
                <a href="/admin/logs.php">Logs</a>
                <a href="/admin/logout.php">Sair</a>
            </nav>
        </header>

        <main class="admin-main">
            <div class="admin-content">
                <div class="page-header">
                    <h2>Dashboard Administrativo</h2>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $counts['usuarios']; ?></div>
                        <div class="stat-label">Total de Clientes</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $counts['produtos']; ?></div>
                        <div class="stat-label">Produtos Cadastrados</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $counts['pedidos']; ?></div>
                        <div class="stat-label">Pedidos Realizados</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $counts['motoboys']; ?></div>
                        <div class="stat-label">Motoboys Ativos</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $counts['entregas']; ?></div>
                        <div class="stat-label">Entregas em Andamento</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $counts['aniversariantes']; ?></div>
                        <div class="stat-label">Aniversariantes Pendentes</div>
                    </div>
                </div>

                <div class="admin-grid">
                    <div class="admin-section">
                        <h3>Atividades Recentes</h3>
                        <div class="activity-feed">
                            <p>Dashboard administrativo atualizado com sucesso.</p>
                            <p>Sistema de gestão de motoboys implementado.</p>
                            <p>Controle de aniversariantes ativado.</p>
                        </div>
                    </div>

                    <div class="admin-section">
                        <h3>Acesso Rápido</h3>
                        <div class="quick-links">
                            <a href="/admin/motoboys.php" class="btn btn-primary">Gerenciar Motoboys</a>
                            <a href="/admin/aniversariantes.php" class="btn btn-info">Verificar Aniversariantes</a>
                            <a href="/admin/reports.php" class="btn btn-success">Ver Relatórios</a>
                            <a href="/admin/deliveries.php" class="btn btn-warning">Acompanhar Entregas</a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>