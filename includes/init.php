<?php
/**
 * ============================================================================
 *  STARTUP     Loaded at the top of every page
 * ============================================================================
 *  Starts the session, connects to the database ($pdo) and loads the
 *  shared functions:
 *    helpers.php   every module (escaping, CSRF, dates, top bar choice)
 *    auth.php      Module 1.0 login and role checks
 *    teams.php     Module 4.0 team and player registration
 *    fixtures.php  Module 5.0 fixture and bracket generation
 *    results.php   Module 6.0 match results, cards and suspensions
 *    knockout.php  Module 7.0 knockout draw and moving winners on
 *    standings.php Module 8.0 group tables (also used by the knockout draw)
 *    portal.php    Module 8.0 public portal, standings and bracket display
 *    reports.php   Module 9.0 dashboard figures and reports
 * ============================================================================
 */
declare(strict_types=1);

$config = require __DIR__ . '/config.php';
if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_merge($config, require __DIR__ . '/config.local.php');
}

// URL path of the project folder, e.g. "/ligakita" in htdocs/ligakita, "" at the web root.
if ($config['base_url'] !== '') {
    define('BASE_URL', rtrim($config['base_url'], '/'));
} else {
    $root = str_replace('\\', '/', (string) realpath(dirname(__DIR__)));
    $docRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $base = ($docRoot !== '' && stripos($root, $docRoot) === 0) ? substr($root, strlen($docRoot)) : '';
    define('BASE_URL', rtrim($base, '/'));
}

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => BASE_URL . '/']);
session_name('ligakita');
session_start();

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $config['db_host'], $config['db_port'], $config['db_name']),
        $config['db_user'],
        $config['db_pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $ex) {
    http_response_code(500);
    exit('<h3>Cannot connect to the database.</h3><p>Check that MySQL is running, that database/ligakita.sql has been imported, '
        . 'and that the settings in includes/config.php are correct.</p>');
}

require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/teams.php';
require __DIR__ . '/fixtures.php';
require __DIR__ . '/results.php';
require __DIR__ . '/knockout.php';
require __DIR__ . '/standings.php';
require __DIR__ . '/portal.php';
require __DIR__ . '/reports.php';

start_due_competitions($pdo);   // upcoming -> ongoing on the start date (helpers.php [H])
