<?php
declare(strict_types=1);

/**
 * One-Click XAMPP Database Installer & Demo Data Seeder
 * Safe localhost-only helper that creates the schema, hashes demo passwords live
 * using PHP password_hash(), seeds campus items, and runs SmartMatcher::rebuildAll().
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/src/Security.php';
require_once __DIR__ . '/src/helpers.php';
require_once __DIR__ . '/src/NotificationService.php';
require_once __DIR__ . '/src/SmartMatcher.php';

$remoteIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$isCli = PHP_SAPI === 'cli';
$isLocal = $isCli || in_array($remoteIp, ['127.0.0.1', '::1'], true);

if (!$isLocal) {
    http_response_code(403);
    die('For security, setup.php can only be run from localhost.');
}

$messages = [];
$errors = [];
$installed = false;

function runSetup(bool $reset = false): array
{
    $log = [];
    $serverPdo = Database::getServerConnection();

    if ($reset) {
        $serverPdo->exec('DROP DATABASE IF EXISTS `' . DB_NAME . '`');
        $log[] = 'Dropped existing database `' . DB_NAME . '`.';
    }

    $serverPdo->exec(
        'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );
    $log[] = 'Database `' . DB_NAME . '` is ready.';

    $pdo = Database::getConnection();
    $schemaSql = file_get_contents(__DIR__ . '/database/schema.sql');
    if ($schemaSql === false) {
        throw new RuntimeException('Could not read database/schema.sql.');
    }

    // Execute schema statements cleanly
    $statements = array_filter(array_map('trim', explode(';', $schemaSql)));
    foreach ($statements as $sql) {
        if ($sql === '' || strpos($sql, '--') === 0) {
            // Strip leading comment lines
            $lines = array_filter(explode("\n", $sql), static function ($line) {
                $t = trim($line);
                return $t !== '' && strpos($t, '--') !== 0;
            });
            $sql = trim(implode("\n", $lines));
            if ($sql === '') {
                continue;
            }
        }
        $pdo->exec($sql);
    }
    $log[] = 'Database tables verified/created successfully.';

    // Seed categories
    $categories = [
        ['Wallets & Bags', 'bi-wallet2', 'Wallets, purses, backpacks, laptop bags and pouches'],
        ['Mobile Phones', 'bi-phone', 'Smartphones, feature phones and phone cases'],
        ['ID Cards & Documents', 'bi-person-badge', 'University IDs, NICs, driving licences and notebooks'],
        ['Keys', 'bi-key', 'Hostel keys, vehicle keys, locker keys and keychains'],
        ['Electronics & Accessories', 'bi-laptop', 'Laptops, chargers, earbuds, power banks, calculators and USB drives'],
        ['Books & Stationery', 'bi-book', 'Textbooks, lecture notes, pencil cases and geometry boxes'],
        ['Watches & Jewellery', 'bi-smartwatch', 'Wristwatches, smartwatches, rings, bracelets and spectacles'],
        ['Bottles & Personal Items', 'bi-cup-straw', 'Water bottles, umbrellas, helmets and jackets'],
        ['Other', 'bi-box-seam', 'Any other campus belongings not listed above'],
    ];
    $catStmt = $pdo->prepare(
        'INSERT IGNORE INTO categories (name, icon, description) VALUES (:n, :i, :d)'
    );
    foreach ($categories as $c) {
        $catStmt->execute([':n' => $c[0], ':i' => $c[1], ':d' => $c[2]]);
    }

    // Seed campus locations (grouped by zone for rule-based location matching)
    $locations = [
        ['Main Library — Reading Hall', 'Library Zone'],
        ['Main Library — Entrance & Lockers', 'Library Zone'],
        ['Faculty of Technological Studies', 'Technology Zone'],
        ['Computer Lab 01 & 02', 'Technology Zone'],
        ['Main Lecture Theatre Complex', 'Academic Core'],
        ['Science Faculty Courtyard', 'Academic Core'],
        ['Examination Hall', 'Academic Core'],
        ['Main Student Canteen', 'Common Zone'],
        ['Juice Bar & Cafeteria', 'Common Zone'],
        ['Auditorium', 'Common Zone'],
        ['Main Playground & Gymnasium', 'Sports Zone'],
        ['Student Hostel A (Boys)', 'Hostel Zone'],
        ['Student Hostel B (Girls)', 'Hostel Zone'],
        ['Main Gate & Security Office', 'Entrance Zone'],
        ['Parking Area (Staff & Student)', 'Entrance Zone'],
        ['Administration Building', 'Admin Zone'],
        ['Medical Centre', 'Common Zone'],
    ];
    $locStmt = $pdo->prepare('INSERT IGNORE INTO locations (name, zone) VALUES (:n, :z)');
    foreach ($locations as $l) {
        $locStmt->execute([':n' => $l[0], ':z' => $l[1]]);
    }

    $log[] = 'Seeded default categories and campus locations.';

    // Helper lookups
    $catMap = [];
    foreach ($pdo->query('SELECT id, name FROM categories')->fetchAll() as $row) {
        $catMap[$row['name']] = (int) $row['id'];
    }
    $locMap = [];
    foreach ($pdo->query('SELECT id, name FROM locations')->fetchAll() as $row) {
        $locMap[$row['name']] = (int) $row['id'];
    }

    // Seed demo accounts (only if users table is empty)
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount === 0) {
        $demoUsers = [
            ['Campus L&F Officer', 'ADM/001', 'admin@campus.edu', '0711000001', 'Student Welfare & Security', 'admin', 'Admin@123'],
            ['K.H.M.P.L. Bandara', '2022/ICTS/162', 'bandara@campus.edu', '0772345678', 'Information & Communication Technology', 'student', 'Student@123'],
            ['Nethmi Perera', '2022/ICTS/084', 'nethmi@campus.edu', '0763456789', 'Information & Communication Technology', 'student', 'Student@123'],
            ['Dr. Kasun Jayasinghe', 'STF/104', 'kasun.staff@campus.edu', '0714567890', 'Faculty of Technological Studies', 'academic_staff', 'Staff@123'],
            ['Saman Wijeratne', 'NADM/029', 'saman.na@campus.edu', '0705678901', 'Library Services', 'non_academic', 'Staff@123'],
        ];
        $userStmt = $pdo->prepare(
            'INSERT INTO users (full_name, reg_number, email, phone, department, role, password_hash)
             VALUES (:name, :reg, :email, :phone, :dept, :role, :hash)'
        );
        foreach ($demoUsers as $u) {
            $userStmt->execute([
                ':name'  => $u[0],
                ':reg'   => $u[1],
                ':email' => $u[2],
                ':phone' => $u[3],
                ':dept'  => $u[4],
                ':role'  => $u[5],
                ':hash'  => password_hash($u[6], PASSWORD_DEFAULT),
            ]);
        }
        $log[] = 'Seeded 5 demo accounts with fresh bcrypt passwords.';
    }

    $userMap = [];
    foreach ($pdo->query('SELECT id, email FROM users')->fetchAll() as $row) {
        $userMap[$row['email']] = (int) $row['id'];
    }

    // Seed sample campus items (only if items table is empty)
    $itemCount = (int) $pdo->query('SELECT COUNT(*) FROM items')->fetchColumn();
    if ($itemCount === 0) {
        $d = static function (int $daysAgo): string {
            return date('Y-m-d', strtotime('-' . $daysAgo . ' days'));
        };

        $seedItems = [
            // Pair 1 — STRONG MATCH: Black Leather Wallet (Main Library)
            [
                'user' => 'bandara@campus.edu', 'type' => 'Lost',
                'title' => 'Black Leather Bi-fold Wallet',
                'cat' => 'Wallets & Bags', 'loc' => 'Main Library — Reading Hall',
                'detail' => 'Near the second-floor study desk, row C',
                'color' => 'Black', 'brand' => 'Fossil',
                'desc' => 'Slim black leather wallet containing a student bus pass, a small silver key, and two bank cards.',
                'kw' => 'wallet leather bi-fold fossil slim black library bus pass',
                'private' => 'Contains a Commercial Bank debit card ending in 4821 and a faded photo strip inside the secret flap.',
                'date' => $d(4), 'img' => 'sample_wallet.svg', 'status' => 'Reported',
            ],
            [
                'user' => 'saman.na@campus.edu', 'type' => 'Found',
                'title' => 'Black Fossil Leather Wallet',
                'cat' => 'Wallets & Bags', 'loc' => 'Main Library — Reading Hall',
                'detail' => 'Left on study table near the window overlooking courtyard',
                'color' => 'Black', 'brand' => 'Fossil',
                'desc' => 'Found a slim black leather wallet on the upper reading hall desk with cards and a bus pass inside. Handed over to security desk.',
                'kw' => 'wallet leather fossil slim black library desk cards',
                'private' => 'Commercial Bank debit card ending 4821, tiny silver locker key inside coin pouch, small folded photo.',
                'date' => $d(3), 'img' => 'sample_wallet.svg', 'status' => 'Reported',
            ],
            // Pair 2 — STRONG MATCH: White Wireless Earbuds (Computer Lab / Tech Zone)
            [
                'user' => 'nethmi@campus.edu', 'type' => 'Lost',
                'title' => 'White Apple AirPods Pro Case',
                'cat' => 'Electronics & Accessories', 'loc' => 'Computer Lab 01 & 02',
                'detail' => 'Computer Lab 01 back row desk #18',
                'color' => 'White', 'brand' => 'Apple',
                'desc' => 'Lost my white AirPods Pro charging case in a matte mint green silicone sleeve with a small carabiner clip.',
                'kw' => 'airpods pro earbuds charging case white silicone clip',
                'private' => 'Small "NP" initials scratched faintly inside the lid. Left earbud has a slight mark.',
                'date' => $d(6), 'img' => 'sample_earbuds.svg', 'status' => 'Reported',
            ],
            [
                'user' => 'kasun.staff@campus.edu', 'type' => 'Found',
                'title' => 'White Wireless Earbuds Charging Case',
                'cat' => 'Electronics & Accessories', 'loc' => 'Faculty of Technological Studies',
                'detail' => 'Found after the afternoon practical session in Lab 01',
                'color' => 'White', 'brand' => 'Apple',
                'desc' => 'White Apple AirPods charging case inside a protective green silicone case with carabiner clip.',
                'kw' => 'airpods earbuds charging case white apple green clip',
                'private' => 'Letters NP etched near the hinge inside the lid.',
                'date' => $d(5), 'img' => 'sample_earbuds.svg', 'status' => 'Reported',
            ],
            // Pair 3 — STRONG MATCH: Scientific Calculator (Exam Hall)
            [
                'user' => 'bandara@campus.edu', 'type' => 'Lost',
                'title' => 'Casio fx-991EX Scientific Calculator',
                'cat' => 'Electronics & Accessories', 'loc' => 'Examination Hall',
                'detail' => 'Row 4 near middle aisle after Software Engineering quiz',
                'color' => 'Black', 'brand' => 'Casio',
                'desc' => 'Black and silver Casio ClassWiz fx-991EX calculator with a slide-on cover.',
                'kw' => 'casio fx-991ex classwiz calculator scientific exam black',
                'private' => 'Small blue dot sticker on the back cover above the battery screw.',
                'date' => $d(3), 'img' => 'sample_calculator.svg', 'status' => 'Reported',
            ],
            [
                'user' => 'nethmi@campus.edu', 'type' => 'Found',
                'title' => 'Casio ClassWiz Calculator fx-991EX',
                'cat' => 'Electronics & Accessories', 'loc' => 'Examination Hall',
                'detail' => 'Found under desk after morning exam',
                'color' => 'Black', 'brand' => 'Casio',
                'desc' => 'Found a black Casio scientific calculator (fx-991EX ClassWiz) under one of the desks in the Exam Hall.',
                'kw' => 'casio fx-991ex classwiz scientific calculator exam black',
                'private' => 'Has a tiny blue circle sticker on the back side near the battery compartment.',
                'date' => $d(2), 'img' => 'sample_calculator.svg', 'status' => 'Reported',
            ],
            // Additional realistic campus items
            [
                'user' => 'nethmi@campus.edu', 'type' => 'Found',
                'title' => 'University Student ID Card Holder',
                'cat' => 'ID Cards & Documents', 'loc' => 'Main Student Canteen',
                'detail' => 'Left on a table near the cash counter',
                'color' => 'Blue', 'brand' => 'Generic',
                'desc' => 'Transparent ID card holder with a dark blue university lanyard found at the Main Student Canteen.',
                'kw' => 'id card student holder lanyard blue canteen',
                'private' => 'Card belongs to a 2023/ICTS batch student. Held safely at Security Office.',
                'date' => $d(2), 'img' => 'sample_idcard.svg', 'status' => 'Reported',
            ],
            [
                'user' => 'kasun.staff@campus.edu', 'type' => 'Lost',
                'title' => 'Blue Insulated Stainless Water Bottle',
                'cat' => 'Bottles & Personal Items', 'loc' => 'Main Lecture Theatre Complex',
                'detail' => 'Lecture Hall LH-03 podium table',
                'color' => 'Blue', 'brand' => 'HydroFlask',
                'desc' => '750ml matte royal blue stainless steel water bottle with a black screw cap.',
                'kw' => 'water bottle flask hydroflask blue stainless lecture hall',
                'private' => 'Slight dent near the bottom rim and a white barcode sticker on the base.',
                'date' => $d(5), 'img' => 'sample_bottle.svg', 'status' => 'Reported',
            ],
            [
                'user' => 'saman.na@campus.edu', 'type' => 'Found',
                'title' => 'Hostel Room Key Bunch (3 Keys)',
                'cat' => 'Keys', 'loc' => 'Main Gate & Security Office',
                'detail' => 'Handed in near main bus bay walkway',
                'color' => 'Silver', 'brand' => 'Yale',
                'desc' => 'Bunch of two silver keys and one brass key on a circular ring with a yellow plastic tag.',
                'kw' => 'keys hostel bunch silver brass yellow tag ring',
                'private' => 'Yellow tag has room number starting with B-2.',
                'date' => $d(1), 'img' => 'sample_keys.svg', 'status' => 'Reported',
            ],
            [
                'user' => 'bandara@campus.edu', 'type' => 'Found',
                'title' => 'Black-Frame Reading Spectacles',
                'cat' => 'Watches & Jewellery', 'loc' => 'Science Faculty Courtyard',
                'detail' => 'Concrete bench near notice board',
                'color' => 'Black', 'brand' => 'Ray-Ban',
                'desc' => 'Round black-frame prescription spectacles left on a courtyard bench without a case.',
                'kw' => 'glasses spectacles black frame round bench reading',
                'private' => 'Gold hinges with subtle serial engraved on inner left arm.',
                'date' => $d(7), 'img' => 'sample_glasses.svg', 'status' => 'Claimed/Returned',
            ],
            [
                'user' => 'kasun.staff@campus.edu', 'type' => 'Lost',
                'title' => 'Blue Samsung Galaxy A54 Smartphone',
                'cat' => 'Mobile Phones', 'loc' => 'Auditorium',
                'detail' => 'Back rows during guest seminar',
                'color' => 'Blue', 'brand' => 'Samsung',
                'desc' => 'Blue Samsung Galaxy smartphone in a clear bumper case. Screen has a small hairline crack at top-right corner.',
                'kw' => 'samsung galaxy a54 phone smartphone blue auditorium',
                'private' => 'Lock screen wallpaper shows a mountain sunrise in Nuwara Eliya. IMEI ends in 7742.',
                'date' => $d(2), 'img' => 'sample_phone.svg', 'status' => 'Reported',
            ],
            [
                'user' => 'nethmi@campus.edu', 'type' => 'Lost',
                'title' => 'Software Engineering Textbook (Green Cover)',
                'cat' => 'Books & Stationery', 'loc' => 'Juice Bar & Cafeteria',
                'detail' => 'Corner booth near power socket',
                'color' => 'Green', 'brand' => 'Pearson',
                'desc' => 'Green hardcover Software Engineering textbook (Ian Sommerville) with sticky tabs along chapter edges.',
                'kw' => 'textbook software engineering sommerville green pearson book',
                'private' => 'Inside front cover has a handwritten diagram and student reg number.',
                'date' => $d(3), 'img' => 'sample_book.svg', 'status' => 'Reported',
            ],
        ];

        $insItem = $pdo->prepare(
            'INSERT INTO items
             (user_id, type, title, category_id, location_id, location_detail, color, brand,
              description, keywords, private_notes, item_date, image_path, status)
             VALUES
             (:uid, :type, :title, :cat, :loc, :detail, :color, :brand,
              :desc, :kw, :priv, :date, :img, :status)'
        );
        $insHist = $pdo->prepare(
            'INSERT INTO item_status_history (item_id, old_status, new_status, changed_by, note)
             VALUES (:iid, NULL, :st, :uid, :note)'
        );

        foreach ($seedItems as $it) {
            $uid = $userMap[$it['user']];
            $insItem->execute([
                ':uid'    => $uid,
                ':type'   => $it['type'],
                ':title'  => $it['title'],
                ':cat'    => $catMap[$it['cat']],
                ':loc'    => $locMap[$it['loc']],
                ':detail' => $it['detail'],
                ':color'  => $it['color'],
                ':brand'  => $it['brand'],
                ':desc'   => $it['desc'],
                ':kw'     => $it['kw'],
                ':priv'   => $it['private'],
                ':date'   => $it['date'],
                ':img'    => $it['img'],
                ':status' => $it['status'],
            ]);
            $newId = (int) $pdo->lastInsertId();
            $insHist->execute([
                ':iid'  => $newId,
                ':st'   => 'Reported',
                ':uid'  => $uid,
                ':note' => 'Initial ' . strtolower($it['type']) . ' item report submitted.',
            ]);
            if ($it['status'] === 'Claimed/Returned') {
                $pdo->prepare(
                    'INSERT INTO item_status_history (item_id, old_status, new_status, changed_by, note)
                     VALUES (:iid, :old, :new, :uid, :note)'
                )->execute([
                    ':iid'  => $newId,
                    ':old'  => 'Reported',
                    ':new'  => 'Claimed/Returned',
                    ':uid'  => $userMap['admin@campus.edu'],
                    ':note' => 'Verified owner collected the spectacles from Security Office.',
                ]);
            }
        }
        $log[] = 'Seeded 12 realistic campus lost & found reports.';

        // Run SmartMatcher automatically across seeded items!
        $matchesSaved = SmartMatcher::rebuildAll(true);
        $log[] = 'Rule-Based Smart Matcher discovered ' . $matchesSaved . ' potential match pair(s) and created user notifications.';

        // Seed 1 pending ownership claim for immediate Admin Review demo
        $walletFoundId = (int) $pdo->query("SELECT id FROM items WHERE title = 'Black Fossil Leather Wallet' LIMIT 1")->fetchColumn();
        if ($walletFoundId > 0) {
            $pdo->prepare(
                "INSERT INTO claims (item_id, claimant_id, verification_details, identifying_marks, serial_or_id_hint, lost_context, status)
                 VALUES (:iid, :cid, :det, :marks, :serial, :ctx, 'Pending')"
            )->execute([
                ':iid'    => $walletFoundId,
                ':cid'    => $userMap['bandara@campus.edu'],
                ':det'    => 'Inside the coin pouch there is a small silver locker key. Behind the card slots is a faded photo strip inside a hidden flap.',
                ':marks'  => 'Slight stitch fray near bottom-right corner and Fossil embossed logo inside.',
                ':serial' => 'Commercial Bank debit card ending 4821',
                ':ctx'    => 'I was revising at the 2nd floor reading hall desk row C around 3:15 PM and left before the library closed.',
            ]);
            $claimId = (int) $pdo->lastInsertId();

            $pdo->prepare("UPDATE items SET status = 'Under Review' WHERE id = :id")->execute([':id' => $walletFoundId]);
            $pdo->prepare(
                "INSERT INTO item_status_history (item_id, old_status, new_status, changed_by, note)
                 VALUES (:iid, 'Matched', 'Under Review', :uid, :note)"
            )->execute([
                ':iid'  => $walletFoundId,
                ':uid'  => $userMap['bandara@campus.edu'],
                ':note' => 'Ownership claim #' . $claimId . ' submitted for administrator verification.',
            ]);

            NotificationService::notifyAdmins(
                'Pending ownership claim #' . $claimId,
                'K.H.M.P.L. Bandara submitted an ownership claim for "Black Fossil Leather Wallet". Review the private details now.',
                'claim',
                'admin/claim_review.php?id=' . $claimId
            );
            $log[] = 'Seeded 1 pending ownership claim ready for Admin verification.';
        }

        // Initial audit log entry
        $pdo->prepare(
            "INSERT INTO audit_logs (actor_id, action, entity_type, entity_id, summary, ip_address)
             VALUES (:actor, 'SYSTEM_INSTALL', 'system', NULL, 'Campus Lost-and-Found database initialized with demo data.', '127.0.0.1')"
        )->execute([':actor' => $userMap['admin@campus.edu']]);
    }

    return $log;
}

if ($isCli || (isset($_POST['action']) && $_POST['action'] === 'install')) {
    try {
        $reset = isset($_POST['reset']) && $_POST['reset'] === '1';
        $messages = runSetup($reset);
        $installed = true;
    } catch (Throwable $e) {
        $errors[] = 'Setup failed: ' . $e->getMessage();
    }
} else {
    $installed = Database::isInstalled();
}

if ($isCli) {
    echo implode("\n", $messages) . ($errors ? "\nERRORS:\n" . implode("\n", $errors) : "\n");
    exit($errors ? 1 : 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup — <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset('css/style.css')) ?>" rel="stylesheet">
</head>
<body class="py-5">
<div class="container" style="max-width: 720px;">
    <div class="clf-card p-4 p-md-5">
        <div class="d-flex align-items-center gap-3 mb-4">
            <span class="clf-brand-mark" style="width:48px;height:48px;font-size:1.4rem;"><i class="bi bi-database-check"></i></span>
            <div>
                <h1 class="h4 fw-bold mb-0"><?= e(APP_NAME) ?> — Installer</h1>
                <div class="text-muted small">One-Click XAMPP Database Setup &amp; Demo Data Seeder</div>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger border-0">
                <h6 class="fw-bold"><i class="bi bi-exclamation-triangle-fill me-1"></i>Could not complete setup</h6>
                <ul class="mb-2 small">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
                <div class="small text-dark">
                    Make sure <strong>MySQL</strong> is running in XAMPP Control Panel and check credentials in <code>config/config.php</code>
                    (current: host <code><?= e(DB_HOST) ?></code>, user <code><?= e(DB_USER) ?></code>, database <code><?= e(DB_NAME) ?></code>).
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($messages)): ?>
            <div class="alert alert-success border-0">
                <h6 class="fw-bold mb-2"><i class="bi bi-check-circle-fill me-1"></i>Setup completed successfully!</h6>
                <ul class="mb-0 small">
                    <?php foreach ($messages as $m): ?>
                        <li><?= e($m) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($installed): ?>
            <div class="p-3 bg-light rounded-3 border mb-4">
                <h6 class="fw-bold mb-2"><i class="bi bi-key me-1 text-primary"></i>Demo Login Accounts (ICT Expo 5.0 Presentation)</h6>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 small align-middle">
                        <thead>
                            <tr><th>Role</th><th>Email</th><th>Password</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><span class="badge bg-dark">Admin</span></td><td><code>admin@campus.edu</code></td><td><code>Admin@123</code></td></tr>
                            <tr><td><span class="badge bg-primary">Student</span></td><td><code>bandara@campus.edu</code></td><td><code>Student@123</code></td></tr>
                            <tr><td><span class="badge bg-primary">Student</span></td><td><code>nethmi@campus.edu</code></td><td><code>Student@123</code></td></tr>
                            <tr><td><span class="badge bg-success">Academic Staff</span></td><td><code>kasun.staff@campus.edu</code></td><td><code>Staff@123</code></td></tr>
                            <tr><td><span class="badge bg-info text-dark">Non-Academic</span></td><td><code>saman.na@campus.edu</code></td><td><code>Staff@123</code></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(url('index.php')) ?>" class="btn btn-primary px-4">
                    <i class="bi bi-house me-1"></i>Open Portal
                </a>
                <a href="<?= e(url('login.php')) ?>" class="btn btn-outline-primary px-4">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Go to Login
                </a>
                <form method="post" class="ms-auto" onsubmit="return confirm('This will DROP and recreate the database with fresh demo data. Continue?');">
                    <input type="hidden" name="action" value="install">
                    <input type="hidden" name="reset" value="1">
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Demo Data
                    </button>
                </form>
            </div>
            <div class="text-muted small mt-3">
                <i class="bi bi-shield-exclamation me-1"></i>Security note: Delete or restrict <code>setup.php</code> before deploying to a live public server.
            </div>
        <?php else: ?>
            <p class="text-muted">
                This installer will automatically create the <code><?= e(DB_NAME) ?></code> MySQL database, set up all 9 normalized tables,
                seed campus categories &amp; locations, create demo accounts with secure PHP bcrypt passwords, add sample lost/found reports,
                and run the Rule-Based Smart Matcher.
            </p>
            <div class="bg-light rounded-3 p-3 border small mb-4">
                <div><strong>DB Host:</strong> <code><?= e(DB_HOST . ':' . DB_PORT) ?></code></div>
                <div><strong>DB Name:</strong> <code><?= e(DB_NAME) ?></code></div>
                <div><strong>DB User:</strong> <code><?= e(DB_USER) ?></code></div>
            </div>
            <form method="post">
                <input type="hidden" name="action" value="install">
                <button type="submit" class="btn btn-primary btn-lg w-100 fw-600">
                    <i class="bi bi-play-circle me-2"></i>Install Database &amp; Seed Demo Data
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
