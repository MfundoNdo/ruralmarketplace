<?php
$storagePath = __DIR__ . '/storage';
if (!is_dir($storagePath)) {
    @mkdir($storagePath, 0775, true);
}

$sessionPath = $storagePath . '/sessions';
if (!is_dir($sessionPath)) {
    @mkdir($sessionPath, 0775, true);
}
if (is_dir($sessionPath) && is_writable($sessionPath)) {
    session_save_path($sessionPath);
}
session_start();

function db(): ?PDO
{
    static $pdo = null;
    static $attempted = false;

    if ($attempted) {
        return $pdo;
    }

    $attempted = true;
    $fileConfig = [];
    $fileConfigPath = __DIR__ . '/db-config.php';
    if (is_file($fileConfigPath)) {
        $loadedConfig = require $fileConfigPath;
        if (is_array($loadedConfig)) {
            $fileConfig = $loadedConfig;
        }
    }

    $host = $fileConfig['DB_HOST'] ?? getenv('DB_HOST') ?: 'localhost';
    $name = $fileConfig['DB_NAME'] ?? getenv('DB_NAME') ?: 'local_clothing_market';
    $user = $fileConfig['DB_USER'] ?? getenv('DB_USER') ?: 'root';
    $pass = $fileConfig['DB_PASS'] ?? getenv('DB_PASS') ?: '';
    $port = (int)($fileConfig['DB_PORT'] ?? getenv('DB_PORT') ?: 3306);
    $connectHost = $host === 'localhost' ? '127.0.0.1' : $host;

    $socket = @fsockopen($connectHost, $port, $errno, $errstr, 0.35);
    if (!$socket) {
        return null;
    }
    fclose($socket);

    try {
        $pdo = new PDO("mysql:host=$connectHost;port=$port;dbname=$name;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 1,
        ]);
    } catch (Throwable $error) {
        $pdo = null;
    }

    return $pdo;
}

function demo_user_store_path(): string
{
    return __DIR__ . '/storage/demo-users.json';
}

function read_demo_user_store(): array
{
    $path = demo_user_store_path();
    if (!is_file($path)) {
        return [];
    }

    $json = file_get_contents($path);
    $users = json_decode($json ?: '[]', true);
    return is_array($users) ? $users : [];
}

