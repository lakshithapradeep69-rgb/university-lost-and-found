<?php
declare(strict_types=1);

/**
 * Application Bootstrap — Loads config, database layer, session hardening, and services.
 */
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => BASE_PATH !== '' ? BASE_PATH : '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        ]);
    }
    session_start();
}

require_once __DIR__ . '/Security.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/NotificationService.php';
require_once __DIR__ . '/AuthService.php';
require_once __DIR__ . '/SmartMatcher.php';
require_once __DIR__ . '/ItemService.php';
require_once __DIR__ . '/ClaimService.php';
require_once __DIR__ . '/AdminService.php';

// Gracefully prompt user to run setup.php if database is not yet initialized
$currentScriptName = basename($_SERVER['PHP_SELF'] ?? '');
if ($currentScriptName !== 'setup.php' && !Database::isInstalled()) {
    if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
        jsonResponse(['ok' => false, 'error' => 'Database is not initialized. Visit /setup.php first.'], 503);
    }
    redirect(url('setup.php'));
}
