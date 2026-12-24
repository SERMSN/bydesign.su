<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\AdminWorkRepository;
use App\Repositories\CategoryRepository;
use App\Support\Auth;
use App\Support\Flash;
use App\Support\ImageStorage;
use App\Support\Slugger;
use App\Support\VideoStorage;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;
use Slim\Exception\HttpNotFoundException;
use Twig\Environment;

final class WorksController extends AdminController
{
    public function __construct(
        Environment $twig,
        Auth $auth,
        private readonly AdminWorkRepository $works,
        private readonly CategoryRepository $categories,
        private readonly ImageStorage $images,
        private readonly VideoStorage $videos,
        private readonly Slugger $slugger,
    ) {
        parent::__construct($twig, $auth);
    }

    public function index(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $query = $request->getQueryParams();
        $search = isset($query['q']) && is_string($query['q']) ? trim($query['q']) : '';

        return $this->admin($response, 'admin/works/index.twig', [
            'page_title' => 'Работы',
            'works' => $this->works->all($search),
            'search' => $search,
            'stats' => $this->works->stats(),
        ]);
    }

    public function create(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->renderForm($response, $this->blankWork(), $this->categories->allWithCounts(false), false);
    }

    public function edit(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $work = $this->works->find((int) ($args['id'] ?? 0));

        if ($work === null) {
            throw new HttpNotFoundException($request, 'Работа не найдена');
        }

        return $this->renderForm($response, $work, $this->categories->allWithCounts(false), true);
    }

    public function store(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->persist($request, $response, null);
    }

    public function update(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $id = (int) ($args['id'] ?? 0);
        $work = $this->works->find($id);

        if ($work === null) {
            throw new HttpNotFoundException($request, 'Работа не найдена');
        }

        return $this->persist($request, $response, $id);
    }

    public function delete(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $work = $this->works->find((int) ($args['id'] ?? 0));

        if ($work !== null) {
            $this->deleteWorkFiles($work);
            $this->works->delete($work['id']);
            Flash::set('success', 'Работа удалена.');
        }

        return $this->redirect($response, '/admin/works');
    }

    public function deleteImage(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $workId = (int) ($args['id'] ?? 0);
        $imageId = (int) ($args['imageId'] ?? 0);
        $path = $this->works->deleteImage($workId, $imageId);

        if ($path !== null) {
            $this->images->delete($path);
            Flash::set('success', 'Изображение удалено.');
        }

        return $this->redirect($response, '/admin/works/' . $workId . '/edit');
    }

