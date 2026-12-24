<?php

declare(strict_types=1);

/**
 * Rebuild database/seed from the current database.
 *
 * The repository intentionally does not store seed content. This utility is for
 * refreshing the server-side seed copy before a manual `php bin/seed.php` run.
 */

/** @var array<string,mixed> $settings */
[$settings, $pdo] = require __DIR__ . '/bootstrap.php';

$root = dirname(__DIR__);
$seedDir = $root . '/database/seed';
$worksFile = $seedDir . '/works.php';
$seedMediaRoot = $seedDir . '/media';
$mediaRoot = rtrim((string) ($settings['uploads']['media_path'] ?? ''), '/');

$rows = $pdo->query(
    'SELECT id, slug, title, short_description, description, cover_image, rating, project_year, role, client, tools, is_featured, sort_order, video_type, video_path, video_poster, video_duration
     FROM works ORDER BY id'
)->fetchAll();

$categoryStmt = $pdo->prepare(
    'SELECT c.slug FROM work_categories wc JOIN categories c ON c.id = wc.category_id
     WHERE wc.work_id = :work_id ORDER BY wc.is_primary DESC, c.sort_order ASC, c.name ASC'
);
$imageStmt = $pdo->prepare(
    'SELECT path, alt FROM work_images WHERE work_id = :work_id ORDER BY sort_order ASC, id ASC'
);

$works = [];
$mediaPaths = [];

foreach ($rows as $row) {
    $workId = (int) $row['id'];
    $categoryStmt->execute(['work_id' => $workId]);
    $categories = array_map('strval', $categoryStmt->fetchAll(PDO::FETCH_COLUMN));

    $imageStmt->execute(['work_id' => $workId]);
    $images = array_map(
        static fn (array $image): array => [
            'path' => (string) $image['path'],
            'alt' => (string) $image['alt'],
        ],
        $imageStmt->fetchAll()
    );

    $works[] = [
        'slug' => (string) $row['slug'],
        'title' => (string) $row['title'],
        'short_description' => (string) $row['short_description'],
        'description' => (string) $row['description'],
        'rating' => (float) $row['rating'],
        'project_year' => (int) $row['project_year'],
        'role' => (string) $row['role'],
        'client' => (string) $row['client'],
        'tools' => (string) $row['tools'],
        'is_featured' => (int) $row['is_featured'],
        'sort_order' => (int) $row['sort_order'],
        'categories' => $categories,
        'cover_image' => $row['cover_image'] !== null ? (string) $row['cover_image'] : null,
        'video_type' => (string) $row['video_type'],
        'video_path' => $row['video_path'] !== null ? (string) $row['video_path'] : null,
        'video_poster' => $row['video_poster'] !== null ? (string) $row['video_poster'] : null,
        'video_duration' => $row['video_duration'] !== null ? (int) $row['video_duration'] : null,
        'images' => $images,
    ];

    foreach ([(string) ($row['video_path'] ?? ''), (string) ($row['video_poster'] ?? '')] as $path) {
        if ($path !== '') {
            $mediaPaths[$path] = true;
        }
    }

    if ($row['cover_image'] !== null && $row['cover_image'] !== '') {
        $mediaPaths[(string) $row['cover_image']] = true;
    }

    foreach ($images as $image) {
        $mediaPaths[$image['path']] = true;
    }
}

if (!is_dir($seedDir) && !mkdir($seedDir, 0775, true) && !is_dir($seedDir)) {
    throw new RuntimeException('Не удалось создать каталог seed: ' . $seedDir);
}

if (!is_dir($seedMediaRoot) && !mkdir($seedMediaRoot, 0775, true) && !is_dir($seedMediaRoot)) {
    throw new RuntimeException('Не удалось создать каталог seed media: ' . $seedMediaRoot);
}

if ($mediaRoot === '' || !is_dir($mediaRoot)) {
    throw new RuntimeException('Не найден каталог media: ' . $mediaRoot);
}

$contents = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($works, true) . ";\n";

if (file_put_contents($worksFile, $contents) === false) {
    throw new RuntimeException('Не удалось записать ' . $worksFile);
}

$copied = 0;

foreach (array_keys($mediaPaths) as $relativePath) {
    $source = $mediaRoot . '/' . $relativePath;
    $destination = $seedMediaRoot . '/' . $relativePath;

    if (!is_file($source)) {
        throw new RuntimeException('Не найден медиафайл: ' . $source);
    }

    $directory = dirname($destination);

    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Не удалось создать каталог для seed media: ' . $directory);
    }

    if (!copy($source, $destination)) {
        throw new RuntimeException('Не удалось скопировать медиафайл: ' . $relativePath);
    }

    $copied++;
}

$removed = 0;
$files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($seedMediaRoot, FilesystemIterator::SKIP_DOTS)
);

foreach ($files as $file) {
    if (!$file->isFile()) {
        continue;
    }

    $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($seedMediaRoot) + 1));

    if ($relativePath === '.gitkeep' || isset($mediaPaths[$relativePath])) {
        continue;
    }

    if (!unlink($file->getPathname())) {
        throw new RuntimeException('Не удалось удалить устаревший seed media: ' . $relativePath);
    }

    $removed++;
}

fwrite(STDOUT, sprintf("Exported %d works to database/seed/works.php.\n", count($works)));
fwrite(STDOUT, sprintf("Copied %d media files; removed %d obsolete.\n", $copied, $removed));
