<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$game = $id ? db_one('SELECT * FROM games WHERE id = ?', 'i', [$id]) : null;
if ($id && !$game) {
    flash('error', 'Game not found.');
    redirect('admin/games.php');
}
$cats = db_all('SELECT id, name FROM categories ORDER BY name');
$errors = [];
$f = $game ?: ['title' => '', 'description' => '', 'price' => '', 'category_id' => '', 'developer' => '', 'publisher' => '', 'release_date' => date('Y-m-d'), 'featured' => 0, 'image' => '', 'banner' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $f['title'] = trim((string)($_POST['title'] ?? ''));
    $f['description'] = trim((string)($_POST['description'] ?? ''));
    $f['price'] = trim((string)($_POST['price'] ?? ''));
    $f['category_id'] = (int)($_POST['category_id'] ?? 0);
    $f['developer'] = trim((string)($_POST['developer'] ?? ''));
    $f['publisher'] = trim((string)($_POST['publisher'] ?? ''));
    $f['release_date'] = trim((string)($_POST['release_date'] ?? ''));
    $f['featured'] = isset($_POST['featured']) ? 1 : 0;
    $imageUrl = trim((string)($_POST['image_url'] ?? ''));

    if (mb_strlen($f['title']) < 2 || mb_strlen($f['title']) > 120) $errors['title'] = 'Title must be 2–120 characters.';
    if (mb_strlen($f['description']) < 10 || mb_strlen($f['description']) > 3000) $errors['description'] = 'Description must be 10–3000 characters.';
    if (!is_numeric($f['price']) || (float)$f['price'] < 0.01 || (float)$f['price'] > 9999.99) $errors['price'] = 'Enter a price between 0.01 and 9999.99.';
    if (!db_val('SELECT COUNT(*) FROM categories WHERE id = ?', 'i', [$f['category_id']])) $errors['category_id'] = 'Choose a category.';
    if ($f['developer'] === '' || mb_strlen($f['developer']) > 100) $errors['developer'] = 'Enter the developer (max 100 characters).';
    if ($f['publisher'] === '' || mb_strlen($f['publisher']) > 100) $errors['publisher'] = 'Enter the publisher (max 100 characters).';
    $d = DateTime::createFromFormat('Y-m-d', $f['release_date']);
    if (!$d || $d->format('Y-m-d') !== $f['release_date']) $errors['release_date'] = 'Enter a valid date.';
    if ($imageUrl !== '' && !preg_match('#^https?://#i', $imageUrl)) $errors['image_url'] = 'The image URL must start with http:// or https://';

    // Optional cover upload (jpg, png, webp, max 2 MB)
    $newImage = null;
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors['image'] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors['image'] = 'The image must be smaller than 2 MB.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
            if (!$ext || !@getimagesize($file['tmp_name'])) {
                $errors['image'] = 'Only JPG, PNG or WebP images are allowed.';
            } else {
                $newImage = 'upload-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
            }
        }
    }

    if (!$errors) {
        $image = $game['image'] ?? '';
        if ($newImage) {
            move_uploaded_file($_FILES['image']['tmp_name'], ROOT_PATH . '/assets/images/games/' . $newImage);
            if (str_starts_with($image, 'upload-')) @unlink(ROOT_PATH . '/assets/images/games/' . basename($image));
            $image = $newImage;
        } elseif ($imageUrl !== '') {
            $image = $imageUrl;
        }
        $banner = $game['banner'] ?? '';
        if ($newImage || $imageUrl !== '') $banner = ''; // banner falls back to the cover
        $price = round((float)$f['price'], 2);
        try {
            if ($game) {
                db_exec(
                    'UPDATE games SET title=?, description=?, price=?, category_id=?, developer=?, publisher=?, release_date=?, featured=?, image=?, banner=? WHERE id=?',
                    'ssdisssissi',
                    [$f['title'], $f['description'], $price, $f['category_id'], $f['developer'], $f['publisher'], $f['release_date'], $f['featured'], $image, $banner, $id]
                );
                flash('success', 'Game updated.');
            } else {
                db_exec(
                    'INSERT INTO games (title, description, price, category_id, developer, publisher, release_date, featured, image, banner) VALUES (?,?,?,?,?,?,?,?,?,?)',
                    'ssdisssiss',
                    [$f['title'], $f['description'], $price, $f['category_id'], $f['developer'], $f['publisher'], $f['release_date'], $f['featured'], $image, $banner]
                );
                flash('success', 'Game added to the store.');
            }
            redirect('admin/games.php');
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $errors['general'] = 'Could not save the game. Please try again.';
        }
    }
}

