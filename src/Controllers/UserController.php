<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\UserService;

/**
 * CRUD profil pengguna (data pribadi: gender, tanggal lahir, tinggi, berat)
 * dan pengalih profil aktif.
 */
final class UserController extends Controller
{
    public function index(): Response
    {
        return $this->render('users/index', [
            'pageTitle' => 'Profil Pengguna',
            'activeNav' => 'users',
            'users' => $this->container->get(UserRepository::class)->all(),
            'active' => $this->activeUser(),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null, [], []);
    }

    public function store(): Response
    {
        $this->verifyCsrf();
        try {
            $user = $this->service()->create($this->request->all());
        } catch (ValidationException $e) {
            return $this->form(null, $this->request->all(), $e->getErrors(), 422);
        }
        $this->session->setActiveUserId($user->getId());
        return $this->redirectWith('success', 'Profil ' . $user->getFullName() . ' dibuat dan sekarang aktif.');
    }

    public function edit(): Response
    {
        $user = $this->service()->get($this->requireId());
        return $this->form($user, $user->toArray(), []);
    }

    public function update(): Response
    {
        $this->verifyCsrf();
        $id = $this->requireId();
        $existing = $this->service()->get($id);
        try {
            $user = $this->service()->update($id, $this->request->all());
        } catch (ValidationException $e) {
            return $this->form($existing, $this->request->all(), $e->getErrors(), 422);
        }
        return $this->redirectWith('success', 'Profil ' . $user->getFullName() . ' diperbarui.', 'users');
    }

    /** BR-11: user yang masih memiliki daily records tidak boleh dihapus. */
    public function destroy(): Response
    {
        $this->verifyCsrf();
        $id = $this->requireId();
        try {
            $user = $this->service()->delete($id);
        } catch (BusinessRuleException $e) {
            return $this->redirectWith('error', $e->getMessage(), 'users');
        }
        if ($this->session->activeUserId() === $id) {
            $this->session->setActiveUserId(null);
        }
        return $this->redirectWith('success', 'Profil ' . $user->getFullName() . ' telah dihapus.', 'users');
    }

    /** Mengganti profil aktif (aplikasi tanpa login, multi-profil). */
    public function switch(): Response
    {
        $this->verifyCsrf();
        $user = $this->service()->get($this->requireId());
        $this->session->setActiveUserId($user->getId());

        $back = $this->request->string('back');
        $route = in_array($back, ['users', 'categories'], true) ? $back : 'dashboard';
        return $this->redirectWith('info', 'Sekarang menampilkan data ' . $user->getFullName() . '.', $route);
    }

    private function form(?User $user, array $values, array $errors, int $status = 200): Response
    {
        return $this->render('users/form', [
            'pageTitle' => $user ? 'Edit Profil' : 'Profil Baru',
            'activeNav' => 'users',
            'editing' => $user,
            'values' => $values,
            'errors' => $errors,
            'genders' => $this->service()->genders(),
            'isFirstUser' => $user === null && $this->container->get(UserRepository::class)->count() === 0,
        ], $status);
    }

    private function requireId(): int
    {
        return $this->request->id() ?? throw new NotFoundException('Profil pengguna tidak ditemukan.');
    }

    private function service(): UserService
    {
        return $this->container->get(UserService::class);
    }
}
