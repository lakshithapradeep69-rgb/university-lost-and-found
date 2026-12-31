<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';
AuthService::requireLogin();

$user = AuthService::user();
$isAdmin = $user['role'] === 'admin';
$itemId = (int) ($_GET['id'] ?? 0);
$item = ItemService::findById($itemId);

if (!$item) {
    setFlash('warning', 'Item report not found.');
    redirect(url('my_reports.php'));
}

if (!$isAdmin && (int) $item['user_id'] !== (int) $user['id']) {
    setFlash('danger', 'You do not have permission to edit this report.');
    redirect(url('item_detail.php?id=' . $itemId));
}

$categories = ItemService::getCategories();
$locations = ItemService::getLocations();
$errors = [];
$old = $item;

if (isPost()) {
    Security::requireCsrf();
    $old = array_merge($old, $_POST);
    $res = ItemService::update($itemId, (int) $user['id'], $_POST, $_FILES['image'] ?? null, $isAdmin);
    if ($res['ok']) {
        setFlash('success', 'Report updated and smart matches recalculated (' . $res['match_count'] . ' match pair(s)).');
        redirect(url('item_detail.php?id=' . $itemId));
    }
    $errors = $res['errors'];
}

$pageTitle = 'Edit Report';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4" style="max-width: 860px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Edit Item Report #<?= (int) $itemId ?></h1>
            <p class="text-muted small mb-0">Updating details automatically recalculates Smart Matches.</p>
        </div>
        <a href="<?= e(url('item_detail.php?id=' . $itemId)) ?>" class="btn btn-outline-secondary btn-sm">Back to Item</a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger border-0">
            <ul class="mb-0 small">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="clf-card p-4 p-md-5">
        <?= Security::csrfField() ?>

        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label fw-600">Type *</label>
                <select name="type" class="form-select" required>
                    <?php foreach (ITEM_TYPES as $t): ?>
                        <option value="<?= e($t) ?>" <?= $old['type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600">Item Title *</label>
                <input type="text" name="title" value="<?= e((string) $old['title']) ?>" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-600">Date *</label>
                <input type="date" name="item_date" value="<?= e((string) $old['item_date']) ?>" max="<?= date('Y-m-d') ?>" class="form-control" required>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-600">Category *</label>
                <select name="category_id" class="form-select" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (int) $old['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-600">Colour *</label>
                <select name="color" class="form-select" required>
                    <?php foreach (ITEM_COLORS as $c): ?>
                        <option value="<?= e($c) ?>" <?= $old['color'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-600">Brand</label>
                <input type="text" name="brand" value="<?= e((string) ($old['brand'] ?? '')) ?>" class="form-control">
            </div>

            <div class="col-md-6">
                <label class="form-label fw-600">Campus Location *</label>
                <select name="location_id" class="form-select" required>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?= (int) $loc['id'] ?>" <?= (int) $old['location_id'] === (int) $loc['id'] ? 'selected' : '' ?>><?= e($loc['name']) ?> (<?= e($loc['zone']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600">Exact Spot</label>
                <input type="text" name="location_detail" value="<?= e((string) ($old['location_detail'] ?? '')) ?>" class="form-control">
            </div>

            <div class="col-12">
                <label class="form-label fw-600">Description *</label>
                <textarea name="description" rows="4" class="form-control" required><?= e((string) $old['description']) ?></textarea>
            </div>

            <div class="col-md-8">
                <label class="form-label fw-600">Keywords</label>
                <input type="text" name="keywords" value="<?= e((string) ($old['keywords'] ?? '')) ?>" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-600">Contact Privacy</label>
                <select name="contact_preference" class="form-select">
                    <option value="in_system" <?= $old['contact_preference'] === 'in_system' ? 'selected' : '' ?>>In-System Only</option>
                    <option value="email" <?= $old['contact_preference'] === 'email' ? 'selected' : '' ?>>Show Email</option>
                    <option value="phone" <?= $old['contact_preference'] === 'phone' ? 'selected' : '' ?>>Show Email &amp; Phone</option>
                </select>
            </div>

            <div class="col-12">
                <div class="clf-private-box">
                    <label class="form-label fw-bold text-warning-emphasis mb-1">
                        <i class="bi bi-shield-lock-fill me-1"></i>Private Verification Notes
                    </label>
                    <textarea name="private_notes" rows="2" class="form-control bg-white"><?= e((string) ($old['private_notes'] ?? '')) ?></textarea>
                </div>
            </div>

            <div class="col-12">
                <label class="form-label fw-600">Replace Image (optional)</label>
                <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                    <img id="edit_img_preview" src="<?= e(itemImageUrl($item['image_path'])) ?>" alt="Current image" class="clf-upload-preview" style="width:140px;height:105px;">
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control" data-preview-target="edit_img_preview">
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
            <a href="<?= e(url('item_detail.php?id=' . $itemId)) ?>" class="btn btn-light border px-4">Cancel</a>
            <button type="submit" class="btn btn-primary px-4 fw-600">Save Changes</button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
