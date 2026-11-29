<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'cycle' => $this->cycle,
            'status' => $this->status,
            'deadline' => $this->deadline?->toDateString(),
            'instrument' => $this->whenLoaded('instrument', fn () => [
                'id' => $this->instrument->id,
                'name' => $this->instrument->name,
                'version' => $this->instrument->version,
            ]),
            'creator' => UserResource::make($this->whenLoaded('creator')),
            'created_at' => $this->created_at,
        ];
    }
}
