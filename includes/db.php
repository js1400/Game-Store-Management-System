<?php
require_once __DIR__ . '/config.php';

// Make mysqli throw exceptions so every error can be handled in one place.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function db(): mysqli
{
    static $conn = null;
    if ($conn === null) {
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
            $conn->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $e) {
            error_log('GameStore DB connection failed: ' . $e->getMessage());
            http_response_code(500);
            $msg = 'Could not connect to the database. Start MySQL in XAMPP and import database/gamestore.sql (see README.md).';
            $wantsJson = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) || str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/ajax/'));
            if ($wantsJson) {
                header('Content-Type: application/json');
                echo json_encode(['ok' => false, 'message' => $msg]);
            } else {
                echo '<!doctype html><meta charset="utf-8"><title>Database error</title>'
                   . '<body style="font-family:system-ui;background:#0b0a16;color:#eceaff;display:grid;place-items:center;min-height:100vh;margin:0">'
                   . '<div style="max-width:520px;padding:32px;border:1px solid #2c2756;border-radius:14px;background:#171430">'
                   . '<h1 style="margin-top:0">Database unavailable</h1><p>' . htmlspecialchars($msg) . '</p>'
                   . '<p style="color:#9b97c4;font-size:14px">Details: ' . htmlspecialchars($e->getMessage()) . '</p></div></body>';
            }
            exit;
        }
    }
    return $conn;
}

/** Run a prepared statement. $types uses mysqli notation (s, i, d). */
function db_query(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

function db_all(string $sql, string $types = '', array $params = []): array
{
    $stmt = db_query($sql, $types, $params);
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function db_one(string $sql, string $types = '', array $params = []): ?array
{
    $rows = db_all($sql, $types, $params);
    return $rows[0] ?? null;
}

function db_val(string $sql, string $types = '', array $params = [])
{
    $row = db_one($sql, $types, $params);
    return $row ? array_values($row)[0] : null;
}

/** Execute INSERT/UPDATE/DELETE and return affected rows. */
function db_exec(string $sql, string $types = '', array $params = []): int
{
    $stmt = db_query($sql, $types, $params);
    $n = $stmt->affected_rows;
    $stmt->close();
    return $n;
}

function db_insert_id(): int
{
    return (int)db()->insert_id;
}
