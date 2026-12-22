<?php

namespace App\Models;

use Database\Factories\ShopSlugRedirectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An address a business's website used to have; it keeps pointing at the business.
 */
class ShopSlugRedirect extends Model
{
    /** @use HasFactory<ShopSlugRedirectFactory> */
    use HasFactory;

    protected $fillable = ['shop_id', 'slug'];

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
