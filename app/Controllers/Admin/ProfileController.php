<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\ProfileRepository;
use App\Support\Auth;
use App\Support\Flash;
use App\Support\ImageStorage;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

final class ProfileController extends AdminController
{
    public function __construct(
        Environment $twig,
        Auth $auth,
        private readonly ProfileRepository $profile,
        private readonly ImageStorage $images,
    ) {
        parent::__construct($twig, $auth);
    }

    public function edit(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->admin($response, 'admin/profile.twig', [
            'page_title' => 'Профиль',
            'profile' => $this->profile->get(),
        ]);
    }

    public function update(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $body = (array) $request->getParsedBody();
        $profile = $this->profile->get();

        $email = trim((string) ($body['email'] ?? ''));
        $name = trim((string) ($body['name'] ?? ''));

        if ($name === '') {
            Flash::set('error', 'Имя обязательно.');
            return $this->redirect($response, '/admin/profile');
        }

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Flash::set('error', 'Некорректный email.');
            return $this->redirect($response, '/admin/profile');
        }

        $avatar = $profile['avatar'] !== '' ? $profile['avatar'] : null;
        $oldAvatar = $avatar;
        $newFiles = [];

        try {
            $files = $request->getUploadedFiles();
            $file = $files['avatar'] ?? null;

            if ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                $avatar = $this->images->store($file, 'images/avatars', 800, 800);
                $newFiles[] = $avatar;
            }

            if (!empty($body['remove_avatar'])) {
                if ($avatar !== null && $avatar !== $oldAvatar) {
                    $this->images->delete($avatar);
                    $newFiles = array_values(array_filter($newFiles, static fn (string $path): bool => $path !== $avatar));
                }

                $avatar = null;
            }

            $this->profile->update([
                'name' => $name,
                'role' => trim((string) ($body['role'] ?? '')),
                'bio' => trim((string) ($body['bio'] ?? '')),
                'avatar' => $avatar,
                'email' => $email,
                'telegram' => ltrim(trim((string) ($body['telegram'] ?? '')), '@'),
                'behance' => trim((string) ($body['behance'] ?? '')),
                'location' => trim((string) ($body['location'] ?? '')),
                'availability' => trim((string) ($body['availability'] ?? '')),
            ]);

            if ($oldAvatar !== null && $oldAvatar !== $avatar) {
                $this->images->delete($oldAvatar);
            }

            Flash::set('success', 'Профиль обновлён.');
        } catch (\Throwable $exception) {
            foreach ($newFiles as $newFile) {
                $this->images->delete($newFile);
            }

            Flash::set('error', $exception->getMessage());
        }

        return $this->redirect($response, '/admin/profile');
    }
}
