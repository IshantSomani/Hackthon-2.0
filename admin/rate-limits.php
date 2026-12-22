<?php
require_once dirname(__DIR__) . '/backend/session.php';
if (!is_admin_logged_in()) {
    admin_redirect($loginUrl);
}
require_once dirname(__DIR__) . '/backend/db.php';
require_once dirname(__DIR__) . '/backend/rate-limits.php';

$title = 'Rate limits';
$now = time();
$limits = [];
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && valid_admin_token()) {
        clear_attempts(get_db(), (string)($_POST['endpoint'] ?? ''), (string)($_POST['ip'] ?? ''));
        admin_redirect($base . 'admin/rate-limits');
    }
    $limits = get_db()->query('SELECT ip_address, endpoint, attempts, UNIX_TIMESTAMP(window_start) AS started
        FROM rate_limits ORDER BY window_start DESC, ip_address, endpoint')->fetchAll();
} catch (PDOException $e) {
    http_response_code(503);
    $error = 'Could not load rate limits. Please try again.';
}

function limit_time(int $timestamp): string
{
    return (new DateTimeImmutable('@' . $timestamp))->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('d M Y, H:i:s');
}

require dirname(__DIR__) . '/includes/admin/head.php';
?>
<?php require dirname(__DIR__) . '/includes/admin/navigation.php'; ?>
<main class="app-main" id="main-content" tabindex="-1">
  <div class="heading">
    <div>
      <h1>Rate limits</h1>
      <p class="muted">Attempts per IP address, as of <?= limit_time($now) ?> IST</p>
    </div>
    <a class="button" href="admin/rate-limits"><?= admin_icon('Refresh') ?> Refresh</a>
  </div>
  <?php if (isset($error)): ?>
    <p class="alert" role="alert"><?= admin_escape($error) ?></p>
  <?php elseif (!$limits): ?>
    <p class="panel empty">No attempts recorded yet.</p>
  <?php else: ?>
    <section class="panel list" aria-label="Recorded attempts">
      <?php list_tools('IP address or form', 'Search by IP address or form', [], [], ['status' => ['Show', ['blocked' => 'Blocked now']]]); ?>
      <div data-list>
      <?php foreach ($limits as $limit):
          $rule = RATE_LIMITS[$limit['endpoint']] ?? null;
          $attempts = (int)$limit['attempts'];
          $start = (int)$limit['started'];
          $end = $rule ? $start + $rule['seconds'] : null;
          $state = !$rule ? 'Unknown' : ($now >= $end ? 'Expired' : ($attempts >= $rule['attempts'] ? 'Limit reached' : 'Active'));
          $blocked = $state === 'Limit reached';
      ?>
        <div class="row" <?= list_item(['status' => $blocked ? 'blocked' : '']) ?>>
          <div><strong class="num"><?= admin_escape($limit['ip_address']) ?></strong><span class="muted"><?= admin_escape($rule['label'] ?? $limit['endpoint']) ?></span></div>
          <div class="detail num">
            <?= $attempts ?><?= $rule ? ' of ' . $rule['attempts'] : '' ?> attempts
            <?php if ($rule): ?>
              <div class="meter <?= $blocked ? 'bad-meter' : '' ?>" aria-hidden="true"><i style="width:<?= min(100, (int)round($attempts / $rule['attempts'] * 100)) ?>%"></i></div>
            <?php endif; ?>
            <span class="muted"><?= $end ? ($now >= $end ? 'Reset ' : 'Resets ') . limit_time($end) : 'Started ' . limit_time($start) ?></span>
          </div>
          <span class="badge <?= $blocked ? 'bad' : '' ?>"><?= $state ?></span>
          <?php if ($blocked): ?>
            <form method="post" action="admin/rate-limits">
              <?= admin_token() ?>
              <input type="hidden" name="ip" value="<?= admin_escape($limit['ip_address']) ?>">
              <input type="hidden" name="endpoint" value="<?= admin_escape($limit['endpoint']) ?>">
              <button aria-label="Allow <?= admin_escape($limit['ip_address']) ?> again for <?= admin_escape($rule['label']) ?>">Allow again</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      </div>
      <p class="empty" id="list-empty" hidden>No matching attempts.</p>
    </section>
  <?php endif; ?>
</main>
</div>
</body>
</html>
