<?php
$pageTitle = 'Sales statistics';
$adminNav = 'sales';
require __DIR__ . '/../includes/admin_header.php';

$tot = db_one("SELECT COUNT(*) AS orders, COALESCE(SUM(total),0) AS revenue, COALESCE(AVG(total),0) AS avg_order,
               (SELECT COALESCE(SUM(oi.quantity),0) FROM order_items oi JOIN orders o2 ON o2.id = oi.order_id WHERE o2.status <> 'Cancelled') AS units
               FROM orders WHERE status <> 'Cancelled'");
$monthly = array_column(db_all("SELECT DATE_FORMAT(created_at, '%Y-%m') ym, SUM(total) t FROM orders WHERE status <> 'Cancelled' AND created_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH) GROUP BY ym"), 't', 'ym');
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime('first day of -' . $i . ' month'));
    $months[] = ['label' => date('M', strtotime($ym . '-01')), 'value' => (float)($monthly[$ym] ?? 0)];
}
$maxM = max(1, max(array_column($months, 'value')));
$byCat = db_all("SELECT c.name, COALESCE(SUM(CASE WHEN o.id IS NOT NULL THEN oi.price * oi.quantity END),0) AS revenue,
                        COALESCE(SUM(CASE WHEN o.id IS NOT NULL THEN oi.quantity END),0) AS units
                 FROM categories c LEFT JOIN games g ON g.category_id = c.id
                 LEFT JOIN order_items oi ON oi.game_id = g.id
                 LEFT JOIN orders o ON o.id = oi.order_id AND o.status <> 'Cancelled'
                 GROUP BY c.id, c.name ORDER BY revenue DESC");
$maxC = max(1, max(array_map(fn($r) => (float)$r['revenue'], $byCat) ?: [1]));
$top = db_all("SELECT oi.title, SUM(oi.quantity) AS units, SUM(oi.price * oi.quantity) AS revenue
               FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.status <> 'Cancelled'
               GROUP BY oi.title ORDER BY revenue DESC LIMIT 8");
$status = array_column(db_all('SELECT status, COUNT(*) n FROM orders GROUP BY status'), 'n', 'status');
?>
<div class="stat-grid">
    <div class="stat-card"><span class="stat-label">Total revenue</span><strong><?= money($tot['revenue']) ?></strong><small>excluding cancelled</small></div>
    <div class="stat-card"><span class="stat-label">Orders</span><strong><?= (int)$tot['orders'] ?></strong><small>excluding cancelled</small></div>
    <div class="stat-card"><span class="stat-label">Average order</span><strong><?= money($tot['avg_order']) ?></strong><small>per order</small></div>
    <div class="stat-card"><span class="stat-label">Copies sold</span><strong><?= (int)$tot['units'] ?></strong><small>all games</small></div>
</div>
<div class="admin-cols">
    <section class="panel">
        <div class="panel-head"><h2>Revenue by month</h2></div>
        <div class="bars" role="img" aria-label="Revenue for the last 6 months">
            <?php foreach ($months as $m): ?>
                <div class="bar-col"><span class="bar-val"><?= $m['value'] > 0 ? e(money($m['value'])) : '' ?></span><div class="bar" style="height:<?= max(3, round($m['value'] / $maxM * 100)) ?>%"></div><span class="bar-label"><?= e($m['label']) ?></span></div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Revenue by category</h2></div>
        <div class="hbars">
            <?php foreach ($byCat as $c): ?>
                <div class="hbar"><span class="hbar-name"><?= e($c['name']) ?></span>
                    <div class="hbar-track"><div class="hbar-fill" style="width:<?= round((float)$c['revenue'] / $maxC * 100) ?>%"></div></div>
                    <span class="hbar-val"><?= money($c['revenue']) ?></span></div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
<div class="admin-cols">
    <section class="panel">
        <div class="panel-head"><h2>Best performing games</h2></div>
        <div class="table-wrap"><table class="table"><thead><tr><th>Game</th><th>Copies</th><th class="right">Revenue</th></tr></thead><tbody>
            <?php foreach ($top as $t): ?><tr><td><?= e($t['title']) ?></td><td><?= (int)$t['units'] ?></td><td class="right"><?= money($t['revenue']) ?></td></tr><?php endforeach; ?>
            <?php if (!$top): ?><tr><td colspan="3" class="muted">No sales yet.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Orders by status</h2></div>
        <ul class="rank-list">
            <?php foreach (ORDER_STATUSES as $st): ?><li><span><?= status_badge($st) ?></span><span><?= (int)($status[$st] ?? 0) ?></span></li><?php endforeach; ?>
        </ul>
    </section>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
