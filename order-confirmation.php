<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();

$id = (int)($_GET['id'] ?? 0);
$order = db_one('SELECT * FROM orders WHERE id = ? AND user_id = ?', 'ii', [$id, $user['id']]);
if (!$order) {
    http_response_code(404);
    flash('error', 'That order could not be found.');
    redirect('orders.php');
}
$items = db_all(
    'SELECT oi.*, g.image FROM order_items oi LEFT JOIN games g ON g.id = oi.game_id WHERE oi.order_id = ?',
    'i',
    [$id]
);
$justPlaced = (time() - strtotime($order['created_at'])) < 600 && $order['status'] !== 'Cancelled';
$pageTitle = 'Order #' . $id;
require __DIR__ . '/includes/header.php';
?>
<section class="container section narrow">
    <div class="confirm-head">
        <?php if ($justPlaced): ?>
            <div class="check-badge">✓</div>
            <h1>Order confirmed</h1>
            <p class="muted">Thanks, <?= e(explode(' ', $user['name'])[0]) ?>! Your order has been placed and the games are now in your library.</p>
        <?php else: ?>
            <h1>Order #<?= (int)$id ?></h1>
        <?php endif; ?>
    </div>

    <div class="card-box">
        <dl class="facts facts-row">
            <div><dt>Order number</dt><dd>#<?= (int)$order['id'] ?></dd></div>
            <div><dt>Date</dt><dd><?= e(date('j M Y, g:i A', strtotime($order['created_at']))) ?></dd></div>
            <div><dt>Status</dt><dd><?= status_badge($order['status']) ?></dd></div>
            <div><dt>Payment</dt><dd><?= e($order['payment_method']) ?> •••• <?= e($order['card_last4']) ?></dd></div>
        </dl>
        <div class="order-items">
            <?php foreach ($items as $it): ?>
                <div class="mini-item">
                    <img src="<?= e(game_image($it)) ?>" alt="">
                    <div><?php if ($it['game_id']): ?><a href="<?= e(url('game.php?id=' . $it['game_id'])) ?>"><strong><?= e($it['title']) ?></strong></a><?php else: ?><strong><?= e($it['title']) ?></strong><?php endif; ?><div class="muted small">Qty <?= (int)$it['quantity'] ?> × <?= money($it['price']) ?></div></div>
                    <span><?= money($it['price'] * $it['quantity']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="sum-row total"><span>Total paid</span><span><?= money($order['total']) ?></span></div>
    </div>
    <div class="btn-row">
        <a class="btn btn-primary" href="<?= e(url('games.php')) ?>">Keep browsing</a>
        <a class="btn btn-ghost" href="<?= e(url('orders.php')) ?>">Purchase history</a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
