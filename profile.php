<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';
AuthService::requireLogin();

$user = AuthService::user();
$errors = [];
$pwError = null;

if (isPost()) {
    Security::requireCsrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'update_profile') {
        $res = AuthService::updateProfile((int) $user['id'], $_POST);
        if ($res['ok']) {
            setFlash('success', 'Profile updated successfully.');
            redirect(url('profile.php'));
        }
        $errors = $res['errors'];
    } elseif ($action === 'change_password') {
        $res = AuthService::changePassword(
            (int) $user['id'],
            (string) ($_POST['current_password'] ?? ''),
            (string) ($_POST['new_password'] ?? ''),
            (string) ($_POST['confirm_password'] ?? '')
        );
        if ($res['ok']) {
            setFlash('success', 'Your password has been updated.');
            redirect(url('profile.php'));
        }
        $pwError = $res['error'];
    }
}

$pageTitle = 'My Profile';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4" style="max-width: 820px;">
    <h1 class="h3 fw-bold mb-4">My Profile &amp; Security</h1>

    <div class="row g-4">
        <div class="col-md-7">
            <form method="post" class="clf-card p-4">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="update_profile">
                <h5 class="fw-bold mb-3">Personal Information</h5>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger border-0 small">
                        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="mb-3">
                    <label class="form-label small fw-600">Full Name *</label>
                    <input type="text" name="full_name" value="<?= e($user['full_name']) ?>" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-600">Email Address</label>
                    <input type="email" value="<?= e($user['email']) ?>" class="form-control bg-light" disabled>
                    <div class="form-text">Role: <strong><?= e(roleLabel($user['role'])) ?></strong></div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label small fw-600">Registration / Staff ID</label>
                        <input type="text" name="reg_number" value="<?= e((string) ($user['reg_number'] ?? '')) ?>" class="form-control">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-600">Phone Number</label>
                        <input type="text" name="phone" value="<?= e((string) ($user['phone'] ?? '')) ?>" class="form-control">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-600">Faculty / Department</label>
                    <input type="text" name="department" value="<?= e((string) ($user['department'] ?? '')) ?>" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary px-4">Save Profile</button>
            </form>
        </div>

        <div class="col-md-5">
            <form method="post" class="clf-card p-4">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="change_password">
                <h5 class="fw-bold mb-3">Change Password</h5>

                <?php if ($pwError): ?>
                    <div class="alert alert-danger border-0 small"><?= e($pwError) ?></div>
                <?php endif; ?>

                <div class="mb-3">
                    <label class="form-label small fw-600">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-600">New Password</label>
                    <input type="password" name="new_password" class="form-control" minlength="8" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-600">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-outline-primary w-100">Update Password</button>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
