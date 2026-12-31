<?php
declare(strict_types=1);

$pageTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' — ' . APP_NAME : APP_NAME . ' — ' . APP_TAGLINE;
$currentUser = AuthService::user();
$unreadNotifCount = $currentUser ? NotificationService::unreadCount((int) $currentUser['id']) : 0;
$pendingAdminClaims = 0;
if ($currentUser && $currentUser['role'] === 'admin') {
    $pendingAdminClaims = (int) Database::getConnection()->query("SELECT COUNT(*) FROM claims WHERE status IN ('Pending', 'Under Review')")->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset('css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg clf-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none" href="<?= e(url('index.php')) ?>">
            <span class="clf-brand-mark"><i class="bi bi-compass"></i></span>
            <span class="d-flex flex-column lh-sm">
                <span class="fw-bold text-navy" style="font-size: 1rem;"><?= e(APP_NAME) ?></span>
                <span class="text-muted" style="font-size: 0.7rem;">Smart Matching &amp; Verified Claims</span>
            </span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto ms-lg-3 gap-1">
                <li class="nav-item">
                    <a class="nav-link <?= isActivePage('/index.php') ?>" href="<?= e(url('index.php')) ?>">
                        <i class="bi bi-house me-1"></i>Home
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= isActivePage('/items.php', '/item_detail.php') ?>" href="<?= e(url('items.php')) ?>">
                        <i class="bi bi-grid me-1"></i>Browse Items
                    </a>
                </li>
                <?php if ($currentUser): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= isActivePage('/matches.php') ?>" href="<?= e(url('matches.php')) ?>">
                            <i class="bi bi-stars me-1"></i>Smart Matches
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= isActivePage('/my_reports.php', '/edit_item.php') ?>" href="<?= e(url('my_reports.php')) ?>">
                            <i class="bi bi-journal-text me-1"></i>My Reports
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= isActivePage('/my_claims.php', '/submit_claim.php') ?>" href="<?= e(url('my_claims.php')) ?>">
                            <i class="bi bi-shield-check me-1"></i>My Claims
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0">
                <a href="<?= e(url('report_item.php')) ?>" class="btn btn-primary btn-sm px-3 py-2 fw-600 rounded-3">
                    <i class="bi bi-plus-circle me-1"></i>Report Item
                </a>

                <?php if ($currentUser): ?>
                    <a href="<?= e(url('notifications.php')) ?>" class="btn btn-light btn-sm position-relative border rounded-3 px-2 py-2" title="Notifications">
                        <i class="bi bi-bell fs-6"></i>
                        <?php if ($unreadNotifCount > 0): ?>
                            <span class="clf-notif-dot"><?= $unreadNotifCount > 9 ? '9+' : $unreadNotifCount ?></span>
                        <?php endif; ?>
                    </a>

                    <?php if ($currentUser['role'] === 'admin'): ?>
                        <a href="<?= e(url('admin/index.php')) ?>" class="btn btn-dark btn-sm rounded-3 px-3 py-2 position-relative">
                            <i class="bi bi-speedometer2 me-1"></i>Admin
                            <?php if ($pendingAdminClaims > 0): ?>
                                <span class="badge bg-warning text-dark ms-1 rounded-pill"><?= $pendingAdminClaims ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>

                    <div class="dropdown">
                        <button class="btn btn-light border btn-sm rounded-3 dropdown-toggle d-flex align-items-center gap-2 py-2 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle fs-6 text-primary"></i>
                            <span class="d-none d-xl-inline fw-500"><?= e(explode(' ', $currentUser['full_name'])[0]) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-600 small text-navy"><?= e($currentUser['full_name']) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= e(roleLabel($currentUser['role'])) ?></div>
                            </li>
                            <li><a class="dropdown-item py-2" href="<?= e(url('profile.php')) ?>"><i class="bi bi-person me-2"></i>My Profile</a></li>
                            <li><a class="dropdown-item py-2" href="<?= e(url('my_reports.php')) ?>"><i class="bi bi-journal-text me-2"></i>My Reports</a></li>
                            <li><a class="dropdown-item py-2" href="<?= e(url('my_claims.php')) ?>"><i class="bi bi-shield-check me-2"></i>My Claims</a></li>
                            <li><a class="dropdown-item py-2" href="<?= e(url('notifications.php')) ?>"><i class="bi bi-bell me-2"></i>Notifications</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="post" action="<?= e(url('logout.php')) ?>">
                                    <?= Security::csrfField() ?>
                                    <button type="submit" class="dropdown-item text-danger py-2">
                                        <i class="bi bi-box-arrow-right me-2"></i>Sign Out
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= e(url('login.php')) ?>" class="btn btn-outline-secondary btn-sm px-3 py-2 rounded-3">Sign In</a>
                    <a href="<?= e(url('register.php')) ?>" class="btn btn-light border btn-sm px-3 py-2 rounded-3 d-none d-sm-inline-block">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<main>
<?php require __DIR__ . '/flash.php'; ?>
