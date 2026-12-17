<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['shop_id', 'name', 'phone', 'area', 'gender', 'birthday', 'whatsapp_consent', 'consent_at', 'consent_source', 'consent_text', 'opted_out_at', 'stage', 'status', 'interest', 'last_contacted_at', 'follow_up_on', 'visits', 'spend_paise', 'first_visit_on', 'last_visit_on', 'last_purchase', 'source', 'photo_slot', 'notes', 'tags'])]
class Customer extends Model
{
    /** Lead pipeline: new -> contacted -> interested -> won (bought) | lost (not interested). */
    public const STATUSES = ['new', 'contacted', 'interested', 'won', 'lost'];

    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birthday' => 'date',
            'whatsapp_consent' => 'boolean',
            'consent_at' => 'datetime',
            'opted_out_at' => 'datetime',
            'last_contacted_at' => 'datetime',
            'follow_up_on' => 'date',
            'tags' => 'array',
            'first_visit_on' => 'date',
            'last_visit_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * @return HasMany<Enquiry, $this>
     */
    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    /**
     * @return HasOne<Enquiry, $this>
     */
    public function latestEnquiry(): HasOne
    {
        return $this->hasOne(Enquiry::class)->latestOfMany();
    }

    /**
     * @return HasMany<Feedback, $this>
     */
    public function feedback(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }

    /** Still a lead the owner can work on (not bought, not lost). */
    public function isOpenLead(): bool
    {
        return in_array($this->status, ['new', 'contacted', 'interested'], true);
    }
}
