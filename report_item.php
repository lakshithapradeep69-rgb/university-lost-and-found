<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';
AuthService::requireLogin();

$user = AuthService::user();
$categories = ItemService::getCategories();
$locations = ItemService::getLocations();

$errors = [];
$old = [
    'type'               => in_array($_GET['type'] ?? '', ITEM_TYPES, true) ? $_GET['type'] : 'Lost',
    'title'              => '',
    'category_id'        => (int) ($_GET['category_id'] ?? 0),
    'location_id'        => 0,
    'location_detail'    => '',
    'color'              => '',
    'brand'              => '',
    'description'        => '',
    'keywords'           => '',
    'private_notes'      => '',
    'item_date'          => date('Y-m-d'),
    'contact_preference' => 'in_system',
];

if (isPost()) {
    Security::requireCsrf();
    $old = array_merge($old, $_POST);
    $result = ItemService::create((int) $user['id'], $_POST, $_FILES['image'] ?? null);
    if ($result['ok']) {
        $msg = 'Your ' . strtolower($old['type']) . ' item report has been submitted!';
        if ($result['match_count'] > 0) {
            $msg .= ' Our Smart Matcher immediately detected ' . $result['match_count'] . ' possible match(es)!';
        }
        setFlash('success', $msg);
        redirect(url('item_detail.php?id=' . (int) $result['item_id']));
    }
    $errors = $result['errors'];
}

