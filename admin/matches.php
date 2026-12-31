<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
AuthService::requireAdmin();

if (isPost() && ($_POST['action'] ?? '') === 'rebuild') {
    Security::requireCsrf();
    $count = SmartMatcher::rebuildAll(false);
    auditLog((int) AuthService::id(), 'MATCH_REBUILD', 'system', null, 'Rebuilt smart matches (' . $count . ' active match pair(s)).');
    setFlash('success', 'Rule-Based Smart Matcher rebuilt successfully: ' . $count . ' match pair(s) active.');
    redirect(url('admin/matches.php'));
}

$matches = SmartMatcher::getAllMatches(100);

$pageTitle = 'Smart Matches Overview';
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
                    <h1 class="h3 fw-bold mb-1">Rule-Based Smart Matches</h1>
                    <p class="text-muted small mb-0">All system-detected Lost &harr; Found candidate pairs (threshold &ge; <?= MATCH_THRESHOLD ?>%).</p>
                </div>
                <form method="post">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="action" value="rebuild">
                    <button type="submit" class="btn btn-primary btn-sm rounded-3">
                        <i class="bi bi-arrow-repeat me-1"></i>Rebuild All Matches
                    </button>
                </form>
            </div>

            <div class="clf-card overflow-hidden">
                <?php if (empty($matches)): ?>
                    <div class="p-5 text-center text-muted small">No active smart matches detected yet.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light text-uppercase text-muted">
                                <tr>
                                    <th>Score</th>
                                    <th>Lost Report</th>
                                    <th>Found Report</th>
                                    <th>Breakdown (C/K/Co/L/D)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($matches as $m):
                                    $sc = (int) $m['score'];
                                    $scBadge = $sc >= 75 ? 'bg-success' : ($sc >= 55 ? 'bg-primary' : 'bg-warning text-dark');
                                ?>
                                    <tr>
                                        <td><span class="badge <?= $scBadge ?> fs-6 px-2 py-1"><?= $sc ?>%</span></td>
                                        <td>
                                            <a href="<?= e(url('item_detail.php?id=' . (int) $m['lost_item_id'])) ?>" class="fw-600 text-navy text-decoration-none d-block"><?= e($m['lost_title']) ?></a>
                                            <span class="text-muted"><?= e($m['lost_owner_name']) ?> &bull; <?= e($m['lost_location']) ?></span>
                                        </td>
                                        <td>
                                            <a href="<?= e(url('item_detail.php?id=' . (int) $m['found_item_id'])) ?>" class="fw-600 text-navy text-decoration-none d-block"><?= e($m['found_title']) ?></a>
                                            <span class="text-muted"><?= e($m['found_owner_name']) ?> &bull; <?= e($m['found_location']) ?></span>
                                        </td>
                                        <td class="text-nowrap">
                                            <span class="badge bg-light text-dark border"><?= (int) $m['category_score'] ?>/<?= (int) $m['keyword_score'] ?>/<?= (int) $m['color_score'] ?>/<?= (int) $m['location_score'] ?>/<?= (int) $m['date_score'] ?></span>
                                            <?php if (!empty($m['details']['shared_keywords'])): ?>
                                                <div class="text-muted mt-1" style="font-size:0.72rem;"><?= e(implode(', ', array_slice($m['details']['shared_keywords'], 0, 4))) ?></div>
                                            <?php endif; ?>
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
