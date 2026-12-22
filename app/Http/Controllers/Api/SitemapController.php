<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Shop;
use Illuminate\Http\JsonResponse;

/**
 * What search engines may list: published business websites and blog guides.
 * The web app turns this into /sitemap.xml.
 */
class SitemapController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $sites = Shop::query()->whereNotNull('site_published_at')->orderBy('id')->limit(45000)
            ->get(['id', 'slug', 'updated_at']);

        $urls = [];
        foreach ($sites as $shop) {
            $urls[] = ['path' => "/business/{$shop->slug}", 'updated_at' => $shop->updated_at?->toDateString()];
        }

        $blog = BlogPost::query()->visible()->latest('published_at')->limit(5000)->get(['slug', 'updated_at', 'published_at']);
        foreach ($blog as $post) {
            $urls[] = ['path' => "/blog/{$post->slug}", 'updated_at' => ($post->updated_at ?? $post->published_at)?->toDateString()];
        }

        return response()->json(['urls' => $urls])->header('Cache-Control', 'public, max-age=3600');
    }
}
