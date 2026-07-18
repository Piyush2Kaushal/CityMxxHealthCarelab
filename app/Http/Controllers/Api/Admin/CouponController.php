<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\CouponResource;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends BaseCrudController
{
    protected string $model = Coupon::class;
    protected string $resource = CouponResource::class;
    protected array $searchable = ['code', 'title', 'description'];
    protected array $sortable = ['id', 'code', 'valid_till', 'sort_order', 'created_at'];

    protected function validationRules(Request $request, ?Model $model = null): array
    {
        return [
            'code'           => [
                'required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('coupons', 'code')->ignore($model?->id)->withoutTrashed(),
            ],
            'title'          => ['required', 'string', 'max:160'],
            'description'    => ['required', 'string', 'max:400'],
            'badge'          => ['required', 'string', 'max:40'],
            'discount_type'  => ['required', 'in:percent,fixed'],
            'discount_value' => ['required', 'numeric', 'min:0',
                                 // A percentage above 100 is nonsense; a fixed amount above it is fine.
                                 Rule::when($request->input('discount_type') === 'percent', ['max:100'])],
            'valid_from'     => ['nullable', 'date'],
            'valid_till'     => ['nullable', 'date', 'after_or_equal:valid_from'],
            'usage_limit'    => ['nullable', 'integer', 'min:1'],
            'is_active'      => ['sometimes', 'boolean'],
            'sort_order'     => ['sometimes', 'integer', 'min:0'],
        ];
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $query->when($request->boolean('expired_only'), fn ($q) =>
            $q->whereNotNull('valid_till')->whereDate('valid_till', '<', now()));
    }
}
