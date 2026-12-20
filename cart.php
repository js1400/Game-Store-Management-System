<?php
$pageTitle = 'Your cart';
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
require __DIR__ . '/includes/header.php';
[$items, $total] = cart_items($user['id']);
?>
<section class="container section">
    <div class="page-head"><h1>Shopping cart</h1></div>

    <div id="cartEmpty" class="empty-state" <?= $items ? 'hidden' : '' ?>>
        <div class="empty-icon">🛒</div>
        <h3>Your cart is empty</h3>
        <p>Looks like you haven’t added any games yet.</p>
        <a class="btn btn-primary" href="<?= e(url('games.php')) ?>">Browse games</a>
    </div>

    <?php if ($items): ?>
    <div class="cart-layout" id="cartLayout">
        <div class="cart-list">
            <?php foreach ($items as $it): ?>
                <div class="cart-row" data-id="<?= (int)$it['game_id'] ?>">
                    <a href="<?= e(url('game.php?id=' . $it['game_id'])) ?>" class="cart-thumb"><img src="<?= e(game_image($it)) ?>" alt=""></a>
                    <div class="cart-info">
                        <a href="<?= e(url('game.php?id=' . $it['game_id'])) ?>" class="cart-title"><?= e($it['title']) ?></a>
                        <div class="muted small"><?= e($it['category_name']) ?> · <?= money($it['price']) ?> each</div>
                    </div>
                    <div class="qty" role="group" aria-label="Quantity for <?= e($it['title']) ?>">
                        <button type="button" class="js-qty" data-delta="-1" aria-label="Decrease quantity">−</button>
                        <span class="qty-val"><?= (int)$it['quantity'] ?></span>
                        <button type="button" class="js-qty" data-delta="1" aria-label="Increase quantity">+</button>
                    </div>
                    <div class="line-total"><?= money($it['line_total']) ?></div>
                    <button type="button" class="icon-btn js-remove" data-title="<?= e($it['title']) ?>" aria-label="Remove <?= e($it['title']) ?>">✕</button>
                </div>
            <?php endforeach; ?>
        </div>
        <aside class="summary card-box">
            <h3>Order summary</h3>
            <div class="sum-row"><span>Items</span><span id="sumItems"><?= (int)array_sum(array_column($items, 'quantity')) ?></span></div>
            <div class="sum-row"><span>Subtotal</span><span id="sumSub"><?= money($total) ?></span></div>
            <div class="sum-row total"><span>Total</span><span id="sumTotal"><?= money($total) ?></span></div>
            <a class="btn btn-primary btn-block" href="<?= e(url('checkout.php')) ?>">Proceed to checkout</a>
            <a class="btn btn-ghost btn-block" href="<?= e(url('games.php')) ?>">Continue shopping</a>
        </aside>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
