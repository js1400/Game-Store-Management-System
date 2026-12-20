<?php
$pageTitle = 'Orders';
$adminNav = 'orders';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'status') {
    csrf_require();
    $id = (int)($_POST['id'] ?? 0);
    $status = (string)($_POST['status'] ?? '');
    if (!in_array($status, ORDER_STATUSES, true)) {
        flash('error', 'Invalid status.');
    } elseif (db_exec('UPDATE orders SET status = ? WHERE id = ?', 'si', [$status, $id]) >= 0 && db_val('SELECT COUNT(*) FROM orders WHERE id = ?', 'i', [$id])) {
        flash('success', "Order #$id is now $status.");
    } else {
        flash('error', 'Order not found.');
    }
    redirect('admin/orders.php' . (!empty($_POST['back']) ? '?status=' . urlencode((string)$_POST['back']) : ''));
}

require __DIR__ . '/../includes/admin_header.php';
$filter = in_array($_GET['status'] ?? '', ORDER_STATUSES, true) ? $_GET['status'] : '';
$sql = "SELECT o.*, u.name, u.email, (SELECT COALESCE(SUM(quantity),0) FROM order_items WHERE order_id = o.id) AS items
        FROM orders o JOIN users u ON u.id = o.user_id";
$orders = $filter ? db_all("$sql WHERE o.status = ? ORDER BY o.created_at DESC, o.id DESC", 's', [$filter]) : db_all("$sql ORDER BY o.created_at DESC, o.id DESC");
$counts = array_column(db_all('SELECT status, COUNT(*) n FROM orders GROUP BY status'), 'n', 'status');
?>
<div class="chip-row">
    <a class="chip<?= $filter === '' ? ' active' : '' ?>" href="<?= e(url('admin/orders.php')) ?>">All <small><?= array_sum($counts) ?></small></a>
    <?php foreach (ORDER_STATUSES as $st): ?>
        <a class="chip<?= $filter === $st ? ' active' : '' ?>" href="<?= e(url('admin/orders.php?status=' . $st)) ?>"><?= e($st) ?> <small><?= (int)($counts[$st] ?? 0) ?></small></a>
    <?php endforeach; ?>
</div>
<section class="panel"><div class="table-wrap">
    <table class="table">
        <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th class="right">Update status</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><a href="<?= e(url('admin/order-view.php?id=' . $o['id'])) ?>">#<?= (int)$o['id'] ?></a></td>
                <td><strong><?= e($o['name']) ?></strong><div class="muted small"><?= e($o['email']) ?></div></td>
                <td><?= e(date('j M Y, g:i A', strtotime($o['created_at']))) ?></td>
                <td><?= (int)$o['items'] ?></td>
                <td><?= money($o['total']) ?></td>
                <td><?= status_badge($o['status']) ?></td>
                <td class="right">
                    <form method="post" class="inline-edit right">
                        <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><input type="hidden" name="back" value="<?= e($filter) ?>">
                        <select name="status" aria-label="Status for order <?= (int)$o['id'] ?>"><?php foreach (ORDER_STATUSES as $st): ?><option <?= $o['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?></select>
                        <button class="btn btn-ghost btn-sm" type="submit">Save</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?><tr><td colspan="7" class="muted">No orders found.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div></section>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
