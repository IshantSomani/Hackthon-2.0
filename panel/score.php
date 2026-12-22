<?php
/** The judging panel: the team list, one team's brief and its score, on one page. */
require_once dirname(__DIR__) . '/backend/judging/panel-session.php';

$judgeId = (int)$judge['id'];
$teamId = (int)($_GET['team'] ?? 0);
$team = $teams[$teamId] ?? null;
if ($teamId && !$team) {
    admin_redirect($base . 'panel/score');
}
$pageUrl = $base . 'panel/score?team=' . $teamId;
$error = '';
$input = [];
try {
    if ($team && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = (string)($_POST['action'] ?? '');
        try {
            if (!valid_admin_token()) {
                throw new InvalidArgumentException('Your session expired, so nothing was saved. Try again.');
            }
            if ($action === 'draft' || $action === 'submit') {
                $input = $_POST;
                save_score($pdo, $judgeId, $teamId, $_POST, $action === 'submit');
                if ($action === 'draft') {
                    $_SESSION['judge_notice'] = 'Draft saved.';
                    admin_redirect($pageUrl);
                }
                $_SESSION['judge_notice'] = 'Score submitted for ' . $team['team_name'] . '.';
                $scores = scores_by_judge($pdo, $judgeId);
                // The next team in the judge's own filtered list, or the next one left to score.
                $next = (int)($_POST['next'] ?? 0);
                if (!isset($teams[$next]) || $next === $teamId || ($scores[$next]['status'] ?? '') === 'submitted') {
                    $next = next_team_to_score($teams, $scores, $teamId);
                }
                admin_redirect($next ? $base . 'panel/score?team=' . $next : $base . 'panel/score');
            }
            if ($action === 'reopen') {
                reopen_score($pdo, $judgeId, $teamId);
                $_SESSION['judge_notice'] = 'You can edit this score. It does not count until you submit it again.';
                admin_redirect($pageUrl);
            }
            if (in_array($action, ['add_task', 'assign_task', 'complete_task', 'undo_task'], true)) {
                update_team_task($pdo, $judge, $team, $action, $_POST);
                admin_redirect($pageUrl . '#tasks');
            }
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            $error = $e->getMessage();
        }
    }

    $scores = array_intersect_key(scores_by_judge($pdo, $judgeId), $teams);
    if ($team) {
        $problem = problem_description($pdo, $team['ps_no']);
        $tasks = array_filter(all_judging_tasks($pdo), static fn($task) => task_is_for_team($task, $team));
        $completions = task_completions($pdo);
    }
} catch (PDOException $e) {
    http_response_code(503);
    exit('Judging is unavailable right now. Go back to keep what you typed, then try again in a moment.');
}

$submitted = array_filter($scores, static fn($s) => $s['status'] === 'submitted');
$drafts = array_diff_key($scores, $submitted);
$left = array_diff_key($teams, $submitted);
// Drafts first: they are already started.
uksort($left, static fn($a, $b) => isset($drafts[$b]) <=> isset($drafts[$a]));
$next = $team ? next_team_to_score($teams, $scores, $teamId) : array_key_first($left);

// A phone shows one of these at a time; wider screens show the list beside the rest.
$view = $team ? 'team' : (($_GET['view'] ?? '') === 'scores' ? 'scores' : 'list');
$title = $team ? 'Score ' . $team['team_name'] : 'Judging panel';
$usesPanes = true;
require dirname(__DIR__) . '/includes/admin/head.php';
?>
<a class="skip" href="<?= admin_escape(ltrim($_SERVER['REQUEST_URI'] ?? '', '/')) ?>#main-content">Skip to content</a>
<div class="bench" data-view="<?= $view ?>">
  <?php require dirname(__DIR__) . '/includes/panel/bar.php'; ?>
  <?php if (!$team): ?>
    <nav class="tabs" aria-label="Judging panel">
      <a href="panel/score" <?= $view === 'list' ? 'aria-current="page"' : '' ?>>Teams</a>
      <a href="panel/score?view=scores" <?= $view === 'scores' ? 'aria-current="page"' : '' ?>>My scores</a>
    </nav>
  <?php endif; ?>
  <main class="bench-panes rp-group" id="main-content" tabindex="-1" data-orientation="horizontal"
    data-runtime="<?= admin_asset('assets/js/resizable-panels.js') ?>">
    <script>
      // Use the saved pane sizes before the first paint. admin.js takes over from here.
      try {
        const saved = JSON.parse(localStorage.getItem('rp:judge')).sizes;
        for (const id in saved) document.currentScript.parentElement.style.setProperty('--' + id, parseInt(saved[id]) + 'px');
      } catch {}
    </script>
    <?php
    require dirname(__DIR__) . '/includes/panel/team-list.php';
    echo '<div class="rp-handle"></div>';
    require dirname(__DIR__) . '/includes/panel/' . ($team ? 'team.php' : 'overview.php');
    ?>
  </main>
</div>
</body>
</html>
