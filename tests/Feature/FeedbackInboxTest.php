<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\Shop;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FeedbackInboxTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
        $this->shop = Shop::factory()->ready()->create(['slug' => 'sai-mobile-point']);
        Sanctum::actingAs($this->shop->owner);
    }

    public function test_the_list_comes_with_a_summary_and_can_be_filtered(): void
    {
        Feedback::factory()->for($this->shop)->create(['rating' => 5]);
        Feedback::factory()->for($this->shop)->create(['rating' => 4]);
        $unhappy = Feedback::factory()->for($this->shop)->unhappy()->create();
        Feedback::factory()->for($this->shop)->unhappy()->create(['resolved_at' => now()]);
        Feedback::factory()->for(Shop::factory()->ready())->unhappy()->create();

        $this->getJson('/api/v1/feedback')->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('summary.count', 4)
            ->assertJsonPath('summary.average', 3.3)
            ->assertJsonPath('summary.last_30d', 4)
            ->assertJsonPath('summary.unresolved', 1)
            ->assertJsonStructure(['data' => [['id', 'rating', 'comment', 'name', 'phone', 'source', 'show_on_site', 'reply', 'resolved_at', 'created_at', 'customer']]]);
        $this->assertSame([$unhappy->id], collect($this->getJson('/api/v1/feedback?unresolved=1')->json('data'))->pluck('id')->all());
        $this->assertCount(1, $this->getJson('/api/v1/feedback?rating=4')->json('data'));
        $this->getJson('/api/v1/feedback?rating=9')->assertUnprocessable();
    }

    public function test_the_owner_can_reply_resolve_and_choose_what_shows_on_the_site(): void
    {
        $feedback = Feedback::factory()->for($this->shop)->unhappy()->create();

        $this->patchJson("/api/v1/feedback/{$feedback->id}", ['reply' => ' Sorry, we will fix it. ', 'resolved' => true, 'show_on_site' => true])
            ->assertOk()
            ->assertJsonPath('data.reply', 'Sorry, we will fix it.')
            ->assertJsonPath('data.show_on_site', true);
        $feedback->refresh();
        $this->assertNotNull($feedback->resolved_at);
        $this->assertTrue($feedback->show_on_site);

        $this->patchJson("/api/v1/feedback/{$feedback->id}", ['resolved' => false, 'reply' => null])->assertOk();
        $feedback->refresh();
        $this->assertNull($feedback->resolved_at);
        $this->assertNull($feedback->reply);
        $this->assertTrue($feedback->show_on_site);
        $this->patchJson("/api/v1/feedback/{$feedback->id}", ['show_on_site' => 'maybe'])->assertUnprocessable();
    }

    public function test_the_links_give_the_public_feedback_page_a_qr_and_a_share_text(): void
    {
        $response = $this->getJson('/api/v1/feedback/links')->assertOk()
            ->assertJsonPath('feedback_url', '/business/sai-mobile-point/feedback')
            ->assertJsonPath('google_review_url', null);

        $this->assertStringStartsWith('/qr?data=', $response->json('qr_url'));
        $this->assertStringContainsString(rawurlencode('/business/sai-mobile-point/feedback'), $response->json('qr_url'));
        $this->assertStringContainsString($this->shop->name, $response->json('share_text'));
        $this->assertStringContainsString('/business/sai-mobile-point/feedback', $response->json('share_text'));
        $this->assertStringStartsWith('https://wa.me/?text=', $response->json('whatsapp_share_link'));

        $this->shop->update(['site' => ['google_review_url' => 'https://g.page/r/abc/review']]);
        Sanctum::actingAs($this->shop->owner->fresh());
        $this->getJson('/api/v1/feedback/links')->assertJsonPath('google_review_url', 'https://g.page/r/abc/review');
    }

    public function test_another_shops_feedback_cannot_be_read_or_changed(): void
    {
        $theirs = Feedback::factory()->for(Shop::factory()->ready())->unhappy()->create();

        $this->patchJson("/api/v1/feedback/{$theirs->id}", ['resolved' => true, 'reply' => 'hi'])->assertNotFound();
        $this->getJson('/api/v1/feedback')->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('summary.count', 0);
        $this->assertNull($theirs->refresh()->resolved_at);
    }

    public function test_the_new_endpoints_need_a_signed_in_owner(): void
    {
        $this->app['auth']->forgetGuards();
        foreach (['today', 'enquiries', 'feedback', 'feedback/links', 'customers'] as $path) {
            $this->getJson("/api/v1/{$path}")->assertUnauthorized();
        }
    }
}
