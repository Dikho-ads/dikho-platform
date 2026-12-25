<?php

namespace App\Services;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Finds places in India for the shop's map pin: from words (area, city, pincode), from a Google Maps link and from
 * coordinates; and tells what stands at a point, so the owner can see whether the pin is right.
 *
 * Words are looked up on a server that speaks Nominatim's API (config services.places). The public one allows one
 * question a second for the whole platform and asks that answers are kept, so both are done here.
 */
class PlaceFinder
{
    /** Google Maps addresses that may be opened to see where they lead. Nothing else is ever opened. */
    private const LINK_HOSTS = [
        'maps.app.goo.gl', 'goo.gl', 'maps.google.com', 'www.google.com', 'google.com', 'maps.google.co.in', 'www.google.co.in',
        'google.co.in', 'consent.google.com',
    ];

    private const NUMBER = '(-?\d{1,3}\.\d+)';

    /**
     * @return array{places: list<array{title: string, detail: string|null, lat: float, lng: float, zoom: int, exact: bool}>, problem: string|null}
     *
     * @throws ConnectionException|RequestException|LockTimeoutException
     */
    public function find(string $query, string $lang): array
    {
        $query = trim($query);
        if ($point = $this->typedPoint($query)) {
            return ['places' => [$this->exact($point, '')], 'problem' => null];
        }
        if (preg_match('~https?://\S+~i', $query, $m) === 1) {
            return $this->fromLink($m[0], $lang);
        }
        $places = $this->search($query, $lang);

        return ['places' => $places, 'problem' => $places === [] ? 'none' : null];
    }

    /**
     * What stands at a point: a line to show the owner, and the pincode to compare with their address.
     *
     * @return array{line: string, pincode: string|null}|null
     *
     * @throws ConnectionException|RequestException|LockTimeoutException
     */
    public function near(float $lat, float $lng, string $lang): ?array
    {
        // About 11 metres: near enough for a street name, and answers can be used again.
        $found = $this->ask('reverse', ['lat' => number_format($lat, 4, '.', ''), 'lon' => number_format($lng, 4, '.', ''), 'zoom' => 18], $lang);
        $a = $found['address'] ?? null;
        if (! is_array($a)) {
            return null;
        }
        $first = fn (string ...$keys): ?string => collect($keys)->map(fn (string $k): string => trim((string) ($a[$k] ?? '')))->first(fn (string $v): bool => $v !== '');
        $line = collect([$first('road'), $first('neighbourhood', 'suburb', 'village', 'hamlet'), $first('city', 'town', 'municipality', 'county', 'state_district')])
            ->filter()->unique()->implode(', ');
        $pincode = preg_replace('/\D/', '', (string) ($a['postcode'] ?? ''));

        return $line === '' ? null : ['line' => $line, 'pincode' => strlen($pincode) === 6 ? $pincode : null];
    }

    /**
     * @return array{places: list<array{title: string, detail: string|null, lat: float, lng: float, zoom: int, exact: bool}>, problem: string|null}
     */
    private function fromLink(string $url, string $lang): array
    {
        $name = '';
        for ($step = 0; $step < 6; $step++) {
            if (! $this->isMapLink($url)) {
                break;
            }
            $name = $this->nameIn($url) ?: $name;
            if ($point = $this->pointIn($url)) {
                return ['places' => [$this->exact($point, $name)], 'problem' => null];
            }
            $next = Http::withUserAgent($this->userAgent())->withOptions(['allow_redirects' => false])
                ->connectTimeout(3)->timeout(6)
                ->get((string) preg_replace('~^http:~i', 'https:', $url))
                ->header('Location');
            if ($next === '') {
                break;
            }
            $url = str_starts_with($next, '/') ? 'https://'.parse_url($url, PHP_URL_HOST).$next : $next;
        }
        // Links shared from a phone may carry only the shop's name and address.
        $places = $name === '' ? [] : $this->search($name, $lang);

        return ['places' => $places, 'problem' => $places === [] ? 'link' : null];
    }

    private function isMapLink(string $url): bool
    {
        $parts = parse_url($url);

        return is_array($parts) && ! isset($parts['port']) && ! isset($parts['user'])
            && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && in_array(strtolower($parts['host'] ?? ''), self::LINK_HOSTS, true);
    }

    /**
     * @return array{0: float, 1: float}|null
     */
    private function pointIn(string $url): ?array
    {
        $url = rawurldecode(rawurldecode($url));
        $n = self::NUMBER;
        // The pin of the place itself. A link to directions has several: the last is where they lead.
        if (preg_match_all("~!3d{$n}!4d{$n}~", $url, $m, PREG_SET_ORDER) > 0) {
            return $this->point(end($m)[1], end($m)[2]);
        }
        if (preg_match("~[?&](?:q|query|ll|destination|daddr)=(?:loc:)?\s*{$n},[\s+]*{$n}~", $url, $m) === 1
            || preg_match("~/(?:place|search)/{$n},[\s+]*{$n}~", $url, $m) === 1
            // The middle of the map that was shared.
            || preg_match("~/@{$n},{$n}~", $url, $m) === 1) {
            return $this->point($m[1], $m[2]);
        }

        return null;
    }

