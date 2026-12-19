<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'email_key', 'phone', 'locale', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'current_shop_id' => 'integer',
            'free_posts_used' => 'integer',
        ];
    }

    /**
     * @return HasOne<Shop, $this>
     */
    public function ownedShop(): HasOne
    {
        return $this->hasOne(Shop::class, 'owner_id');
    }

    /**
     * @return HasMany<Shop, $this>
     */
    public function ownedShops(): HasMany
    {
        return $this->hasMany(Shop::class, 'owner_id');
    }

    /**
     * @return HasMany<ShopMember, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(ShopMember::class);
    }

    /**
     * Every business this account can open: the ones it owns and the ones it joined as a team member.
     *
     * @return Builder<Shop>
     */
    public function accessibleShops(): Builder
    {
        return Shop::query()->where(fn (Builder $query) => $query
            ->where('owner_id', $this->id)
            ->orWhereIn('id', $this->memberships()->whereNotNull('joined_at')->select('shop_id')));
    }

    /**
     * The business this account is working in: the one picked in the business menu, else the first
     * one it owns, else the first one it joined.
     */
    public function currentShop(): ?Shop
    {
        if ($this->current_shop_id) {
            $picked = Shop::query()->find($this->current_shop_id);
            if ($picked && $picked->roleFor($this) !== null) {
                return $picked;
            }
        }

        return $this->ownedShops()->orderBy('id')->first()
            ?? Shop::query()->whereIn('id', $this->memberships()->whereNotNull('joined_at')->select('shop_id'))->orderBy('id')->first();
    }

    public function switchTo(Shop $shop): void
    {
        $this->forceFill(['current_shop_id' => $shop->id])->save();
    }

    /**
     * Joins every business that invited this account's mobile number and has not been joined yet.
     *
     * @return int how many invitations were accepted
     */
    public function acceptInvitations(): int
    {
        if (! $this->phone) {
            return 0;
        }

        return ShopMember::query()
            ->whereNull('user_id')
            ->where('phone', $this->phone)
            ->update(['user_id' => $this->id, 'joined_at' => now()]);
    }

    public function firstName(): string
    {
        return explode(' ', trim($this->name))[0] ?: $this->name;
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        return mb_strtoupper(implode('', array_map(fn (string $word): string => mb_substr($word, 0, 1), array_slice($words, 0, 2))));
    }
}
