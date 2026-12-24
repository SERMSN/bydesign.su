<?php

declare(strict_types=1);

use App\Support\Database;
use Dotenv\Dotenv;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

if (is_file($root . '/.env')) {
    Dotenv::createImmutable($root)->safeLoad();
}

$settings = require $root . '/config/settings.php';
$attempts = (int) (getenv('DB_WAIT_ATTEMPTS') ?: 45);
$sleep = (int) (getenv('DB_WAIT_SECONDS') ?: 2);

for ($attempt = 1; $attempt <= $attempts; $attempt++) {
    try {
        Database::connect($settings['db']);
        fwrite(STDOUT, sprintf("Database is ready (%s:%d).\n", $settings['db']['host'], $settings['db']['port']));
        exit(0);
    } catch (Throwable $exception) {
        fwrite(STDERR, sprintf(
            "[%d/%d] Database is not ready: %s\n",
            $attempt,
            $attempts,
            $exception->getMessage()
        ));
        sleep($sleep);
    }
}

fwrite(STDERR, "Database did not become ready in time.\n");
exit(1);
