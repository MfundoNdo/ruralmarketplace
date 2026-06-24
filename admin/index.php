<?php
require __DIR__ . '/../config.php';

$pdo = db();
$currentUser = require_login($pdo, '../auth.php');
$isAdmin = user_is_admin($currentUser);
$message = '';

function admin_action_label(string $actionType): string
{
    return [
        'approve_listing' => 'Approved listing',
        'remove_listing' => 'Removed listing',
        'review_report' => 'Reviewed report',
        'suspend_user' => 'Suspended user',
        'restore_user' => 'Restored user',
        'delete_user' => 'Deleted user',
        'manage_role' => 'Updated role',
        'manage_category' => 'Managed category',
    ][$actionType] ?? ucwords(str_replace('_', ' ', $actionType));
}

function admin_short_date(?string $value): string
{
    if (!$value) {
        return 'Unknown date';
    }

    $timestamp = strtotime($value);
    return $timestamp ? date('d M Y, H:i', $timestamp) : $value;
}

function admin_role_label(string $role): string
{
    return [
        'admin' => 'Admin',
        'seller' => 'Seller',
        'buyer' => 'Buyer',
    ][$role] ?? ucfirst($role);
}

$adminViews = ['dashboard', 'products', 'users', 'roles', 'categories'];
$requestedView = $_GET['view'] ?? 'dashboard';
$activeView = in_array($requestedView, $adminViews, true) ? $requestedView : 'dashboard';

