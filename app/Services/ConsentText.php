<?php

namespace App\Services;

use App\Models\Shop;

/**
 * The exact sentence a visitor agrees to when they tick "send me offers" on a shop's website. The
 * public site shows it and the enquiry form stores the same words with the consent, so the record
 * always says what the person actually saw. Doctors, clinics and advocates may not promote with offers
 * (SiteRules), so their sentence asks for updates only.
 */
class ConsentText
{
    public const LANGUAGES = ['en', 'hi', 'mr'];

    /**
     * The consent sentence in the given language (en|hi|mr); defaults to the shop's first language.
     */
    public static function for(Shop $shop, ?string $language = null): string
    {
        $language = self::language($shop, $language);
        $name = in_array($language, ['hi', 'mr'], true) && filled($shop->name_local) ? $shop->name_local : $shop->name;

        if (app(SiteRules::class)->covers('no_offers', (string) $shop->business_type)) {
            return match ($language) {
                'hi' => "हाँ, {$name} मुझे WhatsApp पर जानकारी भेज सकते हैं। STOP भेजकर इसे कभी भी बंद किया जा सकता है।",
                'mr' => "हो, {$name} मला WhatsApp वर माहिती पाठवू शकतात. STOP पाठवून हे कधीही बंद करता येईल.",
                default => "Yes, {$name} may send me updates on WhatsApp. I can stop them any time by replying STOP.",
            };
        }

        return match ($language) {
            'hi' => "हाँ, {$name} मुझे WhatsApp पर ऑफ़र और नई जानकारी भेज सकते हैं। STOP भेजकर इन्हें कभी भी बंद किया जा सकता है।",
            'mr' => "हो, {$name} मला WhatsApp वर ऑफर आणि नवीन माहिती पाठवू शकतात. STOP पाठवून हे कधीही बंद करता येईल.",
            default => "Yes, {$name} may send me offers and updates on WhatsApp. I can stop them any time by replying STOP.",
        };
    }

    /**
     * The language to use: the asked one when the site is shown in it, else the shop's first language.
     */
    public static function language(Shop $shop, ?string $language = null): string
    {
        $languages = array_values(array_intersect($shop->languages ?? ['en'], self::LANGUAGES)) ?: ['en'];

        return in_array($language, $languages, true) ? $language : $languages[0];
    }
}
