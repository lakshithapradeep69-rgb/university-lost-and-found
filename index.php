<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

$pageTitle = 'Home';
$stats = ItemService::getPublicStats();
$recentLost = ItemService::getRecent('Lost', 4);
$recentFound = ItemService::getRecent('Found', 4);
$categories = ItemService::getCategories();

require __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="clf-hero py-5 mb-5">
    <div class="container position-relative py-lg-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="clf-hero-badge mb-3">
                    <i class="bi bi-stars text-info"></i>TICT3153 Software Engineering &bull; Campus Portal
                </span>
                <h1 class="display-5 fw-bold mb-3" style="letter-spacing: -0.02em;">
                    Reuniting Campus Belongings with <span class="text-info">Smart Matching</span> &amp; Verified Claims
                </h1>
                <p class="lead text-white-50 mb-4" style="max-width: 580px;">
                    Report lost or found items in seconds. Our rule-based engine automatically flags potential matches,
                    and administrators securely verify ownership before any item is returned.
                </p>

                <!-- Quick Search Bar -->
                <form method="get" action="<?= e(url('items.php')) ?>" class="clf-search-bar mb-4">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-md-5">
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-0 text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" name="q" class="form-control border-0 shadow-none" placeholder="Search wallet, AirPods, Casio, ID...">
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <select name="type" class="form-select border-0 bg-light rounded-3">
                                <option value="">All Reports</option>
                                <option value="Lost">Lost Items</option>
                                <option value="Found">Found Items</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4">
                            <button type="submit" class="btn btn-primary w-100 py-2 fw-600 rounded-3">
                                Search Portal <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </div>
                </form>

                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= e(url('report_item.php?type=Lost')) ?>" class="btn btn-danger rounded-3 px-4 py-2 fw-600">
                        <i class="bi bi-exclamation-circle me-1"></i>Report Lost Item
                    </a>
                    <a href="<?= e(url('report_item.php?type=Found')) ?>" class="btn btn-success rounded-3 px-4 py-2 fw-600">
                        <i class="bi bi-check-circle me-1"></i>Report Found Item
                    </a>
                </div>
            </div>
            <div class="col-lg-5 text-center d-none d-lg-block">
                <img src="<?= e(asset('images/hero-illustration.svg')) ?>" alt="Campus Lost and Found Smart Matching Preview" class="img-fluid" style="max-height: 330px;">
            </div>
        </div>
    </div>
</section>

