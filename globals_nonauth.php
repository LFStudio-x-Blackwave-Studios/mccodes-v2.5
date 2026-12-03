<?php
declare(strict_types=1);
ob_start();

/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com
 * License: MIT License
 */

// error_reporting(E_ALL);

// 1. Safely check PHP_SELF
if (str_contains($_SERVER['PHP_SELF'] ?? '', 'globals_nonauth.php')) {
    exit;
}

// 2. Only start or rename a session if none is active AND headers haven't been sent
/* 
if (headers_sent($file, $line)) {
    die("Headers already sent in {$file} on line {$line}");
}

*/



require_once __DIR__ . '/global_func.php';
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_name('MCCSID');
    set_session_cookie_params();
    session_start();
}

// 3. Safely handle session timeouts and ID rotation
if (session_status() === PHP_SESSION_ACTIVE) {
    $started = isset($_SESSION['started']) ? (int) $_SESSION['started'] : null;
    $now     = time();

    if ($started !== null && ($now - $started > 1200)) {
        // Session expired: clear, destroy, and start a fresh session cleanly
        $_SESSION = [];
        if (!headers_sent()) {
            session_destroy();
            session_name('MCCSID');
            set_session_cookie_params();
            session_start();
            session_regenerate_id(true);
        }
        $_SESSION['started'] = $now;
    } elseif ($started === null) {
        // Brand-new session
        $_SESSION['started'] = $now;
    } elseif (($now - $started > 180) && !headers_sent()) {
        // Rotate active session ID every 3 minutes
        session_regenerate_id(true);
        $_SESSION['started'] = $now;
    }
}

require_once __DIR__ . '/lib/basic_error_handler.php';
set_exception_handler('error_exception');

global $_CONFIG;
require __DIR__ . '/config.php';

if (!defined('MONO_ON')) {
    define('MONO_ON', 1);
}

$driver = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($_CONFIG['driver'] ?? 'mysqli'));
require __DIR__ . '/class/class_db_' . $driver . '.php';

$db = new database();
$db->configure(
    (string) ($_CONFIG['hostname'] ?? 'localhost'),
    (string) ($_CONFIG['username'] ?? ''),
    (string) ($_CONFIG['password'] ?? ''),
    (string) ($_CONFIG['database'] ?? '')
);
$db->connect();

$c     = $db->connection_id;
$set   = [];
$settq = $db->query('SELECT * FROM settings');

while ($r = $db->fetch_row($settq)) {
    if (isset($r['conf_name'])) {
        $set[$r['conf_name']] = $r['conf_value'] ?? '';
    }
}
