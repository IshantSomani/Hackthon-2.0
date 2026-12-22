<?php
/** Judges: sign in to the judging panel. */
require_once __DIR__ . '/backend/session.php';
require_once __DIR__ . '/backend/judging/judging.php';

$judge = null;
$error = $code = '';
$judges = [];
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
try {
    $pdo = get_db();
    $judge = current_judge($pdo);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!valid_admin_token()) {
            $error = 'Your session expired. Please try again.';
        } elseif (($_POST['action'] ?? '') === 'logout') {
            unset($_SESSION['su_judge_id']);
            session_regenerate_id(true);
            admin_redirect($panelUrl);
        } elseif (!$judge) {
            $code = (string)($_POST['judge_code'] ?? '');
            if ($wait = rate_limit_wait($pdo, 'judge_login', $ip)) {
                $error = wait_message($wait);
            } elseif (attempt_judge_login($pdo, $code, (string)($_POST['password'] ?? ''))) {
                clear_attempts($pdo, 'judge_login', $ip);
                admin_redirect($base . 'panel/score');
            } else {
                count_failed_attempt($pdo, 'judge_login', $ip);
                $error = 'This password is not correct. Check the name you chose and try again.';
            }
        }
    }
    if (!$judge) {
        $judges = array_filter(judge_accounts($pdo), static fn($j) => $j['is_active']);
    }
} catch (PDOException $e) {
    http_response_code(503);
    $error = 'Judging is unavailable right now. Please try again in a moment.';
}

if ($judge) {
    admin_redirect($base . 'panel/score');
}

$title = 'Judge sign in';
$signInPoints = [
    ['UserCircle', 'Choose a team', 'Read its problem and tasks'],
    ['ClipboardCheck', 'Give points', count(JUDGING_CRITERIA) . ' criteria, 100 points in total'],
    ['CheckTickCircle', 'Submit', 'You can still change a score later'],
];
require __DIR__ . '/includes/admin/head.php';
?>
<main id="main-content" class="login login-judge">
  <?php require __DIR__ . '/includes/admin/sign-in-side.php'; ?>
  <section class="login-panel">
    <h1>Judge sign in</h1>
    <p class="muted">Use the password the organisers gave you.</p>
    <?php if ($error): ?>
      <p role="alert" class="alert"><?= admin_icon('AlertCircle', 20) ?> <?= admin_escape($error) ?></p>
    <?php endif; ?>
    <?php if ($judges): ?>
      <form method="post" action="panel" class="login-form">
        <?= admin_token() ?>
        <label for="judge-code">Your name</label>
        <div class="login-field">
          <?= admin_icon('UserCircle', 20) ?>
          <select id="judge-code" name="judge_code" required>
          <option value="">Choose your name</option>
          <?php foreach ($judges as $item): ?>
            <option value="<?= admin_escape($item['judge_code']) ?>" <?= $item['judge_code'] === $code ? 'selected' : '' ?>><?= admin_escape($item['name']) ?></option>
          <?php endforeach; ?>
          </select>
        </div>
        <label for="admin-password">Password</label>
        <div class="login-field">
          <?= admin_icon('LockClose', 20) ?>
          <input id="admin-password" name="password" type="password" autocomplete="current-password" placeholder="Your password" required>
          <button type="button" id="show-password" aria-controls="admin-password" aria-label="Show password" hidden><?= admin_icon('EyeOn', 20) ?></button>
        </div>
        <button class="primary" type="submit">Sign in</button>
      </form>
    <?php elseif (!$error): ?>
      <p class="notice">No judge accounts yet. The organisers add them in the admin panel.</p>
    <?php endif; ?>
    <p class="login-other">Organiser? <a href="admin">Admin sign in</a></p>
  </section>
</main>
</body>
</html>
