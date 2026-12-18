<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BlogPostResource;
use App\Models\BlogPost;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The public blog: guides for local business owners. Open to everyone, in the language the
 * client asks for (Accept-Language), newest first.
 */
class BlogController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return BlogPostResource::collection(BlogPost::query()->visible()->latest('published_at')->latest('id')->limit(60)->get());
    }

    public function show(string $slug): BlogPostResource
    {
        return new BlogPostResource(BlogPost::query()->visible()->where('slug', $slug)->firstOrFail());
    }
}
