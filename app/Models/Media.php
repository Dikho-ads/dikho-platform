<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A photo a shop uploaded: logo, cover, gallery photo or product photo. Files live on the public disk.
 */
#[Fillable(['shop_id', 'kind', 'path', 'width', 'height', 'size_bytes', 'caption', 'sort'])]
class Media extends Model
{
    protected $table = 'media';

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /** Relative URL, served by the Nuxt server's /storage proxy. */
    public function url(): string
    {
        return '/storage/'.ltrim($this->path, '/');
    }

    public function deleteFile(): void
    {
        Storage::disk('public')->delete($this->path);
    }
}
