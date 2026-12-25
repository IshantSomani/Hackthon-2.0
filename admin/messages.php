<?php
require_once dirname(__DIR__) . '/backend/session.php';
if (!is_admin_logged_in()) {
    admin_redirect($loginUrl);
}
require_once dirname(__DIR__) . '/backend/db.php';
require_once dirname(__DIR__) . '/backend/admin/message-settings.php';

$title = 'Messages';
$messages = $counts = $errors = $posted = [];
$error = $openGroup = '';
$lastRun = 0;
$flash = $_SESSION['message_flash'] ?? null;
unset($_SESSION['message_flash']);

/** Show one line after the redirect. */
function message_done(string $text, bool $good, string $target): void
{
    $_SESSION['message_flash'] = [$text, $good];
    admin_redirect($target);
}

try {
    $page = $base . 'admin/messages';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $group = is_string($_POST['group'] ?? null) ? $_POST['group'] : '';
        if (!valid_admin_token()) {
            http_response_code(403);
            $error = 'Your form expired. Refresh the page and try again.';
        } elseif ($action === 'retry') {
            get_db()->prepare("UPDATE message_queue SET status = 'queued', attempts = 0, next_attempt_at = ?, last_error = NULL WHERE id = ? AND status = 'failed'")
                ->execute([time(), (int)($_POST['id'] ?? 0)]);
            message_done('The message is waiting to be sent again.', true, $page);
        } elseif ($action === 'release' || $action === 'release_all') {
            $release = get_db()->prepare("UPDATE message_queue SET status = 'queued', next_attempt_at = ?, last_error = NULL WHERE status = 'held'"
                . ($action === 'release' ? ' AND id = ?' : ''));
            $release->execute($action === 'release' ? [time(), (int)($_POST['id'] ?? 0)] : [time()]);
            message_done($release->rowCount() . ($release->rowCount() === 1 ? ' held message' : ' held messages') . ' released.', true, $page);
        } elseif ($action === 'save' && isset(MESSAGE_SETTINGS[$group])) {
            [$changes, $errors] = validate_message_settings($group, $_POST);
            if (!$errors) {
                save_backend_env($changes);
                message_done('Settings saved.', true, $page . '#setup-' . $group);
            }
            http_response_code(422);
            $posted = $_POST;
            $openGroup = $group;
        } elseif ($action === 'test' && isset(MESSAGE_CHANNELS[$group])) {
            $to = is_string($_POST['to'] ?? null) ? trim($_POST['to']) : '';
            $phone = substr(preg_replace('/\D/', '', $to), -10);
            $back = $page . '#setup-' . $group;
            if (!message_channel_ready($group)) {
                message_done('Fill in the settings and the website address first.', false, $back);
            }
            if ($group === 'email' ? !filter_var($to, FILTER_VALIDATE_EMAIL) : strlen($phone) !== 10) {
                message_done($group === 'email' ? 'Enter a valid email address for the test.' : 'Enter a 10-digit mobile number for the test.', false, $back);
            }
            try {
                $test = ['template' => 'test', 'leader_name' => '', 'leader_email' => $to, 'leader_phone' => $phone];
                $group === 'email' ? send_email_message($test) : send_whatsapp_message($test);
                message_done('Test ' . ($group === 'email' ? 'email' : 'WhatsApp message') . ' sent. Check that it arrived.', true, $back);
            } catch (Throwable $e) {
                message_done('Test failed. ' . $e->getMessage(), false, $back);
            }
        }
    }
    $pdo = get_db();
    $lastRun = message_job_last_run($pdo);
    $counts = $pdo->query('SELECT status, COUNT(*) FROM message_queue GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
    $messages = $pdo->query("SELECT q.*, r.team_name, r.public_id, r.leader_email, r.leader_phone FROM message_queue q JOIN registrations r ON r.id = q.registration_id
        ORDER BY CASE q.status WHEN 'held' THEN 0 WHEN 'failed' THEN 1 ELSE 2 END, q.id DESC LIMIT 1000")->fetchAll();
} catch (PDOException $e) {
    http_response_code(503);
    $error = 'Could not load messages. Please try again.';
} catch (RuntimeException $e) {
    http_response_code(500);
    $error = $e->getMessage();
}

function message_time($timestamp): string
{
    return (new DateTimeImmutable('@' . (int)$timestamp))->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('d M Y, H:i');
}

require dirname(__DIR__) . '/includes/admin/head.php';
?>
<?php require dirname(__DIR__) . '/includes/admin/navigation.php'; ?>
<main class="app-main" id="main-content" tabindex="-1">
  <div class="heading">
    <div>
      <h1>Messages</h1>
      <p class="muted">
        <?= (int)($counts['sent'] ?? 0) ?> sent, <?= (int)($counts['queued'] ?? 0) + (int)($counts['sending'] ?? 0) ?> waiting, <?= (int)($counts['held'] ?? 0) ?> held, <?= (int)($counts['failed'] ?? 0) ?> failed
      </p>
    </div>
    <a class="button" href="admin/messages"><?= admin_icon('Refresh') ?> Refresh</a>
  </div>
  <?php if ($flash): ?>
    <p class="<?= $flash[1] ? 'notice good' : 'alert' ?>" role="<?= $flash[1] ? 'status' : 'alert' ?>"><?= admin_escape($flash[0]) ?></p>
  <?php endif; ?>
  <?php if ($error): ?>
    <p class="alert" role="alert"><?= admin_escape($error) ?></p>
  <?php endif; ?>

  <div class="split">
    <div class="stack">
      <h2>Setup</h2>
      <section class="panel" aria-label="Setup">
        <?php foreach (['site' => 'Website address', 'email' => 'Email', 'whatsapp' => 'WhatsApp'] as $group => $label):
            $state = $group === 'site' ? (message_setting('SITE_URL') !== '' ? 'Set' : 'Not set')
                : (message_channel_enabled($group) ? 'On' : (message_channel_ready($group) ? 'Off' : 'Not set up'));
        ?>
          <details class="editor" id="setup-<?= $group ?>" <?= $openGroup === $group ? 'open' : '' ?>>
            <summary>
              <strong><?= $label ?></strong>
              <span class="badge <?= in_array($state, ['On', 'Set'], true) ? 'good' : '' ?>"><?= $state ?></span>
              <span class="chevron"><?= admin_icon('ChevronDown') ?></span>
            </summary>
            <?php require dirname(__DIR__) . '/includes/admin/message-form.php'; ?>
            <?php if ($group !== 'site'): ?>
              <form class="test-form" method="post" action="admin/messages#setup-<?= $group ?>">
                <?= admin_token() ?>
                <input type="hidden" name="group" value="<?= $group ?>">
                <label>Send a test to
                  <input name="to" required type="<?= $group === 'email' ? 'email' : 'tel' ?>" placeholder="<?= $group === 'email' ? 'e.g. you@example.com' : '10-digit mobile number' ?>">
                  <span class="hint">Uses the saved settings and sends one real message.</span>
                </label>
                <button name="action" value="test">Send test</button>
              </form>
            <?php endif; ?>
          </details>
        <?php endforeach; ?>
      </section>
      <?php if ($lastRun > time() - 180): ?>
        <p class="notice good">Scheduled sending is running. Last run: <?= message_time($lastRun) ?> IST.</p>
      <?php else: ?>
        <div class="notice">
          <?= $lastRun ? 'Scheduled sending stopped. Last run: ' . message_time($lastRun) . ' IST.' : 'Scheduled sending is not set up.' ?>
          <?= function_exists('fastcgi_finish_request')
              ? 'For now, waiting messages go out one at a time when a team registers or an admin opens Teams or Messages.'
              : 'Waiting messages will not go out until it runs.' ?>
          To send them on time, run this every minute from your hosting panel’s Cron page:
          <code><?= admin_escape((PHP_OS_FAMILY === 'Windows' ? 'php' : PHP_BINDIR . '/php') . ' ' . dirname(__DIR__) . '/backend/send-messages.php') ?></code>
        </div>
      <?php endif; ?>
    </div>
    <div class="stack">
      <h2>Delivery</h2>
      <?php if (!empty($counts['held'])): ?>
        <form method="post" action="admin/messages" class="notice">
          <?= admin_token() ?>
          <?= (int)$counts['held'] ?> held for review, because of an unusual number of sign-ups or a repeated email address. Nothing is sent until you release it.
          <button name="action" value="release_all">Release all</button>
        </form>
      <?php endif; ?>
      <?php if (!$messages && !$error): ?>
        <p class="panel empty">No messages yet. They appear here after a team registers or is selected.</p>
      <?php elseif ($messages): ?>
        <section class="panel list" aria-label="Latest 1000 messages, held and failed first">
          <?php list_tools('Team, ID, email or phone', 'Search by team name, registration ID, email or phone', ['channel' => ['Channel', MESSAGE_CHANNELS]], [], ['status' => ['Show', MESSAGE_STATES]]); ?>
          <div data-list>
          <?php foreach ($messages as $message):
              $state = $message['status'];
              $when = ['sent' => ['Sent', $message['sent_at']], 'queued' => ['Sends after', $message['next_attempt_at']]][$state] ?? ['Added', $message['created_at']];
          ?>
            <div class="row" <?= list_item(['status' => $state, 'channel' => $message['channel']]) ?>>
              <div><strong><?= admin_escape($message['team_name']) ?></strong><span class="muted"><?= admin_escape($message['public_id']) ?></span>
                <span class="muted"><?= admin_escape($message['channel'] === 'email' ? $message['leader_email'] : $message['leader_phone']) ?></span></div>
              <div class="detail">
                <span><?= admin_icon($message['channel'] === 'email' ? 'Envelope' : 'WhatsApp', 16) ?> <?= MESSAGE_CHANNELS[$message['channel']] ?? '' ?> · <?= MESSAGE_TEMPLATES[$message['template']] ?? admin_escape($message['template']) ?></span>
                <br><span class="muted num"><?= $when[0] ?> <?= message_time($when[1]) ?><?= (int)$message['attempts'] > 1 ? ' · ' . (int)$message['attempts'] . ' attempts' : '' ?></span>
              </div>
              <span class="badge <?= ['sent' => 'good', 'failed' => 'bad', 'held' => 'todo'][$state] ?? '' ?>"><?= MESSAGE_STATES[$state] ?? admin_escape($state) ?></span>
              <?php if (($message['last_error'] ?? '') !== ''): ?>
                <p class="problem <?= $state === 'failed' ? '' : 'waiting' ?>"><?= admin_escape($message['last_error']) ?></p>
              <?php endif; ?>
              <?php if ($state === 'held'): ?>
                <form method="post" action="admin/messages">
                  <?= admin_token() ?>
                  <input type="hidden" name="id" value="<?= (int)$message['id'] ?>">
                  <button name="action" value="release" aria-label="Release <?= MESSAGE_CHANNELS[$message['channel']] ?? '' ?> for <?= admin_escape($message['team_name']) ?>">Release</button>
                </form>
              <?php endif; ?>
              <?php if ($state === 'failed'): ?>
                <form method="post" action="admin/messages">
                  <?= admin_token() ?>
                  <input type="hidden" name="id" value="<?= (int)$message['id'] ?>">
                  <button name="action" value="retry" aria-label="Retry <?= MESSAGE_CHANNELS[$message['channel']] ?? '' ?> (<?= MESSAGE_TEMPLATES[$message['template']] ?? '' ?>) for <?= admin_escape($message['team_name']) ?>"><?= admin_icon('Refresh', 16) ?> Retry</button>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    </div>
  </div>
</main>
</div>
</body>
</html>
<?php
if (!$error) {
    send_messages_after_response(get_db());
}
