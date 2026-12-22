<?php
/** The Themes and Problems pages: a list of groups, or one group's teams. Needs $groups and $isTheme. */
$page = $isTheme ? 'themes' : 'problems';
$name = is_string($_GET['name'] ?? null) ? mb_strtoupper(trim($_GET['name'])) : '';
$group = $groups[$name] ?? null;
if ($name !== '' && !$group && $error === '') {
    admin_redirect($base . 'admin/' . $page);
}
$title = $group['name'] ?? ($isTheme ? 'Themes' : 'Problems');
if ($group) {
    $back = ['admin/' . $page, $isTheme ? 'Themes' : 'Problems'];
}
require __DIR__ . '/head.php';
require __DIR__ . '/navigation.php';
?>
<main class="app-main <?= $group ? '' : 'narrow' ?>" id="main-content" tabindex="-1">
  <div class="heading"><div>
    <h1><?= admin_escape($title) ?></h1>
    <p class="muted"><?php
      if ($group) {
          echo ($isTheme ? '' : admin_escape($group['key']) . ' · ') . $group['scored'] . ' of ' . count($group['teams'])
              . (count($group['teams']) === 1 ? ' team scored' : ' teams scored')
              . ($isTheme && $group['average'] !== null ? ' · Average ' . number_format($group['average'], 1) : '');
      } else {
          echo $isTheme ? 'Best first, by the average of each theme’s scored teams.' : 'The top team for each problem.';
      }
    ?></p>
  </div></div>
  <?php if (results_missing($rankings, $error)): ?>
  <?php elseif ($group): ?>
    <?php result_table($group['teams'], $isTheme ? ['ps_name' => 'Problem'] : ['college' => 'College'], 'Teams in ' . $group['name'] . ', best first'); ?>
  <?php else: ?>
    <?php $isTheme
        ? list_tools('Theme or team', 'Search by theme or team', [], ['' => 'Best first', '-score' => 'Lowest score', 'name' => 'Theme name'])
        : list_tools('Problem or team', 'Search by problem code, problem name or team', ['theme' => ['Theme', theme_options($rankings)]],
            ['' => 'Problem code', 'score' => 'Highest score', '-score' => 'Lowest score', 'name' => 'Problem name']); ?>
    <ol class="panel links" data-list>
      <?php foreach ($groups as $item):
          $top = leader_names($item['teams'], 'team_name');
          $value = $isTheme ? $item['average'] : reset($item['teams'])['average'];
      ?>
        <li <?= list_item([
            'name' => $item['name'], 'theme' => trim((string)reset($item['teams'])['theme']), 'score' => $value ?? '',
            'search' => implode(' ', [$item['key'], $item['name'], ...array_column($item['teams'], 'team_name'), ...array_column($item['teams'], 'public_id')]),
        ]) ?>><a href="<?= admin_escape(group_url($page, $item['key'])) ?>">
          <?php if ($isTheme): ?><span class="place num"><?= $item['rank'] ?? '–<span class="sr-only"> not ranked</span>' ?></span><?php endif; ?>
          <span>
            <?php if (!$isTheme): ?><small><?= admin_escape($item['key']) ?></small> <?php endif; ?>
            <strong><?= admin_escape($item['name']) ?></strong>
            <span class="muted"><?= $top ? 'Top team: ' . admin_escape($top) : 'No scores yet' ?></span>
            <?= result_bar($value) ?>
          </span>
          <?php if ($value !== null): ?><b class="num"><?= result_score($value) ?></b><?php endif; ?>
          <?= admin_icon('ChevronLeft') ?>
        </a></li>
      <?php endforeach; ?>
    </ol>
    <p class="panel empty" id="list-empty" hidden>No matches.</p>
  <?php endif; ?>
</main>
</div>
</body>
</html>
