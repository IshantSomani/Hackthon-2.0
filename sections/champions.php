<?php
$hall_of_fame = [
    'winners' => [
        [
            'num'      => '01',
            'badge'    => '1st Place · Gold',
            'title'    => 'SU_HACKATHON 2026 First Place',
            'subtitle' => 'First Place Winning Prototype',
            'footer'   => 'Overall champion',
            'img'      => 'assets/img/winners/champion.jpg',
        ],
        [
            'num'      => '02',
            'badge'    => '2nd Place · Silver',
            'title'    => 'SU_HACKATHON 2026 Second Place',
            'subtitle' => 'Second Place Winning Prototype',
            'footer'   => 'Overall runner-up',
            'img'      => 'assets/img/winners/runner-up.jpg',
        ],
    ],
    'runners_up' => [
        ['num' => '03', 'badge' => '1st Runner-Up', 'title' => 'Finalist Team 01', 'subtitle' => 'Applied AI & Automation Build',   'footer' => 'AI & machine learning', 'img' => 'assets/img/winners/finalist-team-01.jpg'],
        ['num' => '04', 'badge' => '2nd Runner-Up', 'title' => 'Finalist Team 02', 'subtitle' => 'Connected Campus IoT Build',      'footer' => 'Smart campus & IoT',    'img' => 'assets/img/winners/finalist-team-02.jpg'],
        ['num' => '05', 'badge' => '3rd Runner-Up', 'title' => 'Finalist Team 03', 'subtitle' => 'Sustainable Tech Build',          'footer' => 'Sustainability',        'img' => 'assets/img/winners/finalist-team-03.jpg'],
        ['num' => '06', 'badge' => '4th Runner-Up', 'title' => 'Finalist Team 04', 'subtitle' => 'Digital Health & Care Build',     'footer' => 'Healthtech & biotech',  'img' => 'assets/img/winners/finalist-team-04.jpg'],
        ['num' => '07', 'badge' => '5th Runner-Up', 'title' => 'Finalist Team 05', 'subtitle' => 'Open Innovation Prototype',       'footer' => 'Open innovation',       'img' => 'assets/img/winners/finalist-team-05.jpg'],
    ],
];
?>
<section id="champions" class="bg-white section-pad border-t border-slate-200/80">
  <div class="container-main">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 sm:gap-6 js-reveal">
      <div>
        <p class="font-mono text-xs font-medium text-[#0B5EB8]">
          SU_Hackathon 2026 · Hall of Fame
        </p>
        <h2 class="h2 font-bold mt-2">Last year’s champions</h2>
        <p class="mt-3 text-sm sm:text-base text-[var(--muted)] max-w-xl leading-relaxed">
          Winning teams and top finalists from SU_Hackathon 2026 at Sangam University.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-3 shrink-0">
        <span class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200/80 font-mono text-xs font-medium text-[#0E1A33] tabular-nums">
          <span class="w-2 h-2 rounded-full bg-[#0B5EB8]" aria-hidden="true"></span>
          300+ Builders
        </span>
        <span class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200/80 font-mono text-xs font-medium text-[#0E1A33] tabular-nums">
          <span class="w-2 h-2 rounded-full bg-[#1B8E36]" aria-hidden="true"></span>
          60+ Prototypes
        </span>
      </div>
    </div>

    <!-- Top 2 Winners (Blue Featured Cards) -->
    <div class="mt-8 sm:mt-10 grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">
      <?php foreach ($hall_of_fame['winners'] as $w): ?>
        <article class="group rounded-2xl bg-[#0B5EB8] text-white p-4 lg:p-6 border border-[#094D99] transition-transform duration-200 hover:-translate-y-0.5 flex flex-col">
          <div class="rounded-xl overflow-hidden aspect-[16/10] bg-[#094D99]">
            <?= photo($w['img'], $w['title'], '(min-width: 768px) 540px, 90vw', ['width' => 800, 'height' => 533, 'class' => 'w-full h-full object-cover object-center transition-transform duration-500 group-hover:scale-[1.03]']) ?>
          </div>

          <div class="mt-5 flex items-center justify-between gap-3">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 border border-white/25 font-mono text-xs font-medium text-white">
              <?= icon('award-medal', 'w-3.5 h-3.5 shrink-0') ?>
              <span><?= htmlspecialchars($w['badge']) ?></span>
            </span>
            <span class="font-mono text-xs text-white/80 tabular-nums"><?= htmlspecialchars($w['num']) ?></span>
          </div>

          <h3 class="mt-4 text-xl lg:text-2xl font-bold text-white leading-snug">
            <?= htmlspecialchars($w['title']) ?>
          </h3>
          <p class="mt-1 text-sm text-white/85">
            <?= htmlspecialchars($w['subtitle']) ?>
          </p>

          <div class="mt-4 pt-3 border-t border-white/15 font-mono text-xs font-medium text-white/80">
            <?= htmlspecialchars($w['footer']) ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <!-- Top 5 Finalists Divider -->
    <div class="mt-12 flex items-center gap-4 js-reveal">
      <p class="font-mono text-xs font-medium text-[#0E1A33] shrink-0">
        Top 5 finalists
      </p>
      <div class="h-px flex-1 bg-slate-200/80" aria-hidden="true"></div>
    </div>

    <!-- Top 5 Finalists (Clean White Cards matching reference) -->
    <div class="mt-6 snap-row md:mx-0 md:p-0 md:grid md:grid-cols-6 md:gap-6 md:overflow-visible" role="region" aria-label="Top 5 finalists" tabindex="0">
      <?php foreach ($hall_of_fame['runners_up'] as $i => $r): ?>
        <article class="<?= $i < 3 ? 'md:col-span-2' : 'md:col-span-3' ?> group rounded-2xl bg-white border border-slate-200/80 p-4 lg:p-6 hover:-translate-y-0.5 transition-transform duration-200 flex flex-col">
          <div class="rounded-xl overflow-hidden aspect-[16/10] <?= $i < 3 ? '' : 'md:aspect-[2/1]' ?> bg-slate-100">
            <?= photo($r['img'], $r['title'], '(min-width: 768px) 520px, 300px', ['width' => 640, 'height' => 427, 'class' => 'w-full h-full object-cover object-center transition-transform duration-300 group-hover:scale-[1.03]']) ?>
          </div>

          <div class="mt-4 flex items-center justify-between gap-3">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-50 border border-slate-200/80 font-mono text-xs font-medium text-[#0B5EB8]">
              <?= icon('award-medal', 'w-3.5 h-3.5 shrink-0') ?>
              <span><?= htmlspecialchars($r['badge']) ?></span>
            </span>
            <span class="font-mono text-xs text-[#64748B] tabular-nums"><?= htmlspecialchars($r['num']) ?></span>
          </div>

          <h3 class="mt-4 text-lg font-bold text-[#0E1A33] leading-snug">
            <?= htmlspecialchars($r['title']) ?>
          </h3>
          <p class="mt-1 text-sm text-[#52607A]">
            <?= htmlspecialchars($r['subtitle']) ?>
          </p>

          <div class="mt-4 pt-3 border-t border-slate-200/80 font-mono text-xs font-medium text-[#64748B]">
            <?= htmlspecialchars($r['footer']) ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
