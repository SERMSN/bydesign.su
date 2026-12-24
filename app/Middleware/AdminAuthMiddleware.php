<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Support\Auth;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class AdminAuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly Auth $auth,
        private readonly ResponseFactoryInterface $responseFactory,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($this->auth->check()) {
            return $handler->handle($request);
        }

        $next = $request->getUri()->getPath();

        if ($request->getUri()->getQuery() !== '') {
            $next .= '?' . $request->getUri()->getQuery();
        }

        return $this->responseFactory
            ->createResponse(302)
            ->withHeader('Location', '/admin/login?next=' . rawurlencode($next));
    }
}
