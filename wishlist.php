<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$pageTitle = 'Wishlist';
$activeNav = 'wishlist';
require __DIR__ . '/includes/header.php';

$games = db_all(GAME_SELECT . ' JOIN wishlist w ON w.game_id = g.id WHERE w.user_id = ? ORDER BY w.added_at DESC', 'i', [$user['id']]);
$wished = array_map(fn($g) => (int)$g['id'], $games);
$inCart = cart_game_ids();
?>
<section class="container section">
    <div class="page-head"><h1>My wishlist</h1><p class="muted"><span id="wishCount"><?= count($games) ?></span> saved</p></div>
    <div id="wishEmpty" class="empty-state" <?= $games ? 'hidden' : '' ?>>
        <div class="empty-icon">♡</div><h3>Your wishlist is empty</h3>
        <p>Tap the heart on any game to save it for later.</p>
        <a class="btn btn-primary" href="<?= e(url('games.php')) ?>">Browse games</a>
    </div>
    <?php if ($games): ?>
        <div class="grid-games" id="wishGrid">
            <?php foreach ($games as $g) echo render_game_card($g, $wished, $inCart); ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