<div class="container">
    <!-- Live Portal Stats -->
    <div class="row g-3 mb-5" style="margin-top: -2.2rem;">
        <div class="col-6 col-lg-3">
            <div class="clf-stat-card d-flex align-items-center gap-3">
                <div class="clf-stat-icon bg-danger-subtle text-danger"><i class="bi bi-search-heart"></i></div>
                <div>
                    <div class="h4 fw-bold mb-0"><?= (int) $stats['lost'] ?></div>
                    <div class="text-muted small">Lost Reports</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="clf-stat-card d-flex align-items-center gap-3">
                <div class="clf-stat-icon bg-success-subtle text-success"><i class="bi bi-box-seam"></i></div>
                <div>
                    <div class="h4 fw-bold mb-0"><?= (int) $stats['found'] ?></div>
                    <div class="text-muted small">Found Reports</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="clf-stat-card d-flex align-items-center gap-3">
                <div class="clf-stat-icon bg-primary-subtle text-primary"><i class="bi bi-stars"></i></div>
                <div>
                    <div class="h4 fw-bold mb-0"><?= (int) $stats['matches'] ?></div>
                    <div class="text-muted small">Active Matches</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="clf-stat-card d-flex align-items-center gap-3">
                <div class="clf-stat-icon bg-warning-subtle text-warning"><i class="bi bi-patch-check"></i></div>
                <div>
                    <div class="h4 fw-bold mb-0"><?= (int) $stats['returned'] ?></div>
                    <div class="text-muted small">Returned Safely</div>
                </div>
            </div>
        </div>
    </div>

    <!-- How It Works -->
    <div class="mb-5">
        <div class="text-center mb-4">
            <h2 class="h3 fw-bold text-navy">How Verified Recovery Works</h2>
            <p class="text-muted mb-0">Three simple steps designed to keep campus belongings safe and traceable.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="clf-card p-4 h-100">
                    <div class="clf-step-num mb-3">1</div>
                    <h5 class="fw-bold">Report with Photo &amp; Details</h5>
                    <p class="text-muted small mb-0">
                        Submit a lost or found report including category, colour, campus location, date, image, and optional private notes hidden from public view.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="clf-card p-4 h-100">
                    <div class="clf-step-num mb-3">2</div>
                    <h5 class="fw-bold">Rule-Based Smart Matching</h5>
                    <p class="text-muted small mb-0">
                        Our weighted scoring algorithm compares category (30%), keywords (30%), colour (15%), location/zone (15%), and date proximity (10%) automatically.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="clf-card p-4 h-100">
                    <div class="clf-step-num mb-3">3</div>
                    <h5 class="fw-bold">Admin-Verified Ownership Claim</h5>
                    <p class="text-muted small mb-0">
                        Submit private proof (serial numbers, hidden marks, or receipt photo). Administrators review claims side-by-side before approving pickup.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Found Items -->
    <section class="mb-5">
        <div class="d-flex justify-content-between align-items-end mb-3">
            <div>
                <h2 class="h4 fw-bold mb-1">Recently Found on Campus</h2>
                <p class="text-muted small mb-0">Think something belongs to you? Open the report to submit a verified claim.</p>
            </div>
            <a href="<?= e(url('items.php?type=Found')) ?>" class="btn btn-outline-primary btn-sm rounded-3">View All Found</a>
        </div>

        <?php if (empty($recentFound)): ?>
            <div class="clf-card p-4 text-center text-muted">No found items reported yet.</div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($recentFound as $item): ?>
                    <div class="col-sm-6 col-lg-3">
                        <a href="<?= e(url('item_detail.php?id=' . (int) $item['id'])) ?>" class="text-decoration-none text-dark d-block h-100">
                            <div class="clf-card clf-card-hover h-100 d-flex flex-column">
                                <div class="clf-item-thumb">
                                    <span class="clf-thumb-badge"><?= itemTypeBadge($item['type']) ?></span>
                                    <img src="<?= e(itemImageUrl($item['image_path'])) ?>" alt="<?= e($item['title']) ?>">
                                </div>
                                <div class="p-3 d-flex flex-column flex-grow-1">
                                    <div class="mb-2"><?= itemStatusBadge($item['status']) ?></div>
                                    <h6 class="fw-bold text-navy mb-2"><?= e(truncateText($item['title'], 50)) ?></h6>
                                    <div class="small text-muted mb-1"><i class="bi bi-tag me-1"></i><?= e($item['category_name']) ?></div>
                                    <div class="small text-muted mb-2"><i class="bi bi-geo-alt me-1"></i><?= e($item['location_name']) ?></div>
                                    <div class="mt-auto pt-2 border-top d-flex justify-content-between small text-muted">
                                        <span><?= e(formatDate($item['item_date'])) ?></span>
                                        <span class="text-primary fw-600">View &rarr;</span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Recent Lost Items -->
    <section class="mb-5">
        <div class="d-flex justify-content-between align-items-end mb-3">
            <div>
                <h2 class="h4 fw-bold mb-1">Recently Reported Lost</h2>
                <p class="text-muted small mb-0">Have you spotted one of these belongings around campus?</p>
            </div>
            <a href="<?= e(url('items.php?type=Lost')) ?>" class="btn btn-outline-danger btn-sm rounded-3">View All Lost</a>
        </div>

        <?php if (empty($recentLost)): ?>
            <div class="clf-card p-4 text-center text-muted">No lost items reported yet.</div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($recentLost as $item): ?>
                    <div class="col-sm-6 col-lg-3">
                        <a href="<?= e(url('item_detail.php?id=' . (int) $item['id'])) ?>" class="text-decoration-none text-dark d-block h-100">
                            <div class="clf-card clf-card-hover h-100 d-flex flex-column">
                                <div class="clf-item-thumb">
                                    <span class="clf-thumb-badge"><?= itemTypeBadge($item['type']) ?></span>
                                    <img src="<?= e(itemImageUrl($item['image_path'])) ?>" alt="<?= e($item['title']) ?>">
                                </div>
                                <div class="p-3 d-flex flex-column flex-grow-1">
                                    <div class="mb-2"><?= itemStatusBadge($item['status']) ?></div>
                                    <h6 class="fw-bold text-navy mb-2"><?= e(truncateText($item['title'], 50)) ?></h6>
                                    <div class="small text-muted mb-1"><i class="bi bi-tag me-1"></i><?= e($item['category_name']) ?></div>
                                    <div class="small text-muted mb-2"><i class="bi bi-geo-alt me-1"></i><?= e($item['location_name']) ?></div>
                                    <div class="mt-auto pt-2 border-top d-flex justify-content-between small text-muted">
                                        <span><?= e(formatDate($item['item_date'])) ?></span>
                                        <span class="text-primary fw-600">View &rarr;</span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Browse by Category -->
    <section class="mb-4">
        <h2 class="h4 fw-bold mb-3">Browse by Category</h2>
        <div class="row g-3">
            <?php foreach ($categories as $cat): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <a href="<?= e(url('items.php?category_id=' . (int) $cat['id'])) ?>" class="clf-card clf-card-hover p-3 d-flex align-items-center gap-3 text-decoration-none text-navy">
                        <div class="clf-stat-icon bg-primary-subtle text-primary flex-shrink-0" style="width:40px;height:40px;font-size:1.1rem;">
                            <i class="bi <?= e($cat['icon']) ?>"></i>
                        </div>
                        <div class="fw-600 small"><?= e($cat['name']) ?></div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
