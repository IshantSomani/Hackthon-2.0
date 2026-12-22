<?php
declare(strict_types=1);

/**
 * Judging: judge accounts, scores, tasks and rankings.
 * Used by /panel (judges) and Admin > Judging. The table names come from the
 * 2026 judging panel, so its data still works if those tables are imported.
 */

require_once dirname(__DIR__) . '/db.php';
require_once dirname(__DIR__) . '/rate-limits.php';

/** Points add up to 100. The key is the column suffix in hj_scores. */
const JUDGING_CRITERIA = [
    'problem' => ['Problem understanding', 10, 'Understands the problem and what users need'],
    'innovation' => ['Innovation and creativity', 20, 'Original, creative approach to the solution'],
    'technical' => ['Technical implementation', 20, 'Quality of the code, architecture and build'],
    'feasibility' => ['Practical feasibility', 15, 'Works in the real world and can scale'],
    'ui' => ['Interface and design', 10, 'Visual design and ease of use'],
    'impact' => ['Impact and usefulness', 10, 'Value to people or business'],
    'presentation' => ['Presentation and demo', 10, 'Clear, well-run presentation and demo'],
    'qa' => ['Answers to questions', 5, 'Quality and depth of answers to judges'],
];

const JUDGE_PASSWORD_LENGTH = 8;

/* ---------- Teams ---------- */

