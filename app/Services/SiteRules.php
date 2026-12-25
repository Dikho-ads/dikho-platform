<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Shop;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * The details the law asks a business to show on its website, and what its trade may not show (config/site_rules.php).
 */
class SiteRules
{
    /** Company Identification Number, or an LLP's number. */
    private const CIN = '/^(?:[LU]\d{5}[A-Z]{2}\d{4}[A-Z]{3}\d{6}|[A-Z]{3}-?\d{4})$/';

    public function __construct(private BusinessTypes $types) {}

    /**
     * Whether a rule covers this type of business.
     */
    public function covers(string $rule, string $type): bool
    {
        $keys = (array) config("site_rules.{$rule}", []);

        return in_array($type, $keys, true) || in_array('group:'.$this->types->groupOf($type), $keys, true);
    }

    /**
     * What the editor asks for and why, for this shop's type.
     *
     * @return array{fssai: bool, rera: bool, finance: bool, rates: bool, people: bool, reviews: bool, offers: bool, missing: list<string>}
     */
    public function forShop(Shop $shop): array
    {
        $type = $this->type($shop);
        $site = $shop->site ?? [];
        $has = [
            'fssai' => filled($site['legal']['fssai'] ?? null),
            'rera' => ! empty($site['legal']['rera']),
            'rates' => ! empty($site['rates']),
            'people' => ! empty($site['people']),
        ];

        return [
            'fssai' => $this->covers('fssai', $type),
            'rera' => $this->covers('rera', $type),
            'finance' => $this->covers('finance', $type),
            'rates' => $this->covers('rates', $type),
            'people' => $this->covers('people', $type),
            'reviews' => ! $this->covers('no_reviews', $type),
            'offers' => ! $this->covers('no_offers', $type),
            'missing' => array_keys(array_filter($has, fn (bool $filled, string $rule): bool => ! $filled && $this->covers("required.{$rule}", $type), ARRAY_FILTER_USE_BOTH)),
        ];
    }

    /**
     * The legal details the public page shows: nothing empty, and RERA and finance only where they fit the type.
     *
     * @param  Collection<int, Media>  $media
     * @return array<string, mixed>
     */
    public function publicLegal(Shop $shop, Collection $media): array
    {
        $type = $this->type($shop);
        $legal = $this->clean($shop->site['legal'] ?? []);
        $company = array_filter($legal['company'] ?? []);

        return [
            'fssai' => $legal['fssai'],
            'fssai_logo' => $legal['fssai'] !== null ? $this->logo($legal['fssai_logo_id'], $media)?->url() : null,
            'rera' => $this->covers('rera', $type) ? $legal['rera'] : [],
            'rera_site' => $this->covers('rera', $type) && $legal['rera'] !== [] ? $legal['rera_site'] : null,
            'finance' => $this->covers('finance', $type) ? (array_filter($legal['finance']) ?: null) : null,
            'grievance' => array_filter($legal['grievance']) ?: null,
            'company' => $company ?: null,
            'certificates' => array_map(fn (array $c): array => array_diff_key($c, ['logo_id' => true]), $this->withLogos($legal['certificates'], $media)),
        ];
    }

    /**
     * The saved legal details for the editor, with each certificate's logo.
     *
     * @param  Collection<int, Media>  $media
     * @return array<string, mixed>
     */
    public function savedLegal(Shop $shop, Collection $media): array
    {
        $legal = $this->clean($shop->site['legal'] ?? []);
        $legal['certificates'] = $this->withLogos($legal['certificates'], $media);
        $logo = $this->logo($legal['fssai_logo_id'], $media);
        $legal['fssai_logo_id'] = $logo?->id;
        $legal['fssai_logo'] = $logo?->url();

        return $legal;
    }

    /**
     * @param  list<array{kind: string, name: ?string, number: ?string, url: ?string, logo_id: ?int}>  $certificates
     * @param  Collection<int, Media>  $media
     * @return list<array{kind: string, name: ?string, number: ?string, url: ?string, logo_id: ?int, logo: ?string}>
     */
    private function withLogos(array $certificates, Collection $media): array
    {
        return array_map(function (array $certificate) use ($media): array {
            $logo = $this->logo($certificate['logo_id'], $media);

            return [...$certificate, 'logo_id' => $logo?->id, 'logo' => $logo?->url()];
        }, $certificates);
    }

