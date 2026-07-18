<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TestCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'slug'        => $this->slug,
            'description' => $this->description,
            'testsCount'  => $this->whenCounted('labTests'),
            'tests'       => LabTestResource::collection($this->whenLoaded('activeLabTests')),

            $this->mergeWhen($request->is('api/admin/*'), fn () => [
                'is_active'  => (bool) $this->is_active,
                'sort_order' => $this->sort_order,
                'created_at' => $this->created_at?->toIso8601String(),
            ]),
        ];
    }
}
