<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('gamestore_sid');
    session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

const ORDER_STATUSES = ['Pending', 'Processing', 'Completed', 'Cancelled'];

/* ---------- Output / URL helpers ---------- */

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path): never
{
    $target = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function money($n): string
{
    return CURRENCY . number_format((float)$n, 2);
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

/** Only allow redirects to local paths (prevents open redirect). */
function safe_next(?string $next, string $fallback = 'index.php'): string
{
    if ($next && preg_match('#^[A-Za-z0-9_\-./?=&%]+$#', $next) && !str_contains($next, '..') && !str_starts_with($next, '//')) {
        return ltrim($next, '/');
    }
    return $fallback;
}

function game_image(array $g, string $field = 'image'): string
{
    $file = $g[$field] ?? '';
    if (($file === '' || $file === null) && $field === 'banner') {
        $file = $g['image'] ?? '';
    }
    if ($file === '' || $file === null) {
        return asset('images/placeholder.svg');
    }
    if (preg_match('#^https?://#', $file)) {
        return $file;
    }
    return asset('images/games/' . $file);
}

/* ---------- Flash messages ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function pull_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
}

/** Call at the top of any script that handles a POST. */
function csrf_require(bool $json = false): void
{
    if (!csrf_valid()) {
        if ($json) {
            json_out(['ok' => false, 'message' => 'Your session expired. Please refresh the page and try again.'], 419);
        }
        flash('error', 'Your session expired. Please try again.');
        $back = ltrim(substr($_SERVER['REQUEST_URI'] ?? '', strlen(BASE_URL)), '/');
        redirect(safe_next($back, 'index.php'));
    }
}

/* ---------- Authentication ---------- */

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $user = db_one('SELECT id, name, email, role, created_at FROM users WHERE id = ?', 'i', [(int)$_SESSION['user_id']]);
            if (!$user) {
                unset($_SESSION['user_id']);
            }
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

function login_user(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $id;
    unset($_SESSION['csrf']);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash('info', 'Please sign in to continue.');
        $next = ltrim(substr($_SERVER['REQUEST_URI'] ?? '', strlen(BASE_URL)), '/');
        redirect('login.php?next=' . urlencode($next));
    }
    return $u;
}

/** Protects every admin page. Customers are turned away, guests go to the admin login. */
function require_admin(): array
{
    $u = current_user();
    if (!$u) {
        redirect('admin/login.php');
    }
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        flash('error', 'You do not have permission to open the admin area.');
        redirect('index.php');
    }
    return $u;
}

/* ---------- Validation ---------- */

function valid_email(string $email): bool
{
    return (bool)filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 150;
}

function valid_password(string $pw): bool
{
    return strlen($pw) >= 8 && preg_match('/[A-Za-z]/', $pw) && preg_match('/\d/', $pw);
}

function luhn_valid(string $digits): bool
{
    $sum = 0;
    $alt = false;
    for ($i = strlen($digits) - 1; $i >= 0; $i--) {
        $n = (int)$digits[$i];
        if ($alt) {
            $n *= 2;
            if ($n > 9) {
                $n -= 9;
            }
        }
        $sum += $n;
        $alt = !$alt;
    }
    return $sum % 10 === 0;
}

/* ---------- Store data ---------- */

const GAME_SELECT = 'SELECT g.*, c.name AS category_name,
    (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.game_id = g.id) AS avg_rating,
    (SELECT COUNT(*) FROM reviews r WHERE r.game_id = g.id) AS review_count
    FROM games g JOIN categories c ON c.id = g.category_id';

function cart_count(): int
{
    $u = current_user();
    if (!$u) {
        return 0;
    }
    return (int)db_val('SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE user_id = ?', 'i', [$u['id']]);
}

function wishlist_ids(): array
{
    $u = current_user();
    if (!$u) {
        return [];
    }
    return array_map('intval', array_column(db_all('SELECT game_id FROM wishlist WHERE user_id = ?', 'i', [$u['id']]), 'game_id'));
}

function cart_game_ids(): array
{
    $u = current_user();
    if (!$u) {
        return [];
    }
    return array_map('intval', array_column(db_all('SELECT game_id FROM cart WHERE user_id = ?', 'i', [$u['id']]), 'game_id'));
}

/** Cart rows with game info and line totals, plus the cart total. */
function cart_items(int $userId): array
{
    $items = db_all(
        'SELECT ca.game_id, ca.quantity, g.title, g.price, g.image, c.name AS category_name
         FROM cart ca JOIN games g ON g.id = ca.game_id JOIN categories c ON c.id = g.category_id
         WHERE ca.user_id = ? ORDER BY ca.added_at DESC',
        'i',
        [$userId]
    );
    $total = 0.0;
    foreach ($items as &$it) {
        $it['line_total'] = round($it['price'] * $it['quantity'], 2);
        $total += $it['line_total'];
    }
    return [$items, round($total, 2)];
}

/**
 * Search / filter / sort / paginate games.
 * Filters: q, category, sort, page.
 */
