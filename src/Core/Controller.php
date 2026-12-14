<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\CsrfException;
use App\Exceptions\NoActiveUserException;
use App\Models\User;
use App\Repositories\UserRepository;

/**
 * Induk semua controller. Menyediakan helper render, redirect, CSRF,
 * dan akses ke profil pengguna yang sedang aktif.
 */
abstract class Controller
{
    private ?User $activeUser = null;

    public function __construct(
        protected Request $request,
        protected Session $session,
        protected View $view,
        protected Container $container
    ) {
    }

    protected function render(string $template, array $data = [], int $status = 200): Response
    {
        return Response::html($this->view->render($template, $data), $status);
    }

    protected function redirect(string $route = 'dashboard', array $params = []): Response
    {
        return Response::redirect(Url::to($route, $params));
    }

    protected function redirectWith(string $type, string $message, string $route = 'dashboard', array $params = []): Response
    {
        $this->session->flash($type, $message);
        return $this->redirect($route, $params);
    }

    /** Semua request POST wajib membawa token CSRF yang valid. */
    protected function verifyCsrf(): void
    {
        if (!$this->session->isValidCsrf($this->request->input('_token'))) {
            throw new CsrfException();
        }
    }

    /** Profil aktif; jika belum dipilih, otomatis memakai profil pertama. */
    protected function activeUser(): ?User
    {
        if ($this->activeUser !== null) {
            return $this->activeUser;
        }
        /** @var UserRepository $users */
        $users = $this->container->get(UserRepository::class);

        $id = $this->session->activeUserId();
        $user = $id !== null ? $users->find($id) : null;
        if ($user === null) {
            $user = $users->first();
            $this->session->setActiveUserId($user?->getId());
        }
        return $this->activeUser = $user;
    }

    /** Sama seperti activeUser(), tetapi wajib ada (BR-05: record selalu milik satu user). */
    protected function requireUser(): User
    {
        return $this->activeUser() ?? throw new NoActiveUserException();
    }
}
