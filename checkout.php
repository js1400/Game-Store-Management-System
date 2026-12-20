<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
[$items, $total] = cart_items($user['id']);

if (!$items) {
    flash('info', 'Your cart is empty — add a game before checking out.');
    redirect('cart.php');
}

$errors = [];
$old = ['full_name' => $user['name'], 'email' => $user['email'], 'card_name' => '', 'card_number' => '', 'expiry' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $old = [
        'full_name'   => trim((string)($_POST['full_name'] ?? '')),
        'email'       => trim((string)($_POST['email'] ?? '')),
        'card_name'   => trim((string)($_POST['card_name'] ?? '')),
        'card_number' => trim((string)($_POST['card_number'] ?? '')),
        'expiry'      => trim((string)($_POST['expiry'] ?? '')),
    ];
    $digits = preg_replace('/\D/', '', $old['card_number']);
    $cvv = trim((string)($_POST['cvv'] ?? ''));

    if (mb_strlen($old['full_name']) < 2) {
        $errors['full_name'] = 'Enter your full name.';
    }
    if (!valid_email($old['email'])) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (mb_strlen($old['card_name']) < 2) {
        $errors['card_name'] = 'Enter the name on the card.';
    }
    if (strlen($digits) < 13 || strlen($digits) > 19 || !luhn_valid($digits)) {
        $errors['card_number'] = 'Enter a valid card number (try 4242 4242 4242 4242).';
    }
    if (!preg_match('#^(0[1-9]|1[0-2])\s*/\s*(\d{2})$#', $old['expiry'], $m)) {
        $errors['expiry'] = 'Use the format MM/YY.';
    } elseif ((int)('20' . $m[2]) < (int)date('Y') || ((int)('20' . $m[2]) === (int)date('Y') && (int)$m[1] < (int)date('n'))) {
        $errors['expiry'] = 'This card has expired.';
    }
    if (!preg_match('/^\d{3,4}$/', $cvv)) {
        $errors['cvv'] = 'Enter the 3 or 4 digit security code.';
    }
    // Simulated payment gateway: this well-known test number is always declined.
    if (!$errors && $digits === '4000000000000002') {
        $errors['card_number'] = 'Payment declined by the (simulated) bank. Try a different card.';
    }

    if (!$errors) {
        $conn = db();
        try {
            $conn->begin_transaction();
            // Re-read the cart inside the transaction so prices are always the current ones.
            [$items, $total] = cart_items($user['id']);
            if (!$items) {
                throw new RuntimeException('empty');
            }
            db_exec(
                "INSERT INTO orders (user_id, total, status, payment_method, card_last4) VALUES (?, ?, 'Processing', 'Card', ?)",
                'ids',
                [$user['id'], $total, substr($digits, -4)]
            );
            $orderId = db_insert_id();
            foreach ($items as $it) {
                db_exec(
                    'INSERT INTO order_items (order_id, game_id, title, price, quantity) VALUES (?, ?, ?, ?, ?)',
                    'iisdi',
                    [$orderId, $it['game_id'], $it['title'], $it['price'], $it['quantity']]
                );
            }
            db_exec('DELETE FROM cart WHERE user_id = ?', 'i', [$user['id']]);
            $conn->commit();
            flash('success', 'Payment successful — thank you for your purchase!');
            redirect('order-confirmation.php?id=' . $orderId);
        } catch (Throwable $ex) {
            $conn->rollback();
            error_log('Checkout failed: ' . $ex->getMessage());
            $errors['general'] = 'We could not complete your order. You have not been charged. Please try again.';
        }
    }
}

