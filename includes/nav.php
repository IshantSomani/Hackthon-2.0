<?php
$nav_links = [
    ['href' => './#about', 'id' => 'about', 'label' => 'About'],
    ['href' => 'ps', 'id' => 'tracks', 'label' => 'Problem Statements'],
    ['href' => './#schedule', 'id' => 'schedule', 'label' => 'Schedule'],
    ['href' => './#prizes', 'id' => 'prizes', 'label' => 'Prizes'],
    ['href' => 'rules', 'id' => 'rules', 'label' => 'Rules'],
    ['href' => './#faq', 'id' => 'faq', 'label' => 'FAQs'],
    ['href' => 'contact', 'id' => 'contact', 'label' => 'Contact'],
];
$current_nav_page = (basename($_SERVER['SCRIPT_NAME'] ?? '', '.php') ?: 'index') . '.php';
$initial_active = match ($current_nav_page) {
    'rules.php'  => 'rules',
    'contact.php' => 'contact',
    'ps.php'     => 'tracks',
    'tracks.php' => 'tracks',
    'register.php', 'privacy.php', 'admin.php' => '',
    'confirm.php' => 'confirm',
    default      => 'top',
};
?>
<div class="sticky top-0 z-40" data-nav data-page="<?= htmlspecialchars($current_nav_page) ?>">
  <header class="bg-[#F7FAFC]/95 backdrop-blur-md border-b border-slate-200/80">
    <div class="w-full px-4 sm:px-8 xl:px-20 flex items-center justify-between h-[68px] sm:h-[76px]">
      <a href="./" class="flex items-center shrink-0" aria-label="SU_Hackathon 2.0 Home">
        <img src="assets/img/su-hackathon-logo-192.webp" alt="SU_Hackathon 2.0" width="56" height="56" decoding="async" class="h-11 sm:h-12 w-auto">
      </a>

      <nav class="hidden lg:flex items-center gap-5 xl:gap-8" aria-label="Primary Navigation">
        <?php foreach ($nav_links as $link): ?>
          <a
            href="<?= $link['href'] ?>"
            data-nav-id="<?= $link['id'] ?>"
            <?= $initial_active === $link['id'] ? 'aria-current="page"' : '' ?>
            class="group relative inline-flex items-center min-h-[44px] whitespace-nowrap text-sm font-semibold text-[#475569] hover:text-[#0E1A33] aria-[current]:text-[#0E1A33] transition-colors"
          >
            <?= $link['label'] ?>
            <span class="absolute inset-x-0 bottom-1.5 h-0.5 bg-[#0B5EB8] rounded-full opacity-0 group-aria-[current]:opacity-100 transition-opacity"></span>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="hidden lg:flex items-center">
        <a
          href="<?= htmlspecialchars($site['register_url']) ?>"
          class="group inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2 rounded-xl bg-[#0B5EB8] hover:bg-[#094D99] text-white text-sm font-semibold active:scale-[0.98] transition-[background-color,transform] duration-200"
        >
          <span>Register your team</span>
          <?= icon('arrow-right', 'w-4 h-4 transition-transform duration-200 ease-out group-hover:translate-x-1') ?>
        </a>
      </div>

      <a href="<?= htmlspecialchars($site['register_url']) ?>"
         class="lg:hidden ml-auto mr-3 inline-flex items-center min-h-[44px] px-4 rounded-xl bg-[#0B5EB8] hover:bg-[#094D99] text-white text-sm font-semibold transition-colors">
        Register
      </a>
      <button
        id="mobile-menu-toggle"
        type="button"
        class="lg:hidden inline-flex items-center justify-center w-11 h-11 min-w-[44px] min-h-[44px] rounded-lg text-[var(--navy)] hover:bg-slate-100 border border-slate-200/80 cursor-pointer transition-colors"
        aria-label="Open navigation menu"
        aria-controls="mobile-menu"
        aria-haspopup="dialog"
        aria-expanded="false"
      >
        <?= icon('burger-menu-three', 'w-5 h-5') ?>
      </button>
    </div>
  </header>

  <dialog id="mobile-menu" aria-label="Mobile Navigation">
    <div class="min-h-full bg-white p-5 flex flex-col justify-between gap-5">
      <div>
        <div class="flex items-center justify-between pb-4 border-b border-slate-200/80">
          <img src="assets/img/su-hackathon-logo-192.webp" alt="Sangam University" width="48" height="48" loading="lazy" decoding="async" class="h-12 w-auto">
          <button id="mobile-menu-close" type="button" class="w-11 h-11 min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-lg text-[var(--navy)]/80 hover:text-[var(--navy)] hover:bg-slate-100 cursor-pointer" aria-label="Close navigation menu">
            <?= icon('multiple-cross-cancel', 'w-5 h-5') ?>
          </button>
        </div>
        <nav class="mt-3 flex flex-col gap-1" aria-label="Mobile Links">
          <a
            href="./"
            <?= $initial_active === 'top' ? 'aria-current="page"' : '' ?>
            class="min-h-[44px] flex items-center px-4 py-2 rounded-lg text-base font-semibold text-[var(--navy)]/85 hover:text-[var(--navy)] hover:bg-slate-100 transition-colors"
           
          >Home</a>
          <?php foreach ($nav_links as $link): ?>
            <a
              href="<?= $link['href'] ?>"
             
              <?= $initial_active === $link['id'] ? 'aria-current="location"' : '' ?>
              class="min-h-[44px] flex items-center px-4 py-2 rounded-lg text-base font-semibold text-[var(--navy)]/85 hover:text-[var(--navy)] hover:bg-slate-100 transition-colors"
            >
              <?= $link['label'] ?>
            </a>
          <?php endforeach; ?>
          <a
            href="confirm"
            <?= $initial_active === 'confirm' ? 'aria-current="page"' : '' ?>
            class="min-h-[44px] flex items-center px-4 py-2 rounded-lg text-base font-semibold text-[var(--navy)]/85 hover:text-[var(--navy)] hover:bg-slate-100 transition-colors"
           
          >Check registration</a>
        </nav>
      </div>
      <div class="pt-4 border-t border-slate-200/80 flex flex-col gap-3">
        <a href="<?= htmlspecialchars($site['register_url']) ?>" class="group inline-flex items-center justify-center gap-2 min-h-[48px] px-5 py-3 rounded-xl bg-[#0B5EB8] hover:bg-[#094D99] text-white text-sm font-semibold w-full text-center active:scale-[0.98] transition-[background-color,transform] duration-200">
          <span>Register your team</span>
          <?= icon('arrow-right', 'w-4 h-4 transition-transform duration-200 ease-out group-hover:translate-x-1') ?>
        </a>
      </div>
    </div>
  </dialog>
</div>
