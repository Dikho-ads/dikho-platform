<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves uploaded files (shop photos, finished designs) from the public disk at /storage/{path}.
 *
 * Streaming through Laravel means the site does not depend on the public/storage symlink, which
 * breaks when the project folder moves and needs special rights on Windows. Only image files under
 * the folders Dikho writes to are served, and the path may not climb out of them.
 */
class StorageController extends Controller
{
    /** The folders on the public disk that may be served. */
    public const FOLDERS = ['shops', 'designs'];

    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public function __invoke(Request $request, string $path): BinaryFileResponse
    {
        $segments = explode('/', $path);
        $safe = in_array($segments[0], self::FOLDERS, true)
            && count($segments) >= 2
            && ! str_contains($path, "\0")
            && ! str_contains($path, '\\')
            && collect($segments)->every(fn (string $segment): bool => $segment !== '' && ! str_starts_with($segment, '.'))
            && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::EXTENSIONS, true);

        $disk = Storage::disk('public');
        abort_unless($safe && $disk->exists($path), 404);

        $response = response()->file($disk->path($path), [
            'Cache-Control' => 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setAutoEtag();

        return $response;
    }
}
