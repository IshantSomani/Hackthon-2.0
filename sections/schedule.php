<?php
require_once dirname(__DIR__) . '/backend/content.php';
$types  = $types ?? ['ceremony' => 'Ceremony', 'build' => 'Build', 'mentor' => 'Mentoring', 'judging' => 'Judging', 'break' => 'Meals & Breaks'];
$colors = $colors ?? ['ceremony' => '#0B5EB8', 'build' => '#1B8E36', 'mentor' => '#0284C7', 'judging' => '#7C3AED', 'break' => '#64748B'];
$days   = $days ?? [['SAT', 20], ['SUN', 21]];
$events = $events ?? [];
$cell = new DateTime('2027-02-01');
$cell->modify('-' . $cell->format('w') . ' days');
?>
<section id="schedule" class="bg-white border-b border-slate-200/80 section-pad">

  <div class="container-main">
    <!-- Section Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8 js-reveal">
      <div class="max-w-xl">
        <p class="font-mono text-xs font-semibold uppercase tracking-[0.14em] text-[#0B5EB8]">
          Schedule · 20–21&nbsp;Feb&nbsp;2027
        </p>
        <h2 class="h2 mt-2.5">Weekend schedule</h2>
        <p class="mt-2.5 text-sm sm:text-base text-[#52607A] leading-relaxed">
          Select a session to see its room and details.
        </p>
      </div>
      <a
        href="assets/schedule.ics"
        download="su-hackathon-2.0.ics"
        class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 rounded-xl bg-[#0B5EB8] hover:bg-[#094D99] text-white text-sm font-bold shrink-0 transition-colors"
      >
        <?= icon('calendar', 'w-4 h-4') ?>
        <span>Add to calendar</span>
      </a>
    </div>

    <!-- Google Calendar Style Board -->
    <div class="gcal-shell js-reveal" id="cal">
      <aside class="gcal-side">
        <div>
          <p class="text-sm font-bold text-[#0E1A33] mb-3">February 2027</p>
          <div class="gcal-mini-grid">
            <?php foreach (['S', 'M', 'T', 'W', 'T', 'F', 'S'] as $w): ?>
              <span class="gcal-mini-w"><?= $w ?></span>
            <?php endforeach; ?>
            <?php for ($i = 0; $i < 42; $i++): $in = $cell->format('n') == 2; $n = (int)$cell->format('j'); $ev = $in && in_array($n, [20, 21]); ?>
              <?php if ($ev): $dayIdx = ($n === 20) ? 0 : 1; ?>
                <button type="button" class="gcal-mini-d is-ev<?= $dayIdx === 0 ? ' is-active' : '' ?>" data-cal-day="<?= $dayIdx ?>" aria-label="February <?= $n ?>, 2027"><?= $n ?></button>
              <?php else: ?>
                <span class="gcal-mini-d<?= !$in ? ' is-out' : '' ?>"><?= $n ?></span>
              <?php endif; ?>
            <?php $cell->modify('+1 day'); endfor; ?>
          </div>
        </div>

        <div>
          <p class="font-mono text-xs font-semibold uppercase tracking-[0.12em] text-[#64748B] mb-2.5">
            Show
          </p>
          <ul class="gcal-flt">
            <?php foreach ($types as $k => $v): ?>
              <li>
                <label style="--c:<?= $colors[$k] ?>">
                  <input type="checkbox" data-type="<?= $k ?>" checked>
                  <span><?= htmlspecialchars($v) ?></span>
                </label>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="pt-4 border-t border-slate-200">
          <p class="font-mono text-xs font-semibold uppercase tracking-[0.12em] text-[#64748B] mb-1.5">
            Venue
          </p>
          <p class="text-xs text-[#475569] leading-relaxed">
            Sangam University, Bhilwara<br>
            <span class="text-[#64748B]">All times in IST</span>
          </p>
        </div>
      </aside>

      <div class="gcal-main">
        <div class="gcal-head">
          <span class="gcal-tz">IST</span>
          <?php foreach ($days as $i => [$w, $n]): ?>
            <button type="button" class="dh<?= $i === 0 ? ' is-active' : '' ?>" data-day="<?= $i ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>">
              <span class="dh__w"><?= $w ?></span>
              <span class="dh__n"><?= $n ?></span>
            </button>
          <?php endforeach; ?>
        </div>

        <div class="gcal-scroll">
          <div class="gcal-grid">
            <div class="gcal-axis">
              <?php for ($h = 8; $h < 22; $h++): ?>
                <span><?= ($h % 12 ?: 12) . ($h < 12 ? ' AM' : ' PM') ?></span>
              <?php endfor; ?>
            </div>

            <?php foreach ($days as $i => $d): ?>
              <div class="col<?= $i === 0 ? ' is-active' : '' ?>" data-day="<?= $i ?>">
                <?php foreach ($events as $e): ?>
                  <?php if ($e['d'] === $i): $when = ucfirst(strtolower($d[0])) . ' ' . $d[1] . "\u{00A0}Feb, " . fmt($e['s']) . ' – ' . fmt($e['e']); $hours = $e['e'] - $e['s']; ?>
                    <button
                      type="button"
                      class="ev ev--<?= $e['t'] ?>"
                      style="--s:<?= $e['s'] ?>;--e:<?= $e['e'] ?>;--c:<?= $colors[$e['t']] ?>"
                      data-type="<?= $e['t'] ?>"
                      data-title="<?= htmlspecialchars($e['title']) ?>"
                      data-when="<?= $when ?>"
                      data-length="<?= $hours . "\u{00A0}" . ($hours == 1 ? 'hour' : 'hours') ?>"
                      data-where="<?= htmlspecialchars($e['where']) ?>"
                      data-desc="<?= htmlspecialchars($e['desc']) ?>"
                      data-tag="<?= $types[$e['t']] ?>"
                      aria-label="<?= htmlspecialchars($e['title']) . ', ' . $when ?>"
                    >
                      <b><?= htmlspecialchars($e['title']) ?></b>
                      <?php if ($e['e'] - $e['s'] >= 1): ?>
                        <small><?= fmt($e['s']) ?> – <?= fmt($e['e']) ?></small>
                      <?php endif; ?>
                    </button>
                  <?php endif; ?>
                <?php endforeach; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="pop" id="pop" role="dialog" aria-labelledby="pop-title" hidden>
          <button type="button" class="pop__x" aria-label="Close"><?= icon('multiple-cross-cancel', 'w-5 h-5') ?></button>
          <span class="pop__tag"></span>
          <h3 id="pop-title"></h3>
          <p class="pop__row"><?= icon('clock', 'w-4 h-4') ?><span><span class="pop__when"></span> <span class="pop__length"></span></span></p>
          <p class="pop__row"><?= icon('map-pin', 'w-4 h-4') ?><span class="pop__where"></span></p>
          <p class="pop__desc"></p>
        </div>
      </div>
    </div>
  </div>


</section>
