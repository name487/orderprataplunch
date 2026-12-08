<?php
// Common header of every page. Staff pages also get the sidebar.
$user = $user ?? null;
$current = basename($_SERVER['SCRIPT_NAME']);
?>
<header class="site-header">
    <div class="site-inner">
        <a class="site-brand" href="<?= $user ? '#' : 'index.php' ?>"><img src="assets/img/logo.png"
                alt="Pratap Lunch Home" class="logo"></a>
        <div class="site-right">
            <?php if ($user): ?>
            <span class="small"><?= htmlspecialchars($user['name']) ?> · <?= ucfirst($user['role']) ?></span>
            <button class="btn btn-sm btn-outline-light" data-act="logout">Logout</button>
            <?php elseif ($current === 'menu.php'): ?>
            <span class="table-chip" id="tableChip">Select table</span>
            <button class="btn btn-sm btn-outline-light" data-act="orders"><i class="bi bi-receipt"></i> <span
                    class="d-none d-sm-inline">My Orders</span></button>
            <?php else: ?>
            <nav class="site-nav">
                <a href="index.php" <?= $current === 'index.php' ? ' class="active"' : '' ?>>Home</a>
                <a href="menu.php" <?= $current === 'menu.php' ? ' class="active"' : '' ?>>Menu</a>
                <a href="login.php" <?= $current === 'login.php' ? ' class="active"' : '' ?>>Staff Login</a>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</header>
<?php
$nav = [
    'admin' => ['speedometer2', 'Dashboard'], 'waiter' => ['person-badge', 'Waiter'], 'kitchen' => ['fire', 'Kitchen'],
    'bar' => ['cup-straw', 'Bar'], 'admin-menu' => ['journal-richtext', 'Menu'], 'admin-categories' => ['tags', 'Categories'],
    'admin-tables' => ['qr-code', 'Tables & QR'], 'admin-orders' => ['receipt', 'Orders'], 'admin-staff' => ['people', 'Staff'],
    'admin-reports' => ['bar-chart', 'Reports'], 'admin-settings' => ['gear', 'Settings'],
];
?>
<?php if ($user): ?>
<div class="d-flex shell">
    <nav class="sidebar">
        <?php foreach ($nav as $name => [$icon, $label]): if (!can_open($user['role'], $name)) continue; ?>
        <a href="<?= $name ?>.php" <?= $name === $staffPage ? ' class="active"' : '' ?>><i
                class="bi bi-<?= $icon ?>"></i><?= htmlspecialchars($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <main class="main">
        <h1 class="h4 mb-3"><?= htmlspecialchars($heading) ?></h1>
        <?php endif; ?>