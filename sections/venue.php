<section id="venue" class="bg-white section-pad">
  <div class="container-main">
    <div class="text-center max-w-2xl mx-auto mb-10 js-reveal">
      <p class="font-mono text-xs font-semibold uppercase tracking-[0.14em] text-[#0B5EB8]">
        Campus Directions &amp; Support
      </p>
      <h2 class="h2 mt-2.5">Find us on campus.</h2>
      <p class="mt-2.5 text-sm sm:text-base text-[#52607A] leading-relaxed">
        Reach Sangam University easily by rail, air, or road, or contact the organizing desk directly.
      </p>
    </div>
  </div>

  <div id="contact" class="container-main grid grid-cols-1 lg:grid-cols-[1.15fr_0.85fr] gap-8 lg:gap-12 items-start">
    <!-- Left: Framed Google Map Card -->
    <div class="rounded-2xl bg-white p-2 border border-slate-200/90 shadow-[0_14px_34px_rgba(14,26,51,0.08)] js-reveal">
      <div class="rounded-xl overflow-hidden h-[320px] sm:h-[420px] lg:h-[480px] bg-slate-100">
        <iframe
          title="Sangam University Bhilwara Location Map"
          src="<?= htmlspecialchars($venue['map_embed']) ?>"
          class="w-full h-full border-0"
          loading="lazy"
          referrerpolicy="no-referrer-when-downgrade"
        ></iframe>
      </div>
      <div class="px-3 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div class="flex items-start gap-2 text-xs sm:text-sm text-[#475569]">
          <?= icon('map-pin', 'w-4 h-4 mt-0.5 text-[#0B5EB8] shrink-0') ?>
          <span><?= htmlspecialchars($venue['address']) ?></span>
        </div>
        <a
          href="https://www.google.com/maps/search/?api=1&query=Sangam+University+Bhilwara+Rajasthan"
          target="_blank"
          rel="noopener noreferrer"
          class="inline-flex items-center gap-1.5 min-h-[44px] text-sm font-semibold text-[#0B5EB8] hover:underline shrink-0"
        >
          <span>Directions</span>
          <?= icon('arrow-right', 'w-4 h-4 -rotate-45') ?>
        </a>
      </div>
    </div>

    <!-- Right: Getting Here + Direct Contact Cards -->
    <div class="space-y-6 js-reveal">
      <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/90 p-4 sm:p-7">
        <p class="font-mono text-xs font-semibold uppercase tracking-[0.14em] text-[#0B5EB8]">
          Getting Here
        </p>
        <h2 class="mt-2 text-xl sm:text-2xl font-extrabold text-[#0E1A33]">
          <?= htmlspecialchars($venue['name']) ?>
        </h2>

        <ul class="mt-5 space-y-3.5">
          <?php foreach ($venue['travel'] as $note): ?>
            <li class="flex items-start gap-3 text-sm text-[#475569] leading-relaxed">
              <span class="mt-0.5 w-7 h-7 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-[#0B5EB8] shrink-0" aria-hidden="true">
                <?= icon('map', 'w-3.5 h-3.5') ?>
              </span>
              <span><?= htmlspecialchars($note) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="flex flex-col gap-3">
        <a
          href="mailto:<?= htmlspecialchars($site['email']) ?>"
          class="group rounded-2xl bg-white border border-slate-200/90 px-5 py-4 shadow-sm hover:border-[#0B5EB8]/45 transition-colors flex flex-wrap items-center justify-between gap-3"
        >
          <div class="flex items-center gap-3 shrink-0">
            <div class="w-9 h-9 rounded-lg bg-[#0B5EB8]/10 text-[#0B5EB8] flex items-center justify-center shrink-0" aria-hidden="true">
              <?= icon('envelope', 'w-4 h-4') ?>
            </div>
            <p class="font-mono text-xs font-semibold uppercase tracking-[0.12em] text-[#0B5EB8]">
              Email Desk
            </p>
          </div>
          <p class="text-xs sm:text-sm font-bold text-[#0E1A33] group-hover:text-[#0B5EB8] [overflow-wrap:anywhere] sm:break-normal transition-colors">
            <?= htmlspecialchars($site['email']) ?>
          </p>
        </a>

        <a
          href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', $site['phone'])) ?>"
          class="group rounded-2xl bg-white border border-slate-200/90 px-5 py-4 shadow-sm hover:border-[#0B5EB8]/45 transition-colors flex flex-wrap items-center justify-between gap-3"
        >
          <div class="flex items-center gap-3 shrink-0">
            <div class="w-9 h-9 rounded-lg bg-[#0B5EB8]/10 text-[#0B5EB8] flex items-center justify-center shrink-0" aria-hidden="true">
              <?= icon('phone', 'w-4 h-4') ?>
            </div>
            <p class="font-mono text-xs font-semibold uppercase tracking-[0.12em] text-[#0B5EB8]">
              Coordinator Helpline
            </p>
          </div>
          <p class="text-xs sm:text-sm font-bold text-[#0E1A33] group-hover:text-[#0B5EB8] tabular-nums transition-colors">
            <?= htmlspecialchars($site['phone']) ?>
          </p>
        </a>
      </div>
    </div>
  </div>
</section>
