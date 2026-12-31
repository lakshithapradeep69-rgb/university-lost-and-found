<?php
declare(strict_types=1);
$flashes = getFlashes();
if (empty($flashes)) {
    return;
}
?>
<div class="container mt-3">
    <?php foreach ($flashes as $f): ?>
        <?php
        $type = $f['type'] ?? 'info';
        $auto = in_array($type, ['success', 'info'], true) ? 'clf-flash-auto' : '';
        $icons = [
            'success' => 'bi-check-circle-fill',
            'danger'  => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-circle-fill',
            'info'    => 'bi-info-circle-fill',
        ];
        $icon = $icons[$type] ?? 'bi-info-circle-fill';
        ?>
        <div class="alert alert-<?= e($type) ?> alert-dismissible fade show d-flex align-items-center shadow-sm border-0 <?= $auto ?>" role="alert">
            <i class="bi <?= e($icon) ?> me-2 fs-5"></i>
            <div><?= e($f['message']) ?></div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endforeach; ?>
</div>
