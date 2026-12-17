<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Feedback;
use App\Models\Shop;
use App\Models\User;
use Database\Seeders\OccasionSeeder;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TodayTest extends TestCase
{
    use RefreshDatabase;

    public function test_today_lists_what_needs_the_owner_in_priority_order(): void
    {
        $this->seed(PackageSeeder::class);
        $shop = Shop::factory()->ready()->create(['site_published_at' => now()->subDays(3)]);
        Enquiry::factory()->for($shop)->count(2)->create();
        Customer::factory()->for($shop)->lead('contacted')->create(['follow_up_on' => today()->toDateString()]);
        Customer::factory()->for($shop)->create(['birthday' => today()->subYears(30)->toDateString()]);
        Feedback::factory()->for($shop)->unhappy()->create();
        DB::table('daily_metrics')->insert(['shop_id' => $shop->id, 'date' => today()->toDateString(), 'channel' => 'website', 'views' => 12, 'calls' => 2, 'chats' => 1, 'qr_scans' => 0, 'offer_codes' => 0, 'ad_spend_paise' => 0]);

        Sanctum::actingAs($shop->owner);
        $response = $this->getJson('/api/v1/today')->assertOk()
            ->assertJsonStructure([
                'greeting_name', 'date',
                'todo' => [['key', 'kind', 'title', 'detail', 'count', 'action' => ['label', 'to'], 'tone']],
                'week' => ['enquiries', 'calls', 'chats', 'views', 'new_contacts'],
                'site' => ['url', 'published', 'views_7d'],
                'next_occasion',
            ])
            ->assertJsonPath('site.published', true)
            ->assertJsonPath('site.views_7d', 12)
            ->assertJsonPath('week.enquiries', 2)
            ->assertJsonPath('week.calls', 2);

        $kinds = collect($response->json('todo'))->pluck('kind')->all();
        $this->assertSame(['enquiries_new', 'follow_ups', 'birthdays', 'feedback_low', 'site_incomplete'], array_values(array_intersect($kinds, ['enquiries_new', 'follow_ups', 'birthdays', 'feedback_low', 'site_incomplete'])));
        $this->assertSame('enquiries_new', $kinds[0]);
        $this->assertSame(2, $response->json('todo.0.count'));
        $this->assertSame('/app/customers?tab=enquiries', $response->json('todo.0.action.to'));
        $this->assertSame('2 new enquiries to answer', $response->json('todo.0.title'));
    }

    public function test_today_speaks_the_owners_language(): void
    {
        $this->seed(PackageSeeder::class);
        $shop = Shop::factory()->ready()->create();
        Enquiry::factory()->for($shop)->create();

        Sanctum::actingAs($shop->owner);
        $this->getJson('/api/v1/today', ['Accept-Language' => 'mr'])
            ->assertOk()
            ->assertJsonPath('todo.0.title', '1 नवीन चौकशीला उत्तर द्यायचे आहे');
    }

    public function test_account_counts_new_enquiries_and_recent_unhappy_feedback(): void
    {
        $this->seed(PackageSeeder::class);
        $shop = Shop::factory()->ready()->create();
        Enquiry::factory()->for($shop)->count(3)->create();
        Enquiry::factory()->for($shop)->replied()->create();
        Feedback::factory()->for($shop)->unhappy()->create();
        Feedback::factory()->for($shop)->unhappy()->create(['resolved_at' => now()]);
        Feedback::factory()->for($shop)->create();
        $old = Feedback::factory()->for($shop)->unhappy()->create();
        $old->forceFill(['created_at' => now()->subDays(20)])->save();

        Sanctum::actingAs($shop->owner);
        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('counts.enquiries_new', 3)
            ->assertJsonPath('counts.feedback_new', 1);
    }

    public function test_the_demo_reseed_rebuilds_both_shops_under_the_same_ids(): void
    {
        $this->seed([PackageSeeder::class, OccasionSeeder::class]);
        $this->artisan('dikho:reseed-demo')->assertSuccessful();
        $first = Shop::query()->where('slug', 'sai-mobile-point')->firstOrFail();

        $this->artisan('dikho:reseed-demo')->assertSuccessful();
        $shop = Shop::query()->where('slug', 'sai-mobile-point')->firstOrFail();

        $this->assertSame($first->id, $shop->id);
        $this->assertSame(1, Shop::query()->where('slug', 'sai-mobile-point')->count());
        $this->assertSame('mobile_shop', $shop->business_type);
        $this->assertNotNull($shop->site_published_at);
        $this->assertBetween($shop->customers()->count(), 60, 90);
        $this->assertBetween($shop->enquiries()->count(), 15, 30);
        $this->assertBetween($shop->feedback()->count(), 8, 15);
        $phones = $shop->customers()->pluck('phone');
        $this->assertSame($phones->count(), $phones->unique()->count());
        $this->assertTrue($phones->every(fn (string $p): bool => (bool) preg_match('/^[6-9]\d{9}$/', $p)));
        $this->assertGreaterThan(0, $shop->dailyMetrics()->where('date', '>=', today()->subDays(6)->toDateString())->sum('chats'));

        Sanctum::actingAs(User::query()->where('email', 'ramesh@saimobile.test')->firstOrFail());
        $today = $this->getJson('/api/v1/today')->assertOk();
        $kinds = collect($today->json('todo'))->pluck('kind');
        $this->assertSame('enquiries_new', $kinds->first());
        $this->assertTrue($kinds->contains('follow_ups'));
        $this->assertTrue($kinds->contains('birthdays'));
        $this->assertGreaterThan(0, $today->json('week.views'));
        $this->getJson('/api/v1/dashboard')->assertOk();
        $this->getJson('/api/v1/customers?status=new')->assertOk();
    }

    private function assertBetween(int $value, int $min, int $max): void
    {
        $this->assertTrue($value >= $min && $value <= $max, "{$value} is not between {$min} and {$max}");
    }
}
