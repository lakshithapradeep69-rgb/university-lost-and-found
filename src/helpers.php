<?php
declare(strict_types=1);

/**
 * Presentation & Routing Helpers
 */

function e(?string $value): string
{
    return Security::e($value);
}

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function itemImageUrl(?string $filename): string
{
    if (!$filename) {
        return url('assets/images/placeholder-item.svg');
    }
    return url('uploads/items/' . rawurlencode(basename($filename)));
}

function redirect(string $location): void
{
    header('Location: ' . $location);
    exit;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
}

function getFlashes(): array
{
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return $flashes;
}

function isPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function currentScript(): string
{
    return basename($_SERVER['PHP_SELF'] ?? 'index.php');
}

function isActivePage(string ...$scripts): string
{
    $current = str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? '');
    foreach ($scripts as $script) {
        if (substr($current, -strlen($script)) === $script) {
            return 'active';
        }
    }
    return '';
}

function timeAgo(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        $m = (int) floor($diff / 60);
        return $m . ' min' . ($m === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 86400) {
        $h = (int) floor($diff / 3600);
        return $h . ' hr' . ($h === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 604800) {
        $d = (int) floor($diff / 86400);
        return $d . ' day' . ($d === 1 ? '' : 's') . ' ago';
    }
    return date('d M Y', $ts);
}

function formatDate(string $date): string
{
    $ts = strtotime($date);
    return $ts !== false ? date('d M Y', $ts) : $date;
}

function truncateText(string $text, int $length = 110): string
{
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $length)) . '…';
}

function itemTypeBadge(string $type): string
{
    $cls = $type === 'Lost' ? 'badge-type-lost' : 'badge-type-found';
    $icon = $type === 'Lost' ? 'bi-exclamation-circle' : 'bi-check-circle';
    return '<span class="badge rounded-pill ' . $cls . '"><i class="bi ' . $icon . ' me-1"></i>' . e($type) . '</span>';
}

function itemStatusBadge(string $status): string
{
    $map = [
        'Reported'         => 'badge-status-reported',
        'Under Review'     => 'badge-status-review',
        'Matched'          => 'badge-status-matched',
        'Claimed/Returned' => 'badge-status-returned',
        'Closed'           => 'badge-status-closed',
    ];
    $cls = $map[$status] ?? 'bg-secondary';
    return '<span class="badge rounded-pill ' . $cls . '">' . e($status) . '</span>';
}

function claimStatusBadge(string $status): string
{
    $map = [
        'Pending'      => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'Under Review' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        'Approved'     => 'bg-success-subtle text-success-emphasis border border-success-subtle',
        'Rejected'     => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
    ];
    $cls = $map[$status] ?? 'bg-secondary-subtle text-secondary-emphasis';
    return '<span class="badge rounded-pill ' . $cls . '">' . e($status) . '</span>';
}

function matchScoreColor(int $score): string
{
    if ($score >= 75) {
        return 'success';
    }
    if ($score >= 55) {
        return 'primary';
    }
    return 'warning';
}

function matchScoreLabel(int $score): string
{
    if ($score >= 80) {
        return 'Very High Match';
    }
    if ($score >= 65) {
        return 'Strong Match';
    }
    if ($score >= 50) {
        return 'Possible Match';
    }
    return 'Low Match';
}

function roleLabel(string $role): string
{
    $roles = USER_ROLES;
    return $roles[$role] ?? ucfirst($role);
}

function auditLog(?int $actorId, string $action, string $entityType, ?int $entityId, string $summary): void
{
    try {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO audit_logs (actor_id, action, entity_type, entity_id, summary, ip_address)
             VALUES (:actor_id, :action, :entity_type, :entity_id, :summary, :ip)'
        );
        $stmt->execute([
            ':actor_id'    => $actorId,
            ':action'      => $action,
            ':entity_type' => $entityType,
            ':entity_id'   => $entityId,
            ':summary'     => mb_substr($summary, 0, 255),
            ':ip'          => Security::clientIp(),
        ]);
    } catch (Throwable $e) {
        // Non-blocking audit logging
    }
}

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function paginationQuery(int $page): string
{
    $params = $_GET;
    $params['page'] = $page;
    return '?' . http_build_query($params);
}
