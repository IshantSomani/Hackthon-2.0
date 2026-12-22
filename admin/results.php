<?php
/** Judging: who leads, and a link to each judging page. */
require_once dirname(__DIR__) . '/backend/session.php';
require_once dirname(__DIR__) . '/includes/admin/results.php';

$title = 'Judging';
$back = null;
// Count only active judges, so a removed judge's old scores cannot push this past 100%.
$activeIds = array_column($judges, 'id');
$expected = count($rankings) * count($judges);
$received = 0;
foreach ($rankings as $team) {
    $received += count(array_intersect(array_column($team['scores'], 'judge_id'), $activeIds));
}
$themes = group_rankings($rankings, 'theme', 'theme');
$problems = group_rankings($rankings, 'ps_no', 'ps_name');

// [label, ranked items, name field, page listing them all]
$leaders = [['Top team', $rankings, 'team_name', 'admin/ranking'], ['Top theme', $themes, 'name', 'admin/themes']];
$categories = array_unique(array_filter(array_column($rankings, 'category')));
sort($categories);
foreach (count($categories) > 1 ? $categories : [] as $category) {
    $inCategory = array_filter($rankings, static fn($t) => $t['category'] === $category);
    $leaders[] = ['Top ' . mb_strtolower($category) . ' team', rank_by_average($inCategory, 'team_name'), 'team_name', 'admin/ranking?category=' . rawurlencode($category)];
}
$count = static fn(int $n, string $noun) => $n . ' ' . $noun . ($n === 1 ? '' : 's');

require dirname(__DIR__) . '/includes/admin/head.php';
require dirname(__DIR__) . '/includes/admin/navigation.php';
?>
<main class="app-main narrow" id="main-content" tabindex="-1">
  <div class="heading"><div><h1>Judging</h1></div></div>
  <?php if (!results_missing($rankings, $error)): ?>
    <?php if (!$judges): ?>
      <p class="notice">No active judges yet. <a href="admin/judges">Add judges</a> so they can start scoring.</p>
    <?php else: ?>
      <div class="received">
        <p><b class="num"><?= $received ?></b> of <?= $count($expected, 'score') ?> received</p>
        <div class="meter" aria-hidden="true"><i style="width:<?= $expected ? min(100, round($received / $expected * 100)) : 0 ?>%"></i></div>
      </div>
    <?php endif; ?>

    <section aria-labelledby="leading">
      <h2 id="leading">Leading now</h2>
      <ul class="panel links">
        <?php foreach ($leaders as [$label, $ranked, $field, $all]):
            $names = leader_names($ranked, $field);
            $id = array_key_first($ranked);
            $isTied = count(array_filter($ranked, static fn($item) => $item['rank'] === 1)) !== 1;
            $url = $isTied ? $all : ($field === 'name' ? group_url('themes', $ranked[$id]['key']) : 'admin/team?id=' . $id);
        ?>
          <li><a href="<?= admin_escape($url) ?>">
            <span><small><?= admin_escape($label) ?></small> <strong><?= admin_escape($names ?: 'No scores yet') ?></strong></span>
            <?php if ($names): ?><b class="num"><?= result_score($ranked[$id]['average']) ?></b><?php endif; ?>
            <?= admin_icon('ChevronLeft') ?>
          </a></li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>

  <?php
  $pages = ['Rankings' => $rankings ? [
      ['ranking', 'Team ranking', $count(count($rankings), 'team')],
      ['themes', 'Themes', $count(count($themes), 'theme')],
      ['problems', 'Problems', $count(count($problems), 'problem')],
  ] : [], 'Set up' => [
      ['judges', 'Judges', $count(count($judges), 'active judge')],
      ['tasks', 'Tasks', 'Checklist for judges'],
  ]];
  foreach (array_filter($pages) as $heading => $links): ?>
    <section class="in-sidebar" aria-label="<?= $heading ?>">
      <h2><?= $heading ?></h2>
      <ul class="panel links">
        <?php foreach ($links as [$page, $name, $note]): ?>
          <li><a href="admin/<?= $page ?>"><strong><?= $name ?></strong> <span class="muted"><?= $note ?></span> <?= admin_icon('ChevronLeft') ?></a></li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endforeach; ?>

  <?php if ($rankings): ?>
    <section aria-labelledby="download">
      <h2 id="download">Download</h2>
      <form class="downloads" method="post" action="api/export_rankings">
        <?= admin_token() ?>
        <button type="submit"><?= admin_icon('DownloadDown') ?> Rankings (CSV)</button>
        <button type="submit" formaction="api/export_judges"><?= admin_icon('DownloadDown') ?> Judge sheets (ZIP)</button>
      </form>
    </section>
  <?php endif; ?>
</main>
</div>
</body>
</html>
