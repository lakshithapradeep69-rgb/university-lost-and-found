<?php
declare(strict_types=1);

/**
 * Layer 2 — Verified Ownership Claim Service
 *
 * Keeps private verification details strictly hidden from public visitors
 * and enforces administrator review before marking any item Claimed/Returned.
 */
final class ClaimService
{
    public static function findById(int $claimId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT cl.*,
                    i.title AS item_title, i.type AS item_type, i.status AS item_status,
                    i.color AS item_color, i.brand AS item_brand, i.description AS item_description,
                    i.private_notes AS item_private_notes, i.item_date AS item_date,
                    i.image_path AS item_image, i.user_id AS item_reporter_id,
                    c.name AS category_name, l.name AS location_name,
                    cu.full_name AS claimant_name, cu.email AS claimant_email,
                    cu.phone AS claimant_phone, cu.reg_number AS claimant_reg,
                    cu.role AS claimant_role, cu.department AS claimant_department,
                    ru.full_name AS finder_name, ru.email AS finder_email,
                    rev.full_name AS reviewer_name
             FROM claims cl
             JOIN items i ON i.id = cl.item_id
             JOIN categories c ON c.id = i.category_id
             JOIN locations l ON l.id = i.location_id
             JOIN users cu ON cu.id = cl.claimant_id
             JOIN users ru ON ru.id = i.user_id
             LEFT JOIN users rev ON rev.id = cl.reviewed_by
             WHERE cl.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $claimId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function submit(int $itemId, int $claimantId, array $input, ?array $proofFile = null): array
    {
        $item = ItemService::findById($itemId);
        if (!$item) {
            return ['ok' => false, 'errors' => ['The requested item report does not exist.'], 'claim_id' => null];
        }
        if ($item['type'] !== 'Found') {
            return ['ok' => false, 'errors' => ['Ownership claims can only be submitted on Found item reports.'], 'claim_id' => null];
        }
        if (in_array($item['status'], ['Claimed/Returned', 'Closed'], true)) {
            return ['ok' => false, 'errors' => ['This item has already been returned or closed.'], 'claim_id' => null];
        }
        if ((int) $item['user_id'] === $claimantId) {
            return ['ok' => false, 'errors' => ['You cannot submit an ownership claim on an item you reported finding yourself.'], 'claim_id' => null];
        }

        $pdo = Database::getConnection();
        $dup = $pdo->prepare(
            "SELECT id FROM claims WHERE item_id = :item_id AND claimant_id = :uid AND status IN ('Pending', 'Under Review') LIMIT 1"
        );
        $dup->execute([':item_id' => $itemId, ':uid' => $claimantId]);
        if ($dup->fetch()) {
            return ['ok' => false, 'errors' => ['You already have an active ownership claim under review for this item.'], 'claim_id' => null];
        }

        $verificationDetails = Security::sanitizeText($input['verification_details'] ?? '', 2500);
        $identifyingMarks    = Security::sanitizeString($input['identifying_marks'] ?? '', 255);
        $serialHint          = Security::sanitizeString($input['serial_or_id_hint'] ?? '', 120);
        $lostContext         = Security::sanitizeString($input['lost_context'] ?? '', 255);

        $errors = [];
        if (mb_strlen($verificationDetails) < 20) {
            $errors[] = 'Please provide detailed private verification proof (at least 20 characters) so the administrator can confirm ownership.';
        }

        $proofFilename = null;
        if ($proofFile !== null && ($proofFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = Security::uploadImage($proofFile, PROOF_UPLOAD_DIR, 'proof');
            if (!$upload['ok']) {
                $errors[] = (string) $upload['error'];
            } else {
                $proofFilename = $upload['filename'];
            }
        }

        if (!empty($errors)) {
            if ($proofFilename) {
                Security::deleteFileIfExists(PROOF_UPLOAD_DIR, $proofFilename);
            }
            return ['ok' => false, 'errors' => $errors, 'claim_id' => null];
        }

        $stmt = $pdo->prepare(
            'INSERT INTO claims
             (item_id, claimant_id, verification_details, identifying_marks, serial_or_id_hint, lost_context, proof_image_path, status)
             VALUES (:item_id, :claimant_id, :details, :marks, :serial, :context, :proof, :status)'
        );
        $stmt->execute([
            ':item_id'     => $itemId,
            ':claimant_id' => $claimantId,
            ':details'     => $verificationDetails,
            ':marks'       => $identifyingMarks !== '' ? $identifyingMarks : null,
            ':serial'      => $serialHint !== '' ? $serialHint : null,
            ':context'     => $lostContext !== '' ? $lostContext : null,
            ':proof'       => $proofFilename,
            ':status'      => 'Pending',
        ]);
        $claimId = (int) $pdo->lastInsertId();

        // Transition item into 'Under Review' if still Reported or Matched
        if (in_array($item['status'], ['Reported', 'Matched'], true)) {
            ItemService::updateStatus(
                $itemId,
                'Under Review',
                $claimantId,
                'Ownership claim #' . $claimId . ' submitted for administrator verification.'
            );
        }

        auditLog($claimantId, 'CLAIM_SUBMIT', 'claim', $claimId, 'Submitted ownership claim for "' . $item['title'] . '"');

        NotificationService::notifyAdmins(
            'New ownership claim #' . $claimId,
            'A user submitted a verified ownership claim for "' . $item['title'] . '". Please review the private proof.',
            'claim',
            'admin/claim_review.php?id=' . $claimId
        );

        NotificationService::create(
            $claimantId,
            'Ownership claim submitted',
            'Your claim for "' . $item['title'] . '" is now pending administrator verification. We will notify you once reviewed.',
            'claim',
            'my_claims.php'
        );

        return ['ok' => true, 'errors' => [], 'claim_id' => $claimId];
    }

    /**
     * Admin review decision: Under Review / Approved / Rejected.
     */
    public static function review(int $claimId, int $adminId, string $decision, string $adminNotes = ''): array
    {
        if (!in_array($decision, ['Under Review', 'Approved', 'Rejected'], true)) {
            return ['ok' => false, 'error' => 'Invalid review decision.'];
        }

        $claim = self::findById($claimId);
        if (!$claim) {
            return ['ok' => false, 'error' => 'Claim record not found.'];
        }

        $cleanNotes = Security::sanitizeText($adminNotes, 1500);
        if ($decision === 'Rejected' && mb_strlen($cleanNotes) < 5) {
            return ['ok' => false, 'error' => 'Please provide a brief reason when rejecting an ownership claim.'];
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $returnedAtSql = $decision === 'Approved' ? ', returned_at = NOW()' : '';
            $stmt = $pdo->prepare(
                "UPDATE claims
                 SET status = :status, admin_notes = :notes, reviewed_by = :admin_id, reviewed_at = NOW() $returnedAtSql
                 WHERE id = :id"
            );
            $stmt->execute([
                ':status'   => $decision,
                ':notes'    => $cleanNotes !== '' ? $cleanNotes : null,
                ':admin_id' => $adminId,
                ':id'       => $claimId,
            ]);

            $itemId = (int) $claim['item_id'];

            if ($decision === 'Approved') {
                // Reject any other competing open claims for this same item
                $competingStmt = $pdo->prepare(
                    "SELECT id, claimant_id FROM claims
                     WHERE item_id = :item_id AND id <> :claim_id AND status IN ('Pending', 'Under Review')"
                );
                $competingStmt->execute([':item_id' => $itemId, ':claim_id' => $claimId]);
                $competing = $competingStmt->fetchAll();

                foreach ($competing as $other) {
                    $pdo->prepare(
                        "UPDATE claims SET status = 'Rejected', admin_notes = :note, reviewed_by = :admin_id, reviewed_at = NOW() WHERE id = :id"
                    )->execute([
                        ':note'     => 'Another ownership claim was verified and approved for this item.',
                        ':admin_id' => $adminId,
                        ':id'       => (int) $other['id'],
                    ]);
                    NotificationService::create(
                        (int) $other['claimant_id'],
                        'Ownership claim not approved',
                        'Your claim for "' . $claim['item_title'] . '" was closed because another claim was verified by the administrator.',
                        'claim',
                        'my_claims.php'
                    );
                }

                // Mark item as Claimed/Returned and clean up open matches
                $pdo->prepare("UPDATE items SET status = 'Claimed/Returned' WHERE id = :id")
                    ->execute([':id' => $itemId]);
                ItemService::logStatusChange(
                    $itemId,
                    $claim['item_status'],
                    'Claimed/Returned',
                    $adminId,
                    'Ownership verified via Claim #' . $claimId . ' (' . $claim['claimant_name'] . ').'
                );
                $pdo->prepare('DELETE FROM item_matches WHERE lost_item_id = :id1 OR found_item_id = :id2')
                    ->execute([':id1' => $itemId, ':id2' => $itemId]);

                // Notify approved claimant & finder
                NotificationService::create(
                    (int) $claim['claimant_id'],
                    'Ownership claim approved!',
                    'Great news! Your claim for "' . $claim['item_title'] . '" has been verified and approved. Please visit the Campus Lost-and-Found Office with your University ID.' . ($cleanNotes !== '' ? ' Admin note: ' . $cleanNotes : ''),
                    'success',
                    'my_claims.php'
                );
                NotificationService::create(
                    (int) $claim['item_reporter_id'],
                    'Found item claimed by verified owner',
                    'The item "' . $claim['item_title'] . '" you reported has been verified and marked Claimed/Returned. Thank you for helping the campus community!',
                    'success',
                    'item_detail.php?id=' . $itemId
                );
            } elseif ($decision === 'Rejected') {
                // If no other active claims remain on the item, revert status back to Matched or Reported
                $openStmt = $pdo->prepare(
                    "SELECT COUNT(*) FROM claims WHERE item_id = :item_id AND status IN ('Pending', 'Under Review')"
                );
                $openStmt->execute([':item_id' => $itemId]);
                $remainingOpen = (int) $openStmt->fetchColumn();

                if ($remainingOpen === 0 && $claim['item_status'] === 'Under Review') {
                    $hasMatchStmt = $pdo->prepare(
                        'SELECT COUNT(*) FROM item_matches WHERE (lost_item_id = :id1 OR found_item_id = :id2) AND is_dismissed = 0'
                    );
                    $hasMatchStmt->execute([':id1' => $itemId, ':id2' => $itemId]);
                    $fallbackStatus = ((int) $hasMatchStmt->fetchColumn() > 0) ? 'Matched' : 'Reported';

                    $pdo->prepare('UPDATE items SET status = :st WHERE id = :id')
                        ->execute([':st' => $fallbackStatus, ':id' => $itemId]);
                    ItemService::logStatusChange(
                        $itemId,
                        'Under Review',
                        $fallbackStatus,
                        $adminId,
                        'Claim #' . $claimId . ' rejected; item reopened for rightful owner.'
                    );
                }

                NotificationService::create(
                    (int) $claim['claimant_id'],
                    'Ownership claim rejected',
                    'Your claim for "' . $claim['item_title'] . '" could not be verified. Reason: ' . $cleanNotes,
                    'danger',
                    'my_claims.php'
                );
            } else {
                NotificationService::create(
                    (int) $claim['claimant_id'],
                    'Ownership claim under review',
                    'An administrator is currently reviewing your ownership claim for "' . $claim['item_title'] . '".',
                    'info',
                    'my_claims.php'
                );
            }

            auditLog(
                $adminId,
                'CLAIM_' . strtoupper(str_replace(' ', '_', $decision)),
                'claim',
                $claimId,
                sprintf('Claim #%d for "%s" marked as %s', $claimId, $claim['item_title'], $decision)
            );

            $pdo->commit();
            return ['ok' => true, 'error' => null];
        } catch (Throwable $e) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Failed to save claim decision: ' . $e->getMessage()];
        }
    }

    public static function getForUser(int $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT cl.*, i.title AS item_title, i.image_path AS item_image,
                    i.status AS item_status, i.color AS item_color,
                    c.name AS category_name, l.name AS location_name,
                    rev.full_name AS reviewer_name
             FROM claims cl
             JOIN items i ON i.id = cl.item_id
             JOIN categories c ON c.id = i.category_id
             JOIN locations l ON l.id = i.location_id
             LEFT JOIN users rev ON rev.id = cl.reviewed_by
             WHERE cl.claimant_id = :uid
             ORDER BY cl.created_at DESC'
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    public static function getAll(?string $statusFilter = null): array
    {
        $pdo = Database::getConnection();
        $params = [];
        $where = '';
        if ($statusFilter && in_array($statusFilter, CLAIM_STATUSES, true)) {
            $where = 'WHERE cl.status = :status';
            $params[':status'] = $statusFilter;
        }
        $stmt = $pdo->prepare(
            "SELECT cl.*, i.title AS item_title, i.image_path AS item_image,
                    i.status AS item_status, c.name AS category_name, l.name AS location_name,
                    u.full_name AS claimant_name, u.reg_number AS claimant_reg, u.email AS claimant_email,
                    rev.full_name AS reviewer_name
             FROM claims cl
             JOIN items i ON i.id = cl.item_id
             JOIN categories c ON c.id = i.category_id
             JOIN locations l ON l.id = i.location_id
             JOIN users u ON u.id = cl.claimant_id
             LEFT JOIN users rev ON rev.id = cl.reviewed_by
             $where
             ORDER BY FIELD(cl.status, 'Pending', 'Under Review', 'Approved', 'Rejected'), cl.created_at DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