if (!$isAdmin) {
    http_response_code(403);
}

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $listingId = (int)($_POST['id'] ?? 0);
    $targetUserId = (int)($_POST['target_user_id'] ?? 0);

    if (in_array($action, ['approve', 'remove', 'clear_report', 'remove_reported'], true)) {
        $activeView = 'products';
    } elseif (in_array($action, ['suspend_user', 'restore_user'], true)) {
        $activeView = 'users';
    } elseif (in_array($action, ['create_category', 'toggle_category'], true)) {
        $activeView = 'categories';
    }

    if ($action === 'create_category') {
        $categoryName = substr(trim((string)($_POST['category_name'] ?? '')), 0, 60);
        $categoryDescription = substr(trim((string)($_POST['category_description'] ?? '')), 0, 180);

        if ($categoryName === '') {
            $message = 'Enter a category name.';
        } elseif ($pdo) {
            $existing = $pdo->prepare('SELECT id FROM categories WHERE name = ? LIMIT 1');
            $existing->execute([$categoryName]);
            $categoryId = $existing->fetchColumn();

            if ($categoryId) {
                $stmt = $pdo->prepare('UPDATE categories SET description = ?, is_active = 1 WHERE id = ?');
                $stmt->execute([$categoryDescription ?: null, (int)$categoryId]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
                $stmt->execute([$categoryName, $categoryDescription ?: null]);
                $categoryId = (int)$pdo->lastInsertId();
            }

            log_admin_action($pdo, $currentUser, 'manage_category', [
                'notes' => 'Created or reactivated category: ' . $categoryName,
            ]);
            $message = 'Category saved.';
        } else {
            $categories = demo_category_records();
            $categoryId = null;
            foreach ($categories as $category) {
                if (strcasecmp($category['name'], $categoryName) === 0) {
                    $categoryId = (int)$category['id'];
                    break;
                }
            }

            if (!$categoryId) {
                $categoryId = max(array_map(fn($category) => (int)$category['id'], $categories)) + 1;
            }

            $_SESSION['demo_categories'][$categoryId] = [
                'id' => $categoryId,
                'name' => $categoryName,
                'description' => $categoryDescription,
                'is_active' => true,
            ];
            log_admin_action(null, $currentUser, 'manage_category', [
                'notes' => 'Created or reactivated category: ' . $categoryName,
            ]);
            $message = 'Category saved.';
        }
    }

    if ($action === 'toggle_category') {
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $isActive = (int)($_POST['is_active'] ?? 0) === 1;

        if ($categoryId <= 0) {
            $message = 'Choose a valid category.';
        } elseif ($pdo) {
            $stmt = $pdo->prepare('UPDATE categories SET is_active = ? WHERE id = ?');
            $stmt->execute([$isActive ? 1 : 0, $categoryId]);

            log_admin_action($pdo, $currentUser, 'manage_category', [
                'notes' => ($isActive ? 'Activated' : 'Hidden') . ' category ID ' . $categoryId,
            ]);
            $message = $isActive ? 'Category activated.' : 'Category hidden from new listings.';
        } else {
            foreach (demo_category_records() as $category) {
                if ((int)$category['id'] === $categoryId) {
                    $_SESSION['demo_categories'][$categoryId] = [
                        'id' => $categoryId,
                        'name' => $category['name'],
                        'description' => $category['description'],
                        'is_active' => $isActive,
                    ];
                    log_admin_action(null, $currentUser, 'manage_category', [
                        'notes' => ($isActive ? 'Activated' : 'Hidden') . ' category: ' . $category['name'],
                    ]);
                    $message = $isActive ? 'Category activated.' : 'Category hidden from new listings.';
                    break;
                }
            }
        }
    }

    if ($pdo && $listingId > 0 && in_array($action, ['approve', 'remove'], true)) {
        if ($action === 'approve') {
            $stmt = $pdo->prepare('UPDATE listings SET status = "approved", approved_by_user_id = ?, approved_at = CURRENT_TIMESTAMP WHERE id = ?');
            $stmt->execute([$currentUser['id'] ?? null, $listingId]);
            log_admin_action($pdo, $currentUser, 'approve_listing', [
                'listing_id' => $listingId,
                'notes' => 'Listing approved from admin dashboard.',
            ]);
        } else {
            $stmt = $pdo->prepare('UPDATE listings SET status = "removed", removed_reason = "Removed by admin moderation" WHERE id = ?');
            $stmt->execute([$listingId]);
            log_admin_action($pdo, $currentUser, 'remove_listing', [
                'listing_id' => $listingId,
                'notes' => 'Listing removed from admin dashboard.',
            ]);
        }
        $message = $action === 'approve' ? 'Listing approved.' : 'Listing removed.';
    }

    if ($pdo && $action === 'clear_report') {
        $reportId = (int)($_POST['report_id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE reports SET status = "reviewed", reviewed_by_user_id = ?, reviewed_at = CURRENT_TIMESTAMP WHERE id = ?');
        $stmt->execute([$currentUser['id'] ?? null, $reportId]);
        log_admin_action($pdo, $currentUser, 'review_report', [
            'report_id' => $reportId,
            'notes' => 'Report marked as reviewed.',
        ]);
        $message = 'Report marked as reviewed.';
    }

    if ($pdo && $action === 'remove_reported') {
        $reportId = (int)($_POST['report_id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE listings SET status = "removed", removed_reason = "Removed after buyer report" WHERE id = ?');
        $stmt->execute([$listingId]);
        $report = $pdo->prepare('UPDATE reports SET status = "action_taken", reviewed_by_user_id = ?, reviewed_at = CURRENT_TIMESTAMP WHERE id = ?');
        $report->execute([$currentUser['id'] ?? null, $reportId]);
        log_admin_action($pdo, $currentUser, 'remove_listing', [
            'listing_id' => $listingId,
            'report_id' => $reportId,
            'notes' => 'Reported listing removed.',
        ]);
        $message = 'Reported listing removed.';
    }

    if ($pdo && in_array($action, ['suspend_user', 'restore_user'], true) && $targetUserId > 0) {
        $stmt = $pdo->prepare('SELECT id, full_name, role, status FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$targetUserId]);
        $targetUser = $stmt->fetch();

        if (!$targetUser) {
            $message = 'User account not found.';
        } elseif ((int)$targetUser['id'] === (int)$currentUser['id'] || $targetUser['role'] === 'admin') {
            $message = 'Admin accounts are protected from suspension here.';
        } else {
            $newStatus = $action === 'suspend_user' ? 'suspended' : 'active';
            $update = $pdo->prepare('UPDATE users SET status = ? WHERE id = ? AND role <> "admin"');
            $update->execute([$newStatus, $targetUserId]);
            log_admin_action($pdo, $currentUser, $action, [
                'target_user_id' => $targetUserId,
                'notes' => ($action === 'suspend_user' ? 'Suspended ' : 'Restored ') . $targetUser['full_name'] . '.',
            ]);
            $message = $action === 'suspend_user' ? 'User suspended.' : 'User restored.';
        }
    }

    if ($pdo && $action === 'update_role' && $targetUserId > 0) {
        $newRole = $_POST['role'] ?? '';
        $activeView = 'roles';

        if (!in_array($newRole, ['buyer', 'seller', 'admin'], true)) {
            $message = 'Choose a valid role.';
        } elseif ((int)$targetUserId === (int)$currentUser['id']) {
            $message = 'You cannot change your own admin role while logged in.';
        } else {
            $stmt = $pdo->prepare('SELECT id, full_name, role FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$targetUserId]);
            $targetUser = $stmt->fetch();

            if (!$targetUser) {
                $message = 'User account not found.';
            } else {
                $update = $pdo->prepare('
                    UPDATE users
                    SET role = ?, role_id = (SELECT id FROM roles WHERE name = ? LIMIT 1)
                    WHERE id = ?
                ');
                $update->execute([$newRole, $newRole, $targetUserId]);
                log_admin_action($pdo, $currentUser, 'manage_role', [
                    'target_user_id' => $targetUserId,
                    'notes' => 'Changed ' . $targetUser['full_name'] . ' from ' . $targetUser['role'] . ' to ' . $newRole . '.',
                ]);
                $message = 'Role updated.';
            }
        }
    }

    if (!$pdo && $listingId > 0 && in_array($action, ['approve', 'remove'], true)) {
        $listingName = '';
        foreach (demo_marketplace_items() as $item) {
            if ((int)($item['id'] ?? 0) === $listingId) {
                $listingName = $item['name'] ?? '';
                break;
            }
        }

        if ($action === 'approve') {
            $_SESSION['demo_status'][$listingId] = 'approved';
            log_admin_action(null, $currentUser, 'approve_listing', [
                'listing_id' => $listingId,
                'listing_name' => $listingName,
                'notes' => 'Listing approved from admin dashboard.',
            ]);
            $message = 'Listing approved.';
        } else {
            $_SESSION['demo_status'][$listingId] = 'removed';
            unset($_SESSION['demo_reports'][$listingId]);
            log_admin_action(null, $currentUser, 'remove_listing', [
                'listing_id' => $listingId,
                'listing_name' => $listingName,
                'notes' => 'Listing removed from admin dashboard.',
            ]);
            $message = 'Listing removed.';
        }
    }

    if (!$pdo && $action === 'clear_report') {
        $reportId = (int)($_POST['report_id'] ?? 0);
        unset($_SESSION['demo_reports'][$reportId]);
        log_admin_action(null, $currentUser, 'review_report', [
            'report_id' => $reportId,
            'notes' => 'Report marked as reviewed.',
        ]);
        $message = 'Report marked as reviewed.';
    }

    if (!$pdo && $action === 'remove_reported') {
        $reportId = (int)($_POST['report_id'] ?? 0);
        $_SESSION['demo_status'][$listingId] = 'removed';
        unset($_SESSION['demo_reports'][$listingId]);
        log_admin_action(null, $currentUser, 'remove_listing', [
            'listing_id' => $listingId,
            'report_id' => $reportId,
            'notes' => 'Reported listing removed.',
        ]);
        $message = 'Reported listing removed.';
    }

    if (!$pdo && in_array($action, ['suspend_user', 'restore_user'], true) && $targetUserId > 0) {
        $targetUser = null;
        foreach (demo_users() as $demoUser) {
            if ((int)$demoUser['id'] === $targetUserId) {
                $targetUser = $demoUser;
                break;
            }
        }

        if (!$targetUser) {
            $message = 'User account not found.';
        } elseif ((int)$targetUser['id'] === (int)$currentUser['id'] || $targetUser['role'] === 'admin') {
            $message = 'Admin accounts are protected from suspension here.';
        } else {
            $newStatus = $action === 'suspend_user' ? 'suspended' : 'active';
            if (!update_stored_demo_user($targetUserId, ['status' => $newStatus])) {
                $_SESSION['demo_user_status'][$targetUserId] = $newStatus;
            }
            log_admin_action(null, $currentUser, $action, [
                'target_user_id' => $targetUserId,
                'target_user_name' => $targetUser['full_name'],
                'notes' => ($action === 'suspend_user' ? 'Suspended ' : 'Restored ') . $targetUser['full_name'] . '.',
            ]);
            $message = $action === 'suspend_user' ? 'User suspended.' : 'User restored.';
        }
    }

    if (!$pdo && $action === 'update_role' && $targetUserId > 0) {
        $newRole = $_POST['role'] ?? '';
        $activeView = 'roles';
        $targetUser = null;

        foreach (demo_users() as $demoUser) {
            if ((int)$demoUser['id'] === $targetUserId) {
                $targetUser = $demoUser;
                break;
            }
        }

        if (!in_array($newRole, ['buyer', 'seller', 'admin'], true)) {
            $message = 'Choose a valid role.';
        } elseif (!$targetUser) {
            $message = 'User account not found.';
        } elseif ((int)$targetUser['id'] === (int)$currentUser['id']) {
            $message = 'You cannot change your own admin role while logged in.';
        } else {
            if (!update_stored_demo_user($targetUserId, ['role' => $newRole])) {
                $_SESSION['demo_profile_overrides'][$targetUserId]['role'] = $newRole;
            }
            log_admin_action(null, $currentUser, 'manage_role', [
                'target_user_id' => $targetUserId,
                'target_user_name' => $targetUser['full_name'],
                'notes' => 'Changed ' . $targetUser['full_name'] . ' from ' . $targetUser['role'] . ' to ' . $newRole . '.',
            ]);
            $message = 'Role updated.';
        }
    }
}

if (!$isAdmin) {
    $approvedCount = 0;
    $pendingCount = 0;
    $productCount = 0;
    $activeCategoryCount = 0;
    $activeUserCount = 0;
    $suspendedUserCount = 0;
    $pending = [];
    $reports = [];
    $allListings = [];
    $categories = [];
    $recentUsers = [];
    $roleSummaries = [];
    $recentActions = [];
} elseif ($pdo) {
    $approvedCount = (int)$pdo->query('SELECT COUNT(*) FROM listings WHERE status = "approved"')->fetchColumn();
    $pendingCount = (int)$pdo->query('SELECT COUNT(*) FROM listings WHERE status = "pending"')->fetchColumn();
    $productCount = (int)$pdo->query('SELECT COUNT(*) FROM listings')->fetchColumn();
    $activeCategoryCount = (int)$pdo->query('SELECT COUNT(*) FROM categories WHERE is_active = 1')->fetchColumn();
    $activeUserCount = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE status = "active"')->fetchColumn();
    $suspendedUserCount = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE status = "suspended"')->fetchColumn();
    $pending = $pdo->query('
        SELECT listings.*,
          (SELECT image_path FROM listing_images WHERE listing_id = listings.id ORDER BY is_primary DESC, sort_order ASC, id ASC LIMIT 1) AS image_path,
          (SELECT alt_text FROM listing_images WHERE listing_id = listings.id ORDER BY is_primary DESC, sort_order ASC, id ASC LIMIT 1) AS alt_text
        FROM listings
        WHERE status = "pending"
        ORDER BY created_at DESC
    ')->fetchAll();
    $reports = $pdo->query('
        SELECT reports.id AS report_id, reports.reason, reports.created_at AS reported_at, listings.*,
          (SELECT image_path FROM listing_images WHERE listing_id = listings.id ORDER BY is_primary DESC, sort_order ASC, id ASC LIMIT 1) AS image_path,
          (SELECT alt_text FROM listing_images WHERE listing_id = listings.id ORDER BY is_primary DESC, sort_order ASC, id ASC LIMIT 1) AS alt_text
        FROM reports
        INNER JOIN listings ON reports.listing_id = listings.id
        WHERE reports.status = "open"
        ORDER BY reports.created_at DESC
    ')->fetchAll();
    $allListings = $pdo->query('
        SELECT listings.*, users.full_name AS seller_name,
          (SELECT image_path FROM listing_images WHERE listing_id = listings.id ORDER BY is_primary DESC, sort_order ASC, id ASC LIMIT 1) AS image_path,
          (SELECT alt_text FROM listing_images WHERE listing_id = listings.id ORDER BY is_primary DESC, sort_order ASC, id ASC LIMIT 1) AS alt_text
        FROM listings
        LEFT JOIN users ON users.id = listings.user_id
        ORDER BY listings.created_at DESC, listings.id DESC
        LIMIT 24
    ')->fetchAll();
    $categories = $pdo->query('SELECT id, name, description, is_active FROM categories ORDER BY is_active DESC, name ASC')->fetchAll();
    $recentUsers = $pdo->query('
        SELECT users.id, users.full_name, users.phone, users.email, users.role, users.status, users.created_at,
          COUNT(listings.id) AS listings_count
        FROM users
        LEFT JOIN listings ON listings.user_id = users.id
        GROUP BY users.id, users.full_name, users.phone, users.email, users.role, users.status, users.created_at
        ORDER BY users.created_at DESC
        LIMIT 24
    ')->fetchAll();
    $roleSummaries = $pdo->query('
        SELECT role, COUNT(*) AS user_count
        FROM users
        GROUP BY role
        ORDER BY FIELD(role, "admin", "seller", "buyer")
    ')->fetchAll();
    $recentActions = $pdo->query('
        SELECT admin_actions.*, admins.full_name AS admin_name, targets.full_name AS target_user_name, listings.name AS listing_name
        FROM admin_actions
        LEFT JOIN users admins ON admins.id = admin_actions.admin_user_id
        LEFT JOIN users targets ON targets.id = admin_actions.target_user_id
        LEFT JOIN listings ON listings.id = admin_actions.listing_id
        ORDER BY admin_actions.created_at DESC
        LIMIT 8
    ')->fetchAll();
} else {
    $demo = demo_marketplace_items();
    $approvedCount = count(array_filter($demo, fn($item) => $item['status'] === 'approved'));
    $pendingCount = count(array_filter($demo, fn($item) => $item['status'] === 'pending'));
    $productCount = count($demo);
    $demoUsers = demo_users();
    $activeUserCount = count(array_filter($demoUsers, fn($user) => ($user['status'] ?? 'active') === 'active'));
    $suspendedUserCount = count(array_filter($demoUsers, fn($user) => ($user['status'] ?? 'active') === 'suspended'));
    $pending = array_values(array_filter($demo, fn($item) => $item['status'] === 'pending'));
    $reports = array_values(demo_reports());
    $userNameById = [];
    foreach ($demoUsers as $demoUser) {
        $userNameById[(int)$demoUser['id']] = $demoUser['full_name'];
    }
    $allListings = array_map(function ($item) use ($userNameById) {
        $item['seller_name'] = $userNameById[(int)($item['user_id'] ?? 0)] ?? 'Demo seller';
        $item['created_at'] = $item['created_at'] ?? '2026-04-25 09:00:00';
        return $item;
    }, $demo);
    $categories = demo_category_records();
    $activeCategoryCount = count(array_filter($categories, fn($category) => (bool)$category['is_active']));
    usort($demoUsers, fn($a, $b) => strcmp($b['created_at'] ?? '', $a['created_at'] ?? ''));
    $recentUsers = array_slice(array_map(function ($user) use ($demo) {
        $user['listings_count'] = count(array_filter($demo, fn($item) => (int)($item['user_id'] ?? 0) === (int)$user['id']));
        return $user;
    }, $demoUsers), 0, 24);
    $roleSummaries = [];
    foreach (['admin', 'seller', 'buyer'] as $role) {
        $roleSummaries[] = [
            'role' => $role,
            'user_count' => count(array_filter($demoUsers, fn($user) => ($user['role'] ?? '') === $role)),
        ];
    }
    $recentActions = array_reverse($_SESSION['demo_admin_actions'] ?? []);
    $recentActions = array_slice($recentActions, 0, 8);
}

$reportedCount = count($reports);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Dashboard | Local Casual Market</title>
  <link rel="stylesheet" href="../assets/styles.css">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="../index.php">Local Casual Market</a>
    <nav class="nav" aria-label="Admin navigation">
      <a class="nav-link" href="../index.php">Marketplace</a>
      <a class="nav-link" href="../profile.php">Profile</a>
      <a class="nav-link" href="../logout.php">Logout</a>
    </nav>
  </header>

  <main>
    <?php if ($message): ?>
      <div class="section notice"><?= h($message) ?></div>
    <?php endif; ?>

    <?php if (!$isAdmin): ?>
      <section class="section admin-login">
        <div class="sell-copy">
          <p class="eyebrow">Admin view</p>
          <h1>Admin Dashboard</h1>
          <p class="lede">Only administrator accounts can review pending listings and reported items.</p>
        </div>
        <div class="form-panel admin-login-form">
          <p class="message">You are logged in as <?= h($currentUser['full_name']) ?> with the <?= h($currentUser['role']) ?> role.</p>
          <a class="button primary" href="../index.php">Back to marketplace</a>
        </div>
      </section>
    <?php else: ?>
      <section class="section admin-section">
        <div class="admin-hero">
          <div>
            <p class="eyebrow">Admin console</p>
            <h1>Admin Dashboard</h1>
            <p class="body-copy">Approve products, review reports, manage accounts, assign roles, and keep categories tidy.</p>
          </div>
          <div class="stats-grid admin-stats" aria-label="Admin summary">
            <div class="stat-card"><span><?= $productCount ?></span><p>Products</p></div>
            <div class="stat-card"><span><?= $pendingCount ?></span><p>Pending</p></div>
            <div class="stat-card"><span><?= $reportedCount ?></span><p>Reports</p></div>
            <div class="stat-card"><span><?= $activeUserCount ?></span><p>Active users</p></div>
            <div class="stat-card"><span><?= $suspendedUserCount ?></span><p>Suspended</p></div>
            <div class="stat-card"><span><?= $activeCategoryCount ?></span><p>Categories</p></div>
          </div>
        </div>

        <nav class="admin-tabs" aria-label="Admin pages">
          <a class="<?= $activeView === 'dashboard' ? 'active' : '' ?>" href="index.php?view=dashboard">Dashboard</a>
          <a class="<?= $activeView === 'products' ? 'active' : '' ?>" href="index.php?view=products">Manage products</a>
          <a class="<?= $activeView === 'users' ? 'active' : '' ?>" href="index.php?view=users">Manage users</a>
          <a class="<?= $activeView === 'roles' ? 'active' : '' ?>" href="index.php?view=roles">Manage roles</a>
          <a class="<?= $activeView === 'categories' ? 'active' : '' ?>" href="index.php?view=categories">Categories</a>
        </nav>

        <?php if ($activeView === 'dashboard'): ?>
          <div class="admin-grid moderation-grid">
            <div class="admin-main">
              <div class="admin-block">
                <h3 class="subhead">Needs attention</h3>
                <p class="body-copy compact-copy">The fastest path through today&apos;s moderation queue.</p>
                <div class="admin-list">
                  <a class="admin-task" href="index.php?view=products#pending-listings"><strong><?= $pendingCount ?></strong><span>Pending product approvals</span></a>
                  <a class="admin-task" href="index.php?view=products#reported-listings"><strong><?= $reportedCount ?></strong><span>Open buyer reports</span></a>
                  <a class="admin-task" href="index.php?view=users"><strong><?= $suspendedUserCount ?></strong><span>Suspended user accounts</span></a>
                </div>
              </div>

              <div class="admin-block">
                <h3 class="subhead">Recent products</h3>
                <div class="admin-list">
                  <?php foreach (array_slice($allListings, 0, 5) as $item): ?>
                    <div class="admin-row">
                      <a class="admin-thumb" href="<?= h(listing_image_url($item)) ?>" target="_blank" rel="noopener" aria-label="Open photo for <?= h($item['name']) ?>"><img src="<?= h(listing_image_url($item)) ?>" alt="<?= h(listing_image_alt($item)) ?>"></a>
                      <div class="admin-details">
                        <strong><?= h($item['name']) ?></strong>
                        <div class="contact"><?= h($item['category']) ?> | <?= h($item['size']) ?> | R<?= h((string)(int)$item['price']) ?> | <?= h($item['seller_name'] ?? 'Seller') ?></div>
                      </div>
                      <span class="status-pill <?= ($item['status'] ?? '') === 'approved' ? 'active' : 'inactive' ?>"><?= h(ucfirst($item['status'] ?? 'pending')) ?></span>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>

            <div class="admin-side">
              <div class="admin-block">
                <h3 class="subhead">Admin actions</h3>
                <div class="admin-list action-log">
                  <?php if (!$recentActions): ?>
                    <div class="empty-state"><div><strong>No actions logged yet</strong><p>Approvals, reports, and user moderation will appear here.</p></div></div>
                  <?php endif; ?>
                  <?php foreach ($recentActions as $entry): ?>
                    <?php $adminName = $entry['admin_name'] ?? 'Admin'; ?>
                    <div class="action-log-row">
                      <strong><?= h(admin_action_label($entry['action_type'] ?? '')) ?></strong>
                      <div class="contact"><?= h($entry['notes'] ?? 'No notes saved.') ?></div>
                      <div class="contact">By <?= h($adminName) ?> | <?= h(admin_short_date($entry['created_at'] ?? null)) ?></div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($activeView === 'products'): ?>
          <div class="admin-block" id="pending-listings">
            <h3 class="subhead">Pending listings</h3>
            <p class="body-copy compact-copy">Approve good submissions or remove products that should not go live.</p>
            <div class="admin-list">
              <?php if (!$pending): ?>
                <div class="empty-state"><div><strong>No pending listings</strong><p>New seller submissions will appear here.</p></div></div>
              <?php endif; ?>
              <?php foreach ($pending as $item): ?>
                <div class="admin-row">
                  <a class="admin-thumb" href="<?= h(listing_image_url($item)) ?>" target="_blank" rel="noopener" aria-label="Open photo for <?= h($item['name']) ?>"><img src="<?= h(listing_image_url($item)) ?>" alt="<?= h(listing_image_alt($item)) ?>"></a>
                  <div class="admin-details">
                    <strong><?= h($item['name']) ?></strong>
                    <div class="contact"><?= h($item['category']) ?> | <?= h($item['size']) ?> | R<?= h((string)(int)$item['price']) ?> | <?= h($item['location']) ?></div>
                    <div class="contact">Contact: <?= h($item['contact']) ?></div>
                  </div>
                  <form method="post" class="admin-actions">
                    <input type="hidden" name="id" value="<?= h((string)$item['id']) ?>">
                    <button class="button small approve" name="action" value="approve" type="submit">Approve</button>
                    <button class="button small remove" name="action" value="remove" type="submit">Remove</button>
                  </form>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="admin-block" id="reported-listings">
            <h3 class="subhead">Reported listings</h3>
            <p class="body-copy compact-copy">Clear reports when no action is needed, or remove the reported product.</p>
            <div class="admin-list">
              <?php if (!$reports): ?>
                <div class="empty-state"><div><strong>No reported listings</strong><p>There are no reported listings at the moment.</p></div></div>
              <?php endif; ?>
              <?php foreach ($reports as $report): ?>
                <div class="admin-row">
                  <a class="admin-thumb" href="<?= h(listing_image_url($report)) ?>" target="_blank" rel="noopener" aria-label="Open reported listing photo"><img src="<?= h(listing_image_url($report)) ?>" alt="<?= h(listing_image_alt($report)) ?>"></a>
                  <div class="admin-details">
                    <strong><?= h($report['name'] ?? $report['listing_name']) ?></strong>
                    <div class="contact"><?= h($report['reason']) ?></div>
                    <div class="contact"><?= h($report['category'] ?? 'Listing') ?> | R<?= h((string)(int)($report['price'] ?? 0)) ?> | <?= h($report['location'] ?? 'Unknown location') ?></div>
                  </div>
                  <form method="post" class="admin-actions">
                    <input type="hidden" name="id" value="<?= h((string)($report['id'] ?? $report['listing_id'])) ?>">
                    <input type="hidden" name="report_id" value="<?= h((string)($report['report_id'] ?? $report['id'])) ?>">
                    <button class="button small" name="action" value="clear_report" type="submit">Mark reviewed</button>
                    <button class="button small remove" name="action" value="remove_reported" type="submit">Remove listing</button>
                  </form>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="admin-block">
            <h3 class="subhead">All products</h3>
            <div class="admin-list">
              <?php foreach ($allListings as $item): ?>
                <div class="admin-row">
                  <a class="admin-thumb" href="<?= h(listing_image_url($item)) ?>" target="_blank" rel="noopener" aria-label="Open photo for <?= h($item['name']) ?>"><img src="<?= h(listing_image_url($item)) ?>" alt="<?= h(listing_image_alt($item)) ?>"></a>
                  <div class="admin-details">
                    <strong><?= h($item['name']) ?></strong>
                    <div class="contact"><?= h($item['category']) ?> | <?= h($item['size']) ?> | R<?= h((string)(int)$item['price']) ?> | <?= h($item['seller_name'] ?? 'Seller') ?></div>
                    <div class="contact"><?= h($item['location']) ?> | Added <?= h(admin_short_date($item['created_at'] ?? null)) ?></div>
                  </div>
                  <span class="status-pill <?= ($item['status'] ?? '') === 'approved' ? 'active' : 'inactive' ?>"><?= h(ucfirst($item['status'] ?? 'pending')) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($activeView === 'users'): ?>
          <div class="admin-block">
            <h3 class="subhead">Manage users</h3>
            <p class="body-copy compact-copy">Suspend problematic accounts and restore access when a user is cleared.</p>
            <div class="admin-list">
              <?php if (!$recentUsers): ?>
                <div class="empty-state"><div><strong>No users found</strong><p>Registered accounts will appear here.</p></div></div>
              <?php endif; ?>
              <?php foreach ($recentUsers as $user): ?>
                <?php
                  $userStatus = $user['status'] ?? 'active';
                  $isProtectedUser = (int)$user['id'] === (int)$currentUser['id'] || ($user['role'] ?? '') === 'admin';
                ?>
                <div class="user-row moderation-row">
                  <div class="admin-details">
                    <strong><?= h($user['full_name']) ?></strong>
                    <div class="contact"><?= h(admin_role_label($user['role'] ?? '')) ?> | <?= h($user['email']) ?> | Joined <?= h(admin_short_date($user['created_at'] ?? null)) ?></div>
                    <div class="contact"><?= h($user['phone']) ?> | <?= h((string)(int)($user['listings_count'] ?? 0)) ?> listings</div>
                  </div>
                  <span class="status-pill <?= $userStatus === 'suspended' ? 'inactive' : 'active' ?>"><?= h(ucfirst($userStatus)) ?></span>
                  <form method="post" class="admin-actions">
                    <input type="hidden" name="target_user_id" value="<?= h((string)$user['id']) ?>">
                    <?php if ($isProtectedUser): ?>
                      <span class="protected-note">Protected</span>
                    <?php elseif ($userStatus === 'suspended'): ?>
                      <button class="button small approve" name="action" value="restore_user" type="submit">Restore</button>
                    <?php else: ?>
                      <button class="button small remove" name="action" value="suspend_user" type="submit">Suspend</button>
                    <?php endif; ?>
                  </form>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($activeView === 'roles'): ?>
          <div class="admin-grid moderation-grid">
            <div class="admin-main">
              <div class="admin-block">
                <h3 class="subhead">Role assignment</h3>
                <p class="body-copy compact-copy">Move users between buyer, seller, and admin roles. Your own admin role is locked.</p>
                <div class="admin-list">
                  <?php foreach ($recentUsers as $user): ?>
                    <?php $isCurrentAdmin = (int)$user['id'] === (int)$currentUser['id']; ?>
                    <form method="post" class="role-row">
                      <input type="hidden" name="action" value="update_role">
                      <input type="hidden" name="target_user_id" value="<?= h((string)$user['id']) ?>">
                      <div class="admin-details">
                        <strong><?= h($user['full_name']) ?></strong>
                        <div class="contact"><?= h($user['email']) ?> | <?= h(ucfirst($user['status'] ?? 'active')) ?></div>
                      </div>
                      <label class="role-select">Role
                        <select name="role" <?= $isCurrentAdmin ? 'disabled' : '' ?>>
                          <?php foreach (['buyer', 'seller', 'admin'] as $role): ?>
                            <option value="<?= h($role) ?>" <?= ($user['role'] ?? '') === $role ? 'selected' : '' ?>><?= h(admin_role_label($role)) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </label>
                      <?php if ($isCurrentAdmin): ?>
                        <span class="protected-note">Current admin</span>
                      <?php else: ?>
                        <button class="button small primary" type="submit">Update</button>
                      <?php endif; ?>
                    </form>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
            <div class="admin-side">
              <div class="admin-block">
                <h3 class="subhead">Role overview</h3>
                <div class="permission-list">
                  <?php foreach ($roleSummaries as $summary): ?>
                    <div class="role-card">
                      <strong><?= h(admin_role_label($summary['role'] ?? '')) ?></strong>
                      <span><?= h((string)(int)($summary['user_count'] ?? 0)) ?> users</span>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
              <div class="admin-block admin-capabilities">
                <h3 class="subhead">Permissions</h3>
                <div class="compact-list">
                  <div><strong>Buyer</strong><p class="contact">Browse, contact sellers, and report listings.</p></div>
                  <div><strong>Seller</strong><p class="contact">Post products and manage seller details.</p></div>
                  <div><strong>Admin</strong><p class="contact">Moderate products, users, categories, and roles.</p></div>
                </div>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($activeView === 'categories'): ?>
          <div class="admin-block">
            <h3 class="subhead">Category management</h3>
            <p class="body-copy compact-copy">Add new clothing groups or hide categories that should no longer be used for new listings.</p>
            <form method="post" class="form-panel category-form">
              <input type="hidden" name="action" value="create_category">
              <label>Category name <input name="category_name" required maxlength="60" placeholder="School uniforms"></label>
              <label>Description <input name="category_description" maxlength="180" placeholder="Short description for admins and database records"></label>
              <button class="button primary" type="submit">Save category</button>
            </form>
            <div class="admin-list category-admin-list">
              <?php foreach ($categories as $category): ?>
                <div class="admin-row category-admin-row">
                  <div class="admin-details">
                    <strong><?= h($category['name']) ?></strong>
                    <div class="contact"><?= h($category['description'] ?: 'No description saved.') ?></div>
                  </div>
                  <span class="status-pill <?= (int)$category['is_active'] === 1 ? 'active' : 'inactive' ?>">
                    <?= (int)$category['is_active'] === 1 ? 'Active' : 'Hidden' ?>
                  </span>
                  <form method="post" class="admin-actions">
                    <input type="hidden" name="action" value="toggle_category">
                    <input type="hidden" name="category_id" value="<?= h((string)$category['id']) ?>">
                    <?php if ((int)$category['is_active'] === 1): ?>
                      <input type="hidden" name="is_active" value="0">
                      <button class="button small remove" type="submit">Hide</button>
                    <?php else: ?>
                      <input type="hidden" name="is_active" value="1">
                      <button class="button small approve" type="submit">Activate</button>
                    <?php endif; ?>
                  </form>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>

  <footer class="footer">
    <span>Local Casual Market</span>
    <span>Admin dashboard</span>
  </footer>
</body>
</html>
