<?php
$pageTitle = 'Dashboard';
$adminNav = 'dashboard';
require __DIR__ . '/../includes/admin_header.php';

$s = db_one(
    "SELECT (SELECT COUNT(*) FROM users WHERE role = 'customer') AS customers,
            (SELECT COUNT(*) FROM games) AS games,
            (SELECT COUNT(*) FROM categories) AS categories,
            (SELECT COUNT(*) FROM orders) AS orders,
            (SELECT COUNT(*) FROM orders WHERE status IN ('Pending','Processing')) AS open_orders,
            (SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'Cancelled') AS revenue"
);
$recent = db_all('SELECT o.*, u.name FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC, o.id DESC LIMIT 6');
$top = db_all(
    "SELECT oi.title, SUM(oi.quantity) AS units, SUM(oi.price * oi.quantity) AS revenue
     FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.status <> 'Cancelled'
     GROUP BY oi.title ORDER BY units DESC, revenue DESC LIMIT 5"
);
$daily = db_all(
    "SELECT DATE(created_at) AS d, SUM(total) AS t FROM orders
     WHERE status <> 'Cancelled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(created_at)"
);
$byDay = array_column($daily, 't', 'd');
$days = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $days[] = ['label' => date('D', strtotime($d)), 'value' => (float)($byDay[$d] ?? 0)];
}
$max = max(1, max(array_column($days, 'value')));
?>
<div class="stat-grid">
    <div class="stat-card"><span class="stat-label">Revenue</span><strong><?= money($s['revenue']) ?></strong><small>excluding cancelled</small></div>
    <div class="stat-card"><span class="stat-label">Orders</span><strong><?= (int)$s['orders'] ?></strong><small><?= (int)$s['open_orders'] ?> need attention</small></div>
    <div class="stat-card"><span class="stat-label">Games</span><strong><?= (int)$s['games'] ?></strong><small>in <?= (int)$s['categories'] ?> categories</small></div>
    <div class="stat-card"><span class="stat-label">Customers</span><strong><?= (int)$s['customers'] ?></strong><small>registered accounts</small></div>
</div>

<div class="admin-cols">
    <section class="panel">
        <div class="panel-head"><h2>Revenue, last 7 days</h2><a href="<?= e(url('admin/sales.php')) ?>" class="link-more">Sales statistics</a></div>
        <div class="bars" role="img" aria-label="Revenue per day for the last 7 days">
            <?php foreach ($days as $d): ?>
                <div class="bar-col">
                    <span class="bar-val"><?= $d['value'] > 0 ? e(money($d['value'])) : '' ?></span>
                    <div class="bar" style="height:<?= max(3, round($d['value'] / $max * 100)) ?>%"></div>
                    <span class="bar-label"><?= e($d['label']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Top selling games</h2></div>
        <?php if (!$top): ?><p class="muted">No sales yet.</p><?php endif; ?>
        <ol class="rank-list">
            <?php foreach ($top as $t): ?>
                <li><span><?= e($t['title']) ?></span><span class="muted"><?= (int)$t['units'] ?> sold · <?= money($t['revenue']) ?></span></li>
            <?php endforeach; ?>
        </ol>
    </section>
</div>

<section class="panel">
    <div class="panel-head"><h2>Recent orders</h2><a href="<?= e(url('admin/orders.php')) ?>" class="link-more">All orders</a></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($recent as $o): ?>
                <tr>
                    <td>#<?= (int)$o['id'] ?></td>
                    <td><?= e($o['name']) ?></td>
                    <td><?= e(date('j M Y', strtotime($o['created_at']))) ?></td>
                    <td><?= money($o['total']) ?></td>
                    <td><?= status_badge($o['status']) ?></td>
                    <td><a href="<?= e(url('admin/order-view.php?id=' . $o['id'])) ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recent): ?><tr><td colspan="6" class="muted">No orders yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
