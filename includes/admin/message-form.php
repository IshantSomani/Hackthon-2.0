<?php
/** One settings form on Admin > Messages. Needs $group, $errors, $posted and $openGroup. */
$isRetry = $openGroup === $group && $errors;
$isOn = isset(MESSAGE_SWITCHES[$group]) && message_setting(MESSAGE_SWITCHES[$group], '1') !== '0';
$placeholders = [
    'SITE_URL' => 'https://example.com',
    'MAIL_HOST' => 'e.g. smtp.example.com',
    'MAIL_PORT' => 'e.g. 587',
    'MAIL_USER' => 'e.g. hello@example.com',
    'MAIL_PASS' => 'Mailbox password',
    'MAIL_FROM' => 'e.g. hello@example.com',
    'MAIL_FROM_NAME' => 'e.g. SU_Hackathon 2.0',
    'MAIL_REPLY_TO' => 'e.g. help@example.com',
    'MAIL_PER_MINUTE' => 'e.g. 6',
    'MAIL_PER_DAY' => 'e.g. 200',
    'WHATSAPP_AUTH_KEY' => 'Auth key from facesoft.in',
    'WHATSAPP_INSTANCE_ID' => 'Instance ID from facesoft.in',
    'WHATSAPP_PER_MINUTE' => 'e.g. 2',
    'WHATSAPP_PER_DAY' => 'e.g. 100',
    'WHATSAPP_SUCCESS_TEXT' => 'e.g. message queued',
];
?>
<form method="post" action="admin/messages#setup-<?= $group ?>" autocomplete="off">
  <?= admin_token() ?>
  <input type="hidden" name="group" value="<?= $group ?>">
  <?php foreach (MESSAGE_SETTINGS[$group] as $key => [$label, $type, $default, $required, $hint]):
      $saved = message_setting($key, $default);
      $value = $isRetry ? (string)($posted[$key] ?? '') : $saved;
      if ($key === 'SITE_URL' && $value === '' && !$isRetry) {
          $value = (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off' ? 'http://' : 'https://') . ($_SERVER['HTTP_HOST'] ?? '') . rtrim($base, '/');
      }
      $fieldError = $isRetry ? ($errors[$key] ?? '') : '';
      $describedBy = $fieldError !== '' || $hint !== '' ? 'aria-describedby="note-' . $key . '"' : '';
  ?>
    <label <?= $type === 'url' || $key === 'WHATSAPP_SUCCESS_TEXT' ? 'class="wide"' : '' ?>>
      <span><?= $label ?><?= $required ? '' : ' <span class="optional">(optional)</span>' ?></span>
      <?php if ($type === 'secret'): ?>
        <input type="password" name="<?= $key ?>" autocomplete="new-password" placeholder="<?= $saved !== '' ? 'Saved. Leave empty to keep it' : $placeholders[$key] ?>" <?= $describedBy ?> <?= $fieldError ? 'aria-invalid="true"' : '' ?>>
      <?php else: ?>
        <input type="<?= in_array($type, ['url', 'email'], true) ? $type : 'text' ?>" name="<?= $key ?>" value="<?= admin_escape($value) ?>" placeholder="<?= $placeholders[$key] ?>"
               <?= in_array($type, ['port', 'minute', 'day'], true) ? 'inputmode="numeric"' : '' ?> <?= $describedBy ?> <?= $fieldError ? 'aria-invalid="true"' : '' ?>>
      <?php endif; ?>
      <?php if ($fieldError !== ''): ?>
        <span class="field-error" id="note-<?= $key ?>"><?= admin_escape($fieldError) ?></span>
      <?php elseif ($hint !== ''): ?>
        <span class="hint" id="note-<?= $key ?>"><?= $hint ?></span>
      <?php endif; ?>
    </label>
  <?php endforeach; ?>
  <?php if (isset(MESSAGE_SWITCHES[$group])): ?>
    <label class="check wide"><input type="checkbox" name="enabled" value="1" <?= ($isRetry ? isset($posted['enabled']) : $isOn) ? 'checked' : '' ?>> Send <?= $group === 'email' ? 'emails' : 'WhatsApp messages' ?></label>
  <?php endif; ?>
  <button class="primary wide" name="action" value="save">Save</button>
</form>
