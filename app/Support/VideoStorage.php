<?php

declare(strict_types=1);

namespace App\Support;

use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;

final class VideoStorage
{
    public function __construct(
        private readonly string $basePath,
        private readonly string $ffmpeg = 'ffmpeg',
        private readonly string $ffprobe = 'ffprobe',
        private readonly int $maxBytes = 536_870_912,
    ) {
    }

    /**
     * @return array{path:string,poster:?string,duration:?int}
     */
    public function store(UploadedFileInterface $file): array
    {
        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Не удалось загрузить видео.');
        }

        $size = $file->getSize();

        if ($size !== null && $size > $this->maxBytes) {
            throw new RuntimeException('Видео больше 512 МБ.');
        }

        $tempPath = $file->getStream()->getMetadata('uri');

        if (!is_string($tempPath) || !is_file($tempPath)) {
            throw new RuntimeException('Не удалось получить временный файл видео.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tempPath);

        if (!in_array($mime, ['video/mp4', 'application/mp4'], true)) {
            throw new RuntimeException('Поддерживается только MP4 (H.264/AAC).');
        }

        $relative = 'videos/' . date('Y/m') . '/' . bin2hex(random_bytes(16)) . '.mp4';
        $absolute = $this->basePath . '/' . $relative;
        $directory = dirname($absolute);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Не удалось создать папку для видео.');
        }

        $file->moveTo($absolute);

        if (!is_file($absolute)) {
            throw new RuntimeException('Не удалось сохранить видео.');
        }

        $this->faststart($absolute);
        $poster = $this->makePoster($relative);
        $duration = $this->probeDuration($relative);

        return [
            'path' => $relative,
            'poster' => $poster,
            'duration' => $duration,
        ];
    }

    public function makePoster(string $videoRelativePath): ?string
    {
        $source = $this->basePath . '/' . ltrim($videoRelativePath, '/');

        if (!is_file($source)) {
            return null;
        }

        $relative = 'images/posters/' . date('Y/m') . '/' . bin2hex(random_bytes(16)) . '.jpg';
        $absolute = $this->basePath . '/' . $relative;
        $directory = dirname($absolute);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            return null;
        }

        $command = sprintf(
            '%s -y -loglevel error -ss 0.5 -i %s -frames:v 1 -vf %s -q:v 3 %s 2>&1',
            escapeshellcmd($this->ffmpeg),
            escapeshellarg($source),
            escapeshellarg('scale=1280:-2'),
            escapeshellarg($absolute)
        );

        exec($command, $output, $code);

        if ($code !== 0 || !is_file($absolute)) {
            @unlink($absolute);

            return null;
        }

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

    private function faststart(string $absolutePath): void
    {
        $temporary = $absolutePath . '.fast.mp4';
        $command = sprintf(
            '%s -y -loglevel error -i %s -c copy -movflags +faststart %s 2>&1',
            escapeshellcmd($this->ffmpeg),
            escapeshellarg($absolutePath),
            escapeshellarg($temporary)
        );

        exec($command, $output, $code);

        if ($code === 0 && is_file($temporary)) {
            @rename($temporary, $absolutePath);
        } else {
            @unlink($temporary);
        }
    }

    private function probeDuration(string $relativePath): ?int
    {
        $source = $this->basePath . '/' . ltrim($relativePath, '/');
        $command = sprintf(
            '%s -v error -show_entries format=duration -of default=nw=1:nk=1 %s 2>/dev/null',
            escapeshellcmd($this->ffprobe),
            escapeshellarg($source)
        );

        exec($command, $output, $code);

        if ($code !== 0 || !isset($output[0]) || !is_numeric($output[0])) {
            return null;
        }

        return max(1, (int) round((float) $output[0]));
    }
}
