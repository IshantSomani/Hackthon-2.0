<section id="about" class="bg-[#F7FAFC]">
  <!-- Upper About Split -->
  <div class="border-b border-slate-200/80 py-14 sm:py-18 lg:py-20">
    <div class="container-main">
      <div class="grid grid-cols-1 lg:grid-cols-[1.05fr_0.95fr] gap-10 lg:gap-14 items-center">
        <!-- Left Copy & Details -->
        <div class="lg:order-1 js-reveal">
          <p class="font-mono text-xs font-semibold text-[#0B5EB8]">
            About SU_Hackathon 2.0
          </p>

          <h2 class="mt-2.5 text-[clamp(1.75rem,1.4rem+1.55vw,2.625rem)] text-balance font-bold tracking-[-0.025em] leading-[1.1] text-[#0E1A33]">
            A 36-hour hackathon focused on <span class="text-[#0B5EB8]">working prototypes</span>
          </h2>

          <p class="mt-4 max-w-xl text-sm sm:text-base text-[#475569] leading-relaxed">
            Student teams meet at Sangam University, Bhilwara for 36&nbsp;hours of building across Software and Hardware tracks. Industry mentors check in with teams overnight, and finalists present their working prototypes on stage to the jury.
          </p>

          <!-- Key Event Details -->
          <dl class="mt-6 grid grid-cols-2 gap-2.5 sm:gap-3 max-w-xl">
            <div class="rounded-xl bg-white border border-slate-200/80 px-3.5 sm:px-4 py-3">
              <dt class="text-xs text-[#64748B]">Format &amp; Dates</dt>
              <dd class="mt-0.5 text-sm font-semibold text-[#0E1A33] tabular-nums">36&nbsp;hours · Feb&nbsp;20–21, 2027</dd>
            </div>
            <div class="rounded-xl bg-white border border-slate-200/80 px-3.5 sm:px-4 py-3">
              <dt class="text-xs text-[#64748B]">Team Size</dt>
              <dd class="mt-0.5 text-sm font-semibold text-[#0E1A33] tabular-nums">4–5&nbsp;students per team</dd>
            </div>
            <div class="rounded-xl bg-white border border-slate-200/80 px-3.5 sm:px-4 py-3">
              <dt class="text-xs text-[#64748B]">Categories</dt>
              <dd class="mt-0.5 text-sm font-semibold text-[#0E1A33]">Software &amp; Hardware tracks</dd>
            </div>
            <div class="rounded-xl bg-white border border-slate-200/80 px-3.5 sm:px-4 py-3">
              <dt class="text-xs text-[#64748B]">Venue &amp; Support</dt>
              <dd class="mt-0.5 text-sm font-semibold text-[#0E1A33]">On-campus stay, meals &amp; mentors</dd>
            </div>
          </dl>

          <!-- Actions -->
          <div class="mt-7 grid grid-cols-2 sm:flex sm:flex-wrap gap-3">
            <a
              href="#schedule"
              class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 sm:px-6 rounded-xl bg-[#0B5EB8] hover:bg-[#094D99] text-white text-sm font-semibold transition-colors"
            >
              <span>View schedule</span>
              <?= icon('arrow-right', 'w-4 h-4') ?>
            </a>
            <a
              href="#tracks"
              class="inline-flex items-center justify-center min-h-[44px] px-4 sm:px-6 rounded-xl bg-white hover:bg-slate-50 text-[#0E1A33] text-sm font-semibold border border-slate-200/90 transition-colors"
            >
              View tracks
            </a>
          </div>
        </div>

        <!-- Right 2x2 Tilted Photo Collage -->
        <div class="lg:order-2 js-reveal relative">
          <div class="relative mx-auto max-w-[540px] px-1 sm:px-3 pt-2 pb-2">
            <!-- Soft Geometric Backdrop Accents -->
            <div class="pointer-events-none absolute inset-0 sm:-inset-3 -z-0 overflow-hidden rounded-3xl" aria-hidden="true">
              <div class="absolute top-3 left-3 h-32 w-32 sm:h-44 sm:w-44 rounded-full bg-[#0B5EB8]/10 blur-2xl"></div>
              <div class="absolute bottom-4 right-3 h-36 w-36 sm:h-48 sm:w-48 rounded-full bg-sky-300/20 blur-2xl"></div>
              <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 h-52 w-52 sm:h-72 sm:w-72 rounded-3xl border border-[#0B5EB8]/10 rotate-12 bg-gradient-to-br from-slate-50/80 to-blue-50/40"></div>
            </div>

            <!-- 2x2 Collage Grid + Centered Emblem -->
            <div class="relative z-10 grid grid-cols-2 gap-3 sm:gap-4 pb-2 sm:pb-5">
              <div class="rounded-2xl bg-white p-1.5 shadow-[0_14px_34px_rgba(14,26,51,0.12)] border border-slate-200/70 transition-transform duration-300 sm:-rotate-2 hover:rotate-0">
                <?= photo('assets/img/about/about-1.jpg', 'Students collaborating during SU_Hackathon 2026', '(max-width: 639px) 45vw, 260px', ['width' => 480, 'height' => 320, 'class' => 'w-full aspect-[4/3] object-cover rounded-xl']) ?>
              </div>

              <div class="rounded-2xl bg-white p-1.5 shadow-[0_14px_34px_rgba(14,26,51,0.12)] border border-slate-200/70 transition-transform duration-300 sm:translate-y-3 sm:rotate-2 hover:rotate-0">
                <?= photo('assets/img/about/about-2.jpg', 'Mentors guiding teams at SU_Hackathon 2026', '(max-width: 639px) 45vw, 260px', ['width' => 480, 'height' => 320, 'class' => 'w-full aspect-[4/3] object-cover rounded-xl']) ?>
              </div>

              <div class="rounded-2xl bg-white p-1.5 shadow-[0_14px_34px_rgba(14,26,51,0.12)] border border-slate-200/70 transition-transform duration-300 sm:rotate-1 hover:rotate-0">
                <?= photo('assets/img/about/about-3.jpg', 'Hackathon participants building prototypes on campus', '(max-width: 639px) 45vw, 260px', ['width' => 480, 'height' => 320, 'class' => 'w-full aspect-[4/3] object-cover rounded-xl']) ?>
              </div>

              <div class="rounded-2xl bg-white p-1.5 shadow-[0_14px_34px_rgba(14,26,51,0.12)] border border-slate-200/70 transition-transform duration-300 sm:translate-y-3 sm:-rotate-1 hover:rotate-0">
                <?= photo('assets/img/about/about-4.jpg', 'Live project demos at Sangam University', '(max-width: 639px) 45vw, 260px', ['width' => 480, 'height' => 320, 'class' => 'w-full aspect-[4/3] object-cover rounded-xl']) ?>
              </div>

              <!-- Centered Circular Emblem -->
              <div class="pointer-events-none absolute inset-0 flex items-center justify-center z-20">
                <?= photo('assets/hero/su-emblem.png', 'Sangam University Hackathon Emblem', '192px', ['width' => 192, 'height' => 187, 'class' => 'w-28 h-28 sm:w-40 sm:h-40 md:w-48 md:h-48 object-contain drop-shadow-[0_14px_28px_rgba(14,26,51,0.28)]']) ?>
              </div>
            </div>

            <!-- Collage Caption -->
            <p class="relative z-10 mt-3 sm:mt-4 text-center font-mono text-xs font-semibold uppercase tracking-[0.14em] text-[#5B6B8C]">
              Moments from SU_HACKATHON 2026
            </p>
          </div>
        </div>
      </div>

      <!-- Integrated Hackathon Stats Row -->
      <div class="mt-12 pt-10 border-t border-slate-200/80 grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4 js-reveal" aria-label="Hackathon at a glance">
        <?php foreach ($stats as $stat): ?>
          <div class="rounded-2xl bg-white border border-slate-200/90 p-5 sm:p-6 flex flex-col justify-center">
            <div class="text-2xl sm:text-3xl font-extrabold tracking-tight tabular-nums <?= $stat['accent'] ? 'text-[#0B5EB8]' : 'text-[#0E1A33]' ?>">
              <?php if (!empty($stat['display'])): ?>
                <span><?= htmlspecialchars($stat['display']) ?></span>
              <?php else: ?>
                <?php if (!empty($stat['prefix'])): ?><span><?= htmlspecialchars($stat['prefix']) ?></span><?php endif; ?>
                <span
                  class="js-countup"
                  data-target="<?= (int)$stat['value'] ?>"
                  data-suffix="<?= htmlspecialchars($stat['suffix'] ?? '') ?>"
                ><?= (int)$stat['value'] . htmlspecialchars($stat['suffix'] ?? '') ?></span>
              <?php endif; ?>
            </div>
            <p class="mt-2 font-mono text-xs uppercase tracking-[0.12em] text-[#5B6B8C]">
              <?= htmlspecialchars($stat['label']) ?>
            </p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
