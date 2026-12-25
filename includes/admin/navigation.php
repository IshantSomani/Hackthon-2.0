<?php
$failedMessages = 0;
try {
    $failedMessages = (int)get_db()->query("SELECT COUNT(*) FROM message_queue WHERE status IN ('failed', 'held')")->fetchColumn();
} catch (Throwable $e) {
    // The page itself reports database problems.
}
?>
<a class="skip" href="<?= admin_escape(ltrim($_SERVER['REQUEST_URI'] ?? '', '/')) ?>#main-content">Skip to content</a>
<?php /* On a phone the bar shows where you are: the page name, or the way back from a page inside it. */ ?>
<div class="app <?= isset($back) ? 'is-inner' : '' ?>">
<header class="app-side">
  <?php if (isset($back)): ?>
    <a class="back" href="<?= $back[0] ?>"><?= admin_icon('ChevronLeft', 20) ?> <?= admin_escape($back[1]) ?></a>
  <?php endif; ?>
  <div class="app-brand">
    <img src="assets/img/su-hackathon-logo-96.webp" width="96" height="96" alt="">
    <span class="app-name">SU_Hackathon admin</span>
    <span class="app-page" aria-hidden="true"><?= admin_escape($title) ?></span>
  </div>
  <?php $judgingPages = ['ranking' => 'Team ranking', 'themes' => 'Themes', 'problems' => 'Problems', 'judges' => 'Judges', 'tasks' => 'Tasks', 'team' => null]; ?>
  <nav class="app-nav" aria-label="Administration">
    <?php foreach ([
        'dashboard' => ['Teams', 'GridDashboard02'],
        'results' => ['Judging', 'Trophy'],
        'challenges' => ['Tracks', 'LayerThree'],
        'messages' => ['Messages', 'Envelope'],
        'rate-limits' => ['Limits', 'Clock'],
    ] as $route => [$label, $icon]):
        $page = basename($script, '.php');
        $isCurrent = $page === $route || ($route === 'results' && array_key_exists($page, $judgingPages));
    ?>
      <a href="admin/<?= $route ?>" <?= $isCurrent ? 'aria-current="' . ($page === $route ? 'page' : 'true') . '"' : '' ?>>
        <?= admin_icon($icon, 22) ?>
        <?= $label ?>
        <?php if ($route === 'messages' && $failedMessages): ?><span class="nav-count"><?= $failedMessages ?><span class="sr-only"> need attention</span></span><?php endif; ?>
      </a>
      <?php if ($isCurrent && $route === 'results'): /* Wide screens list the judging pages under Judging. */ ?>
        <div class="app-subnav">
          <?php foreach (array_filter($judgingPages) as $inner => $name): ?>
            <a href="admin/<?= $inner ?>" <?= $page === $inner ? 'aria-current="page"' : ($page === 'team' && $inner === 'ranking' ? 'aria-current="true"' : '') ?>><?= $name ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>
  <form method="post" action="<?= admin_escape($dashboardUrl) ?>">
    <?= admin_token() ?>
    <button class="quiet" name="action" value="logout" title="Sign out"><?= admin_icon('LogOutRight', 20) ?> <span class="label">Sign out</span></button>
  </form>
</header>
