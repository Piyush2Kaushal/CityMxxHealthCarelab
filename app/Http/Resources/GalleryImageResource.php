<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GalleryImageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'      => $this->id,
            'src'     => $this->resolved_image,
            'alt'     => $this->alt_text,
            'caption' => $this->caption,

            $this->mergeWhen($request->is('api/admin/*'), fn () => [
                'is_active'  => (bool) $this->is_active,
                'sort_order' => $this->sort_order,
                'media_id'   => $this->media_id,
                'image_url'  => $this->image_url,
                'media'      => new MediaResource($this->whenLoaded('media')),
            ]),
        ];
    }
}