    private function persist(ServerRequestInterface $request, ResponseInterface $response, ?int $id): ResponseInterface
    {
        set_time_limit(600);

        $existing = $id !== null ? $this->works->find($id) : null;

        if ($id !== null && $existing === null) {
            throw new HttpNotFoundException($request, 'Работа не найдена');
        }

        $body = (array) $request->getParsedBody();
        $files = $request->getUploadedFiles();
        $validCategoryIds = array_map(
            static fn (array $category): int => (int) $category['id'],
            $this->categories->allWithCounts(false)
        );
        $categoryIds = array_values(array_intersect(
            array_map('intval', (array) ($body['category_ids'] ?? [])),
            $validCategoryIds
        ));

        $errors = $this->validate($body, $categoryIds, $existing, $files);

        if ($errors !== []) {
            $response = $response->withStatus(422);

            return $this->renderForm(
                $response,
                $this->formData($body, $existing, $categoryIds),
                $this->categories->allWithCounts(false),
                $existing !== null,
                $errors
            );
        }

        $newFiles = [];
        $oldCover = $existing['cover_image'] ?? null;
        $oldVideoPath = $existing['video_path'] ?? null;
        $oldVideoPoster = $existing['video_poster'] ?? null;

        try {
            $title = trim((string) ($body['title'] ?? ''));
            $requestedSlug = trim((string) ($body['slug'] ?? ''));
            $slug = $this->uniqueSlug($requestedSlug !== '' ? $requestedSlug : $title, $id);

            $cover = $existing['cover_image'] ?? null;

            if (!empty($body['remove_cover'])) {
                $cover = null;
            }

            $coverFile = $this->uploadedFile($files['cover'] ?? null);

            if ($coverFile !== null) {
                $cover = $this->images->store($coverFile, 'images/covers', 2000, 2000);
                $newFiles[] = $cover;
            }

            $videoType = (string) ($body['video_type'] ?? 'none');
            $videoPath = $existing['video_path'] ?? null;
            $videoUrl = $existing['video_url'] ?? null;
            $videoPoster = $existing['video_poster'] ?? null;
            $videoDuration = $existing['video_duration'] ?? null;

            if ($videoType === 'none') {
                $videoPath = null;
                $videoUrl = null;
                $videoPoster = null;
                $videoDuration = null;
            } elseif ($videoType === 'url') {
                $videoPath = null;
                $videoUrl = trim((string) ($body['video_url'] ?? ''));
                $videoDuration = null;
            } else {
                $videoUrl = null;
                $videoFile = $this->uploadedFile($files['video'] ?? null);

                if ($videoFile !== null) {
                    $storedVideo = $this->videos->store($videoFile);
                    $videoPath = $storedVideo['path'];
                    $videoPoster = $storedVideo['poster'];
                    $videoDuration = $storedVideo['duration'];
                    $newFiles[] = $videoPath;

                    if ($videoPoster !== null) {
                        $newFiles[] = $videoPoster;
                    }
                }
            }

            $posterFile = $this->uploadedFile($files['video_poster'] ?? null);
            $generatedPoster = $videoPoster;

            if ($posterFile !== null) {
                $videoPoster = $this->images->store($posterFile, 'images/posters', 1600, 1600);

                if ($generatedPoster !== null && $generatedPoster !== $videoPoster) {
                    $this->images->delete($generatedPoster);
                    $newFiles = array_values(array_filter(
                        $newFiles,
                        static fn (string $path): bool => $path !== $generatedPoster
                    ));
                }

                $newFiles[] = $videoPoster;
            }

            $newGallery = [];

            foreach ($this->uploadedFiles($files['gallery'] ?? []) as $galleryFile) {
                $path = $this->images->store($galleryFile, 'images/gallery', 1600, 1600);
                $newGallery[] = ['path' => $path, 'alt' => $title];
                $newFiles[] = $path;
            }

            $data = [
                'slug' => $slug,
                'title' => $title,
                'short_description' => trim((string) ($body['short_description'] ?? '')),
                'description' => trim((string) ($body['description'] ?? '')),
                'cover_image' => $cover,
                'rating' => number_format((float) ($body['rating'] ?? 5), 1, '.', ''),
                'project_year' => (int) ($body['project_year'] ?? date('Y')),
                'role' => trim((string) ($body['role'] ?? '')),
                'client' => trim((string) ($body['client'] ?? '')),
                'tools' => trim((string) ($body['tools'] ?? '')),
                'status' => (string) ($body['status'] ?? 'draft'),
                'is_featured' => !empty($body['is_featured']) ? 1 : 0,
                'sort_order' => (int) ($body['sort_order'] ?? 0),
                'video_type' => $videoType,
                'video_path' => $videoPath,
                'video_url' => $videoUrl,
                'video_poster' => $videoPoster,
                'video_duration' => $videoDuration,
            ];

            $savedId = $this->works->save($data, $categoryIds, $id);

            $sort = $this->works->nextImageSort($savedId);

            foreach ($newGallery as $image) {
                $this->works->addImage($savedId, $image['path'], $image['alt'], $sort);
                $sort += 10;
            }

            if ($oldCover !== null && $oldCover !== $cover) {
                $this->images->delete($oldCover);
            }

            if ($oldVideoPath !== null && $oldVideoPath !== $videoPath) {
                $this->videos->delete($oldVideoPath);
            }

            if ($oldVideoPoster !== null && $oldVideoPoster !== $videoPoster) {
                $this->images->delete($oldVideoPoster);
            }

            Flash::set('success', $id === null ? 'Работа создана.' : 'Работа обновлена.');

            return $this->redirect($response, '/admin/works/' . $savedId . '/edit');
        } catch (\Throwable $exception) {
            foreach ($newFiles as $newFile) {
                $this->images->delete($newFile);
                $this->videos->delete($newFile);
            }

            $response = $response->withStatus(422);

            return $this->renderForm(
                $response,
                $this->formData($body, $existing, $categoryIds),
                $this->categories->allWithCounts(false),
                $existing !== null,
                [$exception->getMessage()]
            );
        }
    }

