<?php
require __DIR__ . '/config.php';

$pdo = db();
$mode = ($_GET['mode'] ?? 'login') === 'register' ? 'register' : 'login';
$next = auth_next_target();
$currentUser = current_user($pdo);
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';
    $mode = $action === 'register' ? 'register' : 'login';

    if ($action === 'login') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $user = null;

        if ($pdo && $email !== '') {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch() ?: null;
        }

        if (!$pdo) {
            foreach (demo_users() as $demoUser) {
                if (strtolower($demoUser['email']) === $email) {
                    $user = $demoUser;
                    break;
                }
            }
        }

        if ($user && ($user['status'] ?? 'active') !== 'active') {
            $error = 'This account is suspended. Please contact an administrator.';
        } elseif ($user && password_matches($password, $user['password_hash'])) {
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            header('Location: ' . auth_next_target());
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }

    if ($action === 'register') {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $role = in_array($_POST['role'] ?? 'seller', ['buyer', 'seller'], true) ? $_POST['role'] : 'seller';
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($fullName === '' || $phone === '' || $email === '' || $password === '') {
            $error = 'Please complete all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 12) {
            $error = 'Password must be at least 12 characters.';
        } elseif (!preg_match('/[a-z]/', $password)) {
            $error = 'Password must include at least one lowercase letter.';
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $error = 'Password must include at least one uppercase letter.';
        } elseif (!preg_match('/[0-9]/', $password)) {
            $error = 'Password must include at least one number.';
        } elseif (!preg_match('/[[:punct:]]/', $password)) {
            $error = 'Password must include at least one symbol.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } elseif ($pdo) {
            $exists = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
            $exists->execute([$email]);

            if ((int)$exists->fetchColumn() > 0) {
                $error = 'An account with that email already exists.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO users (full_name, phone, email, password_hash, role) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$fullName, $phone, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
                $_SESSION['user_id'] = (int)$pdo->lastInsertId();
                $_SESSION['user_name'] = $fullName;
                $_SESSION['user_role'] = $role;
                header('Location: ' . auth_next_target());
                exit;
            }
        } else {
            foreach (demo_users() as $demoUser) {
                if (strtolower($demoUser['email']) === $email) {
                    $error = 'An account with that email already exists.';
                    break;
                }
            }

            if ($error === '') {
                $nextId = add_stored_demo_user([
                    'full_name' => $fullName,
                    'phone' => $phone,
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'role' => $role,
                    'status' => 'active',
                    'location' => '',
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                if (!$nextId) {
                    $error = 'Could not save account details. Check that the storage folder is writable.';
                } else {
                    $_SESSION['user_id'] = $nextId;
                    $_SESSION['user_name'] = $fullName;
                    $_SESSION['user_role'] = $role;
                    header('Location: ' . auth_next_target());
                    exit;
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $mode === 'register' ? 'Register' : 'Login' ?> | Local Casual Market</title>
  <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="auth.php">Local Casual Market</a>
    <nav class="nav" aria-label="Main navigation">
      <a class="nav-link" href="index.php#browse">Browse</a>
      <?php if ($currentUser): ?>
        <a class="nav-link" href="profile.php">Profile</a>
        <a class="nav-link" href="logout.php">Logout</a>
      <?php else: ?>
        <a class="nav-link" href="auth.php?mode=login<?= $next ? '&next=' . h(rawurlencode($next)) : '' ?>">Login</a>
        <a class="nav-link" href="auth.php?mode=register<?= $next ? '&next=' . h(rawurlencode($next)) : '' ?>">Register</a>
      <?php endif; ?>
    </nav>
  </header>

  <main>
    <section class="section auth-section">
      <div class="auth-copy">
        <p class="eyebrow">Account access</p>
        <h1><?= $mode === 'register' ? 'Create your account.' : 'Welcome back.' ?></h1>
        <p class="lede">Login or register to buy, sell, and manage clothing listings on Local Casual Market.</p>
        <div class="auth-benefits">
          <span>Post items for approval</span>
          <span>Save your seller details</span>
          <span>Use one account as buyer or seller</span>
        </div>
      </div>

      <div class="auth-card">
        <div class="auth-tabs" aria-label="Account form switcher">
          <a class="<?= $mode === 'login' ? 'active' : '' ?>" href="auth.php?mode=login<?= $next ? '&next=' . h(rawurlencode($next)) : '' ?>">Login</a>
          <a class="<?= $mode === 'register' ? 'active' : '' ?>" href="auth.php?mode=register<?= $next ? '&next=' . h(rawurlencode($next)) : '' ?>">Register</a>
        </div>

        <?php if ($message): ?><p class="message"><?= h($message) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="form-error"><?= h($error) ?></p><?php endif; ?>

        <?php if ($currentUser): ?>
          <div class="form-panel auth-form">
            <p class="message">You are already logged in as <?= h($currentUser['full_name']) ?>.</p>
            <a class="button primary" href="profile.php">Open profile</a>
            <a class="button" href="logout.php">Logout</a>
          </div>
        <?php elseif ($mode === 'login'): ?>
          <form method="post" class="form-panel auth-form">
            <input type="hidden" name="action" value="login">
            <input type="hidden" name="next" value="<?= h($next) ?>">
            <label>Email <input name="email" type="email" required autocomplete="email" placeholder="seller@localmarket.test"></label>
            <label>Password
              <span class="password-field">
                <input name="password" type="password" required autocomplete="current-password" placeholder="Password">
                <button class="password-toggle" type="button" data-password-toggle aria-label="Show password" aria-pressed="false">Show</button>
              </span>
            </label>
            <button class="button primary" type="submit">Login</button>
            <p class="auth-hint">Demo accounts use the password <strong>password</strong>.</p>
          </form>
        <?php else: ?>
          <form method="post" class="form-panel auth-form">
            <input type="hidden" name="action" value="register">
            <input type="hidden" name="next" value="<?= h($next) ?>">
            <label>Full name <input name="full_name" required maxlength="100" autocomplete="name" placeholder="Your full name"></label>
            <label>Phone number <input name="phone" required maxlength="30" autocomplete="tel" placeholder="071 000 0000"></label>
            <label>Email <input name="email" type="email" required maxlength="120" autocomplete="email" placeholder="you@example.com"></label>
            <label>Account type
              <select name="role" required>
                <option value="seller">Seller</option>
                <option value="buyer">Buyer</option>
              </select>
            </label>
            <div class="two-col">
              <label>Password
                <span class="password-field">
                  <input name="password" type="password" required minlength="12" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^a-zA-Z0-9\s]).{12,}" autocomplete="new-password" placeholder="Create a strong password" aria-describedby="password-requirements" title="Use at least 12 characters with uppercase and lowercase letters, a number, and a symbol.">
                  <button class="password-toggle" type="button" data-password-toggle aria-label="Show password" aria-pressed="false">Show</button>
                </span>
              </label>
              <label>Confirm password
                <span class="password-field">
                  <input name="confirm_password" type="password" required minlength="12" autocomplete="new-password" placeholder="Repeat password">
                  <button class="password-toggle" type="button" data-password-toggle aria-label="Show password" aria-pressed="false">Show</button>
                </span>
              </label>
            </div>
            <p class="password-requirements" id="password-requirements">Use at least 12 characters, including uppercase and lowercase letters, a number, and a symbol.</p>
            <button class="button primary" type="submit">Create account</button>
          </form>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <footer class="footer">
    <span>Local Casual Market</span>
    <span>Account login and register</span>
  </footer>
  <script src="assets/auth.js"></script>
</body>
</html>
