<?php
require_once __DIR__ . '/backend/content.php';

$uses_alpine = true;
$page_title = 'Problem Statements | SU_Hackathon 2.0';
$page_description = 'Browse all tracks and problem statements for SU_Hackathon 2.0 at Sangam University, Bhilwara.';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/nav.php';
?>
<main id="main-content" tabindex="-1" x-data="{ activeCategory: 'all', activeTrack: 'all' }">
  <?php
  $banner_title = 'Problem Statements';
  $banner_description = 'All software and hardware problem statements for SU_Hackathon 2.0, organized by track.';
  include __DIR__ . '/includes/page-header.php';
  ?>

  <!-- Track Filter & Problem Statement Cards -->
  <section class="bg-white section-pad">
    <div class="container-main">
      <div class="text-center max-w-2xl mx-auto mb-6 sm:mb-8 js-reveal">
        <p class="text-xs font-medium text-[#0B5EB8]">
          Tracks &amp; domains
        </p>
        <h2 class="h2 font-bold mt-2">Choose a track and problem statement</h2>
        <p class="mt-3 text-sm sm:text-base text-[#52607A] leading-relaxed">
          Filter by category or track below to see the problem statements for the 36-hour hackathon.
        </p>
      </div>

      <!-- Category Filter Pills -->
      <div class="flex flex-wrap items-center justify-center gap-2 pb-3 sm:pb-4" role="group" aria-label="Filter category">
        <button
          type="button"
          @click="activeCategory = 'all'; activeTrack = 'all'"
          :aria-pressed="(activeCategory === 'all').toString()"
          :class="activeCategory === 'all' ? 'bg-[#0E1A33] text-white border-[#0E1A33]' : 'bg-[#F8FAFC] text-[#475569] border-slate-200/80 hover:text-[#0E1A33]'"
          class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl border text-[13px] font-semibold transition-colors cursor-pointer"
        >All Categories</button>
        <button
          type="button"
          @click="activeCategory = 'Software'; activeTrack = 'all'"
          :aria-pressed="(activeCategory === 'Software').toString()"
          :class="activeCategory === 'Software' ? 'bg-[#0E1A33] text-white border-[#0E1A33]' : 'bg-[#F8FAFC] text-[#475569] border-slate-200/80 hover:text-[#0E1A33]'"
          class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl border text-[13px] font-semibold transition-colors cursor-pointer"
        >Software</button>
        <button
          type="button"
          @click="activeCategory = 'Hardware'; activeTrack = 'all'"
          :aria-pressed="(activeCategory === 'Hardware').toString()"
          :class="activeCategory === 'Hardware' ? 'bg-[#0E1A33] text-white border-[#0E1A33]' : 'bg-[#F8FAFC] text-[#475569] border-slate-200/80 hover:text-[#0E1A33]'"
          class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl border text-[13px] font-semibold transition-colors cursor-pointer"
        >Hardware</button>
      </div>

      <!-- Filter Pills -->
      <div class="snap-row snap-row--pills sm:mx-0 sm:px-0 items-center sm:flex-wrap sm:justify-center sm:overflow-visible pb-4 sm:pb-8 border-b border-slate-200/80" role="group" aria-label="Filter tracks">
        <button
          type="button"
          @click="activeTrack = 'all'"
          :aria-pressed="(activeTrack === 'all').toString()"
          :class="activeTrack === 'all' ? 'bg-[#0B5EB8] text-white border-[#0B5EB8]' : 'bg-[#F8FAFC] text-[#475569] border-slate-200/80 hover:text-[#0E1A33]'"
          class="min-h-[44px] shrink-0 sm:shrink whitespace-nowrap sm:whitespace-normal inline-flex items-center justify-center px-4 py-2 rounded-xl border text-[13px] font-semibold transition-colors cursor-pointer"
        >
          All Tracks (<?= count($tracks) ?>)
        </button>
        <?php foreach ($tracks as $t): ?>
          <button
            type="button"
            x-show="activeCategory === 'all' || activeCategory === '<?= htmlspecialchars($t['category'] ?? 'Software', ENT_QUOTES) ?>'"
            @click="activeTrack = '<?= htmlspecialchars($t['slug'], ENT_QUOTES) ?>'"
            :aria-pressed="(activeTrack === '<?= htmlspecialchars($t['slug'], ENT_QUOTES) ?>').toString()"
            :class="activeTrack === '<?= htmlspecialchars($t['slug'], ENT_QUOTES) ?>' ? 'bg-[#0B5EB8] text-white border-[#0B5EB8]' : 'bg-[#F8FAFC] text-[#475569] border-slate-200/80 hover:text-[#0E1A33]'"
            class="min-h-[44px] shrink-0 sm:shrink whitespace-nowrap sm:whitespace-normal inline-flex items-center justify-center px-4 py-2 rounded-xl border text-[13px] font-semibold transition-colors cursor-pointer"
          >
            <?= htmlspecialchars(typeset($t['name'])) ?>
          </button>
        <?php endforeach; ?>
      </div>

      <!-- Track Cards -->
      <div class="mt-6 sm:mt-8 space-y-4 sm:space-y-6">
        <?php foreach ($tracks as $idx => $track): ?>
          <article
            id="<?= htmlspecialchars($track['slug']) ?>"
            x-show="(activeCategory === 'all' || activeCategory === '<?= htmlspecialchars($track['category'] ?? 'Software', ENT_QUOTES) ?>') && (activeTrack === 'all' || activeTrack === '<?= htmlspecialchars($track['slug'], ENT_QUOTES) ?>')"
            class="rounded-2xl bg-white border border-slate-200/80 p-4 sm:p-6 hover:border-slate-300 transition-colors"
          >
            <div class="grid grid-cols-1 lg:grid-cols-[0.95fr_1.15fr] gap-4 sm:gap-6 items-start">
              <!-- Left: Track Info -->
              <div class="min-w-0">
                <div class="flex items-center justify-between gap-3">
                  <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-[#0B5EB8]/10 text-[#0B5EB8] flex items-center justify-center shrink-0">
                      <?= icon($track['icon'], 'w-5 h-5', '1.9') ?>
                    </div>
                    <div class="min-w-0">
                      <span class="text-xs font-medium text-[#0B5EB8]">
                        Track <?= sprintf('%02d', $idx + 1) ?> · <?= htmlspecialchars($track['category'] ?? 'Software') ?>
                      </span>
                      <h2 class="text-lg sm:text-2xl font-bold text-[#0E1A33] leading-snug break-words">
                        <?= htmlspecialchars(typeset($track['name'])) ?>
                      </h2>
                    </div>
                  </div>
                </div>

                <p class="mt-3 sm:mt-4 text-sm sm:text-base text-[#52607A] leading-relaxed">
                  <?= htmlspecialchars(typeset($track['summary'])) ?>
                </p>

                <div class="mt-4 sm:mt-6">
                  <a
                    href="<?= htmlspecialchars($site['register_url']) ?>"
                    class="group min-h-[44px] inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-[#0B5EB8] hover:text-[#0E1A33] transition-colors"
                  >
                    <span>Register with this track</span>
                    <?= icon('arrow-right', 'w-4 h-4 transition-transform duration-200 group-hover:translate-x-1') ?>
                  </a>
                </div>
              </div>

              <!-- Right: Problem Statements List -->
              <div class="space-y-3 min-w-0">
                <p class="text-xs font-medium text-[#64748B]">
                  Problem statements
                </p>
                <?php
                  $problemItems = !empty($track['problem_items'])
                    ? $track['problem_items']
                    : array_map(
                        static fn(int $i, string $t): array => ['ps_no' => sprintf('PS-%02d', $i + 1), 'title' => $t, 'description' => null],
                        array_keys($track['problems']),
                        $track['problems']
                    );
                ?>
                <?php foreach ($problemItems as $prob): ?>
                  <div class="rounded-xl bg-[#F8FAFC] border border-slate-200/80 p-3 sm:p-4 flex items-start gap-3 sm:gap-4">
                    <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200/80 font-mono text-xs font-semibold text-[#0B5EB8] tabular-nums shrink-0 mt-0.5">
                      <?= htmlspecialchars($prob['ps_no']) ?>
                    </span>
                    <div class="min-w-0 flex-1">
                      <p class="text-sm font-semibold text-[#0E1A33] leading-relaxed break-words">
                        <?= htmlspecialchars(typeset($prob['title'])) ?>
                      </p>
                      <?php if (!empty($prob['description'])): ?>
                        <p class="mt-1 text-[13px] text-[#52607A] leading-relaxed break-words">
                          <?= nl2br(htmlspecialchars(typeset($prob['description']))) ?>
                        </p>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php include __DIR__ . '/sections/cta-strip.php'; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
