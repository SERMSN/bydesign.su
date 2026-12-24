<?php

declare(strict_types=1);

/** @var array<string,mixed> $settings */
[$settings, $pdo] = require __DIR__ . '/bootstrap.php';

$categories = [
    ['ux-ui', 'UX/UI', 10],
    ['ai-design', 'AI-дизайн', 20],
    ['video', 'Видео', 30],
];

$worksFile = __DIR__ . '/../database/seed/works.php';
$works = [];

if (is_file($worksFile)) {
    $works = require $worksFile;
} else {
    fwrite(STDOUT, "Seed works data not found; seeding base data only.\n");
}

try {
    $mediaRoot = realpath(__DIR__ . '/../database/seed/media');
    $mediaCopied = 0;

    if ($mediaRoot !== false) {
        $mediaFiles = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($mediaRoot, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($mediaFiles as $mediaFile) {
            if (!$mediaFile->isFile()) {
                continue;
            }

            $relativePath = ltrim(
                substr($mediaFile->getPathname(), strlen($mediaRoot)),
                DIRECTORY_SEPARATOR
            );
            $destination = rtrim((string) $settings['uploads']['media_path'], '/') . '/' . $relativePath;
            $directory = dirname($destination);

            if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                throw new RuntimeException('Не удалось создать папку для media: ' . $directory);
            }

            if (!copy($mediaFile->getPathname(), $destination)) {
                throw new RuntimeException('Не удалось скопировать media: ' . $relativePath);
            }

            $mediaCopied++;
        }
    }

    if ($mediaCopied > 0) {
        fwrite(STDOUT, sprintf("Seed media copied: %d files.\n", $mediaCopied));
    }

    $pdo->beginTransaction();

    $categoryStatement = $pdo->prepare(
        'INSERT INTO categories (slug, name, sort_order) VALUES (:slug, :name, :sort_order)
         ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order)'
    );

    foreach ($categories as [$slug, $name, $sortOrder]) {
        $categoryStatement->execute([
            'slug' => $slug,
            'name' => $name,
            'sort_order' => $sortOrder,
        ]);
    }

    $categoryIds = [];

    foreach ($pdo->query('SELECT id, slug FROM categories')->fetchAll() as $row) {
        $categoryIds[(string) $row['slug']] = (int) $row['id'];
    }

    $workStatement = $pdo->prepare(
        'INSERT INTO works
            (slug, title, short_description, description, cover_image, rating, project_year, role, client, tools, status, is_featured, sort_order, video_type, video_path, video_poster, video_duration)
         VALUES
            (:slug, :title, :short_description, :description, :cover_image, :rating, :project_year, :role, :client, :tools, :status, :is_featured, :sort_order, :video_type, :video_path, :video_poster, :video_duration)'
    );
    $pivotStatement = $pdo->prepare(
        'INSERT INTO work_categories (work_id, category_id, is_primary) VALUES (:work_id, :category_id, :is_primary)'
    );
    $imageStatement = $pdo->prepare(
        'INSERT INTO work_images (work_id, path, alt, sort_order) VALUES (:work_id, :path, :alt, :sort_order)'
    );
    $imageOrderStatement = $pdo->prepare(
        'UPDATE work_images SET sort_order = :sort_order WHERE work_id = :work_id AND path = :path'
    );

    $seedWork = static function (array $work) use (
        $pdo,
        $workStatement,
        $pivotStatement,
        $imageStatement,
        $categoryIds
    ): int {
        $workStatement->execute([
            'slug' => $work['slug'],
            'title' => $work['title'],
            'short_description' => $work['short_description'],
            'description' => $work['description'],
            'cover_image' => $work['cover_image'] ?? null,
            'rating' => $work['rating'],
            'project_year' => $work['project_year'],
            'role' => $work['role'],
            'client' => $work['client'],
            'tools' => $work['tools'],
            'status' => 'published',
            'is_featured' => $work['is_featured'],
            'sort_order' => $work['sort_order'],
            'video_type' => $work['video_type'] ?? 'none',
            'video_path' => $work['video_path'] ?? null,
            'video_poster' => $work['video_poster'] ?? null,
            'video_duration' => $work['video_duration'] ?? null,
        ]);

        $workId = (int) $pdo->lastInsertId();

        foreach ($work['categories'] as $categoryIndex => $categorySlug) {
            if (!isset($categoryIds[$categorySlug])) {
                continue;
            }

            $pivotStatement->execute([
                'work_id' => $workId,
                'category_id' => $categoryIds[$categorySlug],
                'is_primary' => $categoryIndex === 0 ? 1 : 0,
            ]);
        }

        foreach ($work['images'] ?? [] as $imageIndex => $image) {
            $imageStatement->execute([
                'work_id' => $workId,
                'path' => $image['path'],
                'alt' => $image['alt'],
                'sort_order' => ($imageIndex + 1) * 10,
            ]);
        }

        return $workId;
    };

    $seededWorks = 0;
    $addedImages = 0;

    foreach ($works as $work) {
        $existing = $pdo->prepare('SELECT id FROM works WHERE slug = :slug LIMIT 1');
        $existing->execute(['slug' => $work['slug']]);
        $workId = $existing->fetchColumn();

        if ($workId === false) {
            $seedWork($work);
            $seededWorks++;
            continue;
        }

        $workId = (int) $workId;
        $existingImages = $pdo->prepare('SELECT path FROM work_images WHERE work_id = :work_id');
        $existingImages->execute(['work_id' => $workId]);
        $existingPaths = array_flip($existingImages->fetchAll(PDO::FETCH_COLUMN));
        $missingImages = 0;

        foreach ($work['images'] ?? [] as $imageIndex => $image) {
            if (isset($existingPaths[$image['path']])) {
                continue;
            }

            $imageStatement->execute([
                'work_id' => $workId,
                'path' => $image['path'],
                'alt' => $image['alt'],
                'sort_order' => ($imageIndex + 1) * 10,
            ]);
            $missingImages++;
        }

        if ($missingImages > 0) {
            $addedImages += $missingImages;
            $canonicalPaths = array_column($work['images'] ?? [], 'path');
            $currentImages = $pdo->prepare('SELECT path FROM work_images WHERE work_id = :work_id');
            $currentImages->execute(['work_id' => $workId]);
            $currentPaths = $currentImages->fetchAll(PDO::FETCH_COLUMN);
            $sortedCurrentPaths = $currentPaths;
            $sortedCanonicalPaths = $canonicalPaths;
            sort($sortedCurrentPaths);
            sort($sortedCanonicalPaths);

            if ($sortedCurrentPaths === $sortedCanonicalPaths) {
                foreach ($canonicalPaths as $imageIndex => $path) {
                    $imageOrderStatement->execute([
                        'work_id' => $workId,
                        'path' => $path,
                        'sort_order' => ($imageIndex + 1) * 10,
                    ]);
                }
            }
        }
    }

    if ($seededWorks > 0) {
        fwrite(STDOUT, sprintf("Seeded %d missing works.\n", $seededWorks));
    }

    if ($addedImages > 0) {
        fwrite(STDOUT, sprintf("Added %d missing gallery images.\n", $addedImages));
    }

    // Bitter Honey was rebranded after the first seed; refresh its editable fields
    // when an older deployment is seeded again.
    $bitterWork = null;

    foreach ($works as $work) {
        if ($work['slug'] === 'gorkiy-med') {
            $bitterWork = $work;
            break;
        }
    }

    if ($bitterWork !== null) {
        $pdo->prepare(
            'UPDATE works
             SET title = :title, short_description = :short_description, description = :description,
                 role = :role, tools = :tools, cover_image = :cover_image, video_poster = :video_poster
             WHERE slug = :slug'
        )->execute([
            'slug' => $bitterWork['slug'],
            'title' => $bitterWork['title'],
            'short_description' => $bitterWork['short_description'],
            'description' => $bitterWork['description'],
            'role' => $bitterWork['role'],
            'tools' => $bitterWork['tools'],
            'cover_image' => $bitterWork['cover_image'] ?? null,
            'video_poster' => $bitterWork['video_poster'] ?? null,
        ]);
    }

    $profileCount = (int) $pdo->query('SELECT COUNT(*) FROM profile')->fetchColumn();

    if ($profileCount === 0) {
        $profileStatement = $pdo->prepare(
            'INSERT INTO profile (id, name, role, bio, avatar, email, telegram, behance, location, availability)
             VALUES (1, :name, :role, :bio, NULL, :email, :telegram, :behance, :location, :availability)'
        );
        $profileStatement->execute([
            'name' => 'Alena',
            'role' => 'UX/UI · AI · Motion',
            'bio' => 'Проектирую цифровые продукты на стыке интерфейсов, AI-визуала и движения. Помогаю собрать идею, дизайн и запуск в один связный продукт.',
            'email' => 'Synth.design@yandex.ru',
            'telegram' => 'webdesign_ai',
            'behance' => 'https://www.behance.net/WEBdesing5512',
            'location' => 'Красноярск / удалённо',
            'availability' => 'Открыта для проектов',
        ]);
        fwrite(STDOUT, "Profile seeded.\n");
    }

    $adminEmail = (string) ($settings['admin']['email'] ?? '');
    $adminPassword = (string) ($settings['admin']['password'] ?? '');
    $existingAdmin = 0;

    if ($adminEmail !== '') {
        $check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $check->execute(['email' => $adminEmail]);
        $existingAdmin = (int) $check->fetchColumn();
    }

    if ($adminEmail !== '' && $adminPassword !== '' && $existingAdmin === 0) {
        $hash = password_hash(
            $adminPassword,
            defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT
        );

        $pdo->prepare('INSERT INTO users (email, password_hash, name) VALUES (:email, :hash, :name)')
            ->execute([
                'email' => $adminEmail,
                'hash' => $hash,
                'name' => 'Администратор',
            ]);

        fwrite(STDOUT, "Admin user seeded.\n");
    }

    $pdo->commit();
    fwrite(STDOUT, "Seed complete.\n");
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, "Seed failed: {$exception->getMessage()}\n");
    exit(1);
}
