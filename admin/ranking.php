<?php
/** Judging: every team, best first. */
require_once dirname(__DIR__) . '/backend/session.php';
require_once dirname(__DIR__) . '/includes/admin/results.php';

$title = 'Team ranking';
$categories = array_unique(array_filter(array_column($rankings, 'category')));
sort($categories);
$category = in_array($_GET['category'] ?? '', $categories, true) ? $_GET['category'] : '';
$shown = $category === '' ? $rankings
    : rank_by_average(array_filter($rankings, static fn($t) => $t['category'] === $category), 'team_name');

require dirname(__DIR__) . '/includes/admin/head.php';
require dirname(__DIR__) . '/includes/admin/navigation.php';
?>
<main class="app-main" id="main-content" tabindex="-1">
  <div class="heading"><div>
    <h1>Team ranking</h1>
    <p class="muted">Average score out of 100. Drafts do not count.</p>
  </div></div>
  <?php if (!results_missing($rankings, $error)): ?>
    <?php if (count($categories) > 1): ?>
      <nav class="tabs" aria-label="Category">
        <?php foreach (['', ...$categories] as $choice): ?>
          <a href="admin/ranking<?= $choice === '' ? '' : '?category=' . rawurlencode($choice) ?>" <?= $choice === $category ? 'aria-current="page"' : '' ?>><?= admin_escape($choice ?: 'All') ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
    <?php list_tools('Name, ID, college or problem', 'Search by team name, registration ID, college or problem',
        ['theme' => ['Theme', theme_options($shown)]],
        ['' => 'Best first', '-score' => 'Lowest score', 'name' => 'Team name', 'reference' => 'Registration ID', 'problem' => 'Problem']); ?>
    <?php result_table($shown, ['theme' => 'Theme', 'ps_no' => 'Problem'], ($category ?: 'All') . ' teams, best first'); ?>
    <p class="panel empty" id="list-empty" hidden>No matching teams.</p>
  <?php endif; ?>
</main>
</div>
</body>
</html>
