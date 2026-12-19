<?php

namespace App\Services;

use App\Exceptions\DikhoBackendException;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Client for dikho-backend's /api/v1 (designs, events, insights, shop sync). Every call carries the
 * platform's service token. Reads and idempotent writes are retried on connection errors; creating a
 * design is not (a queued job or the owner retries instead).
 */
class DikhoBackend
{
    private const MAX_IMAGE_BYTES = 15 * 1024 * 1024;

    public function isConfigured(): bool
    {
        return filled(config('services.dikho_backend.url')) && filled(config('services.dikho_backend.token'));
    }

    /**
     * @param  array<string, mixed>  $shop
     * @return array<string, mixed>
     */
    public function upsertShop(string $ref, array $shop): array
    {
        return $this->unwrap($this->send('put', 'shops/'.rawurlencode($ref), $shop, 'shop sync'), 'shop');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createCreative(array $payload): array
    {
        return $this->unwrap($this->send('post', 'creatives', $payload, 'design request'), 'creative');
    }

    /**
     * @param  list<string>  $photos  public URLs of the owner's own photos (at most 6)
     * @return array<string, mixed>
     */
    public function editCreative(string $id, string $instruction, array $photos = []): array
    {
        $body = ['instruction' => $instruction] + ($photos === [] ? [] : ['photos' => array_values($photos)]);

        return $this->unwrap($this->send('post', 'creatives/'.rawurlencode($id).'/edit', $body, 'design change'), 'creative');
    }

    /**
     * The owner's own changes to a finished design, applied without AI.
     *
     * @param  array{texts?: array<string, string>, visible?: array<string, bool>, photos?: array<string, string>, restore?: int}  $changes
     * @return array<string, mixed>
     */
    public function changeCreative(string $id, array $changes): array
    {
        return $this->unwrap($this->send('post', 'creatives/'.rawurlencode($id).'/change', $changes, 'design change'), 'creative');
    }

    /**
     * A signed link to the design in Creative Studio's live editor (view or edit mode).
     *
     * @return array{url: string, viewUrl: string, editUrl: string, origin: string, expiresAt: string, designId: string}
     */
    public function creativeCanvas(string $id): array
    {
        return $this->unwrap($this->send('post', 'creatives/'.rawurlencode($id).'/canvas', [], 'live editor link'), 'canvas');
    }

    /**
     * Takes over what the owner saved in the live editor.
     *
     * @return array<string, mixed>
     */
    public function syncCreative(string $id): array
    {
        return $this->unwrap($this->send('post', 'creatives/'.rawurlencode($id).'/sync', [], 'live editor save'), 'creative');
    }

    /**
     * What the owner can change on a finished design: each text and photo slot with its value.
     *
     * @return array<string, mixed>
     */
    public function creativeFields(string $id): array
    {
        return $this->unwrap($this->send('get', 'creatives/'.rawurlencode($id).'/fields', [], 'design fields'), 'fields');
    }

    /**
     * Other templates in the same format that suit the design.
     *
     * @return list<array<string, mixed>>
     */
    public function creativeLooks(string $id, int $limit = 6): array
    {
        $json = $this->send('get', 'creatives/'.rawurlencode($id).'/looks', ['limit' => $limit], 'other looks');

        return array_values(array_filter((array) ($json['data'] ?? []), 'is_array'));
    }

    /**
     * A template's preview picture.
     *
     * @return array{body: string, type: string}
     */
    public function templatePreview(string $templateId): array
    {
        return $this->download(rtrim((string) config('services.dikho_backend.url'), '/').'/api/v1/templates/'.rawurlencode($templateId).'/preview');
    }

    /**
     * Makes another of the design options the current one.
     *
     * @return array<string, mixed>
     */
    public function selectCreative(string $id, string $designId): array
    {
        return $this->unwrap($this->send('post', 'creatives/'.rawurlencode($id).'/select', ['designId' => $designId], 'design choice'), 'creative');
    }

    /**
     * @return array<string, mixed>
     */
    public function creative(string $id, ?int $timeoutSeconds = null): array
    {
        return $this->unwrap($this->send('get', 'creatives/'.rawurlencode($id), [], 'design status', $timeoutSeconds), 'creative');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function events(CarbonInterface $from, CarbonInterface $to): array
    {
        $json = $this->send('get', 'events', ['from' => $from->toDateString(), 'to' => $to->toDateString()], 'events');

        return array_values(array_filter($json['data'] ?? [], 'is_array'));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function pushMetrics(string $ref, array $payload): void
    {
        $this->send('post', 'shops/'.rawurlencode($ref).'/metrics', $payload, 'metrics');
    }

    /**
     * AI business-type suggestions for setup (POST classify/business). One try, 6 seconds; null on any failure so
     * the caller keeps its keyword match. `$types` may be a list of {key, label, group} (label as text or per
     * language) or config('business.types') itself; empty = every type in the config.
     *
     * @param  array<int|string, mixed>  $types
     * @return list<array{type: string, confidence: float}>|null
     */
    public function classifyBusiness(string $name, ?string $about, ?string $city, array $types): ?array
    {
        $options = $this->typeOptions($types === [] ? (array) config('business.types', []) : $types);
        if (! $this->isConfigured() || trim($name) === '' || $options === []) {
            return null;
        }

        $locale = app()->getLocale();
        $json = $this->quiet('classify/business', array_filter([
            'name' => trim($name),
            'about' => filled($about) ? trim((string) $about) : null,
            'city' => filled($city) ? trim((string) $city) : null,
            'language' => in_array($locale, ['en', 'hi', 'mr'], true) ? $locale : null,
            'types' => $options,
        ], fn ($v): bool => $v !== null), 6, 'business type');

        if ($json === null || ! is_array($json['suggestions'] ?? null)) {
            return null;
        }

        $keys = array_column($options, 'key');
        $suggestions = [];
        foreach ($json['suggestions'] as $item) {
            $type = is_array($item) ? (string) ($item['type'] ?? '') : '';
            if (in_array($type, $keys, true) && ! isset($suggestions[$type])) {
                $suggestions[$type] = ['type' => $type, 'confidence' => round(max(0.0, min(1.0, (float) ($item['confidence'] ?? 0))), 2)];
            }
        }

        return array_slice(array_values($suggestions), 0, 3);
    }

    /**
     * AI-written starter website text (POST sites/copy). One try, 25 seconds; null on any failure so the caller
     * keeps its template text. `$shop` is the shop's attributes (name, city, area, since_year, about?, products?:
     * list of names or {name}).
     *
     * @param  array<string, mixed>  $shop
     * @return array{tagline: string, about: string, highlights: list<array{title: string, text: string}>, steps: list<array{title: string, text: string}>, faqs: list<array{q: string, a: string}>, services: list<array{name: string, detail: string}>}|null
     */
    public function siteCopy(array $shop, string $type, string $language): ?array
    {
        $name = trim((string) ($shop['name'] ?? ''));
        if (! $this->isConfigured() || $name === '' || trim($type) === '') {
            return null;
        }

        $types = app(BusinessTypes::class);
        $products = array_values(array_unique(array_filter(array_map(
            fn ($p): string => mb_substr(trim((string) (is_array($p) ? ($p['name'] ?? '') : (is_scalar($p) ? $p : ''))), 0, 120),
            array_slice((array) ($shop['products'] ?? []), 0, 60),
        ), fn (string $p): bool => $p !== '')));
        $since = filter_var($shop['since_year'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1800, 'max_range' => 2100]]);
        $text = fn (mixed $v, int $max): ?string => is_string($v) && trim($v) !== '' ? mb_substr(trim($v), 0, $max) : null;

        $json = $this->quiet('sites/copy', [
            'business' => array_filter([
                'name' => mb_substr($name, 0, 160),
                'type' => $type,
                'typeLabel' => $types->exists($type) ? $types->label($type, 'en') : null,
                'group' => $types->groupOf($type),
                'city' => $text($shop['city'] ?? null, 80),
                'area' => $text($shop['area'] ?? null, 120),
                'since_year' => $since === false ? null : $since,
                'products' => $products,
                'about' => $text($shop['about'] ?? null, 2000),
            ], fn ($v): bool => $v !== null && $v !== []),
            'language' => in_array($language, ['en', 'hi', 'mr'], true) ? $language : 'en',
        ], 25, 'website text');

        if ($json === null || ! is_string($json['tagline'] ?? null) || ! is_string($json['about'] ?? null)) {
            return null;
        }

        $pairs = fn (string $field, string $a, string $b): array => array_values(array_filter(array_map(
            fn (array $item): array => [$a => trim((string) ($item[$a] ?? '')), $b => trim((string) ($item[$b] ?? ''))],
            array_filter((array) ($json[$field] ?? []), 'is_array'),
        ), fn (array $item): bool => $item[$a] !== ''));

        return [
            'tagline' => trim($json['tagline']),
            'about' => trim($json['about']),
            'highlights' => $pairs('highlights', 'title', 'text'),
            'steps' => $pairs('steps', 'title', 'text'),
            'faqs' => $pairs('faqs', 'q', 'a'),
            'services' => $pairs('services', 'name', 'detail'),
        ];
    }

    /**
     * Downloads a finished design. Only from dikho-backend's own host or over https.
     *
     * @return array{body: string, type: string}
     */
    public function download(string $url): array
    {
        $base = parse_url((string) config('services.dikho_backend.url')) ?: [];
        $target = parse_url($url) ?: [];

        // dikho-backend writes its own address into picture links (its APP_URL: a LAN address, localhost, …), which
        // need not match how this app reaches it. An http link to its /storage/ files is fetched from the address
        // configured here instead of being refused; https links (a CDN) are left as they are.
        $path = (string) ($target['path'] ?? '');
        $sameHost = strtolower((string) ($target['host'] ?? '')) === strtolower((string) ($base['host'] ?? ''))
            && ($target['port'] ?? null) === ($base['port'] ?? null);
        if (! $sameHost && strtolower((string) ($target['scheme'] ?? '')) === 'http' && str_starts_with($path, '/storage/') && ! str_contains($path, '..') && ($base['host'] ?? '') !== '') {
            $url = rtrim((string) config('services.dikho_backend.url'), '/').$path.(isset($target['query']) ? '?'.$target['query'] : '');
            $target = parse_url($url) ?: [];
        }
        $baseScheme = strtolower((string) ($base['scheme'] ?? ''));
        $targetScheme = strtolower((string) ($target['scheme'] ?? ''));
        $basePort = $base['port'] ?? ($baseScheme === 'https' ? 443 : 80);
        $targetPort = $target['port'] ?? ($targetScheme === 'https' ? 443 : 80);
        $sameOrigin = $targetScheme === $baseScheme
            && strtolower((string) ($target['host'] ?? '')) === strtolower((string) ($base['host'] ?? ''))
            && $targetPort === $basePort;

        if (($target['host'] ?? '') === '' || isset($target['user']) || isset($target['pass']) || (! $sameOrigin && $targetScheme !== 'https')) {
            throw new DikhoBackendException("dikho-backend image: refusing to download from {$url}");
        }

        try {
            $request = Http::connectTimeout(3)
                ->timeout(30)
                ->withoutRedirecting();

            if ($sameOrigin) {
                $request = $request->withToken((string) config('services.dikho_backend.token'));
            }

            $response = $request
                ->retry([500, 2000], 0, fn ($e): bool => $e instanceof ConnectionException, throw: false)
                ->get($url);
        } catch (ConnectionException $e) {
            throw new DikhoBackendException("dikho-backend image: {$e->getMessage()}", null, $e);
        }

        // the backend has no public/storage link (403 from its signed-file route, or 404): the same file through the API
        $tPath = (string) ($target['path'] ?? '');
        if ($sameOrigin && in_array($response->status(), [403, 404], true) && str_starts_with($tPath, '/storage/creatives/') && ! str_contains($tPath, '..')) {
            try {
                $response = Http::connectTimeout(3)->timeout(30)->withoutRedirecting()
                    ->withToken((string) config('services.dikho_backend.token'))
                    ->get(rtrim((string) config('services.dikho_backend.url'), '/').'/api/v1/files/'.substr($tPath, strlen('/storage/')));
            } catch (ConnectionException $e) {
                throw new DikhoBackendException("dikho-backend image: {$e->getMessage()}", null, $e);
            }
        }

        if (! $response->successful()) {
            throw DikhoBackendException::fromResponse('image', $response);
        }

        $type = strtolower(trim(explode(';', (string) $response->header('Content-Type'))[0]));
        if (! str_starts_with($type, 'image/') || strlen($response->body()) > self::MAX_IMAGE_BYTES) {
            throw new DikhoBackendException("dikho-backend image: not an image or too large ({$type})", $response->status());
        }

        return ['body' => $response->body(), 'type' => $type];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function send(string $method, string $path, array $data, string $what, ?int $timeoutSeconds = null): array
    {
        if (! $this->isConfigured()) {
            throw DikhoBackendException::notConfigured();
        }

        $request = $this->request();
        if ($timeoutSeconds !== null) {
            // A short check (polling): one quick try, no retries.
            $request = $request->connectTimeout(min(2, $timeoutSeconds))->timeout($timeoutSeconds);
        } elseif (in_array($method, ['get', 'put', 'delete'], true)) {
            $request = $request->retry([200, 800], 0, fn ($e): bool => $e instanceof ConnectionException, throw: false);
        }

        try {
            /** @var Response $response */
            $response = $request->{$method}($path, $data);
        } catch (ConnectionException $e) {
            throw new DikhoBackendException("dikho-backend {$what}: {$e->getMessage()}", null, $e);
        }

        if ($response->failed()) {
            throw DikhoBackendException::fromResponse($what, $response);
        }

        return (array) ($response->json() ?? []);
    }

    /**
     * A POST for optional AI help: no retries, its own timeout, null instead of an exception.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private function quiet(string $path, array $data, int $timeoutSeconds, string $what): ?array
    {
        try {
            $response = $this->request()->connectTimeout(2)->timeout($timeoutSeconds)->post($path, $data);
        } catch (Throwable $e) {
            Log::info("dikho-backend {$what}: {$e->getMessage()}");

            return null;
        }

        if ($response->failed()) {
            Log::info("dikho-backend {$what}: HTTP {$response->status()} ".($response->json('code') ?? ''));

            return null;
        }

        $json = $response->json();

        return is_array($json) ? $json : null;
    }

    /**
     * Business types as the backend expects them: [{key, label (English), group}].
     *
     * @param  array<int|string, mixed>  $types
     * @return list<array{key: string, label: string, group: string}>
     */
    private function typeOptions(array $types): array
    {
        $options = [];
        foreach ($types as $index => $type) {
            if (! is_array($type)) {
                continue;
            }
            $key = (string) ($type['key'] ?? (is_string($index) ? $index : ''));
            $label = $type['label'] ?? $key;
            $label = is_array($label) ? (string) ($label['en'] ?? reset($label) ?: $key) : (string) $label;
            if ($key === '' || isset($options[$key])) {
                continue;
            }
            $options[$key] = ['key' => mb_substr($key, 0, 60), 'label' => mb_substr($label, 0, 120), 'group' => mb_substr((string) ($type['group'] ?? ''), 0, 80)];
        }

        return array_values($options);
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.dikho_backend.url'), '/').'/api/v1')
            ->withToken((string) config('services.dikho_backend.token'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout(3)
            ->timeout(max(3, (int) config('services.dikho_backend.timeout', 15)));
    }

    /**
     * Resources may answer {"creative": …}, {"data": …} or the object itself.
     *
     * @param  array<string, mixed>  $json
     * @return array<string, mixed>
     */
    private function unwrap(array $json, string $key): array
    {
        $value = $json[$key] ?? $json['data'] ?? $json;

        return is_array($value) ? $value : [];
    }
}
