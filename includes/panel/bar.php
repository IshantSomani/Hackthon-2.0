<?php /** Top bar of the judging panel, and the scoring guide it opens. Needs $judge. */ ?>
<header class="bench-bar">
  <a class="app-brand" href="panel/score" title="All teams">
    <img src="assets/img/su-hackathon-logo-96.webp" width="96" height="96" alt="All teams">
    <span><?= admin_escape($judge['name']) ?><small><?= admin_escape($judge['expertise'] ?: 'Judge') ?></small></span>
  </a>
  <button type="button" popovertarget="guide"><?= admin_icon('BulbOn', 18) ?> Guide</button>
  <form method="post" action="panel">
    <?= admin_token() ?>
    <button class="quiet" name="action" value="logout" title="Sign out"><?= admin_icon('LogOutRight', 20) ?> <span class="label">Sign out</span></button>
  </form>
</header>
<section class="guide" id="guide" popover role="dialog" aria-label="Scoring guide">
  <div class="card-head">
    <h2>Scoring guide</h2>
    <button type="button" class="quiet" popovertarget="guide" popovertargetaction="hide">Close</button>
  </div>
  <ul>
    <li><b>Save draft</b> keeps your points. A draft does not count in the results.</li>
    <li><b>Submit score</b> makes it count. To change it, select Edit score and submit again.</li>
    <li><b>Tasks</b> are a shared checklist. They do not change the score.</li>
    <li><b>Remarks</b> are for the organisers. Teams do not see them here.</li>
  </ul>
  <dl>
    <?php foreach (JUDGING_CRITERIA as [$name, $max, $text]): ?>
      <div><dt><?= $name ?></dt> <dd><b class="num"><?= $max ?></b> <?= $text ?></dd></div>
    <?php endforeach; ?>
  </dl>
</section>