    private function nameIn(string $url): string
    {
        if (preg_match('~/maps/place/([^/@?]+)~', $url, $m) !== 1 && preg_match('~[?&](?:q|query)=([^&]+)~', $url, $m) !== 1) {
            return '';
        }
        $name = trim(urldecode($m[1]));

        return preg_match('~^https?:|^[\d.,\s-]+$~', $name) === 1 ? '' : mb_substr($name, 0, 200);
    }

    /**
     * @return array{0: float, 1: float}|null
     */
    private function typedPoint(string $query): ?array
    {
        $query = preg_replace('~[°()]|\s*[NE]\b~iu', '', $query);

        return preg_match('~^\s*'.self::NUMBER.'\s*[,\s]\s*'.self::NUMBER.'\s*$~', $query, $m) === 1 ? $this->point($m[1], $m[2]) : null;
    }

    /**
     * @return array{0: float, 1: float}|null
     */
    private function point(string $lat, string $lng): ?array
    {
        return abs((float) $lat) <= 85 && abs((float) $lng) <= 180 ? [round((float) $lat, 6), round((float) $lng, 6)] : null;
    }

    /**
     * @param  array{0: float, 1: float}  $point
     * @return array{title: string, detail: string|null, lat: float, lng: float, zoom: int, exact: bool}
     */
    private function exact(array $point, string $name): array
    {
        return ['title' => $name !== '' ? $name : "{$point[0]}, {$point[1]}", 'detail' => null, 'lat' => $point[0], 'lng' => $point[1], 'zoom' => 18, 'exact' => true];
    }

    /**
     * Looks the words up; when nothing is found the first part (a shop or building the map does not know) is left out.
     *
     * @return list<array{title: string, detail: string|null, lat: float, lng: float, zoom: int, exact: bool}>
     */
    private function search(string $words, string $lang): array
    {
        $parts = array_values(array_filter(array_map(trim(...), explode(',', $words)), fn (string $p): bool => $p !== ''));
        for ($try = 0; $try < 3 && $parts !== []; $try++, array_shift($parts)) {
            $found = $this->ask('search', ['q' => implode(', ', $parts), 'countrycodes' => 'in', 'limit' => 5], $lang);
            $places = collect($found)
                ->filter(fn (mixed $f): bool => is_array($f) && is_numeric($f['lat'] ?? null) && is_numeric($f['lon'] ?? null))
                ->map(fn (array $f): array => $this->place($f))
                ->unique(fn (array $p): string => $p['title'].'|'.$p['detail'])
                ->values()->all();
            if ($places !== []) {
                return $places;
            }
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $found
     * @return array{title: string, detail: string|null, lat: float, lng: float, zoom: int, exact: bool}
     */
    private function place(array $found): array
    {
        $parts = array_map(trim(...), explode(',', (string) ($found['display_name'] ?? '')));
        $title = trim((string) ($found['name'] ?? '')) ?: $parts[0];
        // The last part is always the country.
        $detail = implode(', ', array_filter(array_slice($parts, 0, -1), fn (string $p): bool => $p !== '' && $p !== $title));

        // Show the whole place: a street close up, a city from further away.
        $box = array_map(floatval(...), array_pad((array) ($found['boundingbox'] ?? []), 4, 0));
        $span = max(abs($box[1] - $box[0]), abs($box[3] - $box[2]), 0.0001);

        return [
            'title' => $title,
            'detail' => $detail !== '' ? $detail : null,
            'lat' => round((float) $found['lat'], 6),
            'lng' => round((float) $found['lon'], 6),
            'zoom' => max(10, min(17, (int) floor(log(500 / $span, 2)))),
            'exact' => false,
        ];
    }

    /**
     * @param  array<string, string|int>  $query
     * @return array<mixed>
     */
    private function ask(string $path, array $query, string $lang): array
    {
        $query += ['format' => 'json', 'addressdetails' => 1, 'accept-language' => $lang === 'en' ? 'en' : "{$lang},hi,en"];
        $cacheKey = 'places:'.sha1($path.'|'.json_encode($query));
        $saved = Cache::get($cacheKey);
        if (is_array($saved)) {
            return $saved;
        }

        // Not given back on purpose: it runs out by itself, which spaces the questions of the whole platform.
        $gap = (int) config('services.places.gap');
        if ($gap > 0) {
            Cache::lock('places:turn', $gap)->block(6);
        }

        $response = Http::baseUrl((string) config('services.places.url'))->withUserAgent($this->userAgent())
            ->acceptJson()->connectTimeout(3)->timeout(8)
            ->get($path, array_filter([...$query, 'key' => config('services.places.key')], filled(...)));
        // Some servers say "nothing found" with a 404.
        $found = $response->notFound() ? [] : (array) $response->throw()->json();
        Cache::put($cacheKey, $found, $found === [] ? now()->addDay() : now()->addDays(30));

        return $found;
    }

    private function userAgent(): string
    {
        return 'Dikho/1.0 ('.implode('; ', array_filter([(string) config('app.url'), (string) config('services.places.contact')])).')';
    }
}
