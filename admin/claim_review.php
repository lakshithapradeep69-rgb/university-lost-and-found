<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
AuthService::requireAdmin();

$admin = AuthService::user();
$claimId = (int) ($_GET['id'] ?? 0);
$claim = ClaimService::findById($claimId);

if (!$claim) {
    setFlash('warning', 'Claim record not found.');
    redirect(url('admin/claims.php'));
}

if (isPost()) {
    Security::requireCsrf();
    $decision = (string) ($_POST['decision'] ?? '');
    $notes = (string) ($_POST['admin_notes'] ?? '');
    $res = ClaimService::review($claimId, (int) $admin['id'], $decision, $notes);
    if ($res['ok']) {
        setFlash('success', 'Claim #' . $claimId . ' updated to "' . $decision . '". Notifications and audit logs have been saved.');
        redirect(url('admin/claim_review.php?id=' . $claimId));
    }
    setFlash('danger', $res['error'] ?? 'Could not save decision.');
    redirect(url('admin/claim_review.php?id=' . $claimId));
}

// Check if claimant also has a matching Lost report for extra verification confidence
$relatedLostStmt = Database::getConnection()->prepare(
    "SELECT i.id, i.title, i.item_date, i.color, m.score
     FROM items i
     LEFT JOIN item_matches m ON m.lost_item_id = i.id AND m.found_item_id = :fid
     WHERE i.user_id = :uid AND i.type = 'Lost'
     ORDER BY m.score DESC, i.created_at DESC
     LIMIT 3"
);
$relatedLostStmt->execute([':fid' => (int) $claim['item_id'], ':uid' => (int) $claim['claimant_id']]);
$relatedLost = $relatedLostStmt->fetchAll();

