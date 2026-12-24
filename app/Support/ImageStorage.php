<?php

declare(strict_types=1);

namespace App\Support;

use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;

final class ImageStorage
{
    public function __construct(
        private readonly string $basePath,
        private readonly int $maxBytes = 8_388_608,
    ) {
    }

    public function store(
        UploadedFileInterface $file,
        string $folder = 'images',
        int $maxWidth = 1600,
        int $maxHeight = 1600,
    ): string {
        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Не удалось загрузить изображение.');
        }

        if ($file->getSize() !== null && $file->getSize() > $this->maxBytes) {
            throw new RuntimeException('Изображение больше 8 МБ.');
        }

        $contents = $file->getStream()->getContents();

        if ($contents === '') {
            throw new RuntimeException('Файл изображения пустой.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->buffer($contents);
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];

        if (!in_array($mime, $allowed, true)) {
            throw new RuntimeException('Поддерживаются только JPEG, PNG и WebP.');
        }

        $size = @getimagesizefromstring($contents);

        if ($size === false || $size[0] < 1 || $size[1] < 1) {
            throw new RuntimeException('Не удалось прочитать изображение.');
        }

        if ($size[0] > 12000 || $size[1] > 12000) {
            throw new RuntimeException('Слишком большое разрешение изображения.');
        }

        $image = @imagecreatefromstring($contents);

        if ($image === false) {
            throw new RuntimeException('Не удалось обработать изображение.');
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min($maxWidth / $width, $maxHeight / $height, 1.0);

        if ($scale < 1.0) {
            $newWidth = max(1, (int) round($width * $scale));
            $newHeight = max(1, (int) round($height * $scale));
            $resized = imagescale($image, $newWidth, $newHeight, IMG_BICUBIC);

            if ($resized !== false) {
                imagedestroy($image);
                $image = $resized;
            }
        }

        $folder = trim(preg_replace('/[^a-z0-9_\/-]+/i', '', $folder) ?? 'images', '/');
        $folder = $folder === '' || str_contains($folder, '..') ? 'images' : $folder;
        $relative = $folder . '/' . date('Y/m') . '/' . bin2hex(random_bytes(16)) . '.webp';
        $absolute = $this->basePath . '/' . $relative;
        $directory = dirname($absolute);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            imagedestroy($image);
            throw new RuntimeException('Не удалось создать папку для изображения.');
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        imagesavealpha($image, true);

        if (!imagewebp($image, $absolute, 84)) {
            imagedestroy($image);
            throw new RuntimeException('Не удалось сохранить WebP.');
        }

        imagedestroy($image);

        return $relative;
    }

    public function delete(?string $relativePath): void
    {
        if ($relativePath === null || trim($relativePath) === '') {
            return;
        }

        $relativePath = ltrim($relativePath, '/');
        $absolute = $this->basePath . '/' . $relativePath;
        $base = rtrim($this->basePath, '/') . '/';

        if (!str_starts_with($absolute, $base) || str_contains($relativePath, '..')) {
            return;
        }

        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }
}
