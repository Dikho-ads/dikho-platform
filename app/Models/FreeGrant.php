<?php

namespace App\Models;

use Database\Factories\FreeGrantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One account's Free-plan allowance. Keys are one-way fingerprints, kept even after the account is
 * deleted, so the same email, phone, device or network cannot claim the free posts again.
 */
#[Fillable(['user_id', 'email_key', 'phone_key', 'device_key', 'ip_key', 'posts', 'refused_because', 'created_at'])]
class FreeGrant extends Model
{
    /** @use HasFactory<FreeGrantFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'posts' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
