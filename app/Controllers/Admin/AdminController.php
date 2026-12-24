<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Support\Auth;
use App\Support\Flash;
use Psr\Http\Message\ResponseInterface;
use Twig\Environment;

abstract class AdminController extends Controller
{
    public function __construct(
        Environment $twig,
        protected readonly Auth $auth,
    ) {
        parent::__construct($twig);
    }

    /**
     * @param array<string,mixed> $data
     */
    protected function admin(ResponseInterface $response, string $template, array $data = []): ResponseInterface
    {
        $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/admin', PHP_URL_PATH) ?: '/admin';

        $response->getBody()->write($this->twig->render($template, array_merge([
            'admin_user' => $this->auth->user(),
            'flash' => Flash::pull(),
            'current_path' => $currentPath,
        ], $data)));

        return $response
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withHeader('Cache-Control', 'no-store, private')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    protected function redirect(ResponseInterface $response, string $url): ResponseInterface
    {
        return $response->withStatus(302)->withHeader('Location', $url);
    }
}
