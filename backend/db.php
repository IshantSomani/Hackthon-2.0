<?php
/**
 * MySQL connection, and the fees and notice version stored with each registration.
 * The tables come from database/hackathon.sql.
 */

require_once __DIR__ . '/auth.php';

define('DATABASE_FILE', dirname(__DIR__) . '/database/hackathon.sql');

define('INITIAL_REGISTRATION_AMOUNT', 500.00);
define('TOTAL_REGISTRATION_AMOUNT', 2000.00);

// Date of the text in privacy.php (.4 = fourth version that day). Change it whenever that notice changes.
define('PRIVACY_NOTICE_VERSION', '2026-12-22.5');

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $env = load_backend_env();
    $host = ($env['DB_HOST'] ?? '') !== '' ? $env['DB_HOST'] : (getenv('DB_HOST') ?: '127.0.0.1');
    $port = ($env['DB_PORT'] ?? '') !== '' ? $env['DB_PORT'] : (getenv('DB_PORT') ?: '3306');
    $name = ($env['DB_NAME'] ?? '') !== '' ? $env['DB_NAME'] : (getenv('DB_NAME') ?: 'sangam_hackathon');
    $user = ($env['DB_USER'] ?? '') !== '' ? $env['DB_USER'] : (getenv('DB_USER') ?: 'root');
    $pass = array_key_exists('DB_PASS', $env) ? $env['DB_PASS'] : (getenv('DB_PASS') ?: '');

    $safeDb = preg_replace('/[^a-zA-Z0-9_]/', '', $name);

    $connect = static fn(string $database): PDO => new PDO("mysql:host={$host};port={$port};{$database}charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 2,
    ]);
    try {
        $connection = $connect("dbname={$safeDb};");
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? $e->getCode()) !== 1049) { // 1049: the database does not exist yet
            throw $e;
        }
        $connect('')->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $connection = $connect("dbname={$safeDb};");
    }

    // One quick check on normal requests: does the database match database/hackathon.sql?
    $version = md5_file(DATABASE_FILE);
    try {
        $current = $connection->query("SELECT `value` FROM `schema_info` WHERE `name` = 'version'")->fetchColumn();
    } catch (PDOException $e) {
        $current = false; // No tables yet, or an older database
    }
    if ($current !== $version) {
        require_once __DIR__ . '/schema.php';
        update_database($connection, $version);
    }
    return $pdo = $connection;
}

/** Published tracks with their published problem statements. Empty if the database is unreachable. */
function get_tracks_from_db(): array
{
    try {
        $pdo = get_db();
        $trackRows = $pdo->query(
            "SELECT `slug`, `category`, `name`, `icon`, `tint`, `ps_count`, `summary`
             FROM `tracks`
             WHERE `is_active` = 1
             ORDER BY `sort_order` ASC, `id` ASC"
        )->fetchAll();

        $psRows = $pdo->query(
            "SELECT `track_slug`, `ps_no`, `title`, `description`
             FROM `problem_statements`
             WHERE `is_active` = 1
             ORDER BY `sort_order` ASC, `id` ASC"
        )->fetchAll();

        $psBySlug = [];
        foreach ($psRows as $ps) {
            $slug = (string)$ps['track_slug'];
            $psBySlug[$slug][] = $ps;
        }

        $result = [];
        foreach ($trackRows as $row) {
            $slug = (string)$row['slug'];
            $items = $psBySlug[$slug] ?? [];
            $problems = array_map(static fn(array $p): string => (string)$p['title'], $items);

            $result[] = [
                'slug' => $slug,
                'category' => (string)($row['category'] ?? 'Software'),
                'icon' => (string)$row['icon'],
                'name' => (string)$row['name'],
                'tint' => (string)$row['tint'],
                'count' => count($items),
                'blurb' => (string)$row['summary'],
                'summary' => (string)$row['summary'],
                'problems' => $problems,
                'problem_items' => $items,
            ];
        }

        return $result;
    } catch (Throwable $e) {
        error_log('Tracks could not be loaded: ' . $e->getMessage());
        return [];
    }
}
