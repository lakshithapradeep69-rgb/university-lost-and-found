<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';
AuthService::requireLogin();

$user = AuthService::user();
$itemId = (int) ($_GET['item_id'] ?? $_POST['item_id'] ?? 0);
$item = ItemService::findById($itemId);

if (!$item || $item['type'] !== 'Found') {
    setFlash('warning', 'Ownership claims can only be submitted for Found item reports.');
    redirect(url('items.php?type=Found'));
}
if (in_array($item['status'], ['Claimed/Returned', 'Closed'], true)) {
    setFlash('info', 'This item has already been claimed or closed.');
    redirect(url('item_detail.php?id=' . $itemId));
}
if ((int) $item['user_id'] === (int) $user['id']) {
    setFlash('warning', 'You cannot claim an item that you reported finding yourself.');
    redirect(url('item_detail.php?id=' . $itemId));
}

$errors = [];
$old = [
    'verification_details' => '',
    'identifying_marks'    => '',
    'serial_or_id_hint'    => '',
    'lost_context'         => '',
];

if (isPost()) {
    Security::requireCsrf();
    $old = array_merge($old, $_POST);
    $res = ClaimService::submit($itemId, (int) $user['id'], $_POST, $_FILES['proof_image'] ?? null);
    if ($res['ok']) {
        setFlash('success', 'Ownership claim #' . (int) $res['claim_id'] . ' submitted! An administrator will verify your private details.');
        redirect(url('my_claims.php'));
    }
    $errors = $res['errors'];
}

$pageTitle = 'Submit Verified Ownership Claim';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4" style="max-width: 820px;">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= e(url('items.php?type=Found')) ?>">Found Items</a></li>
            <li class="breadcrumb-item"><a href="<?= e(url('item_detail.php?id=' . $itemId)) ?>"><?= e(truncateText($item['title'], 32)) ?></a></li>
            <li class="breadcrumb-item active">Submit Claim</li>
        </ol>
    </nav>

    <div class="clf-card p-3 mb-4 d-flex flex-column flex-sm-row align-items-sm-center gap-3">
        <img src="<?= e(itemImageUrl($item['image_path'])) ?>" alt="<?= e($item['title']) ?>" class="rounded-3 border" style="width:110px;height:82px;object-fit:cover;">
        <div>
            <div class="mb-1"><?= itemTypeBadge($item['type']) ?> <?= itemStatusBadge($item['status']) ?></div>
            <h1 class="h5 fw-bold mb-1"><?= e($item['title']) ?></h1>
            <div class="small text-muted">
                <i class="bi bi-geo-alt me-1"></i><?= e($item['location_name']) ?> &bull;
                <i class="bi bi-palette me-1"></i><?= e($item['color']) ?> &bull;
                Found <?= e(formatDate($item['item_date'])) ?>
            </div>
        </div>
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
        <input type="hidden" name="item_id" value="<?= (int) $itemId ?>">

        <div class="clf-private-box mb-4 d-flex gap-3 align-items-start">
            <i class="bi bi-shield-lock-fill fs-4 text-warning-emphasis"></i>
            <div class="small">
                <div class="fw-bold text-warning-emphasis mb-1">Strictly Confidential Verification</div>
                Everything you submit below is kept private and is visible <strong>only to you and the Campus Lost-and-Found Administrator</strong>.
                Do not share sensitive passwords or full bank PINs — provide safe physical descriptors (e.g., last 4 digits, wallpaper, sticker, hidden contents).
            </div>
        </div>

        <div class="mb-3">
            <label for="verification_details" class="form-label fw-600">Private Ownership Proof Details *</label>
            <textarea id="verification_details" name="verification_details" rows="4" class="form-control" required minlength="20" placeholder="Describe details only the true owner would know: exact contents inside, lock screen wallpaper, scratches, stickers, initials, or accessories..."><?= e((string) $old['verification_details']) ?></textarea>
            <div class="form-text">Minimum 20 characters. The clearer your proof, the faster the administrator can approve your claim.</div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="identifying_marks" class="form-label fw-600">Distinctive / Identifying Marks</label>
                <input type="text" id="identifying_marks" name="identifying_marks" value="<?= e((string) $old['identifying_marks']) ?>" class="form-control" maxlength="255" placeholder="e.g., Small blue dot sticker on back cover">
            </div>
            <div class="col-md-6">
                <label for="serial_or_id_hint" class="form-label fw-600">Serial / IMEI / Card Hint (Last 4 chars)</label>
                <input type="text" id="serial_or_id_hint" name="serial_or_id_hint" value="<?= e((string) $old['serial_or_id_hint']) ?>" class="form-control" maxlength="120" placeholder="e.g., Debit card ending 4821 / IMEI ..7742">
            </div>
        </div>

        <div class="mb-3">
            <label for="lost_context" class="form-label fw-600">When &amp; Where Did You Lose It?</label>
            <input type="text" id="lost_context" name="lost_context" value="<?= e((string) $old['lost_context']) ?>" class="form-control" maxlength="255" placeholder="e.g., Left on 2nd floor reading hall desk row C around 3:15 PM">
        </div>

        <div class="mb-4">
            <label class="form-label fw-600">Upload Supporting Proof Photo (Optional — Receipt / Old Photo / Box)</label>
            <label class="clf-upload-zone d-block" for="proof_image">
                <input type="file" id="proof_image" name="proof_image" accept="image/jpeg,image/png,image/webp,image/gif" class="d-none" data-preview-target="proof_img_preview">
                <div id="proof_img_preview_placeholder">
                    <i class="bi bi-file-earmark-lock2 fs-2 text-warning-emphasis d-block mb-1"></i>
                    <div class="fw-600 small">Upload private proof image (JPG, PNG, WebP, GIF &bull; max 5 MB)</div>
                    <div class="text-muted" style="font-size:0.78rem;">Stored in a protected directory accessible only to Admins and you.</div>
                </div>
                <img id="proof_img_preview" src="" alt="Proof preview" class="clf-upload-preview d-none mx-auto">
            </label>
        </div>

        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
            <a href="<?= e(url('item_detail.php?id=' . $itemId)) ?>" class="btn btn-light border px-4">Cancel</a>
            <button type="submit" class="btn btn-success px-4 fw-600">
                <i class="bi bi-shield-check me-1"></i>Submit Claim for Verification
            </button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
