<?php
/** Loads the scores for every results page, and the lists those pages share. */
if (!is_admin_logged_in()) {
    admin_redirect($loginUrl);
}
require_once dirname(__DIR__, 2) . '/backend/judging/judging.php';

$error = '';
$rankings = $judges = [];
try {
    $pdo = get_db();
    $rankings = team_rankings($pdo);
    $judges = array_filter(judge_accounts($pdo), static fn($j) => $j['is_active']);
} catch (PDOException $e) {
    http_response_code(503);
    $error = 'Could not load the scores. Check the database connection and try again.';
}
$back = ['admin/results', 'Judging'];

function result_score(?float $score): string
{
    return $score === null ? '–<span class="sr-only"> no score</span>' : number_format($score, 1);
}

function result_bar(?float $score): string
{
    return $score === null ? '' : '<i class="bar" aria-hidden="true" style="--value:' . $score . '%"></i>';
}

function group_url(string $page, string $key): string
{
    return 'admin/' . $page . '?name=' . rawurlencode($key);
}

/** Says why a results page is empty, or returns false when there are teams to show. */
function results_missing(array $rankings, string $error): bool
{
    if ($error !== '') {
        echo '<p class="alert" role="alert">' . admin_escape($error) . '</p>';
    } elseif (!$rankings) {
        echo '<p class="panel empty">No teams to judge yet. A team appears here once its first payment is verified and it is selected.</p>';
    }
    return $error !== '' || !$rankings;
}

/**
 * Ranked teams. $columns is field => heading: a wide screen shows them all, a phone shows
 * the first under the team name. Roles are written out because a phone lays the rows out as
 * grids, which would otherwise stop some screen readers from treating this as a table.
 */
function result_table(array $teams, array $columns, string $caption): void
{
    $first = array_key_first($columns);
    ?>
    <table class="panel result-table" role="table">
      <caption class="sr-only"><?= admin_escape($caption) ?></caption>
      <thead role="rowgroup">
        <tr role="row">
          <th role="columnheader" scope="col">Rank</th>
          <th role="columnheader" scope="col">Team</th>
          <?php foreach ($columns as $heading): ?><th role="columnheader" scope="col" class="extra"><?= $heading ?></th><?php endforeach; ?>
          <th role="columnheader" scope="col" class="num">Score</th>
        </tr>
      </thead>
      <tbody role="rowgroup" data-list>
        <?php foreach ($teams as $id => $team): ?>
          <tr role="row" <?= list_item([
              'name' => $team['team_name'], 'reference' => $team['public_id'], 'problem' => $team['ps_no'], 'theme' => trim((string)$team['theme']),
              'score' => $team['average'] ?? '',
              'search' => implode(' ', [$team['team_name'], $team['public_id'], $team['college'], $team['ps_no'], $team['ps_name'], $team['theme']]),
          ]) ?>>
            <td role="cell" class="place num"><?= $team['rank'] ?? '–<span class="sr-only"> not ranked</span>' ?></td>
            <td role="cell">
              <a href="admin/team?id=<?= (int)$id ?>"><?= admin_escape($team['team_name']) ?></a>
              <span class="muted note"><?= admin_escape($team[$first]) ?></span>
              <?= result_bar($team['average']) ?>
            </td>
            <?php foreach ($columns as $field => $heading): ?><td role="cell" class="extra"><?= admin_escape($team[$field]) ?></td><?php endforeach; ?>
            <td role="cell" class="score num"><?= result_score($team['average']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php
}
