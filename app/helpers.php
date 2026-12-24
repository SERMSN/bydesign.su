<?php

declare(strict_types=1);

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        $root = dirname(__DIR__);

        return $path === '' ? $root : $root . '/' . ltrim($path, '/');
    }
}

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('format_rating')) {
    function format_rating(float|int|string|null $rating): string
    {
        return number_format((float) ($rating ?? 0), 1, '.', '');
    }
}

if (!function_exists('media_url')) {
    function media_url(?string $path): string
    {
        if ($path === null || trim($path) === '') {
            return '';
        }

        if (preg_match('~^https?://~i', $path) === 1) {
            return $path;
        }

        return '/media/' . ltrim($path, '/');
    }
}


if (!function_exists('plural_ru')) {
    function plural_ru(int $number, string $one, string $few, string $many): string
    {
        $mod100 = abs($number) % 100;
        $mod10 = $mod100 % 10;

        if ($mod100 > 10 && $mod100 < 20) {
            return $many;
        }

        if ($mod10 === 1) {
            return $one;
        }

        if ($mod10 >= 2 && $mod10 <= 4) {
            return $few;
        }

        return $many;
    }
}
