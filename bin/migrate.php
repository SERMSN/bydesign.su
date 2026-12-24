<?php

declare(strict_types=1);

/** @var array<string,mixed> $settings */
[$settings, $pdo] = require __DIR__ . '/bootstrap.php';

$pdo->exec(<<<'SQL'
    CREATE TABLE IF NOT EXISTS schema_migrations (
        migration VARCHAR(190) NOT NULL,
        applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (migration)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL);

$files = glob($settings['root'] . '/database/migrations/*.sql') ?: [];
sort($files);

$applied = $pdo->query('SELECT migration FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
$applied = array_map('strval', $applied);

$ran = 0;

foreach ($files as $file) {
    $name = basename($file);

    if (in_array($name, $applied, true)) {
        continue;
    }

    $sql = file_get_contents($file);

    if ($sql === false) {
        fwrite(STDERR, "Cannot read migration {$name}.\n");
        exit(1);
    }

    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];

    try {
        foreach ($statements as $statement) {
            $statement = trim($statement);

            if ($statement === '') {
                continue;
            }

            $pdo->exec($statement);
        }

        $pdo->prepare('INSERT INTO schema_migrations (migration) VALUES (:migration)')
            ->execute(['migration' => $name]);

        fwrite(STDOUT, "Applied migration: {$name}\n");
        $ran++;
    } catch (Throwable $exception) {
        fwrite(STDERR, "Migration {$name} failed: {$exception->getMessage()}\n");
        exit(1);
    }
}

fwrite(STDOUT, $ran === 0 ? "Database is up to date.\n" : "Migrations applied: {$ran}.\n");
