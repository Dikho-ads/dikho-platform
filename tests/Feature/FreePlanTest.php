<?php

namespace Tests\Feature;

use App\Models\ContentItem;
use App\Models\Customer;
use App\Models\FreeGrant;
use App\Models\Shop;
use App\Models\User;
use App\Services\EmailAddress;
use App\Services\FreePosts;
use App\Services\ShopSetup;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FreePlanTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
        $this->shop = app(ShopSetup::class)->complete(Shop::factory()->create(['package_id' => 'shuruaat']));
        Sanctum::actingAs($this->shop->owner);
    }

    public function test_free_is_view_only_outside_posts(): void
    {
        $customer = Customer::factory()->for($this->shop)->create();

        $this->getJson('/api/v1/customers')->assertOk();
        $this->getJson('/api/v1/me')
            ->assertJsonPath('plan.is_free', true)
            ->assertJsonPath('plan.free_posts.left', FreePosts::LIMIT)
            ->assertJsonPath('credits.left', 0);

        $this->patchJson("/api/v1/customers/{$customer->id}", ['name' => 'Changed'])->assertStatus(402)->assertJsonPath('code', 'plan_upgrade');
        $this->postJson('/api/v1/messages', ['channel' => 'whatsapp', 'name' => 'Offer', 'body' => 'Hi'])->assertStatus(402);
        $this->postJson('/api/v1/site/publish')->assertStatus(402);
        $this->postJson('/api/v1/credits/topup', ['credits' => 50])->assertStatus(402);

        // Business details stay editable on Free.
        $this->patchJson('/api/v1/shop', ['city' => 'Pune'])->assertOk();
    }

    public function test_seven_free_posts_then_a_plan_is_needed(): void
    {
        for ($i = 0; $i < FreePosts::LIMIT; $i++) {
            $this->postJson('/api/v1/content', ['type' => 'post'])->assertCreated();
        }

        $this->getJson('/api/v1/me')->assertJsonPath('plan.free_posts.left', 0);
        $this->postJson('/api/v1/content', ['type' => 'status'])->assertStatus(402)->assertJsonPath('code', 'free_posts_used');
        $this->assertSame(FreePosts::LIMIT, $this->shop->contentItems()->where('source', 'manual')->count());
        $this->assertSame(0, $this->shop->contentItems()->where('source', 'manual')->sum('credits'));
    }

    public function test_free_makes_posts_and_statuses_only(): void
    {
        $this->postJson('/api/v1/content', ['type' => 'carousel'])->assertStatus(402)->assertJsonPath('code', 'free_format');
        $this->postJson('/api/v1/content', ['type' => 'reel'])->assertUnprocessable();
    }

    public function test_sharing_a_ready_post_uses_one_free_post_once(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'credits' => 2]);

        $this->postJson("/api/v1/content/{$item->id}/approve")->assertOk();
        $this->postJson("/api/v1/content/{$item->id}/publish")->assertOk();

        $this->getJson('/api/v1/me')->assertJsonPath('plan.free_posts.left', FreePosts::LIMIT - 1);
    }

    public function test_free_posts_belong_to_the_account_not_the_business(): void
    {
        $this->shop->owner->forceFill(['free_posts_used' => FreePosts::LIMIT])->save();

        $this->postJson('/api/v1/content', ['type' => 'post'])->assertStatus(402)->assertJsonPath('code', 'free_posts_used');
    }

    public function test_upgrading_unlocks_everything(): void
    {
        $customer = Customer::factory()->for($this->shop)->create();

        $this->postJson('/api/v1/billing/package', ['package_id' => 'dukaan'])->assertOk();

        $this->getJson('/api/v1/me')->assertJsonPath('plan.is_free', false)->assertJsonPath('credits.left', 150);
        $this->patchJson("/api/v1/customers/{$customer->id}", ['name' => 'Changed'])->assertOk();
    }

    public function test_throwaway_and_repeat_emails_cannot_sign_up(): void
    {
        $this->postJson('/api/v1/auth/request-code', ['email' => 'asha@mailinator.com', 'purpose' => 'signup', 'name' => 'Asha', 'phone' => '9810000101'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/v1/auth/request-code', ['email' => 'asha@sub.yopmail.com', 'purpose' => 'signup', 'name' => 'Asha', 'phone' => '9810000101'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        User::factory()->create(['email' => 'asha.patil@gmail.com', 'email_key' => EmailAddress::key('asha.patil@gmail.com')]);
        $this->postJson('/api/v1/auth/request-code', ['email' => 'AshaPatil+shop2@gmail.com', 'purpose' => 'signup', 'name' => 'Asha', 'phone' => '9810000102'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_a_second_account_from_the_same_device_gets_no_free_posts(): void
    {
        $first = $this->signUp('ravi@example.test', '9810000201', 'device-123');
        $second = $this->signUp('ravi.shop2@example.test', '9810000202', 'device-123');

        $this->assertSame(FreePosts::LIMIT, FreeGrant::query()->where('user_id', $first->id)->value('posts'));
        $this->assertSame(0, FreeGrant::query()->where('user_id', $second->id)->value('posts'));
        $this->assertSame('device', FreeGrant::query()->where('user_id', $second->id)->value('refused_because'));
        $this->assertSame(0, app(FreePosts::class)->left($second));
    }

    public function test_one_network_gives_free_posts_to_two_accounts_a_month(): void
    {
        $this->signUp('a@example.test', '9810000301', 'device-a');
        $this->signUp('b@example.test', '9810000302', 'device-b');
        $third = $this->signUp('c@example.test', '9810000303', 'device-c');

        $this->assertSame('network', FreeGrant::query()->where('user_id', $third->id)->value('refused_because'));
    }

    private function signUp(string $email, string $phone, string $device): User
    {
        $headers = ['X-Device-Id' => $device];
        $body = ['email' => $email, 'purpose' => 'signup', 'name' => 'Test Owner', 'phone' => $phone];
        $code = $this->postJson('/api/v1/auth/request-code', $body, $headers)->assertOk()->json('debug_code');
        $this->postJson('/api/v1/auth/verify', $body + ['code' => $code], $headers)->assertOk();

        return User::query()->where('email', $email)->firstOrFail();
    }
}
