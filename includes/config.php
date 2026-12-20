<?php
/**
 * GameStore configuration.
 * Default values match a fresh XAMPP install (user "root", empty password).
 * Change them here if your MySQL setup is different.
 */
define('SITE_NAME', 'GameStore');
define('CURRENCY', '$');

define('DB_HOST', getenv('GS_DB_HOST') ?: 'localhost');
define('DB_PORT', (int)(getenv('GS_DB_PORT') ?: 2306));
define('DB_USER', getenv('GS_DB_USER') ?: 'root');
define('DB_PASS', getenv('GS_DB_PASS') !== false ? getenv('GS_DB_PASS') : '');
define('DB_NAME', getenv('GS_DB_NAME') ?: 'gamestore');

define('GAMES_PER_PAGE', 12);
define('MAX_QTY', 5);
define('ROOT_PATH', dirname(__DIR__));

/** URL path of the project folder, e.g. "/GameStore_SEPM" under XAMPP htdocs, or "" when it is the web root. */
function compute_base_url(): string
{
    $root = rtrim(str_replace('\\', '/', ROOT_PATH), '/');
    $doc  = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    if ($doc !== '' && stripos($root, $doc) === 0) {
        return substr($root, strlen($doc));
    }
    return '/GameStore_SEPM';
}
define('BASE_URL', compute_base_url());
