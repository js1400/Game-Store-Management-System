<?php
$pageTitle = 'Browse games';
$activeNav = 'browse';
require __DIR__ . '/includes/header.php';

$filters = [
    'q'        => trim((string)($_GET['q'] ?? '')),
    'category' => (int)($_GET['category'] ?? 0),
    'sort'     => (string)($_GET['sort'] ?? 'newest'),
    'page'     => (int)($_GET['page'] ?? 1),
];
$res  = fetch_games($filters);
$cats = all_categories();
$sorts = ['newest' => 'Newest first', 'rating' => 'Top rated', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'name' => 'Name A–Z'];
?>
<section class="container section">
    <div class="page-head">
        <h1>Browse games</h1>
        <p class="muted"><span id="resultCount"><?= (int)$res['total'] ?></span> game<?= $res['total'] === 1 ? '' : 's' ?> found</p>
    </div>

    <form id="filterForm" class="filter-bar" method="get" action="<?= e(url('games.php')) ?>">
        <div class="field-inline grow">
            <input type="search" name="q" id="filterQ" placeholder="Search by title or developer…" value="<?= e($filters['q']) ?>" aria-label="Search games">
        </div>
        <div class="field-inline">
            <select name="sort" id="filterSort" aria-label="Sort games">
                <?php foreach ($sorts as $k => $label): ?>
                    <option value="<?= e($k) ?>" <?= $filters['sort'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <input type="hidden" name="category" id="filterCat" value="<?= (int)$filters['category'] ?>">
        <button type="submit" class="btn btn-primary">Search</button>
    </form>

    <div class="chip-row" id="catChips">
        <a class="chip<?= $filters['category'] === 0 ? ' active' : '' ?>" data-cat="0" href="<?= e(url('games.php')) ?>">All</a>
        <?php foreach ($cats as $c): ?>
            <a class="chip<?= $filters['category'] === (int)$c['id'] ? ' active' : '' ?>" data-cat="<?= (int)$c['id'] ?>" href="<?= e(url('games.php?category=' . $c['id'])) ?>"><?= e($c['name']) ?></a>
        <?php endforeach; ?>
    </div>

    <div id="gameGridWrap" class="grid-wrap">
        <div id="gameGrid"><?= render_game_grid($res['games'], 'No games match your search') ?></div>
        <div class="grid-loading" hidden><div class="spinner"></div></div>
    </div>
    <div id="pagination"><?= render_pagination($res['page'], $res['pages'], ['q' => $filters['q'], 'category' => $filters['category'], 'sort' => $filters['sort'] === 'newest' ? '' : $filters['sort']]) ?></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