$pageTitle = $game ? 'Edit game' : 'Add game';
$adminNav = 'games';
require __DIR__ . '/../includes/admin_header.php';
$err = fn($k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
?>
<?php if (isset($errors['general'])): ?><div class="alert alert-error"><?= e($errors['general']) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="panel form-grid" data-validate novalidate>
    <?= csrf_field() ?>
    <div class="field span-2<?= isset($errors['title']) ? ' has-error' : '' ?>"><label for="title">Title</label><input id="title" name="title" required minlength="2" maxlength="120" value="<?= e($f['title']) ?>"><?= $err('title') ?></div>
    <div class="field span-2<?= isset($errors['description']) ? ' has-error' : '' ?>"><label for="description">Description</label><textarea id="description" name="description" rows="5" required minlength="10" maxlength="3000"><?= e($f['description']) ?></textarea><?= $err('description') ?></div>
    <div class="field<?= isset($errors['price']) ? ' has-error' : '' ?>"><label for="price">Price (<?= e(CURRENCY) ?>)</label><input id="price" name="price" type="number" step="0.01" min="0.01" max="9999.99" required value="<?= e($f['price']) ?>"><?= $err('price') ?></div>
    <div class="field<?= isset($errors['category_id']) ? ' has-error' : '' ?>"><label for="category_id">Category</label>
        <select id="category_id" name="category_id" required><option value="">Choose…</option>
            <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$f['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select><?= $err('category_id') ?></div>
    <div class="field<?= isset($errors['developer']) ? ' has-error' : '' ?>"><label for="developer">Developer</label><input id="developer" name="developer" required maxlength="100" value="<?= e($f['developer']) ?>"><?= $err('developer') ?></div>
    <div class="field<?= isset($errors['publisher']) ? ' has-error' : '' ?>"><label for="publisher">Publisher</label><input id="publisher" name="publisher" required maxlength="100" value="<?= e($f['publisher']) ?>"><?= $err('publisher') ?></div>
    <div class="field<?= isset($errors['release_date']) ? ' has-error' : '' ?>"><label for="release_date">Release date</label><input id="release_date" name="release_date" type="date" required value="<?= e($f['release_date']) ?>"><?= $err('release_date') ?></div>
    <div class="field check-field"><label class="check"><input type="checkbox" name="featured" value="1" <?= $f['featured'] ? 'checked' : '' ?>> Show in the homepage hero and featured row</label></div>
    <div class="field<?= isset($errors['image']) ? ' has-error' : '' ?>"><label for="image">Cover image (JPG, PNG, WebP · max 2 MB)</label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" data-preview="#coverPreview"><?= $err('image') ?></div>
    <div class="field<?= isset($errors['image_url']) ? ' has-error' : '' ?>"><label for="image_url">…or image URL</label><input id="image_url" name="image_url" type="url" placeholder="https://…"><?= $err('image_url') ?></div>
    <div class="field span-2"><label>Current cover</label><img id="coverPreview" class="cover-preview" src="<?= e(game_image($f)) ?>" alt="Cover preview"></div>
    <div class="form-actions span-2"><button class="btn btn-primary" type="submit"><?= $game ? 'Save changes' : 'Add game' ?></button><a class="btn btn-ghost" href="<?= e(url('admin/games.php')) ?>">Cancel</a></div>
</form>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
