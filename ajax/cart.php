<?php
// Cart actions: add, update (quantity), remove.
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'message' => 'Invalid request.'], 405);
}
csrf_require(true);
$user = current_user();
if (!$user) {
    json_out(['ok' => false, 'message' => 'Please sign in to use the cart.', 'login' => url('login.php')], 401);
}

$action = $_POST['action'] ?? '';
$gameId = (int)($_POST['game_id'] ?? 0);
$game = db_one('SELECT id, title, price FROM games WHERE id = ?', 'i', [$gameId]);
if (!$game) {
    json_out(['ok' => false, 'message' => 'That game no longer exists.'], 404);
}

try {
    switch ($action) {
        case 'add':
            db_exec(
                'INSERT INTO cart (user_id, game_id, quantity) VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + 1, ?)',
                'iii',
                [$user['id'], $gameId, MAX_QTY]
            );
            $msg = '“' . $game['title'] . '” added to your cart.';
            break;

        case 'update':
            $qty = (int)($_POST['quantity'] ?? 1);
            if ($qty < 1 || $qty > MAX_QTY) {
                json_out(['ok' => false, 'message' => 'Quantity must be between 1 and ' . MAX_QTY . '.'], 422);
            }
            db_exec('UPDATE cart SET quantity = ? WHERE user_id = ? AND game_id = ?', 'iii', [$qty, $user['id'], $gameId]);
            $msg = 'Cart updated.';
            break;

        case 'remove':
            db_exec('DELETE FROM cart WHERE user_id = ? AND game_id = ?', 'ii', [$user['id'], $gameId]);
            $msg = '“' . $game['title'] . '” removed from your cart.';
            break;

        default:
            json_out(['ok' => false, 'message' => 'Unknown action.'], 400);
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    json_out(['ok' => false, 'message' => 'Something went wrong. Please try again.'], 500);
}

[$items, $total] = cart_items($user['id']);
$line = 0;
$qtyNow = 1;
foreach ($items as $it) {
    if ((int)$it['game_id'] === $gameId) {
        $line = $it['line_total'];
        $qtyNow = (int)$it['quantity'];
    }
}
json_out([
    'ok'         => true,
    'message'    => $msg,
    'cart_count' => cart_count(),
    'quantity'   => $qtyNow,
    'line_total' => money($line),
    'total'      => money($total),
    'empty'      => count($items) === 0,
]);
