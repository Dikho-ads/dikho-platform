<?php

namespace App\Services;

use App\Models\Shop;

/**
 * Fills a shop's website text with starter copy for its business type, in the shop's first language
 * (config/site_copy.php, one entry per business group with per-type overrides). The fields that
 * still hold starter or AI text are remembered in `site._starter`; once the owner edits a field it
 * leaves that list and is never replaced again.
 */
class StarterSite
{
    /** The text fields the starter copy covers. */
    public const FIELDS = ['tagline', 'about', 'highlights', 'services', 'steps', 'faqs', 'enquiry_prompt'];

    /** Used when config/site_copy.php has no entry for the group yet. */
    private const GENERIC = [
        'en' => [
            'tagline' => 'Your local choice in {city}',
            'about' => '{shop} in {place} is a local business that people around here trust. Call or message us and we will be happy to help.',
            'about_years' => 'We have been serving customers here for {years} years.',
            'highlights' => [
                ['title' => 'Clear and honest', 'text' => 'We tell you plainly what you can expect before you decide.'],
                ['title' => 'Simple to reach', 'text' => 'Call or WhatsApp us any time during opening hours.'],
                ['title' => 'Right here in {city}', 'text' => 'Close to home, so it is easy to visit and easy to come back.'],
            ],
            'steps' => [
                ['title' => 'Tell us what you need', 'text' => 'Call or WhatsApp us and tell us what you are looking for.'],
                ['title' => 'We guide you', 'text' => 'We explain the options in simple words.'],
                ['title' => 'You decide', 'text' => 'Choose what suits you and your budget.'],
            ],
            'faqs' => [
                ['q' => 'How can I contact you?', 'a' => 'Call or WhatsApp us, or fill the form on this page and we will get back to you.'],
                ['q' => 'Where are you located?', 'a' => 'You will find our address and a map on this page. Tap Get directions to reach us.'],
            ],
            'services' => [],
            'enquiry_prompt' => 'What are you looking for?',
        ],
        'hi' => [
            'tagline' => '{city} में आपका अपना भरोसेमंद ठिकाना',
            'about' => '{place} में {shop} एक स्थानीय बिज़नेस है, जिस पर आस-पास के लोग भरोसा करते हैं। हमें कॉल या मैसेज कीजिए, हमें आपकी मदद करके खुशी होगी।',
            'about_years' => 'हम {years} साल से यहाँ ग्राहकों की सेवा कर रहे हैं।',
            'highlights' => [
                ['title' => 'साफ़ और ईमानदार', 'text' => 'फ़ैसला लेने से पहले हम सब कुछ सीधे-सीधे बता देते हैं।'],
                ['title' => 'संपर्क करना आसान', 'text' => 'खुलने के समय में कभी भी कॉल या WhatsApp कीजिए।'],
                ['title' => '{city} में ही', 'text' => 'घर के पास, इसलिए आना भी आसान और दोबारा आना भी।'],
            ],
            'steps' => [
                ['title' => 'अपनी ज़रूरत बताइए', 'text' => 'कॉल या WhatsApp करके बताइए कि आपको क्या चाहिए।'],
                ['title' => 'हम समझाते हैं', 'text' => 'हम आसान शब्दों में सारे विकल्प बताते हैं।'],
                ['title' => 'फ़ैसला आपका', 'text' => 'जो आपको और आपके बजट को ठीक लगे, वही चुनिए।'],
            ],
            'faqs' => [
                ['q' => 'आपसे संपर्क कैसे करें?', 'a' => 'हमें कॉल या WhatsApp कीजिए, या इस पेज का फ़ॉर्म भर दीजिए। हम आपसे संपर्क करेंगे।'],
                ['q' => 'आपकी दुकान कहाँ है?', 'a' => 'हमारा पता और नक्शा इसी पेज पर है। रास्ता देखें दबाकर हम तक पहुँचिए।'],
            ],
            'services' => [],
            'enquiry_prompt' => 'आपको क्या चाहिए?',
        ],
        'mr' => [
            'tagline' => '{city} मधील तुमचं हक्काचं ठिकाण',
            'about' => '{place} येथील {shop} हा आजूबाजूचे लोक विश्वास ठेवतात असा स्थानिक व्यवसाय आहे. आम्हाला कॉल किंवा मेसेज करा, तुम्हाला मदत करायला आम्हाला आनंद होईल.',
            'about_years' => 'आम्ही {years} वर्षांपासून इथे ग्राहकांची सेवा करत आहोत.',
            'highlights' => [
                ['title' => 'स्पष्ट आणि प्रामाणिक', 'text' => 'निर्णय घेण्याआधी आम्ही सगळं सरळ सांगतो.'],
                ['title' => 'संपर्क करणं सोपं', 'text' => 'उघडण्याच्या वेळेत केव्हाही कॉल किंवा WhatsApp करा.'],
                ['title' => '{city} मध्येच', 'text' => 'घराजवळ, त्यामुळे येणं सोपं आणि पुन्हा येणंही.'],
            ],
            'steps' => [
                ['title' => 'तुम्हाला काय हवं ते सांगा', 'text' => 'कॉल किंवा WhatsApp करून तुम्हाला काय हवं आहे ते सांगा.'],
                ['title' => 'आम्ही समजावून सांगतो', 'text' => 'सगळे पर्याय आम्ही सोप्या शब्दांत सांगतो.'],
                ['title' => 'निर्णय तुमचा', 'text' => 'तुम्हाला आणि तुमच्या बजेटला जे योग्य वाटेल ते निवडा.'],
            ],
            'faqs' => [
                ['q' => 'तुमच्याशी संपर्क कसा करायचा?', 'a' => 'आम्हाला कॉल किंवा WhatsApp करा, किंवा या पानावरचा फॉर्म भरा. आम्ही तुम्हाला संपर्क करू.'],
                ['q' => 'तुमचं दुकान कुठे आहे?', 'a' => 'आमचा पत्ता आणि नकाशा याच पानावर आहे. रस्ता पाहा दाबून आमच्यापर्यंत या.'],
            ],
            'services' => [],
            'enquiry_prompt' => 'तुम्हाला काय हवं आहे?',
        ],
    ];