$pageTitle = 'Checkout';
require __DIR__ . '/includes/header.php';
?>
<section class="container section">
    <div class="page-head"><h1>Checkout</h1><p class="muted">Payments are simulated — no real money is charged.</p></div>
    <?php if (isset($errors['general'])): ?><div class="alert alert-error" role="alert"><?= e($errors['general']) ?></div><?php endif; ?>

    <div class="cart-layout">
        <form method="post" id="checkoutForm" class="card-box checkout-form" data-validate novalidate>
            <?= csrf_field() ?>
            <h3>Billing details</h3>
            <div class="field-row">
                <div class="field<?= isset($errors['full_name']) ? ' has-error' : '' ?>">
                    <label for="full_name">Full name</label>
                    <input id="full_name" name="full_name" required minlength="2" value="<?= e($old['full_name']) ?>">
                    <?php if (isset($errors['full_name'])): ?><span class="field-error"><?= e($errors['full_name']) ?></span><?php endif; ?>
                </div>
                <div class="field<?= isset($errors['email']) ? ' has-error' : '' ?>">
                    <label for="email">Email for receipt</label>
                    <input type="email" id="email" name="email" required value="<?= e($old['email']) ?>">
                    <?php if (isset($errors['email'])): ?><span class="field-error"><?= e($errors['email']) ?></span><?php endif; ?>
                </div>
            </div>

            <h3>Payment</h3>
            <div class="field<?= isset($errors['card_name']) ? ' has-error' : '' ?>">
                <label for="card_name">Name on card</label>
                <input id="card_name" name="card_name" required minlength="2" autocomplete="cc-name" value="<?= e($old['card_name']) ?>">
                <?php if (isset($errors['card_name'])): ?><span class="field-error"><?= e($errors['card_name']) ?></span><?php endif; ?>
            </div>
            <div class="field<?= isset($errors['card_number']) ? ' has-error' : '' ?>">
                <label for="card_number">Card number</label>
                <input id="card_number" name="card_number" required inputmode="numeric" autocomplete="cc-number" placeholder="4242 4242 4242 4242" data-rule="card" maxlength="23" value="<?= e($old['card_number']) ?>">
                <?php if (isset($errors['card_number'])): ?><span class="field-error"><?= e($errors['card_number']) ?></span><?php endif; ?>
            </div>
            <div class="field-row">
                <div class="field<?= isset($errors['expiry']) ? ' has-error' : '' ?>">
                    <label for="expiry">Expiry (MM/YY)</label>
                    <input id="expiry" name="expiry" required inputmode="numeric" placeholder="MM/YY" maxlength="5" data-rule="expiry" autocomplete="cc-exp" value="<?= e($old['expiry']) ?>">
                    <?php if (isset($errors['expiry'])): ?><span class="field-error"><?= e($errors['expiry']) ?></span><?php endif; ?>
                </div>
                <div class="field<?= isset($errors['cvv']) ? ' has-error' : '' ?>">
                    <label for="cvv">Security code</label>
                    <input id="cvv" name="cvv" required inputmode="numeric" maxlength="4" placeholder="123" data-rule="cvv" autocomplete="cc-csc">
                    <?php if (isset($errors['cvv'])): ?><span class="field-error"><?= e($errors['cvv']) ?></span><?php endif; ?>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg" id="payBtn">Pay <?= money($total) ?></button>
            <p class="muted small center">Test card: 4242 4242 4242 4242 · any future date · any 3 digit code.</p>
        </form>

        <aside class="summary card-box">
            <h3>Your order</h3>
            <?php foreach ($items as $it): ?>
                <div class="mini-item">
                    <img src="<?= e(game_image($it)) ?>" alt="">
                    <div><strong><?= e($it['title']) ?></strong><div class="muted small">Qty <?= (int)$it['quantity'] ?></div></div>
                    <span><?= money($it['line_total']) ?></span>
                </div>
            <?php endforeach; ?>
            <div class="sum-row total"><span>Total</span><span><?= money($total) ?></span></div>
            <a href="<?= e(url('cart.php')) ?>" class="btn btn-ghost btn-block">Edit cart</a>
        </aside>
    </div>
</section>

<div class="overlay" id="payOverlay" hidden><div class="overlay-box"><div class="spinner"></div><p>Processing payment…</p></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
