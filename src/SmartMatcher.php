<?php
declare(strict_types=1);

/**
 * Layer 2 — Rule-Based Smart Matching Engine
 *
 * Compares Lost <-> Found reports using transparent, explainable weighted rules:
 *   1. Category Match        : 30 pts
 *   2. Keyword Similarity    : 30 pts  (title + description + brand + keywords)
 *   3. Color Match           : 15 pts  (exact = 15, similar color family = 8)
 *   4. Campus Location Match : 15 pts  (exact location = 15, same zone = 9)
 *   5. Date Proximity Bonus  : 10 pts  (found date >= lost date & close in days)
 *   TOTAL                    : 100 pts
 */
final class SmartMatcher
{
    /** Stop words ignored during keyword matching */
    private const STOP_WORDS = [
        'the', 'and', 'for', 'with', 'that', 'this', 'from', 'was', 'were', 'are',
        'have', 'has', 'had', 'near', 'inside', 'outside', 'left', 'lost', 'found',
        'item', 'campus', 'university', 'my', 'our', 'your', 'his', 'her', 'its',
        'very', 'small', 'large', 'big', 'one', 'two', 'into', 'onto', 'over',
        'under', 'about', 'after', 'before', 'at', 'in', 'on', 'to', 'of', 'a', 'an',
        'is', 'it', 'by', 'or', 'as', 'be', 'please', 'anyone', 'contact', 'help',
        'back', 'front', 'side', 'color', 'colour', 'around', 'area', 'building',
    ];

    /** Similar color families for partial credit */
    private const COLOR_FAMILIES = [
        'dark'    => ['black', 'navy', 'charcoal', 'grey', 'gray', 'brown', 'maroon'],
        'light'   => ['white', 'silver', 'beige', 'transparent', 'cream'],
        'blue'    => ['blue', 'navy', 'cyan', 'teal'],
        'red'     => ['red', 'maroon', 'pink', 'orange'],
        'earth'   => ['brown', 'beige', 'gold', 'orange', 'yellow'],
        'metal'   => ['silver', 'grey', 'gray', 'gold', 'black'],
    ];

