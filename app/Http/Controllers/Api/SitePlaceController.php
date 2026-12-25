<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PlaceFinder;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Helps the owner put the shop's pin on the map: looks places up and says what stands under the pin.
 */
class SitePlaceController extends Controller
{
    public function __construct(private PlaceFinder $places) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:3', 'max:1000'],
            'lang' => ['sometimes', Rule::in(['en', 'hi', 'mr'])],
        ]);

        try {
            $found = $this->places->find($data['q'], $data['lang'] ?? 'en');
        } catch (HttpClientException|LockTimeoutException $e) {
            report($e);
            $found = ['places' => [], 'problem' => 'busy'];
        }

        return response()->json(['data' => $found['places'], 'problem' => $found['problem']]);
    }

    public function near(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-85,85'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'lang' => ['sometimes', Rule::in(['en', 'hi', 'mr'])],
        ]);

        try {
            $near = $this->places->near((float) $data['lat'], (float) $data['lng'], $data['lang'] ?? 'en');
        } catch (HttpClientException|LockTimeoutException $e) {
            report($e);
            $near = null;
        }

        return response()->json(['data' => $near]);
    }
}
