<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvidenceResource extends JsonResource
{
    /**
     * O caminho interno (path) não é exposto: o cliente baixa pela rota autorizada.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'answer_id' => $this->answer_id,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size' => $this->size,
            'download_url' => route('evidence.download', $this->resource),
            'uploader' => UserResource::make($this->whenLoaded('uploader')),
            'created_at' => $this->created_at,
        ];
    }
}
