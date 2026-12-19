<?php

namespace App\Services;

use App\Exceptions\PlanLimitException;
use App\Models\ContentItem;
use App\Models\FreeGrant;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The Free plan: every account may make 7 posts for free, once. The allowance belongs to the
 * account (not the business), and an email, phone, device or network that already claimed it
 * cannot claim it again with another account.
 */
class FreePosts
{
    public const LIMIT = 7;

    /** Formats a Free business can make. */
    public const FORMATS = ['post', 'status'];

    /** How many accounts on one network may get free posts within 30 days (a shop's shared Wi-Fi). */
    public const PER_NETWORK = 2;

    /**
     * The account's allowance, created the first time it is needed. A refused grant has 0 posts.
     */
    public function grantFor(User $user, ?string $deviceId = null, ?string $ip = null): FreeGrant
    {
        $existing = FreeGrant::query()->where('user_id', $user->id)->first();
        if ($existing) {
            return $existing;
        }

        $keys = [
            'email_key' => EmailAddress::fingerprint(EmailAddress::key((string) $user->email)),
            'phone_key' => $user->phone ? EmailAddress::fingerprint((string) $user->phone) : null,
            'device_key' => filled($deviceId) ? EmailAddress::fingerprint((string) $deviceId) : null,
            'ip_key' => filled($ip) ? EmailAddress::fingerprint((string) $ip) : null,
        ];
        $claimed = fn (string $column): bool => $keys[$column] !== null
            && FreeGrant::query()->where($column, $keys[$column])->where('posts', '>', 0)->exists();

        $refusedBecause = match (true) {
            $claimed('email_key') => 'email',
            $claimed('phone_key') => 'phone',
            $claimed('device_key') => 'device',
            $keys['ip_key'] !== null && FreeGrant::query()
                ->where('ip_key', $keys['ip_key'])
                ->where('posts', '>', 0)
                ->where('created_at', '>=', now()->subDays(30))
                ->count() >= self::PER_NETWORK => 'network',
            default => null,
        };

        return FreeGrant::query()->create($keys + [
            'user_id' => $user->id,
            'posts' => $refusedBecause ? 0 : self::LIMIT,
            'refused_because' => $refusedBecause,
            'created_at' => now(),
        ]);
    }

    /**
     * Free posts the account has left. Accounts made before free grants existed count as granted.
     */
    public function left(User $user): int
    {
        $posts = FreeGrant::query()->where('user_id', $user->id)->value('posts') ?? self::LIMIT;

        return max(0, (int) $posts - (int) $user->free_posts_used);
    }

    /**
     * Pays for one post on a Free business with one free post. A post is paid once: after this its
     * credit price is 0, so approving, scheduling or sharing it later costs nothing.
     */
    public function use(Shop $shop, ContentItem $item, ?string $deviceId = null, ?string $ip = null): void
    {
        if ($item->credits <= 0) {
            return;
        }

        if (! in_array($item->type, self::FORMATS, true)) {
            throw PlanLimitException::freeFormat();
        }

        DB::transaction(function () use ($shop, $item, $deviceId, $ip): void {
            $owner = User::query()->whereKey($shop->owner_id)->lockForUpdate()->firstOrFail();
            $grant = $this->grantFor($owner, $deviceId, $ip);

            if ($grant->posts - $owner->free_posts_used <= 0) {
                throw PlanLimitException::freePostsUsed();
            }

            $owner->increment('free_posts_used');
            $item->credits = 0;
            if ($item->exists) {
                $item->save();
            }
        });
    }

    /**
     * Throws unless every given post can be paid with the free posts left.
     *
     * @param  iterable<ContentItem>  $items
     */
    public function ensureEnough(Shop $shop, iterable $items): void
    {
        $needed = 0;
        foreach ($items as $item) {
            if ($item->credits > 0) {
                if (! in_array($item->type, self::FORMATS, true)) {
                    throw PlanLimitException::freeFormat();
                }
                $needed++;
            }
        }

        if ($needed > 0 && $needed > $this->left($shop->owner)) {
            throw PlanLimitException::freePostsUsed();
        }
    }
}
