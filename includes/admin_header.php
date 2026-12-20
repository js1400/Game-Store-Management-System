<?php
require_once __DIR__ . '/functions.php';
$admin = require_admin();
$adminNav = $adminNav ?? '';
$pageTitle = $pageTitle ?? 'Admin';
$links = [
    'dashboard'  => ['admin/index.php', 'Dashboard', 'M3 3h8v8H3V3zm10 0h8v5h-8V3zM3 13h8v8H3v-8zm10-3h8v11h-8V10z'],
    'games'      => ['admin/games.php', 'Games', 'M6 8h12l3 8-3 3h-3l-2-2h-2l-2 2H6l-3-3z'],
    'categories' => ['admin/categories.php', 'Categories', 'M4 4h7v7H4V4zm9 0h7v7h-7V4zM4 13h7v7H4v-7zm9 3a4 4 0 108 0 4 4 0 00-8 0z'],
    'orders'     => ['admin/orders.php', 'Orders', 'M6 2h12l2 4v16H4V6l2-4zm1 7v2h10V9H7zm0 4v2h7v-2H7z'],
    'users'      => ['admin/users.php', 'Users', 'M12 12a4 4 0 100-8 4 4 0 000 8zm-8 9a8 8 0 0116 0H4z'],
    'sales'      => ['admin/sales.php', 'Sales statistics', 'M4 20V10h4v10H4zm6 0V4h4v16h-4zm6 0v-7h4v7h-4z'],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · Admin · <?= e(SITE_NAME) ?></title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@500;600;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-side" id="adminSide">
        <a class="logo" href="<?= e(url('admin/index.php')) ?>"><span>Game<b>Store</b></span><small class="admin-tag">Admin</small></a>
        <nav>
            <?php foreach ($links as $key => [$href, $label, $icon]): ?>
                <a href="<?= e(url($href)) ?>" class="<?= $adminNav === $key ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="<?= e($icon) ?>"/></svg><?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="side-foot">
            <a href="<?= e(url('index.php')) ?>">← View storefront</a>
            <a href="<?= e(url('logout.php')) ?>">Sign out (<?= e(explode(' ', $admin['name'])[0]) ?>)</a>
        </div>
    </aside>
    <div class="admin-main">
        <header class="admin-top">
            <button type="button" class="nav-toggle admin-toggle" aria-label="Toggle menu" aria-expanded="false"><span></span><span></span><span></span></button>
            <h1><?= e($pageTitle) ?></h1>
            <div class="admin-top-right"><span class="avatar"><?= e(mb_strtoupper(mb_substr($admin['name'], 0, 1))) ?></span></div>
        </header>
        <div class="admin-content">
        <?php foreach (pull_flashes() as $fl): ?>
            <div class="alert alert-<?= e($fl['type']) ?>" role="alert"><?= e($fl['message']) ?><button type="button" class="alert-close" aria-label="Dismiss">×</button></div>
        <?php endforeach; ?>
