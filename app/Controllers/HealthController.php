<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\Database;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

final class HealthController
{
    public function __construct(
        private readonly Database $database,
        private readonly array $app,
    ) {
    }

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $database = 'ok';

        try {
            $this->database->pdo()->query('SELECT 1')->fetchColumn();
        } catch (Throwable $exception) {
            $database = 'error';
            error_log('Health check failed: ' . $exception->getMessage());
        }

        $payload = [
            'status' => $database === 'ok' ? 'ok' : 'degraded',
            'app' => $this->app['name'],
            'version' => $this->app['version'],
            'database' => $database,
            'time' => date(DATE_ATOM),
        ];

        $response->getBody()->write((string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $response
            ->withStatus($database === 'ok' ? 200 : 503)
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withHeader('Cache-Control', 'no-store');
    }
}