    /**
     * @param array<string,mixed> $body
     * @param array<int,int> $categoryIds
     * @param array<string,mixed>|null $existing
     * @param array<string,mixed> $files
     * @return array<int,string>
     */
    private function validate(array $body, array $categoryIds, ?array $existing, array $files): array
    {
        $errors = [];
        $title = trim((string) ($body['title'] ?? ''));
        $short = trim((string) ($body['short_description'] ?? ''));
        $description = trim((string) ($body['description'] ?? ''));
        $rating = (float) ($body['rating'] ?? 0);
        $year = (int) ($body['project_year'] ?? 0);
        $status = (string) ($body['status'] ?? 'draft');
        $videoType = (string) ($body['video_type'] ?? 'none');

        if ($title === '') {
            $errors[] = 'Название работы обязательно.';
        } elseif (mb_strlen($title) > 200) {
            $errors[] = 'Название не должно быть длиннее 200 символов.';
        }

        if ($description === '') {
            $errors[] = 'Полное описание обязательно.';
        }

        if (mb_strlen($short) > 255) {
            $errors[] = 'Краткое описание не должно быть длиннее 255 символов.';
        }

        if ($categoryIds === []) {
            $errors[] = 'Выберите хотя бы одну категорию.';
        }

        if ($rating < 1 || $rating > 5) {
            $errors[] = 'Рейтинг должен быть от 1 до 5.';
        }

        if ($year < 2000 || $year > 2100) {
            $errors[] = 'Год должен быть в диапазоне 2000–2100.';
        }

        if (!in_array($status, ['draft', 'published'], true)) {
            $errors[] = 'Некорректный статус.';
        }

        if (!in_array($videoType, ['none', 'file', 'url'], true)) {
            $errors[] = 'Некорректный тип видео.';
        }

        if ($videoType === 'file') {
            $videoFile = $this->uploadedFile($files['video'] ?? null);

            if ($videoFile === null && ($existing['video_path'] ?? null) === null) {
                $errors[] = 'Загрузите MP4 или выберите внешний URL.';
            }
        }

        if ($videoType === 'url') {
            $url = trim((string) ($body['video_url'] ?? ''));

            if (filter_var($url, FILTER_VALIDATE_URL) === false || !preg_match('~^https?://~i', $url)) {
                $errors[] = 'Укажите корректный http(s)-URL на MP4.';
            }
        }

        foreach ($this->uploadedFiles($files['gallery'] ?? []) as $galleryFile) {
            if ($galleryFile->getError() !== UPLOAD_ERR_OK) {
                $errors[] = 'Не удалось загрузить одно из изображений галереи.';
                break;
            }
        }

        return $errors;
    }

