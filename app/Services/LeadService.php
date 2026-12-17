<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Shop;
use Illuminate\Support\Str;

/**
 * One contact list for leads and customers: finds people by phone, records WhatsApp consent, marks
 * them contacted, builds tel / wa.me links and tells the owner when something new comes in.
 */
class LeadService
{
    /** Where a contact first came from. */
    public const SOURCES = ['website', 'offer', 'qr', 'walk_in', 'whatsapp', 'call', 'instagram', 'meta_ad', 'referral', 'google', 'imported', 'manual'];

    /** Statuses a lead can still move out of; won and lost are closed. */
    public const OPEN_STATUSES = ['new', 'contacted', 'interested'];

    /**
     * A 10-digit Indian mobile number from whatever was typed (+91, 0, spaces, dashes), or null.
     */
    public static function normalisePhone(?string $raw): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $raw);
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return preg_match('/^[6-9]\d{9}$/', $digits) ? $digits : null;
    }

    /**
     * Finds the shop's contact with this phone or creates a new lead. An existing contact keeps its
     * status unless it was lost (then it is a new lead again); a missing name or birthday is filled in.
     *
     * @param  array{birthday?: string|null, interest?: string|null}  $extra
     */
    public function findOrCreate(Shop $shop, string $phone, ?string $name, string $source, array $extra = []): Customer
    {
        $name = Str::limit(trim((string) $name), 80, '') ?: null;
        $customer = $shop->customers()->where('phone', $phone)->first();

        if ($customer === null) {
            return $shop->customers()->create([
                'name' => $name ?? __('Customer :digits', ['digits' => substr($phone, -4)], $this->ownerLocale($shop)),
                'phone' => $phone,
                'status' => 'new',
                'stage' => 'new',
                'visits' => 0,
                'source' => $source,
                'birthday' => $extra['birthday'] ?? null,
                'interest' => $extra['interest'] ?? null,
                'whatsapp_consent' => false,
            ]);
        }

        if ($customer->status === 'lost') {
            $customer->status = 'new';
        }
        if ($name !== null && blank($customer->name)) {
            $customer->name = $name;
        }
        if (! empty($extra['birthday']) && $customer->birthday === null) {
            $customer->birthday = $extra['birthday'];
        }
        if (! empty($extra['interest'])) {
            $customer->interest = $extra['interest'];
        }
        $customer->save();

        return $customer;
    }

    /**
     * Records that the person agreed to WhatsApp offers, with where and the exact words they saw.
     */
    public function recordConsent(Customer $customer, string $source, string $text): void
    {
        $customer->forceFill([
            'whatsapp_consent' => true,
            'consent_at' => now(),
            'consent_source' => $source,
            'consent_text' => Str::limit($text, 250, ''),
            'opted_out_at' => null,
        ])->save();
    }

    /**
     * Stops offers to the person: consent is stored as false and the time they opted out is kept.
     */
    public function recordOptOut(Customer $customer): void
    {
        $customer->forceFill([
            'whatsapp_consent' => false,
            'opted_out_at' => $customer->whatsapp_consent || $customer->opted_out_at === null ? now() : $customer->opted_out_at,
        ])->save();
    }

    /**
     * The owner called or messaged the person: stamps the time and moves a new lead on.
     */
    public function markContacted(Customer $customer): void
    {
        $customer->last_contacted_at = now();
        if ($customer->status === 'new') {
            $customer->status = 'contacted';
        }
        $customer->save();
    }

    /**
     * Adds a line to the owner's notifications, written in the owner's language.
     */
    public function notifyOwner(Shop $shop, string $kind, string $title, ?string $body, string $link): void
    {
        $shop->feed()->create([
            'kind' => $kind,
            'title' => Str::limit($title, 180),
            'body' => $body === null ? null : Str::limit($body, 240),
            'link' => $link,
            'created_at' => now(),
        ]);
    }

    public function ownerLocale(Shop $shop): string
    {
        $locale = $shop->owner?->locale;

        return in_array($locale, ConsentText::LANGUAGES, true) ? $locale : app()->getLocale();
    }

    /**
     * The language to greet a customer in: the shop's first language.
     */
    public static function customerLocale(Shop $shop): string
    {
        return ConsentText::language($shop);
    }

    public static function statusLabel(?string $status): ?string
    {
        return $status === null ? null : __("lead.{$status}");
    }

    public static function sourceLabel(?string $source): ?string
    {
        return $source === null ? null : __("source.{$source}");
    }

    public static function telLink(?string $phone): ?string
    {
        $phone = self::normalisePhone($phone);

        return $phone === null ? null : "tel:+91{$phone}";
    }

    public static function whatsappLink(?string $phone, string $text = ''): ?string
    {
        $phone = self::normalisePhone($phone);
        if ($phone === null) {
            return null;
        }

        return "https://wa.me/91{$phone}".($text !== '' ? '?text='.rawurlencode($text) : '');
    }

    /**
     * A short greeting the owner can send as is, in the shop's language.
     */
    public static function greeting(Shop $shop, ?string $name): string
    {
        $locale = self::customerLocale($shop);
        $first = self::firstName($name);
        $shopName = in_array($locale, ['hi', 'mr'], true) && filled($shop->name_local) ? $shop->name_local : $shop->name;

        return __('Namaste :name, this is :shop.', ['name' => $first, 'shop' => $shopName], $locale);
    }

    /**
     * A reply to someone who sent an enquiry, in the shop's language.
     */
    public static function enquiryReply(Shop $shop, ?string $name): string
    {
        $locale = self::customerLocale($shop);
        $first = self::firstName($name);
        $shopName = in_array($locale, ['hi', 'mr'], true) && filled($shop->name_local) ? $shop->name_local : $shop->name;

        return __('Namaste :name, thank you for your enquiry at :shop.', ['name' => $first, 'shop' => $shopName], $locale);
    }

    /**
     * "Android · Chrome" from a user agent, enough to tell a phone from a computer.
     */
    public static function shortUserAgent(?string $agent): ?string
    {
        if (blank($agent)) {
            return null;
        }
        $device = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone') || str_contains($agent, 'iPad') => 'iPhone',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'Mac',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'Other',
        };
        $browser = match (true) {
            str_contains($agent, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'Firefox') => 'Firefox',
            str_contains($agent, 'Chrome') => 'Chrome',
            str_contains($agent, 'Safari') => 'Safari',
            default => null,
        };

        return $browser ? "{$device} · {$browser}" : $device;
    }

    private static function firstName(?string $name): string
    {
        $name = trim((string) $name);

        return $name === '' ? '' : explode(' ', $name)[0];
    }
}
