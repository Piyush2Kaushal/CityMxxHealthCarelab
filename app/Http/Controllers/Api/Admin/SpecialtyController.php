<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\SpecialtyResource;
use App\Models\Specialty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class SpecialtyController extends BaseCrudController
{
    protected string $model = Specialty::class;
    protected string $resource = SpecialtyResource::class;
    protected array $searchable = ['title', 'description'];
    protected array $sortable = ['id', 'title', 'sort_order', 'created_at'];
    protected array $with = ['media'];

    protected function validationRules(Request $request, ?Model $model = null): array
    {
        return [
            'title'       => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'media_id'    => ['nullable', 'integer', 'exists:media,id'],
            'image_url'   => ['nullable', 'url', 'max:500'],
            'is_active'   => ['sometimes', 'boolean'],
            'sort_order'  => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
