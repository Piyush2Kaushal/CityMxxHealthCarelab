<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\LabTestResource;
use App\Models\LabTest;
use App\Services\CacheService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LabTestController extends BaseCrudController
{
    protected string $model = LabTest::class;
    protected string $resource = LabTestResource::class;
    protected array $searchable = ['title', 'description', 'sample_type', 'purpose', 'price'];
    protected array $sortable = ['id', 'title', 'price_value', 'sort_order', 'created_at'];
    protected array $with = ['category:id,name,slug', 'media'];

    protected function validationRules(Request $request, ?Model $model = null): array
    {
        return [
            'test_category_id' => ['required', 'integer', 'exists:test_categories,id'],
            'title'            => ['required', 'string', 'max:180'],
            'slug'             => [
                'nullable', 'string', 'max:200',
                Rule::unique('lab_tests', 'slug')->ignore($model?->id)->withoutTrashed(),
            ],
            'price'            => ['required', 'string', 'max:40'],
            'price_suffix'     => ['nullable', 'string', 'max:60'],
            'description'      => ['required', 'string', 'max:5000'],
            'sample_type'      => ['required', 'string', 'max:120'],
            'purpose'          => ['required', 'string', 'max:200'],
            'media_id'         => ['nullable', 'integer', 'exists:media,id'],
            'image_url'        => ['nullable', 'url', 'max:500'],
            'is_popular'       => ['sometimes', 'boolean'],
            'is_active'        => ['sometimes', 'boolean'],
            'sort_order'       => ['sometimes', 'integer', 'min:0'],
        ];
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $query
            ->when($request->filled('category_id'), fn ($q) =>
                $q->where('test_category_id', $request->integer('category_id')))
            ->when($request->filled('is_popular'), fn ($q) =>
                $q->where('is_popular', $request->boolean('is_popular')));
    }

    /**
     * PATCH /api/admin/tests/{id}/toggle-popular
     * Popularity is its own flag — the Home page reads it directly.
     */
    public function togglePopular(int $id): JsonResponse
    {
        $test = LabTest::withTrashed()->findOrFail($id);
        $test->is_popular = ! $test->is_popular;
        $test->save();

        CacheService::flushPublic();

        return $this->success(
            new LabTestResource($test->fresh($this->with)),
            $test->is_popular ? 'Marked as popular.' : 'Removed from popular.'
        );
    }

    /**
     * POST /api/admin/tests/bulk
     * Enable/disable/delete many at once — the list view needs this.
     */
    public function bulk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:activate,deactivate,delete,mark_popular,unmark_popular'],
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['required', 'integer', 'exists:lab_tests,id'],
        ]);

        $query = LabTest::whereIn('id', $data['ids']);

        match ($data['action']) {
            'activate'      => $query->update(['is_active' => true]),
            'deactivate'    => $query->update(['is_active' => false]),
            'mark_popular'  => $query->update(['is_popular' => true]),
            'unmark_popular'=> $query->update(['is_popular' => false]),
            'delete'        => $query->get()->each->delete(),
        };

        CacheService::flushPublic();

        return $this->success(
            ['affected' => count($data['ids'])],
            'Bulk action applied to ' . count($data['ids']) . ' test(s).'
        );
    }
}
