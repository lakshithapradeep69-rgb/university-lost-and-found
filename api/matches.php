<?php
declare(strict_types=1);

/**
 * REST API Endpoint: /api/matches.php
 * GET ?item_id=X  -> Matches for a specific item
 * GET (no param)  -> Current authenticated user's matches (or all for admin)
 */
require_once dirname(__DIR__) . '/src/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

if (isset($_GET['item_id'])) {
    $item = ItemService::findById((int) $_GET['item_id']);
    if (!$item) {
        jsonResponse(['ok' => false, 'error' => 'Item not found.'], 404);
    }
    $matches = SmartMatcher::getMatchesForItem((int) $item['id'], $item['type']);
    jsonResponse(['ok' => true, 'item_id' => (int) $item['id'], 'data' => $matches]);
}

if (!AuthService::check()) {
    jsonResponse(['ok' => false, 'error' => 'Authentication required.'], 401);
}

$matches = AuthService::isAdmin()
    ? SmartMatcher::getAllMatches(100)
    : SmartMatcher::getMatchesForUser((int) AuthService::id());

jsonResponse(['ok' => true, 'count' => count($matches), 'data' => $matches]);
