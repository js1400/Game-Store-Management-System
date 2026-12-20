<?php
// Dynamic filtering for the Browse page: returns rendered HTML fragments.
require_once __DIR__ . '/../includes/functions.php';

$filters = [
    'q'        => trim((string)($_GET['q'] ?? '')),
    'category' => (int)($_GET['category'] ?? 0),
    'sort'     => (string)($_GET['sort'] ?? 'newest'),
    'page'     => (int)($_GET['page'] ?? 1),
];
$res = fetch_games($filters);
json_out([
    'ok'         => true,
    'count'      => $res['total'],
    'html'       => render_game_grid($res['games'], 'No games match your search'),
    'pagination' => render_pagination($res['page'], $res['pages'], ['q' => $filters['q'], 'category' => $filters['category'], 'sort' => $filters['sort'] === 'newest' ? '' : $filters['sort']]),
]);