    /**
     * Evaluate two opposite-type item records (Lost vs Found) and return detailed breakdown.
     *
     * @param array $lost  Item row joined with location_zone & category_name
     * @param array $found Item row joined with location_zone & category_name
     */
    public static function evaluatePair(array $lost, array $found): array
    {
        $reasons = [];

        // 1. Category Match (0 or 30 pts)
        $categoryScore = 0;
        if ((int) $lost['category_id'] === (int) $found['category_id']) {
            $categoryScore = 30;
            $reasons[] = 'Same category (' . ($lost['category_name'] ?? 'Matched') . ')';
        }

        // 2. Keyword & Brand Similarity (0 to 30 pts)
        $lostTokens = self::extractTokens(
            implode(' ', [$lost['title'] ?? '', $lost['description'] ?? '', $lost['brand'] ?? '', $lost['keywords'] ?? ''])
        );
        $foundTokens = self::extractTokens(
            implode(' ', [$found['title'] ?? '', $found['description'] ?? '', $found['brand'] ?? '', $found['keywords'] ?? ''])
        );
        $sharedKeywords = array_values(array_intersect($lostTokens, $foundTokens));

        $keywordScore = 0;
        if (!empty($lostTokens) && !empty($foundTokens)) {
            $unionCount = count(array_unique(array_merge($lostTokens, $foundTokens)));
            $jaccard = $unionCount > 0 ? count($sharedKeywords) / $unionCount : 0.0;

            // Bonus for matching brand explicitly
            $brandBonus = 0;
            $lostBrand = mb_strtolower(trim((string) ($lost['brand'] ?? '')));
            $foundBrand = mb_strtolower(trim((string) ($found['brand'] ?? '')));
            if ($lostBrand !== '' && $foundBrand !== '' && $lostBrand === $foundBrand) {
                $brandBonus = 8;
                $reasons[] = 'Same brand (' . $lost['brand'] . ')';
            }

            // Combine overlap ratio and absolute shared keyword bonus
            $rawKeyword = ($jaccard * 34) + (min(count($sharedKeywords), 5) * 3) + $brandBonus;
            $keywordScore = (int) min(30, round($rawKeyword));
            if (!empty($sharedKeywords)) {
                $reasons[] = 'Shared keywords: ' . implode(', ', array_slice($sharedKeywords, 0, 6));
            }
        }

        // 3. Color Match (0, 8, or 15 pts)
        $colorScore = 0;
        $cLost = mb_strtolower(trim((string) ($lost['color'] ?? '')));
        $cFound = mb_strtolower(trim((string) ($found['color'] ?? '')));
        if ($cLost !== '' && $cFound !== '') {
            if ($cLost === $cFound) {
                $colorScore = 15;
                $reasons[] = 'Exact colour match (' . $lost['color'] . ')';
            } elseif (self::sameColorFamily($cLost, $cFound)) {
                $colorScore = 8;
                $reasons[] = 'Similar colour family (' . $lost['color'] . ' / ' . $found['color'] . ')';
            }
        }

        // 4. Location Match (0, 9, or 15 pts)
        $locationScore = 0;
        if ((int) $lost['location_id'] === (int) $found['location_id']) {
            $locationScore = 15;
            $reasons[] = 'Exact location (' . ($lost['location_name'] ?? 'Matched') . ')';
        } elseif (
            !empty($lost['location_zone']) &&
            !empty($found['location_zone']) &&
            mb_strtolower($lost['location_zone']) === mb_strtolower($found['location_zone'])
        ) {
            $locationScore = 9;
            $reasons[] = 'Same campus zone (' . $lost['location_zone'] . ')';
        }

        // 5. Date Proximity Bonus (0 to 10 pts)
        $dateScore = 0;
        $lostTs = strtotime((string) ($lost['item_date'] ?? ''));
        $foundTs = strtotime((string) ($found['item_date'] ?? ''));
        if ($lostTs !== false && $foundTs !== false) {
            $dayDiff = (int) round(($foundTs - $lostTs) / 86400);
            if ($dayDiff >= 0 && $dayDiff <= 2) {
                $dateScore = 10;
                $reasons[] = $dayDiff === 0 ? 'Reported on the same day' : 'Found ' . $dayDiff . ' day(s) after loss';
            } elseif ($dayDiff > 2 && $dayDiff <= 7) {
                $dateScore = 7;
                $reasons[] = 'Found within ' . $dayDiff . ' days after loss';
            } elseif ($dayDiff > 7 && $dayDiff <= 21) {
                $dateScore = 4;
                $reasons[] = 'Found within 3 weeks after loss';
            } elseif ($dayDiff === -1) {
                // Allow 1-day tolerance for minor date misentry
                $dateScore = 5;
                $reasons[] = 'Dates within 1 day';
            }
        }

        $total = (int) min(100, $categoryScore + $keywordScore + $colorScore + $locationScore + $dateScore);

        return [
            'score'           => $total,
            'category_score'  => $categoryScore,
            'keyword_score'   => $keywordScore,
            'color_score'     => $colorScore,
            'location_score'  => $locationScore,
            'date_score'      => $dateScore,
            'shared_keywords' => array_slice($sharedKeywords, 0, 10),
            'reasons'         => $reasons,
        ];
    }

