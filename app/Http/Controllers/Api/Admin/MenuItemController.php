<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\MenuItem;
use App\Services\CacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class MenuItemController extends Controller
{
    /** GET /api/admin/menu-items?location=header */
    public function index(Request $request): JsonResponse
    {
        $items = MenuItem::query()
            ->when($request->filled('location'), fn ($q) =>
                $q->where('location', $request->query('location')))
            ->orderBy('location')
            ->orderBy('sort_order')
            ->get();

        return $this->success($items, 'Menu items retrieved.');
    }

    /** POST /api/admin/menu-items */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());

        $item = MenuItem::create($data);
        CacheService::flushPublic();

        return $this->created($item, 'Menu item created.');
    }

    /** PUT /api/admin/menu-items/{id} */
    public function update(Request $request, int $id): JsonResponse
    {
        $item = MenuItem::findOrFail($id);
        $item->update($request->validate($this->rules()));

        CacheService::flushPublic();

        return $this->success($item->fresh(), 'Menu item updated.');
    }

    /** DELETE /api/admin/menu-items/{id} */
    public function destroy(int $id): JsonResponse
    {
        MenuItem::findOrFail($id)->delete();
        CacheService::flushPublic();

        return $this->success(null, 'Menu item deleted.');
    }

    /** PATCH /api/admin/menu-items/{id}/toggle */
    public function toggle(int $id): JsonResponse
    {
        $item = MenuItem::findOrFail($id);
        $active = $item->toggleActive();

        CacheService::flushPublic();

        return $this->success($item->fresh(), $active ? 'Enabled.' : 'Disabled.');
    }

    /** POST /api/admin/menu-items/reorder */
    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:menu_items,id'],
        ]);

        MenuItem::applyOrder($data['ids']);
        CacheService::flushPublic();

        return $this->success(null, 'Menu reordered.');
    }

    private function rules(): array
    {
        return [
            'location'        => ['required', 'in:header,footer'],
            'label'           => ['required', 'string', 'max:80'],
            'url'             => ['required', 'string', 'max:300'],
            'open_in_new_tab' => ['sometimes', 'boolean'],
            'is_active'       => ['sometimes', 'boolean'],
        ];
    }
}
