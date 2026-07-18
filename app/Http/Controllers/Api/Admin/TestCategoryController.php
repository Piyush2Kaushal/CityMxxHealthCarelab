<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\TestCategoryResource;
use App\Models\TestCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TestCategoryController extends BaseCrudController
{
    protected string $model = TestCategory::class;
    protected string $resource = TestCategoryResource::class;
    protected array $searchable = ['name', 'slug', 'description'];
    protected array $sortable = ['id', 'name', 'sort_order', 'created_at'];

    protected function validationRules(Request $request, ?Model $model = null): array
    {
        return [
            'name'        => ['required', 'string', 'max:120'],
            'slug'        => [
                'nullable', 'string', 'max:140',
                Rule::unique('test_categories', 'slug')->ignore($model?->id)->withoutTrashed(),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active'   => ['sometimes', 'boolean'],
            'sort_order'  => ['sometimes', 'integer', 'min:0'],
        ];
    }

    protected function index(Request $request): \Illuminate\Http\JsonResponse
    {
        return parent::index($request);
    }

    /** A category with tests in it can't just vanish — the tests would be orphaned. */
    protected function beforeDelete(Model $model): void
    {
        abort_if(
            $model->labTests()->exists(),
            422,
            'This category still contains tests. Move or delete them first.'
        );
    }
}
