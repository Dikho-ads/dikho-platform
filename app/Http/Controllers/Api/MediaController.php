<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Services\MediaStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * A shop's photos: logo, cover, gallery photos and product photos.
 */
class MediaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['kind' => ['nullable', Rule::in(MediaStore::KINDS)]]);

        $media = $this->shop($request)->media()
            ->when($data['kind'] ?? null, fn ($query, string $kind) => $query->where('kind', $kind))
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        return response()->json(['data' => MediaResource::collection($media)]);
    }

    public function store(Request $request, MediaStore $store): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'kind' => ['required', Rule::in(MediaStore::KINDS)],
            'caption' => ['nullable', 'string', 'max:160'],
        ]);

        $media = $store->store($this->shop($request), $request->file('file'), $data['kind'], $data['caption'] ?? null);

        return response()->json(['data' => new MediaResource($media)], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $media = $this->shop($request)->media()->findOrFail($id);
        $data = $request->validate([
            'caption' => ['sometimes', 'nullable', 'string', 'max:160'],
            'sort' => ['sometimes', 'integer', 'min:0', 'max:65000'],
        ]);
        $media->update($data);

        return response()->json(['data' => new MediaResource($media)]);
    }

    public function destroy(Request $request, int $id, MediaStore $store): Response
    {
        $store->delete($this->shop($request)->media()->with('shop')->findOrFail($id));

        return response()->noContent();
    }
}
