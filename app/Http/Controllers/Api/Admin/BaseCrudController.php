<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\CacheService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Every admin content resource gets the same eight behaviours for free:
 * list (search + filter + sort + paginate), show, store, update, destroy,
 * restore, toggle-active, reorder.
 *
 * Subclasses declare *what* they manage; this class owns *how*.
 */
abstract class BaseCrudController extends Controller
{
    /** @var class-string<Model> */
    protected string $model;

    /** @var class-string */
    protected string $resource;

    /** Columns a `?search=` term is matched against. */
    protected array $searchable = [];

    /** Columns that may be sorted on — an allow-list, so `?sort_by=` can't be abused. */
    protected array $sortable = ['id', 'sort_order', 'created_at', 'updated_at'];

    /** Relations eager-loaded on index/show, to keep queries at O(1). */
    protected array $with = [];

    protected string $defaultSortBy = 'sort_order';
    protected string $defaultSortDir = 'asc';

    /** Whether this model uses SoftDeletes (enables ?trashed= and restore). */
    protected bool $softDeletes = true;

    abstract protected function validationRules(Request $request, ?Model $model = null): array;

    /** GET /api/admin/{resource} */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search'    => ['nullable', 'string', 'max:150'],
            'per_page'  => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort_by'   => ['nullable', 'string', 'in:' . implode(',', $this->sortable)],
            'sort_dir'  => ['nullable', 'in:asc,desc'],
            'is_active' => ['nullable', 'boolean'],
            'trashed'   => ['nullable', 'boolean'],
        ]);

        $query = $this->model::query()->with($this->with);

        if ($this->softDeletes && $request->boolean('trashed')) {
            $query->onlyTrashed();
        }

        // Search across the declared columns.
        if ($term = $request->query('search')) {
            $query->where(function (Builder $q) use ($term) {
                foreach ($this->searchable as $i => $column) {
                    $i === 0
                        ? $q->where($column, 'like', "%{$term}%")
                        : $q->orWhere($column, 'like', "%{$term}%");
                }
            });
        }

        // Enable/disable filter.
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $this->applyFilters($query, $request);

        $sortBy  = $request->query('sort_by', $this->defaultSortBy);
        $sortDir = $request->query('sort_dir', $this->defaultSortDir);
        $query->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir);

        $paginator = $query->paginate((int) $request->query('per_page', 15))->withQueryString();

        return $this->paginated($paginator, $this->resource);
    }

    /** GET /api/admin/{resource}/{id} */
    public function show(int $id): JsonResponse
    {
        $model = $this->findModel($id);

        return $this->success(new $this->resource($model), 'Record retrieved.');
    }

    /** POST /api/admin/{resource} */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->validationRules($request));
        $data = $this->beforeSave($data, $request);

        $model = $this->model::create($data);

        $this->afterSave($model, $request);
        CacheService::flushPublic();

        return $this->created(
            new $this->resource($model->load($this->with)),
            class_basename($this->model) . ' created successfully.'
        );
    }

    /** PUT/PATCH /api/admin/{resource}/{id} */
    public function update(Request $request, int $id): JsonResponse
    {
        $model = $this->findModel($id);

        $data = $request->validate($this->validationRules($request, $model));
        $data = $this->beforeSave($data, $request, $model);

        $model->update($data);

        $this->afterSave($model, $request);
        CacheService::flushPublic();

        return $this->success(
            new $this->resource($model->fresh($this->with)),
            class_basename($this->model) . ' updated successfully.'
        );
    }

    /** DELETE /api/admin/{resource}/{id} — soft delete where supported. */
    public function destroy(int $id): JsonResponse
    {
        $model = $this->findModel($id);

        $this->beforeDelete($model);
        $model->delete();

        CacheService::flushPublic();

        return $this->success(null, class_basename($this->model) . ' deleted successfully.');
    }

    /** POST /api/admin/{resource}/{id}/restore */
    public function restore(int $id): JsonResponse
    {
        abort_unless($this->softDeletes, 404);

        $model = $this->model::onlyTrashed()->findOrFail($id);
        $model->restore();

        CacheService::flushPublic();

        return $this->success(
            new $this->resource($model->fresh($this->with)),
            class_basename($this->model) . ' restored.'
        );
    }

    /** DELETE /api/admin/{resource}/{id}/force — permanent. Admin+ only. */
    public function forceDestroy(int $id): JsonResponse
    {
        abort_unless($this->softDeletes, 404);

        $model = $this->model::withTrashed()->findOrFail($id);
        $this->beforeDelete($model);
        $model->forceDelete();

        CacheService::flushPublic();

        return $this->success(null, 'Record permanently deleted.');
    }

    /** PATCH /api/admin/{resource}/{id}/toggle */
    public function toggle(int $id): JsonResponse
    {
        $model = $this->findModel($id);

        abort_unless(
            in_array('is_active', $model->getFillable(), true),
            422,
            'This resource cannot be enabled or disabled.'
        );

        $model->is_active = ! $model->is_active;
        $model->save();

        CacheService::flushPublic();

        return $this->success(
            new $this->resource($model->fresh($this->with)),
            $model->is_active ? 'Enabled.' : 'Disabled.'
        );
    }

    /**
     * POST /api/admin/{resource}/reorder
     * Body: { "ids": [12, 4, 9, 1] } — the new display order.
     */
    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct'],
        ]);

        $table = (new $this->model)->getTable();

        // Reject unknown IDs rather than silently skipping them.
        $found = $this->model::whereIn('id', $data['ids'])->count();
        abort_if($found !== count($data['ids']), 422, 'One or more IDs do not exist.');

        $this->model::applyOrder($data['ids']);

        CacheService::flushPublic();

        return $this->success(null, 'Order updated.');
    }

    // ---- Extension points for subclasses ----

    protected function findModel(int $id): Model
    {
        $query = $this->model::query()->with($this->with);

        if ($this->softDeletes) {
            $query->withTrashed();
        }

        return $query->findOrFail($id);
    }

    /** Add resource-specific query filters (e.g. ?category_id=). */
    protected function applyFilters(Builder $query, Request $request): void
    {
        //
    }

    /** Mutate the validated payload right before it's written. */
    protected function beforeSave(array $data, Request $request, ?Model $model = null): array
    {
        return $data;
    }

    /** Sync relations / side-effects after a write. */
    protected function afterSave(Model $model, Request $request): void
    {
        //
    }

    /** Guard against deletes that would orphan data. */
    protected function beforeDelete(Model $model): void
    {
        //
    }
}
