<?php
$pageTitle = 'Categories';
$adminNav = 'categories';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = $_POST['action'] ?? '';
    $name = trim((string)($_POST['name'] ?? ''));
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($action === 'add' || $action === 'rename') {
            if (mb_strlen($name) < 2 || mb_strlen($name) > 50) {
                flash('error', 'Category name must be 2–50 characters.');
            } elseif (db_val('SELECT COUNT(*) FROM categories WHERE name = ? AND id <> ?', 'si', [$name, $id])) {
                flash('error', 'A category with that name already exists.');
            } elseif ($action === 'add') {
                db_exec('INSERT INTO categories (name) VALUES (?)', 's', [$name]);
                flash('success', 'Category added.');
            } else {
                db_exec('UPDATE categories SET name = ? WHERE id = ?', 'si', [$name, $id]);
                flash('success', 'Category renamed.');
            }
        } elseif ($action === 'delete') {
            $n = (int)db_val('SELECT COUNT(*) FROM games WHERE category_id = ?', 'i', [$id]);
            if ($n > 0) {
                flash('error', "Can't delete a category that still has $n game(s). Move or delete those games first.");
            } else {
                db_exec('DELETE FROM categories WHERE id = ?', 'i', [$id]);
                flash('success', 'Category deleted.');
            }
        }
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        flash('error', 'Could not update categories. Please try again.');
    }
    redirect('admin/categories.php');
}

require __DIR__ . '/../includes/admin_header.php';
$cats = all_categories();
?>
<div class="admin-cols">
    <section class="panel">
        <div class="panel-head"><h2>All categories</h2></div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Name</th><th>Games</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($cats as $c): ?>
                <tr>
                    <td>
                        <form method="post" class="inline-edit" data-validate novalidate>
                            <?= csrf_field() ?><input type="hidden" name="action" value="rename"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <input name="name" value="<?= e($c['name']) ?>" required minlength="2" maxlength="50" aria-label="Category name">
                            <button class="btn btn-ghost btn-sm" type="submit">Rename</button>
                        </form>
                    </td>
                    <td><a href="<?= e(url('games.php?category=' . $c['id'])) ?>"><?= (int)$c['game_count'] ?></a></td>
                    <td class="right">
                        <form method="post" class="inline" data-confirm="Delete the “<?= e($c['name']) ?>” category?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <button class="btn btn-danger-ghost btn-sm" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Add category</h2></div>
        <form method="post" data-validate novalidate>
            <?= csrf_field() ?><input type="hidden" name="action" value="add">
            <div class="field"><label for="name">Name</label><input id="name" name="name" required minlength="2" maxlength="50" placeholder="e.g. Puzzle"></div>
            <button class="btn btn-primary" type="submit">Add category</button>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
