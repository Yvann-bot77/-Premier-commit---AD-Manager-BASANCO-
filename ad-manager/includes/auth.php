<?php
require_once __DIR__ . '/config.php';

session_start();

/**
 * Call at the top of every protected page.
 * Redirects to login.php if the user is not authenticated.
 */
function require_login(): void
{
    if (empty($_SESSION['ad_admin_logged_in']) || $_SESSION['ad_admin_logged_in'] !== true) {
        header('Location: /ad-manager/login.php?error=session');
        exit;
    }

    // Optional: regenerate session ID periodically to prevent fixation
    if (empty($_SESSION['last_regenerated']) || time() - $_SESSION['last_regenerated'] > 300) {
        session_regenerate_id(true);
        $_SESSION['last_regenerated'] = time();
    }
}

/**
 * Store the authenticated user in session.
 */
function login_user(string $username): void
{
    session_regenerate_id(true);
    $_SESSION['ad_admin_logged_in'] = true;
    $_SESSION['ad_admin_user']      = $username;
    $_SESSION['last_regenerated']   = time();
}

/**
 * Destroy the session (logout).
 */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/**
 * Return the currently logged-in username.
 */
function current_user(): string
{
    return $_SESSION['ad_admin_user'] ?? 'Inconnu';
}
