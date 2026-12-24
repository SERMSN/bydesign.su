<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\CategoryRepository;
use App\Repositories\ProfileRepository;
use App\Repositories\WorkRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class HomeController extends Controller
{
    public function __construct(
        Environment $twig,
        private readonly CategoryRepository $categories,
        private readonly WorkRepository $works,
        private readonly ProfileRepository $profiles,
    ) {
        parent::__construct($twig);
    }

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $query = $request->getQueryParams();
        $requestedCategory = isset($query['category']) && is_string($query['category'])
            ? trim($query['category'])
            : null;

        $categories = $this->categories->allWithCounts();
        $validSlugs = array_column($categories, 'slug');
        $activeCategory = $requestedCategory !== null && in_array($requestedCategory, $validSlugs, true)
            ? $requestedCategory
            : null;

        // All published works are rendered once. With JS we filter instantly,
        // without JS the category link is handled by the server.
        $works = $this->works->published(null, 100);
        $profile = $this->profiles->get();

        $visibleWorks = $activeCategory === null
            ? $works
            : array_values(array_filter(
                $works,
                static fn (array $work): bool => in_array($activeCategory, $work['category_slugs'], true)
            ));

        return $this->render($response, 'home.twig', [
            'meta' => [
                'title' => 'bydesign — UX/UI, AI-дизайн и видеоролики',
                'description' => 'Портфолио by.design: интерфейсы, AI-визуал и видео. Проектирую цифровые продукты от идеи до запуска.',
                'canonical' => $activeCategory === null ? '/' : '/?category=' . rawurlencode($activeCategory),
            ],
            'profile' => $profile,
            'categories' => $categories,
            'active_category' => $activeCategory,
            'works' => $works,
            'visible_count' => count($visibleWorks),
            'total_works' => count($works),
        ]);
    }
}
