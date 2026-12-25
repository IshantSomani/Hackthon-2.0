<?php
declare(strict_types=1);

/**
 * The HTML layout shared by every email, in the website's colours.
 * Tables and inline styles only, because Gmail and Outlook drop most other CSS.
 */

/** Contact details and dates, from content.php. */
function email_site(): array
{
    // content.php sets $site in whatever scope includes it first, so share the global one.
    global $site;
    if (!isset($site)) {
        require_once __DIR__ . '/content.php';
    }
    return $site ?? [];
}

/**
 * $rows is label => value. $button and $link are left out together when empty.
 * $highlight names the one row to show larger, such as the balance due.
 */
function email_layout(
    string $siteUrl,
    string $heading,
    string $intro,
    array $rows = [],
    string $button = '',
    string $link = '',
    string $next = '',
    string $private = '',
    string $highlight = ''
): string {
    $e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $site = email_site();
    $font = "font-family:'Plus Jakarta Sans',Arial,sans-serif";
    $logo = rtrim($siteUrl, '/') . '/assets/img/su-hackathon-logo.png';
    $table = 'role="presentation" cellpadding="0" cellspacing="0" border="0"';
    // The website's icons as PNG files, because email apps do not show SVG.
    $icon = static fn(string $name, int $size, string $alt = '', string $style = '') => '<img src="'
        . $e(rtrim($siteUrl, '/') . "/assets/img/email/{$name}.png") . '" width="' . $size . '" height="' . $size
        . '" alt="' . $e($alt) . '" style="border:0;' . $style . '">';

    $details = '';
    $i = 0;
    foreach ($rows as $label => $value) {
        $line = $i++ ? 'border-top:1px solid #E2E8F0;' : '';
        $big = $label === $highlight ? 'font-size:18px;color:#0B5EB8;' : '';
        $details .= '<tr><td style="' . $line . 'padding:10px 12px 10px 16px;color:#52607A;vertical-align:top;width:38%">' . $e($label)
            . '</td><td style="' . $line . $big . 'padding:10px 16px 10px 0;font-weight:bold;vertical-align:top;word-break:break-word">' . $e($value) . '</td></tr>';
    }
    if ($details !== '') {
        $details = '<table ' . $table . ' width="100%" style="margin:0 0 24px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;border-collapse:separate;font-size:14px">'
            . $details . '</table>';
    }

    // The colour and padding sit on the cell too, because Outlook ignores padding on a link.
    $action = $button === '' || $link === '' ? '' : '<table ' . $table . ' align="center" style="margin:0 auto 24px"><tr>'
        . '<td bgcolor="#0B5EB8" style="border-radius:12px;mso-padding-alt:14px 28px">'
        . '<a href="' . $e($link) . '" style="display:inline-block;padding:14px 28px;color:#FFFFFF;text-decoration:none;font-weight:bold;font-size:15px;border-radius:12px">'
        . $e($button) . $icon('arrow-right', 16, '', 'vertical-align:middle;margin-left:8px') . '</a></td></tr></table>';

    $after = ($next === '' ? '' : '<p style="margin:0 0 16px">' . $e($next) . '</p>')
        . ($private === '' ? '' : '<p style="margin:0;padding-top:16px;border-top:1px solid #E2E8F0;color:#52607A;font-size:13px">' . $e($private) . '</p>');

    $event = implode(' &middot; ', array_map($e, array_filter([$site['dates_short'] ?? '', $site['university'] ?? ''])));

    // Each band runs the full width of the email, so no frame shows around it. Its content stays 600px wide.
    $band = static fn(string $colour, string $padding, string $html, string $style = '') => '<tr><td align="center" bgcolor="' . $colour
        . '" style="padding:' . $padding . ';' . $style . '"><table ' . $table . ' width="100%" style="max-width:600px;text-align:left;' . $font . '">'
        . '<tr><td style="' . $style . '">' . $html . '</td></tr></table></td></tr>';

    $header = '<table ' . $table . ' width="100%"><tr>'
        . '<td width="64"><img src="' . $e($logo) . '" width="64" height="64" alt="SU_Hackathon 2.0" style="display:block;border:0"></td>'
        . '<td align="right" style="padding-left:12px;text-align:right;line-height:1.4">'
        . '<div style="font-weight:bold;font-size:16px;color:#0E1A33">SU_Hackathon 2.0</div>'
        . ($event === '' ? '' : '<div style="font-size:12px;color:#52607A">' . $event . '</div>')
        . '</td></tr></table>';

    return '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light">'
        . '<title>' . $e($heading) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#FFFFFF;color:#0E1A33;' . $font . ';font-size:15px;line-height:1.6">'
        // Inbox preview line, hidden in the opened email.
        . '<div style="display:none;max-height:0;overflow:hidden;mso-hide:all">' . $e($intro) . '</div>'
        . '<table ' . $table . ' width="100%">'
        // The logo sits on the light bar of the site's header. It is drawn for a light background.
        . $band('#F7FAFC', '12px 20px', $header, 'border-bottom:0')
        . $band('#0E1A33', '28px 20px', '<h1 style="margin:0;font-size:26px;line-height:1.2;color:#FFFFFF">' . $e($heading) . '</h1>')
        . $band('#FFFFFF', '28px 20px', '<p style="margin:0 0 20px">' . $e($intro) . '</p>' . $details . $action . $after)
        . $band('#091224', '28px 20px', email_footer($site, $siteUrl, $icon), 'color:#B6BCC8;font-size:13px')
        . '</table></body></html>';
}

