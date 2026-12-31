<?php
declare(strict_types=1);

/**
 * Protected Private Proof Image Proxy
 * Ensures uploaded ownership proof photos in uploads/proofs/ are served ONLY
 * to the claimant who uploaded them or an authenticated Administrator.
 */
require_once __DIR__ . '/src/bootstrap.php';
AuthService::requireLogin();

$claimId = (int) ($_GET['claim_id'] ?? 0);
$claim = ClaimService::findById($claimId);

if (!$claim || empty($claim['proof_image_path'])) {
    http_response_code(404);
    die('Proof image not found.');
}

$user = AuthService::user();
$isAuthorized = $user['role'] === 'admin' || (int) $claim['claimant_id'] === (int) $user['id'];

if (!$isAuthorized) {
    http_response_code(403);
    die('Access denied.');
}

$filename = basename((string) $claim['proof_image_path']);
$fullPath = PROOF_UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;

if (!is_file($fullPath)) {
    http_response_code(404);
    die('File not found on server.');
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = $finfo ? finfo_file($finfo, $fullPath) : 'application/octet-stream';
if ($finfo) {
    finfo_close($finfo);
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($fullPath));
header('Cache-Control: private, no-store, max-age=0');
readfile($fullPath);
exit;
