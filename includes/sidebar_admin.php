<?php
declare(strict_types=1);

$pendingClaimsBadge = (int) Database::getConnection()->query(
    "SELECT COUNT(*) FROM claims WHERE status IN ('Pending', 'Under Review')"
)->fetchColumn();
$matchesBadge = (int) Database::getConnection()->query(
    "SELECT COUNT(*) FROM item_matches WHERE is_dismissed = 0"
)->fetchColumn();
?>
<div class="clf-admin-sidebar mb-4">
    <div class="d-flex align-items-center gap-2 mb-3 pb-3 border-bottom border-secondary border-opacity-25">
        <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center" style="width:36px;height:36px;">
            <i class="bi bi-shield-lock-fill"></i>
        </div>
        <div>
            <div class="fw-600 text-white small">Admin Control Panel</div>
            <div class="text-secondary" style="font-size:0.73rem;">Campus Officer Console</div>
        </div>
    </div>
    <nav class="nav flex-column">
        <a class="nav-link <?= isActivePage('/admin/index.php') ?>" href="<?= e(url('admin/index.php')) ?>">
            <span><i class="bi bi-speedometer2 me-2"></i>Dashboard</span>
        </a>
        <a class="nav-link <?= isActivePage('/admin/claims.php', '/admin/claim_review.php') ?>" href="<?= e(url('admin/claims.php')) ?>">
            <span><i class="bi bi-patch-check me-2"></i>Ownership Claims</span>
            <?php if ($pendingClaimsBadge > 0): ?>
                <span class="badge bg-warning text-dark rounded-pill"><?= $pendingClaimsBadge ?></span>
            <?php endif; ?>
        </a>
        <a class="nav-link <?= isActivePage('/admin/items.php') ?>" href="<?= e(url('admin/items.php')) ?>">
            <span><i class="bi bi-box-seam me-2"></i>Item Reports</span>
        </a>
        <a class="nav-link <?= isActivePage('/admin/matches.php') ?>" href="<?= e(url('admin/matches.php')) ?>">
            <span><i class="bi bi-stars me-2"></i>Smart Matches</span>
            <?php if ($matchesBadge > 0): ?>
                <span class="badge bg-info text-dark rounded-pill"><?= $matchesBadge ?></span>
            <?php endif; ?>
        </a>
        <a class="nav-link <?= isActivePage('/admin/users.php') ?>" href="<?= e(url('admin/users.php')) ?>">
            <span><i class="bi bi-people me-2"></i>Users</span>
        </a>
        <a class="nav-link <?= isActivePage('/admin/settings.php') ?>" href="<?= e(url('admin/settings.php')) ?>">
            <span><i class="bi bi-sliders me-2"></i>Categories &amp; Locations</span>
        </a>
        <a class="nav-link <?= isActivePage('/admin/audit_logs.php') ?>" href="<?= e(url('admin/audit_logs.php')) ?>">
            <span><i class="bi bi-clock-history me-2"></i>Audit Logs</span>
        </a>
        <hr class="border-secondary border-opacity-25 my-2">
        <a class="nav-link" href="<?= e(url('index.php')) ?>">
            <span><i class="bi bi-arrow-left me-2"></i>Back to Portal</span>
        </a>
    </nav>
</div>
