<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;
use PDO;

final class CategoryRepository
{
    public function __construct(private readonly Database $database)
    {
    }

    private function pdo(): PDO
    {
        return $this->database->pdo();
    }

    /**
     * @return array<int, array{id:int,slug:string,name:string,sort_order:int,works_count:int}>
     */
    public function allWithCounts(bool $publishedOnly = true): array
    {
        $worksCondition = $publishedOnly ? "AND w.status = 'published'" : '';
        $sql = <<<SQL
            SELECT
                c.id,
                c.slug,
                c.name,
                c.sort_order,
                COUNT(DISTINCT w.id) AS works_count
            FROM categories c
            LEFT JOIN work_categories wc ON wc.category_id = c.id
            LEFT JOIN works w ON w.id = wc.work_id {$worksCondition}
            GROUP BY c.id, c.slug, c.name, c.sort_order
            ORDER BY c.sort_order ASC, c.name ASC
            SQL;

        $rows = $this->pdo()->query($sql)->fetchAll();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'slug' => (string) $row['slug'],
            'name' => (string) $row['name'],
            'sort_order' => (int) $row['sort_order'],
            'works_count' => (int) $row['works_count'],
        ], $rows);
    }

    /**
     * @return array{id:int,slug:string,name:string,sort_order:int}|null
     */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo()->prepare('SELECT id, slug, name, sort_order FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'slug' => (string) $row['slug'],
            'name' => (string) $row['name'],
            'sort_order' => (int) $row['sort_order'],
        ];
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM categories WHERE slug = :slug';
        $params = ['slug' => $slug];

        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exceptId;
        }

        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(string $slug, string $name, int $sortOrder): int
    {
        $this->pdo()->prepare(
            'INSERT INTO categories (slug, name, sort_order) VALUES (:slug, :name, :sort_order)'
        )->execute([
            'slug' => $slug,
            'name' => $name,
            'sort_order' => $sortOrder,
        ]);

        return (int) $this->pdo()->lastInsertId();
    }

    public function update(int $id, string $slug, string $name, int $sortOrder): void
    {
        $this->pdo()->prepare(
            'UPDATE categories SET slug = :slug, name = :name, sort_order = :sort_order WHERE id = :id'
        )->execute([
            'slug' => $slug,
            'name' => $name,
            'sort_order' => $sortOrder,
            'id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $this->pdo()->prepare('DELETE FROM categories WHERE id = :id')->execute(['id' => $id]);
    }

    public function worksCount(int $id): int
    {
        $stmt = $this->pdo()->prepare('SELECT COUNT(*) FROM work_categories WHERE category_id = :id');
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetchColumn();
    }
}
