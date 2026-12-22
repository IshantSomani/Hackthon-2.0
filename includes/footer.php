<footer class="w-full overflow-hidden bg-[#091224] text-white border-t border-white/10">
  <div class="w-full px-4 sm:px-8 lg:px-14 xl:px-20 pt-12 sm:pt-16 lg:pt-20">
    <!-- Top Grid: Brand + Relevant Columns (No University section) -->
    <div class="grid grid-cols-2 md:grid-cols-[1fr_1fr_1.5fr] lg:grid-cols-[1.35fr_0.85fr_0.85fr_1.25fr] gap-x-6 gap-y-10 items-start">
      <!-- Brand Mark + social profiles (set in backend/content.php) -->
      <div class="col-span-2 md:col-span-3 lg:col-span-1 flex flex-col items-start">
        <a href="./" class="relative inline-flex items-center justify-center w-16 h-16 sm:w-20 sm:h-20" aria-label="SU_Hackathon 2.0 Home">
          <span class="absolute top-[1.5%] left-[6%] w-[86%] aspect-square rounded-full bg-white" aria-hidden="true"></span>
          <img
            src="assets/img/su-hackathon-logo-192.webp"
            alt="SU_Hackathon 2.0"
            width="96"
            height="96"
            loading="lazy"
            decoding="async"
            class="relative z-10 w-full h-full object-contain"
          >
        </a>
        <p class="mt-4 text-sm text-white/70 max-w-xs leading-relaxed">
          SU_Hackathon 2.0, a national student hackathon at Sangam University, Bhilwara.
        </p>

        <div class="mt-4 flex flex-wrap items-center gap-2">
          <?php foreach ($site['social'] as $profile): ?>
            <a
              href="<?= htmlspecialchars($profile['url']) ?>"
              target="_blank"
              rel="noopener noreferrer"
              aria-label="Sangam University on <?= htmlspecialchars($profile['name']) ?>"
              title="<?= htmlspecialchars($profile['name']) ?>"
              class="w-11 h-11 rounded-lg bg-white/[0.06] border border-white/12 flex items-center justify-center text-white/80 hover:text-white hover:border-[#60A5FA]/50 hover:bg-white/10 transition-colors"
            >
              <?= icon($profile['icon'], 'w-[18px] h-[18px]', '1.8') ?>
            </a>
          <?php endforeach; ?>
          <a
            href="https://sangamuniversity.ac.in"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="Sangam University website"
            title="Website"
            class="w-11 h-11 rounded-lg bg-white/[0.06] border border-white/12 flex items-center justify-center text-white/80 hover:text-white hover:border-[#60A5FA]/50 hover:bg-white/10 transition-colors"
          >
            <?= icon('globe', 'w-[18px] h-[18px]') ?>
          </a>
        </div>
      </div>

      <!-- Pages -->
      <div>
        <p class="text-sm font-bold text-white">Pages</p>
        <ul class="mt-3 text-sm text-white/70">
          <li><a href="./" class="inline-flex items-center min-h-[44px] min-w-[44px] hover:text-[#60A5FA] transition-colors">Home</a></li>
          <li><a href="./#about" class="inline-flex items-center min-h-[44px] min-w-[44px] hover:text-[#60A5FA] transition-colors">About</a></li>
          <li><a href="ps" class="inline-flex items-center min-h-[44px] min-w-[44px] hover:text-[#60A5FA] transition-colors">Problem Statements</a></li>
          <li><a href="./#schedule" class="inline-flex items-center min-h-[44px] min-w-[44px] hover:text-[#60A5FA] transition-colors">Schedule</a></li>
          <li><a href="./#prizes" class="inline-flex items-center min-h-[44px] min-w-[44px] hover:text-[#60A5FA] transition-colors">Prizes</a></li>
        </ul>
      </div>

      <!-- Event -->
      <div>
        <p class="text-sm font-bold text-white">Event</p>
        <ul class="mt-3 text-sm text-white/70">
          <li><a href="<?= htmlspecialchars($site['register_url']) ?>" class="inline-flex items-center min-h-[44px] min-w-[44px] hover:text-[#60A5FA] transition-colors">Register Team</a></li>
          <li><a href="rules" class="inline-flex items-center min-h-[44px] min-w-[44px] hover:text-[#60A5FA] transition-colors">Rules</a></li>
          <li><a href="./#faq" class="inline-flex items-center min-h-[44px] min-w-[44px] hover:text-[#60A5FA] transition-colors">FAQs</a></li>
          <li><a href="contact" class="inline-flex items-center min-h-[44px] min-w-[44px] hover:text-[#60A5FA] transition-colors">Contact</a></li>
          <li><a href="privacy" class="inline-flex items-center min-h-[44px] min-w-[44px] hover:text-[#60A5FA] transition-colors">Privacy Notice</a></li>
        </ul>
      </div>

      <!-- Contact -->
      <div class="col-span-2 md:col-span-1 min-w-0">
        <p class="text-sm font-bold text-white">Contact</p>
        <ul class="mt-3 text-sm text-white/70">
          <li class="flex items-center gap-2.5 min-h-[44px]">
            <?= icon('envelope', 'w-4 h-4 text-[#60A5FA] shrink-0') ?>
            <a href="mailto:<?= htmlspecialchars($site['email']) ?>" class="inline-flex items-center min-h-[44px] hover:text-[#60A5FA] break-all transition-colors"><?= htmlspecialchars($site['email']) ?></a>
          </li>
          <li class="flex items-center gap-2.5 min-h-[44px]">
            <?= icon('phone', 'w-4 h-4 text-[#60A5FA] shrink-0') ?>
            <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', $site['phone'])) ?>" class="inline-flex items-center min-h-[44px] tabular-nums hover:text-[#60A5FA] transition-colors"><?= htmlspecialchars($site['phone']) ?></a>
          </li>
          <li class="flex items-center gap-2.5 min-h-[44px]">
            <?= icon('map-pin', 'w-4 h-4 text-[#60A5FA] shrink-0') ?>
            <span>NH-79, Bhilwara, Rajasthan 311001</span>
          </li>
        </ul>
      </div>
    </div>

    <!-- Full-Width Display Wordmark -->
    <div class="mt-12 sm:mt-16 pb-3 sm:pb-5 overflow-hidden select-none pointer-events-none" aria-hidden="true">
      <p class="font-extrabold tracking-[-0.03em] leading-[0.86] text-[clamp(2.15rem,9.4vw,10rem)] text-white/[0.05] whitespace-nowrap text-center">
        SU_Hackathon 2.0
      </p>
    </div>
  </div>

  <!-- Bottom Bar -->
  <div class="w-full border-t border-white/10 px-4 sm:px-8 lg:px-14 xl:px-20 py-5 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-white/60">
    <p>&copy; <?= date('Y') ?> SU_Hackathon 2.0. All rights reserved.</p>
    <a href="#top" id="back-to-top" class="min-h-[44px] inline-flex items-center gap-1.5 font-mono uppercase tracking-wider text-white/80 hover:text-[#60A5FA] transition-colors">
      <span>Back to top</span>
      <?= icon('arrow-up', 'w-3.5 h-3.5') ?>
    </a>
  </div>
</footer>
</body>
</html>
