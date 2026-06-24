<?php
require __DIR__ . '/config.php';

$pdo = db();
$currentUser = require_login($pdo);
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    $fullName = substr(trim((string)($_POST['full_name'] ?? '')), 0, 100);
    $phone = substr(trim((string)($_POST['phone'] ?? '')), 0, 30);
    $email = strtolower(substr(trim((string)($_POST['email'] ?? '')), 0, 120));
    $location = substr(trim((string)($_POST['location'] ?? '')), 0, 80);
    $role = $currentUser['role'] === 'admin'
        ? 'admin'
        : (in_array($_POST['role'] ?? '', ['buyer', 'seller'], true) ? $_POST['role'] : ($currentUser['role'] ?? 'seller'));

    if ($fullName === '' || $phone === '' || $email === '') {
        $error = 'Please complete your name, phone, and email.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($pdo) {
        $exists = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
        $exists->execute([$email, (int)$currentUser['id']]);

        if ((int)$exists->fetchColumn() > 0) {
            $error = 'Another account already uses that email address.';
        } else {
            $roleStmt = $pdo->prepare('SELECT id FROM roles WHERE name = ? LIMIT 1');
            $roleStmt->execute([$role]);
            $roleId = $roleStmt->fetchColumn() ?: null;

            $stmt = $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, email = ?, location = ?, role = ?, role_id = ? WHERE id = ?');
            $stmt->execute([
                $fullName,
                $phone,
                $email,
                $location !== '' ? $location : null,
                $role,
                $roleId ? (int)$roleId : null,
                (int)$currentUser['id'],
            ]);

            $_SESSION['user_name'] = $fullName;
            $_SESSION['user_role'] = $role;
            $currentUser = current_user($pdo);
            $message = 'Profile updated.';
        }
    } else {
        $userId = (int)$currentUser['id'];
        foreach (demo_users() as $demoUser) {
            if ((int)$demoUser['id'] !== $userId && strtolower($demoUser['email']) === $email) {
                $error = 'Another account already uses that email address.';
                break;
            }
        }

        if ($error === '') {
            $updates = [
                'full_name' => $fullName,
                'phone' => $phone,
                'email' => $email,
                'location' => $location,
                'role' => $role,
            ];

            if (!update_stored_demo_user($userId, $updates)) {
                $_SESSION['demo_profile_overrides'][$userId] = $updates;
            }

            $_SESSION['user_name'] = $fullName;
            $_SESSION['user_role'] = $role;
            $currentUser = current_user(null);
            $message = 'Profile updated.';
        }
    }
}

$isAdmin = user_is_admin($currentUser);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Profile | Local Casual Market</title>
  <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="index.php#home">Local Casual Market</a>
    <nav class="nav tabs" aria-label="Main navigation">
      <a class="nav-link" href="index.php#browse">Browse</a>
      <a class="nav-link" href="index.php#sell">Sell</a>
      <?php if ($isAdmin): ?>
        <a class="nav-link" href="admin/">Admin</a>
      <?php endif; ?>
      <a class="nav-link active" href="profile.php" aria-current="page">Profile</a>
      <a class="nav-link" href="logout.php">Logout</a>
    </nav>
  </header>

  <main>
    <section class="section profile-section">
      <div class="profile-summary">
        <p class="eyebrow">Your account</p>
        <h1><?= h($currentUser['full_name']) ?></h1>
        <p class="lede">Manage the contact details and account type used when buying or selling on Local Casual Market.</p>
        <div class="profile-details">
          <div><span>Email</span><strong><?= h($currentUser['email']) ?></strong></div>
          <div><span>Phone</span><strong><?= h($currentUser['phone']) ?></strong></div>
          <div><span>Account type</span><strong><?= h(ucfirst($currentUser['role'])) ?></strong></div>
          <div><span>Status</span><strong><?= h(ucfirst($currentUser['status'] ?? 'active')) ?></strong></div>
        </div>
        <div class="actions">
          <a class="button primary" href="index.php#browse">Back to marketplace</a>
          <a class="button" href="logout.php">Logout</a>
        </div>
      </div>

      <form method="post" class="form-panel profile-form">
        <input type="hidden" name="action" value="update_profile">
        <h2>Profile details</h2>
        <?php if ($message): ?><p class="message"><?= h($message) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="form-error inline-error"><?= h($error) ?></p><?php endif; ?>
        <label>Full name
          <input name="full_name" required maxlength="100" autocomplete="name" value="<?= h($currentUser['full_name']) ?>">
        </label>
        <label>Phone number
          <input name="phone" required maxlength="30" autocomplete="tel" value="<?= h($currentUser['phone']) ?>">
        </label>
        <label>Email
          <input name="email" type="email" required maxlength="120" autocomplete="email" value="<?= h($currentUser['email']) ?>">
        </label>
        <label>Location
          <input name="location" maxlength="80" autocomplete="address-level2" placeholder="Midrand" value="<?= h($currentUser['location'] ?? '') ?>">
        </label>
        <?php if ($isAdmin): ?>
          <input type="hidden" name="role" value="admin">
          <p class="form-note">Admin accounts keep the admin role.</p>
        <?php else: ?>
          <label>Account type
            <select name="role" required>
              <option value="buyer" <?= ($currentUser['role'] ?? '') === 'buyer' ? 'selected' : '' ?>>Buyer</option>
              <option value="seller" <?= ($currentUser['role'] ?? '') === 'seller' ? 'selected' : '' ?>>Seller</option>
            </select>
          </label>
        <?php endif; ?>
        <button class="button primary" type="submit">Save profile</button>
      </form>
    </section>
  </main>

  <footer class="footer">
    <span>Local Casual Market</span>
    <span>Profile and logout</span>
  </footer>
</body>
</html>
