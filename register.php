<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

if (AuthService::check()) {
    redirect(url('index.php'));
}

$errors = [];
$old = [
    'full_name'  => '',
    'reg_number' => '',
    'email'      => '',
    'phone'      => '',
    'department' => '',
    'role'       => 'student',
];

if (isPost()) {
    Security::requireCsrf();
    $old = array_merge($old, $_POST);
    $res = AuthService::register($_POST);
    if ($res['ok']) {
        // Automatically sign in newly registered user
        AuthService::attempt((string) $_POST['email'], (string) $_POST['password']);
        setFlash('success', 'Registration successful! Welcome to Campus Lost & Found.');
        redirect(url('index.php'));
    }
    $errors = $res['errors'];
}

$pageTitle = 'Create Account';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="clf-auth-wrap" style="max-width: 580px;">
        <div class="clf-card p-4 p-md-5">
            <div class="text-center mb-4">
                <span class="clf-brand-mark mx-auto mb-3" style="width:48px;height:48px;font-size:1.4rem;"><i class="bi bi-person-plus"></i></span>
                <h1 class="h4 fw-bold mb-1">Create Your Campus Account</h1>
                <p class="text-muted small mb-0">Open to university students, academic staff, and non-academic staff.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger border-0 small">
                    <ul class="mb-0">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post">
                <?= Security::csrfField() ?>
                <div class="row g-3">
                    <div class="col-12">
                        <label for="full_name" class="form-label small fw-600">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" value="<?= e((string) $old['full_name']) ?>" class="form-control" required placeholder="e.g., K.H.M.P.L. Bandara">
                    </div>
                    <div class="col-sm-6">
                        <label for="register_role" class="form-label small fw-600">Campus Role *</label>
                        <select id="register_role" name="role" class="form-select" required>
                            <option value="student" <?= $old['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                            <option value="academic_staff" <?= $old['role'] === 'academic_staff' ? 'selected' : '' ?>>Academic Staff</option>
                            <option value="non_academic" <?= $old['role'] === 'non_academic' ? 'selected' : '' ?>>Non-Academic Staff</option>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label for="register_reg_number" class="form-label small fw-600">
                            Registration / Staff No. <span id="reg_required_star" class="text-danger">*</span>
                        </label>
                        <input type="text" id="register_reg_number" name="reg_number" value="<?= e((string) $old['reg_number']) ?>" class="form-control" placeholder="e.g., 2022/ICTS/162">
                    </div>
                    <div class="col-sm-6">
                        <label for="email" class="form-label small fw-600">Email Address *</label>
                        <input type="email" id="email" name="email" value="<?= e((string) $old['email']) ?>" class="form-control" required placeholder="you@campus.edu">
                    </div>
                    <div class="col-sm-6">
                        <label for="phone" class="form-label small fw-600">Phone Number</label>
                        <input type="text" id="phone" name="phone" value="<?= e((string) $old['phone']) ?>" class="form-control" placeholder="07X XXX XXXX">
                    </div>
                    <div class="col-12">
                        <label for="department" class="form-label small fw-600">Faculty / Department</label>
                        <input type="text" id="department" name="department" value="<?= e((string) $old['department']) ?>" class="form-control" placeholder="e.g., Information &amp; Communication Technology">
                    </div>
                    <div class="col-sm-6">
                        <label for="password" class="form-label small fw-600">Password *</label>
                        <input type="password" id="password" name="password" class="form-control" required minlength="8" placeholder="Min. 8 characters">
                    </div>
                    <div class="col-sm-6">
                        <label for="password_confirm" class="form-label small fw-600">Confirm Password *</label>
                        <input type="password" id="password_confirm" name="password_confirm" class="form-control" required minlength="8" placeholder="Re-enter password">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-600 rounded-3 mt-4">
                    Create Account
                </button>
            </form>

            <div class="text-center small text-muted mt-3">
                Already have an account? <a href="<?= e(url('login.php')) ?>" class="fw-600 text-decoration-none">Sign In</a>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
