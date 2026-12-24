<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\WorkRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class WorkApiController
{
    public function __construct(
        private readonly WorkRepository $works,
        private readonly array $app,
    ) {
    }

    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args,
    ): ResponseInterface {
        $slug = isset($args['slug']) ? (string) $args['slug'] : '';
        $work = $this->works->findPublishedBySlug($slug);

        if ($work === null) {
            return $this->json($response, [
                'error' => 'not_found',
                'message' => 'Работа не найдена',
            ], 404);
        }

        $baseUrl = rtrim((string) $this->app['url'], '/');
        $absolute = static function (?string $path) use ($baseUrl): ?string {
            if ($path === null || trim($path) === '') {
                return null;
            }

            if (preg_match('~^https?://~i', $path) === 1) {
                return $path;
            }

            return $baseUrl . media_url($path);
        };

        $video = ['type' => $work['video_type']];

        if ($work['video_type'] === 'file' && $work['video_path'] !== null) {
            $video['url'] = $absolute($work['video_path']);
        }

        if ($work['video_type'] === 'url' && $work['video_url'] !== null) {
            $video['url'] = $work['video_url'];
        }

        if ($work['video_poster'] !== null) {
            $video['poster'] = $absolute($work['video_poster']);
        }

        $images = array_map(static fn (array $image): array => [
            'id' => $image['id'],
            'url' => $absolute($image['path']),
            'alt' => $image['alt'],
        ], $work['images']);

        $payload = [
            'id' => $work['id'],
            'slug' => $work['slug'],
            'title' => $work['title'],
            'short_description' => $work['short_description'],
            'description' => $work['description'],
            'paragraphs' => $work['paragraphs'],
            'rating' => $work['rating'],
            'rating_formatted' => $work['rating_formatted'],
            'year' => $work['project_year'],
            'role' => $work['role'],
            'client' => $work['client'],
            'tools' => $work['tools'],
            'categories' => $work['categories'],
            'cover' => $absolute($work['cover_image']),
            'cover_theme' => $work['cover_theme'],
            'images' => $images,
            'video' => $video,
            'url' => $baseUrl . '/work/' . $work['slug'],
        ];

        $response->getBody()->write((string) json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withHeader('Cache-Control', 'public, max-age=60');
    }

    /**
     * @param array<string,mixed> $payload
     */
    private function json(ResponseInterface $response, array $payload, int $status): ResponseInterface
    {
        $response->getBody()->write((string) json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ));

        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withHeader('Cache-Control', 'no-store');
    }
}
