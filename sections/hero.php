<?php
$hero_slides = [
  [
    'src' => 'assets/hero/hero-1.jpg',
  ],
  [
    'src' => 'assets/hero/hero-2.jpg',
  ],
  [
    'src' => 'assets/hero/hero-3.jpg',
  ],
  [
    'src' => 'assets/hero/hero-4.jpg',
  ],
];
?>
<section id="top" class="relative overflow-hidden bg-[#0E1A33] text-white" aria-label="SU_Hackathon 2.0 Hero">
  <!-- Background photos: slides 2-4 load after the page has finished (see main.js) -->
  <div class="absolute inset-0 pointer-events-none select-none" aria-hidden="true">
    <?php foreach ($hero_slides as $index => $slide): ?>
      <?= photo($slide['src'], '', HERO_SIZES, [
          'data-hero-slide' => $index,
          'class' => 'absolute inset-0 w-full h-full object-cover object-center transition-opacity duration-1000 ease-in-out motion-reduce:transition-none ' . ($index === 0 ? 'opacity-100' : 'opacity-0'),
          'width' => 1600,
          'height' => 1067,
      ] + ($index === 0 ? ['loading' => 'eager', 'fetchpriority' => 'high'] : ['defer' => true])) ?>
    <?php endforeach; ?>

    <!-- Bottom-up and bottom-left scrims so the upper 60% of every photo stays sharp and unobstructed -->
    <div class="absolute inset-0 bg-gradient-to-t from-[#091224]/95 via-[#091224]/55 to-transparent"></div>
    <div class="absolute inset-0 bg-gradient-to-tr from-[#091224]/70 via-transparent to-transparent"></div>
  </div>

  <!-- Foreground content anchored bottom-left -->
  <div class="relative z-10 w-full min-h-[540px] sm:min-h-[600px] lg:min-h-[680px] flex items-end px-4 sm:px-8 xl:px-20 pb-16 lg:pb-20 pt-24">
    <div class="w-full max-w-xl flex flex-col items-start text-left">
      <div class="inline-flex items-center gap-2 font-mono text-xs sm:text-[13px] font-medium text-slate-200">
        <span class="w-2 h-2 rounded-full bg-[#4ADE80] shrink-0" aria-hidden="true"></span>
        <span>SU_Hackathon 2.0 · Feb&nbsp;20–21, 2027</span>
      </div>

      <h1 class="mt-3 text-[clamp(2.125rem,1.67rem+2vw,3.375rem)] text-balance font-bold tracking-[-0.025em] leading-[1.08] text-white">
        Turn your idea into a working prototype
      </h1>

      <p class="mt-3 text-base text-slate-200">
        36-hour student hackathon at <?= htmlspecialchars($site['university']) ?>, Bhilwara
      </p>

      <div class="mt-6 flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
        <a
          href="<?= htmlspecialchars($site['register_url']) ?>"
          class="group inline-flex items-center justify-center gap-2 min-h-[44px] px-6 rounded-xl bg-white hover:bg-slate-100 text-[#0E1A33] text-sm font-bold active:scale-[0.98] transition-[background-color,transform] duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#091224]"
        >
          <span>Register your team</span>
          <?= icon('arrow-right', 'w-4 h-4 transition-transform duration-200 ease-out group-hover:translate-x-1') ?>
        </a>
        <a
          href="#about"
          class="inline-flex items-center justify-center min-h-[44px] px-6 rounded-xl bg-[#0E1A33]/80 hover:bg-[#0E1A33] text-white text-sm font-semibold border border-white/25 transition-colors duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#091224]"
        >
          See event details
        </a>
      </div>
    </div>
  </div>

  <!-- Accessible slide dot indicators -->
  <div
    class="absolute bottom-2 left-1 sm:left-auto sm:bottom-6 sm:right-8 xl:right-20 z-20 flex items-center"
    role="group"
    aria-label="Hero background slides"
  >
    <?php foreach ($hero_slides as $index => $slide): ?>
      <button
        type="button"
        data-hero-dot="<?= $index ?>"
        aria-label="Show slide <?= $index + 1 ?> of <?= count($hero_slides) ?>"
        aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"
        class="inline-flex items-center justify-center w-11 h-11 -mx-1 rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#091224]"
      >
        <span
          data-hero-dot-pill
          class="block h-2 rounded-full transition-[width,background-color] duration-300 motion-reduce:transition-none <?= $index === 0 ? 'w-6 bg-white' : 'w-2 bg-white/45 hover:bg-white/75' ?>"
        ></span>
      </button>
    <?php endforeach; ?>
  </div>
</section>

