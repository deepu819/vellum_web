<?php
/**
 * VELLUM — sign out.
 * Destroys the session completely (data + cookie) before redirecting.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool)$p['secure'], (bool)$p['httponly']);
}

session_destroy();
session_start();
flash('ok', 'You have been signed out.');
redirect('index.php');
