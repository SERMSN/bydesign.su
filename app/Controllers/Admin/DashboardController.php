<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\AdminWorkRepository;
use App\Repositories\CategoryRepository;
use App\Support\Auth;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class DashboardController extends AdminController
{
    public function __construct(
        Environment $twig,
        Auth $auth,
        private readonly AdminWorkRepository $works,
        private readonly CategoryRepository $categories,
    ) {
        parent::__construct($twig, $auth);
    }

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->admin($response, 'admin/dashboard.twig', [
            'page_title' => 'Дашборд',
            'stats' => $this->works->stats(),
            'recent' => $this->works->recent(5),
            'categories' => $this->categories->allWithCounts(false),
        ]);
    }
}
