<?php
require_once dirname(__DIR__) . '/backend/session.php';
if (!is_admin_logged_in()) {
    admin_redirect($loginUrl);
}
require_once dirname(__DIR__) . '/backend/judging/judging.php';

$title = 'Tasks';
$back = ['admin/results', 'Judging'];
$error = '';
$failed = null;
$notice = $_SESSION['task_notice'] ?? '';
unset($_SESSION['task_notice']);
$tasks = $teams = $completions = $problems = [];
try {
    $pdo = get_db();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            if (!valid_admin_token()) {
                throw new InvalidArgumentException('Your form expired. Please try again.');
            }
            switch ($_POST['action'] ?? '') {
                case 'save':
                    save_task($pdo, $_POST);
                    $_SESSION['task_notice'] = 'Task saved.';
                    break;
                case 'delete':
                    delete_task($pdo, $id);
                    $_SESSION['task_notice'] = 'Task deleted.';
                    break;
                case 'remove_completion':
                    $pdo->prepare('DELETE FROM hj_task_completions WHERE id = ? AND task_id = ?')->execute([(int)($_POST['completion'] ?? 0), $id]);
                    $_SESSION['task_notice'] = 'The “done” mark was removed.';
                    break;
            }
            admin_redirect($base . 'admin/tasks');
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            $error = $e->getMessage();
            $failed = $id;
        }
    }
    $tasks = all_judging_tasks($pdo);
    $teams = judging_teams($pdo);
    $completions = task_completions($pdo);
    $problems = $pdo->query('SELECT ps_no, title FROM problem_statements ORDER BY ps_no')->fetchAll();
} catch (PDOException $e) {
    http_response_code(503);
    $error = 'Tasks could not be loaded or saved. Check the database connection and try again.';
}