$pageTitle = 'Review Claim #' . $claimId;
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">
            <?php require dirname(__DIR__) . '/includes/sidebar_admin.php'; ?>
        </div>
        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <a href="<?= e(url('admin/claims.php')) ?>" class="small text-decoration-none">&larr; Back to Claims Queue</a>
                    <h1 class="h3 fw-bold mb-0 mt-1">Ownership Verification — Claim #<?= (int) $claimId ?></h1>
                </div>
                <?= claimStatusBadge($claim['status']) ?>
            </div>

            <!-- Side-by-Side Private Verification Panel -->
            <div class="row g-4 mb-4">
                <!-- Left: Found Item & Finder's Private Notes -->
                <div class="col-md-6">
                    <div class="clf-card p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h5 class="fw-bold mb-0"><i class="bi bi-box-seam text-success me-2"></i>Found Item Record</h5>
                            <?= itemStatusBadge($claim['item_status']) ?>
                        </div>
                        <img src="<?= e(itemImageUrl($claim['item_image'])) ?>" alt="" class="img-fluid rounded-3 border mb-3 w-100" style="max-height:190px;object-fit:cover;">
                        <h6 class="fw-bold mb-1"><?= e($claim['item_title']) ?></h6>
                        <div class="small text-muted mb-3">
                            <?= e($claim['category_name']) ?> &bull; <?= e($claim['item_color']) ?> &bull; <?= e($claim['item_brand'] ?: 'No brand') ?><br>
                            Found at <?= e($claim['location_name']) ?> on <?= e(formatDate($claim['item_date'])) ?>
                        </div>
                        <div class="small mb-3"><strong>Public Description:</strong><br><?= e($claim['item_description']) ?></div>

                        <div class="clf-private-box">
                            <div class="fw-bold small text-warning-emphasis mb-1">
                                <i class="bi bi-shield-lock-fill me-1"></i>Finder's Private Notes (Ground Truth)
                            </div>
                            <div class="small">
                                <?= !empty($claim['item_private_notes'])
                                    ? nl2br(e($claim['item_private_notes']))
                                    : '<span class="text-muted fst-italic">No private notes provided by the finder.</span>' ?>
                            </div>
                        </div>
                        <div class="small text-muted mt-2">Reported by: <strong><?= e($claim['finder_name']) ?></strong> (<?= e($claim['finder_email']) ?>)</div>
                    </div>
                </div>

                <!-- Right: Claimant's Private Evidence -->
                <div class="col-md-6">
                    <div class="clf-card p-4 h-100">
                        <h5 class="fw-bold mb-3"><i class="bi bi-person-check text-primary me-2"></i>Claimant's Verification Proof</h5>
                        <div class="bg-light rounded-3 p-3 border small mb-3">
                            <div class="fw-bold text-navy"><?= e($claim['claimant_name']) ?></div>
                            <div class="text-muted"><?= e(roleLabel($claim['claimant_role'])) ?> &bull; <?= e($claim['claimant_reg'] ?: 'No Reg ID') ?></div>
                            <div class="text-muted"><?= e($claim['claimant_email']) ?><?= !empty($claim['claimant_phone']) ? ' &bull; ' . e($claim['claimant_phone']) : '' ?></div>
                            <?php if (!empty($claim['claimant_department'])): ?>
                                <div class="text-muted"><?= e($claim['claimant_department']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <div class="small fw-600 text-muted mb-1">Private Proof Statement:</div>
                            <div class="p-3 bg-primary-subtle bg-opacity-50 border border-primary-subtle rounded-3 small" style="white-space: pre-line;"><?= e($claim['verification_details']) ?></div>
                        </div>

                        <div class="row g-2 small mb-3">
                            <div class="col-12">
                                <strong>Identifying Marks:</strong> <?= e($claim['identifying_marks'] ?: '—') ?>
                            </div>
                            <div class="col-12">
                                <strong>Serial / ID Hint:</strong> <?= e($claim['serial_or_id_hint'] ?: '—') ?>
                            </div>
                            <div class="col-12">
                                <strong>Loss Context:</strong> <?= e($claim['lost_context'] ?: '—') ?>
                            </div>
                        </div>

                        <?php if (!empty($claim['proof_image_path'])): ?>
                            <div class="mb-3">
                                <div class="small fw-600 text-muted mb-1">Uploaded Private Proof Photo:</div>
                                <a href="<?= e(url('proof_file.php?claim_id=' . (int) $claim['id'])) ?>" target="_blank">
                                    <img src="<?= e(url('proof_file.php?claim_id=' . (int) $claim['id'])) ?>" alt="Proof" class="img-fluid rounded-3 border" style="max-height:170px;">
                                </a>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($relatedLost)): ?>
                            <div class="pt-2 border-top small">
                                <div class="fw-600 mb-1"><i class="bi bi-stars text-primary me-1"></i>Claimant's Related Lost Reports:</div>
                                <?php foreach ($relatedLost as $rl): ?>
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <a href="<?= e(url('item_detail.php?id=' . (int) $rl['id'])) ?>" target="_blank" class="text-decoration-none"><?= e($rl['title']) ?></a>
                                        <?php if ($rl['score'] !== null): ?>
                                            <span class="badge bg-success-subtle text-success-emphasis"><?= (int) $rl['score'] ?>% match</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Admin Decision Form -->
            <div class="clf-card p-4">
                <h5 class="fw-bold mb-2">Record Administrator Decision</h5>
                <p class="small text-muted mb-3">
                    Approving this claim automatically marks the item <strong>Claimed/Returned</strong>, closes any competing open claims, notifies both users, and logs the action in the Audit Log.
                </p>

                <?php if (!empty($claim['reviewed_at'])): ?>
                    <div class="alert alert-light border small mb-3">
                        Last reviewed by <strong><?= e($claim['reviewer_name'] ?: 'Admin') ?></strong> on <?= e(date('d M Y, h:i A', strtotime($claim['reviewed_at']))) ?>.
                        <?php if (!empty($claim['admin_notes'])): ?>
                            <div class="mt-1"><strong>Saved Note:</strong> <?= e($claim['admin_notes']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form method="post">
                    <?= Security::csrfField() ?>
                    <div class="mb-3">
                        <label for="admin_notes" class="form-label small fw-600">Decision / Pickup Notes (Required when rejecting)</label>
                        <textarea id="admin_notes" name="admin_notes" rows="3" class="form-control" placeholder="e.g., Details match hidden card number and sticker. Approved for collection at Main Gate Security Office with University ID."><?= e((string) ($claim['admin_notes'] ?? '')) ?></textarea>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" name="decision" value="Approved" class="btn btn-success px-4 fw-600" onclick="return confirm('Approve this ownership claim and mark the item Claimed/Returned?');">
                            <i class="bi bi-check-circle me-1"></i>Approve &amp; Release Item
                        </button>
                        <button type="submit" name="decision" value="Under Review" class="btn btn-info text-dark px-3 fw-600">
                            <i class="bi bi-hourglass-split me-1"></i>Mark Under Review
                        </button>
                        <button type="submit" name="decision" value="Rejected" class="btn btn-outline-danger px-4 fw-600" onclick="return confirm('Reject this ownership claim?');">
                            <i class="bi bi-x-circle me-1"></i>Reject Claim
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