function write_demo_user_store(array $users): bool
{
    $dir = dirname(demo_user_store_path());
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    if (!is_dir($dir) || !is_writable($dir)) {
        return false;
    }

    $json = json_encode(array_values($users), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    return file_put_contents(demo_user_store_path(), $json . PHP_EOL, LOCK_EX) !== false;
}

function stored_demo_users(): array
{
    $validRoles = ['buyer', 'seller', 'admin'];
    $validStatuses = ['active', 'suspended', 'deleted'];
    $users = [];

    foreach (read_demo_user_store() as $user) {
        if (!is_array($user) || empty($user['email']) || empty($user['password_hash'])) {
            continue;
        }

        $role = in_array($user['role'] ?? 'seller', $validRoles, true) ? $user['role'] : 'seller';
        $status = in_array($user['status'] ?? 'active', $validStatuses, true) ? $user['status'] : 'active';
        $users[] = [
            'id' => (int)($user['id'] ?? 0),
            'full_name' => (string)($user['full_name'] ?? ''),
            'phone' => (string)($user['phone'] ?? ''),
            'email' => strtolower((string)$user['email']),
            'password_hash' => (string)$user['password_hash'],
            'role' => $role,
            'status' => $status,
            'location' => (string)($user['location'] ?? ''),
            'created_at' => (string)($user['created_at'] ?? date('Y-m-d H:i:s')),
        ];
    }

    return array_values(array_filter($users, fn($user) => $user['id'] > 0));
}

function add_stored_demo_user(array $user): ?int
{
    $users = stored_demo_users();
    $nextId = 20;
    foreach ($users as $storedUser) {
        $nextId = max($nextId, (int)$storedUser['id'] + 1);
    }

    $users[] = [
        'id' => $nextId,
        'full_name' => (string)$user['full_name'],
        'phone' => (string)$user['phone'],
        'email' => strtolower((string)$user['email']),
        'password_hash' => (string)$user['password_hash'],
        'role' => (string)$user['role'],
        'status' => $user['status'] ?? 'active',
        'location' => $user['location'] ?? '',
        'created_at' => $user['created_at'] ?? date('Y-m-d H:i:s'),
    ];

    return write_demo_user_store($users) ? $nextId : null;
}

function update_stored_demo_user(int $userId, array $updates): bool
{
    $users = stored_demo_users();
    $updated = false;

    foreach ($users as &$user) {
        if ((int)$user['id'] !== $userId) {
            continue;
        }

        foreach (['full_name', 'phone', 'email', 'role', 'status', 'location'] as $field) {
            if (array_key_exists($field, $updates)) {
                $user[$field] = $field === 'email' ? strtolower((string)$updates[$field]) : (string)$updates[$field];
            }
        }
        $updated = true;
        break;
    }
    unset($user);

    return $updated && write_demo_user_store($users);
}

function demo_listings(): array
{
    return [
        ['id' => 1, 'user_id' => 2, 'name' => 'Black cotton t-shirt', 'category' => 'T-Shirts', 'size' => 'Medium', 'price' => 65, 'item_condition' => 'Good', 'location' => 'Tembisa', 'contact' => '071 234 1000', 'collection_method' => 'Cash on collection', 'status' => 'approved', 'image_path' => 'assets/img/blacktshirt.jpg', 'alt_text' => 'Black cotton t-shirt'],
        ['id' => 2, 'user_id' => 2, 'name' => 'Blue straight jeans', 'category' => 'Jeans', 'size' => '32', 'price' => 120, 'item_condition' => 'Good', 'location' => 'Rabie Ridge', 'contact' => '078 415 1111', 'collection_method' => 'Meet-up point', 'status' => 'approved', 'image_path' => 'assets/img/bluejeans.jpg', 'alt_text' => 'Blue straight jeans'],
        ['id' => 3, 'user_id' => 2, 'name' => 'White casual sneakers', 'category' => 'Sneakers', 'size' => 'Size 7', 'price' => 180, 'item_condition' => 'Used', 'location' => 'Midrand', 'contact' => '072 444 8181', 'collection_method' => 'Discuss with seller', 'status' => 'approved', 'image_path' => 'assets/img/whitesneakers.jpg', 'alt_text' => 'White casual sneakers'],
        ['id' => 4, 'user_id' => 2, 'name' => 'Forest green hoodie', 'category' => 'Hoodies', 'size' => 'Large', 'price' => 150, 'item_condition' => 'Good', 'location' => 'Soweto', 'contact' => '063 987 6543', 'collection_method' => 'Cash on collection', 'status' => 'approved', 'image_path' => 'assets/img/hoodie.png', 'alt_text' => 'Forest green hoodie'],
        ['id' => 5, 'user_id' => 2, 'name' => 'Maroon casual dress', 'category' => 'Dresses', 'size' => 'Medium', 'price' => 190, 'item_condition' => 'Like new', 'location' => 'Randburg', 'contact' => '082 321 4321', 'collection_method' => 'Local delivery', 'status' => 'approved', 'image_path' => 'assets/img/maroondress.png', 'alt_text' => 'Maroon casual dress'],
        ['id' => 6, 'user_id' => 2, 'name' => 'Navy bomber jacket', 'category' => 'Jackets', 'size' => 'Large', 'price' => 250, 'item_condition' => 'Good', 'location' => 'Centurion', 'contact' => '083 654 7890', 'collection_method' => 'Meet-up point', 'status' => 'approved', 'image_path' => 'assets/img/navybomber.png', 'alt_text' => 'Navy bomber jacket'],
        ['id' => 7, 'user_id' => 2, 'name' => 'Brown casual jacket', 'category' => 'Jackets', 'size' => 'Medium', 'price' => 130, 'item_condition' => 'Good', 'location' => 'Alexandra', 'contact' => '079 800 1000', 'collection_method' => 'Discuss with seller', 'status' => 'pending', 'image_path' => 'assets/img/jacket.svg', 'alt_text' => 'Brown casual jacket'],
    ];
}

function demo_marketplace_items(): array
{
    $items = array_merge(demo_listings(), $_SESSION['demo_pending'] ?? []);
    $statusOverrides = $_SESSION['demo_status'] ?? [];

    $visibleItems = [];
    foreach ($items as $item) {
        $id = (int)($item['id'] ?? 0);
        if (isset($statusOverrides[$id])) {
            if ($statusOverrides[$id] === 'removed') {
                continue;
            }
            $item['status'] = $statusOverrides[$id];
        }
        $visibleItems[] = $item;
    }

    return $visibleItems;
}

function demo_reports(): array
{
    return $_SESSION['demo_reports'] ?? [];
}

function all_categories(): array
{
    return array_values(array_map(
        fn($category) => $category['name'],
        array_filter(demo_category_records(), fn($category) => (bool)$category['is_active'])
    ));
}

function demo_category_records(): array
{
    $baseCategories = [
        ['id' => 1, 'name' => 'T-Shirts', 'description' => 'Casual shirts and t-shirts.', 'is_active' => true],
        ['id' => 2, 'name' => 'Jeans', 'description' => 'Denim jeans and trousers.', 'is_active' => true],
        ['id' => 3, 'name' => 'Sneakers', 'description' => 'Casual sneakers and trainers.', 'is_active' => true],
        ['id' => 4, 'name' => 'Dresses', 'description' => 'Casual and everyday dresses.', 'is_active' => true],
        ['id' => 5, 'name' => 'Hoodies', 'description' => 'Hooded tops and warm casual wear.', 'is_active' => true],
        ['id' => 6, 'name' => 'Jackets', 'description' => 'Warm jackets, coats, and outerwear.', 'is_active' => true],
    ];

    $overrides = $_SESSION['demo_categories'] ?? [];
    foreach ($overrides as $override) {
        $matched = false;
        foreach ($baseCategories as &$category) {
            if ((int)$category['id'] === (int)($override['id'] ?? 0)) {
                $category = array_merge($category, $override);
                $matched = true;
                break;
            }
        }
        unset($category);

        if (!$matched) {
            $baseCategories[] = $override;
        }
    }

    usort($baseCategories, fn($a, $b) => strcasecmp($a['name'], $b['name']));
    return $baseCategories;
}

function category_placeholder_image(string $category): string
{
    $key = strtolower(trim($category));
    $map = [
        't-shirts' => 'assets/img/blacktshirt.jpg',
        'tshirts' => 'assets/img/blacktshirt.jpg',
        'casual wear' => 'assets/img/blacktshirt.jpg',
        'jeans' => 'assets/img/bluejeans.jpg',
        'sneakers' => 'assets/img/whitesneakers.jpg',
        'shoes' => 'assets/img/whitesneakers.jpg',
        'dresses' => 'assets/img/maroondress.png',
        'hoodies' => 'assets/img/hoodie.png',
        'jackets' => 'assets/img/navybomber.png',
        'school uniforms' => 'assets/img/whiteschool shirt.jpg',
        'workwear' => 'assets/img/navybomber.png',
        'baby clothes' => 'assets/img/babybundle.png',
    ];

    return $map[$key] ?? 'assets/img/blacktshirt.jpg';
}

function seeded_listing_photo(array $item): ?string
{
    $seedKey = strtolower(trim((string)($item['seed_key'] ?? '')));
    $seedImages = [
        'seed-black-cotton-tshirt' => 'assets/img/blacktshirt.jpg',
        'seed-blue-straight-jeans' => 'assets/img/bluejeans.jpg',
        'seed-white-casual-sneakers' => 'assets/img/whitesneakers.jpg',
        'seed-forest-green-hoodie' => 'assets/img/hoodie.png',
        'seed-maroon-casual-dress' => 'assets/img/maroondress.png',
        'seed-navy-bomber-jacket' => 'assets/img/navybomber.png',
    ];

    if (isset($seedImages[$seedKey])) {
        return $seedImages[$seedKey];
    }

    $name = strtolower(trim((string)($item['name'] ?? '')));
    $nameImages = [
        'black cotton t-shirt' => 'assets/img/blacktshirt.jpg',
        'blue straight jeans' => 'assets/img/bluejeans.jpg',
        'white casual sneakers' => 'assets/img/whitesneakers.jpg',
        'forest green hoodie' => 'assets/img/hoodie.png',
        'maroon casual dress' => 'assets/img/maroondress.png',
        'navy bomber jacket' => 'assets/img/navybomber.png',
    ];

    return $nameImages[$name] ?? null;
}

function app_url(string $path): string
{
    $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $scriptDirectory = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

    if (basename($scriptDirectory) === 'admin') {
        $scriptDirectory = rtrim(str_replace('\\', '/', dirname($scriptDirectory)), '/');
    }

    return ($scriptDirectory === '' || $scriptDirectory === '.'
        ? ''
        : $scriptDirectory) . '/' . ltrim($path, '/');
}

function listing_image_src(array $item): string
{
    $seededPhoto = seeded_listing_photo($item);
    if ($seededPhoto !== null) {
        return app_url($seededPhoto);
    }

    $path = trim((string)($item['image_path'] ?? ''));
    if ($path !== '' && (str_starts_with($path, 'assets/img/') || str_starts_with($path, 'storage/uploads/listings/'))) {
        return app_url($path);
    }

    return app_url(category_placeholder_image((string)($item['category'] ?? '')));
}

function listing_image_url(array $item): string
{
    $listingId = (int)($item['id'] ?? $item['listing_id'] ?? 0);
    if ($listingId > 0) {
        return app_url('listing-image.php?id=' . $listingId);
    }

    return listing_image_src($item);
}

function listing_image_alt(array $item): string
{
    $alt = trim((string)($item['alt_text'] ?? ''));
    return $alt !== '' ? $alt : (string)($item['name'] ?? 'Listing image');
}

function validate_listing_image_upload(string $field): array
{
    $file = $_FILES[$field] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'has_file' => false];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Image upload failed. Please try another JPG, PNG, WebP, or GIF image.'];
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Image is too large. Choose one image up to 5 MB. The page can automatically resize most phone photos before upload.'];
    }

    $tmpName = (string)($file['tmp_name'] ?? '');
    $mime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($tmpName);
    }

    if ($mime === '' && function_exists('mime_content_type')) {
        $mime = (string)@mime_content_type($tmpName);
    }

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    if (!isset($extensions[$mime])) {
        return ['ok' => false, 'error' => 'Unsupported image type. Upload a JPG, PNG, WebP, or GIF image.'];
    }

    return [
        'ok' => true,
        'has_file' => true,
        'tmp_name' => $tmpName,
        'extension' => $extensions[$mime],
    ];
}

