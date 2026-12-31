<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
AuthService::requireAdmin();

$stats = AdminService::getDashboardStats();
$pendingClaims = array_slice(ClaimService::getAll('Pending'), 0, 5);
$recentLogs = AdminService::getAuditLogs(8);
$maxCatCount = 1;
foreach ($stats['category_stats'] as $cs) {
    $maxCatCount = max($maxCatCount, (int) $cs['cnt']);
}

$pageTitle = 'Admin Dashboard';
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
                    <h1 class="h3 fw-bold mb-1">Administrator Dashboard</h1>
                    <p class="text-muted small mb-0">Monitor reports, verify ownership claims, and track campus item recovery.</p>
                </div>
                <a href="<?= e(url('admin/claims.php?status=Pending')) ?>" class="btn btn-warning btn-sm fw-600 rounded-3">
                    <i class="bi bi-patch-check me-1"></i>Review Pending Claims (<?= (int) $stats['pending_claims'] ?>)
                </a>
            </div>

            <!-- KPI Cards -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="clf-stat-card">
                        <div class="small text-muted mb-1">Total Reports</div>
                        <div class="h3 fw-bold mb-0"><?= (int) $stats['total_items'] ?></div>
                        <div class="small text-muted mt-1"><?= (int) $stats['lost_count'] ?> Lost &bull; <?= (int) $stats['found_count'] ?> Found</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="clf-stat-card border-warning-subtle">
                        <div class="small text-muted mb-1">Pending Claims</div>
                        <div class="h3 fw-bold text-warning-emphasis mb-0"><?= (int) $stats['pending_claims'] ?></div>
                        <div class="small text-muted mt-1"><?= (int) $stats['approved_claims'] ?> approved</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="clf-stat-card">
                        <div class="small text-muted mb-1">Smart Matches</div>
                        <div class="h3 fw-bold text-primary mb-0"><?= (int) $stats['matched_count'] ?></div>
                        <div class="small text-muted mt-1">Active rule pairs</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="clf-stat-card">
                        <div class="small text-muted mb-1">Recovery Rate</div>
                        <div class="h3 fw-bold text-success mb-0"><?= (int) $stats['recovery_rate'] ?>%</div>
                        <div class="small text-muted mt-1"><?= (int) $stats['returned_count'] ?> returned &bull; <?= (int) $stats['total_users'] ?> users</div>
                    </div>
                </div>
            </div>

            <!-- Analytics Bars -->
            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="clf-card p-4 h-100">
                        <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart me-2 text-primary"></i>Items by Status Lifecycle</h6>
                        <div class="d-grid gap-3 small">
                            <?php
                            $statusTotal = max(1, (int) $stats['total_items']);
                            foreach ($stats['status_breakdown'] as $stName => $cnt):
                                $pct = round(($cnt / $statusTotal) * 100);
                            ?>
                                <div>
                                    <div class="d-flex justify-content-between mb-1">
                                        <span><?= itemStatusBadge($stName) ?></span>
                                        <span class="fw-600"><?= $cnt ?> (<?= $pct ?>%)</span>
                                    </div>
                                    <div class="clf-bar-track"><div class="clf-bar-fill" style="width:<?= $pct ?>%;"></div></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="clf-card p-4 h-100">
                        <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart me-2 text-success"></i>Reports by Category</h6>
                        <div class="d-grid gap-3 small">
                            <?php foreach ($stats['category_stats'] as $cs):
                                $pct = round(((int) $cs['cnt'] / $maxCatCount) * 100);
                            ?>
                                <div>
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="text-truncate me-2"><?= e($cs['name']) ?></span>
                                        <span class="fw-600"><?= (int) $cs['cnt'] ?></span>
                                    </div>
                                    <div class="clf-bar-track">
                                        <div class="clf-bar-fill" style="width:<?= $pct ?>%;background:linear-gradient(90deg,#059669,#34d399);"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pending Claims Queue -->
            <div class="clf-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-hourglass-split text-warning me-2"></i>Pending Ownership Verification Queue</h6>
                    <a href="<?= e(url('admin/claims.php')) ?>" class="small text-decoration-none fw-600">View All &rarr;</a>
                </div>
                <?php if (empty($pendingClaims)): ?>
                    <div class="text-muted small py-2">All caught up! No pending claims waiting for review.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light small">
                                <tr><th>ID</th><th>Found Item</th><th>Claimant</th><th>Submitted</th><th class="text-end">Action</th></tr>
                            </thead>
                            <tbody class="small">
                                <?php foreach ($pendingClaims as $cl): ?>
                                    <tr>
                                        <td>#<?= (int) $cl['id'] ?></td>
                                        <td class="fw-600"><?= e($cl['item_title']) ?></td>
                                        <td><?= e($cl['claimant_name']) ?> <span class="text-muted">(<?= e($cl['claimant_reg'] ?: $cl['claimant_email']) ?>)</span></td>
                                        <td class="text-muted"><?= e(timeAgo($cl['created_at'])) ?></td>
                                        <td class="text-end">
                                            <a href="<?= e(url('admin/claim_review.php?id=' . (int) $cl['id'])) ?>" class="btn btn-primary btn-sm">Review</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Audit Activity -->
            <div class="clf-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-secondary me-2"></i>Recent System Activity</h6>
                    <a href="<?= e(url('admin/audit_logs.php')) ?>" class="small text-decoration-none fw-600">Full Audit Log &rarr;</a>
                </div>
                <div class="list-group list-group-flush small">
                    <?php foreach ($recentLogs as $log): ?>
                        <div class="list-group-item px-0 py-2 d-flex justify-content-between gap-2">
                            <div>
                                <span class="badge bg-light text-dark border me-1"><?= e($log['action']) ?></span>
                                <?= e($log['summary']) ?>
                                <span class="text-muted">&mdash; <?= e($log['actor_name'] ?: 'System') ?></span>
                            </div>
                            <span class="text-muted text-nowrap"><?= e(timeAgo($log['created_at'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
