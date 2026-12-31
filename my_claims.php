<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';
AuthService::requireLogin();

$user = AuthService::user();
$claims = ClaimService::getForUser((int) $user['id']);

$pageTitle = 'My Ownership Claims';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">My Ownership Claims</h1>
        <p class="text-muted small mb-0">Monitor administrator review status and pickup instructions for your submitted ownership claims.</p>
    </div>

    <?php if (empty($claims)): ?>
        <div class="clf-card p-5 text-center">
            <i class="bi bi-shield-check fs-1 text-muted d-block mb-2"></i>
            <h5 class="fw-bold">No ownership claims submitted</h5>
            <p class="text-muted small mb-3">If you spot your lost belonging in Found Items, submit a verified claim with private proof.</p>
            <a href="<?= e(url('items.php?type=Found')) ?>" class="btn btn-primary btn-sm">Browse Found Items</a>
        </div>
    <?php else: ?>
        <div class="d-grid gap-3">
            <?php foreach ($claims as $cl): ?>
                <div class="clf-card p-4">
                    <div class="d-flex flex-column flex-md-row gap-3 justify-content-between align-items-md-start mb-3">
                        <div class="d-flex gap-3">
                            <img src="<?= e(itemImageUrl($cl['item_image'])) ?>" alt="" class="rounded-3 border flex-shrink-0" style="width:92px;height:70px;object-fit:cover;">
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <?= claimStatusBadge($cl['status']) ?>
                                    <span class="small text-muted">Claim #<?= (int) $cl['id'] ?></span>
                                    <span class="small text-muted">&bull; <?= e(timeAgo($cl['created_at'])) ?></span>
                                </div>
                                <a href="<?= e(url('item_detail.php?id=' . (int) $cl['item_id'])) ?>" class="h6 fw-bold text-navy text-decoration-none"><?= e($cl['item_title']) ?></a>
                                <div class="small text-muted"><?= e($cl['category_name']) ?> &bull; <?= e($cl['location_name']) ?></div>
                            </div>
                        </div>
                        <a href="<?= e(url('item_detail.php?id=' . (int) $cl['item_id'])) ?>" class="btn btn-outline-primary btn-sm rounded-3 flex-shrink-0">View Item</a>
                    </div>

                    <div class="bg-light rounded-3 p-3 border small mb-2">
                        <div class="fw-600 text-muted mb-1"><i class="bi bi-lock me-1"></i>Your Submitted Private Verification Proof:</div>
                        <div style="white-space: pre-line;"><?= e($cl['verification_details']) ?></div>
                        <?php if (!empty($cl['identifying_marks']) || !empty($cl['serial_or_id_hint'])): ?>
                            <div class="mt-2 pt-2 border-top d-flex flex-wrap gap-3 text-muted">
                                <?php if (!empty($cl['identifying_marks'])): ?>
                                    <span><strong>Marks:</strong> <?= e($cl['identifying_marks']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($cl['serial_or_id_hint'])): ?>
                                    <span><strong>Serial/ID Hint:</strong> <?= e($cl['serial_or_id_hint']) ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($cl['proof_image_path'])): ?>
                            <div class="mt-2">
                                <a href="<?= e(url('proof_file.php?claim_id=' . (int) $cl['id'])) ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-image me-1"></i>View Uploaded Proof Image
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($cl['status'] === 'Approved'): ?>
                        <div class="alert alert-success border-0 small mb-0 mt-2">
                            <i class="bi bi-check-circle-fill me-1"></i><strong>Approved!</strong> Please visit the <strong>Main Gate &amp; Security Office</strong> with your University ID to collect your item.
                            <?php if (!empty($cl['admin_notes'])): ?>
                                <div class="mt-1"><strong>Admin Note:</strong> <?= e($cl['admin_notes']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($cl['status'] === 'Rejected'): ?>
                        <div class="alert alert-danger border-0 small mb-0 mt-2">
                            <i class="bi bi-x-circle-fill me-1"></i><strong>Not Approved.</strong>
                            <?= !empty($cl['admin_notes']) ? e($cl['admin_notes']) : 'Ownership could not be verified from the details provided.' ?>
                        </div>
                    <?php elseif (!empty($cl['admin_notes'])): ?>
                        <div class="alert alert-info border-0 small mb-0 mt-2">
                            <strong>Admin Note:</strong> <?= e($cl['admin_notes']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
