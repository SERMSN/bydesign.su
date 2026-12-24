<?php

declare(strict_types=1);

/** @var array<string,mixed> $settings */
[$settings, $pdo] = require __DIR__ . '/bootstrap.php';

$categories = [
    ['ux-ui', 'UX/UI', 10],
    ['ai-design', 'AI-дизайн', 20],
    ['video', 'Видео', 30],
];

$works = [
    [
        'slug' => 'aura-fintech',
        'title' => 'AURA — финтех без трения',
        'short_description' => 'Мобильный банк с умными сценариями накоплений',
        'description' => "Переосмыслили мобильный банк для молодой аудитории: убрали визуальный шум, собрали сценарии накоплений в понятные шаги и спроектировали дизайн-систему, которая масштабируется на 40+ экранов.\n\nВ основе — спокойная тёмная тема, крупные числа и один акцентный сигнал. Пользователь видит цель, прогресс и следующий шаг без лишних переходов.",
        'rating' => 5.0,
        'project_year' => 2026,
        'role' => 'Product designer',
        'client' => 'AURA',
        'tools' => 'UX research, UI kit, Prototyping, Motion',
        'is_featured' => 1,
        'sort_order' => 10,
        'categories' => ['ux-ui'],
    ],
    [
        'slug' => 'soma-ai',
        'title' => 'SOMA — AI-ассистент',
        'short_description' => 'Продукт и айдентика генеративного инструмента',
        'description' => "SOMA помогает дизайн-командам формулировать промпты и собирать мудборды. Мы спроектировали сценарий от пустого поля до готовой визуальной гипотезы и собрали айдентику, в которой технология не выглядит холодной.\n\nТёплая градиентная сфера стала главным образом продукта: она реагирует на запрос, задаёт тон и работает в статике и в motion-роликах.",
        'rating' => 4.9,
        'project_year' => 2026,
        'role' => 'Product designer / Art director',
        'client' => 'SOMA',
        'tools' => 'Product design, AI art direction, Design system',
        'is_featured' => 1,
        'sort_order' => 20,
        'categories' => ['ai-design', 'ux-ui'],
    ],
    [
        'slug' => 'nord-shop',
        'title' => 'NORD — e-commerce',
        'short_description' => 'Каталог, AR-примерка и бесшовный чекаут',
        'description' => "Интернет-магазин предметов интерьера с медленной, тактильной эстетикой. Задача — сохранить ощущение физического объекта в цифровом каталоге и сократить путь до покупки.\n\nСобрали каталог с крупными фотографиями, AR-примеркой и чекаутом в три шага. Отдельная гордость — дизайн-система, которая одинаково работает на витрине и в админке.",
        'rating' => 4.8,
        'project_year' => 2025,
        'role' => 'UX/UI designer',
        'client' => 'NORD',
        'tools' => 'UX, UI, Design system, Prototyping',
        'is_featured' => 1,
        'sort_order' => 30,
        'categories' => ['ux-ui'],
    ],
    [
        'slug' => 'glow-campaign',
        'title' => 'GLOW — AI-кампания',
        'short_description' => 'Генеративная визуальная система для бьюти-бренда',
        'description' => "Для запуска новой линейки GLOW мы собрали генеративную визуальную систему: десятки уникальных постеров из одного набора правил, палитры и текстур.\n\nКампания жила в соцсетях, на OOH-носителях и в email. AI здесь — не эффект ради эффекта, а способ масштабировать авторский жест.",
        'rating' => 5.0,
        'project_year' => 2025,
        'role' => 'AI art director',
        'client' => 'GLOW',
        'tools' => 'AI art direction, Art direction, Motion',
        'is_featured' => 1,
        'sort_order' => 40,
        'categories' => ['ai-design'],
    ],
    [
        'slug' => 'vector-film',
        'title' => 'VECTOR — launch film',
        'short_description' => 'Сценарий, режиссура и постпродакшн ролика',
        'description' => "Короткий фильм для запуска продукта: 90 секунд на стыке CGI и документальной съёмки. Отвечали за сценарий, раскадровку, режиссуру и финальный постпродакшн.\n\nВизуальный язык — закатный градиент, медленные проезды и типографика, которая дышит вместе с монтажом.",
        'rating' => 4.7,
        'project_year' => 2024,
        'role' => 'Creative director',
        'client' => 'VECTOR',
        'tools' => 'Script, Direction, Edit, Color, Sound',
        'is_featured' => 0,
        'sort_order' => 50,
        'categories' => ['video', 'ai-design'],
    ],
    [
        'slug' => 'pulse-motion',
        'title' => 'PULSE — motion system',
        'short_description' => 'Шаблоны и графика для 12 форматов соцсетей',
        'description' => "Моушн-система для команды, которая выпускает контент каждую неделю: 12 форматов, понятные правила и библиотека анимаций.\n\nСобрали набор шаблонов в After Effects и Premiere, описали типографику, тайминги и звук. Команда собирает новый ролик за пару часов, не теряя характер бренда.",
        'rating' => 4.9,
        'project_year' => 2024,
        'role' => 'Motion designer',
        'client' => 'PULSE',
        'tools' => 'Motion design, Templates, Art direction',
        'is_featured' => 0,
        'sort_order' => 60,
        'categories' => ['video'],
    ],
    [
        'slug' => 'gorkiy-med',
        'title' => 'ГОРЬКИЙ МЁД — AI-клип',
        'short_description' => 'AI-клип о любви с горьким послевкусием: сцена, дождь, кофейня и финальное объятие.',
        'description' => "«Горький мёд» — короткий AI-клип о любви, в которой сладость и горечь идут рука об руку. Героиня проходит путь от сцены с ретро-микрофоном через дождливый город и тихую кофейню к финальной встрече в гостиничном коридоре.\n\nВизуальный язык — тёплый янтарный свет, холодный неон улицы, мягкая зернистость и крупные планы. Генеративные кадры собраны в музыкальный монтаж: AI отвечает за фактуру, свет и движение, автор — за ритм, драматургию и цвет.\n\nКлип — пример того, как AI становится частью авторского языка: каждый кадр можно остановить как самостоятельный постер, а история остаётся цельной.",
        'rating' => 5.0,
        'project_year' => 2026,
        'role' => 'AI art director / Motion designer',
        'client' => 'bydesign',
        'tools' => 'Generative video, AI art direction, Edit, Color, Sound',
        'is_featured' => 1,
        'sort_order' => 5,
        'categories' => ['video', 'ai-design'],
        'cover_image' => 'images/covers/2026/12/bfeab29783a1d922469634bbe334cb30.webp',
        'video_type' => 'file',
        'video_path' => 'videos/2026/12/4a14515b8f4244424a87c9fc903cb0e1.mp4',
        'video_poster' => 'images/posters/2026/12/bbb19b10fcda09ff9e076918c11a3551.webp',
        'video_duration' => 56,
        'images' => [
            [
                'path' => 'images/gallery/2026/12/86cbcc3b6a7845452180c2c28de8c3d8.webp',
                'alt' => 'Кадр из AI-клипа «Горький мёд»: сцена и ретро-микрофон',
            ],
            [
                'path' => 'images/gallery/2026/12/d87236aacf249d4e353371f1e4d8e7d4.webp',
                'alt' => 'Кадр из AI-клипа «Горький мёд»: дождливый город',
            ],
            [
                'path' => 'images/gallery/2026/12/3a1ccae628f1ef5e16ac498271ea9eb8.webp',
                'alt' => 'Кадр из AI-клипа «Горький мёд»: кофейня у окна',
            ],
            [
                'path' => 'images/gallery/2026/12/61358b7fc19dbe7eda000822b592e55c.webp',
                'alt' => 'Кадр из AI-клипа «Горький мёд»: порог гостиничного номера',
            ],
            [
                'path' => 'images/gallery/2026/12/6d42f2d741714e83adf0cb0bc3324c8c.webp',
                'alt' => 'Кадр из AI-клипа «Горький мёд»: объятие в отеле',
            ],
        ],
    ],
];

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

    $worksCount = (int) $pdo->query('SELECT COUNT(*) FROM works')->fetchColumn();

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

    if ($worksCount === 0) {
        foreach ($works as $work) {
            $seedWork($work);
        }

        fwrite(STDOUT, sprintf("Seeded %d works.\n", count($works)));
    } else {
        fwrite(STDOUT, "Works already exist, demo seed skipped.\n");
    }

    $exampleWork = null;

    foreach ($works as $work) {
        if ($work['slug'] === 'gorkiy-med') {
            $exampleWork = $work;
            break;
        }
    }

    if ($exampleWork !== null) {
        $existingExample = $pdo->prepare('SELECT id FROM works WHERE slug = :slug LIMIT 1');
        $existingExample->execute(['slug' => $exampleWork['slug']]);
        $exampleId = $existingExample->fetchColumn();

        if ($exampleId === false) {
            $seedWork($exampleWork);
            fwrite(STDOUT, "Seeded gorkiy-med example.\n");
        } else {
            $exampleId = (int) $exampleId;
            $existingImages = $pdo->prepare('SELECT path FROM work_images WHERE work_id = :work_id');
            $existingImages->execute(['work_id' => $exampleId]);
            $existingPaths = array_flip($existingImages->fetchAll(PDO::FETCH_COLUMN));
            $missingImages = 0;

            foreach ($exampleWork['images'] ?? [] as $imageIndex => $image) {
                if (isset($existingPaths[$image['path']])) {
                    continue;
                }

                $imageStatement->execute([
                    'work_id' => $exampleId,
                    'path' => $image['path'],
                    'alt' => $image['alt'],
                    'sort_order' => ($imageIndex + 1) * 10,
                ]);
                $missingImages++;
            }

            if ($missingImages > 0) {
                $canonicalPaths = array_column($exampleWork['images'] ?? [], 'path');
                $currentImages = $pdo->prepare('SELECT path FROM work_images WHERE work_id = :work_id');
                $currentImages->execute(['work_id' => $exampleId]);
                $currentPaths = $currentImages->fetchAll(PDO::FETCH_COLUMN);
                $sortedCurrentPaths = $currentPaths;
                $sortedCanonicalPaths = $canonicalPaths;
                sort($sortedCurrentPaths);
                sort($sortedCanonicalPaths);

                if ($sortedCurrentPaths === $sortedCanonicalPaths) {
                    foreach ($canonicalPaths as $imageIndex => $path) {
                        $imageOrderStatement->execute([
                            'work_id' => $exampleId,
                            'path' => $path,
                            'sort_order' => ($imageIndex + 1) * 10,
                        ]);
                    }
                }

                fwrite(STDOUT, sprintf("Added %d missing gorkiy-med gallery images.\n", $missingImages));
            }
        }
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