function store_listing_image_upload(array $upload, int $listingId): ?string
{
    if (!($upload['has_file'] ?? false)) {
        return null;
    }

    $uploadDir = __DIR__ . '/storage/uploads/listings';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0775, true);
    }

    if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
        return null;
    }

    $filename = 'listing-' . $listingId . '-' . bin2hex(random_bytes(6)) . '.' . $upload['extension'];
    $target = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($upload['tmp_name'], $target)) {
        return null;
    }

    return 'storage/uploads/listings/' . $filename;
}

function listing_image_file_path(array $item): string
{
    $relativePath = listing_image_src($item);
    $urlPath = (string)(parse_url($relativePath, PHP_URL_PATH) ?? '');
    $appDirectory = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
    if (basename($appDirectory) === 'admin') {
        $appDirectory = str_replace('\\', '/', dirname($appDirectory));
    }
    $appDirectory = rtrim($appDirectory, '/');

    if ($appDirectory !== '' && str_starts_with($urlPath, $appDirectory . '/')) {
        $urlPath = substr($urlPath, strlen($appDirectory) + 1);
    } else {
        $urlPath = ltrim($urlPath, '/');
    }

    $allowedPrefixes = ['assets/img/', 'storage/uploads/listings/'];
    $allowed = false;
    foreach ($allowedPrefixes as $prefix) {
        if (str_starts_with($urlPath, $prefix)) {
            $allowed = true;
            break;
        }
    }

    $candidate = $allowed ? __DIR__ . '/' . $urlPath : '';
    if ($candidate !== '' && is_file($candidate)) {
        return $candidate;
    }

    return __DIR__ . '/' . category_placeholder_image((string)($item['category'] ?? ''));
}

