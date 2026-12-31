<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';
AuthService::requireLogin();

$user = AuthService::user();
$matches = SmartMatcher::getMatchesForUser((int) $user['id']);

$pageTitle = 'Smart Matches';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-stars text-primary me-2"></i>My Rule-Based Smart Matches</h1>
            <p class="text-muted small mb-0">
                Weighted matches automatically calculated across category (30%), keywords (30%), colour (15%), campus location/zone (15%), and date proximity (10%).
            </p>
        </div>
        <a href="<?= e(url('report_item.php')) ?>" class="btn btn-primary btn-sm rounded-3 px-3 py-2">
            <i class="bi bi-plus-circle me-1"></i>Report Another Item
        </a>
    </div>

    <?php if (empty($matches)): ?>
        <div class="clf-card p-5 text-center">
            <i class="bi bi-stars fs-1 text-primary opacity-50 d-block mb-2"></i>
            <h5 class="fw-bold">No Smart Matches Yet</h5>
            <p class="text-muted small mb-3">
                Once someone reports an opposite Lost or Found item similar to one of yours, it will appear right here with a detailed confidence breakdown.
            </p>
            <a href="<?= e(url('items.php')) ?>" class="btn btn-outline-primary btn-sm">Browse All Reports</a>
        </div>
    <?php else: ?>
        <div class="d-grid gap-4">
            <?php foreach ($matches as $m): ?>
                <?php
                $sc = (int) $m['score'];
                $scClass = $sc >= 75 ? 'clf-score-high' : ($sc >= 55 ? 'clf-score-mid' : 'clf-score-low');
                $userIsLostOwner = (int) $m['lost_user_id'] === (int) $user['id'];
                ?>
                <div class="clf-card p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-3 border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <div class="clf-score-pill <?= $scClass ?>">
                                <?= $sc ?>%
                                <div class="fw-normal" style="font-size:0.62rem;">SCORE</div>
                            </div>
                            <div>
                                <div class="fw-bold text-navy"><?= e(matchScoreLabel($sc)) ?></div>
                                <div class="small text-muted">
                                    <?= $userIsLostOwner ? 'A Found report closely matches your Lost item!' : 'Your Found report may belong to someone looking for it!' ?>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <?php if ($userIsLostOwner && !in_array($m['found_status'], ['Claimed/Returned', 'Closed'], true)): ?>
                                <a href="<?= e(url('submit_claim.php?item_id=' . (int) $m['found_item_id'])) ?>" class="btn btn-success btn-sm px-3 rounded-3">
                                    <i class="bi bi-shield-check me-1"></i>Claim Found Item
                                </a>
                            <?php endif; ?>
                            <a href="<?= e(url('item_detail.php?id=' . (int) ($userIsLostOwner ? $m['found_item_id'] : $m['lost_item_id']))) ?>" class="btn btn-outline-primary btn-sm px-3 rounded-3">
                                View Match
                            </a>
                        </div>
                    </div>

                    <div class="row g-3 align-items-center mb-3">
                        <div class="col-md-5">
                            <div class="border rounded-3 p-3 h-100 bg-light bg-opacity-50 d-flex gap-3">
                                <img src="<?= e(itemImageUrl($m['lost_image'])) ?>" alt="<?= e($m['lost_title']) ?>" class="rounded-3 border flex-shrink-0" style="width:82px;height:66px;object-fit:cover;">
                                <div class="min-w-0">
                                    <div class="mb-1"><?= itemTypeBadge('Lost') ?> <?= $userIsLostOwner ? '<span class="badge bg-dark ms-1">Yours</span>' : '' ?></div>
                                    <a href="<?= e(url('item_detail.php?id=' . (int) $m['lost_item_id'])) ?>" class="fw-bold small text-navy text-decoration-none d-block text-truncate"><?= e($m['lost_title']) ?></a>
                                    <div class="text-muted" style="font-size:0.78rem;"><?= e($m['lost_location']) ?> &bull; <?= e($m['lost_color']) ?></div>
                                    <div class="text-muted" style="font-size:0.74rem;"><?= e(formatDate($m['lost_date'])) ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2 text-center text-primary">
                            <i class="bi bi-arrow-left-right fs-4"></i>
                            <div class="small fw-600 text-muted" style="font-size:0.72rem;">Rule Match</div>
                        </div>
                        <div class="col-md-5">
                            <div class="border rounded-3 p-3 h-100 bg-light bg-opacity-50 d-flex gap-3">
                                <img src="<?= e(itemImageUrl($m['found_image'])) ?>" alt="<?= e($m['found_title']) ?>" class="rounded-3 border flex-shrink-0" style="width:82px;height:66px;object-fit:cover;">
                                <div class="min-w-0">
                                    <div class="mb-1"><?= itemTypeBadge('Found') ?> <?= !$userIsLostOwner ? '<span class="badge bg-dark ms-1">Yours</span>' : '' ?></div>
                                    <a href="<?= e(url('item_detail.php?id=' . (int) $m['found_item_id'])) ?>" class="fw-bold small text-navy text-decoration-none d-block text-truncate"><?= e($m['found_title']) ?></a>
                                    <div class="text-muted" style="font-size:0.78rem;"><?= e($m['found_location']) ?> &bull; <?= e($m['found_color']) ?></div>
                                    <div class="text-muted" style="font-size:0.74rem;"><?= e(formatDate($m['found_date'])) ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Score Breakdown Bars -->
                    <div class="row g-2 small">
                        <?php
                        $bars = [
                            ['Category', (int) $m['category_score'], 30],
                            ['Keywords', (int) $m['keyword_score'], 30],
                            ['Colour', (int) $m['color_score'], 15],
                            ['Location', (int) $m['location_score'], 15],
                            ['Date', (int) $m['date_score'], 10],
                        ];
                        foreach ($bars as $b):
                            $pct = $b[2] > 0 ? round(($b[1] / $b[2]) * 100) : 0;
                        ?>
                            <div class="col-6 col-md">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted"><?= e($b[0]) ?></span>
                                    <span class="fw-600"><?= $b[1] ?>/<?= $b[2] ?></span>
                                </div>
                                <div class="clf-bar-track"><div class="clf-bar-fill" style="width:<?= $pct ?>%;"></div></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (!empty($m['details']['reasons'])): ?>
                        <div class="small text-muted mt-3 pt-2 border-top">
                            <i class="bi bi-check2-circle text-success me-1"></i><?= e(implode(' • ', $m['details']['reasons'])) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
