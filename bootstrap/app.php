<?php

declare(strict_types=1);

use App\Controllers\Admin\AuthController as AdminAuthController;
use App\Controllers\Admin\CategoriesController as AdminCategoriesController;
use App\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Controllers\Admin\ProfileController as AdminProfileController;
use App\Controllers\Admin\WorksController as AdminWorksController;
use App\Controllers\HealthController;
use App\Controllers\HomeController;
use App\Controllers\WorkApiController;
use App\Controllers\WorkController;
use App\Middleware\CsrfMiddleware;
use App\Repositories\AdminWorkRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\ProfileRepository;
use App\Repositories\WorkRepository;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Database;
use App\Support\ImageStorage;
use App\Support\Slugger;
use App\Support\TwigFactory;
use App\Support\VideoStorage;
use Dotenv\Dotenv;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpException;
use Slim\Factory\AppFactory;
use Twig\TwigFunction;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

if (is_file($root . '/.env')) {
    Dotenv::createImmutable($root)->safeLoad();
}

$settings = require $root . '/config/settings.php';
date_default_timezone_set($settings['app']['timezone']);

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || str_starts_with((string) $settings['app']['url'], 'https://');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('bydesign_session');
    session_start();
}

$database = new Database($settings['db']);
$twig = TwigFactory::create($settings);

$twig->addFunction(new TwigFunction('csrf_token', static fn (): string => Csrf::token()));
$twig->addFunction(new TwigFunction('plural', static fn (int $n, string $one, string $few, string $many): string => plural_ru($n, $one, $few, $many)));

$auth = new Auth($database);
$slugger = new Slugger();
$images = new ImageStorage($settings['uploads']['media_path']);
$videos = new VideoStorage($settings['uploads']['media_path']);

$categoryRepository = new CategoryRepository($database);
$workRepository = new WorkRepository($database);
$profileRepository = new ProfileRepository($database);
$adminWorkRepository = new AdminWorkRepository($database);

$app = AppFactory::create();
$app->addRoutingMiddleware();
$app->add(new CsrfMiddleware($app->getResponseFactory()));
$app->addBodyParsingMiddleware();

$errorMiddleware = $app->addErrorMiddleware(
    $settings['app']['debug'],
    true,
    true
);

$errorMiddleware->setDefaultErrorHandler(
    static function (ServerRequestInterface $request, Throwable $exception) use ($app, $twig, $settings, $profileRepository): ResponseInterface {
        $status = $exception instanceof HttpException ? $exception->getCode() : 500;

        if ($exception instanceof PDOException) {
            $status = 503;
        }

        if ($status < 400 || $status > 599) {
            $status = 500;
        }

        if ($status >= 500) {
            error_log(sprintf(
                '[bydesign] %s: %s in %s:%d',
                $exception::class,
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine()
            ));
        }

        $profile = [];

        try {
            $profile = $profileRepository->get();
        } catch (Throwable) {
            // The error page must survive a database outage.
        }

        $response = $app->getResponseFactory()->createResponse($status);
        $response->getBody()->write($twig->render('errors/error.twig', [
            'meta' => [
                'title' => $status === 404 ? '404 — страница не найдена' : 'Ошибка — bydesign',
                'description' => '',
                'canonical' => '',
            ],
            'profile' => $profile,
            'status' => $status,
            'debug' => $settings['app']['debug'],
            'message' => $settings['app']['debug'] ? $exception->getMessage() : '',
        ]));

        return $response
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withHeader('Cache-Control', 'no-store');
    }
);

$homeController = new HomeController($twig, $categoryRepository, $workRepository, $profileRepository);
$workController = new WorkController($twig, $workRepository, $profileRepository);
$healthController = new HealthController($database, $settings['app']);
$workApiController = new WorkApiController($workRepository, $settings['app']);

$adminAuthController = new AdminAuthController($twig, $auth);
$adminDashboardController = new AdminDashboardController($twig, $auth, $adminWorkRepository, $categoryRepository);
$adminWorksController = new AdminWorksController(
    $twig,
    $auth,
    $adminWorkRepository,
    $categoryRepository,
    $images,
    $videos,
    $slugger
);
$adminCategoriesController = new AdminCategoriesController($twig, $auth, $categoryRepository, $slugger);
$adminProfileController = new AdminProfileController($twig, $auth, $profileRepository, $images);

require $root . '/routes/web.php';

return $app;
