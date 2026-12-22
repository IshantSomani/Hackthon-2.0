<?php
/** Points for each criterion, then the remarks. Needs $score. */
foreach (JUDGING_CRITERIA as $key => [$name, $max]): $value = (int)$score['score_' . $key]; ?>
  <div class="score-line">
    <span><?= $name ?></span> <span class="num"><b><?= $value ?></b> / <?= $max ?></span>
    <div class="meter" aria-hidden="true"><i style="width:<?= round($value / $max * 100) ?>%"></i></div>
  </div>
<?php endforeach;
if ((string)$score['remarks'] !== ''): ?>
  <h2>Remarks</h2>
  <p><?= nl2br(admin_escape($score['remarks'])) ?></p>
<?php endif;
