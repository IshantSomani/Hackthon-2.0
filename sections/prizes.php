<section id="prizes" class="bg-[#0E1A33] text-white section-pad border-t border-white/10">
  <div class="container-main">
    <!-- Header + Total Prize Pool Pill -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 js-reveal">
      <div class="max-w-xl">
        <p class="text-xs sm:text-sm font-semibold text-[#BAE6FD]">
          Prizes &amp; perks
        </p>
        <h2 class="h2 mt-2 !text-white">Prizes for winning teams</h2>
        <p class="mt-2 text-sm sm:text-base text-white/70 leading-relaxed">
          Cash awards and perks for overall winners and category winners
        </p>
      </div>

      <div class="inline-flex items-center gap-4 px-5 py-4 rounded-2xl bg-white text-[#0E1A33] shrink-0">
        <span class="w-10 h-10 rounded-xl bg-[#0B5EB8]/10 text-[#0B5EB8] flex items-center justify-center shrink-0" aria-hidden="true">
          <?= icon('trophy', 'w-5 h-5') ?>
        </span>
        <div>
          <p class="text-xs font-medium text-[#52607A]">Total prize pool</p>
          <p class="mt-1 text-2xl sm:text-3xl font-bold tracking-tight text-[#0E1A33]">
            <?= htmlspecialchars($prizes['total']) ?>
          </p>
        </div>
      </div>
    </div>

    <!-- 3 Tier Cards -->
    <div class="mt-8 sm:mt-10 grid grid-cols-2 md:grid-cols-3 gap-3 sm:gap-6">
      <?php foreach ($prizes['tiers'] as $idx => $tier): ?>
        <?php $isFirst = ($idx === 0); ?>
        <article class="rounded-2xl p-4 sm:p-6 flex flex-col justify-between js-reveal <?= $isFirst ? 'col-span-2 md:col-span-1 bg-[#0B5EB8] border border-white/20' : 'bg-[#142342] border border-white/12' ?>">
          <div>
            <div class="<?= $isFirst ? '' : 'min-h-[40px] sm:min-h-0' ?> flex items-start sm:items-center justify-between gap-3">
              <span class="inline-block px-3 py-1 rounded-full text-xs font-medium <?= $isFirst ? 'bg-white text-[#0B5EB8]' : 'bg-white/10 text-white/90' ?>">
                <?= htmlspecialchars($tier['rank']) ?>
              </span>
              <span class="hidden sm:inline font-mono text-xs tabular-nums <?= $isFirst ? 'text-white/80' : 'text-white/60' ?>">
                0<?= $idx + 1 ?>
              </span>
            </div>

            <p class="mt-3 sm:mt-6 <?= $isFirst ? 'text-4xl' : 'text-[28px]' ?> sm:text-4xl lg:text-[42px] font-bold tracking-tight text-white leading-none">
              <?= htmlspecialchars($tier['amount']) ?>
            </p>
          </div>

          <p class="mt-6 pt-4 border-t <?= $isFirst ? 'border-white/20 text-white/90' : 'border-white/10 text-white/70' ?> text-sm leading-relaxed">
            <?= htmlspecialchars($tier['note']) ?>
          </p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
