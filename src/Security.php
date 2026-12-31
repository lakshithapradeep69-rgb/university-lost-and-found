<?php
declare(strict_types=1);

/**
 * Security Helpers — CSRF, XSS escaping, safe image uploads, audit IP.
 */
final class Security
{
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . self::e(self::csrfToken()) . '">';
    }

    public static function verifyCsrf(?string $token = null): bool
    {
        $submitted = $token ?? ($_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $expected = $_SESSION['_csrf_token'] ?? '';
        if ($expected === '' || !is_string($submitted)) {
            return false;
        }
        return hash_equals($expected, $submitted);
    }

    public static function requireCsrf(): void
    {
        if (!self::verifyCsrf()) {
            setFlash('danger', 'Your session expired or the security token was invalid. Please try again.');
            $ref = $_SERVER['HTTP_REFERER'] ?? url('index.php');
            redirect($ref);
        }
    }

    public static function sanitizeString(?string $value, int $maxLength = 255): string
    {
        $clean = trim(strip_tags((string) $value));
        $clean = preg_replace('/\s+/u', ' ', $clean) ?? $clean;
        if (mb_strlen($clean) > $maxLength) {
            $clean = mb_substr($clean, 0, $maxLength);
        }
        return $clean;
    }

    public static function sanitizeText(?string $value, int $maxLength = 3000): string
    {
        $clean = trim(strip_tags((string) $value));
        if (mb_strlen($clean) > $maxLength) {
            $clean = mb_substr($clean, 0, $maxLength);
        }
        return $clean;
    }

    public static function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        return substr($ip, 0, 45);
    }

    /**
     * Validate and securely store an uploaded image file.
     *
     * @param array  $file     Entry from $_FILES
     * @param string $targetDir Absolute directory path
     * @param string $prefix   Filename prefix
     * @return array{ok:bool, filename:?string, error:?string}
     */
    public static function uploadImage(array $file, string $targetDir, string $prefix = 'img'): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'filename' => null, 'error' => null];
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'filename' => null, 'error' => 'File upload failed (error code ' . (int) $file['error'] . ').'];
        }

        if (($file['size'] ?? 0) > MAX_UPLOAD_BYTES) {
            return ['ok' => false, 'filename' => null, 'error' => 'Image must be smaller than 5 MB.'];
        }

        $tmpName = $file['tmp_name'] ?? '';
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            return ['ok' => false, 'filename' => null, 'error' => 'Invalid uploaded file.'];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $tmpName) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $allowed = ALLOWED_IMAGE_MIMES;
        if (!isset($allowed[$mime])) {
            return ['ok' => false, 'filename' => null, 'error' => 'Only JPG, PNG, WebP, and GIF images are allowed.'];
        }

        if (@getimagesize($tmpName) === false) {
            return ['ok' => false, 'filename' => null, 'error' => 'The uploaded file is not a valid image.'];
        }

        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
            return ['ok' => false, 'filename' => null, 'error' => 'Unable to prepare upload folder on the server.'];
        }

        $ext = $allowed[$mime];
        $filename = sprintf('%s_%s_%s.%s', $prefix, date('Ymd_His'), bin2hex(random_bytes(6)), $ext);
        $destination = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpName, $destination)) {
            return ['ok' => false, 'filename' => null, 'error' => 'Could not save uploaded image.'];
        }

        return ['ok' => true, 'filename' => $filename, 'error' => null];
    }

    public static function deleteFileIfExists(string $dir, ?string $filename): void
    {
        if (!$filename) {
            return;
        }
        // Prevent path traversal and keep sample demo SVGs intact
        $base = basename($filename);
        if (strpos($base, 'sample_') === 0) {
            return;
        }
        $fullPath = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $base;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
