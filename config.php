<?php
/* ------------------------------------------------------------
 * Database configuration - change these to match your MySQL
 * ------------------------------------------------------------ */
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'db_cls');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

session_start();

try {
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $ex) {
    http_response_code(500);
    die('<h2 style="font-family:sans-serif;color:#b91c1c">Database connection failed</h2>'
      . '<p style="font-family:sans-serif">Import <b>db_cls.sql</b> and check the settings in <b>config.php</b>.</p>'
      . '<pre>' . htmlspecialchars($ex->getMessage()) . '</pre>');
}

require_once __DIR__ . '/includes/functions.php';
