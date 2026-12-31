<?php
declare(strict_types=1);

/**
 * REST API Endpoint: /api/items.php
 * Supports GET (list/filter or single item ?id=X) and POST (create report, requires session auth).
 */
require_once dirname(__DIR__) . '/src/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $item = ItemService::findById((int) $_GET['id']);
        if (!$item) {
            jsonResponse(['ok' => false, 'error' => 'Item not found.'], 404);
        }
        $user = AuthService::user();
        $canSeePrivate = $user && ($user['role'] === 'admin' || (int) $user['id'] === (int) $item['user_id']);
        if (!$canSeePrivate) {
            unset($item['private_notes'], $item['reporter_phone'], $item['reporter_email']);
        }
        $item['matches'] = SmartMatcher::getMatchesForItem((int) $item['id'], $item['type']);
        $item['status_history'] = ItemService::getStatusHistory((int) $item['id']);
        jsonResponse(['ok' => true, 'data' => $item]);
    }

    $filters = [
        'q'           => Security::sanitizeString($_GET['q'] ?? '', 120),
        'type'        => $_GET['type'] ?? '',
        'category_id' => (int) ($_GET['category_id'] ?? 0),
        'location_id' => (int) ($_GET['location_id'] ?? 0),
        'color'       => Security::sanitizeString($_GET['color'] ?? '', 40),
        'status'      => $_GET['status'] ?? '',
        'sort'        => $_GET['sort'] ?? 'newest',
    ];
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = min(50, max(1, (int) ($_GET['per_page'] ?? 12)));
    $res = ItemService::search($filters, $page, $perPage);

    // Strip private_notes from public API response
    foreach ($res['items'] as &$it) {
        unset($it['private_notes']);
    }

    jsonResponse([
        'ok'         => true,
        'data'       => $res['items'],
        'pagination' => [
            'total'    => $res['total'],
            'page'     => $res['page'],
            'pages'    => $res['pages'],
            'per_page' => $perPage,
        ],
    ]);
}

if ($method === 'POST') {
    if (!AuthService::check()) {
        jsonResponse(['ok' => false, 'error' => 'Authentication required. Sign in first.'], 401);
    }
    $input = $_POST;
    if (empty($input)) {
        $raw = json_decode((string) file_get_contents('php://input'), true);
        if (is_array($raw)) {
            $input = $raw;
        }
    }
    $res = ItemService::create((int) AuthService::id(), $input, $_FILES['image'] ?? null);
    if (!$res['ok']) {
        jsonResponse(['ok' => false, 'errors' => $res['errors']], 422);
    }
    jsonResponse([
        'ok'          => true,
        'item_id'     => $res['item_id'],
        'match_count' => $res['match_count'],
        'message'     => 'Report created and smart matcher executed.',
    ], 201);
}

jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);
