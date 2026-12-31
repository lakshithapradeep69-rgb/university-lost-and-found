<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

$pageTitle = 'Browse Lost & Found Items';
$categories = ItemService::getCategories();
$locations = ItemService::getLocations();

$filters = [
    'q'           => Security::sanitizeString($_GET['q'] ?? '', 120),
    'type'        => $_GET['type'] ?? '',
    'category_id' => (int) ($_GET['category_id'] ?? 0),
    'location_id' => (int) ($_GET['location_id'] ?? 0),
    'color'       => Security::sanitizeString($_GET['color'] ?? '', 40),
    'status'      => $_GET['status'] ?? '',
    'date_from'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_from'] ?? '') ? $_GET['date_from'] : '',
    'date_to'     => preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_to'] ?? '') ? $_GET['date_to'] : '',
    'sort'        => $_GET['sort'] ?? 'newest',
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$result = ItemService::search($filters, $page, ITEMS_PER_PAGE);
$items = $result['items'];

require __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Browse Lost &amp; Found Reports</h1>
            <p class="text-muted small mb-0">Showing <strong><?= (int) $result['total'] ?></strong> report(s) matching your criteria.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= e(url('report_item.php?type=Lost')) ?>" class="btn btn-outline-danger btn-sm rounded-3 px-3 py-2">
                <i class="bi bi-plus-circle me-1"></i>Report Lost
            </a>
            <a href="<?= e(url('report_item.php?type=Found')) ?>" class="btn btn-success btn-sm rounded-3 px-3 py-2">
                <i class="bi bi-plus-circle me-1"></i>Report Found
            </a>
        </div>
    </div>

    <!-- Filter Panel -->
    <form method="get" action="<?= e(url('items.php')) ?>" class="clf-card p-3 p-md-4 mb-4">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-600">Keywords</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" value="<?= e($filters['q']) ?>" class="form-control" placeholder="Title, brand, description...">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-600">Type</label>
                <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <?php foreach (ITEM_TYPES as $t): ?>
                        <option value="<?= e($t) ?>" <?= $filters['type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-600">Category</label>
                <select name="category_id" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= $filters['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-600">Campus Location</label>
                <select name="location_id" class="form-select">
                    <option value="">All Locations</option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?= (int) $loc['id'] ?>" <?= $filters['location_id'] === (int) $loc['id'] ? 'selected' : '' ?>><?= e($loc['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-600">Colour</label>
                <select name="color" class="form-select">
                    <option value="">Any Colour</option>
                    <?php foreach (ITEM_COLORS as $c): ?>
                        <option value="<?= e($c) ?>" <?= $filters['color'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-600">Status</label>
                <select name="status" class="form-select">
                    <option value="">Any Status</option>
                    <?php foreach (ITEM_STATUSES as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-600">From Date</label>
                <input type="date" name="date_from" value="<?= e($filters['date_from']) ?>" class="form-control">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-600">To Date</label>
                <input type="date" name="date_to" value="<?= e($filters['date_to']) ?>" class="form-control">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-600">Sort By</label>
                <select name="sort" class="form-select">
                    <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest Reported</option>
                    <option value="date_desc" <?= $filters['sort'] === 'date_desc' ? 'selected' : '' ?>>Latest Event Date</option>
                    <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                    <option value="title" <?= $filters['sort'] === 'title' ? 'selected' : '' ?>>Title A–Z</option>
                </select>
            </div>
            <div class="col-6 col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Apply</button>
                <a href="<?= e(url('items.php')) ?>" class="btn btn-light border" title="Clear Filters"><i class="bi bi-x-lg"></i></a>
            </div>
        </div>
    </form>

    <!-- Results Grid -->
    <?php if (empty($items)): ?>
        <div class="clf-card p-5 text-center">
            <i class="bi bi-inbox fs-1 text-muted mb-2 d-block"></i>
            <h5 class="fw-bold">No matching reports found</h5>
            <p class="text-muted small mb-3">Try broadening your search filters or report the item so our Smart Matcher can notify you.</p>
            <a href="<?= e(url('items.php')) ?>" class="btn btn-outline-secondary btn-sm me-2">Reset Filters</a>
            <a href="<?= e(url('report_item.php')) ?>" class="btn btn-primary btn-sm">Report Item</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($items as $item): ?>
                <div class="col-sm-6 col-lg-4">
                    <a href="<?= e(url('item_detail.php?id=' . (int) $item['id'])) ?>" class="text-decoration-none text-dark d-block h-100">
                        <div class="clf-card clf-card-hover h-100 d-flex flex-column">
                            <div class="clf-item-thumb">
                                <span class="clf-thumb-badge"><?= itemTypeBadge($item['type']) ?></span>
                                <?php if ((int) $item['match_count'] > 0): ?>
                                    <span class="clf-thumb-match">
                                        <i class="bi bi-stars text-info me-1"></i><?= (int) $item['match_count'] ?> Match<?= (int) $item['match_count'] === 1 ? '' : 'es' ?>
                                    </span>
                                <?php endif; ?>
                                <img src="<?= e(itemImageUrl($item['image_path'])) ?>" alt="<?= e($item['title']) ?>">
                            </div>
                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <?= itemStatusBadge($item['status']) ?>
                                    <span class="small text-muted"><?= e(timeAgo($item['created_at'])) ?></span>
                                </div>
                                <h6 class="fw-bold text-navy mb-2"><?= e($item['title']) ?></h6>
                                <p class="small text-muted mb-3"><?= e(truncateText($item['description'], 95)) ?></p>
                                <div class="mt-auto">
                                    <div class="d-flex flex-wrap gap-2 small text-muted mb-3">
                                        <span class="badge bg-light text-dark border fw-normal"><i class="bi bi-tag me-1"></i><?= e($item['category_name']) ?></span>
                                        <span class="badge bg-light text-dark border fw-normal"><i class="bi bi-palette me-1"></i><?= e($item['color']) ?></span>
                                    </div>
                                    <div class="pt-2 border-top d-flex justify-content-between align-items-center small">
                                        <span class="text-muted text-truncate me-2"><i class="bi bi-geo-alt me-1"></i><?= e($item['location_name']) ?></span>
                                        <span class="text-primary fw-600 flex-shrink-0">Details &rarr;</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($result['pages'] > 1): ?>
            <nav class="mt-4 d-flex justify-content-center" aria-label="Item pagination">
                <ul class="pagination">
                    <li class="page-item <?= $result['page'] <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e(paginationQuery($result['page'] - 1)) ?>">Previous</a>
                    </li>
                    <?php for ($p = 1; $p <= $result['pages']; $p++): ?>
                        <li class="page-item <?= $p === $result['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e(paginationQuery($p)) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $result['page'] >= $result['pages'] ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e(paginationQuery($result['page'] + 1)) ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
