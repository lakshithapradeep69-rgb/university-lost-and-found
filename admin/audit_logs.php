<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
AuthService::requireAdmin();

$logs = AdminService::getAuditLogs(150);

$pageTitle = 'Audit Logs';
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">
            <?php require dirname(__DIR__) . '/includes/sidebar_admin.php'; ?>
        </div>
        <div class="col-lg-9">
            <div class="mb-4">
                <h1 class="h3 fw-bold mb-1">System Audit Logs</h1>
                <p class="text-muted small mb-0">Accountability record of logins, item reports, status transitions, and ownership claim decisions.</p>
            </div>

            <div class="clf-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-uppercase text-muted">
                            <tr>
                                <th>Time</th>
                                <th>Actor</th>
                                <th>Action</th>
                                <th>Summary</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td class="text-nowrap text-muted"><?= e(date('d M, H:i', strtotime($log['created_at']))) ?></td>
                                    <td class="fw-600"><?= e($log['actor_name'] ?: 'System') ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= e($log['action']) ?></span></td>
                                    <td><?= e($log['summary']) ?></td>
                                    <td class="text-muted"><?= e($log['ip_address'] ?: '—') ?></td>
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
