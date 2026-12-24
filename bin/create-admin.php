<?php

declare(strict_types=1);

/** @var array<string,mixed> $settings */
[$settings, $pdo] = require __DIR__ . '/bootstrap.php';

$email = $argv[1] ?? ($settings['admin']['email'] ?? '');
$password = $argv[2] ?? ($settings['admin']['password'] ?? '');

if ($email === '' || $password === '') {
    fwrite(STDERR, "Usage: php bin/create-admin.php <email> <password>\n");
    exit(1);
}

if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "Invalid email address.\n");
    exit(1);
}

if (strlen($password) < 8) {
    fwrite(STDERR, "Password must be at least 8 characters long.\n");
    exit(1);
}

$hash = password_hash($password, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);

$pdo->prepare(
    'INSERT INTO users (email, password_hash, name) VALUES (:email, :hash, :name)
     ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), name = VALUES(name)'
)->execute([
    'email' => $email,
    'hash' => $hash,
    'name' => 'Администратор',
]);

fwrite(STDOUT, "Admin user {$email} created/updated.\n");
