<?php
require_once dirname(__DIR__) . '/backend/session.php';
if (!is_admin_logged_in()) {
    admin_redirect($loginUrl);
}
require_once dirname(__DIR__) . '/backend/judging/judging.php';

$title = 'Judges';
$back = ['admin/results', 'Judging'];
$error = '';
$failed = null;
$saved = $_SESSION['judge_saved'] ?? null;
unset($_SESSION['judge_saved']);
$judges = $teams = $scores = [];
try {
    $pdo = get_db();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            if (!valid_admin_token()) {
                throw new InvalidArgumentException('Your form expired. Please try again.');
            }
            $_SESSION['judge_saved'] = save_judge($pdo, $_POST);
            admin_redirect($base . 'admin/judges');
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            $error = $e->getMessage();
            $failed = (int)($_POST['id'] ?? 0);
        }
    }
    $judges = judge_accounts($pdo);
    $teams = judging_teams($pdo);
    foreach ($judges as $judge) {
        $scores[$judge['id']] = array_intersect_key(scores_by_judge($pdo, (int)$judge['id']), $teams);
    }
} catch (PDOException $e) {
    http_response_code(503);
    $error = 'Judges could not be loaded or saved. Check the database connection and try again.';
}

function judge_form(array $judge, bool $retry): void
{
    $id = (int)($judge['id'] ?? 0);
    $values = $retry ? $_POST : $judge;
    $active = $retry ? isset($_POST['is_active']) : (bool)($judge['is_active'] ?? true);
    ?>
    <form method="post" action="admin/judges">
      <?= admin_token() ?>
      <input type="hidden" name="id" value="<?= $id ?>">
      <label>Full name
        <input name="name" maxlength="255" required autocomplete="off" placeholder="e.g. Dr. Asha Sharma" value="<?= admin_escape($values['name'] ?? '') ?>">
      </label>
      <label><span>Expertise <span class="optional">(optional)</span></span>
        <input name="expertise" maxlength="255" autocomplete="off" placeholder="e.g. AI and healthcare" value="<?= admin_escape($values['expertise'] ?? '') ?>">
      </label>
      <label><?= $id ? 'Judge code (fixed)' : 'Judge code' ?>
        <input name="judge_code" maxlength="20" required pattern="[A-Za-z0-9_\-]+" autocomplete="off" placeholder="e.g. J1" <?= $id ? 'readonly' : '' ?> value="<?= admin_escape($id ? $judge['judge_code'] : ($values['judge_code'] ?? '')) ?>">
      </label>
      <label><?= $id ? 'New password' : 'Password' ?>
        <input name="password" type="password" minlength="<?= JUDGE_PASSWORD_LENGTH ?>" autocomplete="new-password" placeholder="<?= $id ? 'Enter a new password' : 'Create a password' ?>" <?= $id ? '' : 'required' ?>>
        <span class="hint"><?= $id ? 'Leave empty to keep the current one.' : 'At least ' . JUDGE_PASSWORD_LENGTH . ' characters. Give it to the judge yourself.' ?></span>
      </label>
      <?php if ($id): ?>
        <label class="check wide"><input type="checkbox" name="is_active" value="1" <?= $active ? 'checked' : '' ?>> Can sign in and score</label>
      <?php endif; ?>
      <button type="submit" class="primary wide"><?= $id ? 'Save judge' : 'Add judge' ?></button>
    </form>
    <?php
}

$https = ($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off';
$signInUrl = ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . $panelUrl;
require dirname(__DIR__) . '/includes/admin/head.php';
require dirname(__DIR__) . '/includes/admin/navigation.php';
?>
<main class="app-main" id="main-content" tabindex="-1">
  <div class="heading">
    <div>
      <h1>Judges</h1>
      <p class="muted">Judges sign in at <a href="panel" target="_blank" rel="noopener"><?= admin_escape($signInUrl) ?></a></p>
    </div>
  </div>
  <?php if ($error): ?><p class="alert" role="alert"><?= admin_escape($error) ?></p><?php endif; ?>
  <?php if (isset($pdo)): ?>
    <section class="panel" aria-label="Judges">
      <details class="editor add" id="judge-new" <?= $failed === 0 || !$judges ? 'open' : '' ?>>
        <summary><?= admin_icon('Plus') ?> <strong>Add a judge</strong></summary>
        <?php judge_form([], $failed === 0); ?>
      </details>
      <?php foreach ($judges as $judge):
          $id = (int)$judge['id'];
          $submitted = array_filter($scores[$id], static fn($s) => $s['status'] === 'submitted');
          $drafts = count($scores[$id]) - count($submitted);
      ?>
        <details class="editor" id="judge-<?= $id ?>" <?= $failed === $id ? 'open' : '' ?>>
          <summary>
            <strong><?= admin_escape($judge['name']) ?>
              <small><?= count($submitted) ?> of <?= count($teams) ?> scored<?= $drafts ? ', ' . $drafts . ($drafts === 1 ? ' draft' : ' drafts') : '' ?><?= $submitted ? ', average ' . round(array_sum(array_column($submitted, 'total_score')) / count($submitted), 1) : '' ?></small>
            </strong>
            <?php if ($saved === $id): ?><span role="status">Saved</span><?php endif; ?>
            <?php if (!$judge['is_active']): ?><span class="badge">Inactive</span>
            <?php elseif ($teams && count($submitted) === count($teams)): ?><span class="badge good">Finished</span><?php endif; ?>
            <span class="chevron"><?= admin_icon('ChevronDown') ?></span>
          </summary>
          <?php judge_form($judge, $failed === $id); ?>
          <?php if ($scores[$id]): ?>
            <div class="editor-text">
              <h2>Scores</h2>
              <ul class="people">
                <?php foreach ($scores[$id] as $teamId => $score): ?>
                  <li>
                    <div><strong><?= admin_escape($teams[$teamId]['team_name']) ?></strong></div>
                    <span class="num"><?= $score['status'] === 'submitted' ? '<b>' . (int)$score['total_score'] . '</b> / 100' : 'Draft' ?></span>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>
        </details>
      <?php endforeach; ?>
    </section>
    <p class="muted">Turning off a judge blocks their sign-in. Scores they already submitted still count.</p>
  <?php endif; ?>
</main>
</div>
</body>
</html>