/** The website's footer: brand, social links, contact details and pages. */
function email_footer(array $site, string $siteUrl, callable $icon): string
{
    $e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $table = 'role="presentation" cellpadding="0" cellspacing="0" border="0"';
    $linkStyle = 'color:#B6BCC8;text-decoration:none';

    $profiles = $site['social'] ?? [];
    $profiles[] = ['icon' => 'globe', 'name' => 'Website', 'url' => 'https://sangamuniversity.ac.in'];
    $social = '';
    foreach ($profiles as $profile) {
        $social .= '<td width="40" height="40" align="center" bgcolor="#171F31" style="border:1px solid #272E3F;border-radius:8px">'
            . '<a href="' . $e($profile['url']) . '" style="display:block;padding:11px;color:#FFFFFF;font-size:9px">'
            . $icon($profile['icon'], 18, $profile['name'], 'display:block') . '</a></td><td width="8"></td>';
    }

    $contacts = [];
    if (!empty($site['email'])) {
        $contacts['envelope'] = '<a href="mailto:' . $e($site['email']) . '" style="' . $linkStyle . '">' . $e($site['email']) . '</a>';
    }
    if (!empty($site['phone'])) {
        $contacts['phone'] = '<a href="tel:' . $e(preg_replace('/[^+0-9]/', '', $site['phone'])) . '" style="' . $linkStyle . '">' . $e($site['phone']) . '</a>';
    }
    $contacts['map-pin'] = 'NH-79, Bhilwara, Rajasthan 311001';
    $rows = '';
    foreach ($contacts as $name => $html) {
        $rows .= '<tr><td width="26" style="padding:5px 0;vertical-align:middle">' . $icon($name, 16, '', 'display:block')
            . '</td><td style="padding:5px 0;word-break:break-word">' . $html . '</td></tr>';
    }

    $pages = [];
    foreach (['Rules' => 'rules', 'FAQs' => '#faq', 'Contact' => 'contact', 'Privacy Notice' => 'privacy'] as $label => $path) {
        $pages[] = '<a href="' . $e(rtrim($siteUrl, '/') . '/' . $path) . '" style="' . $linkStyle . ';white-space:nowrap">' . $label . '</a>';
    }

    return '<p style="margin:0;color:#FFFFFF;font-weight:bold;font-size:16px">SU_Hackathon 2.0</p>'
        . '<p style="margin:6px 0 16px">A national student hackathon at Sangam University, Bhilwara.</p>'
        . '<table ' . $table . '><tr>' . $social . '</tr></table>'
        . '<p style="margin:24px 0 6px;color:#FFFFFF;font-weight:bold">Contact</p>'
        . '<table ' . $table . ' style="font-size:13px">' . $rows . '</table>'
        . '<p style="margin:20px 0 0;padding-top:16px;border-top:1px solid #272E3F">' . implode(' &nbsp;&middot;&nbsp; ', $pages) . '</p>'
        . '<p style="margin:12px 0 0;font-size:12px;color:#8A91A0">Questions? Reply to this email.<br>&copy; ' . date('Y') . ' SU_Hackathon 2.0. All rights reserved.</p>';
}
