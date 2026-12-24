<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Support\Auth;
use App\Support\Flash;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class AuthController extends AdminController
{
    public function __construct(Environment $twig, Auth $auth)
    {
        parent::__construct($twig, $auth);
    }

    public function showLogin(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        if ($this->auth->check()) {
            return $this->redirect($response, '/admin');
        }

        $next = (string) ($request->getQueryParams()['next'] ?? '');

        $response->getBody()->write($this->twig->render('admin/login.twig', [
            'next' => $this->safeNext($next),
            'flash' => Flash::pull(),
        ]));

        return $response
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withHeader('Cache-Control', 'no-store, private')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function login(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $body = (array) $request->getParsedBody();
        $email = trim((string) ($body['email'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        $next = $this->safeNext((string) ($body['next'] ?? ''));
        $ip = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? '0.0.0.0');

        if ($email === '' || $password === '') {
            Flash::set('error', 'Введите email и пароль.');
            return $this->redirect($response, '/admin/login' . ($next !== '' ? '?next=' . rawurlencode($next) : ''));
        }

        if ($this->auth->tooManyAttempts($email, $ip)) {
            Flash::set('error', 'Слишком много попыток. Попробуйте снова через 15 минут.');
            return $this->redirect($response, '/admin/login');
        }

        if (!$this->auth->attempt($email, $password)) {
            $this->auth->recordAttempt($email, $ip, false);
            Flash::set('error', 'Неверный email или пароль.');
            return $this->redirect($response, '/admin/login' . ($next !== '' ? '?next=' . rawurlencode($next) : ''));
        }

        $this->auth->recordAttempt($email, $ip, true);
        Flash::set('success', 'Добро пожаловать в админку.');

        return $this->redirect($response, $next !== '' ? $next : '/admin');
    }

    public function logout(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $this->auth->logout();
        Flash::set('success', 'Вы вышли из админки.');

        return $this->redirect($response, '/admin/login');
    }

    private function safeNext(string $next): string
    {
        if ($next === '' || !str_starts_with($next, '/admin') || str_starts_with($next, '//') || str_contains($next, "\n")) {
            return '';
        }

        return $next;
    }
}