    /**
     * @param  Collection<int, Media>  $media
     */
    private function logo(?int $id, Collection $media): ?Media
    {
        return $id === null ? null : $media->firstWhere('id', $id);
    }

    /**
     * @param  mixed  $legal  the legal details as sent: the form of a certificate's number depends on its kind
     * @return array<string, mixed>
     */
    public function validation(Shop $shop, mixed $legal = null): array
    {
        $ownLogo = Rule::exists('media', 'id')->where('shop_id', $shop->id)->where('kind', 'certificate');
        $patterns = [];
        foreach ((array) ($legal['certificates'] ?? []) as $i => $certificate) {
            $pattern = is_array($certificate) && is_string($certificate['kind'] ?? null) ? config('site_rules.certificates')[$certificate['kind']] ?? null : null;
            if ($pattern !== null) {
                $patterns["legal.certificates.{$i}.number"] = ['required', 'string', "regex:{$pattern}"];
            }
        }

        return $patterns + [
            'legal.certificates' => ['sometimes', 'array', 'max:12'],
            'legal.certificates.*.kind' => ['required', 'string', Rule::in(array_keys(config('site_rules.certificates')))],
            'legal.certificates.*.name' => ['nullable', 'required_if:legal.certificates.*.kind,other', 'string', 'max:80'],
            'legal.certificates.*.number' => ['nullable', 'string', 'max:60'],
            'legal.certificates.*.url' => ['nullable', 'url:http,https', 'max:300'],
            'legal.certificates.*.logo_id' => ['nullable', 'integer', $ownLogo],
            'legal' => ['sometimes', 'array'],
            'legal.fssai' => ['nullable', 'string', 'regex:/^[12]\d{13}$/'],
            'legal.fssai_logo_id' => ['nullable', 'integer', $ownLogo],
            'legal.rera' => ['sometimes', 'array', 'max:20'],
            'legal.rera.*.name' => ['nullable', 'string', 'max:80'],
            'legal.rera.*.number' => ['nullable', 'string', 'max:40'],
            'legal.rera.*.url' => ['nullable', 'url:http,https', 'max:300'],
            'legal.rera_site' => ['nullable', 'url:http,https', 'max:200'],
            'legal.finance' => ['sometimes', 'array'],
            'legal.finance.sebi' => ['nullable', 'string', 'max:40'],
            'legal.finance.irdai' => ['nullable', 'string', 'max:40'],
            'legal.finance.amfi' => ['nullable', 'string', 'max:20'],
            'legal.grievance' => ['sometimes', 'array'],
            'legal.grievance.name' => ['nullable', 'string', 'max:80'],
            'legal.grievance.phone' => ['nullable', 'string', 'max:20'],
            'legal.grievance.email' => ['nullable', 'email', 'max:120'],
            'legal.company' => ['sometimes', 'array'],
            'legal.company.name' => ['nullable', 'string', 'max:120'],
            'legal.company.cin' => ['nullable', 'string', 'regex:'.self::CIN],
            'legal.company.office' => ['nullable', 'string', 'max:300'],
            'legal.company.email' => ['nullable', 'email', 'max:120'],
            'legal.company.phone' => ['nullable', 'string', 'max:20'],
            'rates' => ['sometimes', 'array', 'max:80'],
            'rates.*.en' => ['nullable', 'string', 'max:100'],
            'rates.*.hi' => ['nullable', 'string', 'max:100'],
            'rates.*.mr' => ['nullable', 'string', 'max:100'],
            'rates.*.price' => ['nullable', 'string', 'max:40'],
            'people' => ['sometimes', 'array', 'max:20'],
            'people.*.name' => ['nullable', 'string', 'max:80'],
            'people.*.qualification' => ['nullable', 'string', 'max:120'],
            'people.*.registration' => ['nullable', 'string', 'max:60'],
            'people.*.timing' => ['nullable', 'string', 'max:80'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'legal.fssai.regex' => __('An FSSAI number has 14 digits and starts with 1 or 2.'),
            'legal.certificates.*.number.regex' => __('Check this number: it is not in the form this certificate has.'),
            'legal.certificates.*.name.required_if' => __('Write the name of the certificate.'),
            'legal.company.cin.regex' => __('Check the CIN: it has 21 letters and numbers, like U12345MH2020PTC123456.'),
        ];
    }

    /**
     * Fixes the shape of the legal details: every key present, texts trimmed, empty projects dropped.
     *
     * @return array{fssai: ?string, fssai_logo_id: ?int, rera: list<array{name: string, number: string, url: ?string}>, rera_site: ?string, finance: array<string, ?string>, grievance: array<string, ?string>, company: array<string, ?string>, certificates: list<array{kind: string, name: ?string, number: ?string, url: ?string, logo_id: ?int}>}
     */
    public function clean(mixed $value): array
    {
        $value = is_array($value) ? $value : [];
        $pick = fn (string $part, array $keys): array => array_combine($keys, array_map(fn (string $key): ?string => $this->text($value[$part][$key] ?? null), $keys));

        return [
            'fssai' => $this->text($value['fssai'] ?? null),
            'fssai_logo_id' => empty($value['fssai_logo_id']) ? null : (int) $value['fssai_logo_id'],
            'rera' => $this->rows($value['rera'] ?? [], 'number', ['name', 'number', 'url'], ['url']),
            'rera_site' => $this->text($value['rera_site'] ?? null),
            'finance' => $pick('finance', ['sebi', 'irdai', 'amfi']),
            'grievance' => $pick('grievance', ['name', 'phone', 'email']),
            'company' => $pick('company', ['name', 'cin', 'office', 'email', 'phone']),
            'certificates' => $this->certificates($value['certificates'] ?? []),
        ];
    }

    /**
     * Drops certificates that say nothing: a known one needs a number, a logo or a link, and one of the owner's own a name.
     *
     * @return list<array{kind: string, name: ?string, number: ?string, url: ?string, logo_id: ?int}>
     */
    private function certificates(mixed $value): array
    {
        $kinds = config('site_rules.certificates');
        $out = [];
        foreach (array_filter((array) $value, is_array(...)) as $row) {
            $kind = $row['kind'] ?? null;
            if (! is_string($kind) || ! array_key_exists($kind, $kinds)) {
                continue;
            }
            $certificate = [
                'kind' => $kind,
                'name' => $kind === 'other' ? $this->text($row['name'] ?? null) : null,
                'number' => $this->text($row['number'] ?? null),
                'url' => $this->text($row['url'] ?? null),
                'logo_id' => empty($row['logo_id']) ? null : (int) $row['logo_id'],
            ];
            if ($kind === 'other' ? $certificate['name'] !== null : ($certificate['number'] ?? $certificate['url'] ?? $certificate['logo_id']) !== null) {
                $out[] = $certificate;
            }
        }

        return $out;
    }

    /**
     * @return list<array{en: string, hi: string, mr: string, price: string}>
     */
    public function cleanRates(mixed $value): array
    {
        $rows = array_map(function (mixed $row): array {
            $names = array_map(fn (string $lang): string => trim((string) ($row[$lang] ?? '')), ['en' => 'en', 'hi' => 'hi', 'mr' => 'mr']);
            $price = trim((string) ($row['price'] ?? ''));

            return $names + ['price' => preg_match('/^\d[\d,.]*$/', $price) ? '₹'.$price : $price];
        }, array_filter((array) $value, is_array(...)));

        return array_values(array_filter($rows, fn (array $row): bool => $row['en'].$row['hi'].$row['mr'] !== '' && $row['price'] !== ''));
    }

    /**
     * @return list<array{name: string, qualification: string, registration: string, timing: string}>
     */
    public function cleanPeople(mixed $value): array
    {
        return $this->rows($value, 'name', ['name', 'qualification', 'registration', 'timing']);
    }

    /**
     * @param  list<string>  $keys
     * @param  list<string>  $nullable
     * @return list<array<string, ?string>>
     */
    private function rows(mixed $value, string $needed, array $keys, array $nullable = []): array
    {
        $out = [];
        foreach (array_filter((array) $value, is_array(...)) as $row) {
            if ($this->text($row[$needed] ?? null) === null) {
                continue;
            }
            $clean = [];
            foreach ($keys as $key) {
                $clean[$key] = $this->text($row[$key] ?? null) ?? (in_array($key, $nullable, true) ? null : '');
            }
            $out[] = $clean;
        }

        return $out;
    }

    private function type(Shop $shop): string
    {
        return $shop->business_type ?: BusinessTypes::DEFAULT_TYPE;
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