$pageTitle = 'Report Lost or Found Item';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4" style="max-width: 860px;">
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Report a Lost or Found Item</h1>
        <p class="text-muted small mb-0">Provide accurate details so our Rule-Based Smart Matcher can identify possible matches automatically.</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger border-0 shadow-sm">
            <h6 class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Please fix the following:</h6>
            <ul class="mb-0 small">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="clf-card p-4 p-md-5">
        <?= Security::csrfField() ?>

        <!-- Report Type Toggle -->
        <div class="mb-4">
            <label class="form-label fw-600 d-block">What would you like to report? *</label>
            <div class="row g-3">
                <div class="col-6">
                    <input type="radio" class="btn-check" name="type" id="type_lost" value="Lost" <?= $old['type'] === 'Lost' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-danger w-100 py-3 rounded-3 fw-600" for="type_lost">
                        <i class="bi bi-exclamation-circle fs-5 d-block mb-1"></i>I Lost an Item
                    </label>
                </div>
                <div class="col-6">
                    <input type="radio" class="btn-check" name="type" id="type_found" value="Found" <?= $old['type'] === 'Found' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-success w-100 py-3 rounded-3 fw-600" for="type_found">
                        <i class="bi bi-check-circle fs-5 d-block mb-1"></i>I Found an Item
                    </label>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-8">
                <label for="title" class="form-label fw-600">Item Title *</label>
                <input type="text" id="title" name="title" value="<?= e((string) $old['title']) ?>" class="form-control" required minlength="4" maxlength="150" placeholder="e.g., Black Leather Wallet / Casio fx-991EX Calculator">
            </div>
            <div class="col-md-4">
                <label for="item_date" class="form-label fw-600" id="item_date_label">Date <?= $old['type'] === 'Found' ? 'Found' : 'Lost' ?> *</label>
                <input type="date" id="item_date" name="item_date" value="<?= e((string) $old['item_date']) ?>" max="<?= date('Y-m-d') ?>" class="form-control" required>
            </div>

            <div class="col-md-4">
                <label for="category_id" class="form-label fw-600">Category *</label>
                <select id="category_id" name="category_id" class="form-select" required>
                    <option value="">Select category...</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (int) $old['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="color" class="form-label fw-600">Primary Colour *</label>
                <select id="color" name="color" class="form-select" required>
                    <option value="">Select colour...</option>
                    <?php foreach (ITEM_COLORS as $c): ?>
                        <option value="<?= e($c) ?>" <?= $old['color'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="brand" class="form-label fw-600">Brand / Make</label>
                <input type="text" id="brand" name="brand" value="<?= e((string) $old['brand']) ?>" class="form-control" maxlength="80" placeholder="e.g., Samsung, Casio, Fossil">
            </div>

            <div class="col-md-6">
                <label for="location_id" class="form-label fw-600">Campus Location *</label>
                <select id="location_id" name="location_id" class="form-select" required>
                    <option value="">Select campus location...</option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?= (int) $loc['id'] ?>" <?= (int) $old['location_id'] === (int) $loc['id'] ? 'selected' : '' ?>>
                            <?= e($loc['name']) ?> (<?= e($loc['zone']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label for="location_detail" class="form-label fw-600">Exact Spot (optional)</label>
                <input type="text" id="location_detail" name="location_detail" value="<?= e((string) $old['location_detail']) ?>" class="form-control" maxlength="150" placeholder="e.g., 2nd floor table #4, near window">
            </div>

            <div class="col-12">
                <label for="description" class="form-label fw-600">Public Description *</label>
                <textarea id="description" name="description" rows="4" class="form-control" required minlength="12" placeholder="Describe the item clearly (shape, size, accessories, general appearance). Avoid sharing secret ownership proof here!"><?= e((string) $old['description']) ?></textarea>
            </div>

            <div class="col-md-8">
                <label for="keywords" class="form-label fw-600">Search Keywords (optional)</label>
                <input type="text" id="keywords" name="keywords" value="<?= e((string) $old['keywords']) ?>" class="form-control" maxlength="255" placeholder="e.g., leather, zipper, keychain, green cover, charger">
                <div class="form-text">Comma-separated keywords help improve Smart Matching accuracy.</div>
            </div>
            <div class="col-md-4">
                <label for="contact_preference" class="form-label fw-600">Contact Privacy</label>
                <select id="contact_preference" name="contact_preference" class="form-select">
                    <option value="in_system" <?= $old['contact_preference'] === 'in_system' ? 'selected' : '' ?>>In-System Only (Recommended)</option>
                    <option value="email" <?= $old['contact_preference'] === 'email' ? 'selected' : '' ?>>Show Email to Users</option>
                    <option value="phone" <?= $old['contact_preference'] === 'phone' ? 'selected' : '' ?>>Show Email &amp; Phone</option>
                </select>
            </div>

            <!-- Private Verification Notes -->
            <div class="col-12">
                <div class="clf-private-box">
                    <label for="private_notes" class="form-label fw-bold text-warning-emphasis mb-1">
                        <i class="bi bi-shield-lock-fill me-1"></i>Private Verification Notes (Optional — Hidden from Public)
                    </label>
                    <div class="small text-muted mb-2" id="private_notes_hint">
                        <?= $old['type'] === 'Found'
                            ? 'Hidden from public! Enter secret details (e.g., lock screen, card name, coins inside) so the Admin can verify real owners.'
                            : 'Hidden from public! Enter private proof details (e.g., serial number, hidden mark) to help Admin verify ownership.' ?>
                    </div>
                    <textarea id="private_notes" name="private_notes" rows="2" class="form-control bg-white" placeholder="Only visible to you and the Campus Administrator during claim verification..."><?= e((string) $old['private_notes']) ?></textarea>
                </div>
            </div>

            <!-- Image Upload -->
            <div class="col-12">
                <label class="form-label fw-600">Item Photo (optional, max 5 MB)</label>
                <label class="clf-upload-zone d-block" for="item_image">
                    <input type="file" id="item_image" name="image" accept="image/jpeg,image/png,image/webp,image/gif" class="d-none" data-preview-target="item_img_preview">
                    <div id="item_img_preview_placeholder">
                        <i class="bi bi-cloud-arrow-up fs-2 text-primary d-block mb-1"></i>
                        <div class="fw-600 small">Click to upload JPG, PNG, WebP, or GIF</div>
                        <div class="text-muted" style="font-size:0.78rem;">Clear photos dramatically speed up identification.</div>
                    </div>
                    <img id="item_img_preview" src="" alt="Preview" class="clf-upload-preview d-none mx-auto">
                </label>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
            <a href="<?= e(url('items.php')) ?>" class="btn btn-light border px-4">Cancel</a>
            <button type="submit" class="btn btn-primary px-4 fw-600">
                <i class="bi bi-send-check me-1"></i>Submit Report &amp; Run Smart Match
            </button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
