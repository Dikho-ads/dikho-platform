<?php

namespace Tests\Feature;

use App\Models\AreaPause;
use App\Models\ContentItem;
use App\Models\Shop;
use App\Services\BackendMapping;
use App\Services\ShopSetup;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\UsesDikhoBackend;
use Tests\TestCase;

class AreaPauseTest extends TestCase
{
    use RefreshDatabase;
    use UsesDikhoBackend;

    private Shop $pune;

    private Shop $nashik;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
        $this->pune = app(ShopSetup::class)->complete(Shop::factory()->create(['package_id' => 'dukaan', 'city' => 'Pune']));
        $this->nashik = app(ShopSetup::class)->complete(Shop::factory()->create(['package_id' => 'dukaan', 'city' => 'Nashik']));
    }

    /**
     * @return array<string, mixed>
     */
    private function pause(): array
    {
        return [
            'key' => 'pune-floods',
            'regions' => ['pune'],
            'startsOn' => today()->toDateString(),
            'endsOn' => today()->addDays(3)->toDateString(),
            'sensitivity' => 'disaster',
            'title' => ['en' => 'Floods in Pune', 'hi' => 'पुणे में बाढ़', 'mr' => 'पुण्यात पूर'],
            'guidance' => ['en' => 'Hold cheerful offers for a few days.', 'hi' => 'कुछ दिन खुशी वाले ऑफ़र रोक दें।', 'mr' => 'काही दिवस आनंदाच्या ऑफर थांबवा.'],
        ];
    }

    public function test_a_pause_holds_waiting_posts_in_that_area_until_it_ends(): void
    {
        $soon = ContentItem::factory()->for($this->pune)->create(['status' => 'scheduled', 'scheduled_at' => now()->addDay()]);
        $later = ContentItem::factory()->for($this->pune)->create(['status' => 'scheduled', 'scheduled_at' => now()->addDays(10)]);
        $shared = ContentItem::factory()->for($this->pune)->create(['status' => 'posted', 'scheduled_at' => now()->addDay()]);
        $elsewhere = ContentItem::factory()->for($this->nashik)->create(['status' => 'scheduled', 'scheduled_at' => now()->addDay()]);
        $this->configureBackend();

        $this->sendWebhook('signals.pause', $this->pause())->assertStatus(202);

        $this->assertSame('pune-floods', $soon->refresh()->held_by);
        $this->assertSame(today()->addDays(3)->toDateString(), $soon->held_until->toDateString());
        $this->assertTrue($soon->isHeld());
        $this->assertNull($later->refresh()->held_by);
        $this->assertNull($shared->refresh()->held_by);
        $this->assertNull($elsewhere->refresh()->held_by);
        $this->assertSame(1, $this->pune->feed()->where('kind', 'pause')->count());
        $this->assertSame(0, $this->nashik->feed()->where('kind', 'pause')->count());

        Sanctum::actingAs($this->pune->owner);
        $this->getJson("/api/v1/content/{$soon->id}")
            ->assertJsonPath('data.hold.title', 'Floods in Pune')
            ->assertJsonPath('data.hold.until', today()->addDays(3)->toDateString());
        $this->getJson("/api/v1/content/{$later->id}")->assertJsonPath('data.hold', null);

        $this->travelTo(today()->addDays(4)->setTime(9, 0));
        $this->assertFalse($soon->refresh()->isHeld(), 'the hold ends by itself');
    }

    public function test_a_post_scheduled_during_a_pause_is_held_and_a_lifted_pause_releases_everything(): void
    {
        AreaPause::factory()->create(['key' => 'pune-floods']);
        $item = ContentItem::factory()->for($this->pune)->create(['credits' => 0]);
        Sanctum::actingAs($this->pune->owner);

        $this->postJson("/api/v1/content/{$item->id}/schedule", ['scheduled_at' => now()->addDays(2)->setTime(10, 0)->toIso8601String()])
            ->assertOk()
            ->assertJsonPath('item.hold.title', 'Floods in Pune');
        $this->assertSame('pune-floods', $item->refresh()->held_by);

        $this->configureBackend();
        $this->sendWebhook('signals.lifted', ['key' => 'pune-floods', 'regions' => ['pune']])->assertStatus(202);

        $this->assertNull($item->refresh()->held_by);
        $this->assertNotNull(AreaPause::query()->where('key', 'pune-floods')->value('lifted_at'));
    }

    public function test_the_backend_learns_how_many_customers_are_in_each_stage(): void
    {
        $this->pune->customers()->createMany([
            ['name' => 'Priya', 'phone' => '9810000001', 'stage' => 'regular'],
            ['name' => 'Amol', 'phone' => '9810000002', 'stage' => 'regular'],
            ['name' => 'Sunita', 'phone' => '9810000003', 'stage' => 'lapsed'],
        ]);

        $this->assertSame([
            'total' => 3,
            'groups' => [
                ['key' => 'regular', 'label' => 'Regulars', 'count' => 2],
                ['key' => 'lapsed', 'label' => 'Lapsed (stopped coming)', 'count' => 1],
            ],
        ], BackendMapping::shop($this->pune->refresh())['customers']);
    }
}
