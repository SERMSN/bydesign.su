<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;
use PDO;

final class WorkRepository
{
    public function __construct(private readonly Database $database)
    {
    }

    private function pdo(): PDO
    {
        return $this->database->pdo();
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    public function published(?string $categorySlug = null, int $limit = 24): array
    {
        $params = [];
        $join = '';

        if ($categorySlug !== null && $categorySlug !== '') {
            $join = <<<'SQL'
                INNER JOIN work_categories wc_filter ON wc_filter.work_id = w.id
                INNER JOIN categories c_filter ON c_filter.id = wc_filter.category_id AND c_filter.slug = :category
                SQL;
            $params['category'] = $categorySlug;
        }

        $sql = <<<SQL
            SELECT w.*
            FROM works w
            {$join}
            WHERE w.status = 'published'
            ORDER BY w.is_featured DESC, w.sort_order ASC, w.created_at DESC
            LIMIT :limit
            SQL;

        $stmt = $this->pdo()->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $works = $stmt->fetchAll();

        if ($works === []) {
            return [];
        }

        $this->attachCategories($works);

        return array_map(fn (array $row): array => $this->hydrate($row), $works);
    }

    public function countPublished(): int
    {
        return (int) $this->pdo()->query("SELECT COUNT(*) FROM works WHERE status = 'published'")->fetchColumn();
    }

    /**
     * @return array<string,mixed>|null
     */
    public function findPublishedBySlug(string $slug): ?array
    {
        $stmt = $this->pdo()->prepare("SELECT * FROM works WHERE slug = :slug AND status = 'published' LIMIT 1");
        $stmt->execute(['slug' => $slug]);
        $work = $stmt->fetch();

        if ($work === false) {
            return null;
        }

        $works = [$work];
        $this->attachCategories($works);
        $work = $works[0];
        $this->attachImages($work);

        return $this->hydrate($work);
    }

    /**
     * @param array<int, array<string,mixed>> $works
     */
    private function attachCategories(array &$works): void
    {
        $ids = array_map(static fn (array $work): int => (int) $work['id'], $works);

        if ($ids === []) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = <<<SQL
            SELECT wc.work_id, c.id, c.slug, c.name
            FROM work_categories wc
            INNER JOIN categories c ON c.id = wc.category_id
            WHERE wc.work_id IN ({$placeholders})
            ORDER BY wc.is_primary DESC, c.sort_order ASC, c.name ASC
            SQL;

        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($ids);

        $map = [];

        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['work_id']][] = [
                'id' => (int) $row['id'],
                'slug' => (string) $row['slug'],
                'name' => (string) $row['name'],
            ];
        }

        foreach ($works as &$work) {
            $work['categories'] = $map[(int) $work['id']] ?? [];
        }
    }

    /**
     * @param array<string,mixed> $work
     */
    private function attachImages(array &$work): void
    {
        $stmt = $this->pdo()->prepare(
            'SELECT id, path, alt, sort_order FROM work_images WHERE work_id = :work_id ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute(['work_id' => (int) $work['id']]);

        $work['images'] = array_map(static fn (array $image): array => [
            'id' => (int) $image['id'],
            'path' => (string) $image['path'],
            'alt' => (string) $image['alt'],
            'sort_order' => (int) $image['sort_order'],
        ], $stmt->fetchAll());
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function hydrate(array $row): array
    {
        $categories = $row['categories'] ?? [];
        $description = trim((string) ($row['description'] ?? ''));
        $paragraphs = $description === ''
            ? []
            : (preg_split('/\R{2,}/u', $description) ?: []);

        $paragraphs = array_values(array_filter(
            array_map('trim', $paragraphs),
            static fn (string $paragraph): bool => $paragraph !== ''
        ));

        $tools = array_values(array_filter(
            array_map('trim', explode(',', (string) ($row['tools'] ?? ''))),
            static fn (string $tool): bool => $tool !== ''
        ));

        $primaryCategory = $categories[0]['slug'] ?? 'default';
        $coverTheme = strtolower(preg_replace('/[^a-z0-9-]+/i', '-', (string) ($row['slug'] ?? $primaryCategory)) ?? 'default');

        return [
            'id' => (int) $row['id'],
            'slug' => (string) $row['slug'],
            'title' => (string) $row['title'],
            'short_description' => (string) $row['short_description'],
            'description' => $description,
            'paragraphs' => $paragraphs,
            'cover_image' => $row['cover_image'] !== null && $row['cover_image'] !== '' ? (string) $row['cover_image'] : null,
            'cover_theme' => $coverTheme,
            'rating' => (float) $row['rating'],
            'rating_formatted' => format_rating((float) $row['rating']),
            'project_year' => (int) $row['project_year'],
            'role' => (string) ($row['role'] ?? ''),
            'client' => (string) ($row['client'] ?? ''),
            'tools' => $tools,
            'status' => (string) $row['status'],
            'is_featured' => (bool) $row['is_featured'],
            'video_type' => (string) ($row['video_type'] ?? 'none'),
            'video_path' => $row['video_path'] !== null ? (string) $row['video_path'] : null,
            'video_url' => $row['video_url'] !== null ? (string) $row['video_url'] : null,
            'video_poster' => $row['video_poster'] !== null ? (string) $row['video_poster'] : null,
            'created_at' => (string) ($row['created_at'] ?? ''),
            'categories' => $categories,
            'category_slugs' => array_map(
                static fn (array $category): string => (string) $category['slug'],
                $categories
            ),
            'images' => $row['images'] ?? [],
        ];
    }
}
