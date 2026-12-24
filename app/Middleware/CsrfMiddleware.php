<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Support\Csrf;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly ResponseFactoryInterface $responseFactory)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($request->getMethod() === 'POST') {
            $body = (array) ($request->getParsedBody() ?? []);
            $token = isset($body['_csrf']) && is_string($body['_csrf'])
                ? $body['_csrf']
                : $request->getHeaderLine('X-CSRF-Token');

            if (!Csrf::validate($token)) {
                $response = $this->responseFactory->createResponse(403);
                $response->getBody()->write('CSRF token mismatch. Обновите страницу и попробуйте снова.');

                return $response
                    ->withHeader('Content-Type', 'text/plain; charset=utf-8')
                    ->withHeader('Cache-Control', 'no-store');
            }
        }

        return $handler->handle($request);
    }
}
