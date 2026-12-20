<?php
$pageTitle = 'Home';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';

$featured = db_all(GAME_SELECT . ' WHERE g.featured = 1 ORDER BY g.release_date DESC LIMIT 5');
$newest   = db_all(GAME_SELECT . ' ORDER BY g.release_date DESC, g.id DESC LIMIT 4');
$best     = db_all(GAME_SELECT . ' WHERE g.id IN (SELECT game_id FROM (SELECT oi.game_id FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.status <> \'Cancelled\' GROUP BY oi.game_id ORDER BY SUM(oi.quantity) DESC LIMIT 4) t)');
$cats     = all_categories();
$wished   = wishlist_ids();
$inCart   = cart_game_ids();
?>
<?php if ($featured): ?>
<section class="hero" id="hero" aria-label="Featured games">
    <?php foreach ($featured as $i => $g): ?>
        <div class="hero-slide<?= $i === 0 ? ' active' : '' ?>">
            <img class="hero-bg" src="<?= e(game_image($g, 'banner') ) ?>" alt="" <?= $i > 0 ? 'loading="lazy"' : '' ?>>
            <div class="hero-shade"></div>
            <div class="container hero-content">
                <span class="badge badge-accent">Featured · <?= e($g['category_name']) ?></span>
                <h1><?= e($g['title']) ?></h1>
                <p><?= e(mb_strimwidth($g['description'], 0, 170, '…')) ?></p>
                <div class="hero-cta">
                    <a class="btn btn-primary" href="<?= e(url('game.php?id=' . $g['id'])) ?>">View game · <?= money($g['price']) ?></a>
                    <button type="button" class="btn btn-ghost js-add-cart<?= in_array((int)$g["id"], $inCart, true) ? " in-cart" : "" ?>" data-id="<?= (int)$g["id"] ?>"><?= in_array((int)$g["id"], $inCart, true) ? "In cart" : "Add to cart" ?></button>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (count($featured) > 1): ?>
        <div class="hero-dots" role="tablist" aria-label="Choose featured game">
            <?php foreach ($featured as $i => $g): ?>
                <button type="button" class="hero-dot<?= $i === 0 ? ' active' : '' ?>" data-slide="<?= $i ?>" aria-label="Show <?= e($g['title']) ?>"></button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="container section">
    <div class="chip-row">
        <?php foreach ($cats as $c): ?>
            <a class="chip" href="<?= e(url('games.php?category=' . $c['id'])) ?>"><?= e($c['name']) ?> <small><?= (int)$c['game_count'] ?></small></a>
        <?php endforeach; ?>
    </div>
</section>

<section class="container section">
    <div class="section-head"><h2>Featured &amp; recommended</h2><a href="<?= e(url('games.php')) ?>" class="link-more">See all games</a></div>
    <div class="grid-games">
        <?php foreach (array_slice($featured, 0, 4) as $g) echo render_game_card($g, $wished, $inCart); ?>
    </div>
</section>

<section class="container section">
    <div class="promo">
        <div>
            <h2>Build your wishlist, buy when it suits you</h2>
            <p>Create a free account to save games, keep a cart and see your full purchase history in one place.</p>
        </div>
        <?php if (!is_logged_in()): ?>
            <a class="btn btn-primary" href="<?= e(url('register.php')) ?>">Create free account</a>
        <?php else: ?>
            <a class="btn btn-primary" href="<?= e(url('wishlist.php')) ?>">Open my wishlist</a>
        <?php endif; ?>
    </div>
</section>

<section class="container section">
    <div class="section-head"><h2>New releases</h2><a href="<?= e(url('games.php?sort=newest')) ?>" class="link-more">More new games</a></div>
    <div class="grid-games">
        <?php foreach ($newest as $g) echo render_game_card($g, $wished, $inCart); ?>
    </div>
</section>

<?php if ($best): ?>
<section class="container section">
    <div class="section-head"><h2>Best sellers</h2></div>
    <div class="grid-games">
        <?php foreach ($best as $g) echo render_game_card($g, $wished, $inCart); ?>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
