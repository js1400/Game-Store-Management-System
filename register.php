<?php
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$old = ['name' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $pw = (string)($_POST['password'] ?? '');
    $pw2 = (string)($_POST['confirm'] ?? '');
    $old = ['name' => $name, 'email' => $email];

    if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
        $errors['name'] = 'Enter your name (2–60 characters).';
    }
    if (!valid_email($email)) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (!valid_password($pw)) {
        $errors['password'] = 'Use at least 8 characters with a letter and a number.';
    }
    if ($pw !== $pw2) {
        $errors['confirm'] = 'Passwords do not match.';
    }
    if (!$errors && db_val('SELECT COUNT(*) FROM users WHERE email = ?', 's', [$email])) {
        $errors['email'] = 'An account with this email already exists.';
    }
    if (!$errors) {
        try {
            db_exec('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, \'customer\')', 'sss', [$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
            login_user(db_insert_id());
            flash('success', 'Account created. Welcome to GameStore!');
            redirect('index.php');
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $errors['email'] = 'Could not create the account. Please try again.';
        }
    }
}

$pageTitle = 'Create account';
$bodyClass = 'auth-page';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-wrap">
    <div class="auth-art" style="background-image:url('<?= e(asset('images/games/hollow-kingdoms-banner.svg')) ?>')">
        <div class="auth-art-inner">
            <h2>Join the store. Keep every game in one place.</h2>
            <p>Free account — wishlist games, track orders and leave reviews.</p>
        </div>
    </div>
    <div class="auth-panel">
        <div class="auth-card">
            <h1>Create account</h1>
            <p class="muted">Already registered? <a href="<?= e(url('login.php')) ?>">Sign in</a></p>
            <form method="post" data-validate novalidate>
                <?= csrf_field() ?>
                <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>">
                    <label for="name">Full name</label>
                    <input type="text" id="name" name="name" required minlength="2" maxlength="60" autocomplete="name" value="<?= e($old['name']) ?>">
                    <?php if (isset($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?>
                </div>
                <div class="field<?= isset($errors['email']) ? ' has-error' : '' ?>">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required autocomplete="email" value="<?= e($old['email']) ?>">
                    <?php if (isset($errors['email'])): ?><span class="field-error"><?= e($errors['email']) ?></span><?php endif; ?>
                </div>
                <div class="field<?= isset($errors['password']) ? ' has-error' : '' ?>">
                    <label for="password">Password</label>
                    <div class="pw-wrap">
                        <input type="password" id="password" name="password" required minlength="8" data-rule="password" autocomplete="new-password">
                        <button type="button" class="pw-toggle" aria-label="Show password">Show</button>
                    </div>
                    <div class="pw-meter" aria-hidden="true"><span></span></div>
                    <?php if (isset($errors['password'])): ?><span class="field-error"><?= e($errors['password']) ?></span><?php endif; ?>
                </div>
                <div class="field<?= isset($errors['confirm']) ? ' has-error' : '' ?>">
                    <label for="confirm">Confirm password</label>
                    <input type="password" id="confirm" name="confirm" required data-match="#password" autocomplete="new-password">
                    <?php if (isset($errors['confirm'])): ?><span class="field-error"><?= e($errors['confirm']) ?></span><?php endif; ?>
                </div>
                <button class="btn btn-primary btn-block" type="submit">Create account</button>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
