<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';
AuthService::requireLogin();

$user = AuthService::user();

if (isPost()) {
    Security::requireCsrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_all_read') {
        NotificationService::markAllRead((int) $user['id']);
        setFlash('success', 'All notifications marked as read.');
    } elseif ($action === 'mark_read') {
        NotificationService::markAsRead((int) ($_POST['id'] ?? 0), (int) $user['id']);
    }
    redirect(url('notifications.php'));
}

$notifications = NotificationService::getForUser((int) $user['id'], 60);
$unreadCount = NotificationService::unreadCount((int) $user['id']);

$pageTitle = 'Notifications';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4" style="max-width: 820px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Notifications</h1>
            <p class="text-muted small mb-0"><?= $unreadCount ?> unread update(s) about smart matches, claims, and item statuses.</p>
        </div>
        <?php if ($unreadCount > 0): ?>
            <form method="post">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="mark_all_read">
                <button type="submit" class="btn btn-outline-primary btn-sm rounded-3">
                    <i class="bi bi-check2-all me-1"></i>Mark All Read
                </button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (empty($notifications)): ?>
        <div class="clf-card p-5 text-center">
            <i class="bi bi-bell-slash fs-1 text-muted d-block mb-2"></i>
            <h5 class="fw-bold">No notifications yet</h5>
            <p class="text-muted small mb-0">You will be alerted here whenever a match is found or a claim status updates.</p>
        </div>
    <?php else: ?>
        <div class="clf-card overflow-hidden">
            <div class="list-group list-group-flush">
                <?php foreach ($notifications as $n): ?>
                    <?php
                    $isUnread = (int) $n['is_read'] === 0;
                    $iconMap = [
                        'match'   => ['bi-stars', 'bg-primary-subtle text-primary'],
                        'claim'   => ['bi-shield-check', 'bg-warning-subtle text-warning-emphasis'],
                        'success' => ['bi-check-circle-fill', 'bg-success-subtle text-success'],
                        'danger'  => ['bi-x-circle-fill', 'bg-danger-subtle text-danger'],
                        'status'  => ['bi-arrow-repeat', 'bg-info-subtle text-info-emphasis'],
                    ];
                    $icon = $iconMap[$n['type']] ?? ['bi-bell', 'bg-secondary-subtle text-secondary'];
                    ?>
                    <div class="list-group-item p-3 p-md-4 d-flex gap-3 align-items-start <?= $isUnread ? 'bg-primary bg-opacity-10' : '' ?>">
                        <div class="clf-stat-icon <?= $icon[1] ?> flex-shrink-0" style="width:42px;height:42px;">
                            <i class="bi <?= $icon[0] ?>"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="fw-bold small text-navy">
                                    <?= e($n['title']) ?>
                                    <?php if ($isUnread): ?><span class="badge bg-primary rounded-pill ms-1" style="font-size:0.65rem;">New</span><?php endif; ?>
                                </div>
                                <span class="text-muted text-nowrap" style="font-size:0.75rem;"><?= e(timeAgo($n['created_at'])) ?></span>
                            </div>
                            <p class="small text-muted mb-2 mt-1"><?= e($n['message']) ?></p>
                            <div class="d-flex gap-2">
                                <?php if (!empty($n['link_url'])): ?>
                                    <a href="<?= e(url($n['link_url'])) ?>" class="btn btn-sm btn-outline-primary py-1 px-2 rounded-3" style="font-size:0.78rem;">Open &rarr;</a>
                                <?php endif; ?>
                                <?php if ($isUnread): ?>
                                    <form method="post" class="d-inline">
                                        <?= Security::csrfField() ?>
                                        <input type="hidden" name="action" value="mark_read">
                                        <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-light border py-1 px-2 rounded-3" style="font-size:0.78rem;">Mark Read</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
