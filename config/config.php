<?php
declare(strict_types=1);

/**
 * Campus Lost-and-Found Portal
 * Central Application Configuration
 *
 * Course: TICT3153 — Software Engineering (ICT Expo 5.0)
 * Author: K.H.M.P.L. Bandara (2022/ICTS/162)
 */

// Environment mode: set to false in production
define('APP_DEBUG', true);

// App identity
define('APP_NAME', 'Campus Lost & Found');
define('APP_SHORT_NAME', 'CampusL&F');
define('APP_TAGLINE', 'Verified Ownership Claims & Rule-Based Smart Matching');
define('APP_VERSION', '1.0.0');

// Auto-detect base URL dynamically so it works in any XAMPP htdocs subfolder
if (!defined('BASE_URL')) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', rlink_realpath($_SERVER['DOCUMENT_ROOT'])) : '';
    $appRoot = str_replace('\\', '/', dirname(__DIR__));

    $subPath = '';
    if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
        $subPath = substr($appRoot, strlen($docRoot));
    }
    $subPath = '/' . trim($subPath, '/');
    if ($subPath === '/') {
        $subPath = '';
    }
    define('BASE_URL', $scheme . '://' . $host . $subPath);
    define('BASE_PATH', $subPath);
}

function rlink_realpath(string $path): string
{
    $real = realpath($path);
    return $real !== false ? $real : $path;
}

// Root & upload directories
define('ROOT_DIR', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_DIR . DIRECTORY_SEPARATOR . 'uploads');
define('ITEM_UPLOAD_DIR', UPLOAD_DIR . DIRECTORY_SEPARATOR . 'items');
define('PROOF_UPLOAD_DIR', UPLOAD_DIR . DIRECTORY_SEPARATOR . 'proofs');

// Database configuration (XAMPP default credentials)
define('DB_HOST', getenv('CLF_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('CLF_DB_PORT') ?: '3306');
define('DB_NAME', getenv('CLF_DB_NAME') ?: 'campus_lost_found');
define('DB_USER', getenv('CLF_DB_USER') ?: 'root');
define('DB_PASS', getenv('CLF_DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// Upload constraints
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_IMAGE_MIMES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
]);

// Domain constants matching the project proposal
define('ITEM_TYPES', ['Lost', 'Found']);
define('ITEM_STATUSES', [
    'Reported',
    'Under Review',
    'Matched',
    'Claimed/Returned',
    'Closed',
]);

define('CLAIM_STATUSES', [
    'Pending',
    'Under Review',
    'Approved',
    'Rejected',
]);

define('USER_ROLES', [
    'student'         => 'Student',
    'academic_staff'  => 'Academic Staff',
    'non_academic'    => 'Non-Academic Staff',
    'admin'           => 'Administrator',
]);

define('ITEM_COLORS', [
    'Black', 'White', 'Grey', 'Silver', 'Blue', 'Navy',
    'Red', 'Maroon', 'Green', 'Yellow', 'Orange', 'Brown',
    'Beige', 'Pink', 'Purple', 'Gold', 'Multicolor', 'Transparent', 'Other',
]);

// Smart matching minimum score threshold to save and display as a match (0-100)
define('MATCH_THRESHOLD', 40);
define('MATCH_NOTIFY_THRESHOLD', 55);

// Pagination
define('ITEMS_PER_PAGE', 9);
define('ADMIN_PER_PAGE', 15);

// Timezone
date_default_timezone_set('Asia/Colombo');

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}