function demo_users(): array
{
    $users = [
        [
            'id' => 1,
            'full_name' => 'Admin User',
            'phone' => '071 000 0000',
            'email' => 'admin@localmarket.test',
            'password_hash' => '$2y$10$g9l29KaU9/HymcwUjdvBGe5NSBsg4FfdF4fL5GI7FFUNvGRSRXUCi',
            'role' => 'admin',
            'status' => 'active',
            'location' => 'Midrand',
            'created_at' => '2026-04-25 09:00:00',
        ],
        [
            'id' => 2,
            'full_name' => 'Seller Account',
            'phone' => '072 000 0000',
            'email' => 'seller@localmarket.test',
            'password_hash' => '$2y$10$g9l29KaU9/HymcwUjdvBGe5NSBsg4FfdF4fL5GI7FFUNvGRSRXUCi',
            'role' => 'seller',
            'status' => 'active',
            'location' => 'Tembisa',
            'created_at' => '2026-04-25 09:05:00',
        ],
        [
            'id' => 3,
            'full_name' => 'Buyer Account',
            'phone' => '073 000 0000',
            'email' => 'buyer@localmarket.test',
            'password_hash' => '$2y$10$g9l29KaU9/HymcwUjdvBGe5NSBsg4FfdF4fL5GI7FFUNvGRSRXUCi',
            'role' => 'buyer',
            'status' => 'active',
            'location' => 'Rabie Ridge',
            'created_at' => '2026-04-25 09:10:00',
        ],
    ];

    $statusOverrides = $_SESSION['demo_user_status'] ?? [];
    $profileOverrides = $_SESSION['demo_profile_overrides'] ?? [];
    $allUsers = array_merge($users, stored_demo_users(), $_SESSION['demo_users'] ?? []);

    foreach ($allUsers as &$user) {
        $id = (int)($user['id'] ?? 0);
        if (isset($profileOverrides[$id]) && is_array($profileOverrides[$id])) {
            $user = array_merge($user, $profileOverrides[$id]);
        }
        $user['status'] = $statusOverrides[$id] ?? ($user['status'] ?? 'active');
        $user['created_at'] = $user['created_at'] ?? date('Y-m-d H:i:s');
    }
    unset($user);

    return $allUsers;
}

