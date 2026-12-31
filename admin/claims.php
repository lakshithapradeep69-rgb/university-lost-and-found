<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
AuthService::requireAdmin();

$statusFilter = $_GET['status'] ?? '';
$claims = ClaimService::getAll($statusFilter !== '' ? $statusFilter : null);

$pageTitle = 'Manage Ownership Claims';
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
                    <h1 class="h3 fw-bold mb-1">Ownership Claims Management</h1>
                    <p class="text-muted small mb-0">Verify private ownership evidence before approving item returns.</p>
                </div>
            </div>

            <!-- Status Filter Tabs -->
            <div class="d-flex flex-wrap gap-2 mb-3">
                <a href="<?= e(url('admin/claims.php')) ?>" class="btn btn-sm <?= $statusFilter === '' ? 'btn-dark' : 'btn-outline-secondary' ?> rounded-pill px-3">All</a>
                <?php foreach (CLAIM_STATUSES as $st): ?>
                    <a href="<?= e(url('admin/claims.php?status=' . urlencode($st))) ?>" class="btn btn-sm <?= $statusFilter === $st ? 'btn-dark' : 'btn-outline-secondary' ?> rounded-pill px-3"><?= e($st) ?></a>
                <?php endforeach; ?>
            </div>

            <div class="clf-card overflow-hidden">
                <?php if (empty($claims)): ?>
                    <div class="p-5 text-center text-muted small">No ownership claims match this filter.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light text-uppercase text-muted">
                                <tr>
                                    <th>Claim</th>
                                    <th>Found Item</th>
                                    <th>Claimant</th>
                                    <th>Status</th>
                                    <th>Submitted</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($claims as $cl): ?>
                                    <tr>
                                        <td class="fw-600">#<?= (int) $cl['id'] ?></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= e(itemImageUrl($cl['item_image'])) ?>" alt="" class="rounded border" style="width:44px;height:34px;object-fit:cover;">
                                                <div>
                                                    <div class="fw-600 text-navy"><?= e($cl['item_title']) ?></div>
                                                    <div class="text-muted"><?= e($cl['location_name']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-600"><?= e($cl['claimant_name']) ?></div>
                                            <div class="text-muted"><?= e($cl['claimant_reg'] ?: $cl['claimant_email']) ?></div>
                                        </td>
                                        <td><?= claimStatusBadge($cl['status']) ?></td>
                                        <td class="text-muted text-nowrap"><?= e(timeAgo($cl['created_at'])) ?></td>
                                        <td class="text-end">
                                            <a href="<?= e(url('admin/claim_review.php?id=' . (int) $cl['id'])) ?>" class="btn btn-primary btn-sm rounded-3">
                                                <i class="bi bi-search me-1"></i>Review
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
