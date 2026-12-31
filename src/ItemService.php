<?php
declare(strict_types=1);

/**
 * Layer 2 — Lost & Found Item Management Service
 */
final class ItemService
{
    public static function getCategories(bool $activeOnly = true): array
    {
        $pdo = Database::getConnection();
        $sql = $activeOnly
            ? 'SELECT * FROM categories WHERE is_active = 1 ORDER BY name ASC'
            : 'SELECT * FROM categories ORDER BY name ASC';
        return $pdo->query($sql)->fetchAll();
    }

    public static function getLocations(bool $activeOnly = true): array
    {
        $pdo = Database::getConnection();
        $sql = $activeOnly
            ? 'SELECT * FROM locations WHERE is_active = 1 ORDER BY zone ASC, name ASC'
            : 'SELECT * FROM locations ORDER BY zone ASC, name ASC';
        return $pdo->query($sql)->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT i.*, c.name AS category_name, c.icon AS category_icon,
                    l.name AS location_name, l.zone AS location_zone,
                    u.full_name AS reporter_name, u.role AS reporter_role,
                    u.department AS reporter_department, u.email AS reporter_email,
                    u.phone AS reporter_phone
             FROM items i
             JOIN categories c ON c.id = i.category_id
             JOIN locations l ON l.id = i.location_id
             JOIN users u ON u.id = i.user_id
             WHERE i.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Search, filter, and paginate item reports.
     *
     * @return array{items:array, total:int, page:int, pages:int}
     */
    public static function search(array $filters, int $page = 1, int $perPage = ITEMS_PER_PAGE): array
    {
        $pdo = Database::getConnection();
        $where = [];
        $params = [];

        if (!empty($filters['type']) && in_array($filters['type'], ITEM_TYPES, true)) {
            $where[] = 'i.type = :type';
            $params[':type'] = $filters['type'];
        }
        if (!empty($filters['category_id']) && (int) $filters['category_id'] > 0) {
            $where[] = 'i.category_id = :category_id';
            $params[':category_id'] = (int) $filters['category_id'];
        }
        if (!empty($filters['location_id']) && (int) $filters['location_id'] > 0) {
            $where[] = 'i.location_id = :location_id';
            $params[':location_id'] = (int) $filters['location_id'];
        }
        if (!empty($filters['color'])) {
            $where[] = 'i.color = :color';
            $params[':color'] = $filters['color'];
        }
        if (!empty($filters['status']) && in_array($filters['status'], ITEM_STATUSES, true)) {
            $where[] = 'i.status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'i.item_date >= :date_from';
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'i.item_date <= :date_to';
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'i.user_id = :user_id';
            $params[':user_id'] = (int) $filters['user_id'];
        }
        if (!empty($filters['q'])) {
            $kw = '%' . trim((string) $filters['q']) . '%';
            $where[] = '(i.title LIKE :q1 OR i.description LIKE :q2 OR i.brand LIKE :q3 OR i.keywords LIKE :q4 OR i.location_detail LIKE :q5 OR c.name LIKE :q6)';
            $params[':q1'] = $kw;
            $params[':q2'] = $kw;
            $params[':q3'] = $kw;
            $params[':q4'] = $kw;
            $params[':q5'] = $kw;
            $params[':q6'] = $kw;
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sortMap = [
            'newest'   => 'i.created_at DESC',
            'oldest'   => 'i.created_at ASC',
            'date_desc'=> 'i.item_date DESC, i.created_at DESC',
            'title'    => 'i.title ASC',
        ];
        $orderBy = $sortMap[$filters['sort'] ?? 'newest'] ?? $sortMap['newest'];

        $countSql = "SELECT COUNT(*)
                     FROM items i
                     JOIN categories c ON c.id = i.category_id
                     $whereSql";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $dataSql = "SELECT i.*, c.name AS category_name, c.icon AS category_icon,
                           l.name AS location_name, l.zone AS location_zone,
                           u.full_name AS reporter_name,
                           (SELECT COUNT(*) FROM item_matches m
                            WHERE (m.lost_item_id = i.id OR m.found_item_id = i.id) AND m.is_dismissed = 0) AS match_count,
                           (SELECT COUNT(*) FROM claims cl
                            WHERE cl.item_id = i.id AND cl.status IN ('Pending', 'Under Review')) AS pending_claims
                    FROM items i
                    JOIN categories c ON c.id = i.category_id
                    JOIN locations l ON l.id = i.location_id
                    JOIN users u ON u.id = i.user_id
                    $whereSql
                    ORDER BY $orderBy
                    LIMIT :lim OFFSET :off";

        $dataStmt = $pdo->prepare($dataSql);
        foreach ($params as $key => $val) {
            $dataStmt->bindValue($key, $val);
        }
        $dataStmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $dataStmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $dataStmt->execute();

        return [
            'items' => $dataStmt->fetchAll(),
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
        ];
    }

    public static function validateInput(array $input): array
    {
        $type           = $input['type'] ?? '';
        $title          = Security::sanitizeString($input['title'] ?? '', 150);
        $categoryId     = (int) ($input['category_id'] ?? 0);
        $locationId     = (int) ($input['location_id'] ?? 0);
        $locationDetail = Security::sanitizeString($input['location_detail'] ?? '', 150);
        $color          = Security::sanitizeString($input['color'] ?? '', 40);
        $brand          = Security::sanitizeString($input['brand'] ?? '', 80);
        $description    = Security::sanitizeText($input['description'] ?? '', 2500);
        $keywords       = Security::sanitizeString($input['keywords'] ?? '', 255);
        $privateNotes   = Security::sanitizeText($input['private_notes'] ?? '', 1500);
        $itemDate       = trim((string) ($input['item_date'] ?? ''));
        $contactPref    = $input['contact_preference'] ?? 'in_system';

        $errors = [];

        if (!in_array($type, ITEM_TYPES, true)) {
            $errors[] = 'Please select whether this is a Lost or Found item.';
        }
        if (mb_strlen($title) < 4) {
            $errors[] = 'Item title must be at least 4 characters long.';
        }
        if ($categoryId <= 0) {
            $errors[] = 'Please select an item category.';
        }
        if ($locationId <= 0) {
            $errors[] = 'Please select the campus location.';
        }
        if ($color === '') {
            $errors[] = 'Please select or enter the primary colour.';
        }
        if (mb_strlen($description) < 12) {
            $errors[] = 'Please provide a clear description (at least 12 characters).';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $itemDate) || strtotime($itemDate) === false) {
            $errors[] = 'Please enter a valid date.';
        } elseif ($itemDate > date('Y-m-d')) {
            $errors[] = 'The lost/found date cannot be in the future.';
        }
        if (!in_array($contactPref, ['in_system', 'phone', 'email'], true)) {
            $contactPref = 'in_system';
        }

        return [
            'errors' => $errors,
            'data'   => [
                'type'               => $type,
                'title'              => $title,
                'category_id'        => $categoryId,
                'location_id'        => $locationId,
                'location_detail'    => $locationDetail !== '' ? $locationDetail : null,
                'color'              => $color,
                'brand'              => $brand !== '' ? $brand : null,
                'description'        => $description,
                'keywords'           => $keywords !== '' ? $keywords : null,
                'private_notes'      => $privateNotes !== '' ? $privateNotes : null,
                'item_date'          => $itemDate,
                'contact_preference' => $contactPref,
            ],
        ];
    }

    /**
     * Create a new Lost/Found item report and automatically run smart matching.
     *
     * @return array{ok:bool, errors:array<string>, item_id:?int, match_count:int}
     */
    public static function create(int $userId, array $input, ?array $imageFile = null): array
    {
        $validation = self::validateInput($input);
        $errors = $validation['errors'];
        $data = $validation['data'];

        $imageFilename = null;
        if ($imageFile !== null) {
            $upload = Security::uploadImage($imageFile, ITEM_UPLOAD_DIR, 'item');
            if (!$upload['ok']) {
                $errors[] = (string) $upload['error'];
            } else {
                $imageFilename = $upload['filename'];
            }
        }

        if (!empty($errors)) {
            if ($imageFilename) {
                Security::deleteFileIfExists(ITEM_UPLOAD_DIR, $imageFilename);
            }
            return ['ok' => false, 'errors' => $errors, 'item_id' => null, 'match_count' => 0];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO items
             (user_id, type, title, category_id, location_id, location_detail, color, brand,
              description, keywords, private_notes, item_date, image_path, contact_preference, status)
             VALUES
             (:user_id, :type, :title, :category_id, :location_id, :location_detail, :color, :brand,
              :description, :keywords, :private_notes, :item_date, :image_path, :contact_pref, :status)'
        );
        $stmt->execute([
            ':user_id'         => $userId,
            ':type'            => $data['type'],
            ':title'           => $data['title'],
            ':category_id'     => $data['category_id'],
            ':location_id'     => $data['location_id'],
            ':location_detail' => $data['location_detail'],
            ':color'           => $data['color'],
            ':brand'           => $data['brand'],
            ':description'     => $data['description'],
            ':keywords'        => $data['keywords'],
            ':private_notes'   => $data['private_notes'],
            ':item_date'       => $data['item_date'],
            ':image_path'      => $imageFilename,
            ':contact_pref'    => $data['contact_preference'],
            ':status'          => 'Reported',
        ]);

        $itemId = (int) $pdo->lastInsertId();

        // Record initial status history
        self::logStatusChange($itemId, null, 'Reported', $userId, 'Initial ' . strtolower($data['type']) . ' item report submitted.');

        auditLog($userId, 'ITEM_CREATE', 'item', $itemId, 'Reported ' . $data['type'] . ' item: ' . $data['title']);

        // Run rule-based smart matching automatically
        $matchCount = SmartMatcher::runForItem($itemId, true);

        return ['ok' => true, 'errors' => [], 'item_id' => $itemId, 'match_count' => $matchCount];
    }

    public static function update(int $itemId, int $actorId, array $input, ?array $imageFile = null, bool $isAdmin = false): array
    {
        $existing = self::findById($itemId);
        if (!$existing) {
            return ['ok' => false, 'errors' => ['Item report not found.'], 'match_count' => 0];
        }
        if (!$isAdmin && (int) $existing['user_id'] !== $actorId) {
            return ['ok' => false, 'errors' => ['You do not have permission to edit this report.'], 'match_count' => 0];
        }

        $validation = self::validateInput($input);
        $errors = $validation['errors'];
        $data = $validation['data'];

        $imageFilename = $existing['image_path'];
        $uploadedNew = false;
        if ($imageFile !== null && ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = Security::uploadImage($imageFile, ITEM_UPLOAD_DIR, 'item');
            if (!$upload['ok']) {
                $errors[] = (string) $upload['error'];
            } else {
                $imageFilename = $upload['filename'];
                $uploadedNew = true;
            }
        }

        if (!empty($errors)) {
            if ($uploadedNew && $imageFilename) {
                Security::deleteFileIfExists(ITEM_UPLOAD_DIR, $imageFilename);
            }
            return ['ok' => false, 'errors' => $errors, 'match_count' => 0];
        }

        if ($uploadedNew && !empty($existing['image_path'])) {
            Security::deleteFileIfExists(ITEM_UPLOAD_DIR, $existing['image_path']);
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE items
             SET type = :type, title = :title, category_id = :category_id, location_id = :location_id,
                 location_detail = :location_detail, color = :color, brand = :brand,
                 description = :description, keywords = :keywords, private_notes = :private_notes,
                 item_date = :item_date, image_path = :image_path, contact_preference = :contact_pref
             WHERE id = :id'
        );
        $stmt->execute([
            ':type'            => $data['type'],
            ':title'           => $data['title'],
            ':category_id'     => $data['category_id'],
            ':location_id'     => $data['location_id'],
            ':location_detail' => $data['location_detail'],
            ':color'           => $data['color'],
            ':brand'           => $data['brand'],
            ':description'     => $data['description'],
            ':keywords'        => $data['keywords'],
            ':private_notes'   => $data['private_notes'],
            ':item_date'       => $data['item_date'],
            ':image_path'      => $imageFilename,
            ':contact_pref'    => $data['contact_preference'],
            ':id'              => $itemId,
        ]);

        auditLog($actorId, 'ITEM_UPDATE', 'item', $itemId, 'Updated report: ' . $data['title']);

        $matchCount = SmartMatcher::runForItem($itemId, false);
        return ['ok' => true, 'errors' => [], 'match_count' => $matchCount];
    }

    public static function updateStatus(int $itemId, string $newStatus, ?int $actorId, string $note = ''): bool
    {
        if (!in_array($newStatus, ITEM_STATUSES, true)) {
            return false;
        }
        $item = self::findById($itemId);
        if (!$item) {
            return false;
        }
        $oldStatus = $item['status'];
        if ($oldStatus === $newStatus && $note === '') {
            return true;
        }

        $pdo = Database::getConnection();
        $pdo->prepare('UPDATE items SET status = :status WHERE id = :id')
            ->execute([':status' => $newStatus, ':id' => $itemId]);

        self::logStatusChange($itemId, $oldStatus, $newStatus, $actorId, $note !== '' ? $note : 'Status updated.');

        auditLog(
            $actorId,
            'ITEM_STATUS_CHANGE',
            'item',
            $itemId,
            sprintf('Item "%s" status changed from %s to %s', $item['title'], $oldStatus, $newStatus)
        );

        NotificationService::create(
            (int) $item['user_id'],
            'Item status updated: ' . $newStatus,
            'Your report "' . $item['title'] . '" is now marked as ' . $newStatus . ($note !== '' ? '. Note: ' . $note : '.'),
            'status',
            'item_detail.php?id=' . $itemId
        );

        if (in_array($newStatus, ['Claimed/Returned', 'Closed'], true)) {
            // Remove obsolete matches once returned/closed
            $pdo->prepare('DELETE FROM item_matches WHERE lost_item_id = :id1 OR found_item_id = :id2')
                ->execute([':id1' => $itemId, ':id2' => $itemId]);
        }

        return true;
    }

    public static function delete(int $itemId, int $actorId, bool $isAdmin = false): array
    {
        $item = self::findById($itemId);
        if (!$item) {
            return ['ok' => false, 'error' => 'Item not found.'];
        }
        if (!$isAdmin && (int) $item['user_id'] !== $actorId) {
            return ['ok' => false, 'error' => 'You do not have permission to delete this report.'];
        }

        $pdo = Database::getConnection();
        $pdo->prepare('DELETE FROM items WHERE id = :id')->execute([':id' => $itemId]);

        if (!empty($item['image_path'])) {
            Security::deleteFileIfExists(ITEM_UPLOAD_DIR, $item['image_path']);
        }

        auditLog($actorId, 'ITEM_DELETE', 'item', $itemId, 'Deleted report: ' . $item['title']);
        return ['ok' => true, 'error' => null];
    }

    public static function logStatusChange(int $itemId, ?string $oldStatus, string $newStatus, ?int $changedBy, string $note): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO item_status_history (item_id, old_status, new_status, changed_by, note)
             VALUES (:item_id, :old_status, :new_status, :changed_by, :note)'
        );
        $stmt->execute([
            ':item_id'    => $itemId,
            ':old_status' => $oldStatus,
            ':new_status' => $newStatus,
            ':changed_by' => $changedBy,
            ':note'       => mb_substr($note, 0, 255),
        ]);
    }

    public static function getStatusHistory(int $itemId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT h.*, u.full_name AS changed_by_name, u.role AS changed_by_role
             FROM item_status_history h
             LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.item_id = :id
             ORDER BY h.created_at DESC, h.id DESC'
        );
        $stmt->execute([':id' => $itemId]);
        return $stmt->fetchAll();
    }

    public static function getRecent(string $type, int $limit = 4): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT i.*, c.name AS category_name, c.icon AS category_icon,
                    l.name AS location_name, l.zone AS location_zone
             FROM items i
             JOIN categories c ON c.id = i.category_id
             JOIN locations l ON l.id = i.location_id
             WHERE i.type = :type AND i.status NOT IN ('Closed')
             ORDER BY i.created_at DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':type', $type);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getPublicStats(): array
    {
        $pdo = Database::getConnection();
        $lost = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE type = 'Lost'")->fetchColumn();
        $found = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE type = 'Found'")->fetchColumn();
        $returned = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'Claimed/Returned'")->fetchColumn();
        $matches = (int) $pdo->query("SELECT COUNT(*) FROM item_matches WHERE is_dismissed = 0")->fetchColumn();

        return [
            'lost'     => $lost,
            'found'    => $found,
            'returned' => $returned,
            'matches'  => $matches,
            'total'    => $lost + $found,
        ];
    }
}
