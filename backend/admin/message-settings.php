<?php
declare(strict_types=1);

/** Email and WhatsApp settings that the admin panel may change in backend/.env. */

require_once dirname(__DIR__) . '/messages.php';

/** key => [label, type, default, required to switch the channel on, hint] */
const MESSAGE_SETTINGS = [
    'site' => [
        'SITE_URL' => ['Website address', 'url', '', true, 'Used for the links inside messages, such as https://example.com'],
    ],
    'email' => [
        'MAIL_HOST' => ['Mail server (SMTP host)', 'host', '', true, ''],
        'MAIL_PORT' => ['Port', 'port', '587', true, 'Usually 587, or 465'],
        'MAIL_USER' => ['Username', 'text', '', true, ''],
        'MAIL_PASS' => ['Password', 'secret', '', true, ''],
        'MAIL_FROM' => ['Send from', 'email', '', true, 'Use an address on your own domain'],
        'MAIL_FROM_NAME' => ['Sender name', 'text', 'SU_Hackathon 2.0', false, ''],
        'MAIL_REPLY_TO' => ['Replies go to', 'email', '', false, 'Leave empty to use the address above'],
        'MAIL_PER_MINUTE' => ['Most per minute', 'minute', '6', false, ''],
        'MAIL_PER_DAY' => ['Most per day', 'day', '200', false, ''],
    ],
    'whatsapp' => [
        'WHATSAPP_AUTH_KEY' => ['Auth key', 'secret', '', true, ''],
        'WHATSAPP_INSTANCE_ID' => ['Instance ID', 'text', '', true, ''],
        'WHATSAPP_PER_MINUTE' => ['Most per minute', 'minute', '2', false, 'Fast sending can get the number banned'],
        'WHATSAPP_PER_DAY' => ['Most per day', 'day', '100', false, ''],
        'WHATSAPP_SUCCESS_TEXT' => ['Success words', 'text', '', false, 'Only if messages arrive but show “Unrecognised reply”: words from that reply'],
    ],
];
const MESSAGE_SWITCHES = ['email' => 'MAIL_ENABLED', 'whatsapp' => 'WHATSAPP_ENABLED'];

/** Check one submitted form. Returns [changes for .env, errors by key]. */
function validate_message_settings(string $group, array $input): array
{
    $changes = $errors = [];
    foreach (MESSAGE_SETTINGS[$group] as $key => [$label, $type]) {
        $value = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        if (preg_match('/[\x00-\x1F\x7F]/', $value) || !mb_check_encoding($value, 'UTF-8') || strlen($value) > 300) {
            $errors[$key] = 'Use one line of up to 300 characters.';
            continue;
        }
        if ($type === 'secret') {
            if ($value !== '') {
                $changes[$key] = $value;
            }
            continue;
        }
        $number = ctype_digit($value) ? (int)$value : -1;
        $ok = $value === '' || match ($type) {
            'url' => (bool)preg_match('~^https?://[^\s/?#@]+(/[^\s?#]*)?$~i', $value) && filter_var($value, FILTER_VALIDATE_URL),
            'host' => (bool)preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/i', $value),
            'email' => (bool)filter_var($value, FILTER_VALIDATE_EMAIL),
            'port' => $number >= 1 && $number <= 65535,
            'minute' => $number >= 1 && $number <= 30,
            'day' => $number >= 1 && $number <= 5000,
            default => true,
        };
        if (!$ok) {
            $errors[$key] = match ($type) {
                'url' => 'Enter a full address, such as https://example.com',
                'host' => 'Enter only the server name, such as smtp.example.com',
                'email' => 'Enter a valid email address.',
                'port' => 'Enter a port from 1 to 65535.',
                'minute' => 'Enter a number from 1 to 30.',
                default => 'Enter a number from 1 to 5000.',
            };
        }
        $changes[$key] = $type === 'url' ? rtrim($value, '/') : $value;
    }
    // The saved password must not be sent to a different server by changing only the host.
    if ($group === 'email' && !isset($changes['MAIL_PASS']) && message_setting('MAIL_PASS') !== ''
        && strcasecmp($changes['MAIL_HOST'] ?? '', message_setting('MAIL_HOST')) !== 0) {
        $errors['MAIL_PASS'] = 'Enter the password again when you change the mail server.';
    }
    if (isset(MESSAGE_SWITCHES[$group])) {
        $changes[MESSAGE_SWITCHES[$group]] = ($input['enabled'] ?? '') === '1' ? '1' : '0';
    }
    return [$changes, $errors];
}

/** Update these keys in backend/.env and leave every other line as it is. */
function save_backend_env(array $changes): void
{
    $path = dirname(__DIR__) . '/.env';
    $current = is_file($path) ? file_get_contents($path) : '';
    if ($current === false) {
        throw new RuntimeException('Could not read backend/.env.');
    }
    $newline = str_contains($current, "\r\n") ? "\r\n" : "\n";
    $lines = $current === '' ? [] : preg_split('/\r\n|\n/', rtrim($current, "\r\n"));
    foreach ($changes as $key => $value) {
        if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key) || preg_match('/[\r\n\0]/', $value)) {
            throw new RuntimeException('Invalid setting.');
        }
        $entry = $key . '="' . $value . '"';
        $found = false;
        foreach ($lines as $i => $line) {
            if (preg_match('/^\s*' . $key . '\s*=/', $line)) {
                $lines[$i] = $entry;
                $found = true;
            }
        }
        if (!$found) {
            $lines[] = $entry;
        }
    }

    // Write a copy and swap it in, so no request ever reads a half-written file.
    $temp = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $content = implode($newline, $lines) . $newline;
    $mode = is_file($path) ? fileperms($path) & 0777 : 0600;
    if (@file_put_contents($temp, $content) !== strlen($content) || !@chmod($temp, $mode) || !@rename($temp, $path)) {
        @unlink($temp);
        throw new RuntimeException('Could not save backend/.env. Allow the web server to write to the backend folder and that file.');
    }
}
