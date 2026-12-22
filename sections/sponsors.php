<?php
// Devicon v2.16.0 logos (MIT license), served from this site.
$devicon = 'assets/icons/tech';

$tech_row_left = [
    ['name' => 'React',      'icon' => "$devicon/react.svg"],
    ['name' => 'Next.js',    'icon' => "$devicon/nextjs.svg"],
    ['name' => 'TypeScript', 'icon' => "$devicon/typescript.svg"],
    ['name' => 'Python',     'icon' => "$devicon/python.svg"],
    ['name' => 'Node.js',    'icon' => "$devicon/nodejs.svg"],
    ['name' => 'Docker',     'icon' => "$devicon/docker.svg"],
    ['name' => 'AWS',        'icon' => "$devicon/amazonwebservices.svg"],
    ['name' => 'GitHub',     'icon' => "$devicon/github.svg"],
    ['name' => 'PostgreSQL', 'icon' => "$devicon/postgresql.svg"],
    ['name' => 'Kubernetes', 'icon' => "$devicon/kubernetes.svg"],
];

$tech_row_right = [
    ['name' => 'Tailwind CSS', 'icon' => "$devicon/tailwindcss.svg"],
    ['name' => 'PyTorch',      'icon' => "$devicon/pytorch.svg"],
    ['name' => 'TensorFlow',   'icon' => "$devicon/tensorflow.svg"],
    ['name' => 'Flutter',      'icon' => "$devicon/flutter.svg"],
    ['name' => 'Arduino',      'icon' => "$devicon/arduino.svg"],
    ['name' => 'Solidity',     'icon' => "$devicon/solidity.svg"],
    ['name' => 'MongoDB',      'icon' => "$devicon/mongodb.svg"],
    ['name' => 'Firebase',     'icon' => "$devicon/firebase.svg"],
    ['name' => 'Linux',        'icon' => "$devicon/linux.webp"],
    ['name' => 'Figma',        'icon' => "$devicon/figma.svg"],
    ['name' => 'Postman',      'icon' => "$devicon/postman.svg"],
];
?>
<section id="sponsors" class="bg-[#F7FAFC] text-[#0E1A33] border-y border-slate-200/80 section-pad overflow-hidden">

  <div class="container-main">
    <div class="max-w-xl js-reveal">
      <p class="font-mono text-xs font-medium text-[#0B5EB8]">
        Tech stack
      </p>
      <h2 class="h2 font-bold mt-2">Build with any stack</h2>
      <p class="mt-3 text-sm sm:text-base text-[#52607A] leading-relaxed">
        Use any framework, cloud service, AI model, or hardware kit.
      </p>
    </div>
  </div>

  <!-- 2-Row Dual-Direction Infinite Tech Stack Marquee (Official Devicon Logos, Zero Cards) -->
  <div class="mt-12 space-y-8">
    <!-- Row 1: Leftward -->
    <div class="su-magic-marquee" aria-label="Core engineering stack">
      <?php for ($loop = 0; $loop < 2; $loop++): ?>
        <div class="su-magic-track"<?= $loop === 1 ? ' aria-hidden="true"' : '' ?>>
          <?php foreach ($tech_row_left as $item): ?>
            <div class="su-tech-item">
              <img
                src="<?= htmlspecialchars($item['icon']) ?>"
                alt="<?= $loop === 0 ? htmlspecialchars($item['name']) : '' ?>"
                width="36"
                height="36"
                loading="lazy"
                decoding="async"
                class="w-8 h-8 sm:w-9 sm:h-9 object-contain shrink-0"
              >
              <span class="text-sm sm:text-base font-semibold text-[#0E1A33] tracking-tight whitespace-nowrap">
                <?= htmlspecialchars($item['name']) ?>
              </span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endfor; ?>
    </div>

    <!-- Row 2: Rightward (Reverse) -->
    <div class="su-magic-marquee su-magic-marquee--reverse" aria-label="AI, mobile, IoT and developer tools">
      <?php for ($loop = 0; $loop < 2; $loop++): ?>
        <div class="su-magic-track"<?= $loop === 1 ? ' aria-hidden="true"' : '' ?>>
          <?php foreach ($tech_row_right as $item): ?>
            <div class="su-tech-item">
              <img
                src="<?= htmlspecialchars($item['icon']) ?>"
                alt="<?= $loop === 0 ? htmlspecialchars($item['name']) : '' ?>"
                width="36"
                height="36"
                loading="lazy"
                decoding="async"
                class="w-8 h-8 sm:w-9 sm:h-9 object-contain shrink-0"
              >
              <span class="text-sm sm:text-base font-semibold text-[#0E1A33] tracking-tight whitespace-nowrap">
                <?= htmlspecialchars($item['name']) ?>
              </span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endfor; ?>
    </div>
  </div>
</section>
