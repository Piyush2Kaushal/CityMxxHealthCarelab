<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PartnerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'name'      => $this->name,
            'shortName' => $this->short_name ?? $this->name,
            'logo'      => $this->resolved_logo,
            'src'       => $this->resolved_logo,   // Brands.tsx reads `src`
            'points'    => $this->points ?? [],
            'price'     => $this->reference_price !== null ? (float) $this->reference_price : null,

            $this->mergeWhen($request->is('api/admin/*'), fn () => [
                'is_active'     => (bool) $this->is_active,
                'show_on_home'  => (bool) $this->show_on_home,
                'show_on_about' => (bool) $this->show_on_about,
                'sort_order'    => $this->sort_order,
                'media_id'      => $this->media_id,
                'logo_url'      => $this->logo_url,
                'media'         => new MediaResource($this->whenLoaded('media')),
            ]),
        ];
    }
}
