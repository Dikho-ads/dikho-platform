<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\User;
use Database\Seeders\BlogPostSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    public function test_readers_see_only_published_posts_newest_first(): void
    {
        $older = BlogPost::factory()->create(['status' => 'published', 'published_at' => now()->subDays(3)]);
        $newer = BlogPost::factory()->create(['status' => 'published', 'published_at' => now()->subDay()]);
        BlogPost::factory()->create();
        BlogPost::factory()->create(['status' => 'published', 'published_at' => now()->addDay()]);

        $this->getJson('/api/v1/blog')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', $newer->slug)
            ->assertJsonPath('data.1.slug', $older->slug)
            ->assertJsonMissingPath('data.0.body_html')
            ->assertJsonStructure(['data' => [['slug', 'topic', 'language', 'title', 'summary', 'reading_minutes', 'published_at']]]);
    }

    public function test_a_post_comes_in_the_language_asked_for_as_safe_html(): void
    {
        $post = BlogPost::factory()->published()->create([
            'title' => ['en' => 'Get on Google Maps', 'hi' => 'Google Maps पर आइए', 'mr' => ''],
            'body' => ['en' => "## Step one\n\n<script>alert(1)</script>Open the app.", 'hi' => '', 'mr' => ''],
        ]);

        $this->getJson("/api/v1/blog/{$post->slug}", ['Accept-Language' => 'hi'])->assertOk()
            ->assertJsonPath('data.title', 'Google Maps पर आइए')
            ->assertJsonPath('data.language', 'hi')
            ->assertJsonPath('data.body_language', 'en');

        $html = $this->getJson("/api/v1/blog/{$post->slug}", ['Accept-Language' => 'mr'])->assertOk()
            ->assertJsonPath('data.title', 'Get on Google Maps')
            ->assertJsonPath('data.language', 'en')
            ->json('data.body_html');

        $this->assertStringContainsString('<h2>Step one</h2>', $html);
        $this->assertStringNotContainsString('<script', $html);
    }

    public function test_drafts_and_unknown_posts_are_not_public(): void
    {
        $draft = BlogPost::factory()->create();

        $this->getJson("/api/v1/blog/{$draft->slug}")->assertNotFound();
        $this->getJson('/api/v1/blog/no-such-post')->assertNotFound();
    }

    public function test_only_admins_can_write_the_blog(): void
    {
        $this->getJson('/api/v1/admin/blog-posts')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/admin/blog-posts')->assertForbidden();
        $this->postJson('/api/v1/admin/blog-posts', ['slug' => 'x', 'title' => ['en' => 'X'], 'body' => ['en' => 'X']])->assertForbidden();
    }

    public function test_an_admin_writes_publishes_edits_and_deletes_a_post(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $id = $this->postJson('/api/v1/admin/blog-posts', [
            'slug' => 'whatsapp-tips',
            'topic' => 'whatsapp',
            'title' => ['en' => 'WhatsApp tips', 'hi' => 'WhatsApp टिप्स'],
            'body' => ['en' => str_repeat('word ', 450)],
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.published_at', null)
            ->assertJsonPath('data.reading_minutes', 3)
            ->assertJsonPath('data.title.mr', '')
            ->assertJsonPath('data.author.id', $admin->id)
            ->json('data.id');

        $this->getJson('/api/v1/blog/whatsapp-tips')->assertNotFound();

        $this->patchJson("/api/v1/admin/blog-posts/{$id}", ['reading_minutes' => 5])->assertOk()
            ->assertJsonPath('data.reading_minutes', 5);

        $this->patchJson("/api/v1/admin/blog-posts/{$id}", ['status' => 'published'])->assertOk()
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.reading_minutes', 5);
        $this->assertNotNull(BlogPost::find($id)->published_at);
        $this->getJson('/api/v1/blog/whatsapp-tips')->assertOk()->assertJsonPath('data.title', 'WhatsApp tips');

        $this->patchJson("/api/v1/admin/blog-posts/{$id}", ['title' => ['en' => 'WhatsApp tips', 'mr' => 'WhatsApp टिप्स (मराठी)']])->assertOk()
            ->assertJsonPath('data.title.hi', 'WhatsApp टिप्स')
            ->assertJsonPath('data.title.mr', 'WhatsApp टिप्स (मराठी)');

        $this->deleteJson("/api/v1/admin/blog-posts/{$id}")->assertNoContent();
        $this->getJson('/api/v1/blog/whatsapp-tips')->assertNotFound();
    }

    public function test_slugs_are_simple_and_unique_and_english_is_required(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        BlogPost::factory()->create(['slug' => 'taken']);

        $this->postJson('/api/v1/admin/blog-posts', ['slug' => 'Not OK', 'title' => ['en' => 'A'], 'body' => ['en' => 'B']])
            ->assertUnprocessable()->assertJsonValidationErrors(['slug']);
        $this->postJson('/api/v1/admin/blog-posts', ['slug' => 'taken', 'title' => ['en' => 'A'], 'body' => ['en' => 'B']])
            ->assertUnprocessable()->assertJsonValidationErrors(['slug']);
        $this->postJson('/api/v1/admin/blog-posts', ['slug' => 'no-english', 'title' => ['hi' => 'A'], 'body' => ['hi' => 'B']])
            ->assertUnprocessable()->assertJsonValidationErrors(['title.en', 'body.en']);
    }

    public function test_the_preview_shows_safe_html(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $html = $this->postJson('/api/v1/admin/blog-posts/preview', ['markdown' => "**Bold** <img src=x onerror=alert(1)>"])
            ->assertOk()->json('html');

        $this->assertStringContainsString('<strong>Bold</strong>', $html);
        $this->assertStringNotContainsString('onerror', $html);
    }

    public function test_me_says_whether_the_user_is_an_admin(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('user.is_admin', true);
    }

    public function test_the_seeder_adds_the_first_guides_once_and_keeps_edits(): void
    {
        $this->seed(BlogPostSeeder::class);
        $this->assertSame(4, BlogPost::query()->visible()->count());

        $post = BlogPost::query()->where('slug', 'whatsapp-business-setup')->firstOrFail();
        $post->update(['title' => ['en' => 'Edited', 'hi' => '', 'mr' => '']]);
        $this->seed(BlogPostSeeder::class);

        $this->assertSame(4, BlogPost::query()->count());
        $this->assertSame('Edited', $post->refresh()->title['en']);
        foreach (BlogPost::all() as $guide) {
            foreach (BlogPost::LANGUAGES as $language) {
                $this->assertNotSame('', $guide->text('body', $language));
            }
        }
    }
}
