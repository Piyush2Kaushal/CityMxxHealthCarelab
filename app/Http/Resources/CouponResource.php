<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CouponResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'code'      => $this->code,
            'title'     => $this->title,
            'desc'      => $this->description,             // CouponsModal reads `desc`
            'badge'     => $this->badge,
            'validTill' => $this->valid_till?->format('d M Y'),

            $this->mergeWhen($request->is('api/admin/*'), fn () => [
                'description'    => $this->description,
                'discount_type'  => $this->discount_type,
                'discount_value' => $this->discount_value,
                'valid_from'     => $this->valid_from?->toDateString(),
                'valid_till_raw' => $this->valid_till?->toDateString(),
                'usage_limit'    => $this->usage_limit,
                'used_count'     => $this->used_count,
                'is_expired'     => $this->is_expired,
                'is_active'      => (bool) $this->is_active,
                'sort_order'     => $this->sort_order,
            ]),
        ];
    }
}
