<?php
function admin_asset(string $path): string
{
    static $urls = [];
    return $urls[$path] ??= $path . '?v=' . substr(hash_file('sha256', dirname(__DIR__, 2) . '/' . $path), 0, 12);
}

function admin_icon(string $name, int $size = 18): string
{
    return '<svg class="admin-icon" width="' . $size . '" height="' . $size . '" aria-hidden="true" focusable="false">'
        . '<use href="' . admin_asset('assets/icons/pika.svg') . '#' . admin_escape($name) . '"/></svg>';
}

/**
 * Search, filters and sorting for the list marked data-list. admin.js shows and runs them.
 * $filters is field => [label, [value => text]] and $sorts is value => text; both read the
 * data-* attributes of each data-item. $choices, the same shape as $filters, shows as buttons.
 */
function list_tools(string $placeholder, string $label, array $filters = [], array $sorts = [], array $choices = []): void
{
    ?>
    <div class="list-tools" role="search" hidden>
      <div class="admin-search">
        <?= admin_icon('Search') ?>
        <input type="search" id="list-search" placeholder="<?= admin_escape($placeholder) ?>" aria-label="<?= admin_escape($label) ?>" autocomplete="off" enterkeyhint="search">
      </div>
      <?php foreach ($choices as $field => [$name, $options]): ?>
        <fieldset class="choices">
          <legend class="sr-only"><?= admin_escape($name) ?></legend>
          <?php foreach (['' => 'All'] + $options as $value => $text): ?>
            <label><input type="radio" name="<?= $field ?>" value="<?= admin_escape($value) ?>" data-filter <?= $value === '' ? 'checked' : '' ?>> <span><?= admin_escape($text) ?></span></label>
          <?php endforeach; ?>
        </fieldset>
      <?php endforeach; ?>
      <?php foreach ($filters as $field => [$name, $options]): ?>
        <select name="<?= $field ?>" aria-label="<?= admin_escape($name) ?>" data-filter>
          <option value="">All <?= admin_escape(mb_strtolower($name)) ?>s</option>
          <?php foreach ($options as $value => $text): ?><option value="<?= admin_escape($value) ?>"><?= admin_escape($text) ?></option><?php endforeach; ?>
        </select>
      <?php endforeach; ?>
      <?php if ($sorts): ?>
        <select id="list-sort" aria-label="Sort by">
          <?php foreach ($sorts as $value => $text): ?><option value="<?= $value ?>"><?= $text ?></option><?php endforeach; ?>
        </select>
      <?php endif; ?>
      <p class="list-found" hidden><span id="list-count" role="status"></span> <button type="button" class="quiet" id="list-clear">Clear</button></p>
    </div>
    <?php
}

/** Attributes that list_tools() searches, filters and sorts by. */
function list_item(array $fields): string
{
    $html = 'data-item';
    foreach ($fields as $name => $value) {
        $html .= ' data-' . $name . '="' . admin_escape($value) . '"';
    }
    return $html;
}

/** Theme names in A–Z order, for a filter. */
function theme_options(array $teams): array
{
    $themes = array_unique(array_map('trim', array_column($teams, 'theme')));
    natcasesort($themes);
    return array_combine($themes, $themes);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
  <meta name="robots" content="noindex,nofollow">
  <title><?= admin_escape($title) ?> | SU_Hackathon 2.0</title>
  <base href="<?= admin_escape($base) ?>">
  <link rel="icon" type="image/png" href="assets/img/favicon.png">
  <link rel="preload" as="font" type="font/woff2" href="assets/fonts/plus-jakarta-sans-latin.woff2" crossorigin>
  <?php if (!empty($usesPanes)): ?><link rel="stylesheet" media="(width >= 75em)" href="<?= admin_asset('assets/css/resizable-panels.css') ?>"><?php endif; ?>
  <link rel="stylesheet" href="<?= admin_asset('assets/css/admin.css') ?>">
  <script defer src="<?= admin_asset('assets/js/admin.js') ?>"></script>
</head>
<body class="admin">
