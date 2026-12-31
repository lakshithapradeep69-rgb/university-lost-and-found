<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

if (AuthService::check()) {
    redirect(AuthService::isAdmin() ? url('admin/index.php') : url('index.php'));
}

$error = null;
$email = '';

if (isPost()) {
    Security::requireCsrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $res = AuthService::attempt($email, $password);

    if ($res['ok']) {
        $intended = $_SESSION['_intended_url'] ?? '';
        unset($_SESSION['_intended_url']);
        setFlash('success', 'Welcome back, ' . $res['user']['full_name'] . '!');
        if ($intended !== '' && strpos($intended, 'login.php') === false) {
            redirect($intended);
        }
        redirect($res['user']['role'] === 'admin' ? url('admin/index.php') : url('index.php'));
    }
    $error = $res['error'];
}

$pageTitle = 'Sign In';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="clf-auth-wrap">
        <div class="clf-card p-4 p-md-5">
            <div class="text-center mb-4">
                <span class="clf-brand-mark mx-auto mb-3" style="width:48px;height:48px;font-size:1.4rem;"><i class="bi bi-compass"></i></span>
                <h1 class="h4 fw-bold mb-1">Sign In to <?= e(APP_NAME) ?></h1>
                <p class="text-muted small mb-0">Report items, check smart matches, and track ownership claims.</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger border-0 small d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="post" autocomplete="on">
                <?= Security::csrfField() ?>
                <div class="mb-3">
                    <label for="email" class="form-label small fw-600">Email Address</label>
                    <input type="email" id="email" name="email" value="<?= e($email) ?>" class="form-control" required autofocus placeholder="you@campus.edu">
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label small fw-600">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required placeholder="Enter your password">
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2 fw-600 rounded-3">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Sign In
                </button>
            </form>

            <div class="text-center small text-muted mt-3">
                New to the portal? <a href="<?= e(url('register.php')) ?>" class="fw-600 text-decoration-none">Create an account</a>
            </div>

            <!-- Quick Demo Accounts Reference for ICT Expo Presentation -->
            <div class="mt-4 pt-3 border-top">
                <div class="small fw-600 text-muted mb-2"><i class="bi bi-info-circle me-1"></i>Demo Accounts (Quick Fill)</div>
                <div class="d-grid gap-1 small">
                    <button type="button" class="btn btn-light border btn-sm text-start d-flex justify-content-between" onclick="document.getElementById('email').value='admin@campus.edu';document.getElementById('password').value='Admin@123';">
                        <span><strong>Admin:</strong> admin@campus.edu</span><span class="text-muted">Admin@123</span>
                    </button>
                    <button type="button" class="btn btn-light border btn-sm text-start d-flex justify-content-between" onclick="document.getElementById('email').value='bandara@campus.edu';document.getElementById('password').value='Student@123';">
                        <span><strong>Student:</strong> bandara@campus.edu</span><span class="text-muted">Student@123</span>
                    </button>
                    <button type="button" class="btn btn-light border btn-sm text-start d-flex justify-content-between" onclick="document.getElementById('email').value='kasun.staff@campus.edu';document.getElementById('password').value='Staff@123';">
                        <span><strong>Staff:</strong> kasun.staff@campus.edu</span><span class="text-muted">Staff@123</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
