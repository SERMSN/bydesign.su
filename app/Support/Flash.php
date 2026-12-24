<?php

declare(strict_types=1);

namespace App\Support;

final class Flash
{
    /**
     * @param 'success'|'error'|'info' $type
     */
    public static function set(string $type, string $message): void
    {
        $_SESSION['_flash'][] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    /**
     * @return array<int, array{type:string,message:string}>
     */
    public static function pull(): array
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);

        return is_array($messages) ? $messages : [];
    }
}
