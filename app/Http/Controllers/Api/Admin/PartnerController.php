<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\PartnerResource;
use App\Models\Partner;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PartnerController extends BaseCrudController
{
    protected string $model = Partner::class;
    protected string $resource = PartnerResource::class;
    protected array $searchable = ['name', 'short_name'];
    protected array $sortable = ['id', 'name', 'sort_order', 'created_at'];
    protected array $with = ['media'];

    protected function validationRules(Request $request, ?Model $model = null): array
    {
        return [
            'name'            => ['required', 'string', 'max:160'],
            'short_name'      => ['nullable', 'string', 'max:80'],
            'points'          => ['nullable', 'array', 'max:10'],
            'points.*'        => ['required', 'string', 'max:400'],
            'reference_price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'media_id'        => ['nullable', 'integer', 'exists:media,id'],
            'logo_url'        => ['nullable', 'url', 'max:500'],
            'show_on_home'    => ['sometimes', 'boolean'],
            'show_on_about'   => ['sometimes', 'boolean'],
            'is_active'       => ['sometimes', 'boolean'],
            'sort_order'      => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
