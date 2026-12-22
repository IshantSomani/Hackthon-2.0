<?php
/** One team: its brief and tasks, then the score. Needs $team, $score data and $judge from panel/score.php. */
$score = $scores[$teamId] ?? null;
$isDone = isset($submitted[$teamId]);
$doneBy = [];
foreach ($tasks as $task) {
    $doneBy[$task['id']] = array_column(array_filter($completions[(int)$task['id']] ?? [],
        static fn($c) => (int)$c['registration_id'] === $teamId), 'judge_name');
}
?>
<section class="rp-panel bench-brief" data-id="brief" data-fill data-min="320" aria-label="Team">
  <div class="pane">
    <nav class="team-nav" aria-label="Teams">
      <a class="back" href="panel/score"><?= admin_icon('ChevronLeft', 16) ?> All teams</a>
      <a class="button quiet" href="panel/score#list-search" title="Search teams"><?= admin_icon('Search', 20) ?><span class="sr-only">Search teams</span></a>
      <?php /* admin.js links these to the teams before and after this one in the judge's own filtered list. */ ?>
      <a class="button" id="team-prev" hidden><?= admin_icon('ChevronLeft', 20) ?></a>
      <a class="button" id="team-next" hidden><?= admin_icon('ChevronLeft', 20) ?></a>
    </nav>
    <div class="heading">
      <div>
        <h1><?= admin_escape($team['team_name']) ?></h1>
        <p class="muted"><?= admin_escape($team['college']) ?> · <?= admin_escape($team['public_id']) ?></p>
      </div>
      <span class="badge <?= $isDone ? 'good' : ($score ? 'todo' : '') ?>"><?= $isDone ? 'Submitted' : ($score ? 'Draft' : 'Not scored') ?></span>
    </div>
    <?php if ($error): ?><p class="alert" role="alert"><?= admin_escape($error) ?></p><?php endif; ?>
    <?php if ($notice): ?><p class="notice good" role="status"><?= admin_escape($notice) ?></p><?php endif; ?>
    <div class="brief">
      <p class="muted"><?= admin_escape($team['ps_no'] . ' · ' . $team['theme']) ?></p>
      <h2><?= admin_escape($team['ps_name']) ?></h2>
      <p><?= $problem !== '' ? nl2br(admin_escape($problem)) : 'No description for this problem.' ?></p>
      <?php if (preg_match('~^https?://~i', (string)$team['github'])): ?>
        <a class="file" href="<?= admin_escape($team['github']) ?>" target="_blank" rel="noopener noreferrer">Team’s code <?= admin_icon('ExternalLinkSquare', 16) ?></a>
      <?php endif; ?>
    </div>
    <details class="editor" id="tasks">
      <summary>
        <strong>Tasks</strong>
        <span class="muted"><?= $tasks ? count(array_filter($doneBy)) . ' of ' . count($tasks) . ' done' : 'None yet' ?></span>
        <span class="chevron"><?= admin_icon('ChevronDown') ?></span>
      </summary>
      <div class="task-list">
        <?php foreach ($tasks as $task): $by = $doneBy[$task['id']]; $mine = in_array($judge['name'], $by, true); ?>
          <div class="task <?= $by ? 'done' : '' ?>">
            <div>
              <?php if ($task['task_name']): ?><strong><?= admin_escape($task['task_name']) ?></strong><?php endif; ?>
              <p><?= nl2br(admin_escape($task['description'])) ?></p>
              <?php if ($by): ?><p class="task-by"><?= admin_icon('CheckTickCircle', 16) ?> Done, checked by <?= admin_escape(implode(', ', $by)) ?></p><?php endif; ?>
            </div>
            <?php if (!$isDone && (!$by || $mine)): ?>
              <form method="post" action="panel/score?team=<?= $teamId ?>" data-task-form>
                <?= admin_token() ?>
                <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
                <?php if ($task['assigned_registration_id'] === null): ?>
                  <button name="action" value="assign_task" data-confirm="Give this task to <?= admin_escape($team['team_name']) ?> only? Other teams will stop seeing it.">Assign to team</button>
                <?php elseif ($mine): ?>
                  <button class="quiet" name="action" value="undo_task">Undo</button>
                <?php else: ?>
                  <button name="action" value="complete_task">Mark done</button>
                <?php endif; ?>
              </form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
        <?php if (!$isDone): ?>
          <form class="task-add" method="post" action="panel/score?team=<?= $teamId ?>" data-task-form>
            <?= admin_token() ?>
            <label>New task for this team
              <input name="description" maxlength="500" required placeholder="e.g. Works offline">
            </label>
            <button name="action" value="add_task">Add task</button>
          </form>
        <?php elseif (!$tasks): ?>
          <p class="muted">No tasks for this team.</p>
        <?php endif; ?>
      </div>
    </details>
    <script>document.querySelector('#tasks').open = matchMedia('(width >= 75em)').matches;</script>
  </div>
