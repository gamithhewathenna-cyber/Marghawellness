<?php
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));

require_once ROOT_PATH . '/config/config.php';
require_once ROOT_PATH . '/includes/Database.php';
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/content.php';
require_once ROOT_PATH . '/includes/settings.php';
require_once ROOT_PATH . '/config/navigation.php';
require_once ROOT_PATH . '/includes/sitemap.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL === '' ? '/' : BASE_URL . '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/*
 * Site-wide dash style: every long dash (— em dash, – en dash) on the public website
 * is shown as a short dash "-". Applied to everything sent to visitors — page text,
 * headings, titles, package content and form messages — including text saved in the
 * database. The admin is not affected, so stored text stays as written.
 */
if (!defined('ADMIN')) {
    ob_start(fn(string $html): string => short_dashes($html));
}
