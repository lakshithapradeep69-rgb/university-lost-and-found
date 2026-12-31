<?php
declare(strict_types=1);

/**
 * REST API Endpoint: /api/notifications.php
 * GET  -> Unread count and notifications for current user
 * POST -> Mark single notification or all as read
 */
require_once dirname(__DIR__) . '/src/bootstrap.php';

if (!AuthService::check()) {
    jsonResponse(['ok' => false, 'error' => 'Authentication required.'], 401);
}

$uid = (int) AuthService::id();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    jsonResponse([
        'ok'           => true,
        'unread_count' => NotificationService::unreadCount($uid),
        'data'         => NotificationService::getForUser($uid, 30),
    ]);
}

if ($method === 'POST') {
    $raw = json_decode((string) file_get_contents('php://input'), true);
    $input = is_array($raw) ? $raw : $_POST;
    if (!empty($input['mark_all'])) {
        NotificationService::markAllRead($uid);
        jsonResponse(['ok' => true, 'unread_count' => 0]);
    }
    if (!empty($input['id'])) {
        NotificationService::markAsRead((int) $input['id'], $uid);
        jsonResponse(['ok' => true, 'unread_count' => NotificationService::unreadCount($uid)]);
    }
    jsonResponse(['ok' => false, 'error' => 'Specify id or mark_all=true.'], 422);
}

jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);
