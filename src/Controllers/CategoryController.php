<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Enums\EntryType;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Services\CategoryService;

/**
 * Kelola kategori makanan (calorie_in_categories) dan aktivitas (calorie_out_categories).
 */
final class CategoryController extends Controller
{
    public function index(): Response
    {
        return $this->page();
    }

    public function store(): Response
    {
        $this->verifyCsrf();
        $type = EntryType::fromInput($this->request->input('type'));
        try {
            $this->service()->create($type, $this->request->all());
        } catch (ValidationException $e) {
            return $this->page(['form' => 'create-' . $type->value, 'errors' => $e->getErrors(), 'values' => $this->request->all()], 422);
        }
        return $this->redirectWith('success', 'Kategori "' . $this->request->string('category_name') . '" ditambahkan.', 'categories');
    }

    public function update(): Response
    {
        $this->verifyCsrf();
        $type = EntryType::fromInput($this->request->input('type'));
        $id = $this->requireId();
        try {
            $this->service()->update($type, $id, $this->request->all());
        } catch (ValidationException $e) {
            return $this->page(['form' => 'edit-' . $type->value . '-' . $id, 'errors' => $e->getErrors(), 'values' => $this->request->all()], 422);
        }
        return $this->redirectWith('success', 'Kategori diperbarui.', 'categories');
    }

    /** BR-12: kategori dinonaktifkan, bukan dihapus. */
    public function toggle(): Response
    {
        $this->verifyCsrf();
        $type = EntryType::fromInput($this->request->input('type'));
        try {
            $category = $this->service()->toggle($type, $this->requireId());
        } catch (BusinessRuleException $e) {
            return $this->redirectWith('error', $e->getMessage(), 'categories');
        }
        $state = $category->isActive() ? 'diaktifkan kembali' : 'dinonaktifkan dan tidak muncul lagi di form pencatatan';
        return $this->redirectWith('success', 'Kategori "' . $category->getName() . '" ' . $state . '.', 'categories');
    }

    public function destroy(): Response
    {
        $this->verifyCsrf();
        $type = EntryType::fromInput($this->request->input('type'));
        try {
            $category = $this->service()->delete($type, $this->requireId());
        } catch (BusinessRuleException $e) {
            return $this->redirectWith('error', $e->getMessage(), 'categories');
        }
        return $this->redirectWith('success', 'Kategori "' . $category->getName() . '" dihapus.', 'categories');
    }

    private function page(array $state = [], int $status = 200): Response
    {
        $service = $this->service();
        $editKey = $state['form'] ?? $this->request->string('edit');

        return $this->render('categories/index', [
            'pageTitle' => 'Kategori',
            'activeNav' => 'categories',
            'groups' => [
                ['type' => EntryType::IN, 'items' => $service->all(EntryType::IN)],
                ['type' => EntryType::OUT, 'items' => $service->all(EntryType::OUT)],
            ],
            'formKey' => $editKey,
            'errors' => $state['errors'] ?? [],
            'values' => $state['values'] ?? [],
        ], $status);
    }

    private function requireId(): int
    {
        return $this->request->id() ?? throw new NotFoundException('Kategori tidak ditemukan.');
    }

    private function service(): CategoryService
    {
        return $this->container->get(CategoryService::class);
    }
}
