<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;
use PDO;

final class AdminWorkRepository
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
    public function all(?string $search = null): array
    {
        $sql = <<<'SQL'
            SELECT
                w.*,
                GROUP_CONCAT(DISTINCT c.name ORDER BY c.sort_order SEPARATOR ', ') AS category_names,
                COUNT(DISTINCT wi.id) AS images_count
            FROM works w
            LEFT JOIN work_categories wc ON wc.work_id = w.id
            LEFT JOIN categories c ON c.id = wc.category_id
            LEFT JOIN work_images wi ON wi.work_id = w.id
            SQL;

        $params = [];

        if ($search !== null && trim($search) !== '') {
            $sql .= ' WHERE w.title LIKE :search_title OR w.slug LIKE :search_slug';
            $term = '%' . trim($search) . '%';
            $params['search_title'] = $term;
            $params['search_slug'] = $term;
        }

        $sql .= ' GROUP BY w.id ORDER BY w.updated_at DESC, w.id DESC';

        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);

        return array_map(fn (array $row): array => $this->hydrateListRow($row), $stmt->fetchAll());
    }

    /**
     * @return array<string,mixed>|null
     */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo()->prepare('SELECT * FROM works WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        $categoriesStmt = $this->pdo()->prepare(
            'SELECT c.id, c.slug, c.name, wc.is_primary
             FROM work_categories wc
             INNER JOIN categories c ON c.id = wc.category_id
             WHERE wc.work_id = :work_id
             ORDER BY wc.is_primary DESC, c.sort_order ASC, c.name ASC'
        );
        $categoriesStmt->execute(['work_id' => $id]);
        $categories = $categoriesStmt->fetchAll();

        $imagesStmt = $this->pdo()->prepare(
            'SELECT id, path, alt, sort_order FROM work_images WHERE work_id = :work_id ORDER BY sort_order ASC, id ASC'
        );
        $imagesStmt->execute(['work_id' => $id]);

        $row['category_ids'] = array_map(static fn (array $category): int => (int) $category['id'], $categories);
        $row['categories'] = array_map(static fn (array $category): array => [
            'id' => (int) $category['id'],
            'slug' => (string) $category['slug'],
            'name' => (string) $category['name'],
        ], $categories);
        $row['images'] = array_map(static fn (array $image): array => [
            'id' => (int) $image['id'],
            'path' => (string) $image['path'],
            'alt' => (string) $image['alt'],
            'sort_order' => (int) $image['sort_order'],
        ], $imagesStmt->fetchAll());

        return $this->hydrateFullRow($row);
    }

    /**
     * @param array<string,mixed> $data
     * @param array<int,int> $categoryIds
     */
    public function save(array $data, array $categoryIds, ?int $id = null): int
    {
        $categoryIds = array_values(array_unique(array_map('intval', $categoryIds)));

        if ($categoryIds === []) {
            throw new \RuntimeException('Выберите хотя бы одну категорию.');
        }

        $this->pdo()->beginTransaction();

        try {
            if ($id === null) {
                $this->pdo()->prepare(
                    'INSERT INTO works
                        (slug, title, short_description, description, cover_image, rating, project_year,
                         role, client, tools, status, is_featured, sort_order, video_type, video_path,
                         video_url, video_poster, video_duration)
                     VALUES
                        (:slug, :title, :short_description, :description, :cover_image, :rating, :project_year,
                         :role, :client, :tools, :status, :is_featured, :sort_order, :video_type, :video_path,
                         :video_url, :video_poster, :video_duration)'
                )->execute($data);

                $id = (int) $this->pdo()->lastInsertId();
            } else {
                $data['id'] = $id;
                $this->pdo()->prepare(
                    'UPDATE works SET
                        slug = :slug,
                        title = :title,
                        short_description = :short_description,
                        description = :description,
                        cover_image = :cover_image,
                        rating = :rating,
                        project_year = :project_year,
                        role = :role,
                        client = :client,
                        tools = :tools,
                        status = :status,
                        is_featured = :is_featured,
                        sort_order = :sort_order,
                        video_type = :video_type,
                        video_path = :video_path,
                        video_url = :video_url,
                        video_poster = :video_poster,
                        video_duration = :video_duration
                     WHERE id = :id'
                )->execute($data);
            }

            $this->pdo()->prepare('DELETE FROM work_categories WHERE work_id = :work_id')
                ->execute(['work_id' => $id]);

            $pivot = $this->pdo()->prepare(
                'INSERT INTO work_categories (work_id, category_id, is_primary)
                 VALUES (:work_id, :category_id, :is_primary)'
            );

            foreach ($categoryIds as $index => $categoryId) {
                $pivot->execute([
                    'work_id' => $id,
                    'category_id' => $categoryId,
                    'is_primary' => $index === 0 ? 1 : 0,
                ]);
            }

            $this->pdo()->commit();

            return $id;
        } catch (\Throwable $exception) {
            if ($this->pdo()->inTransaction()) {
                $this->pdo()->rollBack();
            }

            throw $exception;
        }
    }

    public function delete(int $id): void
    {
        $this->pdo()->prepare('DELETE FROM works WHERE id = :id')->execute(['id' => $id]);
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM works WHERE slug = :slug';
        $params = ['slug' => $slug];

        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exceptId;
        }

        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function addImage(int $workId, string $path, string $alt, int $sortOrder): int
    {
        $this->pdo()->prepare(
            'INSERT INTO work_images (work_id, path, alt, sort_order)
             VALUES (:work_id, :path, :alt, :sort_order)'
        )->execute([
            'work_id' => $workId,
            'path' => $path,
            'alt' => $alt,
            'sort_order' => $sortOrder,
        ]);

        return (int) $this->pdo()->lastInsertId();
    }

    /**
     * @return array{id:int,path:string}|null
     */
    public function findImage(int $workId, int $imageId): ?array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT id, path FROM work_images WHERE id = :id AND work_id = :work_id LIMIT 1'
        );
        $stmt->execute(['id' => $imageId, 'work_id' => $workId]);
        $row = $stmt->fetch();

        return $row === false ? null : ['id' => (int) $row['id'], 'path' => (string) $row['path']];
    }

    public function deleteImage(int $workId, int $imageId): ?string
    {
        $image = $this->findImage($workId, $imageId);

        if ($image === null) {
            return null;
        }

        $this->pdo()->prepare('DELETE FROM work_images WHERE id = :id AND work_id = :work_id')
            ->execute(['id' => $imageId, 'work_id' => $workId]);

        return $image['path'];
    }

    public function nextImageSort(int $workId): int
    {
        $stmt = $this->pdo()->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM work_images WHERE work_id = :work_id');
        $stmt->execute(['work_id' => $workId]);

        return (int) $stmt->fetchColumn() + 10;
    }

    /**
     * @return array{total:int,published:int,drafts:int,categories:int,rating:float,images:int}
     */
    public function stats(): array
    {
        $row = $this->pdo()->query(
            "SELECT
                COUNT(*) AS total,
                SUM(status = 'published') AS published,
                SUM(status = 'draft') AS drafts,
                ROUND(AVG(rating), 1) AS rating
             FROM works"
        )->fetch();

        return [
            'total' => (int) ($row['total'] ?? 0),
            'published' => (int) ($row['published'] ?? 0),
            'drafts' => (int) ($row['drafts'] ?? 0),
            'categories' => (int) $this->pdo()->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
            'rating' => (float) ($row['rating'] ?? 0),
            'images' => (int) $this->pdo()->query('SELECT COUNT(*) FROM work_images')->fetchColumn(),
        ];
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    public function recent(int $limit = 5): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT w.*, GROUP_CONCAT(DISTINCT c.name ORDER BY c.sort_order SEPARATOR ", ") AS category_names,
                    COUNT(DISTINCT wi.id) AS images_count
             FROM works w
             LEFT JOIN work_categories wc ON wc.work_id = w.id
             LEFT JOIN categories c ON c.id = wc.category_id
             LEFT JOIN work_images wi ON wi.work_id = w.id
             GROUP BY w.id
             ORDER BY w.updated_at DESC, w.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(fn (array $row): array => $this->hydrateListRow($row), $stmt->fetchAll());
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function hydrateListRow(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'slug' => (string) $row['slug'],
            'title' => (string) $row['title'],
            'short_description' => (string) $row['short_description'],
            'cover_image' => $row['cover_image'] !== null ? (string) $row['cover_image'] : null,
            'rating' => (float) $row['rating'],
            'project_year' => (int) $row['project_year'],
            'status' => (string) $row['status'],
            'is_featured' => (bool) $row['is_featured'],
            'category_names' => (string) ($row['category_names'] ?? ''),
            'images_count' => (int) ($row['images_count'] ?? 0),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        ];
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function hydrateFullRow(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'slug' => (string) $row['slug'],
            'title' => (string) $row['title'],
            'short_description' => (string) $row['short_description'],
            'description' => (string) $row['description'],
            'cover_image' => $row['cover_image'] !== null ? (string) $row['cover_image'] : null,
            'rating' => (float) $row['rating'],
            'project_year' => (int) $row['project_year'],
            'role' => (string) $row['role'],
            'client' => (string) $row['client'],
            'tools' => (string) $row['tools'],
            'status' => (string) $row['status'],
            'is_featured' => (bool) $row['is_featured'],
            'sort_order' => (int) $row['sort_order'],
            'video_type' => (string) $row['video_type'],
            'video_path' => $row['video_path'] !== null ? (string) $row['video_path'] : null,
            'video_url' => $row['video_url'] !== null ? (string) $row['video_url'] : null,
            'video_poster' => $row['video_poster'] !== null ? (string) $row['video_poster'] : null,
            'video_duration' => $row['video_duration'] !== null ? (int) $row['video_duration'] : null,
            'category_ids' => $row['category_ids'],
            'categories' => $row['categories'],
            'images' => $row['images'],
            'updated_at' => (string) $row['updated_at'],
        ];
    }
}
