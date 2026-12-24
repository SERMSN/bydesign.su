#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Проверка готовности приложения bydesign на нативном хосте.
 * Только чтение: ничего не создаёт, не меняет и не запускает seed/migrate.
 *
 * Запуск:
 *   php deploy/check-app.php
 */

$root = dirname(__DIR__);
$pass = 0;
$warn = 0;
$fail = 0;

$ok = static function (string $message) use (&$pass): void {
    $pass++;
    fwrite(STDOUT, "[PASS] {$message}\n");
};

$warning = static function (string $message) use (&$warn): void {
    $warn++;
    fwrite(STDOUT, "[WARN] {$message}\n");
};

$error = static function (string $message) use (&$fail): void {
    $fail++;
    fwrite(STDOUT, "[FAIL] {$message}\n");
};

$summary = static function () use (&$pass, &$warn, &$fail): int {
    fwrite(STDOUT, sprintf("\nИтого: PASS %d, WARN %d, FAIL %d\n", $pass, $warn, $fail));

    return $fail > 0 ? 1 : 0;
};

$autoload = $root . '/vendor/autoload.php';

if (!is_file($autoload)) {
    $error('Нет vendor/autoload.php — сначала выполни composer install --no-dev');
    exit($summary());
}

require $autoload;

if (!is_file($root . '/.env')) {
    $error('Нет файла .env');
} else {
    try {
        Dotenv\Dotenv::createImmutable($root)->safeLoad();
        $ok('.env прочитан');
    } catch (Throwable $exception) {
        $error('Не удалось прочитать .env: ' . $exception->getMessage());
    }
}

$settings = require $root . '/config/settings.php';
$app = $settings['app'];
$db = $settings['db'];

$appEnv = strtolower((string) ($app['env'] ?? ''));

if ($appEnv === 'production') {
    $ok('APP_ENV=production');
} else {
    $warning('APP_ENV=' . ($appEnv === '' ? '(пусто)' : $appEnv) . ' — для продакшена ожидается production');
}

if (!empty($app['debug'])) {
    $error('APP_DEBUG=true — на продакшене отладочные ошибки должны быть выключены');
} else {
    $ok('APP_DEBUG выключен');
}

$appUrl = (string) ($app['url'] ?? '');

if (str_starts_with($appUrl, 'https://')) {
    $ok('APP_URL использует HTTPS');
} else {
    $warning('APP_URL не HTTPS: ' . ($appUrl === '' ? '(пусто)' : $appUrl));
}

$seed = filter_var(
    $_ENV['APP_SEED'] ?? $_SERVER['APP_SEED'] ?? getenv('APP_SEED'),
    FILTER_VALIDATE_BOOL
);

if ($seed) {
    $warning('APP_SEED=true — после первого seed переключи на false');
} else {
    $ok('APP_SEED выключен');
}

if (in_array((string) ($db['host'] ?? ''), ['db', 'mysql'], true)) {
    $warning('DB_HOST=' . (string) $db['host'] . ' — это Docker-имя; на нативном хосте обычно 127.0.0.1');
}

$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
    (string) $db['host'],
    (int) $db['port'],
    (string) $db['database'],
    (string) $db['charset']
);

try {
    $pdo = new PDO(
        $dsn,
        (string) $db['username'],
        (string) $db['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]
    );

    $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
    $ok('Подключение к БД works: MySQL/MariaDB ' . $version);
} catch (Throwable $exception) {
    $error('Нет подключения к БД: ' . $exception->getMessage());
    exit($summary());
}

$tables = [
    'works',
    'categories',
    'work_categories',
    'work_images',
    'profile',
    'users',
    'login_attempts',
];
$existingTables = [];

foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
    $existingTables[(string) $table] = true;
}

$missingTables = array_values(array_filter(
    $tables,
    static fn (string $table): bool => !isset($existingTables[$table])
));