    public function __construct(private BusinessTypes $types) {}

    /**
     * Writes starter copy into the fields that are empty or still starter text. Returns true when the
     * site changed. `$force` also replaces text the owner edited.
     */
    public function fill(Shop $shop, bool $force = false): bool
    {
        return $this->apply($shop, $this->copyFor($shop), $force);
    }

    /**
     * Merges generated copy (AI) into the fields that are empty or still starter text.
     *
     * @param  array<string, mixed>  $copy  tagline, about, highlights, steps, faqs, services
     */
    public function applyCopy(Shop $shop, array $copy): bool
    {
        $fields = [];
        foreach (['tagline', 'about', 'highlights', 'steps', 'faqs'] as $field) {
            if (! empty($copy[$field])) {
                $fields[$field] = $copy[$field];
            }
        }
        if (! empty($copy['services'])) {
            $fields['services'] = array_map(fn (array $s): array => ['name' => $s['name'], 'detail' => $s['detail'] ?? '', 'price' => null], $copy['services']);
        }

        return $this->apply($shop, $fields, false);
    }

    /**
     * Whether any field still holds starter text (so generated copy may replace it).
     */
    public function hasStarterFields(Shop $shop): bool
    {
        $site = $shop->site ?? [];

        return ($site['_starter'] ?? []) !== [] || collect(self::FIELDS)->contains(fn (string $f): bool => blank($site[$f] ?? null));
    }

    /**
     * The starter copy for the shop's type and first language, placeholders filled in.
     *
     * @return array<string, mixed>
     */
    public function copyFor(Shop $shop): array
    {
        $language = ConsentText::language($shop);
        $type = $shop->business_type ?: BusinessTypes::DEFAULT_TYPE;
        $group = $shop->main_category ?: ($this->types->groupOf($type) ?? 'services');

        $entry = config("site_copy.{$group}");
        $copy = is_array($entry) ? ($entry[$language] ?? $entry['en'] ?? null) : null;
        if (! is_array($copy)) {
            $copy = self::GENERIC[$language];
        } elseif (is_array($entry['types'][$type][$language] ?? null)) {
            $copy = array_replace($copy, $entry['types'][$type][$language]);
        }

        $years = $shop->since_year ? max(1, now()->year - $shop->since_year) : null;
        if ($years !== null && ! empty($copy['about_years'])) {
            $copy['about'] = rtrim($copy['about']).' '.$copy['about_years'];
        }
        unset($copy['about_years']);

        $copy = $this->replace(array_intersect_key($copy, array_flip(self::FIELDS)), $this->placeholders($shop, $language, $years));
        $copy['services'] = array_map(fn (array $s): array => ['name' => $s['name'], 'detail' => $s['detail'] ?? '', 'price' => null], $copy['services'] ?? []);

        return $copy;
    }

    /**
     * Marks fields as written by the owner so starter copy never replaces them.
     *
     * @param  array<string, mixed>  $site
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    public static function markEdited(array $site, array $fields): array
    {
        $site['_starter'] = array_values(array_diff($site['_starter'] ?? [], $fields));

        return $site;
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function apply(Shop $shop, array $fields, bool $force): bool
    {
        $site = $shop->site ?? [];
        $starter = $site['_starter'] ?? [];
        $changed = false;

        foreach ($fields as $field => $value) {
            if (! in_array($field, self::FIELDS, true) || blank($value)) {
                continue;
            }
            if ($force || blank($site[$field] ?? null) || in_array($field, $starter, true)) {
                if (($site[$field] ?? null) !== $value) {
                    $site[$field] = $value;
                    $changed = true;
                }
                $starter[] = $field;
            }
        }

        $site['_starter'] = array_values(array_unique($starter));
        if ($changed || ($shop->site['_starter'] ?? []) !== $site['_starter']) {
            $shop->forceFill(['site' => $site])->save();
        }

        return $changed;
    }

    /**
     * @return array<string, string>
     */
    private function placeholders(Shop $shop, string $language, ?int $years): array
    {
        $place = implode(', ', array_filter([trim((string) $shop->area), trim((string) $shop->city)], fn (string $p): bool => $p !== ''));
        $fallback = [
            'en' => ['place' => 'your neighbourhood', 'city' => 'town'],
            'hi' => ['place' => 'आपके इलाके', 'city' => 'शहर'],
            'mr' => ['place' => 'तुमचा परिसर', 'city' => 'शहर'],
        ][$language];
        $city = trim((string) $shop->city);

        return [
            '{shop}' => trim($shop->name),
            '{place}' => $place !== '' ? $place : $fallback['place'],
            '{city}' => $city !== '' ? $city : $fallback['city'],
            '{years}' => (string) ($years ?? ''),
        ];
    }

    /**
     * @param  array<int|string, mixed>  $value
     * @param  array<string, string>  $replacements
     * @return array<int|string, mixed>
     */
    private function replace(array $value, array $replacements): array
    {
        return array_map(fn ($item) => is_array($item) ? $this->replace($item, $replacements) : (is_string($item) ? strtr($item, $replacements) : $item), $value);
    }
}
