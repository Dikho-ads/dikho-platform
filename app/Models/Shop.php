<?php

namespace App\Models;

use App\Observers\ShopObserver;
use App\Services\BusinessTypes;
use Database\Factories\ShopFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ObservedBy(ShopObserver::class)]
#[Fillable([
    'owner_id', 'name', 'name_local', 'slug', 'category', 'business_type', 'main_category', 'site_template', 'city', 'area', 'address', 'landmark', 'pincode',
    'whatsapp', 'phone', 'opens_at', 'closes_at', 'weekly_off', 'languages', 'since_year', 'delivery_km',
    'rating', 'reviews_count', 'goal', 'audience', 'brand', 'site', 'site_published_at', 'logo_path', 'package_id', 'setup_step', 'setup_completed_at',
])]
class Shop extends Model
{
    /** @use HasFactory<ShopFactory> */
    use HasFactory;

    /** How the brand looks (Settings › Brand). Used to style posts and the website. */
    public const BRAND_FEELS = ['classic', 'modern', 'bold', 'friendly', 'premium'];

    /** How the brand speaks in posts and messages. */
    public const BRAND_VOICES = ['friendly', 'respectful', 'professional', 'playful'];

    public const CATEGORIES = [
        'mobile' => 'Mobile & electronics',
        'kirana' => 'Kirana & general store',
        'sweets' => 'Sweets & farsan',
        'salon' => 'Salon & beauty',
        'clinic' => 'Clinic & pharmacy',
        'coaching' => 'Coaching & classes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'languages' => 'array',
            'audience' => 'array',
            'brand' => 'array',
            'site' => 'array',
            'site_published_at' => 'datetime',
            'rating' => 'float',
            'setup_completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * @return HasOne<Subscription, $this>
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    /**
     * @return HasMany<ShopMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(ShopMember::class);
    }

    /**
     * @return HasMany<CreditTransaction, $this>
     */
    public function creditTransactions(): HasMany
    {
        return $this->hasMany(CreditTransaction::class);
    }

    /**
     * @return HasMany<WalletTransaction, $this>
     */
    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return HasMany<Plan, $this>
     */
    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class);
    }

    /**
     * @return HasMany<Campaign, $this>
     */
    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    /**
     * @return HasMany<ContentItem, $this>
     */
    public function contentItems(): HasMany
    {
        return $this->hasMany(ContentItem::class);
    }

    /**
     * @return HasMany<Customer, $this>
     */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * @return HasMany<Workflow, $this>
     */
    public function workflows(): HasMany
    {
        return $this->hasMany(Workflow::class);
    }

    /**
     * @return HasMany<DailyMetric, $this>
     */
    public function dailyMetrics(): HasMany
    {
        return $this->hasMany(DailyMetric::class);
    }

    /**
     * @return HasMany<Connection, $this>
     */
    public function connections(): HasMany
    {
        return $this->hasMany(Connection::class);
    }

    /**
     * @return HasMany<FeedNotification, $this>
     */
    public function feed(): HasMany
    {
        return $this->hasMany(FeedNotification::class);
    }

    /**
     * @return HasMany<Insight, $this>
     */
    public function insights(): HasMany
    {
        return $this->hasMany(Insight::class);
    }

    /**
     * Addresses the website used to have.
     *
     * @return HasMany<ShopSlugRedirect, $this>
     */
    public function slugRedirects(): HasMany
    {
        return $this->hasMany(ShopSlugRedirect::class);
    }

    /**
     * @return HasMany<Media, $this>
     */
    public function media(): HasMany
    {
        return $this->hasMany(Media::class);
    }

    /**
     * @return HasMany<Enquiry, $this>
     */
    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    /**
     * @return HasMany<Feedback, $this>
     */
    public function feedback(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }

    public function isOnFreePlan(): bool
    {
        return $this->package_id === Package::FREE;
    }

    /**
     * The account's role in this business, or null when it has no access.
     */
    public function roleFor(?User $user): ?ShopRole
    {
        if ($user === null) {
            return null;
        }

        if ($this->owner_id === $user->id) {
            return ShopRole::Owner;
        }

        $role = $this->members()->where('user_id', $user->id)->whereNotNull('joined_at')->value('role');

        return $role ? ShopRole::tryFrom($role) : null;
    }

    public function isSitePublished(): bool
    {
        return $this->site_published_at !== null;
    }

    public function shortName(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        return implode(' ', array_slice($words, 0, 2));
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        return mb_strtoupper(implode('', array_map(fn (string $word): string => mb_substr($word, 0, 1), array_slice($words, 0, 2))));
    }

    /** The business type's label (config/business.php), falling back to the old category names. */
    public function categoryLabel(): string
    {
        if ($this->business_type) {
            return app(BusinessTypes::class)->label($this->business_type);
        }

        return isset(self::CATEGORIES[$this->category]) ? __(self::CATEGORIES[$this->category]) : ucfirst($this->category);
    }

    public function isSetupComplete(): bool
    {
        return $this->setup_completed_at !== null;
    }

    public function creditBalance(): int
    {
        return (int) ($this->creditTransactions()->latest('id')->value('balance_after') ?? 0);
    }

    public function walletBalancePaise(): int
    {
        return (int) ($this->walletTransactions()->latest('id')->value('balance_after_paise') ?? 0);
    }
}
