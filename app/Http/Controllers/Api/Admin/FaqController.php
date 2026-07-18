<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\FaqResource;
use App\Models\Faq;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class FaqController extends BaseCrudController
{
    protected string $model = Faq::class;
    protected string $resource = FaqResource::class;
    protected array $searchable = ['question', 'answer'];
    protected array $sortable = ['id', 'sort_order', 'created_at'];

    protected function validationRules(Request $request, ?Model $model = null): array
    {
        return [
            'page'       => ['required', 'string', 'in:home,about,service,contact'],
            'question'   => ['required', 'string', 'max:400'],
            'answer'     => ['required', 'string', 'max:3000'],
            'is_active'  => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $query->when($request->filled('page'), fn ($q) => $q->where('page', $request->query('page')));
    }
}
