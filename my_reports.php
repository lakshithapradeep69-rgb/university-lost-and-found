<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';
AuthService::requireLogin();

$user = AuthService::user();
$res = ItemService::search(['user_id' => (int) $user['id'], 'sort' => 'newest'], 1, 50);
$reports = $res['items'];

$pageTitle = 'My Reports';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">My Item Reports</h1>
            <p class="text-muted small mb-0">Track all Lost and Found items you have reported and check for automatic matches.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= e(url('report_item.php?type=Lost')) ?>" class="btn btn-outline-danger btn-sm rounded-3 px-3 py-2">Report Lost</a>
            <a href="<?= e(url('report_item.php?type=Found')) ?>" class="btn btn-success btn-sm rounded-3 px-3 py-2">Report Found</a>
        </div>
    </div>

    <?php if (empty($reports)): ?>
        <div class="clf-card p-5 text-center">
            <i class="bi bi-journal-text fs-1 text-muted d-block mb-2"></i>
            <h5 class="fw-bold">You haven't submitted any reports yet</h5>
            <p class="text-muted small mb-3">Report a lost or found campus item to start automatic smart matching.</p>
            <a href="<?= e(url('report_item.php')) ?>" class="btn btn-primary btn-sm">Create Your First Report</a>
        </div>
    <?php else: ?>
        <div class="clf-card overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-muted">
                        <tr>
                            <th>Item</th>
                            <th>Type</th>
                            <th>Location</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Matches</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reports as $item): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?= e(itemImageUrl($item['image_path'])) ?>" alt="" class="rounded-2 border flex-shrink-0" style="width:52px;height:40px;object-fit:cover;">
                                        <div>
                                            <a href="<?= e(url('item_detail.php?id=' . (int) $item['id'])) ?>" class="fw-600 text-navy text-decoration-none d-block"><?= e($item['title']) ?></a>
                                            <div class="small text-muted"><?= e($item['category_name']) ?> &bull; <?= e($item['color']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= itemTypeBadge($item['type']) ?></td>
                                <td class="small"><?= e($item['location_name']) ?></td>
                                <td class="small text-nowrap"><?= e(formatDate($item['item_date'])) ?></td>
                                <td><?= itemStatusBadge($item['status']) ?></td>
                                <td>
                                    <?php if ((int) $item['match_count'] > 0): ?>
                                        <a href="<?= e(url('item_detail.php?id=' . (int) $item['id'])) ?>" class="badge bg-primary-subtle text-primary text-decoration-none rounded-pill px-2 py-1">
                                            <i class="bi bi-stars me-1"></i><?= (int) $item['match_count'] ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= e(url('item_detail.php?id=' . (int) $item['id'])) ?>" class="btn btn-light border btn-sm" title="View"><i class="bi bi-eye"></i></a>
                                    <a href="<?= e(url('edit_item.php?id=' . (int) $item['id'])) ?>" class="btn btn-light border btn-sm" title="Edit"><i class="bi bi-pencil"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
