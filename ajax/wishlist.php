<?php
// Toggle a game in the wishlist.
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'message' => 'Invalid request.'], 405);
}
csrf_require(true);
$user = current_user();
if (!$user) {
    json_out(['ok' => false, 'message' => 'Please sign in to use your wishlist.', 'login' => url('login.php')], 401);
}
$gameId = (int)($_POST['game_id'] ?? 0);
$game = db_one('SELECT id, title FROM games WHERE id = ?', 'i', [$gameId]);
if (!$game) {
    json_out(['ok' => false, 'message' => 'That game no longer exists.'], 404);
}

try {
    $exists = db_val('SELECT COUNT(*) FROM wishlist WHERE user_id = ? AND game_id = ?', 'ii', [$user['id'], $gameId]);
    if ($exists) {
        db_exec('DELETE FROM wishlist WHERE user_id = ? AND game_id = ?', 'ii', [$user['id'], $gameId]);
        $wished = false;
        $msg = 'Removed from your wishlist.';
    } else {
        db_exec('INSERT IGNORE INTO wishlist (user_id, game_id) VALUES (?, ?)', 'ii', [$user['id'], $gameId]);
        $wished = true;
        $msg = '“' . $game['title'] . '” added to your wishlist.';
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    json_out(['ok' => false, 'message' => 'Something went wrong. Please try again.'], 500);
}
json_out(['ok' => true, 'wished' => $wished, 'message' => $msg,
    'count' => (int)db_val('SELECT COUNT(*) FROM wishlist WHERE user_id = ?', 'i', [$user['id']])]);
