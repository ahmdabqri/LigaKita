<?php
/**
 * ============================================================================
 *  SETTINGS    Database connection
 * ============================================================================
 *  The defaults suit XAMPP and Laragon (MySQL user "root" with no password).
 *  To change them, copy this array into includes/config.local.php
 *  (ignored by Git) and change the values there.
 * ============================================================================
 */
return [
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'ligakita',
    'db_user' => 'root',
    'db_pass' => '',
    // Leave empty to detect the URL of the project folder automatically
    // (for example /ligakita when the project is in htdocs/ligakita).
    'base_url' => '',
];
