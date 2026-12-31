<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

if (isPost() && Security::verifyCsrf()) {
    $uid = AuthService::id();
    if ($uid) {
        auditLog($uid, 'USER_LOGOUT', 'user', $uid, 'Signed out.');
    }
    AuthService::logout();
    session_start();
    setFlash('info', 'You have been signed out safely.');
}

redirect(url('login.php'));
