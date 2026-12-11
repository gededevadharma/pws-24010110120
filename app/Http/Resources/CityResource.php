<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'province_id' => $this->province_id,
            'code' => $this->code,
            'name' => $this->name,
            'province' => new ProvinceResource($this->whenLoaded('province')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
