<?php
require_once __DIR__ . '/backend/content.php';

$page_title = 'SU_Hackathon 2.0 | Sangam University, Bhilwara';
$home_sections = ['hero', 'sponsor-strip', 'about', 'tracks', 'schedule', 'prizes',
                  'sponsors', 'champions', 'voices-gallery', 'faq', 'cta-strip'];
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/nav.php';
?>
<main id="main-content" tabindex="-1">
  <?php foreach ($home_sections as $section): ?>
    <?php include __DIR__ . "/sections/{$section}.php"; ?>
  <?php endforeach; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>

