<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ProfileRepository;
use App\Repositories\WorkRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpNotFoundException;
use Twig\Environment;

final class WorkController extends Controller
{
    public function __construct(
        Environment $twig,
        private readonly WorkRepository $works,
        private readonly ProfileRepository $profiles,
    ) {
        parent::__construct($twig);
    }

    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args,
    ): ResponseInterface {
        $slug = isset($args['slug']) ? (string) $args['slug'] : '';
        $work = $this->works->findPublishedBySlug($slug);

        if ($work === null) {
            throw new HttpNotFoundException($request, 'Работа не найдена');
        }

        return $this->render($response, 'work.twig', [
            'meta' => [
                'title' => $work['title'] . ' — bydesign',
                'description' => $work['short_description'],
                'canonical' => '/work/' . $work['slug'],
            ],
            'profile' => $this->profiles->get(),
            'work' => $work,
        ]);
    }
}
