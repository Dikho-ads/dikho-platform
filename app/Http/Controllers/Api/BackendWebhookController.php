<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\HandleBackendEvent;
use App\Models\BackendWebhookEvent;
use App\Services\WebhookSignature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Webhooks from dikho-backend: signed, at most five minutes old, handled once per event id.
 */
class BackendWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('services.dikho_backend.webhook_secret');
        abort_if($secret === '', 404);
        abort_unless(WebhookSignature::verify($request->header('X-Dikho-Signature'), $request->getContent(), $secret), 401, 'Invalid or expired signature.');

        $event = $request->validate([
            'id' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', 'max:40'],
            'data' => ['present', 'array'],
        ]);

        $row = BackendWebhookEvent::query()->createOrFirst(['event_id' => $event['id']], ['type' => $event['type']]);
        if (! $row->wasRecentlyCreated) {
            return response()->json(['status' => 'duplicate']);
        }

        HandleBackendEvent::dispatch($row, $event['type'], $event['data']);

        return response()->json(['status' => 'accepted'], 202);
    }
}
