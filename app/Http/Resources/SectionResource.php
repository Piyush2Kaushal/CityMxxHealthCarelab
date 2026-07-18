<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isAdmin = $request->is('api/admin/*');

        return [
            'id'         => $this->id,
            'page'       => $this->page,
            'key'        => $this->key,
            'label'      => $this->label,
            'eyebrow'    => $this->eyebrow,
            'heading'    => $this->heading,
            'subheading' => $this->subheading,
            'body'       => $this->body,
            'ctaLabel'   => $this->cta_label,
            'ctaUrl'     => $this->cta_url,
            'image'      => $this->resolved_image,
            'extra'      => $this->extra ?? [],
            'items'      => SectionItemResource::collection(
                $this->whenLoaded($isAdmin ? 'items' : 'activeItems')
            ),

            $this->mergeWhen($isAdmin, fn () => [
                'is_active' => (bool) $this->is_active,
                'media_id'  => $this->media_id,
                'image_url' => $this->image_url,
                'media'     => new MediaResource($this->whenLoaded('media')),
            ]),
        ];
    }
}
