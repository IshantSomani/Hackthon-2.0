<?php
/** Helpers for versioned files, responsive photos and inline icons. */

function asset_url(string $path): string
{
    $file = dirname(__DIR__) . '/' . $path;
    return htmlspecialchars($path . (is_file($file) ? '?v=' . base_convert((string)filemtime($file), 10, 36) : ''));
}

/** srcset of the WebP sizes made by build/images.mjs, or '' when there are none. */
function photo_srcset(string $path): string
{
    static $cache = [];
    if (isset($cache[$path])) {
        return $cache[$path];
    }
    $stem = preg_replace('/\.\w+$/', '', $path);
    $sizes = [];
    foreach (glob(dirname(__DIR__) . "/{$stem}-*.webp") ?: [] as $file) {
        if (preg_match('/-(\d+)\.webp$/', $file, $m)) {
            $sizes[(int)$m[1]] = "{$stem}-{$m[1]}.webp {$m[1]}w";
        }
    }
    ksort($sizes);
    return $cache[$path] = htmlspecialchars(implode(', ', $sizes));
}

/**
 * An <img> that lets the browser pick the right WebP size.
 * $attrs: class, width, height, loading ('lazy' by default), fetchpriority...
 * 'defer' => true leaves the photo unloaded until main.js asks for it (carousel slides).
 */
function photo(string $path, string $alt, string $sizes, array $attrs = []): string
{
    $defer = !empty($attrs['defer']);
    unset($attrs['defer']);
    $prefix = $defer ? 'data-' : '';
    $attrs = ['alt' => $alt] + $attrs + ['loading' => 'lazy', 'decoding' => 'async'];
    $srcset = photo_srcset($path);

    $html = '<img';
    foreach ($attrs as $name => $value) {
        $html .= ' ' . $name . '="' . htmlspecialchars((string)$value) . '"';
    }
    if ($srcset !== '') {
        $html .= ' sizes="' . htmlspecialchars($sizes) . '" ' . $prefix . 'srcset="' . $srcset . '"';
    }
    return $html . ' ' . $prefix . 'src="' . htmlspecialchars($path) . '">';
}

/** Inline Pikaicons icon (free set, MIT license). Unknown names from the database fall back to a light bulb. */
function icon(string $name, string $class = 'w-5 h-5', string $stroke = '2'): string
{
    static $icons = null;
    $icons ??= require __DIR__ . '/icons.php';
    return '<svg class="' . htmlspecialchars($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="'
        . $stroke . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($icons[$name] ?? $icons['bulb-on']) . '</svg>';
}
