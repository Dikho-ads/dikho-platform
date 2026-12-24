<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * What a shop sells (or the services it lists), shown on its website and used in posts.
 */
class ProductController extends Controller
{
    public const MAX_PER_SHOP = 60;

    /** What a packed product's label says, all optional. */
    private const LABEL = ['net_quantity', 'unit_price', 'maker', 'origin', 'best_before'];

    public function index(Request $request): JsonResponse
    {
        $products = $this->shop($request)->products()->with('media')->orderBy('sort')->orderBy('id')->get();

        return response()->json(['data' => ProductResource::collection($products)]);
    }

    public function store(Request $request): JsonResponse
    {
        $shop = $this->shop($request);
        $data = $request->validate($this->rules($shop, true));

        if ($shop->products()->count() >= self::MAX_PER_SHOP) {
            throw ValidationException::withMessages(['name' => __('You can list up to :count products. Remove one to add another.', ['count' => self::MAX_PER_SHOP])]);
        }

        $product = $shop->products()->create($this->clean($data) + [
            'sort' => (int) $shop->products()->max('sort') + 1,
            'photo_slot' => null,
        ]);
        $this->keepOneHero($shop, $product);

        return response()->json(['data' => new ProductResource($product->load('media'))], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $shop = $this->shop($request);
        $product = $shop->products()->findOrFail($id);
        $product->update($this->clean($request->validate($this->rules($shop, false))));
        $this->keepOneHero($shop, $product);

        return response()->json(['data' => new ProductResource($product->load('media'))]);
    }

    public function destroy(Request $request, int $id): Response
    {
        $this->shop($request)->products()->findOrFail($id)->delete();

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Shop $shop, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'min:1', 'max:80'],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
            'price_paise' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100000000'],
            'mrp_paise' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100000000'],
            'offer' => ['sometimes', 'nullable', 'string', 'max:120'],
            'media_id' => ['sometimes', 'nullable', 'integer', Rule::exists('media', 'id')->where('shop_id', $shop->id)],
            'is_hero' => ['sometimes', 'boolean'],
            'label' => ['sometimes', 'nullable', 'array:'.implode(',', self::LABEL)],
            'label.*' => ['nullable', 'string', 'max:160'],
        ] + ($creating ? [] : ['sort' => ['sometimes', 'integer', 'min:0', 'max:65000']]);
    }

    /**
     * Trims text and turns empty strings into null.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function clean(array $data): array
    {
        foreach (['name', 'description', 'offer'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = filled($data[$field]) ? trim((string) $data[$field]) : null;
            }
        }

        if (array_key_exists('label', $data)) {
            $label = array_filter(array_map(fn (mixed $value): string => trim((string) $value), (array) $data['label']), fn (string $value): bool => $value !== '');
            $data['label'] = $label ?: null;
        }

        return $data;
    }

    private function keepOneHero(Shop $shop, Product $product): void
    {
        if ($product->is_hero) {
            $shop->products()->whereKeyNot($product->id)->where('is_hero', true)->update(['is_hero' => false]);
        }
    }
}
