<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shaped to match the existing `LabTest` TypeScript interface in
 * src/lib/labTests.ts exactly — id, title, category, price, priceSuffix,
 * description, sampleType, purpose, img. The frontend needs zero changes.
 */
class LabTestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => (string) $this->id,
            'slug'        => $this->slug,
            'title'       => $this->title,
            'category'    => $this->whenLoaded('category', fn () => $this->category->name),
            'categoryId'  => $this->test_category_id,
            'price'       => $this->price,
            'priceSuffix' => $this->price_suffix,
            'description' => $this->description,
            'sampleType'  => $this->sample_type,
            'purpose'     => $this->purpose,
            'img'         => $this->resolved_image,
            'isPopular'   => (bool) $this->is_popular,

            // Admin-only fields — omitted from public responses.
            $this->mergeWhen($request->is('api/admin/*'), fn () => [
                'is_active'   => (bool) $this->is_active,
                'sort_order'  => $this->sort_order,
                'price_value' => $this->price_value,
                'media_id'    => $this->media_id,
                'image_url'   => $this->image_url,
                'media'       => new MediaResource($this->whenLoaded('media')),
                'created_at'  => $this->created_at?->toIso8601String(),
                'updated_at'  => $this->updated_at?->toIso8601String(),
            ]),
        ];
    }
}