</section>
<div class="rp-handle"></div>
<section class="rp-panel bench-score" data-id="score" data-label="Score" data-size="460" data-min="400" data-max="640" aria-label="Your score">
  <div class="pane">
    <?php if ($isDone): ?>
      <section class="score-card" aria-label="Your score">
        <p class="score-final"><b class="num"><?= (int)$score['total_score'] ?></b> of 100</p>
        <?php require __DIR__ . '/score-details.php'; ?>
        <form class="score-bar" method="post" action="panel/score?team=<?= $teamId ?>">
          <?= admin_token() ?>
          <button name="action" value="reopen">Edit score</button>
          <a class="button primary" <?= $next ? 'data-next' : '' ?> href="panel/score<?= $next ? '?team=' . $next : '?view=scores' ?>"><?= $next ? 'Next team' : 'My scores' ?></a>
        </form>
      </section>
    <?php else: ?>
      <form class="score-card" id="score-form" method="post" action="panel/score?team=<?= $teamId ?>">
        <?= admin_token() ?>
        <input type="hidden" name="next" id="next-team">
        <?php foreach (JUDGING_CRITERIA as $key => [$name, $max, $text]):
            $value = $input['score'][$key] ?? ($score ? (string)(int)$score['score_' . $key] : '0');
        ?>
          <div class="criterion" data-max="<?= $max ?>">
            <label for="score-<?= $key ?>"><?= $name ?> <small><?= $text ?></small></label>
            <div class="stepper">
              <button type="button" data-step="-1" aria-label="One less for <?= $name ?>" hidden><?= admin_icon('Minus', 18) ?></button>
              <input id="score-<?= $key ?>" name="score[<?= $key ?>]" type="number" inputmode="numeric" min="0" max="<?= $max ?>" step="1" placeholder="–" required value="<?= admin_escape(is_string($value) ? $value : '') ?>">
              <button type="button" data-step="1" aria-label="One more for <?= $name ?>" hidden><?= admin_icon('Plus', 18) ?></button>
              <span class="muted num">/ <?= $max ?></span>
            </div>
            <input class="slider" type="range" min="0" max="<?= $max ?>" tabindex="-1" aria-hidden="true" hidden>
          </div>
        <?php endforeach; ?>
        <label class="remarks">Remarks <span class="optional">(optional)</span>
          <textarea name="remarks" rows="3" maxlength="5000" placeholder="What worked well, and what could be better"><?= admin_escape($input['remarks'] ?? $score['remarks'] ?? '') ?></textarea>
        </label>
        <div class="score-bar">
          <p><output id="score-total" class="num"><?= (int)($score['total_score'] ?? 0) ?></output> <span class="muted">/ 100</span></p>
          <button name="action" value="draft">Save draft</button>
          <button class="primary" name="action" value="submit">Submit score</button>
        </div>
      </form>
    <?php endif; ?>
  </div>
</section>
