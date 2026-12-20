<?php
// Live search dropdown: returns up to 6 matching games as JSON.
require_once __DIR__ . '/../includes/functions.php';

$q = trim((string)($_GET['q'] ?? ''));
if (mb_strlen($q) < 2) {
    json_out(['ok' => true, 'results' => []]);
}
$like = '%' . addcslashes($q, '%_\\') . '%';
$rows = db_all(
    'SELECT g.id, g.title, g.price, g.image, c.name AS category_name
     FROM games g JOIN categories c ON c.id = g.category_id
     WHERE g.title LIKE ? OR g.developer LIKE ?
     ORDER BY (g.title LIKE ?) DESC, g.title ASC LIMIT 6',
    'sss',
    [$like, $like, addcslashes($q, '%_\\') . '%']
);
$results = array_map(fn($g) => [
    'id'       => (int)$g['id'],
    'title'    => $g['title'],
    'price'    => money($g['price']),
    'category' => $g['category_name'],
    'image'    => game_image($g),
    'url'      => url('game.php?id=' . $g['id']),
], $rows);
json_out(['ok' => true, 'results' => $results]);
