<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'reference'     => $this->reference,
            'name'          => $this->name,
            'mobile'        => $this->mobile,
            'email'         => $this->email,
            'message'       => $this->message,
            'preferredDate' => $this->preferred_date,
            'source'        => $this->source,
            'status'        => $this->status,
            'adminNotes'    => $this->admin_notes,
            'labTest'       => $this->whenLoaded('labTest', fn () => [
                'id'    => $this->labTest->id,
                'title' => $this->labTest->title,
            ]),
            'handler'       => $this->whenLoaded('handler', fn () => [
                'id'   => $this->handler->id,
                'name' => $this->handler->name,
            ]),
            'handledAt'     => $this->handled_at?->toIso8601String(),
            'ipAddress'     => $this->ip_address,
            'createdAt'     => $this->created_at?->toIso8601String(),
            'updatedAt'     => $this->updated_at?->toIso8601String(),
        ];
    }
}
