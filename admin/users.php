<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
AuthService::requireAdmin();

$admin = AuthService::user();

if (isPost() && ($_POST['action'] ?? '') === 'toggle_active') {
    Security::requireCsrf();
    $res = AdminService::toggleUserActive((int) ($_POST['user_id'] ?? 0), (int) $admin['id']);
    if ($res['ok']) {
        setFlash('success', $res['new_state'] === 1 ? 'User account activated.' : 'User account suspended.');
    } else {
        setFlash('danger', $res['error'] ?? 'Action failed.');
    }
    redirect(url('admin/users.php'));
}

$search = Security::sanitizeString($_GET['q'] ?? '', 120);
$users = AdminService::getUsers($search);

$pageTitle = 'Manage Users';
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">
            <?php require dirname(__DIR__) . '/includes/sidebar_admin.php'; ?>
        </div>
        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h1 class="h3 fw-bold mb-1">Campus Users</h1>
                    <p class="text-muted small mb-0"><?= count($users) ?> registered account(s).</p>
                </div>
                <form method="get" class="d-flex gap-2">
                    <input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Search name, email, reg no...">
                    <button type="submit" class="btn btn-primary btn-sm">Search</button>
                </form>
            </div>

            <div class="clf-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-uppercase text-muted">
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Reports / Claims</th>
                                <th>Account</th>
                                <th>Last Login</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td>
                                        <div class="fw-600 text-navy"><?= e($u['full_name']) ?></div>
                                        <div class="text-muted"><?= e($u['email']) ?><?= !empty($u['reg_number']) ? ' &bull; ' . e($u['reg_number']) : '' ?></div>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?= e(roleLabel($u['role'])) ?></span></td>
                                    <td><?= (int) $u['report_count'] ?> report(s) &bull; <?= (int) $u['claim_count'] ?> claim(s)</td>
                                    <td>
                                        <?= (int) $u['is_active'] === 1
                                            ? '<span class="badge bg-success-subtle text-success-emphasis">Active</span>'
                                            : '<span class="badge bg-danger-subtle text-danger-emphasis">Suspended</span>' ?>
                                    </td>
                                    <td class="text-muted text-nowrap"><?= !empty($u['last_login_at']) ? e(timeAgo($u['last_login_at'])) : 'Never' ?></td>
                                    <td class="text-end">
                                        <?php if ((int) $u['id'] !== (int) $admin['id']): ?>
                                            <form method="post" class="d-inline">
                                                <?= Security::csrfField() ?>
                                                <input type="hidden" name="action" value="toggle_active">
                                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                                <button type="submit" class="btn btn-sm <?= (int) $u['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                                    <?= (int) $u['is_active'] === 1 ? 'Suspend' : 'Activate' ?>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted">You</span>
                                        <?php endif; ?>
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
