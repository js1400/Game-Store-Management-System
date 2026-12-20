<?php
require_once __DIR__ . '/includes/functions.php';

$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '', '');
if (is_logged_in()) {
    redirect($next ?: (is_admin() ? 'admin/index.php' : 'index.php'));
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!valid_email($email) || $password === '') {
        $error = 'Enter a valid email address and your password.';
    } else {
        $row = db_one('SELECT id, password, role FROM users WHERE email = ?', 's', [$email]);
        if ($row && password_verify($password, $row['password'])) {
            if (password_needs_rehash($row['password'], PASSWORD_DEFAULT)) {
                db_exec('UPDATE users SET password = ? WHERE id = ?', 'si', [password_hash($password, PASSWORD_DEFAULT), $row['id']]);
            }
            login_user((int)$row['id']);
            flash('success', 'Welcome back!');
            redirect($next ?: ($row['role'] === 'admin' ? 'admin/index.php' : 'index.php'));
        }
        usleep(400000); // slow down password guessing a little
        $error = 'Incorrect email or password.';
    }
}

$pageTitle = 'Sign in';
$bodyClass = 'auth-page';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-wrap">
    <div class="auth-art" style="background-image:url('<?= e(asset('images/games/neon-drifter-banner.svg')) ?>')">
        <div class="auth-art-inner">
            <h2>Your next favourite game is a click away.</h2>
            <p>Sign in to pick up your cart, wishlist and purchase history.</p>
        </div>
    </div>
    <div class="auth-panel">
        <div class="auth-card">
            <h1>Sign in</h1>
            <p class="muted">New here? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
            <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
            <form method="post" data-validate novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="next" value="<?= e($next) ?>">
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required autocomplete="email" value="<?= e($email) ?>" placeholder="you@example.com">
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <div class="pw-wrap">
                        <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Your password">
                        <button type="button" class="pw-toggle" aria-label="Show password">Show</button>
                    </div>
                </div>
                <button class="btn btn-primary btn-block" type="submit">Sign in</button>
            </form>
            <p class="auth-foot muted small">Store administrator? <a href="<?= e(url('admin/login.php')) ?>">Use the admin sign-in</a></p>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
