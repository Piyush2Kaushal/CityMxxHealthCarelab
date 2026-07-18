<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FaqResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'q'  => $this->question,   // FAQ.tsx reads { q, a }
            'a'  => $this->answer,

            $this->mergeWhen($request->is('api/admin/*'), fn () => [
                'page'       => $this->page,
                'is_active'  => (bool) $this->is_active,
                'sort_order' => $this->sort_order,
            ]),
        ];
    }
}