    /**
     * Extract normalized meaningful keyword tokens from free text.
     */
    public static function extractTokens(string $text): array
    {
        $clean = mb_strtolower($text);
        $clean = preg_replace('/[^a-z0-9\s]+/u', ' ', $clean) ?? $clean;
        $parts = preg_split('/\s+/', trim($clean)) ?: [];

        $tokens = [];
        foreach ($parts as $word) {
            if (strlen($word) < 3) {
                continue;
            }
            if (in_array($word, self::STOP_WORDS, true)) {
                continue;
            }
            // Light suffix normalization (plural -> singular for simple matching)
            if (strlen($word) > 4 && substr($word, -1) === 's' && substr($word, -2) !== 'ss') {
                $word = substr($word, 0, -1);
            }
            $tokens[$word] = true;
        }

        return array_keys($tokens);
    }

    private static function sameColorFamily(string $a, string $b): bool
    {
        foreach (self::COLOR_FAMILIES as $members) {
            if (in_array($a, $members, true) && in_array($b, $members, true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Recompute and persist all smart matches for a specific item.
     * Sends in-system notifications when new strong matches (>= MATCH_NOTIFY_THRESHOLD) are detected.
     *
     * @return int Number of saved matches
     */
    public static function runForItem(int $itemId, bool $notify = true): int
    {
        $pdo = Database::getConnection();

        $sql = 'SELECT i.*, c.name AS category_name, l.name AS location_name, l.zone AS location_zone
                FROM items i
                JOIN categories c ON c.id = i.category_id
                JOIN locations l ON l.id = i.location_id
                WHERE i.id = :id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $itemId]);
        $item = $stmt->fetch();

        if (!$item || in_array($item['status'], ['Claimed/Returned', 'Closed'], true)) {
            // Remove stale undismissed matches if item is closed/returned
            $pdo->prepare('DELETE FROM item_matches WHERE lost_item_id = :id1 OR found_item_id = :id2')
                ->execute([':id1' => $itemId, ':id2' => $itemId]);
            return 0;
        }

        $oppositeType = $item['type'] === 'Lost' ? 'Found' : 'Lost';

        $oppStmt = $pdo->prepare(
            "SELECT i.*, c.name AS category_name, l.name AS location_name, l.zone AS location_zone
             FROM items i
             JOIN categories c ON c.id = i.category_id
             JOIN locations l ON l.id = i.location_id
             WHERE i.type = :opp_type
               AND i.status NOT IN ('Claimed/Returned', 'Closed')
               AND i.id <> :self_id"
        );
        $oppStmt->execute([':opp_type' => $oppositeType, ':self_id' => $itemId]);
        $candidates = $oppStmt->fetchAll();

        $savedCount = 0;

        foreach ($candidates as $candidate) {
            $lost = $item['type'] === 'Lost' ? $item : $candidate;
            $found = $item['type'] === 'Found' ? $item : $candidate;

            $result = self::evaluatePair($lost, $found);

            if ($result['score'] < MATCH_THRESHOLD) {
                $pdo->prepare(
                    'DELETE FROM item_matches WHERE lost_item_id = :lid AND found_item_id = :fid'
                )->execute([':lid' => (int) $lost['id'], ':fid' => (int) $found['id']]);
                continue;
            }

            // Check if match already existed (to avoid duplicate notifications)
            $existsStmt = $pdo->prepare(
                'SELECT id, score FROM item_matches WHERE lost_item_id = :lid AND found_item_id = :fid'
            );
            $existsStmt->execute([':lid' => (int) $lost['id'], ':fid' => (int) $found['id']]);
            $existing = $existsStmt->fetch();

            $detailsJson = json_encode([
                'shared_keywords' => $result['shared_keywords'],
                'reasons'         => $result['reasons'],
            ], JSON_UNESCAPED_UNICODE);

            if ($existing) {
                $upd = $pdo->prepare(
                    'UPDATE item_matches
                     SET score = :score, category_score = :cs, keyword_score = :ks,
                         color_score = :cos, location_score = :ls, date_score = :ds,
                         match_details = :details
                     WHERE id = :id'
                );
                $upd->execute([
                    ':score'   => $result['score'],
                    ':cs'      => $result['category_score'],
                    ':ks'      => $result['keyword_score'],
                    ':cos'     => $result['color_score'],
                    ':ls'      => $result['location_score'],
                    ':ds'      => $result['date_score'],
                    ':details' => $detailsJson,
                    ':id'      => (int) $existing['id'],
                ]);
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO item_matches
                     (lost_item_id, found_item_id, score, category_score, keyword_score, color_score, location_score, date_score, match_details)
                     VALUES (:lid, :fid, :score, :cs, :ks, :cos, :ls, :ds, :details)'
                );
                $ins->execute([
                    ':lid'     => (int) $lost['id'],
                    ':fid'     => (int) $found['id'],
                    ':score'   => $result['score'],
                    ':cs'      => $result['category_score'],
                    ':ks'      => $result['keyword_score'],
                    ':cos'     => $result['color_score'],
                    ':ls'      => $result['location_score'],
                    ':ds'      => $result['date_score'],
                    ':details' => $detailsJson,
                ]);

                // Promote 'Reported' items to 'Matched' when a strong match is discovered
                if ($result['score'] >= MATCH_NOTIFY_THRESHOLD) {
                    self::promoteToMatched((int) $lost['id'], $result['score']);
                    self::promoteToMatched((int) $found['id'], $result['score']);

                    if ($notify) {
                        NotificationService::create(
                            (int) $lost['user_id'],
                            'Possible match found (' . $result['score'] . '%)',
                            'Your lost item "' . $lost['title'] . '" matches a found report: "' . $found['title'] . '". Review it and submit a verified claim if it is yours.',
                            'match',
                            'item_detail.php?id=' . (int) $found['id']
                        );
                        if ((int) $found['user_id'] !== (int) $lost['user_id']) {
                            NotificationService::create(
                                (int) $found['user_id'],
                                'Potential owner match (' . $result['score'] . '%)',
                                'The found item "' . $found['title'] . '" matched a lost report: "' . $lost['title'] . '". An admin will verify any submitted claims.',
                                'match',
                                'item_detail.php?id=' . (int) $lost['id']
                            );
                        }
                    }
                }
            }

            $savedCount++;
        }

        return $savedCount;
    }

    /**
     * Run matching across all active Lost items (used after seeding or admin rebuild).
     */
    public static function rebuildAll(bool $notify = false): int
    {
        $pdo = Database::getConnection();
        $ids = $pdo->query(
            "SELECT id FROM items WHERE type = 'Lost' AND status NOT IN ('Claimed/Returned', 'Closed')"
        )->fetchAll(PDO::FETCH_COLUMN);

        $total = 0;
        foreach ($ids as $id) {
            $total += self::runForItem((int) $id, $notify);
        }
        return $total;
    }

    private static function promoteToMatched(int $itemId, int $score): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT status FROM items WHERE id = :id");
        $stmt->execute([':id' => $itemId]);
        $current = $stmt->fetchColumn();

        if ($current === 'Reported') {
            $pdo->prepare("UPDATE items SET status = 'Matched' WHERE id = :id")->execute([':id' => $itemId]);
            $pdo->prepare(
                'INSERT INTO item_status_history (item_id, old_status, new_status, changed_by, note)
                 VALUES (:id, :old, :new, NULL, :note)'
            )->execute([
                ':id'   => $itemId,
                ':old'  => 'Reported',
                ':new'  => 'Matched',
                ':note' => 'Auto-updated by Rule-Based Smart Matcher (' . $score . '% confidence).',
            ]);
        }
    }

