<section id="faq" class="bg-[#F7FAFC] border-t border-slate-200/80 section-pad">
  <div class="container-main grid grid-cols-1 lg:grid-cols-[0.95fr_1.45fr] gap-8 lg:gap-12 items-start">
    <!-- Left Sticky Intro + Support Card -->
    <div class="contents lg:block lg:sticky lg:top-28">
      <div>
      <p class="font-mono text-xs font-medium text-[#0B5EB8]">
        FAQ
      </p>
      <h2 class="h2 font-bold mt-2">Common questions</h2>
      <p class="mt-3 text-sm sm:text-base text-[#52607A] leading-relaxed max-w-sm">
        Details on eligibility, registration, campus stay, and judging.
      </p>

      </div>

      <div class="order-last lg:mt-8 rounded-2xl bg-white border border-slate-200/80 p-5 sm:p-6">
        <p class="font-mono text-xs font-medium text-[#1B8E36]">
          Support desk
        </p>
        <h3 class="mt-2 text-base font-bold text-[#0E1A33]">
          Still have questions?
        </h3>
        <p class="mt-2 text-xs sm:text-sm text-[#52607A] leading-relaxed">
          Reach out to the student organizing team or review the full event guidelines before registering.
        </p>
        <div class="mt-4 flex flex-wrap items-center gap-4">
          <a
            href="contact"
            class="inline-flex items-center gap-1.5 min-h-[44px] text-xs font-bold text-[#0B5EB8] hover:underline underline-offset-4"
          >
            <span>Contact &amp; Venue</span>
            <?= icon('arrow-right', 'w-3.5 h-3.5') ?>
          </a>
          <a
            href="rules"
            class="inline-flex items-center gap-1.5 min-h-[44px] text-xs font-semibold text-[#52607A] hover:text-[#0E1A33]"
          >
            Rules &amp; Guidelines
          </a>
        </div>
      </div>
    </div>

    <!-- Right Accordion List -->
    <div class="space-y-3 js-reveal">
      <?php foreach ($faqs as $i => [$q, $a]): ?>
        <details name="faq" class="faq group rounded-2xl bg-white border border-slate-200/80 open:border-[#0B5EB8]/50 transition-colors" <?= $i === 0 ? 'open' : '' ?>>
          <summary class="flex items-center justify-between gap-4 px-4 sm:px-6 py-4 min-h-[52px] rounded-2xl font-bold text-[15px] sm:text-base text-[#0E1A33] cursor-pointer list-none">
            <span><?= htmlspecialchars($q) ?></span>
            <span class="shrink-0 w-7 h-7 rounded-lg border flex items-center justify-center transition-colors duration-150 bg-[#F8FAFC] border-slate-200/80 group-open:bg-[#0B5EB8] group-open:border-[#0B5EB8] group-open:text-white" aria-hidden="true">
              <?= icon('plus', 'w-3.5 h-3.5 group-open:hidden') ?><?= icon('minus', 'w-3.5 h-3.5 hidden group-open:block') ?>
            </span>
          </summary>
          <p class="px-4 sm:px-6 pb-5 text-sm sm:text-[15px] text-[#52607A] leading-relaxed max-w-prose">
            <?= htmlspecialchars($a) ?>
          </p>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
