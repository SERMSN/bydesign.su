<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;
use PDO;

final class ProfileRepository
{
    public function __construct(private readonly Database $database)
    {
    }

    private function pdo(): PDO
    {
        return $this->database->pdo();
    }

    /**
     * @return array<string,string>
     */
    public function get(): array
    {
        $row = $this->pdo()->query('SELECT * FROM profile WHERE id = 1 LIMIT 1')->fetch();

        if ($row === false) {
            return [
                'name' => 'Alena',
                'role' => 'UX/UI · AI · Motion',
                'bio' => 'Проектирую цифровые продукты на стыке интерфейсов, AI-визуала и движения.',
                'email' => 'hello@bydesign.local',
                'telegram' => 'webdesign_ai',
                'behance' => 'https://www.behance.net/WEBdesing5512',
                'location' => 'Красноярск / удалённо',
                'availability' => 'Открыта для проектов',
                'avatar' => '',
            ];
        }

        return [
            'name' => (string) $row['name'],
            'role' => (string) $row['role'],
            'bio' => (string) $row['bio'],
            'email' => (string) $row['email'],
            'telegram' => (string) $row['telegram'],
            'behance' => (string) $row['behance'],
            'location' => (string) $row['location'],
            'availability' => (string) $row['availability'],
            'avatar' => (string) ($row['avatar'] ?? ''),
        ];
    }

    /**
     * @param array{name:string,role:string,bio:string,email:string,telegram:string,behance:string,location:string,availability:string,avatar:?string} $data
     */
    public function update(array $data): void
    {
        $this->pdo()->prepare(
            'INSERT INTO profile (id, name, role, bio, avatar, email, telegram, behance, location, availability)
             VALUES (1, :name, :role, :bio, :avatar, :email, :telegram, :behance, :location, :availability)
             ON DUPLICATE KEY UPDATE
                name = VALUES(name),
                role = VALUES(role),
                bio = VALUES(bio),
                avatar = VALUES(avatar),
                email = VALUES(email),
                telegram = VALUES(telegram),
                behance = VALUES(behance),
                location = VALUES(location),
                availability = VALUES(availability)'
        )->execute($data);
    }
}
