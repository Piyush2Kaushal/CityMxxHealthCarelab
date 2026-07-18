<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'url'           => $this->url,
            'original_name' => $this->original_name,
            'mime_type'     => $this->mime_type,
            'extension'     => $this->extension,
            'size'          => $this->size,
            'human_size'    => $this->human_size,
            'width'         => $this->width,
            'height'        => $this->height,
            'alt_text'      => $this->alt_text,
            'collection'    => $this->collection,
            'uploader'      => $this->whenLoaded('uploader', fn () => [
                'id'   => $this->uploader->id,
                'name' => $this->uploader->name,
            ]),
            'created_at'    => $this->created_at?->toIso8601String(),
        ];
    }
}