    /**
     * @param array<string,mixed> $body
     * @param array<string,mixed>|null $existing
     * @param array<int,int> $categoryIds
     * @return array<string,mixed>
     */
    private function formData(array $body, ?array $existing, array $categoryIds): array
    {
        return [
            'id' => $existing['id'] ?? null,
            'slug' => trim((string) ($body['slug'] ?? $existing['slug'] ?? '')),
            'title' => trim((string) ($body['title'] ?? $existing['title'] ?? '')),
            'short_description' => trim((string) ($body['short_description'] ?? $existing['short_description'] ?? '')),
            'description' => trim((string) ($body['description'] ?? $existing['description'] ?? '')),
            'cover_image' => $existing['cover_image'] ?? null,
            'rating' => (string) ($body['rating'] ?? $existing['rating'] ?? '5.0'),
            'project_year' => (int) ($body['project_year'] ?? $existing['project_year'] ?? date('Y')),
            'role' => trim((string) ($body['role'] ?? $existing['role'] ?? '')),
            'client' => trim((string) ($body['client'] ?? $existing['client'] ?? '')),
            'tools' => trim((string) ($body['tools'] ?? $existing['tools'] ?? '')),
            'status' => (string) ($body['status'] ?? $existing['status'] ?? 'draft'),
            'is_featured' => !empty($body['is_featured']),
            'sort_order' => (int) ($body['sort_order'] ?? $existing['sort_order'] ?? 0),
            'video_type' => (string) ($body['video_type'] ?? $existing['video_type'] ?? 'none'),
            'video_url' => trim((string) ($body['video_url'] ?? $existing['video_url'] ?? '')),
            'video_path' => $existing['video_path'] ?? null,
            'video_poster' => $existing['video_poster'] ?? null,
            'video_duration' => $existing['video_duration'] ?? null,
            'category_ids' => $categoryIds,
            'images' => $existing['images'] ?? [],
        ];
    }

    /**
     * @param array<int,array<string,mixed>> $categories
     * @param array<int,string> $errors
     */
    private function renderForm(
        ResponseInterface $response,
        array $work,
        array $categories,
        bool $isEdit,
        array $errors = []
    ): ResponseInterface {
        return $this->admin($response, 'admin/works/form.twig', [
            'page_title' => $isEdit ? 'Редактировать работу' : 'Новая работа',
            'work' => $work,
            'categories' => $categories,
            'is_edit' => $isEdit,
            'errors' => $errors,
        ]);
    }

    /**
     * @return array<string,mixed>
     */
    private function blankWork(): array
    {
        return [
            'id' => null,
            'slug' => '',
            'title' => '',
            'short_description' => '',
            'description' => '',
            'cover_image' => null,
            'rating' => '5.0',
            'project_year' => (int) date('Y'),
            'role' => '',
            'client' => '',
            'tools' => '',
            'status' => 'draft',
            'is_featured' => false,
            'sort_order' => 0,
            'video_type' => 'none',
            'video_url' => '',
            'video_path' => null,
            'video_poster' => null,
            'video_duration' => null,
            'category_ids' => [],
            'images' => [],
        ];
    }

    private function uploadedFile(mixed $file): ?UploadedFileInterface
    {
        if (!$file instanceof UploadedFileInterface || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $file;
    }

    /**
     * @return array<int,UploadedFileInterface>
     */
    private function uploadedFiles(mixed $files): array
    {
        if ($files instanceof UploadedFileInterface) {
            return $files->getError() === UPLOAD_ERR_NO_FILE ? [] : [$files];
        }

        if (!is_array($files)) {
            return [];
        }

        $result = [];

        foreach ($files as $file) {
            if ($file instanceof UploadedFileInterface && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                $result[] = $file;
            }
        }

        return $result;
    }

    private function uniqueSlug(string $base, ?int $exceptId): string
    {
        $base = $this->slugger->slug($base, 'work');
        $candidate = $base;
        $counter = 2;

        while ($this->works->slugExists($candidate, $exceptId)) {
            $candidate = $base . '-' . $counter;
            $counter++;
        }

        return $candidate;
    }

    /**
     * @param array<string,mixed> $work
     */
    private function deleteWorkFiles(array $work): void
    {
        if (($work['cover_image'] ?? null) !== null) {
            $this->images->delete($work['cover_image']);
        }

        foreach ($work['images'] ?? [] as $image) {
            $this->images->delete($image['path'] ?? null);
        }

        if (($work['video_path'] ?? null) !== null) {
            $this->videos->delete($work['video_path']);
        }

        if (($work['video_poster'] ?? null) !== null) {
            $this->images->delete($work['video_poster']);
        }
    }
}
