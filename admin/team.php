<?php
/** Judging: one team's score, place and judges' remarks. */
require_once dirname(__DIR__) . '/backend/session.php';
require_once dirname(__DIR__) . '/includes/admin/results.php';

$id = (int)(is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$team = $rankings[$id] ?? null;
if (!$team && $error === '') {
    admin_redirect($base . 'admin/ranking');
}
$title = $team['team_name'] ?? 'Team';
$back = ['admin/ranking', 'Team ranking'];
$places = [];
if ($team) {
    $places[] = ['Overall', $team['rank'], count($rankings), 'All teams', 'admin/ranking'];
    foreach ([['In theme', 'theme', 'theme', 'themes'], ['In problem', 'ps_no', 'ps_name', 'problems']] as [$label, $field, $nameField, $page]) {
        foreach (group_rankings($rankings, $field, $nameField) as $group) {
            if (isset($group['teams'][$id])) {
                $places[] = [$label, $group['teams'][$id]['rank'], count($group['teams']), $group['name'], group_url($page, $group['key'])];
            }
        }
    }
    $count = count($team['scores']);
}
require dirname(__DIR__) . '/includes/admin/head.php';
require dirname(__DIR__) . '/includes/admin/navigation.php';
?>
<main class="app-main narrow" id="main-content" tabindex="-1">
  <div class="heading"><div>
    <h1><?= admin_escape($title) ?></h1>
    <?php if ($team): ?><p class="muted"><?= admin_escape($team['college'] . ' · ' . $team['public_id']) ?></p><?php endif; ?>
  </div></div>
  <?php if (!results_missing($rankings, $error)): ?>
    <div class="received">
      <p><?php if ($count): ?><b class="num"><?= result_score($team['average']) ?></b> out of 100 · <?php endif; ?><?= $count ?> of <?= max(count($judges), $count) ?> judges scored</p>
      <?= result_bar($team['average']) ?>
    </div>
    <section aria-labelledby="places">
      <h2 id="places">Place</h2>
      <ul class="panel links">
        <?php foreach ($places as [$label, $rank, $of, $name, $url]): ?>
          <li><a href="<?= admin_escape($url) ?>">
            <span><small><?= $label ?></small> <strong><?= admin_escape($name) ?></strong></span>
            <?php if ($rank): ?><b class="num"><?= $rank ?> <small>of <?= $of ?></small></b><?php endif; ?>
            <?= admin_icon('ChevronLeft') ?>
          </a></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php if ($count): ?>
      <section aria-labelledby="judge-scores">
        <h2 id="judge-scores">Judges</h2>
        <ul class="panel people judge-scores">
          <?php foreach ($team['scores'] as $score): ?>
            <li>
              <div><strong><?= admin_escape($score['judge_name']) ?></strong></div>
              <span class="num"><b><?= (int)$score['total_score'] ?></b> / 100</span>
              <?php if ((string)$score['remarks'] !== ''): ?><p class="remark"><?= nl2br(admin_escape($score['remarks'])) ?></p><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
      <section aria-labelledby="criteria">
        <h2 id="criteria">Average by criterion</h2>
        <div class="panel criteria">
          <?php foreach (JUDGING_CRITERIA as $key => [$name, $max]): $value = array_sum(array_column($team['scores'], 'score_' . $key)) / $count; ?>
            <div class="score-line">
              <span><?= $name ?></span> <span class="num"><b><?= number_format($value, 1) ?></b> / <?= $max ?></span>
              <div class="meter" aria-hidden="true"><i style="width:<?= round($value / $max * 100) ?>%"></i></div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
  <?php endif; ?>
</main>
</div>
</body>
</html>
