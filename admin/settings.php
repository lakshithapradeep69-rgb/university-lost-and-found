<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
AuthService::requireAdmin();

$admin = AuthService::user();

if (isPost()) {
    Security::requireCsrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add_category') {
        $res = AdminService::addCategory($_POST['name'] ?? '', $_POST['icon'] ?? 'bi-box-seam', $_POST['description'] ?? '', (int) $admin['id']);
        setFlash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Category added.' : ($res['error'] ?? 'Error adding category.'));
    } elseif ($action === 'add_location') {
        $res = AdminService::addLocation($_POST['name'] ?? '', $_POST['zone'] ?? '', (int) $admin['id']);
        setFlash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Campus location added.' : ($res['error'] ?? 'Error adding location.'));
    }
    redirect(url('admin/settings.php'));
}

$categories = ItemService::getCategories(false);
$locations = ItemService::getLocations(false);

$pageTitle = 'Categories & Locations';
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">
            <?php require dirname(__DIR__) . '/includes/sidebar_admin.php'; ?>
        </div>
        <div class="col-lg-9">
            <h1 class="h3 fw-bold mb-1">Categories &amp; Campus Locations</h1>
            <p class="text-muted small mb-4">Zones help the Rule-Based Smart Matcher give partial proximity credit to nearby buildings.</p>

            <div class="row g-4">
                <div class="col-md-6">
                    <div class="clf-card p-4 h-100">
                        <h5 class="fw-bold mb-3">Item Categories</h5>
                        <form method="post" class="mb-3 pb-3 border-bottom">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="add_category">
                            <input type="text" name="name" class="form-control form-control-sm mb-2" placeholder="Category name" required>
                            <div class="row g-2 mb-2">
                                <div class="col-5">
                                    <input type="text" name="icon" class="form-control form-control-sm" value="bi-tag" placeholder="bi-tag">
                                </div>
                                <div class="col-7">
                                    <input type="text" name="description" class="form-control form-control-sm" placeholder="Short description">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm w-100">Add Category</button>
                        </form>
                        <ul class="list-group list-group-flush small">
                            <?php foreach ($categories as $c): ?>
                                <li class="list-group-item px-0 d-flex align-items-center gap-2">
                                    <i class="bi <?= e($c['icon']) ?> text-primary"></i>
                                    <span class="fw-600"><?= e($c['name']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="clf-card p-4 h-100">
                        <h5 class="fw-bold mb-3">Campus Locations &amp; Zones</h5>
                        <form method="post" class="mb-3 pb-3 border-bottom">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="add_location">
                            <input type="text" name="name" class="form-control form-control-sm mb-2" placeholder="Building / Area name" required>
                            <input type="text" name="zone" class="form-control form-control-sm mb-2" placeholder="Zone (e.g., Library Zone, Academic Core)" required>
                            <button type="submit" class="btn btn-success btn-sm w-100">Add Location</button>
                        </form>
                        <ul class="list-group list-group-flush small" style="max-height: 360px; overflow-y: auto;">
                            <?php foreach ($locations as $l): ?>
                                <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                    <span class="fw-600"><?= e($l['name']) ?></span>
                                    <span class="badge bg-light text-secondary border"><?= e($l['zone']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
