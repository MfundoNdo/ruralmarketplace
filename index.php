<?php
require __DIR__ . '/config.php';

$pdo = db();
$currentUser = require_login($pdo);
$isAdmin = user_is_admin($currentUser);
$isBuyer = ($currentUser['role'] ?? '') === 'buyer';
$isSeller = ($currentUser['role'] ?? '') === 'seller';
$message = '';
$activeTab = 'home';
$filters = [
    'search' => trim($_GET['search'] ?? ''),
    'category' => trim($_GET['category'] ?? ''),
    'size' => trim($_GET['size'] ?? ''),
    'condition' => trim($_GET['condition'] ?? ''),
    'location' => trim($_GET['location'] ?? ''),
    'min_price' => trim($_GET['min_price'] ?? ''),
    'max_price' => trim($_GET['max_price'] ?? ''),
];

if (array_filter($filters, fn($value) => $value !== '')) {
    $activeTab = 'browse';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $activeTab = 'sell';
    $upload = validate_listing_image_upload('image');

    if (!$isSeller) {
        $message = 'Only seller accounts can submit clothing listings. Update your profile to seller if you want to post items.';
    } elseif (!$upload['ok']) {
        $message = $upload['error'];
    } else {
        $nextDemoId = $_SESSION['demo_next_id'] ?? 100;
        $listing = [
            'id' => $nextDemoId,
            'name' => trim($_POST['name'] ?? ''),
            'category' => trim($_POST['category'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'size' => trim($_POST['size'] ?? ''),
            'price' => (int)($_POST['price'] ?? 0),
            'item_condition' => trim($_POST['condition'] ?? ''),
            'location' => trim($_POST['location'] ?? ''),
            'contact' => trim($_POST['contact'] ?? ''),
            'collection_method' => trim($_POST['collection_method'] ?? 'Discuss with seller'),
        ];

        if ($pdo && $listing['name'] && $listing['category'] && $listing['price'] > 0) {
            $categoryStmt = $pdo->prepare('SELECT id FROM categories WHERE name = ? AND is_active = 1 LIMIT 1');
            $categoryStmt->execute([$listing['category']]);
            $categoryId = $categoryStmt->fetchColumn() ?: null;

            $stmt = $pdo->prepare('INSERT INTO listings (user_id, category_id, name, category, description, size, price, item_condition, location, contact, collection_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")');
            $stmt->execute([
                $currentUser['id'] ?? null,
                $categoryId,
                $listing['name'],
                $listing['category'],
                $listing['description'],
                $listing['size'],
                $listing['price'],
                $listing['item_condition'],
                $listing['location'],
                $listing['contact'],
                $listing['collection_method'],
            ]);
            $listingId = (int)$pdo->lastInsertId();
            $imagePath = store_listing_image_upload($upload, $listingId);
            if (($upload['has_file'] ?? false) && !$imagePath) {
                $deleteStmt = $pdo->prepare('DELETE FROM listings WHERE id = ?');
                $deleteStmt->execute([$listingId]);
                $message = 'The listing was not submitted because the photo could not be saved. Check that storage/uploads/listings is writable, then try again.';
            } elseif ($imagePath) {
                $imageStmt = $pdo->prepare('INSERT INTO listing_images (listing_id, image_path, alt_text, is_primary, sort_order) VALUES (?, ?, ?, 1, 1)');
                $imageStmt->execute([$listingId, $imagePath, $listing['name']]);
                $message = 'Listing and photo sent to admin for approval.';
            } else {
                $message = 'Listing sent to admin for approval with a category placeholder.';
            }
        } else {
            $imagePath = store_listing_image_upload($upload, $nextDemoId);
            if (($upload['has_file'] ?? false) && !$imagePath) {
                $message = 'The listing was not submitted because the photo could not be saved. Check that storage/uploads/listings is writable, then try again.';
            } else {
                $_SESSION['demo_pending'][] = $listing + [
                    'user_id' => $currentUser['id'] ?? null,
                    'status' => 'pending',
                    'image_path' => $imagePath ?: category_placeholder_image($listing['category']),
                    'alt_text' => $listing['name'],
                ];
                $_SESSION['demo_next_id'] = $nextDemoId + 1;
                $message = $imagePath
                    ? 'Listing and photo sent to admin for approval.'
                    : 'Listing sent to admin for approval with a category placeholder.';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_id'])) {
    $activeTab = 'browse';
    $reported = false;

    if (!$isBuyer) {
        $message = 'Only buyer accounts can report listings.';
    } elseif ($pdo) {
        $stmt = $pdo->prepare('INSERT INTO reports (listing_id, reason) VALUES (?, ?)');
        $stmt->execute([(int)$_POST['report_id'], 'Buyer reported this listing for admin review.']);
        $reported = true;
    } else {
        $reportedId = (int)$_POST['report_id'];
        foreach (demo_marketplace_items() as $item) {
            if ((int)($item['id'] ?? 0) === $reportedId) {
                $_SESSION['demo_reports'][$reportedId] = [
                    'id' => $reportedId,
                    'listing_id' => $reportedId,
                    'reason' => 'Buyer reported this listing for admin review.',
                    'listing_name' => $item['name'],
                    'category' => $item['category'],
                    'price' => $item['price'],
                    'location' => $item['location'],
                    'contact' => $item['contact'],
                    'image_path' => listing_image_src($item),
                    'alt_text' => listing_image_alt($item),
                ];
                $reported = true;
                break;
            }
        }
    }

    if ($reported) {
        $message = 'Listing reported for admin review.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'contact_request') {
    $activeTab = 'browse';
    $listingId = (int)($_POST['listing_id'] ?? 0);
    $buyerName = trim($_POST['buyer_name'] ?? '');
    $buyerPhone = trim($_POST['buyer_phone'] ?? '');
    $buyerEmail = strtolower(trim($_POST['buyer_email'] ?? ''));
    $buyerMessage = trim($_POST['buyer_message'] ?? '');
    $listingExists = false;

    if (!$isBuyer) {
        $message = 'Only buyer accounts can send contact requests.';
    } elseif ($buyerName === '' || $buyerPhone === '' || $buyerEmail === '' || $buyerMessage === '') {
        $message = 'Please complete all contact request fields.';
    } elseif (!filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address for the contact request.';
    } elseif ($listingId <= 0) {
        $message = 'Choose a valid listing before sending a contact request.';
    } elseif ($pdo) {
        $check = $pdo->prepare('
            SELECT listings.id
            FROM listings
            LEFT JOIN users ON users.id = listings.user_id
            WHERE listings.id = ?
              AND listings.status = "approved"
              AND (listings.user_id IS NULL OR users.status = "active")
            LIMIT 1
        ');
        $check->execute([$listingId]);
        $listingExists = (bool)$check->fetch();

        if ($listingExists) {
            $stmt = $pdo->prepare('
                INSERT INTO contact_requests (listing_id, buyer_user_id, buyer_name, buyer_phone, buyer_email, message)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $listingId,
                $currentUser['id'] ?? null,
                substr($buyerName, 0, 100),
                substr($buyerPhone, 0, 30),
                substr($buyerEmail, 0, 120),
                substr($buyerMessage, 0, 255),
            ]);
            $message = 'Contact request sent to the seller.';
        } else {
            $message = 'That listing is not available for contact requests.';
        }
    } else {
        foreach (demo_marketplace_items() as $item) {
            if ((int)($item['id'] ?? 0) === $listingId && ($item['status'] ?? '') === 'approved') {
                $listingExists = true;
                break;
            }
        }

        if ($listingExists) {
            $_SESSION['demo_contact_requests'][] = [
                'listing_id' => $listingId,
                'buyer_user_id' => $currentUser['id'] ?? null,
                'buyer_name' => substr($buyerName, 0, 100),
                'buyer_phone' => substr($buyerPhone, 0, 30),
                'buyer_email' => substr($buyerEmail, 0, 120),
                'message' => substr($buyerMessage, 0, 255),
                'status' => 'new',
            ];
            $message = 'Contact request sent to the seller.';
        } else {
            $message = 'That listing is not available for contact requests.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_action'], $_POST['id'])) {
    $listingId = (int)$_POST['id'];
    $status = $_POST['admin_action'] === 'approve' ? 'approved' : 'removed';

    if (!$isAdmin) {
        http_response_code(403);
        $message = 'Only administrators can manage listings.';
    } elseif ($pdo) {
        $stmt = $status === 'approved'
            ? $pdo->prepare('UPDATE listings SET status = "approved", approved_by_user_id = ?, approved_at = CURRENT_TIMESTAMP WHERE id = ?')
            : $pdo->prepare('UPDATE listings SET status = "removed", removed_reason = "Removed by admin from marketplace view" WHERE id = ?');
        $status === 'approved'
            ? $stmt->execute([$currentUser['id'] ?? null, $listingId])
            : $stmt->execute([$listingId]);
        log_admin_action($pdo, $currentUser, $status === 'approved' ? 'approve_listing' : 'remove_listing', [
            'listing_id' => $listingId,
            'notes' => $status === 'approved' ? 'Listing approved from marketplace admin control.' : 'Listing removed from marketplace admin control.',
        ]);
        $message = $status === 'approved' ? 'Listing approved.' : 'Listing removed.';
    } else {
        $_SESSION['demo_status'][$listingId] = $status;
        log_admin_action(null, $currentUser, $status === 'approved' ? 'approve_listing' : 'remove_listing', [
            'listing_id' => $listingId,
            'notes' => $status === 'approved' ? 'Listing approved from marketplace admin control.' : 'Listing removed from marketplace admin control.',
        ]);
        $message = $status === 'approved' ? 'Listing approved.' : 'Listing removed.';
    }
}

$categoryOptions = all_categories();
$sizeOptions = [];
$conditionOptions = [];
$locationOptions = [];

if ($pdo) {
    $categoryOptions = $pdo->query('SELECT name FROM categories WHERE is_active = 1 ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
    $sizeOptions = $pdo->query('SELECT DISTINCT size FROM listings WHERE status = "approved" AND size <> "" ORDER BY size')->fetchAll(PDO::FETCH_COLUMN);
    $conditionOptions = $pdo->query('SELECT DISTINCT item_condition FROM listings WHERE status = "approved" ORDER BY item_condition')->fetchAll(PDO::FETCH_COLUMN);
    $locationOptions = $pdo->query('SELECT DISTINCT location FROM listings WHERE status = "approved" AND location <> "" ORDER BY location')->fetchAll(PDO::FETCH_COLUMN);

    $conditions = ['listings.status = ?'];
    $params = ['approved'];
    $conditions[] = '(listings.user_id IS NULL OR EXISTS (SELECT 1 FROM users WHERE users.id = listings.user_id AND users.status = "active"))';

    if ($filters['search'] !== '') {
        $conditions[] = '(name LIKE ? OR category LIKE ? OR description LIKE ? OR size LIKE ? OR location LIKE ?)';
        $term = '%' . $filters['search'] . '%';
        array_push($params, $term, $term, $term, $term, $term);
    }

    if ($filters['category'] !== '') {
        $conditions[] = 'category = ?';
        $params[] = $filters['category'];
    }

    if ($filters['size'] !== '') {
        $conditions[] = 'size = ?';
        $params[] = $filters['size'];
    }

    if ($filters['condition'] !== '') {
        $conditions[] = 'item_condition = ?';
        $params[] = $filters['condition'];
    }

    if ($filters['location'] !== '') {
        $conditions[] = 'location = ?';
        $params[] = $filters['location'];
    }

    if ($filters['min_price'] !== '' && is_numeric($filters['min_price'])) {
        $conditions[] = 'price >= ?';
        $params[] = (float)$filters['min_price'];
    }

    if ($filters['max_price'] !== '' && is_numeric($filters['max_price'])) {
        $conditions[] = 'price <= ?';
        $params[] = (float)$filters['max_price'];
    }

    $stmt = $pdo->prepare('
        SELECT listings.*,
          (SELECT image_path FROM listing_images WHERE listing_id = listings.id ORDER BY is_primary DESC, sort_order ASC, id ASC LIMIT 1) AS image_path,
          (SELECT alt_text FROM listing_images WHERE listing_id = listings.id ORDER BY is_primary DESC, sort_order ASC, id ASC LIMIT 1) AS alt_text
        FROM listings
        WHERE ' . implode(' AND ', $conditions) . '
        ORDER BY created_at DESC
    ');
    $stmt->execute($params);
    $approved = $stmt->fetchAll();
} else {
    $demo = demo_marketplace_items();
    $activeDemoUserIds = array_map(
        fn($user) => (int)$user['id'],
        array_filter(demo_users(), fn($user) => ($user['status'] ?? 'active') === 'active')
    );
    $approved = array_values(array_filter($demo, function ($item) use ($filters, $activeDemoUserIds) {
        if (($item['status'] ?? '') !== 'approved') {
            return false;
        }

        if (isset($item['user_id']) && !in_array((int)$item['user_id'], $activeDemoUserIds, true)) {
            return false;
        }

        if ($filters['search'] !== '') {
            $haystack = strtolower(implode(' ', [
                $item['name'] ?? '',
                $item['category'] ?? '',
                $item['description'] ?? '',
                $item['size'] ?? '',
                $item['location'] ?? '',
            ]));
            if (!str_contains($haystack, strtolower($filters['search']))) {
                return false;
            }
        }

        if ($filters['category'] !== '' && ($item['category'] ?? '') !== $filters['category']) {
            return false;
        }

        if ($filters['size'] !== '' && ($item['size'] ?? '') !== $filters['size']) {
            return false;
        }

        if ($filters['condition'] !== '' && ($item['item_condition'] ?? '') !== $filters['condition']) {
            return false;
        }

        if ($filters['location'] !== '' && ($item['location'] ?? '') !== $filters['location']) {
            return false;
        }

        if ($filters['min_price'] !== '' && is_numeric($filters['min_price']) && (float)($item['price'] ?? 0) < (float)$filters['min_price']) {
            return false;
        }

        if ($filters['max_price'] !== '' && is_numeric($filters['max_price']) && (float)($item['price'] ?? 0) > (float)$filters['max_price']) {
            return false;
        }

        return true;
    }));

    $approvedAll = array_values(array_filter($demo, fn($item) => ($item['status'] ?? '') === 'approved'));
    $sizeOptions = array_values(array_unique(array_filter(array_column($approvedAll, 'size'))));
    $conditionOptions = array_values(array_unique(array_filter(array_column($approvedAll, 'item_condition'))));
    $locationOptions = array_values(array_unique(array_filter(array_column($approvedAll, 'location'))));
    sort($sizeOptions);
    sort($conditionOptions);
    sort($locationOptions);
}

$featured = $approved[0] ?? null;
foreach ($approved as $item) {
    if (strcasecmp($item['name'] ?? '', 'Forest green hoodie') === 0) {
        $featured = $item;
        break;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Local Casual Market</title>
  <link rel="stylesheet" href="assets/styles.css">
</head>
<body data-initial-tab="<?= h($activeTab) ?>">
  <header class="topbar">
    <a class="brand" href="#home">Local Casual Market</a>
    <nav class="nav tabs" aria-label="Main navigation">
      <a class="nav-link" href="#browse" data-tab-link="browse">Browse</a>
      <a class="nav-link" href="#sell" data-tab-link="sell">Sell</a>
      <?php if ($isAdmin): ?>
        <a class="nav-link" href="admin/">Admin</a>
      <?php endif; ?>
      <?php if ($currentUser): ?>
        <a class="nav-link" href="profile.php">Profile</a>
        <a class="nav-link" href="logout.php">Logout</a>
      <?php else: ?>
        <a class="nav-link" href="auth.php">Login</a>
      <?php endif; ?>
    </nav>
  </header>

  <main>
    <?php if ($message): ?>
      <div class="section notice"><?= h($message) ?></div>
    <?php endif; ?>
    <section id="home" class="section intro" data-tab-panel="home">
      <div class="hero-copy">
        <h1>Buy and sell casual wear near you.</h1>
        <p class="lede">Local Casual Market is a simple marketplace for everyday clothing like t-shirts, jeans, sneakers, dresses, hoodies, and jackets.</p>
        <div class="actions">
          <a class="button primary" href="#browse">Browse items</a>
          <a class="button" href="#sell">Sell an item</a>
        </div>
      </div>
      <?php if ($featured): ?>
      <article class="featured-card" aria-label="Featured casual clothing item">
        <div class="featured-visual">
          <img src="<?= h(listing_image_url($featured)) ?>" alt="<?= h(listing_image_alt($featured)) ?>">
        </div>
        <div class="featured-body">
          <p class="eyebrow compact">Featured item</p>
          <h2><?= h($featured['name']) ?></h2>
          <p class="muted-line"><?= h($featured['category']) ?> | <?= h($featured['size']) ?> | <?= h($featured['item_condition']) ?></p>
          <p class="featured-price">R<?= h((string)(int)$featured['price']) ?></p>
          <p class="location-line"><?= h($featured['location']) ?></p>
          <a class="button full-width" href="#item-<?= h((string)($featured['id'] ?? 0)) ?>">View item</a>
        </div>
      </article>
      <?php endif; ?>
    </section>

    <section class="section category-section" aria-labelledby="categoryTitle" data-tab-panel="browse">
      <h2 id="categoryTitle">Popular categories</h2>
      <div class="category-grid">
        <?php foreach ($categoryOptions as $category): ?>
          <a class="category-card" href="?category=<?= h(rawurlencode($category)) ?>#browse"><?= h($category) ?></a>
        <?php endforeach; ?>
      </div>
    </section>

    <section id="browse" class="section" data-tab-panel="browse">
      <div class="section-head">
        <div>
          <h2>Browse Casual Wear</h2>
        </div>
        <span class="count"><?= count($approved) ?> items found</span>
      </div>

      <form class="filters" method="get" action="#browse" aria-label="Filter clothing listings">
        <label>Search
          <input name="search" value="<?= h($filters['search']) ?>" maxlength="80" placeholder="Item, size, area">
        </label>
        <label>Category
          <select name="category">
            <option value="">All categories</option>
            <?php foreach ($categoryOptions as $category): ?>
              <option value="<?= h($category) ?>" <?= $filters['category'] === $category ? 'selected' : '' ?>><?= h($category) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Size
          <select name="size">
            <option value="">All sizes</option>
            <?php foreach ($sizeOptions as $size): ?>
              <option value="<?= h($size) ?>" <?= $filters['size'] === $size ? 'selected' : '' ?>><?= h($size) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Condition
          <select name="condition">
            <option value="">Any condition</option>
            <?php foreach ($conditionOptions as $condition): ?>
              <option value="<?= h($condition) ?>" <?= $filters['condition'] === $condition ? 'selected' : '' ?>><?= h($condition) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Location
          <select name="location">
            <option value="">All locations</option>
            <?php foreach ($locationOptions as $location): ?>
              <option value="<?= h($location) ?>" <?= $filters['location'] === $location ? 'selected' : '' ?>><?= h($location) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <div class="filter-price">
          <label>Min price
            <input name="min_price" value="<?= h($filters['min_price']) ?>" type="number" min="0" max="5000" placeholder="R0">
          </label>
          <label>Max price
            <input name="max_price" value="<?= h($filters['max_price']) ?>" type="number" min="0" max="5000" placeholder="R500">
          </label>
        </div>
        <div class="filter-actions">
          <button class="button primary" type="submit">Apply filters</button>
          <a class="button" href="index.php#browse">Clear</a>
        </div>
      </form>

      <div class="listing-grid">
        <?php if (!$approved): ?>
          <div class="empty-state"><div><strong>No matching items found</strong><p>Try a different category, size, price range, condition, or location.</p></div></div>
        <?php endif; ?>
        <?php foreach ($approved as $item): ?>
          <article class="item-card">
            <div class="item-thumb">
              <img src="<?= h(listing_image_url($item)) ?>" alt="<?= h(listing_image_alt($item)) ?>">
            </div>
            <div class="item-body">
              <div class="item-title">
                <span><?= h($item['name']) ?></span>
                <span class="price">R<?= h((string)(int)$item['price']) ?></span>
              </div>
              <div class="meta">
                <span class="tag"><?= h($item['category']) ?></span>
                <span class="tag"><?= h($item['size']) ?></span>
                <span class="tag"><?= h($item['item_condition']) ?></span>
                <span class="tag"><?= h($item['location']) ?></span>
              </div>
              <div class="contact">Contact seller: <?= h($item['contact']) ?></div>
              <form method="post">
                <div class="card-actions">
                  <a class="button small primary" href="#item-<?= h((string)($item['id'] ?? 0)) ?>">View</a>
                  <?php if ($isBuyer): ?>
                    <button class="button small" name="report_id" value="<?= h((string)($item['id'] ?? 0)) ?>" type="submit">Report</button>
                  <?php endif; ?>
                </div>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section id="sell" class="section split" data-tab-panel="sell">
      <div class="sell-copy">
        <p class="eyebrow">Sell item</p>
        <h2>Sell casual wear with confidence.</h2>
        <p class="body-copy">Fill in accurate details so nearby buyers can find your item and make the right choice.</p>
        <?php if ($currentUser): ?>
          <p class="message">Posting as <?= h($currentUser['full_name']) ?>.</p>
          <?php if (!$isSeller): ?>
            <p class="message">Only seller accounts can submit listings. Change your account type in your profile before posting.</p>
          <?php endif; ?>
        <?php else: ?>
          <p class="body-copy compact-copy"><a href="auth.php?mode=register">Create an account</a> or <a href="auth.php">login</a> before selling to save your seller details.</p>
        <?php endif; ?>
      </div>
      <form method="post" class="form-panel" enctype="multipart/form-data" data-listing-form>
        <input type="hidden" name="action" value="create">
        <label>Item name <input name="name" required maxlength="60" placeholder="Black hoodie"></label>
        <label>Category
          <select name="category" required>
            <option value="">Choose category</option>
            <?php foreach ($categoryOptions as $category): ?>
              <option><?= h($category) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <div class="two-col">
          <label>Size <input name="size" required maxlength="20" placeholder="M, 32, size 7"></label>
          <label>Price (R) <input name="price" required type="number" min="1" max="5000" placeholder="150"></label>
        </div>
        <label>Location <input name="location" required maxlength="40" placeholder="Tembisa"></label>
        <label>Condition
          <select name="condition" required>
            <option value="">Select condition</option>
            <option>New</option>
            <option>Good</option>
            <option>Like new</option>
            <option>Used</option>
            <option>Needs repair</option>
          </select>
        </label>
        <label>Contact <input name="contact" required maxlength="40" placeholder="071 000 0000" value="<?= h($currentUser['phone'] ?? '') ?>"></label>
        <label>Collection method
          <select name="collection_method" required>
            <option>Discuss with seller</option>
            <option>Cash on collection</option>
            <option>Local delivery</option>
            <option>Meet-up point</option>
          </select>
        </label>
        <label>Description <textarea name="description" maxlength="160" placeholder="Mention colour, fit, condition, collection area, or anything the buyer should know."></textarea></label>
        <label>Item photo <input name="image" type="file" accept="image/*" data-listing-photo></label>
        <div class="photo-preview" data-photo-preview hidden>
          <img alt="Selected clothing photo preview" data-photo-preview-image>
          <span data-photo-status>Photo ready to upload.</span>
        </div>
        <p class="form-note">Take a photo or choose one from your phone. Large JPG, PNG, or WebP photos are resized before upload; the final file must be 5 MB or less. If no image is selected, a category placeholder is used.</p>
        <button class="button primary" type="submit" <?= $isSeller ? '' : 'disabled' ?>>Submit for approval</button>
        <?php if ($message): ?><p class="message"><?= h($message) ?></p><?php endif; ?>
      </form>
    </section>

  </main>

  <?php foreach ($approved as $item): ?>
    <section id="item-<?= h((string)($item['id'] ?? 0)) ?>" class="modal-view" aria-label="<?= h($item['name']) ?> details">
      <div class="modal-panel dialog-card">
        <a class="icon-button" href="#browse" aria-label="Close item details">x</a>
        <div class="modal-image">
          <img src="<?= h(listing_image_url($item)) ?>" alt="<?= h(listing_image_alt($item)) ?>">
        </div>
        <div>
          <p class="eyebrow"><?= h($item['category']) ?></p>
          <h3><?= h($item['name']) ?></h3>
          <p class="lede"><?= h($item['description'] ?? 'Contact the seller directly to confirm availability, collection details, and fit before buying.') ?></p>
          <div class="meta">
            <span class="tag">R<?= h((string)(int)$item['price']) ?></span>
            <span class="tag"><?= h($item['size']) ?></span>
            <span class="tag"><?= h($item['item_condition']) ?></span>
            <span class="tag"><?= h($item['location']) ?></span>
          </div>
          <p class="contact">Seller contact: <?= h($item['contact']) ?></p>
          <p class="contact">Collection: <?= h($item['collection_method'] ?? 'Discuss with seller') ?></p>
          <form method="post">
            <div class="card-actions">
              <?php if ($isBuyer): ?>
                <button class="button small" name="report_id" value="<?= h((string)($item['id'] ?? 0)) ?>" type="submit">Report listing</button>
              <?php endif; ?>
              <a class="button small primary" href="#browse">Back to browse</a>
            </div>
          </form>
          <?php if ($isBuyer): ?>
            <form method="post" class="contact-request-form" aria-label="Send contact request for <?= h($item['name']) ?>">
              <input type="hidden" name="action" value="contact_request">
              <input type="hidden" name="listing_id" value="<?= h((string)($item['id'] ?? 0)) ?>">
              <h4>Send a contact request</h4>
              <div class="two-col">
                <label>Name <input name="buyer_name" required maxlength="100" autocomplete="name" value="<?= h($currentUser['full_name'] ?? '') ?>"></label>
                <label>Phone <input name="buyer_phone" required maxlength="30" autocomplete="tel" value="<?= h($currentUser['phone'] ?? '') ?>"></label>
              </div>
              <label>Email <input name="buyer_email" type="email" required maxlength="120" autocomplete="email" value="<?= h($currentUser['email'] ?? '') ?>"></label>
              <label>Message <textarea name="buyer_message" required maxlength="255" placeholder="Hi, is this item still available?"></textarea></label>
              <button class="button primary" type="submit">Send request</button>
            </form>
          <?php else: ?>
            <p class="message contact-request-note">Buyer accounts can send contact requests for this listing.</p>
          <?php endif; ?>
        </div>
      </div>
    </section>
  <?php endforeach; ?>

  <footer class="footer">
    <span>Local Casual Market</span>
    <span>Simple C2C casual clothing website</span>
  </footer>
  <script src="assets/tabs.js"></script>
  <script src="assets/listing-photo.js"></script>
</body>
</html>
