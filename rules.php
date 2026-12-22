<?php
require_once __DIR__ . '/backend/content.php';

$page_title = 'Rules & Guidelines | SU_Hackathon 2.0';
$page_description = 'Official rules, eligibility, team size, and code of conduct for SU_Hackathon 2.0 at Sangam University, Bhilwara.';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/nav.php';
?>
<main id="main-content" tabindex="-1">
  <?php
  $banner_title = 'Rules & Guidelines';
  $banner_description = 'Check eligibility, team size, project rules, and campus conduct before you register for SU_Hackathon 2.0.';
  include __DIR__ . '/includes/page-header.php';
  ?>

  <?php include __DIR__ . '/sections/rules.php'; ?>
  <?php include __DIR__ . '/sections/cta-strip.php'; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
