<?php
require_once dirname(__DIR__) . '/backend/session.php';
if (!is_admin_logged_in()) {
    admin_redirect($loginUrl);
}

require_once dirname(__DIR__) . '/backend/db.php';
require_once dirname(__DIR__) . '/backend/admin/teams.php';
$error = '';
$rows = $teamMessages = [];
$activeId = (int)($_SESSION['active_team'] ?? 0);
unset($_SESSION['active_team']);

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        if (!valid_admin_token()) {
            http_response_code(403);
            $error = 'Your form expired. Refresh the page and try again.';
        } elseif ($action === 'logout') {
            logout_admin();
            admin_redirect($loginUrl);
        } else {
            $id = (int)($_POST['id'] ?? 0);
            update_team(get_db(), $id, $action);
            if ($id > 0) {
                $_SESSION['active_team'] = $id;
                admin_redirect($dashboardUrl . '#team-' . $id);
            }
            admin_redirect($dashboardUrl);
        }
    }
    $rows = registered_teams(get_db());
    $teamMessages = messages_by_team(get_db());
} catch (PDOException $e) {
    http_response_code(503);
    $error = 'Registration data is unavailable. Check the database connection and try again.';
}

$title = 'Teams';
require dirname(__DIR__) . '/includes/admin/head.php';
?>
<?php require dirname(__DIR__) . '/includes/admin/navigation.php'; ?>
<main class="app-main" id="main-content" tabindex="-1">
  <div class="heading">
    <div>
      <h1>Teams</h1>
      <p class="muted"><?= count($rows) ?> registered</p>
    </div>
    <div class="actions">
      <form id="team-exports" method="post" action="api/export_csv">
        <?= admin_token() ?>
        <input type="hidden" name="team_ids" value="<?= admin_escape(implode(',', array_column($rows, 'id'))) ?>">
        <details class="menu">
          <summary class="button"><?= admin_icon('DownloadDown') ?> Export</summary>
          <div class="menu-items">
            <button type="submit" <?= !$rows ? 'disabled' : '' ?>><?= admin_icon('File') ?> Team list (CSV)</button>
            <button type="submit" formaction="api/export_zip" <?= !$rows ? 'disabled' : '' ?>><?= admin_icon('Package01') ?> List and files (ZIP)</button>
          </div>
        </details>
      </form>
      <a class="button primary" href="register"><?= admin_icon('Plus') ?> Add team</a>
    </div>
  </div>
  <?php if ($error): ?>
    <p role="alert" class="alert"><?= admin_escape($error) ?> <a href="<?= admin_escape($dashboardUrl) ?>">Reload</a></p>
  <?php elseif (!$rows): ?>
    <p class="panel empty">No teams have registered yet.</p>
  <?php else: $stepCounts = array_count_values(array_map('team_step', $rows)); ?>
    <div class="steps-overview" role="group" aria-label="Show teams by progress">
      <?php foreach (TEAM_STEPS as $step => [$label, $kind]): $count = $stepCounts[$step] ?? 0; ?>
        <button type="button" class="step-filter <?= $count ? $kind : '' ?>" data-step="<?= $step ?>" aria-pressed="false"><b><?= $count ?></b> <?= $label ?></button>
      <?php endforeach; ?>
    </div>
    <section class="panel directory" aria-label="Team directory">
      <div class="toolbar">
        <div class="admin-search">
          <?= admin_icon('Search') ?>
          <input type="search" id="team-search" placeholder="Search" aria-label="Search by team leader or member name, mobile number, team, registration ID or college" hidden>
        </div>
        <button type="button" id="show-filters" aria-expanded="false" aria-controls="team-filters" hidden><?= admin_icon('FilterFunnel') ?> Filters <span class="filter-count" hidden></span></button>
        <div class="team-filters" id="team-filters" role="group" aria-label="Filter teams" hidden>
          <label>Payment status
            <select id="filter-payment" data-filter="payment">
              <option value="">All payments</option>
            </select>
          </label>
          <label>Selected
            <select id="filter-selected" data-filter="selected">
              <option value="">All teams</option>
              <option value="1">Selected</option>
              <option value="0">Not selected</option>
            </select>
          </label>
          <label>Confirmed
            <select id="filter-confirmed" data-filter="confirmed">
              <option value="">All teams</option>
              <option value="1">Confirmed</option>
              <option value="0">Not confirmed</option>
            </select>
          </label>
          <label>Problem statement
            <select id="filter-problem" data-filter="problem">
              <option value="">All problem statements</option>
            </select>
          </label>
        </div>
        <p class="muted team-count"><span id="team-count" aria-live="polite"><?= count($rows) ?> teams</span> <button type="button" class="quiet" id="clear-filters" hidden>Clear all</button></p>
      </div>
      <?php foreach ($rows as $r): ?>
        <?php require dirname(__DIR__) . '/includes/admin/team.php'; ?>
      <?php endforeach; ?>
      <p class="empty" id="no-results" hidden>No matching teams. Try another search or clear the filters.</p>
    </section>
  <?php endif; ?>
</main>
</div>
</body>
</html>
<?php
if (!$error) {
    send_messages_after_response(get_db());
}
