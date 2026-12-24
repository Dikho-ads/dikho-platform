<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'price_paise' => $this->price_paise,
            'mrp_paise' => $this->mrp_paise,
            'offer' => $this->offer,
            'category' => null,
            'image_url' => $this->media?->url(),
            'media_id' => $this->media_id,
            'is_hero' => $this->is_hero,
            'sort' => $this->sort,
            'label' => $this->label,
        ];
    }
}
