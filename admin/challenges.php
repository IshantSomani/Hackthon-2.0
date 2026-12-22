<?php
require_once dirname(__DIR__) . '/backend/session.php';
if (!is_admin_logged_in()) {
    admin_redirect($loginUrl);
}
require_once dirname(__DIR__) . '/backend/db.php';
require_once dirname(__DIR__) . '/backend/admin/challenges.php';

$title = 'Tracks & tasks';
$notice = $_SESSION['challenge_saved'] ?? '';
unset($_SESSION['challenge_saved']);
$tracks = [];
$problems = [];
$error = '';
$failed = '';
try {
    $pdo = get_db();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!valid_admin_token()) {
            http_response_code(403);
            $error = 'Your form expired. Please refresh the page.';
        } else {
            try {
                $anchor = save_challenge($pdo);
                $_SESSION['challenge_saved'] = $anchor;
                admin_redirect($base . 'admin/challenges#' . $anchor);
            } catch (InvalidArgumentException $e) {
                $error = $e->getMessage();
            } catch (PDOException $e) {
                $error = $e->getCode() === '23000'
                    ? 'This track slug or problem code is already in use.'
                    : 'The changes could not be saved. Check the database and try again.';
            }
            $failed = (string)($_POST['editor'] ?? '');
        }
    }
    $tracks = $pdo->query('SELECT id, slug, name, category, summary, sort_order, is_active FROM tracks ORDER BY sort_order, id')->fetchAll();
    foreach ($pdo->query('SELECT id, track_slug, ps_no, title, description, sort_order, is_active FROM problem_statements ORDER BY sort_order, id') as $problem) {
        $problems[$problem['track_slug']][] = $problem;
    }
} catch (PDOException $e) {
    http_response_code(503);
    $error = 'Could not load tracks and problem statements. Check the database connection.';
}

function challenge_editor(string $kind, array $item, string $slug, string $failed, string $notice, int $problemCount = 0): void
{
    $id = (int)($item['id'] ?? 0);
    $isTrack = $kind === 'track';
    $editor = $id ? "$kind-$id" : ($isTrack ? 'new-track' : 'new-problem-' . $slug);
    $retry = $failed === $editor;
    $values = $retry ? $_POST : $item;
    $published = $retry ? isset($_POST['is_active']) : !empty($item['is_active']);
    require dirname(__DIR__) . '/includes/admin/challenge-editor.php';
}

require dirname(__DIR__) . '/includes/admin/head.php';
?>
<?php require dirname(__DIR__) . '/includes/admin/navigation.php'; ?>
<main class="app-main" id="main-content" tabindex="-1">
  <div class="heading">
    <div>
      <h1>Tracks &amp; tasks</h1>
      <p class="muted">Published changes appear on the website. Hiding a track also hides its problems.</p>
    </div>
    <a class="button" href="ps" target="_blank" rel="noopener">View page <?= admin_icon('ExternalLinkSquare') ?></a>
  </div>
  <?php if ($error): ?>
    <p class="alert" role="alert"><?= admin_escape($error) ?></p>
  <?php endif; ?>
  <?php if (isset($pdo)): ?>
    <div class="card-grid">
    <section class="panel">
      <?php challenge_editor('track', [], '', $failed, $notice); ?>
    </section>
    <?php foreach ($tracks as $track): ?>
      <?php $slug = $track['slug']; $items = $problems[$slug] ?? []; ?>
      <section class="panel" aria-label="<?= admin_escape($track['name']) ?>">
        <?php challenge_editor('track', $track, $slug, $failed, $notice, count($items)); ?>
        <?php foreach ($items as $item): ?>
          <?php challenge_editor('problem', $item, $slug, $failed, $notice); ?>
        <?php endforeach; ?>
        <?php challenge_editor('problem', [], $slug, $failed, $notice); ?>
      </section>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
</div>
</body>
</html>