if ($missingTables === []) {
    $ok('Все обязательные таблицы на месте');
} else {
    $error('Нет таблиц: ' . implode(', ', $missingTables) . ' — выполни php bin/migrate.php');
}

$countWorks = (int) $pdo->query('SELECT COUNT(*) FROM works')->fetchColumn();
$countCategories = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$countImages = (int) $pdo->query('SELECT COUNT(*) FROM work_images')->fetchColumn();
$countUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$countProfile = (int) $pdo->query('SELECT COUNT(*) FROM profile')->fetchColumn();

$ok(sprintf(
    'Данные: работ %d, категорий %d, изображений %d, пользователей %d, профилей %d',
    $countWorks,
    $countCategories,
    $countImages,
    $countUsers,
    $countProfile
));

if ($countUsers === 0) {
    $warning('В users нет администратора — выполни php bin/seed.php или bin/create-admin.php');
} else {
    $ok('Администратор в users есть');
}

if ($countProfile === 0) {
    $warning('Профиль (profile) не заполнен');
} else {
    $ok('Профиль заполнен');
}

$gorkiy = $pdo->query("SELECT id FROM works WHERE slug = 'gorkiy-med' LIMIT 1")->fetchColumn();

if ($gorkiy === false) {
    $warning('Пример gorkiy-med отсутствует в БД');
} else {
    $gorkiyImages = (int) $pdo->query(
        'SELECT COUNT(*) FROM work_images WHERE work_id = ' . (int) $gorkiy
    )->fetchColumn();

    if ($gorkiyImages === 5) {
        $ok('Пример gorkiy-med: 5 изображений галереи');
    } else {
        $warning('Пример gorkiy-med: изображений ' . $gorkiyImages . ', ожидается 5');
    }
}

$storagePaths = [
    'storage' => $root . '/storage',
    'storage/cache' => $root . '/storage/cache',
    'storage/logs' => $root . '/storage/logs',
    'storage/uploads' => $root . '/storage/uploads',
    'storage/media' => $root . '/storage/media',
];

foreach ($storagePaths as $label => $path) {
    if (!is_dir($path)) {
        $error('Нет каталога ' . $label . ' (' . $path . ')');
        continue;
    }

    if (is_writable($path)) {
        $ok('Каталог ' . $label . ' есть и доступен для записи');
    } else {
        $error('Каталог ' . $label . ' недоступен для записи (проверь owner www-data)');
    }
}

$mediaBase = rtrim((string) $settings['uploads']['media_path'], '/');
$missingMedia = [];
$checkedMedia = 0;

$works = $pdo->query(
    'SELECT id, slug, cover_image, video_type, video_path, video_poster FROM works'
)->fetchAll();

foreach ($works as $work) {
    $paths = array_filter([
        $work['cover_image'] ?? null,
        $work['video_poster'] ?? null,
        ($work['video_type'] ?? null) === 'file' ? ($work['video_path'] ?? null) : null,
    ]);

    foreach ($paths as $relativePath) {
        $checkedMedia++;
        $absolute = $mediaBase . '/' . ltrim((string) $relativePath, '/');

        if (!is_file($absolute) || !is_readable($absolute)) {
            $missingMedia[] = (string) $relativePath;
        }
    }
}

$gallery = $pdo->query('SELECT path FROM work_images')->fetchAll(PDO::FETCH_COLUMN);

foreach ($gallery as $relativePath) {
    $checkedMedia++;
    $absolute = $mediaBase . '/' . ltrim((string) $relativePath, '/');

    if (!is_file($absolute) || !is_readable($absolute)) {
        $missingMedia[] = (string) $relativePath;
    }
}

if ($missingMedia === []) {
    $ok('Все ссылки на медиа существуют: проверено ' . $checkedMedia . ' файлов');
} else {
    $error('Не найдено медиа: ' . implode(', ', array_slice($missingMedia, 0, 5)));
}

exit($summary());
