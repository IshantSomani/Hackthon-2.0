<?php
$supported_logos = [
    ['id' => 'sangam-group', 'img' => 'assets/img/sponsors/sponsors-1.png', 'alt' => 'Sangam Group'],
    ['id' => 'sangam-rise',  'img' => 'assets/img/sponsors/sponsors-2.jpg', 'alt' => 'Sangam Rise Foundation'],
    ['id' => 'sangam-uni',   'img' => 'assets/img/sponsors/sponsors-3.jpg', 'alt' => 'Sangam University'],
];
?>
<section class="relative bg-white border-y border-slate-200/80 py-6 sm:py-10 overflow-clip" aria-label="Supported by">

  <div class="su-sponsor-stage" id="supported-rotator-wrap">
    <div class="su-sponsor-rotator" id="supported-rotator">
      <?php foreach ($supported_logos as $idx => $logo): ?>
        <div class="su-sponsor-slot" data-slot-index="<?= (int)$idx ?>">
          <img
            src="<?= htmlspecialchars($logo['img']) ?>"
            alt="<?= htmlspecialchars($logo['alt']) ?>"
            width="256"
            height="88"
            loading="lazy"
            decoding="async"
          >
        </div>
      <?php endforeach; ?>
    </div>
  </div>

</section>
