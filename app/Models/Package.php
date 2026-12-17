<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['id', 'name', 'price_paise', 'credits', 'blurb', 'features', 'sort'])]
class Package extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'features' => 'array',
        ];
    }

    /**
     * Blurb and features are product copy kept in English in the database; this shows them in the reader's language.
     *
     * @return array<string, mixed>
     */
    public function presented(): array
    {
        return ['blurb' => __((string) $this->blurb), 'features' => array_map(fn (string $feature): string => __($feature), $this->features ?? [])] + $this->toArray();
    }
}
