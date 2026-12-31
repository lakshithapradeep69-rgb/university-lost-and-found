<?php
declare(strict_types=1);

/**
 * Layer 2 — Authentication & Role-Based Access Control (RBAC) Service
 */
final class AuthService
{
    public static function check(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public static function user(): ?array
    {
        static $cached = null;
        if (!self::check()) {
            return null;
        }
        if ($cached !== null && (int) $cached['id'] === self::id()) {
            return $cached;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id, full_name, reg_number, email, phone, department, role, is_active, last_login_at, created_at
             FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => self::id()]);
        $user = $stmt->fetch();

        if (!$user || (int) $user['is_active'] !== 1) {
            self::logout();
            return null;
        }

        $cached = $user;
        return $user;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && $user['role'] === 'admin';
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            $_SESSION['_intended_url'] = $_SERVER['REQUEST_URI'] ?? url('index.php');
            setFlash('warning', 'Please sign in to access that page.');
            redirect(url('login.php'));
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            setFlash('danger', 'Access denied. Administrator privileges are required.');
            redirect(url('index.php'));
        }
    }

    /**
     * Register a new student / staff account.
     *
     * @return array{ok:bool, errors:array<string>, user_id:?int}
     */
    public static function register(array $input): array
    {
        $fullName   = Security::sanitizeString($input['full_name'] ?? '', 120);
        $regNumber  = Security::sanitizeString($input['reg_number'] ?? '', 40);
        $email      = mb_strtolower(Security::sanitizeString($input['email'] ?? '', 160));
        $phone      = Security::sanitizeString($input['phone'] ?? '', 30);
        $department = Security::sanitizeString($input['department'] ?? '', 120);
        $role       = $input['role'] ?? 'student';
        $password   = (string) ($input['password'] ?? '');
        $confirm    = (string) ($input['password_confirm'] ?? '');

        $errors = [];

        if (mb_strlen($fullName) < 3) {
            $errors[] = 'Please enter your full name (at least 3 characters).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid campus or personal email address.';
        }
        if (!in_array($role, ['student', 'academic_staff', 'non_academic'], true)) {
            $errors[] = 'Invalid account role selected.';
        }
        if ($role === 'student' && $regNumber === '') {
            $errors[] = 'Students must provide their University Registration Number.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
            $errors[] = 'Please enter a valid phone number.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Password confirmation does not match.';
        }

        $pdo = Database::getConnection();
        if (empty($errors)) {
            $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $check->execute([':email' => $email]);
            if ($check->fetch()) {
                $errors[] = 'An account with this email address already exists.';
            }
        }

        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors, 'user_id' => null];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, reg_number, email, phone, department, role, password_hash)
             VALUES (:name, :reg, :email, :phone, :dept, :role, :hash)'
        );
        $stmt->execute([
            ':name'  => $fullName,
            ':reg'   => $regNumber !== '' ? $regNumber : null,
            ':email' => $email,
            ':phone' => $phone !== '' ? $phone : null,
            ':dept'  => $department !== '' ? $department : null,
            ':role'  => $role,
            ':hash'  => $hash,
        ]);
        $userId = (int) $pdo->lastInsertId();

        auditLog($userId, 'USER_REGISTER', 'user', $userId, 'New user registered: ' . $fullName . ' (' . $role . ')');

        NotificationService::create(
            $userId,
            'Welcome to Campus Lost & Found!',
            'You can now report lost or found belongings, review smart matches, and submit verified ownership claims.',
            'info',
            'items.php'
        );

        return ['ok' => true, 'errors' => [], 'user_id' => $userId];
    }

    /**
     * Attempt login by email and password.
     *
     * @return array{ok:bool, error:?string, user:?array}
     */
    public static function attempt(string $email, string $password): array
    {
        $cleanEmail = mb_strtolower(trim($email));
        if (!filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) || $password === '') {
            return ['ok' => false, 'error' => 'Please enter a valid email address and password.', 'user' => null];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $cleanEmail]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['ok' => false, 'error' => 'Invalid email address or password.', 'user' => null];
        }

        if ((int) $user['is_active'] !== 1) {
            return ['ok' => false, 'error' => 'This account has been suspended. Please contact the campus lost-and-found office.', 'user' => null];
        }

        // Prevent session fixation
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_role'] = $user['role'];

        $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')
            ->execute([':id' => (int) $user['id']]);

        auditLog((int) $user['id'], 'USER_LOGIN', 'user', (int) $user['id'], 'Signed in as ' . $user['role']);

        return ['ok' => true, 'error' => null, 'user' => $user];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public static function updateProfile(int $userId, array $input): array
    {
        $fullName   = Security::sanitizeString($input['full_name'] ?? '', 120);
        $regNumber  = Security::sanitizeString($input['reg_number'] ?? '', 40);
        $phone      = Security::sanitizeString($input['phone'] ?? '', 30);
        $department = Security::sanitizeString($input['department'] ?? '', 120);

        $errors = [];
        if (mb_strlen($fullName) < 3) {
            $errors[] = 'Full name must be at least 3 characters.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
            $errors[] = 'Please enter a valid phone number.';
        }
        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE users SET full_name = :name, reg_number = :reg, phone = :phone, department = :dept
             WHERE id = :id'
        );
        $stmt->execute([
            ':name'  => $fullName,
            ':reg'   => $regNumber !== '' ? $regNumber : null,
            ':phone' => $phone !== '' ? $phone : null,
            ':dept'  => $department !== '' ? $department : null,
            ':id'    => $userId,
        ]);

        return ['ok' => true, 'errors' => []];
    }

    public static function changePassword(int $userId, string $current, string $new, string $confirm): array
    {
        if (strlen($new) < 8) {
            return ['ok' => false, 'error' => 'New password must be at least 8 characters.'];
        }
        if ($new !== $confirm) {
            return ['ok' => false, 'error' => 'New passwords do not match.'];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($current, (string) $hash)) {
            return ['ok' => false, 'error' => 'Current password is incorrect.'];
        }

        $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')
            ->execute([':hash' => password_hash($new, PASSWORD_DEFAULT), ':id' => $userId]);

        auditLog($userId, 'PASSWORD_CHANGE', 'user', $userId, 'User updated account password');
        return ['ok' => true, 'error' => null];
    }
}
