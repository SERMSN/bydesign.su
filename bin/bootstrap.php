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
date_default_timezone_set($settings['app']['timezone']);

return [$settings, Database::connect($settings['db'])];
