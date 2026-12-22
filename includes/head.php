<?php
if (!headers_sent()) {
    header_remove('X-Powered-By');
}
if (!isset($site)) {
    require_once dirname(__DIR__) . '/backend/content.php';
}
require_once __DIR__ . '/assets.php';

// On phones the photo sits under a dark scrim, so a smaller file is enough.
const HERO_SIZES = '(max-width: 639px) 480px, max(100vw, 1020px)';

$page_title = $page_title ?? 'SU_Hackathon 2.0 | Sangam University';
$page_description = $page_description ?? 'SU_Hackathon 2.0 at Sangam University, Bhilwara – 36 hours of building, mentorship, and live demos in February 2027.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php if (!empty($base_href)): ?>
    <base href="<?= htmlspecialchars($base_href) ?>">
  <?php endif; ?>
  <title><?= htmlspecialchars($page_title) ?></title>
  <meta name="description" content="<?= htmlspecialchars($page_description) ?>">

  <meta name="theme-color" content="#0E1A33">
  <link rel="icon" type="image/png" href="assets/img/favicon.png">
  <link rel="apple-touch-icon" href="assets/img/su-hackathon-logo.png">

  <link rel="preload" as="font" type="font/woff2" href="assets/fonts/plus-jakarta-sans-latin.woff2" crossorigin>
  <?php if (isset($home_sections)): ?>
    <!-- Hero photo: same srcset and sizes as sections/hero.php, so it is fetched once -->
    <link rel="preload" as="image" fetchpriority="high" imagesrcset="<?= photo_srcset('assets/hero/hero-1.jpg') ?>" imagesizes="<?= HERO_SIZES ?>">
  <?php endif; ?>

  <!-- tailwind.css is compiled: run "npm run build:css" after changing classes. It loads last so utilities win. -->
  <link rel="stylesheet" href="<?= asset_url('assets/css/main.css') ?>">
  <?php if (isset($home_sections)): ?>
    <?php foreach (['sponsor-strip', 'schedule', 'sponsors', 'voices-gallery'] as $stylesheet): ?>
      <link rel="stylesheet" href="<?= asset_url("assets/css/sections/{$stylesheet}.css") ?>">
    <?php endforeach; ?>
  <?php endif; ?>
  <link rel="stylesheet" href="<?= asset_url('assets/css/tailwind.css') ?>">

  <script defer src="<?= asset_url('assets/js/main.js') ?>"></script>
  <?php if (!empty($uses_alpine)): ?>
    <!-- Alpine.js with the Collapse plugin, only for pages with forms or filters -->
    <script defer src="<?= asset_url('assets/js/vendor/alpine-3.17.6.min.js') ?>"></script>
  <?php endif; ?>
  <script type="speculationrules">
    {
      "prerender": [
        {
          "where": {
            "and": [
              { "href_matches": "/*" },
              { "not": { "href_matches": "/admin*" } },
              { "not": { "href_matches": "/api/*" } }
            ]
          },
          "eagerness": "moderate"
        }
      ]
    }
  </script>
</head>
<body class="bg-white text-[var(--ink)] antialiased overflow-x-clip">
  <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:bg-white focus:text-[var(--navy)] focus:rounded-md focus:font-bold">
    Skip to main content
  </a>

