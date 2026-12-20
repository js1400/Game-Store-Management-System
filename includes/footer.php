</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="logo" href="<?= e(url('index.php')) ?>"><span>Game<b>Store</b></span></a>
            <p class="muted">A demo online game store built for the SEPM course project. Payments are simulated and no real purchases are made.</p>
        </div>
        <div>
            <h4>Shop</h4>
            <a href="<?= e(url('games.php')) ?>">Browse all games</a>
            <a href="<?= e(url('games.php?sort=newest')) ?>">New releases</a>
            <a href="<?= e(url('games.php?sort=rating')) ?>">Top rated</a>
        </div>
        <div>
            <h4>Account</h4>
            <a href="<?= e(url('profile.php')) ?>">Profile</a>
            <a href="<?= e(url('orders.php')) ?>">Purchase history</a>
            <a href="<?= e(url('wishlist.php')) ?>">Wishlist</a>
            <a href="<?= e(url('cart.php')) ?>">Cart</a>
        </div>
    </div>
    <div class="container footer-bottom">© <?= date('Y') ?> <?= e(SITE_NAME) ?> · Online Game Store Management System</div>
</footer>

<div class="toast-wrap" id="toasts" aria-live="polite"></div>

<script>
window.GS = {
    base: <?= json_encode(BASE_URL) ?>,
    csrf: <?= json_encode(csrf_token()) ?>,
    loggedIn: <?= json_encode(is_logged_in()) ?>,
    maxQty: <?= (int)MAX_QTY ?>,
    placeholder: <?= json_encode(asset('images/placeholder.svg')) ?>
};
</script>
<script src="<?= e(asset('js/jquery.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
