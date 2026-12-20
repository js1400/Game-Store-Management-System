<?php
$pageTitle = 'Manage games';
$adminNav = 'games';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_require();
    $id = (int)($_POST['id'] ?? 0);
    $g = db_one('SELECT id, title, image FROM games WHERE id = ?', 'i', [$id]);
    if ($g) {
        db_exec('DELETE FROM games WHERE id = ?', 'i', [$id]);
        if (str_starts_with((string)$g['image'], 'upload-')) {
            @unlink(ROOT_PATH . '/assets/images/games/' . basename($g['image']));
        }
        flash('success', '“' . $g['title'] . '” was deleted. Past orders keep their record.');
    } else {
        flash('error', 'Game not found.');
    }
    redirect('admin/games.php');
}

require __DIR__ . '/../includes/admin_header.php';
$q = trim((string)($_GET['q'] ?? ''));
$like = '%' . addcslashes($q, '%_\\') . '%';
$games = $q === ''
    ? db_all(GAME_SELECT . ' ORDER BY g.id DESC')
    : db_all(GAME_SELECT . ' WHERE g.title LIKE ? OR g.developer LIKE ? ORDER BY g.id DESC', 'ss', [$like, $like]);
?>
<div class="toolbar">
    <form method="get" class="toolbar-search"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search games…" data-live-filter="#gamesTable"><button class="btn btn-ghost btn-sm">Search</button></form>
    <a class="btn btn-primary" href="<?= e(url('admin/game-form.php')) ?>">+ Add game</a>
</div>
<section class="panel">
    <div class="table-wrap">
        <table class="table" id="gamesTable">
            <thead><tr><th>Game</th><th>Category</th><th>Price</th><th>Released</th><th>Featured</th><th>Rating</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($games as $g): ?>
                <tr>
                    <td><div class="cell-game"><img src="<?= e(game_image($g)) ?>" alt=""><div><strong><?= e($g['title']) ?></strong><div class="muted small"><?= e($g['developer']) ?></div></div></div></td>
                    <td><?= e($g['category_name']) ?></td>
                    <td><?= money($g['price']) ?></td>
                    <td><?= e(date('j M Y', strtotime($g['release_date']))) ?></td>
                    <td><?= $g['featured'] ? '<span class="badge badge-accent">Featured</span>' : '<span class="muted">—</span>' ?></td>
                    <td><?= $g['avg_rating'] !== null ? e($g['avg_rating']) . ' ★ (' . (int)$g['review_count'] . ')' : '<span class="muted">—</span>' ?></td>
                    <td class="right actions">
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('game.php?id=' . $g['id'])) ?>" target="_blank">View</a>
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/game-form.php?id=' . $g['id'])) ?>">Edit</a>
                        <form method="post" class="inline" data-confirm="Delete “<?= e($g['title']) ?>”? This cannot be undone.">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                            <button class="btn btn-danger-ghost btn-sm" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$games): ?><tr><td colspan="7" class="muted">No games found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
