<?php
$voices_slides = [
    ['img' => 'assets/img/winners/champion.jpg',         'alt' => 'SU_Hackathon 2026 Grand Champion team'],
    ['img' => 'assets/img/winners/runner-up.jpg',        'alt' => 'SU_Hackathon 2026 Runner-Up team'],
    ['img' => 'assets/img/winners/finalist-team-01.jpg', 'alt' => 'SU_Hackathon 2026 Finalist Team 01'],
    ['img' => 'assets/img/winners/finalist-team-02.jpg', 'alt' => 'SU_Hackathon 2026 Finalist Team 02'],
    ['img' => 'assets/img/winners/finalist-team-03.jpg', 'alt' => 'SU_Hackathon 2026 Finalist Team 03'],
    ['img' => 'assets/img/winners/finalist-team-04.jpg', 'alt' => 'SU_Hackathon 2026 Finalist Team 04'],
    ['img' => 'assets/img/winners/finalist-team-05.jpg', 'alt' => 'SU_Hackathon 2026 Finalist Team 05'],
];
?>
<section id="voices" class="bg-white">

  <!-- Full-Viewport Width & Height Cover -->
  <article
    id="voices-carousel"
    class="relative w-full min-h-[480px] sm:min-h-[560px] lg:min-h-[min(85svh,820px)] flex flex-col justify-end overflow-hidden js-reveal"
  >
    <?php foreach ($voices_slides as $idx => $vs): ?>
      <?= photo($vs['img'], $vs['alt'], '(max-width: 639px) 800px, 100vw', [
          'class' => 'su-voices-slide' . ($idx === 0 ? ' is-active' : ''),
          'width' => 1400,
          'height' => 933,
      ] + ($idx === 0 ? [] : ['defer' => true])) ?>
    <?php endforeach; ?>
    <div
      class="absolute inset-0 pointer-events-none z-[1]"
      style="background: linear-gradient(180deg, rgba(14,26,51,0.18) 0%, rgba(14,26,51,0.34) 45%, rgba(14,26,51,0.92) 100%);"
    ></div>

    <div class="relative z-10 w-full max-w-[1440px] mx-auto px-4 sm:px-8 xl:px-14 pb-10 sm:pb-16">
      <div class="max-w-3xl">
        <blockquote class="text-balance text-xl sm:text-2xl lg:text-3xl font-bold text-white leading-snug">
          <?= htmlspecialchars($voices['featured']['quote']) ?>
        </blockquote>
        <div class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-1">
          <p class="font-mono text-xs font-medium text-[var(--lime)]">
            <?= htmlspecialchars($voices['featured']['role']) ?>
          </p>
        </div>
      </div>
    </div>
  </article>


  <!-- SU_Hackathon 2026 Magazine Collage Gallery (Container Aligned, Non-Clickable) -->
  <div class="container-main pt-14 lg:pt-20 pb-16 lg:pb-24">
    <div class="w-full">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 sm:gap-6 js-reveal">
        <div class="max-w-xl">
          <p class="font-mono text-xs font-medium text-[#0B5EB8]">
            SU_Hackathon 2026 · Campus Moments
          </p>
          <h2 class="h2 font-bold mt-2">36&nbsp;hours of SU_Hackathon 2026</h2>
          <p class="mt-3 text-sm sm:text-base text-[#52607A] leading-relaxed">
            From opening keynote to final stage demos at Sangam University.
          </p>
        </div>
      </div>

      <div class="mt-8 grid grid-cols-2 gap-3 sm:gap-6 js-reveal">
        <?php foreach ($gallery as $idx => $g): ?>
          <?php $isCover = ($idx === 0 || $idx === 3); ?>
          <figure
            class="group relative m-0 rounded-2xl overflow-hidden border border-slate-200/80 bg-slate-100 <?= $isCover ? 'col-span-2 h-[220px] sm:h-[380px] lg:h-[480px]' : 'h-[170px] sm:h-[260px] lg:h-[340px]' ?>"
          >
            <?= photo($g['img'], $g['caption'], $isCover ? '(min-width: 1200px) 1152px, 94vw' : '(min-width: 1200px) 564px, 48vw', ['width' => 1400, 'height' => 933, 'class' => 'absolute inset-0 w-full h-full object-cover object-center transition-transform duration-500 ease-out group-hover:scale-[1.03]']) ?>
            <div
              class="absolute inset-0 pointer-events-none"
              style="background: linear-gradient(180deg, transparent 50%, rgba(14,26,51,0.88) 100%);"
            ></div>
            <figcaption class="relative z-10 h-full p-3 sm:p-6 flex items-end">
              <p class="text-[13px] sm:text-base font-semibold text-white leading-snug">
                <?= htmlspecialchars($g['caption']) ?>
              </p>
            </figcaption>
          </figure>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