    /**
     * Fetch potential matches for a single item.
     */
    public static function getMatchesForItem(int $itemId, string $itemType): array
    {
        $pdo = Database::getConnection();
        if ($itemType === 'Lost') {
            $sql = 'SELECT m.*, i.id AS peer_id, i.type AS peer_type, i.title AS peer_title,
                           i.color AS peer_color, i.brand AS peer_brand, i.item_date AS peer_date,
                           i.image_path AS peer_image, i.status AS peer_status,
                           c.name AS peer_category, l.name AS peer_location, l.zone AS peer_zone
                    FROM item_matches m
                    JOIN items i ON i.id = m.found_item_id
                    JOIN categories c ON c.id = i.category_id
                    JOIN locations l ON l.id = i.location_id
                    WHERE m.lost_item_id = :id AND m.is_dismissed = 0
                    ORDER BY m.score DESC, m.updated_at DESC';
        } else {
            $sql = 'SELECT m.*, i.id AS peer_id, i.type AS peer_type, i.title AS peer_title,
                           i.color AS peer_color, i.brand AS peer_brand, i.item_date AS peer_date,
                           i.image_path AS peer_image, i.status AS peer_status,
                           c.name AS peer_category, l.name AS peer_location, l.zone AS peer_zone
                    FROM item_matches m
                    JOIN items i ON i.id = m.lost_item_id
                    JOIN categories c ON c.id = i.category_id
                    JOIN locations l ON l.id = i.location_id
                    WHERE m.found_item_id = :id AND m.is_dismissed = 0
                    ORDER BY m.score DESC, m.updated_at DESC';
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $itemId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['details'] = json_decode((string) ($row['match_details'] ?? '{}'), true) ?: ['reasons' => [], 'shared_keywords' => []];
        }
        return $rows;
    }

