<?php
require_once __DIR__ . '/backend/session.php';
require_once __DIR__ . '/backend/db.php';
require_once __DIR__ . '/backend/rate-limits.php';

if (is_admin_logged_in()) {
    admin_redirect($dashboardUrl);
}

$error = '';
$email = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $wait = 0;
    try {
        $pdo = get_db();
        $wait = rate_limit_wait($pdo, 'admin_login', $ip);
    } catch (PDOException $e) {
        $pdo = null; // Admins can still sign in, to see what is wrong.
    }
    if (!valid_admin_token()) {
        $error = 'Your session expired. Please sign in again.';
    } elseif ($wait) {
        $error = wait_message($wait);
    } elseif (attempt_admin_login($email, (string)($_POST['password'] ?? ''))) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
        $pdo && clear_attempts($pdo, 'admin_login', $ip);
        admin_redirect($dashboardUrl);
    } else {
        $pdo && count_failed_attempt($pdo, 'admin_login', $ip);
        $error = 'Incorrect email or password. Please try again.';
    }
}

$title = 'Admin sign in';
$signInPoints = [
    ['UserCircle', 'Teams', 'Check payments and select teams'],
    ['Trophy', 'Judging', 'See top teams, themes and problems'],
    ['Envelope', 'Messages', 'Send updates by email and WhatsApp'],
];
require __DIR__ . '/includes/admin/head.php';
?>
<main id="main-content" class="login login-admin">
  <?php require __DIR__ . '/includes/admin/sign-in-side.php'; ?>
  <section class="login-panel">
    <h1>Admin sign in</h1>
    <p class="muted">For SU_Hackathon organisers.</p>
    <?php if ($error): ?>
      <p role="alert" class="alert">
        <?= admin_icon('AlertCircle', 20) ?>
        <?= admin_escape($error) ?>
      </p>
    <?php endif; ?>
    <form method="post" action="<?= admin_escape($loginUrl) ?>" class="login-form">
      <?= admin_token() ?>
      <label for="admin-email">Email address</label>
      <div class="login-field">
        <?= admin_icon('Envelope', 20) ?>
        <input id="admin-email" name="email" type="email" autocomplete="username" placeholder="Your admin email" value="<?= admin_escape($email) ?>" required>
      </div>
      <label for="admin-password">Password</label>
      <div class="login-field">
        <?= admin_icon('LockClose', 20) ?>
        <input id="admin-password" name="password" type="password" autocomplete="current-password" placeholder="Your password" required>
        <button type="button" id="show-password" aria-controls="admin-password" aria-label="Show password" hidden>
          <?= admin_icon('EyeOn', 20) ?>
        </button>
      </div>
      <button class="primary" type="submit">
        Sign in
      </button>
    </form>
    <p class="login-other">Judging teams? <a href="panel">Judge sign in</a></p>
  </section>
</main>
</body>
</html>
