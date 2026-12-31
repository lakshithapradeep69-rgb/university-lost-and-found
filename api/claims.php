<?php
declare(strict_types=1);

/**
 * REST API Endpoint: /api/claims.php
 * GET  -> Current user's claims (or all claims for admin)
 * POST -> Submit an ownership claim on a Found item
 */
require_once dirname(__DIR__) . '/src/bootstrap.php';

if (!AuthService::check()) {
    jsonResponse(['ok' => false, 'error' => 'Authentication required.'], 401);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $claims = AuthService::isAdmin()
        ? ClaimService::getAll($_GET['status'] ?? null)
        : ClaimService::getForUser((int) AuthService::id());
    jsonResponse(['ok' => true, 'count' => count($claims), 'data' => $claims]);
}

if ($method === 'POST') {
    $input = $_POST;
    if (empty($input)) {
        $raw = json_decode((string) file_get_contents('php://input'), true);
        if (is_array($raw)) {
            $input = $raw;
        }
    }
    $itemId = (int) ($input['item_id'] ?? 0);
    $res = ClaimService::submit($itemId, (int) AuthService::id(), $input, $_FILES['proof_image'] ?? null);
    if (!$res['ok']) {
        jsonResponse(['ok' => false, 'errors' => $res['errors']], 422);
    }
    jsonResponse(['ok' => true, 'claim_id' => $res['claim_id'], 'message' => 'Ownership claim submitted for review.'], 201);
}

jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);
