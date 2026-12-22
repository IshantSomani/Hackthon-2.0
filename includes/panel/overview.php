<?php
/** The judge's own scores at a glance. Needs $teams, $scores, $submitted, $drafts and $left. */
$totals = array_map(static fn($id) => (int)$scores[$id]['total_score'], array_keys($submitted));
$mine = array_intersect_key($scores, $submitted);
uasort($mine, static fn($a, $b) => $b['total_score'] <=> $a['total_score']);
?>
<section class="rp-panel bench-overview" data-id="overview" data-fill data-min="400" aria-label="My scores">
  <div class="pane">
    <h1>My scores</h1>
    <?php if (!$mine): ?>
      <p class="muted">Your submitted scores appear here. <?= $teams ? 'Choose a team to start.' : '' ?></p>
    <?php else: ?>
      <dl class="stats">
        <div><dt>Average</dt><dd class="num"><?= round(array_sum($totals) / count($totals), 1) ?></dd></div>
        <div><dt>Highest</dt><dd class="num"><?= max($totals) ?></dd></div>
        <div><dt>Lowest</dt><dd class="num"><?= min($totals) ?></dd></div>
        <div><dt>Drafts</dt><dd class="num"><?= count($drafts) ?></dd></div>
      </dl>
      <h2 id="mine">Submitted, highest first <span class="muted">out of 100</span></h2>
      <ol class="bars" aria-labelledby="mine">
        <?php foreach ($mine as $id => $score): ?>
          <li>
            <a href="panel/score?team=<?= $id ?>">
              <span><?= admin_escape($teams[$id]['team_name']) ?></span> <b class="num"><?= (int)$score['total_score'] ?></b>
              <i class="bar" aria-hidden="true" style="--value:<?= (int)$score['total_score'] ?>%"></i>
            </a>
          </li>
        <?php endforeach; ?>
      </ol>
      <p class="hint">Open a team to see its points or change its score.</p>
    <?php endif; ?>
  </div>
</section>
