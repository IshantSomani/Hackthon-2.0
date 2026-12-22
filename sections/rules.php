<section id="rules" class="bg-white section-pad">
  <div class="container-main">
    <div class="text-center max-w-3xl mx-auto js-reveal">
      <p class="font-mono text-xs font-semibold uppercase tracking-[0.14em] text-[#0B5EB8]">
        Code of Conduct &amp; Sprint Rules
      </p>
      <h2 class="h2 mt-2.5">House rules for a fair 36-hour sprint.</h2>
      <p class="mt-2.5 text-sm sm:text-base text-[#52607A] leading-relaxed">
        Every participating team agrees to these guidelines on campus.
      </p>
    </div>

    <div class="mt-10 grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-6">
      <?php foreach ($rules as $idx => $rule): ?>
        <?php $num = $rule['num'] ?? sprintf('%02d', $idx + 1); ?>
        <article class="rounded-2xl bg-white border border-slate-200/90 p-4 sm:p-8 hover:border-[#0B5EB8]/45 transition-colors flex flex-col justify-between js-reveal">
          <div>
            <div class="flex items-center justify-between gap-3">
              <span class="w-10 h-10 rounded-xl bg-[#0B5EB8]/10 text-[#0B5EB8] font-bold text-sm tabular-nums flex items-center justify-center shrink-0">
                <?= htmlspecialchars($num) ?>
              </span>
              <span class="font-mono text-xs font-semibold uppercase tracking-[0.12em] text-[#64748B]">
                Rule <?= htmlspecialchars($num) ?>
              </span>
            </div>

            <h3 class="mt-5 text-lg sm:text-xl font-extrabold text-[#0E1A33] leading-snug">
              <?= htmlspecialchars($rule['title'] ?? '') ?>
            </h3>
            <p class="mt-2 text-sm text-[#52607A] leading-relaxed">
              <?= htmlspecialchars($rule['desc'] ?? '') ?>
            </p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
