<section id="tracks" class="bg-[#0E1A33] text-white border-y border-white/10 section-pad">
  <div class="container-main">
    <!-- Shared Section Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 js-reveal">
      <div class="max-w-xl">
        <p class="text-xs sm:text-sm font-semibold text-[#BAE6FD]">Challenges</p>
        <h2 class="h2 !text-white mt-2">Choose a track</h2>
        <p class="mt-2 text-sm sm:text-base text-white/75 leading-relaxed">
          Pick an industry-backed track and build a working prototype
        </p>
      </div>
      <a
        href="ps"
        class="group min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-sm font-semibold text-white transition-colors shrink-0 self-start sm:self-auto"
      >
        <span>View all problem statements</span>
        <?= icon('arrow-right', 'w-4 h-4 transition-transform duration-200 group-hover:translate-x-0.5') ?>
      </a>
    </div>

    <!-- Track cards (3 cols desktop, 2 tablet, 1 mobile) -->
    <div class="mt-8 sm:mt-10 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-6 items-stretch">
      <?php foreach ($tracks as $idx => $track): ?>
        <a
          href="ps#<?= htmlspecialchars($track['slug']) ?>"
          class="group min-w-0 rounded-2xl bg-white/[0.04] border border-white/12 p-4 sm:p-6 hover:border-[#60A5FA]/40 hover:bg-white/[0.06] transition-[border-color,background-color] duration-200 flex flex-col justify-between h-full js-reveal"
        >
          <div class="min-w-0">
            <div class="flex items-center justify-between gap-3 float-left mr-3 sm:float-none sm:mr-0">
              <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-[#0B5EB8]/25 text-[#60A5FA] flex items-center justify-center shrink-0 group-hover:bg-[#0B5EB8] group-hover:text-white transition-colors duration-200">
                <?= icon($track['icon'], 'w-5 h-5', '1.9') ?>
              </div>
              <span class="hidden sm:inline font-mono text-xs font-semibold text-white/60 tabular-nums">
                0<?= $idx + 1 ?>
              </span>
            </div>

            <h3 class="min-h-[40px] sm:min-h-0 flex items-center sm:block sm:mt-5 text-base sm:text-lg font-bold text-white leading-snug break-words group-hover:text-[#60A5FA] transition-colors">
              <?= htmlspecialchars(typeset($track['name'])) ?>
            </h3>
            <p class="mt-2 text-sm text-white/70 leading-relaxed break-words">
              <?= htmlspecialchars(typeset($track['blurb'])) ?>
            </p>
          </div>

          <div class="mt-3 sm:mt-6 pt-3 sm:pt-4 border-t border-white/10 flex items-center justify-between gap-2">
            <span class="text-xs font-medium text-white/60 tabular-nums">
              <?= count($track['problems']) ?> problem statement<?= count($track['problems']) === 1 ? '' : 's' ?>
            </span>
            <span class="inline-flex items-center gap-1 text-xs font-bold text-[#60A5FA] transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true">
              <span>Explore</span>
              <?= icon('arrow-right', 'w-3.5 h-3.5 -rotate-45') ?>
            </span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
