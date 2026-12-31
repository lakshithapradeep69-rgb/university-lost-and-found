<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

$itemId = (int) ($_GET['id'] ?? 0);
$item = ItemService::findById($itemId);

if (!$item) {
    setFlash('warning', 'The requested item report could not be found.');
    redirect(url('items.php'));
}

$currentUser = AuthService::user();
$isOwner = $currentUser && (int) $currentUser['id'] === (int) $item['user_id'];
$isAdmin = $currentUser && $currentUser['role'] === 'admin';
$canSeePrivate = $isOwner || $isAdmin;

// Handle delete request
if (isPost() && ($_POST['action'] ?? '') === 'delete') {
    Security::requireCsrf();
    if (!$currentUser) {
        redirect(url('login.php'));
    }
    $res = ItemService::delete($itemId, (int) $currentUser['id'], $isAdmin);
    if ($res['ok']) {
        setFlash('success', 'Item report deleted successfully.');
        redirect($isAdmin ? url('admin/items.php') : url('my_reports.php'));
    }
    setFlash('danger', $res['error'] ?? 'Could not delete report.');
    redirect(url('item_detail.php?id=' . $itemId));
}

$matches = SmartMatcher::getMatchesForItem($itemId, $item['type']);
$history = ItemService::getStatusHistory($itemId);

// Check if current user already submitted an active claim on this item
$userActiveClaim = null;
if ($currentUser && $item['type'] === 'Found') {
    $cStmt = Database::getConnection()->prepare(
        'SELECT id, status FROM claims WHERE item_id = :iid AND claimant_id = :uid ORDER BY created_at DESC LIMIT 1'
    );
    $cStmt->execute([':iid' => $itemId, ':uid' => (int) $currentUser['id']]);
    $userActiveClaim = $cStmt->fetch() ?: null;
}

