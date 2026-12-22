<?php
/**
 * Sets plain copy for display: curly quotes, ellipsis, en dashes in ranges and between clauses,
 * and no-break spaces between a number and its unit, a month and its day, a time and its AM/PM.
 * Use it on text people read (content.php, tracks from the database), never on a value that is
 * saved, compared or submitted. Running it twice changes nothing.
 */
function typeset(string $text): string
{
    $months = 'Jan(?:uary)?|Feb(?:ruary)?|Mar(?:ch)?|Apr(?:il)?|May|June?|July?|Aug(?:ust)?|Sept?(?:ember)?|Oct(?:ober)?|Nov(?:ember)?|Dec(?:ember)?';
    $units = 'AM|PM|KB|MB|GB|TB|km|kg|mins?|minutes|hours|days|members|students|steps';
    $rules = [
        '/\.{3}/u' => '…',
        '/(^|[\s(\[“‘–—\/])"/u' => '$1“',
        '/"/u' => '”',
        '/\'(n)\'/u' => '’$1’',
        '/(^|[\s(\[“–—\/])\'(?!\d0s)/u' => '$1‘',
        '/\'/u' => '’',
        '/(?<=\S) (?:-{1,2}|—) (?=\S)/u' => ' – ',
        '/(?<![\w.\-])(\d{1,3})-(\d{1,3})(?![\w\-]|\.\d)/u' => '$1–$2',
        "/(?<=\\d) (?=(?:{$units})\\b)/u" => "\u{00A0}",
        "/\\b({$months}) (?=\\d)/u" => "\$1\u{00A0}",
        "/(?<=\\d) (?=(?:{$months})\\b)/u" => "\u{00A0}",
    ];
    return preg_replace(array_keys($rules), array_values($rules), $text) ?? $text;
}

/** typeset() over the named text fields of a list or a nested array. */
function typeset_fields(array $data, array $fields): array
{
    foreach ($data as $key => $value) {
        if (is_array($value)) {
            $data[$key] = typeset_fields($value, $fields);
        } elseif (is_string($value) && (is_int($key) || in_array($key, $fields, true))) {
            $data[$key] = typeset($value);
        }
    }
    return $data;
}