function fetch_games(array $f): array
{
    $where = ['1=1'];
    $types = '';
    $params = [];
    $q = trim((string)($f['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $where[] = '(g.title LIKE ? OR g.developer LIKE ? OR g.publisher LIKE ?)';
        $types .= 'sss';
        array_push($params, $like, $like, $like);
    }
    $cat = (int)($f['category'] ?? 0);
    if ($cat > 0) {
        $where[] = 'g.category_id = ?';
        $types .= 'i';
        $params[] = $cat;
    }
    $order = match ($f['sort'] ?? 'newest') {
        'price_asc'  => 'g.price ASC, g.title ASC',
        'price_desc' => 'g.price DESC, g.title ASC',
        'name'       => 'g.title ASC',
        'rating'     => 'avg_rating IS NULL, avg_rating DESC, g.title ASC',
        default      => 'g.release_date DESC, g.id DESC',
    };
    $whereSql = implode(' AND ', $where);
    $total = (int)db_val("SELECT COUNT(*) FROM games g WHERE $whereSql", $types, $params);
    $pages = max(1, (int)ceil($total / GAMES_PER_PAGE));
    $page = min(max(1, (int)($f['page'] ?? 1)), $pages);
    $offset = ($page - 1) * GAMES_PER_PAGE;
    $games = db_all(
        GAME_SELECT . " WHERE $whereSql ORDER BY $order LIMIT " . GAMES_PER_PAGE . " OFFSET $offset",
        $types,
        $params
    );
    return ['games' => $games, 'total' => $total, 'pages' => $pages, 'page' => $page];
}

/* ---------- Reusable HTML fragments ---------- */

function stars_html(?float $rating, ?int $count = null): string
{
    if ($rating === null) {
        return '<span class="rating rating-none">No reviews yet</span>';
    }
    $full = (int)round($rating);
    $s = '<span class="rating" title="' . e($rating) . ' out of 5">';
    for ($i = 1; $i <= 5; $i++) {
        $s .= '<span class="star' . ($i <= $full ? ' on' : '') . '">★</span>';
    }
    $s .= '<span class="rating-num">' . e(number_format($rating, 1)) . '</span>';
    if ($count !== null) {
        $s .= '<span class="rating-count">(' . (int)$count . ')</span>';
    }
    return $s . '</span>';
}

function render_game_card(array $g, array $wished = [], array $inCart = []): string
{
    $id = (int)$g['id'];
    $isWished = in_array($id, $wished, true);
    $isInCart = in_array($id, $inCart, true);
    $link = url('game.php?id=' . $id);
    ob_start(); ?>
    <article class="game-card" data-game="<?= $id ?>">
        <a class="card-cover" href="<?= e($link) ?>">
            <img src="<?= e(game_image($g)) ?>" alt="<?= e($g['title']) ?> cover art" loading="lazy">
            <span class="card-tag"><?= e($g['category_name']) ?></span>
        </a>
        <button type="button" class="wish-btn js-wish<?= $isWished ? ' on' : '' ?>" data-id="<?= $id ?>"
                aria-label="<?= $isWished ? 'Remove from wishlist' : 'Add to wishlist' ?>" aria-pressed="<?= $isWished ? 'true' : 'false' ?>">
            <svg viewBox="0 0 24 24" width="20" height="20"><path d="M12 21s-7.5-4.6-9.6-9.1C.9 8.6 2.7 5 6.2 5c2 0 3.2 1 3.8 2 .6-1 1.8-2 3.8-2 3.5 0 5.3 3.6 3.8 6.9C19.5 16.4 12 21 12 21z"/></svg>
        </button>
        <div class="card-body">
            <h3 class="card-title"><a href="<?= e($link) ?>"><?= e($g['title']) ?></a></h3>
            <div class="card-meta"><?= stars_html($g['avg_rating'] !== null ? (float)$g['avg_rating'] : null, (int)$g['review_count']) ?></div>
            <div class="card-foot">
                <span class="price"><?= money($g['price']) ?></span>
                <?php if ($isInCart): ?>
                    <a href="<?= e(url('cart.php')) ?>" class="btn btn-sm btn-ghost js-add-cart in-cart" data-id="<?= $id ?>">In cart</a>
                <?php else: ?>
                    <button type="button" class="btn btn-sm btn-primary js-add-cart" data-id="<?= $id ?>">Add to cart</button>
                <?php endif; ?>
            </div>
        </div>
    </article>
    <?php
    return ob_get_clean();
}

function render_game_grid(array $games, string $emptyMsg = 'No games found.'): string
{
    if (!$games) {
        return '<div class="empty-state"><div class="empty-icon">🎮</div><h3>' . e($emptyMsg) . '</h3>'
            . '<p>Try a different search term or clear the filters.</p></div>';
    }
    $wished = wishlist_ids();
    $inCart = cart_game_ids();
    $html = '<div class="grid-games">';
    foreach ($games as $g) {
        $html .= render_game_card($g, $wished, $inCart);
    }
    return $html . '</div>';
}

function render_pagination(int $page, int $pages, array $query): string
{
    if ($pages <= 1) {
        return '';
    }
    $link = function (int $p, string $label, string $cls = '') use ($query) {
        $q = array_filter(array_merge($query, ['page' => $p > 1 ? $p : null]), fn($v) => $v !== null && $v !== '' && $v !== 0);
        return '<a class="page-link ' . $cls . '" data-page="' . $p . '" href="' . e(url('games.php') . ($q ? '?' . http_build_query($q) : '')) . '">' . $label . '</a>';
    };
    $out = '<nav class="pagination" aria-label="Pagination">';
    if ($page > 1) {
        $out .= $link($page - 1, '‹ Prev');
    }
    for ($i = 1; $i <= $pages; $i++) {
        $out .= $link($i, (string)$i, $i === $page ? 'active' : '');
    }
    if ($page < $pages) {
        $out .= $link($page + 1, 'Next ›');
    }
    return $out . '</nav>';
}

function status_badge(string $status): string
{
    $cls = ['Pending' => 'warn', 'Processing' => 'info', 'Completed' => 'ok', 'Cancelled' => 'bad'][$status] ?? 'info';
    return '<span class="badge badge-' . $cls . '">' . e($status) . '</span>';
}

function all_categories(): array
{
    return db_all('SELECT c.*, (SELECT COUNT(*) FROM games g WHERE g.category_id = c.id) AS game_count FROM categories c ORDER BY c.name');
}
