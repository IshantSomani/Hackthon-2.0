<?php
declare(strict_types=1);

/**
 * Brings a database up to date with database/hackathon.sql: creates missing tables, then
 * adds missing columns, indexes and foreign keys. It never drops or empties anything.
 * backend/db.php runs it once, on the first request after that file changes.
 */
function update_database(PDO $pdo, string $version): void
{
    $lock = "CONCAT('su.schema.', MD5(DATABASE()))";
    if ((int)$pdo->query("SELECT GET_LOCK($lock, 30)")->fetchColumn() !== 1) {
        throw new RuntimeException('The database is being updated. Try again in a few seconds.');
    }
    try {
        $tables = $inserts = [];
        $sql = str_replace("\r\n", "\n", (string)file_get_contents(DATABASE_FILE));
        foreach (preg_split('/;[ \t]*\n/', preg_replace('/^\s*--.*$/m', '', $sql) . "\n") as $statement) {
            $statement = trim($statement);
            if (preg_match('/^CREATE TABLE IF NOT EXISTS `(\w+)`/', $statement, $m)) {
                $tables[$m[1]] = $statement;
            } elseif (preg_match('/^INSERT /', $statement)) {
                $inserts[] = $statement;
            }
        }

        // Another request may have finished the update while this one waited.
        $pdo->exec($tables['schema_info']);
        $row = $pdo->query("SELECT `value` FROM `schema_info` WHERE `name` = 'version'")->fetchColumn();
        if ($row === $version) {
            return;
        }

        upgrade_older_tables($pdo);
        foreach ($tables as $statement) {
            $pdo->exec($statement);
        }
        foreach ($tables as $table => $statement) {
            add_missing_parts($pdo, $table, $statement);
        }

        // Teams from before registration IDs existed
        $pdo->exec("UPDATE `registrations` SET `public_id` = CONCAT('SUH-', UPPER(SUBSTRING(MD5(CONCAT(`id`, ':', `leader_email`, ':', `created_at`)), 1, 8)))
            WHERE `public_id` IS NULL OR `public_id` = ''");
        // Starting tracks and problems, for a new database only
        if (!$pdo->query('SELECT 1 FROM `tracks` LIMIT 1')->fetchColumn()) {
            foreach ($inserts as $statement) {
                $pdo->exec($statement);
            }
        }
        $pdo->prepare("REPLACE INTO `schema_info` (`name`, `value`) VALUES ('version', ?)")->execute([$version]);
    } finally {
        $pdo->query("SELECT RELEASE_LOCK($lock)")->closeCursor();
    }
}

/** Changes that adding a column cannot do: three renames, and ID types from the 2026 judging panel. */
function upgrade_older_tables(PDO $pdo): void
{
    $types = [];
    foreach ($pdo->query('SELECT TABLE_NAME AS t, COLUMN_NAME AS c, COLUMN_TYPE AS type FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()') as $row) {
        $types[$row['t'] . '.' . $row['c']] = strtolower($row['type']);
    }
    foreach (['transaction_id' => 'VARCHAR(120)', 'payment_screenshot' => 'LONGBLOB', 'payment_screenshot_mime' => 'VARCHAR(80)'] as $old => $type) {
        if (isset($types["registrations.$old"]) && !isset($types["registrations.initial_$old"])) {
            $pdo->exec("ALTER TABLE `registrations` CHANGE COLUMN `$old` `initial_$old` $type DEFAULT NULL");
        }
    }
    // Foreign keys need the same type as registrations.id.
    foreach ([
        ['hj_tasks', 'id', 'NOT NULL AUTO_INCREMENT'],
        ['hj_tasks', 'assigned_registration_id', 'DEFAULT NULL'],
        ['hj_task_completions', 'id', 'NOT NULL AUTO_INCREMENT'],
        ['hj_task_completions', 'registration_id', 'NOT NULL'],
        ['hj_task_completions', 'task_id', 'NOT NULL'],
    ] as [$table, $column, $rest]) {
        $type = $types["$table.$column"] ?? '';
        if ($type !== '' && !str_contains($type, 'unsigned')) {
            $pdo->exec("ALTER TABLE `$table` MODIFY COLUMN `$column` INT UNSIGNED $rest");
        }
    }
}

/** Compares one table with its CREATE TABLE statement, which has one part per line. */
function add_missing_parts(PDO $pdo, string $table, string $create): void
{
    $names = static function (string $query) use ($pdo, $table): array {
        $stmt = $pdo->prepare($query);
        $stmt->execute([$table]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    };
    $columns = $names('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $keys = [
        ...$names('SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'),
        ...$names('SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'),
    ];

    $previous = '';
    foreach (explode("\n", $create) as $line) {
        $line = rtrim(trim($line), ',');
        if (preg_match('/^`(\w+)` /', $line, $m)) {
            if (!in_array($m[1], $columns, true)) {
                $pdo->exec("ALTER TABLE `$table` ADD COLUMN $line " . ($previous === '' ? 'FIRST' : "AFTER `$previous`"));
            }
            $previous = $m[1];
        } elseif (preg_match('/^(?:UNIQUE KEY|INDEX|CONSTRAINT) `(\w+)` /', $line, $m) && !in_array($m[1], $keys, true)) {
            try {
                $pdo->exec("ALTER TABLE `$table` ADD $line");
            } catch (PDOException $e) {
                // Old rows can break a unique or foreign key. The site works without it, so report it and go on.
                error_log("Database: could not add {$m[1]} to $table: " . $e->getMessage());
            }
        }
    }
}
