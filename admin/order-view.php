<?php
$pageTitle = 'Order details';
$adminNav = 'orders';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$order = db_one('SELECT o.*, u.name, u.email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?', 'i', [$id]);
if (!$order) {
    flash('error', 'Order not found.');
    redirect('admin/orders.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $status = (string)($_POST['status'] ?? '');
    if (in_array($status, ORDER_STATUSES, true)) {
        db_exec('UPDATE orders SET status = ? WHERE id = ?', 'si', [$status, $id]);
        flash('success', "Order #$id is now $status.");
    } else {
        flash('error', 'Invalid status.');
    }
    redirect('admin/order-view.php?id=' . $id);
}
$items = db_all('SELECT oi.*, g.image FROM order_items oi LEFT JOIN games g ON g.id = oi.game_id WHERE oi.order_id = ?', 'i', [$id]);
require __DIR__ . '/../includes/admin_header.php';
?>
<p><a href="<?= e(url('admin/orders.php')) ?>">← All orders</a></p>
<div class="admin-cols">
    <section class="panel">
        <div class="panel-head"><h2>Order #<?= (int)$order['id'] ?></h2><?= status_badge($order['status']) ?></div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Game</th><th>Price</th><th>Qty</th><th class="right">Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr><td><div class="cell-game"><img src="<?= e(game_image($it)) ?>" alt=""><strong><?= e($it['title']) ?></strong></div></td><td><?= money($it['price']) ?></td><td><?= (int)$it['quantity'] ?></td><td class="right"><?= money($it['price'] * $it['quantity']) ?></td></tr>
            <?php endforeach; ?>
            <tr><td colspan="3" class="right"><strong>Total</strong></td><td class="right"><strong><?= money($order['total']) ?></strong></td></tr>
            </tbody>
        </table></div>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Customer &amp; payment</h2></div>
        <dl class="facts">
            <div><dt>Customer</dt><dd><?= e($order['name']) ?></dd></div>
            <div><dt>Email</dt><dd><?= e($order['email']) ?></dd></div>
            <div><dt>Placed</dt><dd><?= e(date('j M Y, g:i A', strtotime($order['created_at']))) ?></dd></div>
            <div><dt>Payment</dt><dd><?= e($order['payment_method']) ?> •••• <?= e($order['card_last4']) ?></dd></div>
        </dl>
        <form method="post" class="status-form">
            <?= csrf_field() ?>
            <div class="field"><label for="status">Order status</label>
                <select id="status" name="status"><?php foreach (ORDER_STATUSES as $st): ?><option <?= $order['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?></select></div>
            <button class="btn btn-primary" type="submit">Update status</button>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
