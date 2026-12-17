<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BusinessTypes;
use App\Services\DikhoBackend;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * The list of business types for setup, and the "what kind of business is this?" guess.
 */
class BusinessTypeController extends Controller
{
    /** Below this, the instant keyword match is weak and the AI is asked as well. */
    private const WEAK_MATCH = 0.6;

    public function __construct(private BusinessTypes $types, private DikhoBackend $backend) {}

    public function index(): JsonResponse
    {
        return response()->json($this->types->catalog(app()->getLocale()));
    }

    /**
     * Keyword match first (instant). When it is weak, or the owner wrote a longer description, dikho-backend's
     * AI is asked too (6 second limit); its answer comes first. AI answers are cached for a day.
     */
    public function classify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'about' => ['nullable', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:80'],
        ]);
        $name = trim($data['name']);
        $about = trim((string) ($data['about'] ?? ''));
        $city = isset($data['city']) ? trim($data['city']) : null;
        $locale = app()->getLocale();

        $keywords = array_map(
            fn (array $m): array => ['type' => $m['type'], 'confidence' => (float) $m['score']],
            $this->types->match($name, $about),
        );

        $ai = null;
        $needsAi = ($keywords[0]['confidence'] ?? 0.0) < self::WEAK_MATCH || preg_match_all('/\S+/u', $about) > 3;
        if ($needsAi) {
            $key = 'classify:'.md5(mb_strtolower("{$name}|{$about}|{$city}|{$locale}"));
            $ai = Cache::get($key);
            if ($ai === null) {
                $ai = $this->backend->classifyBusiness($name, $about ?: null, $city, []);
                if ($ai) {
                    Cache::put($key, $ai, now()->addDay());
                }
            }
        }

        $merged = [];
        foreach ([$ai ?? [], $keywords] as $list) {
            foreach ($list as $item) {
                if ($this->types->exists($item['type']) && ! isset($merged[$item['type']])) {
                    $merged[$item['type']] = $item;
                }
            }
        }
        if ($merged === []) {
            $merged[BusinessTypes::DEFAULT_TYPE] = ['type' => BusinessTypes::DEFAULT_TYPE, 'confidence' => 0.3];
        }

        return response()->json([
            'suggestions' => collect($merged)->take(4)->map(fn (array $item): array => $this->present($item, $locale))->values()->all(),
            'source' => $ai ? 'ai' : 'keywords',
        ]);
    }

    /**
     * @param  array{type: string, confidence: float}  $item
     * @return array<string, mixed>
     */
    private function present(array $item, string $locale): array
    {
        $group = $this->types->groupOf($item['type']);

        return [
            'type' => $item['type'],
            'label' => $this->types->label($item['type'], $locale),
            'group' => $group,
            'group_label' => $this->types->groupLabel($group, $locale),
            'template' => $this->types->templateFor($item['type']),
            'confidence' => round($item['confidence'], 2),
        ];
    }
}
