<?php
/**
 * ============================================================================
 *  MODULE 1.0  User Management
 *  PROGRAM     lk_1001 Log in and log out                    (DFD 1.1)
 *  USER        Administrator, team manager
 * ============================================================================
 *  Log out: clears the session and returns to the login page.
 * ============================================================================
 */
require __DIR__ . '/includes/init.php';
check_csrf();
$_SESSION = [];
session_regenerate_id(true); // new session ID, the old session is deleted
flash('success', 'You have logged out.');
redirect('login.php');
