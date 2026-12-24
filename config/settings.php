<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$env = static function (string $key, mixed $default = null): mixed {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    return $value;
};

return [
    'root' => $root,
    'app' => [
        'name' => 'bydesign',
        'env' => (string) $env('APP_ENV', 'production'),
        'debug' => filter_var($env('APP_DEBUG', false), FILTER_VALIDATE_BOOL),
        'url' => rtrim((string) $env('APP_URL', 'http://localhost:8090'), '/'),
        'timezone' => (string) $env('APP_TIMEZONE', 'Asia/Krasnoyarsk'),
        'version' => '0.4.0',
    ],
    'db' => [
        'host' => (string) $env('DB_HOST', 'db'),
        'port' => (int) $env('DB_PORT', 3306),
        'database' => (string) $env('DB_DATABASE', 'bydesign'),
        'username' => (string) $env('DB_USERNAME', 'bydesign'),
        'password' => (string) $env('DB_PASSWORD', 'secret'),
        'charset' => 'utf8mb4',
    ],
    'twig' => [
        'path' => $root . '/resources/views',
        'cache' => $root . '/storage/cache/twig',
    ],
    'uploads' => [
        'path' => $root . '/storage/uploads',
        'media_path' => $root . '/storage/media',
        'max_image_bytes' => 8 * 1024 * 1024,
    ],
    'admin' => [
        'email' => (string) $env('ADMIN_EMAIL', 'admin@bydesign.local'),
        'password' => (string) $env('ADMIN_PASSWORD', ''),
    ],
];
