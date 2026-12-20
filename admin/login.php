<?php
require_once __DIR__ . '/../includes/functions.php';

if (is_admin()) {
    redirect('admin/index.php');
}
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $row = valid_email($email) ? db_one('SELECT id, password, role FROM users WHERE email = ?', 's', [$email]) : null;
    if ($row && password_verify($password, $row['password'])) {
        if ($row['role'] !== 'admin') {
            usleep(400000);
            $error = 'This account does not have administrator access.';
        } else {
            login_user((int)$row['id']);
            flash('success', 'Signed in to the admin dashboard.');
            redirect('admin/index.php');
        }
    } else {
        usleep(400000);
        $error = 'Incorrect email or password.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin sign in · <?= e(SITE_NAME) ?></title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@500;600;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin-login-body">
<div class="admin-login">
    <div class="auth-card">
        <a class="logo" href="<?= e(url('index.php')) ?>"><span>Game<b>Store</b></span><small class="admin-tag">Admin</small></a>
        <h1>Administrator sign in</h1>
        <p class="muted">Restricted area. Customers should use the <a href="<?= e(url('login.php')) ?>">regular sign in</a>.</p>
        <?php foreach (pull_flashes() as $fl): ?><div class="alert alert-<?= e($fl['type']) ?>"><?= e($fl['message']) ?></div><?php endforeach; ?>
        <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" data-validate novalidate>
            <?= csrf_field() ?>
            <div class="field"><label for="email">Admin email</label><input type="email" id="email" name="email" required value="<?= e($email) ?>" autocomplete="username"></div>
            <div class="field"><label for="password">Password</label>
                <div class="pw-wrap"><input type="password" id="password" name="password" required autocomplete="current-password"><button type="button" class="pw-toggle" aria-label="Show password">Show</button></div>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Sign in to dashboard</button>
        </form>
    </div>
</div>
<script>window.GS = {base: <?= json_encode(BASE_URL) ?>, csrf: <?= json_encode(csrf_token()) ?>, loggedIn: false, maxQty: 5, placeholder: <?= json_encode(asset('images/placeholder.svg')) ?>};</script>
<script src="<?= e(asset('js/jquery.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
