<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface;
use Twig\Environment;

abstract class Controller
{
    public function __construct(protected readonly Environment $twig)
    {
    }

    /**
     * @param array<string,mixed> $data
     */
    protected function render(ResponseInterface $response, string $template, array $data = []): ResponseInterface
    {
        $response->getBody()->write($this->twig->render($template, $data));

        return $response->withHeader('Content-Type', 'text/html; charset=utf-8');
    }
}