/** Teams to judge: selected, with the first payment verified. Keyed by registration ID. */
function judging_teams(PDO $pdo): array
{
    $teams = [];
    foreach ($pdo->query('SELECT id, public_id, team_name, college, category, theme, ps_no, ps_name, github
        FROM registrations WHERE is_selected = 1 AND is_verified = 1 ORDER BY team_name, id') as $team) {
        $teams[(int)$team['id']] = $team;
    }
    return $teams;
}

function problem_description(PDO $pdo, string $number): string
{
    $stmt = $pdo->prepare('SELECT description FROM problem_statements WHERE ps_no = ? ORDER BY id LIMIT 1');
    $stmt->execute([$number]);
    return (string)$stmt->fetchColumn();
}

/* ---------- Judges ---------- */

/** All judge accounts, active first. Old "admin" accounts are left out: admins use the main sign-in. */
function judge_accounts(PDO $pdo): array
{
    return $pdo->query("SELECT id, judge_code, name, expertise, is_active FROM hj_judges
        WHERE type = 'judge' ORDER BY is_active DESC, id")->fetchAll();
}

/** The signed-in judge. Read on every request, so deactivating an account signs it out at once. */
function current_judge(PDO $pdo): ?array
{
    $stmt = $pdo->prepare("SELECT id, judge_code, name, expertise FROM hj_judges
        WHERE id = ? AND type = 'judge' AND is_active = 1");
    $stmt->execute([(int)($_SESSION['su_judge_id'] ?? 0)]);
    return $stmt->fetch() ?: null;
}

function attempt_judge_login(PDO $pdo, string $code, string $password): bool
{
    $stmt = $pdo->prepare("SELECT id, password FROM hj_judges WHERE judge_code = ? AND type = 'judge' AND is_active = 1");
    $stmt->execute([strtoupper(trim($code))]);
    $judge = $stmt->fetch();
    if (!$judge || $password === '') {
        return false;
    }
    // The old panel stored passwords as plain text. Hash one the first time it is used.
    $isHashed = password_get_info($judge['password'])['algo'] !== null;
    if (!($isHashed ? password_verify($password, $judge['password']) : hash_equals($judge['password'], $password))) {
        return false;
    }
    if (!$isHashed) {
        $pdo->prepare('UPDATE hj_judges SET password = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $judge['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['su_judge_id'] = (int)$judge['id'];
    return true;
}

/** Add or change a judge from the admin form. Returns the judge's ID. */
function save_judge(PDO $pdo, array $input): int
{
    $id = (int)($input['id'] ?? 0);
    $code = strtoupper(trim((string)($input['judge_code'] ?? '')));
    $name = trim((string)($input['name'] ?? ''));
    $expertise = trim((string)($input['expertise'] ?? ''));
    $password = (string)($input['password'] ?? '');

    if ($name === '' || mb_strlen($name) > 255 || mb_strlen($expertise) > 255) {
        throw new InvalidArgumentException('Enter the judge’s name (at most 255 characters).');
    }
    if (!$id && !preg_match('/^[A-Z0-9_-]{1,20}$/D', $code)) {
        throw new InvalidArgumentException('Use 1–20 letters, numbers, hyphens or underscores for the judge code.');
    }
    if ((!$id || $password !== '') && strlen($password) < JUDGE_PASSWORD_LENGTH) {
        throw new InvalidArgumentException('Use a password of at least ' . JUDGE_PASSWORD_LENGTH . ' characters.');
    }
    // Finished tasks are recorded by judge name, so two judges cannot share one.
    $stmt = $pdo->prepare('SELECT id FROM hj_judges WHERE (name = ? OR judge_code = ?) AND id <> ?');
    $stmt->execute([$name, $id ? '' : $code, $id]);
    if ($stmt->fetch()) {
        throw new InvalidArgumentException('Another account already uses this name or judge code.');
    }

    if (!$id) {
        $pdo->prepare("INSERT INTO hj_judges (judge_code, name, expertise, type, password, is_active) VALUES (?, ?, ?, 'judge', ?, 1)")
            ->execute([$code, $name, $expertise, password_hash($password, PASSWORD_DEFAULT)]);
        return (int)$pdo->lastInsertId();
    }

    $stmt = $pdo->prepare("SELECT name FROM hj_judges WHERE id = ? AND type = 'judge'");
    $stmt->execute([$id]);
    $oldName = $stmt->fetchColumn();
    if ($oldName === false) {
        throw new InvalidArgumentException('This judge no longer exists. Reload the page.');
    }
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE hj_judges SET name = ?, expertise = ?, is_active = ? WHERE id = ?')
            ->execute([$name, $expertise, isset($input['is_active']) ? 1 : 0, $id]);
        if ($password !== '') {
            $pdo->prepare('UPDATE hj_judges SET password = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
        }
        if ($oldName !== $name) {
            $pdo->prepare('UPDATE hj_task_completions SET judge_name = ? WHERE judge_name = ?')->execute([$name, $oldName]);
            $pdo->prepare('UPDATE hj_tasks SET created_by_name = ? WHERE created_by_name = ?')->execute([$name, $oldName]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $id;
}

/* ---------- Scores ---------- */

/** One judge's scores, keyed by registration ID. */
function scores_by_judge(PDO $pdo, int $judgeId): array
{
    $stmt = $pdo->prepare('SELECT * FROM hj_scores WHERE judge_id = ?');
    $stmt->execute([$judgeId]);
    return array_column($stmt->fetchAll(), null, 'registration_id');
}

/** Save a draft or submit it. Submitted scores must be reopened before they can change. */
function save_score(PDO $pdo, int $judgeId, int $teamId, array $input, bool $submit): void
{
    $values = [];
    foreach (JUDGING_CRITERIA as $key => [$name, $max]) {
        $value = $input['score'][$key] ?? '';
        if (!is_string($value) || !preg_match('/^\d{1,3}$/D', $value) || (int)$value > $max) {
            throw new InvalidArgumentException("Enter a whole number from 0 to $max for “{$name}”.");
        }
        $values['score_' . $key] = (int)$value;
    }
    $values['total_score'] = array_sum($values);
    $values['remarks'] = mb_substr(trim((string)($input['remarks'] ?? '')), 0, 5000);
    $values['status'] = $submit ? 'submitted' : 'draft';

    $stmt = $pdo->prepare('SELECT status FROM hj_scores WHERE judge_id = ? AND registration_id = ?');
    $stmt->execute([$judgeId, $teamId]);
    $status = $stmt->fetchColumn();
    if ($status === 'submitted') {
        throw new InvalidArgumentException('This score is already submitted. Select “Edit score” to change it.');
    }
    $columns = array_keys($values);
    if ($status === false) {
        $sql = 'INSERT INTO hj_scores (' . implode(', ', $columns) . ', judge_id, registration_id) VALUES ('
            . str_repeat('?, ', count($columns)) . '?, ?)';
    } else {
        $sql = 'UPDATE hj_scores SET ' . implode(' = ?, ', $columns) . ' = ? WHERE judge_id = ? AND registration_id = ?';
    }
    $pdo->prepare($sql)->execute([...array_values($values), $judgeId, $teamId]);
}

function reopen_score(PDO $pdo, int $judgeId, int $teamId): void
{
    $pdo->prepare("UPDATE hj_scores SET status = 'draft' WHERE judge_id = ? AND registration_id = ?")->execute([$judgeId, $teamId]);
}

/** The next team this judge has not submitted, starting after $teamId and wrapping round. */
function next_team_to_score(array $teams, array $scores, int $teamId): ?int
{
    $ids = array_keys($teams);
    $start = (int)array_search($teamId, $ids, true) + 1;
    foreach (array_merge(array_slice($ids, $start), array_slice($ids, 0, $start)) as $id) {
        if ($id !== $teamId && ($scores[$id]['status'] ?? '') !== 'submitted') {
            return $id;
        }
    }
    return null;
}

/**
 * Teams by average submitted score, best first. Equal averages share a rank;
 * teams nobody has scored come last with no rank. Each has its judges' "scores".
 */
function team_rankings(PDO $pdo): array
{
    $teams = judging_teams($pdo);
    foreach ($teams as &$team) {
        $team += ['scores' => [], 'average' => null, 'rank' => null];
    }
    unset($team);
    foreach ($pdo->query("SELECT s.*, j.name AS judge_name, j.judge_code FROM hj_scores s
        JOIN hj_judges j ON j.id = s.judge_id WHERE s.status = 'submitted' ORDER BY s.judge_id") as $score) {
        if (isset($teams[(int)$score['registration_id']])) {
            $teams[(int)$score['registration_id']]['scores'][] = $score;
        }
    }
    foreach ($teams as &$team) {
        if ($team['scores']) {
            $team['average'] = round(array_sum(array_column($team['scores'], 'total_score')) / count($team['scores']), 2);
        }
    }
    unset($team);
    return rank_by_average($teams, 'team_name');
}

/** Best "average" first, with a "rank". Equal averages share one; items without an average come last, unranked. */
function rank_by_average(array $items, string $nameField): array
{
    uasort($items, static fn($a, $b) => ($b['average'] ?? -1) <=> ($a['average'] ?? -1) ?: strnatcasecmp($a[$nameField], $b[$nameField]));
    $position = 0;
    $previous = null;
    foreach ($items as &$item) {
        $position++;
        $item['rank'] = $item['average'] === null ? null
            : ($previous && $previous['average'] === $item['average'] ? $previous['rank'] : $position);
        $previous = $item;
    }
    unset($item);
    return $items;
}

/**
 * Themes or problems, best first. $field is "theme" or "ps_no", $nameField the text to show.
 * A group's average is the average of its scored teams. Its "teams" are ranked within the group.
 */
function group_rankings(array $teams, string $field, string $nameField): array
{
    $groups = [];
    foreach ($teams as $id => $team) {
        $key = mb_strtoupper(trim((string)$team[$field]));
        $groups[$key] ??= ['key' => trim((string)$team[$field]), 'name' => (string)$team[$nameField], 'teams' => []];
        $groups[$key]['teams'][$id] = $team;
    }
    foreach ($groups as &$group) {
        $averages = array_filter(array_column($group['teams'], 'average'), static fn($average) => $average !== null);
        $group['scored'] = count($averages);
        $group['average'] = $averages ? round(array_sum($averages) / count($averages), 2) : null;
        $group['teams'] = rank_by_average($group['teams'], 'team_name');
    }
    unset($group);
    return rank_by_average($groups, 'name');
}

/** Everything in first place, such as "Loom Vision" or "Loom Vision and 1 more". */
function leader_names(array $ranked, string $nameField): string
{
    $leaders = array_values(array_filter($ranked, static fn($item) => $item['rank'] === 1));
    return $leaders ? $leaders[0][$nameField] . (count($leaders) > 1 ? ' and ' . (count($leaders) - 1) . ' more' : '') : '';
}

/* ---------- Tasks ---------- */

function all_judging_tasks(PDO $pdo): array
{
    return $pdo->query('SELECT id, task_name, description, ps_no, assigned_registration_id, created_by_name FROM hj_tasks ORDER BY id')->fetchAll();
}

/** A team sees its own tasks, plus unassigned tasks for its problem or for every team. */
function task_is_for_team(array $task, array $team): bool
{
    if ($task['assigned_registration_id'] !== null) {
        return (int)$task['assigned_registration_id'] === (int)$team['id'];
    }
    $number = strtoupper(trim((string)$task['ps_no']));
    return $number === '' || $number === strtoupper(trim((string)$team['ps_no']));
}

/** Finished tasks, keyed by task ID. */
function task_completions(PDO $pdo): array
{
    $completions = [];
    foreach ($pdo->query('SELECT c.id, c.task_id, c.registration_id, c.judge_name, c.completed_at, r.team_name
        FROM hj_task_completions c LEFT JOIN registrations r ON r.id = c.registration_id ORDER BY c.id') as $row) {
        $completions[(int)$row['task_id']][] = $row;
    }
    return $completions;
}

/** Task buttons on the scoring page. */
function update_team_task(PDO $pdo, array $judge, array $team, string $action, array $input): void
{
    $teamId = (int)$team['id'];
    if ($action === 'add_task') {
        $description = trim((string)($input['description'] ?? ''));
        $name = trim((string)($input['task_name'] ?? ''));
        if ($description === '' || mb_strlen($description) > 500 || mb_strlen($name) > 100) {
            throw new InvalidArgumentException('Describe the task (at most 500 characters).');
        }
        $pdo->prepare('INSERT INTO hj_tasks (task_name, description, ps_no, assigned_registration_id, created_by_name) VALUES (?, ?, ?, ?, ?)')
            ->execute([$name === '' ? null : $name, $description, $team['ps_no'], $teamId, $judge['name']]);
        return;
    }

    $stmt = $pdo->prepare('SELECT id, ps_no, assigned_registration_id FROM hj_tasks WHERE id = ?');
    $stmt->execute([(int)($input['task_id'] ?? 0)]);
    $task = $stmt->fetch();
    if (!$task || !task_is_for_team($task, $team)) {
        throw new InvalidArgumentException('This task is no longer available for this team.');
    }
    if ($action === 'assign_task') {
        // Only while it is still free, so two judges cannot take the same task.
        $pdo->prepare('UPDATE hj_tasks SET assigned_registration_id = ?, ps_no = ? WHERE id = ? AND assigned_registration_id IS NULL')
            ->execute([$teamId, $team['ps_no'], $task['id']]);
        return;
    }
    if ($task['assigned_registration_id'] === null) {
        throw new InvalidArgumentException('Assign the task to this team first.');
    }
    $key = [$judge['name'], $teamId, $task['id']];
    $pdo->prepare('DELETE FROM hj_task_completions WHERE judge_name = ? AND registration_id = ? AND task_id = ?')->execute($key);
    if ($action === 'complete_task') {
        $pdo->prepare('INSERT INTO hj_task_completions (judge_name, registration_id, task_id) VALUES (?, ?, ?)')->execute($key);
    }
}

/** Add or change a task from the admin form. Returns the task's ID. */
function save_task(PDO $pdo, array $input): int
{
    $id = (int)($input['id'] ?? 0);
    $name = trim((string)($input['task_name'] ?? ''));
    $description = trim((string)($input['description'] ?? ''));
    $number = trim((string)($input['ps_no'] ?? ''));
    $teamId = (int)($input['team'] ?? 0);
    if ($description === '' || mb_strlen($description) > 5000 || mb_strlen($name) > 255) {
        throw new InvalidArgumentException('Describe the task (at most 5,000 characters).');
    }
    if ($teamId) {
        $team = judging_teams($pdo)[$teamId] ?? null;
        if (!$team) {
            throw new InvalidArgumentException('Choose a team that is selected and verified.');
        }
        $number = $team['ps_no'];
    }
    $values = [$name === '' ? null : $name, $description, $number === '' ? null : $number, $teamId ?: null];
    if ($id) {
        $pdo->prepare('UPDATE hj_tasks SET task_name = ?, description = ?, ps_no = ?, assigned_registration_id = ? WHERE id = ?')
            ->execute([...$values, $id]);
        return $id;
    }
    $pdo->prepare("INSERT INTO hj_tasks (task_name, description, ps_no, assigned_registration_id, created_by_name) VALUES (?, ?, ?, ?, 'Admin')")
        ->execute($values);
    return (int)$pdo->lastInsertId();
}

function delete_task(PDO $pdo, int $id): void
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM hj_task_completions WHERE task_id = ?');
    $stmt->execute([$id]);
    if ($stmt->fetchColumn()) {
        throw new InvalidArgumentException('Judges have marked this task as done. Remove those marks first.');
    }
    $pdo->prepare('DELETE FROM hj_tasks WHERE id = ?')->execute([$id]);
}

/* ---------- Exports ---------- */

/** One CSV line. A leading quote stops spreadsheets running text such as "=1+1" as a formula. */
function judging_csv($stream, array $cells): void
{
    fputcsv($stream, array_map(static fn($cell) => is_string($cell) && preg_match('/^\s*[=+\-@]/', $cell) ? "'" . $cell : $cell, $cells), ',', '"', '');
}

/** One judge's sheet: every team, scored or not. */
function judge_sheet(array $teams, array $scores): string
{
    $stream = fopen('php://temp', 'r+');
    fwrite($stream, "\xEF\xBB\xBF");
    judging_csv($stream, ['Registration ID', 'Team', 'College', 'Track', 'Problem code', 'Problem', 'Status',
        ...array_map(static fn($c) => "$c[0] ($c[1])", array_values(JUDGING_CRITERIA)), 'Total', 'Remarks', 'Last updated']);
    foreach ($teams as $id => $team) {
        $score = $scores[$id] ?? null;
        judging_csv($stream, [$team['public_id'], $team['team_name'], $team['college'], $team['theme'], $team['ps_no'], $team['ps_name'],
            ['submitted' => 'Submitted', 'draft' => 'Draft'][$score['status'] ?? ''] ?? 'Not scored',
            ...array_map(static fn($key) => $score ? (int)$score['score_' . $key] : '', array_keys(JUDGING_CRITERIA)),
            $score ? (int)$score['total_score'] : '', $score['remarks'] ?? '', $score['updated_at'] ?? '']);
    }
    rewind($stream);
    return stream_get_contents($stream);
}
