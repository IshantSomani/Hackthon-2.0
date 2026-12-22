<?php
/** Every team to score. Needs $teams, $scores, $drafts, $submitted, $left, $next and $teamId. */
$percent = $teams ? (int)floor(count($submitted) / count($teams) * 100) : 0;
?>
<section class="rp-panel bench-list" data-id="list" data-label="Team list" data-size="304" data-min="248" data-max="420" aria-label="Teams">
  <div class="pane">
    <div class="bench-progress">
      <p><b class="num"><?= count($submitted) ?></b> of <?= count($teams) ?> submitted <span class="num"><?= $percent ?>%</span></p>
      <div class="meter" aria-hidden="true"><i style="width:<?= $percent ?>%"></i></div>
      <?php if ($next !== null && !$teamId): ?>
        <a class="button primary" href="panel/score?team=<?= $next ?>"><?= isset($drafts[$next]) ? 'Finish draft' : ($scores ? 'Score next team' : 'Start scoring') ?></a>
      <?php elseif ($teams && !$left): ?>
        <p class="notice good">You have scored every team.</p>
      <?php endif; ?>
    </div>
    <?php if (!$teams): ?>
      <p class="empty">No teams to score yet. They appear here once the organisers select them.</p>
    <?php else: ?>
      <?php list_tools('Name, ID, college or problem', 'Search by team name, registration ID, college or problem',
          ['theme' => ['Theme', theme_options($teams)]],
          ['' => 'To score first', 'name' => 'Team name', 'reference' => 'Registration ID', 'problem' => 'Problem', 'score' => 'Highest score', '-score' => 'Lowest score'],
          ['status' => ['Show', ['left' => 'To score (' . count($left) . ')', 'done' => 'Scored (' . count($submitted) . ')']]]); ?>
      <div class="list" data-list="judge-list">
        <?php foreach (array_keys($left + $teams) as $id):
            $item = $teams[$id];
            $done = isset($submitted[$id]);
        ?>
          <a class="row bench-row" href="panel/score?team=<?= $id ?>" <?= $id === $teamId ? 'aria-current="page"' : '' ?>
            <?= list_item([
                'name' => $item['team_name'], 'reference' => $item['public_id'], 'problem' => $item['ps_no'], 'theme' => trim((string)$item['theme']),
                'status' => $done ? 'done' : 'left', 'score' => $done ? (int)$scores[$id]['total_score'] : '',
                'search' => implode(' ', [$item['team_name'], $item['public_id'], $item['college'], $item['ps_no'], $item['ps_name'], $item['theme']]),
            ]) ?>>
            <strong><?= admin_escape($item['team_name']) ?></strong>
            <?php if ($done): ?>
              <b class="num"><?= (int)$scores[$id]['total_score'] ?><span class="sr-only"> of 100, submitted</span></b>
            <?php elseif (isset($drafts[$id])): ?>
              <span class="badge todo">Draft</span>
            <?php endif; ?>
            <span class="muted"><?= admin_escape($item['public_id'] . ' · ' . $item['ps_no']) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
      <p class="empty" id="list-empty" hidden>No matching teams.</p>
    <?php endif; ?>
  </div>
</section>