    /**
     * Fetch all smart matches involving a specific user's items.
     */
    public static function getMatchesForUser(int $userId): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT m.*,
                       li.title AS lost_title, li.user_id AS lost_user_id, li.image_path AS lost_image,
                       li.color AS lost_color, li.item_date AS lost_date, li.status AS lost_status,
                       lc.name AS lost_category, ll.name AS lost_location,
                       fi.title AS found_title, fi.user_id AS found_user_id, fi.image_path AS found_image,
                       fi.color AS found_color, fi.item_date AS found_date, fi.status AS found_status,
                       fc.name AS found_category, fl.name AS found_location
                FROM item_matches m
                JOIN items li ON li.id = m.lost_item_id
                JOIN categories lc ON lc.id = li.category_id
                JOIN locations ll ON ll.id = li.location_id
                JOIN items fi ON fi.id = m.found_item_id
                JOIN categories fc ON fc.id = fi.category_id
                JOIN locations fl ON fl.id = fi.location_id
                WHERE (li.user_id = :uid1 OR fi.user_id = :uid2)
                  AND m.is_dismissed = 0
                ORDER BY m.score DESC, m.updated_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':uid1' => $userId, ':uid2' => $userId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['details'] = json_decode((string) ($row['match_details'] ?? '{}'), true) ?: ['reasons' => [], 'shared_keywords' => []];
        }
        return $rows;
    }

    /**
     * Fetch all matches for Admin overview.
     */
    public static function getAllMatches(int $limit = 100): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT m.*,
                       li.title AS lost_title, li.image_path AS lost_image, li.status AS lost_status,
                       lu.full_name AS lost_owner_name,
                       fi.title AS found_title, fi.image_path AS found_image, fi.status AS found_status,
                       fu.full_name AS found_owner_name,
                       c.name AS category_name,
                       ll.name AS lost_location, fl.name AS found_location
                FROM item_matches m
                JOIN items li ON li.id = m.lost_item_id
                JOIN users lu ON lu.id = li.user_id
                JOIN categories c ON c.id = li.category_id
                JOIN locations ll ON ll.id = li.location_id
                JOIN items fi ON fi.id = m.found_item_id
                JOIN users fu ON fu.id = fi.user_id
                JOIN locations fl ON fl.id = fi.location_id
                ORDER BY m.score DESC, m.updated_at DESC
                LIMIT :lim';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['details'] = json_decode((string) ($row['match_details'] ?? '{}'), true) ?: ['reasons' => [], 'shared_keywords' => []];
        }
        return $rows;
    }
}
