<?php
declare(strict_types=1);

/**
 * Layer 2 — Administrator Analytics & Management Service
 */
final class AdminService
{
    public static function getDashboardStats(): array
    {
        $pdo = Database::getConnection();

        $totalUsers    = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $totalItems    = (int) $pdo->query('SELECT COUNT(*) FROM items')->fetchColumn();
        $lostCount     = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE type = 'Lost'")->fetchColumn();
        $foundCount    = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE type = 'Found'")->fetchColumn();
        $matchedCount  = (int) $pdo->query("SELECT COUNT(*) FROM item_matches WHERE is_dismissed = 0")->fetchColumn();
        $returnedCount = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'Claimed/Returned'")->fetchColumn();
        $pendingClaims = (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE status IN ('Pending', 'Under Review')")->fetchColumn();
        $approvedClaims= (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE status = 'Approved'")->fetchColumn();

        $statusBreakdown = [];
        $rows = $pdo->query('SELECT status, COUNT(*) AS cnt FROM items GROUP BY status')->fetchAll();
        foreach (ITEM_STATUSES as $st) {
            $statusBreakdown[$st] = 0;
        }
        foreach ($rows as $row) {
            $statusBreakdown[$row['status']] = (int) $row['cnt'];
        }

        $categoryStats = $pdo->query(
            'SELECT c.name, COUNT(i.id) AS cnt
             FROM categories c
             LEFT JOIN items i ON i.category_id = c.id
             GROUP BY c.id, c.name
             ORDER BY cnt DESC, c.name ASC
             LIMIT 7'
        )->fetchAll();

        $recoveryRate = $totalItems > 0 ? round(($returnedCount / $totalItems) * 100) : 0;

        return [
            'total_users'     => $totalUsers,
            'total_items'     => $totalItems,
            'lost_count'      => $lostCount,
            'found_count'     => $foundCount,
            'matched_count'   => $matchedCount,
            'returned_count'  => $returnedCount,
            'pending_claims'  => $pendingClaims,
            'approved_claims' => $approvedClaims,
            'recovery_rate'   => $recoveryRate,
            'status_breakdown'=> $statusBreakdown,
            'category_stats'  => $categoryStats,
        ];
    }

    public static function getUsers(string $search = ''): array
    {
        $pdo = Database::getConnection();
        $params = [];
        $where = '';
        if ($search !== '') {
            $where = 'WHERE u.full_name LIKE :q1 OR u.email LIKE :q2 OR u.reg_number LIKE :q3';
            $kw = '%' . $search . '%';
            $params = [':q1' => $kw, ':q2' => $kw, ':q3' => $kw];
        }
        $stmt = $pdo->prepare(
            "SELECT u.id, u.full_name, u.reg_number, u.email, u.phone, u.department,
                    u.role, u.is_active, u.last_login_at, u.created_at,
                    (SELECT COUNT(*) FROM items i WHERE i.user_id = u.id) AS report_count,
                    (SELECT COUNT(*) FROM claims cl WHERE cl.claimant_id = u.id) AS claim_count
             FROM users u
             $where
             ORDER BY FIELD(u.role, 'admin', 'academic_staff', 'non_academic', 'student'), u.created_at DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function toggleUserActive(int $targetUserId, int $adminId): array
    {
        if ($targetUserId === $adminId) {
            return ['ok' => false, 'error' => 'You cannot deactivate your own administrator account.'];
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT id, full_name, is_active FROM users WHERE id = :id');
        $stmt->execute([':id' => $targetUserId]);
        $user = $stmt->fetch();
        if (!$user) {
            return ['ok' => false, 'error' => 'User not found.'];
        }

        $newState = ((int) $user['is_active'] === 1) ? 0 : 1;
        $pdo->prepare('UPDATE users SET is_active = :st WHERE id = :id')
            ->execute([':st' => $newState, ':id' => $targetUserId]);

        auditLog(
            $adminId,
            $newState === 1 ? 'USER_ACTIVATE' : 'USER_SUSPEND',
            'user',
            $targetUserId,
            ($newState === 1 ? 'Activated' : 'Suspended') . ' user account: ' . $user['full_name']
        );

        return ['ok' => true, 'new_state' => $newState];
    }

    public static function getAuditLogs(int $limit = 100): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT a.*, u.full_name AS actor_name, u.role AS actor_role
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.actor_id
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function addCategory(string $name, string $icon, string $description, int $adminId): array
    {
        $name = Security::sanitizeString($name, 80);
        $icon = preg_replace('/[^a-z0-9\-]/', '', strtolower($icon)) ?: 'bi-box-seam';
        $desc = Security::sanitizeString($description, 200);
        if (mb_strlen($name) < 2) {
            return ['ok' => false, 'error' => 'Category name is required.'];
        }
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare('INSERT INTO categories (name, icon, description) VALUES (:n, :i, :d)');
            $stmt->execute([':n' => $name, ':i' => $icon, ':d' => $desc ?: null]);
            auditLog($adminId, 'CATEGORY_CREATE', 'category', (int) $pdo->lastInsertId(), 'Added category: ' . $name);
            return ['ok' => true, 'error' => null];
        } catch (PDOException $e) {
            return ['ok' => false, 'error' => 'Category already exists or could not be saved.'];
        }
    }

    public static function addLocation(string $name, string $zone, int $adminId): array
    {
        $name = Security::sanitizeString($name, 120);
        $zone = Security::sanitizeString($zone, 80);
        if (mb_strlen($name) < 2 || mb_strlen($zone) < 2) {
            return ['ok' => false, 'error' => 'Location name and zone are both required.'];
        }
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare('INSERT INTO locations (name, zone) VALUES (:n, :z)');
            $stmt->execute([':n' => $name, ':z' => $zone]);
            auditLog($adminId, 'LOCATION_CREATE', 'location', (int) $pdo->lastInsertId(), 'Added location: ' . $name . ' (' . $zone . ')');
            return ['ok' => true, 'error' => null];
        } catch (PDOException $e) {
            return ['ok' => false, 'error' => 'Location already exists or could not be saved.'];
        }
    }
}
