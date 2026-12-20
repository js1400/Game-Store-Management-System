<?php
$pageTitle = 'Registered users';
$adminNav = 'users';
require __DIR__ . '/../includes/admin_header.php';
$q = trim((string)($_GET['q'] ?? ''));
$like = '%' . addcslashes($q, '%_\\') . '%';
$sql = "SELECT u.id, u.name, u.email, u.role, u.created_at,
        (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id AND o.status <> 'Cancelled') AS orders,
        (SELECT COALESCE(SUM(o.total),0) FROM orders o WHERE o.user_id = u.id AND o.status <> 'Cancelled') AS spent
        FROM users u";
$users = $q === '' ? db_all("$sql ORDER BY u.created_at DESC") : db_all("$sql WHERE u.name LIKE ? OR u.email LIKE ? ORDER BY u.created_at DESC", 'ss', [$like, $like]);
?>
<div class="toolbar">
    <form method="get" class="toolbar-search"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name or email…" data-live-filter="#usersTable"><button class="btn btn-ghost btn-sm">Search</button></form>
    <span class="muted"><?= count($users) ?> user<?= count($users) === 1 ? '' : 's' ?></span>
</div>
<section class="panel"><div class="table-wrap">
    <table class="table" id="usersTable">
        <thead><tr><th>User</th><th>Role</th><th>Joined</th><th>Orders</th><th>Spent</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><div class="cell-user"><span class="avatar"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span><div><strong><?= e($u['name']) ?></strong><div class="muted small"><?= e($u['email']) ?></div></div></div></td>
                <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-accent' : 'badge-info' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
                <td><?= e(date('j M Y', strtotime($u['created_at']))) ?></td>
                <td><?= (int)$u['orders'] ?></td>
                <td><?= money($u['spent']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$users): ?><tr><td colspan="5" class="muted">No users found.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div></section>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
