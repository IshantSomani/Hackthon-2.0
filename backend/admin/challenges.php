<?php
declare(strict_types=1);

function challenge_text(string $field, string $label, int $limit, bool $required = true): string
{
    $value = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
    if ($required && $value === '') {
        throw new InvalidArgumentException("Enter a $label.");
    }
    if (mb_strlen($value) > $limit || strlen($value) > 65535) {
        throw new InvalidArgumentException("The $label is too long.");
    }
    return $value;
}

function save_challenge(PDO $pdo): string
{
    $kind = $_POST['kind'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $order = filter_var($_POST['sort_order'] ?? null, FILTER_VALIDATE_INT);
    $active = isset($_POST['is_active']) ? 1 : 0;
    if ($id === false || $id < 0 || !in_array($kind, ['track', 'problem'], true)) {
        throw new InvalidArgumentException('Invalid challenge selection.');
    }
    if ($order === false || $order < 0 || $order > 99999) {
        throw new InvalidArgumentException('Enter a display order between 0 and 99999.');
    }
    $slug = challenge_text('slug', 'track slug', 80);
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) {
        throw new InvalidArgumentException('Use lowercase letters, digits and single hyphens for the track slug.');
    }
    if ($kind === 'track') {
        $name = challenge_text('name', 'track name', 120);
        $category = $_POST['category'] ?? '';
        if (!in_array($category, ['Hardware', 'Software'], true)) {
            throw new InvalidArgumentException('Choose Software or Hardware.');
        }
        $duplicate = $pdo->prepare('SELECT id FROM tracks WHERE name = ? AND id <> ?');
        $duplicate->execute([$name, $id]);
        if ($duplicate->fetchColumn()) {
            throw new InvalidArgumentException('A track already uses this name.');
        }
        $values = [$name, $category, challenge_text('summary', 'track summary', 4000), $order, $active, $slug];
        if ($id) {
            $pdo->prepare('UPDATE tracks SET name=?, category=?, summary=?, sort_order=?, is_active=? WHERE slug=? AND id=?')
                ->execute([...$values, $id]);
        } else {
            $pdo->prepare('INSERT INTO tracks (name, category, summary, sort_order, is_active, slug, ps_count) VALUES (?,?,?,?,?,?,0)')
                ->execute($values);
            $id = (int)$pdo->lastInsertId();
        }
    } else {
        $track = $pdo->prepare('SELECT id FROM tracks WHERE slug=?');
        $track->execute([$slug]);
        if (!$track->fetchColumn()) {
            throw new InvalidArgumentException('Choose an existing track.');
        }
        $code = challenge_text('ps_no', 'problem code', 50);
        $values = [challenge_text('title', 'problem title', 255), challenge_text('description', 'task description', 16000, false), $order, $active, $slug, $code];
        if ($id) {
            $pdo->prepare('UPDATE problem_statements SET title=?, description=?, sort_order=?, is_active=? WHERE track_slug=? AND ps_no=? AND id=?')
                ->execute([...$values, $id]);
        } else {
            $pdo->prepare('INSERT INTO problem_statements (title, description, sort_order, is_active, track_slug, ps_no) VALUES (?,?,?,?,?,?)')
                ->execute($values);
            $id = (int)$pdo->lastInsertId();
        }
    }
    return $kind . '-' . $id;
}
