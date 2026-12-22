<section id="register" class="bg-[#0E1A33] text-white border-t border-white/10">
  <div class="container-main py-12 sm:py-16 lg:py-20">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
      <div class="max-w-xl">
        <p class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-[#BAE6FD]">
          <span class="w-2 h-2 rounded-full bg-[#4ADE80] shrink-0" aria-hidden="true"></span>
          <span>Registrations open · <?= htmlspecialchars($site['dates_short']) ?></span>
        </p>
        <h2 class="h2 mt-2 !text-white">
          Got an idea to build?
        </h2>
        <p class="mt-2 text-sm sm:text-base text-white/75 leading-relaxed">
          Put together a team of 4–5&nbsp;members and register before <?= htmlspecialchars($site['reg_close_date']) ?>
        </p>
      </div>

      <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-4 shrink-0 lg:self-end">
        <a
          href="<?= htmlspecialchars($site['register_url']) ?>"
          class="group inline-flex items-center justify-center gap-2 min-h-[44px] px-6 py-3 rounded-xl bg-white hover:bg-[#F1F5F9] text-[#0E1A33] text-sm font-bold transition-colors duration-200"
        >
          <span>Register your team</span>
          <?= icon('arrow-right', 'w-4 h-4 transition-transform duration-200 ease-out group-hover:translate-x-0.5') ?>
        </a>
        <a
          href="ps"
          class="inline-flex items-center justify-center min-h-[44px] px-5 py-3 rounded-xl bg-white/10 hover:bg-white/15 text-white text-sm font-semibold border border-white/12 transition-colors"
        >
          View problem statements
        </a>
      </div>
    </div>
  </div>
</section>
