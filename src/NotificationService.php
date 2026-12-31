<?php
declare(strict_types=1);

/**
 * Layer 2 — In-System Notification Service
 */
final class NotificationService
{
    public static function create(
        int $userId,
        string $title,
        string $message,
        string $type = 'info',
        ?string $linkUrl = null
    ): void {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO notifications (user_id, type, title, message, link_url)
             VALUES (:user_id, :type, :title, :message, :link_url)'
        );
        $stmt->execute([
            ':user_id'  => $userId,
            ':type'     => mb_substr($type, 0, 40),
            ':title'    => mb_substr($title, 0, 140),
            ':message'  => $message,
            ':link_url' => $linkUrl ? mb_substr($linkUrl, 0, 255) : null,
        ]);
    }

    public static function notifyAdmins(string $title, string $message, string $type = 'admin', ?string $linkUrl = null): void
    {
        $pdo = Database::getConnection();
        $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $adminId) {
            self::create((int) $adminId, $title, $message, $type, $linkUrl);
        }
    }

    public static function unreadCount(int $userId): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
        $stmt->execute([':uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public static function getForUser(int $userId, int $limit = 40): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT :lim'
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function markAsRead(int $notificationId, int $userId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid'
        );
        return $stmt->execute([':id' => $notificationId, ':uid' => $userId]);
    }

    public static function markAllRead(int $userId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0');
        $stmt->execute([':uid' => $userId]);
    }
}
