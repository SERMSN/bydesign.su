<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\CategoryRepository;
use App\Support\Auth;
use App\Support\Flash;
use App\Support\Slugger;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class CategoriesController extends AdminController
{
    public function __construct(
        Environment $twig,
        Auth $auth,
        private readonly CategoryRepository $categories,
        private readonly Slugger $slugger,
    ) {
        parent::__construct($twig, $auth);
    }

    public function index(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->admin($response, 'admin/categories.twig', [
            'page_title' => 'Категории',
            'categories' => $this->categories->allWithCounts(false),
        ]);
    }

    public function store(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $body = (array) $request->getParsedBody();
        $name = trim((string) ($body['name'] ?? ''));
        $slugInput = trim((string) ($body['slug'] ?? ''));
        $sortOrder = (int) ($body['sort_order'] ?? 0);

        if ($name === '') {
            Flash::set('error', 'Название категории обязательно.');
            return $this->redirect($response, '/admin/categories');
        }

        $slug = $this->slugger->slug($slugInput !== '' ? $slugInput : $name, 'category');

        if ($this->categories->slugExists($slug)) {
            Flash::set('error', 'Категория с таким slug уже существует.');
            return $this->redirect($response, '/admin/categories');
        }

        $this->categories->create($slug, $name, $sortOrder);
        Flash::set('success', 'Категория добавлена.');

        return $this->redirect($response, '/admin/categories');
    }

    public function update(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $id = (int) ($args['id'] ?? 0);
        $category = $this->categories->find($id);

        if ($category === null) {
            Flash::set('error', 'Категория не найдена.');
            return $this->redirect($response, '/admin/categories');
        }

        $body = (array) $request->getParsedBody();
        $name = trim((string) ($body['name'] ?? ''));
        $slugInput = trim((string) ($body['slug'] ?? ''));
        $sortOrder = (int) ($body['sort_order'] ?? 0);

        if ($name === '') {
            Flash::set('error', 'Название категории обязательно.');
            return $this->redirect($response, '/admin/categories');
        }

        $slug = $this->slugger->slug($slugInput !== '' ? $slugInput : $name, 'category');

        if ($this->categories->slugExists($slug, $id)) {
            Flash::set('error', 'Категория с таким slug уже существует.');
            return $this->redirect($response, '/admin/categories');
        }

        $this->categories->update($id, $slug, $name, $sortOrder);
        Flash::set('success', 'Категория обновлена.');

        return $this->redirect($response, '/admin/categories');
    }

    public function delete(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $id = (int) ($args['id'] ?? 0);
        $category = $this->categories->find($id);

        if ($category === null) {
            Flash::set('error', 'Категория не найдена.');
            return $this->redirect($response, '/admin/categories');
        }

        if ($this->categories->worksCount($id) > 0) {
            Flash::set('error', 'Нельзя удалить категорию, к которой привязаны работы.');
            return $this->redirect($response, '/admin/categories');
        }

        $this->categories->delete($id);
        Flash::set('success', 'Категория удалена.');

        return $this->redirect($response, '/admin/categories');
    }
}
