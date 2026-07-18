<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkingHourResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'    => $this->id,
            'day'   => $this->day,
            'hours' => $this->is_closed ? 'Closed' : $this->hours,

            $this->mergeWhen($request->is('api/admin/*'), fn () => [
                'day_index' => $this->day_index,
                'raw_hours' => $this->hours,
                'is_closed' => (bool) $this->is_closed,
                'is_active' => (bool) $this->is_active,
            ]),
        ];
    }
}