function current_user(?PDO $pdo = null): ?array
{
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        return null;
    }

    if ($pdo) {
        $stmt = $pdo->prepare('SELECT id, full_name, phone, email, role, status, location FROM users WHERE id = ?');
        $stmt->execute([(int)$userId]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    foreach (demo_users() as $user) {
        if ((int)$user['id'] === (int)$userId) {
            unset($user['password_hash']);
            return $user;
        }
    }

    return null;
}

function user_is_admin(?array $user): bool
{
    return ($user['role'] ?? '') === 'admin';
}

function require_login(?PDO $pdo = null, string $loginPath = 'auth.php'): array
{
    $user = current_user($pdo);
    if ($user && ($user['status'] ?? 'active') === 'active') {
        return $user;
    }

    if ($user && ($user['status'] ?? 'active') !== 'active') {
        unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_role']);
    }

    $next = $_SERVER['REQUEST_URI'] ?? 'index.php';
    $separator = str_contains($loginPath, '?') ? '&' : '?';
    header('Location: ' . $loginPath . $separator . 'mode=login&next=' . rawurlencode($next));
    exit;
}

function auth_next_target(string $fallback = 'index.php'): string
{
    $next = $_POST['next'] ?? $_GET['next'] ?? '';
    if (!is_string($next) || $next === '') {
        return $fallback;
    }

    if (str_starts_with($next, '/') && !str_starts_with($next, '//')) {
        return $next;
    }

    if (preg_match('/^[A-Za-z0-9_\-\/.?#=&%]+$/', $next) === 1) {
        return $next;
    }

    return $fallback;
}

function password_matches(string $password, string $hash): bool
{
    $legacyDemoHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    return password_verify($password, $hash) || ($password === 'password' && hash_equals($legacyDemoHash, $hash));
}

function log_admin_action(?PDO $pdo, array $admin, string $actionType, array $context = []): void
{
    $notes = substr(trim((string)($context['notes'] ?? '')), 0, 255);

    if ($pdo) {
        $stmt = $pdo->prepare('
            INSERT INTO admin_actions (admin_user_id, listing_id, target_user_id, report_id, action_type, notes)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $values = [
            (int)($admin['id'] ?? 0) ?: null,
            isset($context['listing_id']) ? (int)$context['listing_id'] : null,
            isset($context['target_user_id']) ? (int)$context['target_user_id'] : null,
            isset($context['report_id']) ? (int)$context['report_id'] : null,
            $actionType,
            $notes !== '' ? $notes : null,
        ];

        try {
            $stmt->execute($values);
        } catch (Throwable $error) {
            if ($actionType !== 'manage_role') {
                throw $error;
            }

            $values[4] = 'manage_category';
            $values[5] = trim('Role updated. ' . ($values[5] ?? ''));
            $stmt->execute($values);
        }
        return;
    }

    $_SESSION['demo_admin_actions'][] = [
        'id' => count($_SESSION['demo_admin_actions'] ?? []) + 1,
        'admin_user_id' => (int)($admin['id'] ?? 0),
        'admin_name' => $admin['full_name'] ?? 'Admin',
        'listing_id' => $context['listing_id'] ?? null,
        'listing_name' => $context['listing_name'] ?? null,
        'target_user_id' => $context['target_user_id'] ?? null,
        'target_user_name' => $context['target_user_name'] ?? null,
        'report_id' => $context['report_id'] ?? null,
        'action_type' => $actionType,
        'notes' => $notes,
        'created_at' => date('Y-m-d H:i:s'),
    ];
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
