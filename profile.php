<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = $_POST['action'] ?? '';
    if ($action === 'details') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            $errors['name'] = 'Enter your name (2–60 characters).';
        }
        if (!valid_email($email)) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif (db_val('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', 'si', [$email, $user['id']])) {
            $errors['email'] = 'That email is already used by another account.';
        }
        if (!$errors) {
            db_exec('UPDATE users SET name = ?, email = ? WHERE id = ?', 'ssi', [$name, $email, $user['id']]);
            flash('success', 'Profile updated.');
            redirect('profile.php');
        }
    } elseif ($action === 'password') {
        $row = db_one('SELECT password FROM users WHERE id = ?', 'i', [$user['id']]);
        $cur = (string)($_POST['current'] ?? '');
        $new = (string)($_POST['new'] ?? '');
        $conf = (string)($_POST['confirm'] ?? '');
        if (!password_verify($cur, $row['password'])) {
            $errors['current'] = 'Your current password is incorrect.';
        }
        if (!valid_password($new)) {
            $errors['new'] = 'Use at least 8 characters with a letter and a number.';
        }
        if ($new !== $conf) {
            $errors['confirm'] = 'Passwords do not match.';
        }
        if (!$errors) {
            db_exec('UPDATE users SET password = ? WHERE id = ?', 'si', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('success', 'Password changed.');
            redirect('profile.php');
        }
    }
}

$stats = db_one(
    "SELECT (SELECT COUNT(*) FROM orders WHERE user_id = ? AND status <> 'Cancelled') AS orders,
            (SELECT COALESCE(SUM(total), 0) FROM orders WHERE user_id = ? AND status <> 'Cancelled') AS spent,
            (SELECT COUNT(*) FROM wishlist WHERE user_id = ?) AS wishes",
    'iii',
    [$user['id'], $user['id'], $user['id']]
);
$pageTitle = 'My profile';
require __DIR__ . '/includes/header.php';
?>
<section class="container section narrow">
    <div class="profile-head">
        <span class="avatar avatar-lg"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
        <div>
            <h1><?= e($user['name']) ?></h1>
            <p class="muted"><?= e($user['email']) ?> · Member since <?= e(date('M Y', strtotime($user['created_at']))) ?> · <?= e(ucfirst($user['role'])) ?></p>
        </div>
    </div>
    <div class="stat-row">
        <div class="stat"><strong><?= (int)$stats['orders'] ?></strong><span>Orders</span></div>
        <div class="stat"><strong><?= money($stats['spent']) ?></strong><span>Total spent</span></div>
        <div class="stat"><strong><?= (int)$stats['wishes'] ?></strong><span>Wishlist</span></div>
    </div>

    <div class="two-col">
        <form method="post" class="card-box" data-validate novalidate>
            <h3>Account details</h3>
            <?= csrf_field() ?><input type="hidden" name="action" value="details">
            <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>">
                <label for="name">Full name</label>
                <input id="name" name="name" required minlength="2" maxlength="60" value="<?= e($_POST['name'] ?? $user['name']) ?>">
                <?php if (isset($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?>
            </div>
            <div class="field<?= isset($errors['email']) ? ' has-error' : '' ?>">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required value="<?= e($_POST['email'] ?? $user['email']) ?>">
                <?php if (isset($errors['email'])): ?><span class="field-error"><?= e($errors['email']) ?></span><?php endif; ?>
            </div>
            <button class="btn btn-primary" type="submit">Save changes</button>
        </form>

        <form method="post" class="card-box" data-validate novalidate>
            <h3>Change password</h3>
            <?= csrf_field() ?><input type="hidden" name="action" value="password">
            <div class="field<?= isset($errors['current']) ? ' has-error' : '' ?>">
                <label for="current">Current password</label>
                <input type="password" id="current" name="current" required autocomplete="current-password">
                <?php if (isset($errors['current'])): ?><span class="field-error"><?= e($errors['current']) ?></span><?php endif; ?>
            </div>
            <div class="field<?= isset($errors['new']) ? ' has-error' : '' ?>">
                <label for="new">New password</label>
                <input type="password" id="new" name="new" required minlength="8" data-rule="password" autocomplete="new-password">
                <?php if (isset($errors['new'])): ?><span class="field-error"><?= e($errors['new']) ?></span><?php endif; ?>
            </div>
            <div class="field<?= isset($errors['confirm']) ? ' has-error' : '' ?>">
                <label for="confirm2">Confirm new password</label>
                <input type="password" id="confirm2" name="confirm" required data-match="#new" autocomplete="new-password">
                <?php if (isset($errors['confirm'])): ?><span class="field-error"><?= e($errors['confirm']) ?></span><?php endif; ?>
            </div>
            <button class="btn btn-primary" type="submit">Update password</button>
        </form>
    </div>
    <div class="btn-row">
        <a class="btn btn-ghost" href="<?= e(url('orders.php')) ?>">Purchase history</a>
        <a class="btn btn-ghost" href="<?= e(url('wishlist.php')) ?>">Wishlist</a>
        <a class="btn btn-danger-ghost" href="<?= e(url('logout.php')) ?>" data-confirm="Sign out of GameStore?">Sign out</a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
