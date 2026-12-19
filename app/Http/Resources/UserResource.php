<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $role = $this->currentShop()?->roleFor($this->resource)?->value;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'first_name' => $this->firstName(),
            'initials' => $this->initials(),
            'email' => $this->email,
            'phone' => $this->phone,
            'locale' => $this->locale,
            'role' => $role,
            'role_label' => $role ? __('role.'.$role) : null,
            'is_admin' => (bool) $this->is_admin,
        ];
    }
}
