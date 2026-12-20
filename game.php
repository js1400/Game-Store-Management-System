<?php
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$game = db_one(GAME_SELECT . ' WHERE g.id = ?', 'i', [$id]);
if (!$game) {
    http_response_code(404);
    $pageTitle = 'Game not found';
    require __DIR__ . '/includes/header.php';
    echo '<section class="container section"><div class="empty-state"><div class="empty-icon">🕹️</div><h3>Game not found</h3><p>It may have been removed from the store.</p><a class="btn btn-primary" href="' . e(url('games.php')) . '">Browse games</a></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$user = current_user();

// Submit / update a review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'review') {
    csrf_require();
    if (!$user) {
        redirect('login.php?next=' . urlencode('game.php?id=' . $id));
    }
    $rating  = (int)($_POST['rating'] ?? 0);
    $comment = trim((string)($_POST['comment'] ?? ''));
    if ($rating < 1 || $rating > 5) {
        flash('error', 'Please choose a rating from 1 to 5 stars.');
    } elseif (mb_strlen($comment) < 5 || mb_strlen($comment) > 1000) {
        flash('error', 'Your review must be between 5 and 1000 characters.');
    } else {
        db_exec(
            'INSERT INTO reviews (game_id, user_id, rating, comment) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), created_at = NOW()',
            'iiis',
            [$id, $user['id'], $rating, $comment]
        );
        flash('success', 'Thanks! Your review has been saved.');
    }
    redirect('game.php?id=' . $id . '#reviews');
}

$pageTitle = $game['title'];
$activeNav = 'browse';
require __DIR__ . '/includes/header.php';

$reviews = db_all(
    'SELECT r.*, u.name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.game_id = ? ORDER BY r.created_at DESC',
    'i',
    [$id]
);
$myReview = null;
foreach ($reviews as $r) {
    if ($user && (int)$r['user_id'] === (int)$user['id']) {
        $myReview = $r;
    }
}
$related = db_all(GAME_SELECT . ' WHERE g.category_id = ? AND g.id <> ? ORDER BY g.release_date DESC LIMIT 4', 'ii', [$game['category_id'], $id]);
$wished  = wishlist_ids();
$inCart  = cart_game_ids();
$isWished = in_array($id, $wished, true);
$isInCart = in_array($id, $inCart, true);
?>
<section class="detail-hero">
    <img class="detail-bg" src="<?= e(game_image($game, 'banner')) ?>" alt="">
    <div class="hero-shade"></div>
    <div class="container detail-grid">
        <div class="detail-cover"><img src="<?= e(game_image($game)) ?>" alt="<?= e($game['title']) ?> cover art"></div>
        <div class="detail-info">
            <nav class="breadcrumb"><a href="<?= e(url('games.php')) ?>">Browse</a> / <a href="<?= e(url('games.php?category=' . $game['category_id'])) ?>"><?= e($game['category_name']) ?></a></nav>
            <h1><?= e($game['title']) ?></h1>
            <div class="detail-rating"><?= stars_html($game['avg_rating'] !== null ? (float)$game['avg_rating'] : null, (int)$game['review_count']) ?></div>
            <p class="detail-desc"><?= nl2br(e($game['description'])) ?></p>
            <div class="buy-box">
                <div class="price price-lg"><?= money($game['price']) ?></div>
                <div class="buy-actions">
                    <?php if ($isInCart): ?>
                        <a href="<?= e(url('cart.php')) ?>" class="btn btn-ghost js-add-cart in-cart" data-id="<?= $id ?>">In cart — view cart</a>
                    <?php else: ?>
                        <button type="button" class="btn btn-primary js-add-cart" data-id="<?= $id ?>">Add to cart</button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-ghost js-wish-text<?= $isWished ? ' on' : '' ?>" data-id="<?= $id ?>"><?= $isWished ? '♥ In wishlist' : '♡ Add to wishlist' ?></button>
                </div>
            </div>
            <dl class="facts">
                <div><dt>Developer</dt><dd><?= e($game['developer']) ?></dd></div>
                <div><dt>Publisher</dt><dd><?= e($game['publisher']) ?></dd></div>
                <div><dt>Release date</dt><dd><?= e(date('j M Y', strtotime($game['release_date']))) ?></dd></div>
                <div><dt>Category</dt><dd><?= e($game['category_name']) ?></dd></div>
            </dl>
        </div>
    </div>
</section>

<section class="container section" id="reviews">
    <div class="section-head"><h2>Player reviews</h2></div>
    <div class="reviews-layout">
        <div class="reviews-list">
            <?php if (!$reviews): ?>
                <div class="empty-state small"><h3>No reviews yet</h3><p>Be the first to share what you think.</p></div>
            <?php endif; ?>
            <?php foreach ($reviews as $r): ?>
                <article class="review">
                    <div class="review-head">
                        <span class="avatar"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></span>
                        <div><strong><?= e($r['name']) ?></strong><div class="muted small"><?= e(date('j M Y', strtotime($r['created_at']))) ?></div></div>
                        <div class="review-stars"><?= stars_html((float)$r['rating']) ?></div>
                    </div>
                    <p><?= nl2br(e($r['comment'])) ?></p>
                </article>
            <?php endforeach; ?>
        </div>

        <aside class="review-form card-box">
            <h3><?= $myReview ? 'Update your review' : 'Write a review' ?></h3>
            <?php if (!$user): ?>
                <p class="muted">Sign in to review this game.</p>
                <a class="btn btn-primary btn-block" href="<?= e(url('login.php?next=' . urlencode('game.php?id=' . $id))) ?>">Sign in</a>
            <?php else: ?>
                <form method="post" data-validate novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="review">
                    <div class="field">
                        <label>Your rating</label>
                        <div class="star-input">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= ($myReview && (int)$myReview['rating'] === $i) ? 'checked' : '' ?> required>
                                <label for="star<?= $i ?>" title="<?= $i ?> stars">★</label>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="field">
                        <label for="comment">Your review</label>
                        <textarea id="comment" name="comment" rows="4" required minlength="5" maxlength="1000" placeholder="What did you like or dislike?"><?= e($myReview['comment'] ?? '') ?></textarea>
                    </div>
                    <button class="btn btn-primary btn-block" type="submit">Submit review</button>
                </form>
            <?php endif; ?>
        </aside>
    </div>
</section>

<?php if ($related): ?>
<section class="container section">
    <div class="section-head"><h2>More in <?= e($game['category_name']) ?></h2></div>
    <div class="grid-games">
        <?php foreach ($related as $g) echo render_game_card($g, $wished, $inCart); ?>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