$pageTitle = $item['title'];
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= e(url('items.php?type=' . $item['type'])) ?>"><?= e($item['type']) ?> Items</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e(truncateText($item['title'], 40)) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Main Column -->
        <div class="col-lg-8">
            <div class="clf-card overflow-hidden mb-4">
                <div class="bg-light text-center border-bottom position-relative" style="max-height: 410px; overflow: hidden;">
                    <img src="<?= e(itemImageUrl($item['image_path'])) ?>" alt="<?= e($item['title']) ?>" class="img-fluid w-100" style="max-height: 410px; object-fit: contain;">
                </div>
                <div class="p-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <?= itemTypeBadge($item['type']) ?>
                            <?= itemStatusBadge($item['status']) ?>
                            <span class="text-muted small">#<?= (int) $item['id'] ?></span>
                        </div>
                        <span class="small text-muted">Reported <?= e(timeAgo($item['created_at'])) ?></span>
                    </div>

                    <h1 class="h3 fw-bold text-navy mb-3"><?= e($item['title']) ?></h1>

                    <p class="text-secondary mb-4" style="line-height: 1.7; white-space: pre-line;"><?= e($item['description']) ?></p>

                    <div class="row g-3 mb-4">
                        <div class="col-sm-6 col-md-4">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <div class="text-muted small mb-1"><i class="bi bi-tag me-1"></i>Category</div>
                                <div class="fw-600 small"><?= e($item['category_name']) ?></div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <div class="text-muted small mb-1"><i class="bi bi-palette me-1"></i>Primary Colour</div>
                                <div class="fw-600 small"><?= e($item['color']) ?></div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <div class="text-muted small mb-1"><i class="bi bi-award me-1"></i>Brand / Make</div>
                                <div class="fw-600 small"><?= e($item['brand'] ?: 'Not specified') ?></div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <div class="text-muted small mb-1"><i class="bi bi-calendar-event me-1"></i>Date <?= $item['type'] === 'Found' ? 'Found' : 'Lost' ?></div>
                                <div class="fw-600 small"><?= e(formatDate($item['item_date'])) ?></div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-8">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <div class="text-muted small mb-1"><i class="bi bi-geo-alt me-1"></i>Campus Location &amp; Zone</div>
                                <div class="fw-600 small">
                                    <?= e($item['location_name']) ?>
                                    <span class="badge bg-white text-secondary border ms-1 fw-normal"><?= e($item['location_zone']) ?></span>
                                    <?php if (!empty($item['location_detail'])): ?>
                                        <div class="text-muted fw-normal mt-1"><?= e($item['location_detail']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($item['keywords'])): ?>
                        <div class="mb-3">
                            <div class="small text-muted fw-600 mb-2">Matching Keywords</div>
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach (array_filter(array_map('trim', preg_split('/[,\s]+/', (string) $item['keywords']))) as $kw): ?>
                                    <span class="badge bg-primary-subtle text-primary-emphasis fw-normal rounded-pill px-2 py-1">#<?= e($kw) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($canSeePrivate && !empty($item['private_notes'])): ?>
                        <div class="clf-private-box mt-4">
                            <div class="d-flex align-items-center gap-2 fw-bold small text-warning-emphasis mb-1">
                                <i class="bi bi-shield-lock-fill"></i>Private Verification Notes (Visible only to Reporter &amp; Admin)
                            </div>
                            <div class="small text-dark mb-0" style="white-space: pre-line;"><?= e($item['private_notes']) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Potential Smart Matches Section -->
            <?php if (!in_array($item['status'], ['Claimed/Returned', 'Closed'], true)): ?>
                <div class="clf-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h2 class="h5 fw-bold mb-0"><i class="bi bi-stars text-primary me-2"></i>Rule-Based Smart Matches</h2>
                            <div class="small text-muted">Automatically compared against opposite <?= $item['type'] === 'Lost' ? 'Found' : 'Lost' ?> reports.</div>
                        </div>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2"><?= count($matches) ?> Found</span>
                    </div>

                    <?php if (empty($matches)): ?>
                        <div class="text-center py-4 text-muted small">
                            <i class="bi bi-search fs-3 d-block mb-2 opacity-50"></i>
                            No matching <?= $item['type'] === 'Lost' ? 'Found' : 'Lost' ?> reports meet the similarity threshold yet.
                            Our matcher runs automatically whenever a new report is added!
                        </div>
                    <?php else: ?>
                        <div class="d-grid gap-3">
                            <?php foreach ($matches as $m): ?>
                                <?php
                                $sc = (int) $m['score'];
                                $scClass = $sc >= 75 ? 'clf-score-high' : ($sc >= 55 ? 'clf-score-mid' : 'clf-score-low');
                                ?>
                                <div class="border rounded-3 p-3 bg-light bg-opacity-50">
                                    <div class="d-flex flex-column flex-sm-row gap-3 align-items-sm-center">
                                        <img src="<?= e(itemImageUrl($m['peer_image'])) ?>" alt="<?= e($m['peer_title']) ?>" class="rounded-3 border flex-shrink-0" style="width:92px;height:72px;object-fit:cover;">
                                        <div class="flex-grow-1">
                                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                <?= itemTypeBadge($m['peer_type']) ?>
                                                <a href="<?= e(url('item_detail.php?id=' . (int) $m['peer_id'])) ?>" class="fw-bold text-navy text-decoration-none">
                                                    <?= e($m['peer_title']) ?>
                                                </a>
                                            </div>
                                            <div class="small text-muted mb-2">
                                                <i class="bi bi-geo-alt me-1"></i><?= e($m['peer_location']) ?> &bull;
                                                <i class="bi bi-palette me-1"></i><?= e($m['peer_color']) ?> &bull;
                                                <?= e(formatDate($m['peer_date'])) ?>
                                            </div>
                                            <div class="d-flex flex-wrap gap-1 small">
                                                <span class="badge bg-white text-dark border fw-normal">Cat <?= (int) $m['category_score'] ?>/30</span>
                                                <span class="badge bg-white text-dark border fw-normal">KW <?= (int) $m['keyword_score'] ?>/30</span>
                                                <span class="badge bg-white text-dark border fw-normal">Col <?= (int) $m['color_score'] ?>/15</span>
                                                <span class="badge bg-white text-dark border fw-normal">Loc <?= (int) $m['location_score'] ?>/15</span>
                                                <span class="badge bg-white text-dark border fw-normal">Date <?= (int) $m['date_score'] ?>/10</span>
                                            </div>
                                        </div>
                                        <div class="d-flex flex-sm-column align-items-center gap-2 flex-shrink-0">
                                            <div class="clf-score-pill <?= $scClass ?>">
                                                <?= $sc ?>%
                                                <div class="fw-normal" style="font-size:0.65rem;">MATCH</div>
                                            </div>
                                            <a href="<?= e(url('item_detail.php?id=' . (int) $m['peer_id'])) ?>" class="btn btn-sm btn-primary rounded-3">
                                                Inspect
                                            </a>
                                        </div>
                                    </div>
                                    <?php if (!empty($m['details']['reasons'])): ?>
                                        <div class="small text-muted mt-2 pt-2 border-top">
                                            <i class="bi bi-info-circle me-1 text-primary"></i>
                                            <?= e(implode(' • ', $m['details']['reasons'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Action Card -->
            <div class="clf-card p-4 mb-4">
                <h5 class="fw-bold mb-3">Actions</h5>

                <?php if ($item['type'] === 'Found' && !in_array($item['status'], ['Claimed/Returned', 'Closed'], true)): ?>
                    <?php if ($isOwner): ?>
                        <div class="alert alert-info border-0 small mb-3">
                            <i class="bi bi-info-circle me-1"></i>You reported finding this item. Administrators will review any incoming ownership claims before release.
                        </div>
                    <?php elseif ($userActiveClaim && in_array($userActiveClaim['status'], ['Pending', 'Under Review'], true)): ?>
                        <div class="alert alert-warning border-0 small mb-3">
                            <i class="bi bi-hourglass-split me-1"></i>Your ownership claim (#<?= (int) $userActiveClaim['id'] ?>) is currently <strong><?= e($userActiveClaim['status']) ?></strong>.
                        </div>
                        <a href="<?= e(url('my_claims.php')) ?>" class="btn btn-outline-primary w-100 mb-2">View My Claim Status</a>
                    <?php else: ?>
                        <p class="small text-muted mb-3">
                            Is this your belonging? Submit a <strong>verified ownership claim</strong> with private proof details. Only the administrator sees your proof.
                        </p>
                        <a href="<?= e(url('submit_claim.php?item_id=' . (int) $item['id'])) ?>" class="btn btn-success w-100 py-2 fw-600 mb-2 rounded-3">
                            <i class="bi bi-shield-check me-1"></i>Claim This Item
                        </a>
                    <?php endif; ?>
                <?php elseif ($item['status'] === 'Claimed/Returned'): ?>
                    <div class="alert alert-success border-0 small mb-3">
                        <i class="bi bi-patch-check-fill me-1"></i>This item has been verified and marked <strong>Claimed/Returned</strong>.
                    </div>
                <?php elseif ($item['type'] === 'Lost' && !$isOwner): ?>
                    <p class="small text-muted mb-3">
                        Did you find this item on campus? Submit a Found report so the Smart Matcher connects it safely and an Admin can verify the owner.
                    </p>
                    <a href="<?= e(url('report_item.php?type=Found&category_id=' . (int) $item['category_id'])) ?>" class="btn btn-success w-100 py-2 fw-600 mb-2 rounded-3">
                        <i class="bi bi-check-circle me-1"></i>I Found Something Similar
                    </a>
                <?php endif; ?>

                <?php if ($isOwner || $isAdmin): ?>
                    <hr>
                    <div class="d-grid gap-2">
                        <a href="<?= e(url('edit_item.php?id=' . (int) $item['id'])) ?>" class="btn btn-outline-primary btn-sm rounded-3">
                            <i class="bi bi-pencil-square me-1"></i>Edit Report
                        </a>
                        <?php if ($isAdmin): ?>
                            <a href="<?= e(url('admin/items.php?q=' . urlencode($item['title']))) ?>" class="btn btn-dark btn-sm rounded-3">
                                <i class="bi bi-speedometer2 me-1"></i>Manage in Admin
                            </a>
                        <?php endif; ?>
                        <form method="post" onsubmit="return confirm('Delete this item report permanently?');">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100 rounded-3">
                                <i class="bi bi-trash me-1"></i>Delete Report
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Reporter Info Card (Privacy-safe) -->
            <div class="clf-card p-4 mb-4">
                <h6 class="fw-bold mb-3">Reported By</h6>
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width:44px;height:44px;">
                        <?= e(mb_strtoupper(mb_substr($item['reporter_name'], 0, 1))) ?>
                    </div>
                    <div>
                        <div class="fw-600 small"><?= e($item['reporter_name']) ?></div>
                        <div class="text-muted" style="font-size:0.78rem;"><?= e(roleLabel($item['reporter_role'])) ?></div>
                    </div>
                </div>
                <?php if ($canSeePrivate || $item['contact_preference'] === 'email'): ?>
                    <div class="small text-muted mt-3 pt-3 border-top">
                        <div><i class="bi bi-envelope me-2"></i><?= e($item['reporter_email']) ?></div>
                        <?php if (!empty($item['reporter_phone']) && ($canSeePrivate || $item['contact_preference'] === 'phone')): ?>
                            <div class="mt-1"><i class="bi bi-telephone me-2"></i><?= e($item['reporter_phone']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="small text-muted mt-3 pt-3 border-top">
                        <i class="bi bi-lock me-1"></i>Direct contact details are protected. Use the verified claim workflow or contact the Campus Lost-and-Found Office.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Status History Timeline -->
            <div class="clf-card p-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-clock-history me-2 text-primary"></i>Status History</h6>
                <?php if (empty($history)): ?>
                    <div class="small text-muted">No status updates recorded.</div>
                <?php else: ?>
                    <div class="clf-timeline">
                        <?php foreach ($history as $h): ?>
                            <div class="clf-timeline-item">
                                <span class="clf-timeline-dot"></span>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="small fw-600"><?= e($h['new_status']) ?></span>
                                    <span class="text-muted" style="font-size:0.72rem;"><?= e(timeAgo($h['created_at'])) ?></span>
                                </div>
                                <?php if (!empty($h['note'])): ?>
                                    <div class="text-muted small mt-1"><?= e($h['note']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($h['changed_by_name'])): ?>
                                    <div class="text-secondary" style="font-size:0.72rem;">By <?= e($h['changed_by_name']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