function task_form(array $task, bool $retry, array $teams, array $problems): void
{
    $id = (int)($task['id'] ?? 0);
    $values = $retry && ($_POST['action'] ?? '') === 'save' ? $_POST : $task;
    $teamId = (int)($values['team'] ?? $values['assigned_registration_id'] ?? 0);
    $number = (string)($values['ps_no'] ?? '');
    ?>
    <form method="post" action="admin/tasks">
      <?= admin_token() ?>
      <input type="hidden" name="id" value="<?= $id ?>">
      <label class="wide"><span>Task name <span class="optional">(optional)</span></span>
        <input name="task_name" maxlength="255" placeholder="e.g. Demo video" value="<?= admin_escape($values['task_name'] ?? '') ?>">
      </label>
      <label class="wide">What the judge checks
        <textarea name="description" rows="3" maxlength="5000" placeholder="e.g. The team shows a working demo in under 3 minutes" required><?= admin_escape($values['description'] ?? '') ?></textarea>
      </label>
      <label>Problem statement
        <select name="ps_no">
          <option value="">All problems</option>
          <?php if ($number !== '' && !in_array($number, array_column($problems, 'ps_no'), true)): ?>
            <option selected><?= admin_escape($number) ?></option>
          <?php endif; ?>
          <?php foreach ($problems as $problem): ?>
            <option value="<?= admin_escape($problem['ps_no']) ?>" <?= $problem['ps_no'] === $number ? 'selected' : '' ?>><?= admin_escape($problem['ps_no'] . ' · ' . $problem['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>One team only
        <select name="team">
          <option value="">Any team with this problem</option>
          <?php if ($teamId && !isset($teams[$teamId])): ?>
            <option value="<?= $teamId ?>" selected>A team that is no longer selected</option>
          <?php endif; ?>
          <?php foreach ($teams as $key => $team): ?>
            <option value="<?= $key ?>" <?= $key === $teamId ? 'selected' : '' ?>><?= admin_escape($team['team_name'] . ' · ' . $team['public_id']) ?></option>
          <?php endforeach; ?>
        </select>
        <span class="hint">Choosing a team also sets its problem.</span>
      </label>
      <button class="primary wide" name="action" value="save"><?= $id ? 'Save task' : 'Add task' ?></button>
    </form>
    <?php
}

require dirname(__DIR__) . '/includes/admin/head.php';
require dirname(__DIR__) . '/includes/admin/navigation.php';
?>
<main class="app-main" id="main-content" tabindex="-1">
  <div class="heading">
    <div>
      <h1>Tasks</h1>
      <p class="muted">Tasks are a checklist judges see while scoring. They do not change the score.</p>
    </div>
  </div>
  <?php if ($error): ?><p class="alert" role="alert"><?= admin_escape($error) ?></p><?php endif; ?>
  <?php if ($notice): ?><p class="notice good" role="status"><?= admin_escape($notice) ?></p><?php endif; ?>
  <?php if (isset($pdo)): ?>
    <section class="panel" aria-label="Tasks">
      <details class="editor add" id="task-new" <?= $failed === 0 ? 'open' : '' ?>>
        <summary><?= admin_icon('Plus') ?> <strong>Add a task</strong></summary>
        <?php task_form([], $failed === 0, $teams, $problems); ?>
      </details>
      <?php foreach ($tasks as $task):
          $id = (int)$task['id'];
          $done = $completions[$id] ?? [];
          $seenBy = array_filter($teams, static fn($team) => task_is_for_team($task, $team));
          $scope = $task['assigned_registration_id'] !== null
              ? ($seenBy ? 'Only ' . reset($seenBy)['team_name'] : 'One team, no longer selected')
              : ((trim((string)$task['ps_no']) ?: 'All problems') . ', ' . count($seenBy) . (count($seenBy) === 1 ? ' team' : ' teams'));
      ?>
        <details class="editor" id="task-<?= $id ?>" <?= $failed === $id ? 'open' : '' ?>>
          <summary>
            <strong><?= admin_escape($task['task_name'] ?: mb_strimwidth($task['description'], 0, 90, '…')) ?>
              <small><?= admin_escape($scope) ?>, added by <?= admin_escape($task['created_by_name']) ?></small>
            </strong>
            <?php if ($done): ?><span class="badge good"><?= count($done) ?> done</span>
            <?php elseif (!$seenBy): ?><span class="badge todo">No team sees this</span><?php endif; ?>
            <span class="chevron"><?= admin_icon('ChevronDown') ?></span>
          </summary>
          <?php task_form($task, $failed === $id, $teams, $problems); ?>
          <?php if ($done): ?>
            <div class="editor-text">
              <h2>Marked done</h2>
              <ul class="people">
                <?php foreach ($done as $item): ?>
                  <li>
                    <div><strong><?= admin_escape($item['team_name'] ?? 'Deleted team') ?></strong><small><?= admin_escape($item['judge_name']) ?>, <?= date('j M, g:i A', strtotime($item['completed_at'])) ?></small></div>
                    <form class="plain" method="post" action="admin/tasks">
                      <?= admin_token() ?>
                      <input type="hidden" name="id" value="<?= $id ?>">
                      <input type="hidden" name="completion" value="<?= (int)$item['id'] ?>">
                      <button class="quiet" name="action" value="remove_completion" aria-label="Remove the done mark for <?= admin_escape($item['team_name'] ?? 'this team') ?>">Remove</button>
                    </form>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php else: ?>
            <form class="plain delete" method="post" action="admin/tasks">
              <?= admin_token() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <button class="danger" name="action" value="delete" data-confirm="Delete this task? This cannot be undone.">Delete task</button>
            </form>
          <?php endif; ?>
        </details>
      <?php endforeach; ?>
      <?php if (!$tasks): ?><p class="empty">No tasks yet. Add one for all teams, one problem or one team.</p><?php endif; ?>
    </section>
  <?php endif; ?>
</main>
</div>
</body>
</html>
