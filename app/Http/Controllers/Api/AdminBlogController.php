<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminBlogPostResource;
use App\Models\BlogPost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Writing the blog (admins only, see EnsureUserIsAdmin). Each post has a title, summary and
 * markdown body per language; English title and body are required, Hindi and Marathi fall back
 * to English for readers until they are written. Publishing stamps published_at the first time.
 */
class AdminBlogController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return AdminBlogPostResource::collection(BlogPost::query()->with('author:id,name')->latest('updated_at')->latest('id')->get());
    }

    public function show(int $id): AdminBlogPostResource
    {
        return new AdminBlogPostResource(BlogPost::query()->with('author:id,name')->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(null));
        $post = new BlogPost(['author_id' => $request->user()->id, 'status' => 'draft']);
        $this->fillPost($post, $data);
        $post->save();

        return (new AdminBlogPostResource($post->load('author:id,name')))->response()->setStatusCode(201);
    }

    public function update(Request $request, int $id): AdminBlogPostResource
    {
        $post = BlogPost::query()->findOrFail($id);
        $data = $request->validate($this->rules($post));
        $this->fillPost($post, $data);
        $post->save();

        return new AdminBlogPostResource($post->load('author:id,name'));
    }

    public function destroy(int $id): Response
    {
        BlogPost::query()->findOrFail($id)->delete();

        return response()->noContent();
    }

    /**
     * How a markdown body will look to readers.
     */
    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate(['markdown' => ['present', 'nullable', 'string', 'max:30000']]);

        return response()->json(['html' => BlogPost::toHtml((string) ($data['markdown'] ?? ''))]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(?BlogPost $post): array
    {
        $required = $post ? 'sometimes' : 'required';

        return [
            'slug' => [$required, 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('blog_posts', 'slug')->ignore($post?->id)],
            'topic' => ['sometimes', Rule::in(BlogPost::TOPICS)],
            'title' => [$required, 'array'],
            'title.en' => ['required_with:title', 'string', 'max:160'],
            'title.hi' => ['nullable', 'string', 'max:160'],
            'title.mr' => ['nullable', 'string', 'max:160'],
            'summary' => ['sometimes', 'nullable', 'array'],
            'summary.en' => ['nullable', 'string', 'max:300'],
            'summary.hi' => ['nullable', 'string', 'max:300'],
            'summary.mr' => ['nullable', 'string', 'max:300'],
            'body' => [$required, 'array'],
            'body.en' => ['required_with:body', 'string', 'max:30000'],
            'body.hi' => ['nullable', 'string', 'max:30000'],
            'body.mr' => ['nullable', 'string', 'max:30000'],
            'reading_minutes' => ['sometimes', 'nullable', 'integer', 'between:1,60'],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'published_at' => ['sometimes', 'nullable', 'date'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fillPost(BlogPost $post, array $data): void
    {
        foreach (['slug', 'topic', 'status'] as $field) {
            if (array_key_exists($field, $data)) {
                $post->{$field} = $data[$field];
            }
        }
        foreach (['title', 'summary', 'body'] as $field) {
            if (array_key_exists($field, $data)) {
                $post->{$field} = $this->languages($data[$field] ?? [], $post->{$field} ?? []);
            }
        }
        if (array_key_exists('published_at', $data)) {
            $post->published_at = $data['published_at'];
        }
        if ($post->status === 'published' && $post->published_at === null) {
            $post->published_at = now();
        }
        if (! empty($data['reading_minutes'])) {
            $post->reading_minutes = (int) $data['reading_minutes'];
        } elseif (! $post->exists || array_key_exists('reading_minutes', $data) || array_key_exists('body', $data)) {
            $post->reading_minutes = BlogPost::readingMinutes((string) ($post->body['en'] ?? ''));
        }
    }

    /**
     * Only en, hi and mr, trimmed; a language left out of the request keeps its old text.
     *
     * @param  array<string, mixed>  $incoming
     * @param  array<string, string>  $current
     * @return array<string, string>
     */
    private function languages(array $incoming, array $current): array
    {
        return collect(BlogPost::LANGUAGES)->mapWithKeys(fn (string $l): array => [
            $l => trim((string) (array_key_exists($l, $incoming) ? $incoming[$l] : ($current[$l] ?? ''))),
        ])->all();
    }
}
