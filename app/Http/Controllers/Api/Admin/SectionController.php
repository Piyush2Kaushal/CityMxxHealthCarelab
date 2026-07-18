<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\SectionItemResource;
use App\Http\Resources\SectionResource;
use App\Models\Section;
use App\Models\SectionItem;
use App\Services\CacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sections are the CMS spine — every heading, paragraph, eyebrow label,
 * CTA and hero image on the public site is a row here.
 *
 * Sections are seeded, not created ad-hoc: a section's `key` is what the
 * React component looks up, so the set is fixed. Admins edit content and
 * manage the child items; they don't invent new keys.
 */
class SectionController extends Controller
{
    /** GET /api/admin/sections?page=home */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'page' => ['nullable', 'string', 'in:home,about,service,contact,global'],
        ]);

        $sections = Section::with(['media', 'items.media'])
            ->when($request->filled('page'), fn ($q) => $q->where('page', $request->query('page')))
            ->orderBy('page')
            ->orderBy('sort_order')
            ->get();

        return $this->success(SectionResource::collection($sections), 'Sections retrieved.');
    }

    /** GET /api/admin/sections/{id} */
    public function show(int $id): JsonResponse
    {
        $section = Section::with(['media', 'items.media'])->findOrFail($id);

        return $this->success(new SectionResource($section), 'Section retrieved.');
    }

    /** PUT /api/admin/sections/{id} */
    public function update(Request $request, int $id): JsonResponse
    {
        $section = Section::findOrFail($id);

        $data = $request->validate([
            'label'      => ['nullable', 'string', 'max:255'],
            'eyebrow'    => ['nullable', 'string', 'max:255'],
            'heading'    => ['nullable', 'string', 'max:255'],
            'subheading' => ['nullable', 'string', 'max:255'],
            'body'       => ['nullable', 'string', 'max:8000'],
            'cta_label'  => ['nullable', 'string', 'max:255'],
            'cta_url'    => ['nullable', 'string', 'max:500'],
            'media_id'   => ['nullable', 'integer', 'exists:media,id'],
            'image_url'  => ['nullable', 'string', 'max:500'],
            'extra'      => ['nullable', 'array'],
            'is_active'  => ['sometimes', 'boolean'],
        ]);

        $section->update($data);
        CacheService::flushPublic();

        return $this->success(
            new SectionResource($section->fresh(['media', 'items.media'])),
            'Section updated successfully.'
        );
    }

    /** PATCH /api/admin/sections/{id}/toggle */
    public function toggle(int $id): JsonResponse
    {
        $section = Section::findOrFail($id);
        $active = $section->toggleActive();

        CacheService::flushPublic();

        return $this->success(
            new SectionResource($section->fresh(['media', 'items.media'])),
            $active ? 'Section enabled.' : 'Section disabled.'
        );
    }

    // ---------- Section items (bullets, feature lists, checkmarks) ----------

    /** POST /api/admin/sections/{id}/items */
    public function storeItem(Request $request, int $sectionId): JsonResponse
    {
        $section = Section::findOrFail($sectionId);

        $data = $request->validate([
            'title'      => ['required', 'string', 'max:255'],
            'body'       => ['nullable', 'string', 'max:2000'],
            'icon'       => ['nullable', 'string', 'max:60'],
            'media_id'   => ['nullable', 'integer', 'exists:media,id'],
            'image_url'  => ['nullable', 'url', 'max:500'],
            'is_active'  => ['sometimes', 'boolean'],
        ]);

        $item = $section->items()->create($data);
        CacheService::flushPublic();

        return $this->created(new SectionItemResource($item), 'Item added.');
    }

    /** PUT /api/admin/section-items/{id} */
    public function updateItem(Request $request, int $id): JsonResponse
    {
        $item = SectionItem::findOrFail($id);

        $data = $request->validate([
            'title'      => ['required', 'string', 'max:255'],
            'body'       => ['nullable', 'string', 'max:2000'],
            'icon'       => ['nullable', 'string', 'max:60'],
            'media_id'   => ['nullable', 'integer', 'exists:media,id'],
            'image_url'  => ['nullable', 'url', 'max:500'],
            'is_active'  => ['sometimes', 'boolean'],
        ]);

        $item->update($data);
        CacheService::flushPublic();

        return $this->success(new SectionItemResource($item->fresh()), 'Item updated.');
    }

    /** DELETE /api/admin/section-items/{id} */
    public function destroyItem(int $id): JsonResponse
    {
        SectionItem::findOrFail($id)->delete();
        CacheService::flushPublic();

        return $this->success(null, 'Item deleted.');
    }

    /** PATCH /api/admin/section-items/{id}/toggle */
    public function toggleItem(int $id): JsonResponse
    {
        $item = SectionItem::findOrFail($id);
        $active = $item->toggleActive();

        CacheService::flushPublic();

        return $this->success(
            new SectionItemResource($item->fresh()),
            $active ? 'Item enabled.' : 'Item disabled.'
        );
    }

    /** POST /api/admin/sections/{id}/items/reorder — body: { ids: [...] } */
    public function reorderItems(Request $request, int $sectionId): JsonResponse
    {
        $section = Section::findOrFail($sectionId);

        $data = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct'],
        ]);

        // Items must actually belong to this section — otherwise a crafted
        // request could reshuffle another section's list.
        $owned = $section->items()->whereIn('id', $data['ids'])->count();
        abort_if($owned !== count($data['ids']), 422, 'One or more items do not belong to this section.');

        SectionItem::applyOrder($data['ids']);
        CacheService::flushPublic();

        return $this->success(null, 'Items reordered.');
    }
}
