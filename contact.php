<?php
require_once __DIR__ . '/backend/content.php';

$page_title = 'Venue & Contact | SU_Hackathon 2.0';
$page_description = 'Campus location, travel directions, and organizer contact details for SU_Hackathon 2.0 at Sangam University, Bhilwara.';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/nav.php';
?>
<main id="main-content" tabindex="-1">
  <?php
  $banner_title = 'Venue & Contact';
  $banner_description = 'Campus address, rail and air travel details, and organizer contacts for SU_Hackathon 2.0 at Sangam University.';
  include __DIR__ . '/includes/page-header.php';
  ?>

  <?php include __DIR__ . '/sections/venue.php'; ?>
  <?php include __DIR__ . '/sections/cta-strip.php'; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
