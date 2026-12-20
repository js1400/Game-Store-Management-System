<?php
require_once __DIR__ . '/functions.php';
$pageTitle  = $pageTitle ?? 'Home';
$activeNav  = $activeNav ?? '';
$user       = current_user();
$cartCount  = cart_count();
$navCats    = db_all('SELECT id, name FROM categories ORDER BY name');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= e(SITE_NAME) ?></title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@500;600;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip-link" href="#main">Skip to content</a>

<header class="navbar">
    <div class="container nav-inner">
        <a class="logo" href="<?= e(url('index.php')) ?>" aria-label="<?= e(SITE_NAME) ?> home">
            <svg viewBox="0 0 32 32" width="30" height="30" aria-hidden="true"><defs><linearGradient id="lg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#8b5cf6"/><stop offset="1" stop-color="#38a3ff"/></linearGradient></defs><path d="M6 8h20l3 10-4 7h-5l-3-4h-4l-3 4H5l-4-7z" fill="url(#lg)"/><circle cx="10" cy="15" r="2" fill="#0b0a16"/><circle cx="22" cy="15" r="2" fill="#0b0a16"/></svg>
            <span>Game<b>Store</b></span>
        </a>

        <button class="nav-toggle" type="button" aria-label="Toggle menu" aria-expanded="false"><span></span><span></span><span></span></button>

        <nav class="nav-links" id="navLinks">
            <a href="<?= e(url('index.php')) ?>" class="<?= $activeNav === 'home' ? 'active' : '' ?>">Store</a>
            <a href="<?= e(url('games.php')) ?>" class="<?= $activeNav === 'browse' ? 'active' : '' ?>">Browse</a>
            <div class="dropdown">
                <button type="button" class="dropdown-toggle <?= $activeNav === 'categories' ? 'active' : '' ?>" aria-haspopup="true">Categories ▾</button>
                <div class="dropdown-menu">
                    <?php foreach ($navCats as $c): ?>
                        <a href="<?= e(url('games.php?category=' . $c['id'])) ?>"><?= e($c['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if ($user): ?>
                <a href="<?= e(url('wishlist.php')) ?>" class="<?= $activeNav === 'wishlist' ? 'active' : '' ?>">Wishlist</a>
            <?php endif; ?>
        </nav>

        <form class="nav-search" action="<?= e(url('games.php')) ?>" method="get" role="search" autocomplete="off">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M10.5 3a7.5 7.5 0 015.9 12.1l4.3 4.3-1.4 1.4-4.3-4.3A7.5 7.5 0 1110.5 3zm0 2a5.5 5.5 0 100 11 5.5 5.5 0 000-11z"/></svg>
            <input type="search" name="q" id="navSearch" placeholder="Search games…" aria-label="Search games" value="<?= e($_GET['q'] ?? '') ?>">
            <div class="search-results" id="searchResults" hidden></div>
        </form>

        <div class="nav-actions">
            <a class="icon-btn cart-link" href="<?= e(url('cart.php')) ?>" aria-label="Shopping cart">
                <svg viewBox="0 0 24 24" width="22" height="22"><path d="M7 18a2 2 0 100 4 2 2 0 000-4zm10 0a2 2 0 100 4 2 2 0 000-4zM3 2h2.2l.6 3H21l-2 9H7.4l.4 2H19v2H6.2L4.2 4H3V2zm3.2 5l.9 5h9.9l1.1-5H6.2z"/></svg>
                <span class="cart-badge" id="cartBadge" <?= $cartCount ? '' : 'hidden' ?>><?= $cartCount ?></span>
            </a>
            <?php if ($user): ?>
                <div class="dropdown dropdown-right">
                    <button type="button" class="user-chip dropdown-toggle" aria-haspopup="true">
                        <span class="avatar"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
                        <span class="user-name"><?= e(explode(' ', $user['name'])[0]) ?></span>
                    </button>
                    <div class="dropdown-menu">
                        <a href="<?= e(url('profile.php')) ?>">My profile</a>
                        <a href="<?= e(url('orders.php')) ?>">Purchase history</a>
                        <a href="<?= e(url('wishlist.php')) ?>">Wishlist</a>
                        <?php if ($user['role'] === 'admin'): ?>
                            <a href="<?= e(url('admin/index.php')) ?>" class="menu-admin">Admin dashboard</a>
                        <?php endif; ?>
                        <a href="<?= e(url('logout.php')) ?>">Sign out</a>
                    </div>
                </div>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('login.php')) ?>">Sign in</a>
                <a class="btn btn-primary btn-sm hide-sm" href="<?= e(url('register.php')) ?>">Sign up</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main id="main">
<?php $flashes = pull_flashes(); if ($flashes): ?>
    <div class="container flash-wrap">
        <?php foreach ($flashes as $fl): ?>
            <div class="alert alert-<?= e($fl['type']) ?>" role="alert"><?= e($fl['message']) ?><button type="button" class="alert-close" aria-label="Dismiss">×</button></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
