<?php
/** One team on Admin > Teams. Needs $r, $activeId and $teamMessages. */
$id = (int)$r['id'];
$leaderPhone = preg_replace('/\D/', '', $r['leader_phone']);
$step = team_step($r);
$submitted = (int)$r['final_submission_locked'] === 1;
$rupees = static fn($amount) => '₹' . number_format((float)$amount);

// Each decision sits beside the evidence for it.
$checklist = [
    'fee' => [
        'title' => 'First payment, ' . $rupees($r['initial_amount_paid']),
        'done' => (bool)$r['is_verified'],
        'text' => 'Transaction ID: ' . ($r['initial_transaction_id'] ?: 'not given'),
        'files' => $r['has_payment_shot'] ? [['payment', 'Receipt']] : [],
        'action' => 'toggle_initial',
        'button' => 'Verify payment',
    ],
    'select' => [
        'title' => 'Idea',
        'done' => (bool)$r['is_selected'],
        'text' => $r['ps_no'] . ' · ' . $r['ps_name'],
        'files' => $r['has_doc'] ? [['document', 'Solution document']] : [],
        'action' => 'toggle_selected',
        'button' => 'Select team',
    ],
    'balance' => [
        'title' => 'Balance, ' . $rupees($r['final_payment_done'] ? $r['final_amount_paid'] : $r['pending_amount']),
        'done' => (bool)$r['final_payment_done'],
        'text' => $submitted ? 'Transaction ID: ' . ($r['final_transaction_id'] ?: 'not given')
            : ($r['is_selected'] ? 'The team has not paid online yet.' : 'Opens for the team once it is selected.'),
        'files' => $r['has_final_shot'] ? [['final_payment', 'Receipt']] : [],
        'action' => 'toggle_final',
        'button' => 'Verify balance',
    ],
    'confirm' => [
        'title' => 'Confirmation',
        'done' => (bool)$r['is_confirmed'],
        'text' => $r['is_confirmed'] ? 'The team is confirmed for the event.' : 'Confirm the team’s place at the event.',
        'files' => [],
        'action' => 'toggle_confirmed',
        'button' => 'Confirm team',
    ],
];
$current = $step === 'waiting' ? 'balance' : $step;
?>
<details class="team" id="team-<?= $id ?>"
         data-team-id="<?= $id ?>"
         data-step="<?= $step ?>"
         data-payment="<?= admin_escape($r['payment_status']) ?>"
         data-selected="<?= (int)$r['is_selected'] ?>"
         data-confirmed="<?= (int)$r['is_confirmed'] ?>"
         data-problem="<?= admin_escape(trim($r['ps_no']) . ' - ' . trim($r['ps_name'])) ?>"
         <?= $activeId === $id ? 'open' : '' ?>>
  <summary>
    <span class="team-name">
      <strong><?= admin_escape($r['team_name']) ?></strong>
      <span class="muted"><?= admin_escape($r['college']) ?></span>
      <span class="search-match" hidden></span>
    </span>
    <span class="team-meta">
      <span class="reference"><?= admin_escape($r['public_id'] ?: "#$id") ?></span>
      <span class="muted"><?= (int)$r['member_index'] ?> members</span>
    </span>
    <span class="badge <?= TEAM_STEPS[$step][1] ?>"><?= TEAM_STEPS[$step][0] ?></span>
    <?= admin_icon('ChevronDown') ?>
  </summary>
  <div class="team-body">
    <div class="team-grid">
      <section>
        <h2>Progress</h2>
        <ol class="checklist">
          <?php $number = 0; foreach ($checklist as $key => $item): $number++; ?>
            <li class="<?= $item['done'] ? 'done' : '' ?>" <?= $key === $current && !$item['done'] ? 'aria-current="step"' : '' ?>>
              <span class="step-mark"><?= $item['done'] ? admin_icon('CheckTickSquare', 14) . '<span class="sr-only">Done</span>' : $number ?></span>
              <div class="step-text">
                <strong><?= admin_escape($item['title']) ?></strong>
                <p><?= admin_escape($item['text']) ?></p>
                <?php if ($key === 'select' && !$item['done'] && (message_channel_enabled('email') || message_channel_enabled('whatsapp'))): ?>
                  <p>Selecting messages the team about the balance after 5 minutes. Undo before then to cancel.</p>
                <?php endif; ?>
              </div>
              <div class="step-actions">
                <?php foreach ($item['files'] as [$type, $label]): $file = "api/file?id={$id}&amp;type={$type}"; ?>
                  <a class="file" href="<?= $file ?>" target="_blank" rel="noopener"><?= admin_icon('File', 16) ?> <?= $label ?></a>
                  <a class="file" href="<?= $file ?>&amp;download=1" aria-label="Download <?= strtolower($label) ?>: <?= admin_escape($item['title']) ?>"><?= admin_icon('DownloadDown', 16) ?> Save</a>
                <?php endforeach; ?>
                <form method="post" action="<?= admin_escape($dashboardUrl) ?>">
                  <?= admin_token() ?>
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <input type="hidden" name="value" value="<?= $item['done'] ? 0 : 1 ?>">
                  <?php if ($item['done']): ?>
                    <button class="quiet" name="action" value="<?= $item['action'] ?>" aria-label="Undo: <?= $item['button'] ?>">Undo</button>
                  <?php else: ?>
                    <button class="<?= $key === $step ? 'primary' : '' ?>" name="action" value="<?= $item['action'] ?>"><?= $item['button'] ?></button>
                  <?php endif; ?>
                </form>
              </div>
            </li>
          <?php endforeach; ?>
        </ol>
        <form class="fee" method="post" action="<?= admin_escape($dashboardUrl) ?>">
          <?= admin_token() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <label>Total fee (₹)
            <input type="number" inputmode="decimal" min="0" step="0.01" name="total_amount" placeholder="e.g. 2000" required value="<?= admin_escape($r['total_amount']) ?>">
          </label>
          <button name="action" value="update_total">Save fee</button>
        </form>
      </section>

      <div class="team-details">
        <section>
          <h2>Team leader</h2>
          <strong><?= admin_escape($r['leader_name']) ?></strong>
          <p class="muted"><?= admin_escape($r['leader_phone']) ?> · <?= admin_escape($r['leader_email']) ?></p>
          <div class="contact-actions">
            <a class="button" href="tel:<?= admin_escape($leaderPhone) ?>"><?= admin_icon('Phone', 16) ?> Call</a>
            <?php if (strlen($leaderPhone) === 10): ?>
              <a class="button" href="https://wa.me/91<?= $leaderPhone ?>" target="_blank" rel="noopener"><?= admin_icon('WhatsApp', 16) ?> WhatsApp</a>
            <?php endif; ?>
            <a class="button" href="mailto:<?= admin_escape(rawurlencode($r['leader_email'])) ?>"><?= admin_icon('Envelope', 16) ?> Email</a>
          </div>
        </section>
        <section>
          <h2>Members</h2>
          <ul class="people">
            <?php
            // Older registrations can have six slots or list the leader in a different position.
            for ($i = 1; $i <= min(6, (int)$r['member_index']); $i++):
                $name = trim((string)$r["a{$i}_name"]);
                $phone = trim((string)$r["a{$i}_phone"]);
                $digits = preg_replace('/\D/', '', $phone);
                if ($name === '' && $phone === '') {
                    continue;
                }
                $isLeader = $digits !== '' && $digits === $leaderPhone;
            ?>
              <li data-role="<?= $isLeader ? 'Team leader' : 'Member ' . $i ?>">
                <div>
                  <strong><?= admin_escape($name ?: 'Name unavailable') ?></strong>
                  <small><?= $isLeader ? 'Team leader' : 'Member ' . $i ?></small>
                </div>
                <?php if ($digits !== ''): ?>
                  <a href="tel:<?= admin_escape($digits) ?>"><?= admin_escape($phone) ?></a>
                <?php else: ?>
                  <small>Phone unavailable</small>
                <?php endif; ?>
              </li>
            <?php endfor; ?>
          </ul>
        </section>
        <section>
          <h2>Registration</h2>
          <dl class="facts">
            <div><dt>Track</dt><dd><?= admin_escape(($r['category'] ?: 'Software') . ' · ' . $r['theme']) ?></dd></div>
            <div><dt>Registered</dt><dd><?= admin_escape(date('j M Y, g:i A', strtotime($r['created_at']))) ?></dd></div>
            <div><dt>Data consent</dt><dd><?= $r['privacy_consent_at'] ? admin_escape(date('j M Y', strtotime($r['privacy_consent_at'])) . ' (notice ' . $r['privacy_notice_version'] . ')') : 'Not recorded' ?></dd></div>
            <div><dt>WhatsApp updates</dt><dd><?= $r['whatsapp_opt_in_at'] ? 'Agreed' : 'Not agreed' ?></dd></div>
          </dl>
          <?php if ($r['public_id']): ?>
            <p><a class="file" target="_blank" rel="noopener" href="confirm?ref=<?= urlencode($r['public_id']) ?>">Open the team’s page <?= admin_icon('ExternalLinkSquare', 16) ?></a></p>
          <?php endif; ?>
        </section>
        <section>
          <h2>Messages</h2>
          <?php foreach ($teamMessages[$id] ?? [] as $message): ?>
            <div class="team-message">
              <span><?= MESSAGE_CHANNELS[$message['channel']] ?? '' ?> · <?= MESSAGE_TEMPLATES[$message['template']] ?? '' ?></span>
              <span class="badge <?= ['sent' => 'good', 'failed' => 'bad', 'held' => 'todo'][$message['status']] ?? '' ?>"><?= MESSAGE_STATES[$message['status']] ?? '' ?></span>
              <?php if (in_array($message['status'], ['failed', 'held'], true)): ?>
                <small><?= admin_escape($message['last_error']) ?> <a href="admin/messages">Open Messages</a></small>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
          <?php if (empty($teamMessages[$id])): ?>
            <p class="muted">No messages yet.</p>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </div>
</details>
