<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$pageTitle = 'Purchase history';
require __DIR__ . '/includes/header.php';

$orders = db_all('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC', 'i', [$user['id']]);
$itemsByOrder = [];
if ($orders) {
    $rows = db_all(
        'SELECT oi.*, g.image FROM order_items oi LEFT JOIN games g ON g.id = oi.game_id
         WHERE oi.order_id IN (SELECT id FROM orders WHERE user_id = ?) ORDER BY oi.id',
        'i',
        [$user['id']]
    );
    foreach ($rows as $r) {
        $itemsByOrder[$r['order_id']][] = $r;
    }
}
?>
<section class="container section narrow">
    <div class="page-head"><h1>Purchase history</h1></div>
    <?php if (!$orders): ?>
        <div class="empty-state"><div class="empty-icon">🧾</div><h3>No purchases yet</h3><p>When you buy a game it will show up here.</p><a class="btn btn-primary" href="<?= e(url('games.php')) ?>">Browse games</a></div>
    <?php endif; ?>
    <?php foreach ($orders as $o): ?>
        <article class="card-box order-card">
            <header class="order-head">
                <div><strong>Order #<?= (int)$o['id'] ?></strong><div class="muted small"><?= e(date('j M Y, g:i A', strtotime($o['created_at']))) ?></div></div>
                <?= status_badge($o['status']) ?>
                <div class="order-total"><?= money($o['total']) ?></div>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('order-confirmation.php?id=' . $o['id'])) ?>">Details</a>
            </header>
            <div class="order-thumbs">
                <?php foreach ($itemsByOrder[$o['id']] ?? [] as $it): ?>
                    <a class="thumb" href="<?= e($it['game_id'] ? url('game.php?id=' . $it['game_id']) : '#') ?>" title="<?= e($it['title']) ?>">
                        <img src="<?= e(game_image($it)) ?>" alt="<?= e($it['title']) ?>">
                        <span><?= e($it['title']) ?><?= $it['quantity'] > 1 ? ' ×' . (int)$it['quantity'] : '' ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </article>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
