<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
AuthService::requireAdmin();

$admin = AuthService::user();

if (isPost()) {
    Security::requireCsrf();
    $action = $_POST['action'] ?? '';
    $itemId = (int) ($_POST['item_id'] ?? 0);

    if ($action === 'update_status') {
        $newStatus = (string) ($_POST['status'] ?? '');
        $note = Security::sanitizeString($_POST['note'] ?? '', 255);
        if (ItemService::updateStatus($itemId, $newStatus, (int) $admin['id'], $note)) {
            setFlash('success', 'Item #' . $itemId . ' status updated to ' . $newStatus . '.');
        } else {
            setFlash('danger', 'Could not update item status.');
        }
    } elseif ($action === 'delete') {
        $res = ItemService::delete($itemId, (int) $admin['id'], true);
        setFlash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Item report deleted.' : ($res['error'] ?? 'Failed to delete.'));
    }
    redirect(url('admin/items.php'));
}

$filters = [
    'q'      => Security::sanitizeString($_GET['q'] ?? '', 120),
    'type'   => $_GET['type'] ?? '',
    'status' => $_GET['status'] ?? '',
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$res = ItemService::search($filters, $page, ADMIN_PER_PAGE);
$items = $res['items'];

$pageTitle = 'Manage Item Reports';
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">
            <?php require dirname(__DIR__) . '/includes/sidebar_admin.php'; ?>
        </div>
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 fw-bold mb-1">Manage Item Reports</h1>
                    <p class="text-muted small mb-0"><?= (int) $res['total'] ?> total report(s) in the database.</p>
                </div>
            </div>

            <form method="get" class="clf-card p-3 mb-3">
                <div class="row g-2">
                    <div class="col-md-5">
                        <input type="text" name="q" value="<?= e($filters['q']) ?>" class="form-control form-control-sm" placeholder="Search title, description, brand...">
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="type" class="form-select form-select-sm">
                            <option value="">All Types</option>
                            <?php foreach (ITEM_TYPES as $t): ?>
                                <option value="<?= e($t) ?>" <?= $filters['type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All Statuses</option>
                            <?php foreach (ITEM_STATUSES as $st): ?>
                                <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
                    </div>
                </div>
            </form>

            <div class="clf-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-uppercase text-muted">
                            <tr>
                                <th>Item</th>
                                <th>Type</th>
                                <th>Reporter</th>
                                <th>Update Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= e(itemImageUrl($item['image_path'])) ?>" alt="" class="rounded border flex-shrink-0" style="width:44px;height:34px;object-fit:cover;">
                                            <div>
                                                <a href="<?= e(url('item_detail.php?id=' . (int) $item['id'])) ?>" class="fw-600 text-navy text-decoration-none"><?= e($item['title']) ?></a>
                                                <div class="text-muted"><?= e($item['category_name']) ?> &bull; <?= e(formatDate($item['item_date'])) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= itemTypeBadge($item['type']) ?></td>
                                    <td><?= e($item['reporter_name']) ?></td>
                                    <td style="min-width: 195px;">
                                        <form method="post" class="d-flex gap-1">
                                            <?= Security::csrfField() ?>
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                            <select name="status" class="form-select form-select-sm">
                                                <?php foreach (ITEM_STATUSES as $st): ?>
                                                    <option value="<?= e($st) ?>" <?= $item['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-outline-primary btn-sm" title="Save Status"><i class="bi bi-check2"></i></button>
                                        </form>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= e(url('edit_item.php?id=' . (int) $item['id'])) ?>" class="btn btn-light border btn-sm" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <form method="post" class="d-inline" onsubmit="return confirm('Permanently delete this report?');">
                                            <?= Security::csrfField() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
