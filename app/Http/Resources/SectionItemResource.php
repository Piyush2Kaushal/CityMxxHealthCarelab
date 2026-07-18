<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SectionItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'    => $this->id,
            'title' => $this->title,
            'body'  => $this->body,
            'icon'  => $this->icon,
            'img'   => $this->resolved_image,

            $this->mergeWhen($request->is('api/admin/*'), fn () => [
                'is_active'  => (bool) $this->is_active,
                'sort_order' => $this->sort_order,
                'section_id' => $this->section_id,
                'media_id'   => $this->media_id,
                'image_url'  => $this->image_url,
            ]),
        ];
    }
}
