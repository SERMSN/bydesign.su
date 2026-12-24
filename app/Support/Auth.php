<?php

declare(strict_types=1);

namespace App\Support;

use PDO;

final class Auth
{
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

    private ?array $user = null;

    private bool $loaded = false;

    public function __construct(private readonly Database $database)
    {
    }

    private function pdo(): PDO
    {
        return $this->database->pdo();
    }

    /**
     * @return array{id:int,email:string,name:string}|null
     */
    public function user(): ?array
    {
        if ($this->loaded) {
            return $this->user;
        }

        $this->loaded = true;
        $id = $_SESSION['admin_id'] ?? null;

        if (!is_int($id) && !ctype_digit((string) $id)) {
            return null;
        }

        $stmt = $this->pdo()->prepare('SELECT id, email, name FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => (int) $id]);
        $user = $stmt->fetch();

        if ($user === false) {
            unset($_SESSION['admin_id']);

            return null;
        }

        $this->user = [
            'id' => (int) $user['id'],
            'email' => (string) $user['email'],
            'name' => (string) $user['name'],
        ];

        return $this->user;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function attempt(string $email, string $password): bool
    {
        $email = mb_strtolower(trim($email));

        $stmt = $this->pdo()->prepare('SELECT id, email, name, password_hash FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        $hash = $user === false ? self::DUMMY_HASH : (string) $user['password_hash'];
        $verified = password_verify($password, $hash);

        if ($user === false || !$verified) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $user['id'];
        $_SESSION['admin_login_at'] = time();

        $this->user = [
            'id' => (int) $user['id'],
            'email' => (string) $user['email'],
            'name' => (string) $user['name'],
        ];
        $this->loaded = true;

        return true;
    }

    public function logout(): void
    {
        unset($_SESSION['admin_id'], $_SESSION['admin_login_at']);
        session_regenerate_id(true);

        $this->user = null;
        $this->loaded = true;
    }

    public function tooManyAttempts(string $email, string $ip): bool
    {
        $stmt = $this->pdo()->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE successful = 0
               AND attempted_at > (NOW() - INTERVAL 15 MINUTE)
               AND (email = :email OR ip = :ip)'
        );
        $stmt->execute([
            'email' => mb_strtolower(trim($email)),
            'ip' => $ip,
        ]);

        return (int) $stmt->fetchColumn() >= 5;
    }

    public function recordAttempt(string $email, string $ip, bool $successful): void
    {
        $this->pdo()->prepare(
            'INSERT INTO login_attempts (email, ip, successful) VALUES (:email, :ip, :successful)'
        )->execute([
            'email' => mb_strtolower(trim($email)),
            'ip' => $ip,
            'successful' => $successful ? 1 : 0,
        ]);

        if ($successful) {
            $this->pdo()->prepare(
                'DELETE FROM login_attempts WHERE successful = 0 AND (email = :email OR ip = :ip)'
            )->execute([
                'email' => mb_strtolower(trim($email)),
                'ip' => $ip,
            ]);
        } else {
            $this->pdo()->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
        }
    }
}
