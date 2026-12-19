<?php

namespace App\Exceptions;

use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use RuntimeException;
use Throwable;

/**
 * dikho-backend could not be reached, is not configured, or refused a request.
 */
class DikhoBackendException extends RuntimeException
{
    public function __construct(string $message, public readonly ?int $status = null, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public static function notConfigured(): self
    {
        return new self('dikho-backend is not configured (DIKHO_BACKEND_URL / DIKHO_BACKEND_TOKEN).');
    }

    public static function fromResponse(string $what, Response $response): self
    {
        $message = $response->json('message') ?? $response->json('error.message') ?? $response->reason();

        return new self("dikho-backend {$what}: HTTP {$response->status()} {$message}", $response->status());
    }

    public function isNotFound(): bool
    {
        return $this->status === 404;
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => __('Designs are not available right now. Try again in a few minutes.'),
            'code' => 'backend_unavailable',
            // What actually went wrong, on a developer's machine only.
            ...(config('app.debug') ? ['detail' => $this->getMessage()] : []),
        ], 503);
    }
}
