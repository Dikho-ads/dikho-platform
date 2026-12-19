<?php

namespace App\Http\Resources;

use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One business in the business menu: enough to recognise it and switch to it.
 *
 * @mixin Shop
 */
class BusinessResource extends JsonResource
{
    /**
     * @return array{id: int, name: string, initials: string, place: string|null, logo_url: string|null, package: array{id: string, name: string, is_free: bool}|null, role: string|null, role_label: string|null, setup_complete: bool, current: bool}
     */
    public function toArray(Request $request): array
    {
        $role = $this->roleFor($request->user());

        return [
            'id' => $this->id,
            'name' => $this->name,
            'initials' => $this->initials(),
            'place' => $this->city ?: $this->categoryLabel(),
            'logo_url' => $this->logo_path ? '/storage/'.ltrim($this->logo_path, '/') : null,
            'package' => $this->package ? ['id' => $this->package->id, 'name' => $this->package->name, 'is_free' => $this->package->isFree()] : null,
            'role' => $role?->value,
            'role_label' => $role?->label(),
            'setup_complete' => $this->isSetupComplete(),
            // BusinessController puts the current business's id on the request.
            'current' => $request->attributes->get('current_shop_id') === $this->id,
        ];
    }
}
