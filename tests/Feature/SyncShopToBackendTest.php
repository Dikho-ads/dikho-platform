<?php

namespace Tests\Feature;

use App\Models\Shop;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\UsesDikhoBackend;
use Tests\TestCase;

class SyncShopToBackendTest extends TestCase
{
    use RefreshDatabase;
    use UsesDikhoBackend;

    public function test_saving_a_shop_sends_its_mapped_profile_to_the_backend(): void
    {
        $this->seed(PackageSeeder::class);
        $shop = Shop::factory()->ready()->create([
            'category' => 'sweets',
            'languages' => ['mr', 'en'],
            'address' => 'Shop 4, Main Road',
            'landmark' => 'Near the temple',
            'logo_path' => 'logos/kale.png',
            'brand' => ['colors' => ['#7A1414', 'not-a-colour'], 'tagline' => 'Since 1998', 'feel' => 'Classic'],
        ]);
        $shop->products()->create(['name' => 'Kaju katli', 'price_paise' => 120000, 'offer' => '₹1,200 / kg', 'is_hero' => true]);
        $this->configureBackend();
        Http::fake([self::BACKEND."/api/v1/shops/{$shop->id}" => Http::response(['shop' => ['ref' => (string) $shop->id]])]);

        $shop->update(['name' => 'Kale Sweets']);

        Http::assertSent(function (Request $request) use ($shop): bool {
            return $request->method() === 'PUT'
                && $request->url() === self::BACKEND."/api/v1/shops/{$shop->id}"
                && $request->hasHeader('Authorization', 'Bearer platform-token')
                && $request['name'] === 'Kale Sweets'
                && $request['category'] === 'sweets'
                && $request['industry'] === 'sweets'
                && $request['language'] === 'mr'
                && $request['languages'] === ['mr', 'en']
                && $request['address'] === 'Shop 4, Main Road, Near the temple'
                && $request['colors'] === ['#7A1414']
                && $request['tagline'] === 'Since 1998'
                && $request['tone'] === 'look: classic'
                && str_ends_with((string) $request['logoUrl'], '/storage/logos/kale.png')
                && $request['products'] === [['name' => 'Kaju katli', 'price' => '₹1,200', 'mrp' => null, 'offer' => '₹1,200 / kg', 'isHero' => true]]
                && $request['autoCreatives'] === true;
        });
    }

    public function test_categories_map_to_template_industries(): void
    {
        $this->seed(PackageSeeder::class);
        $shop = Shop::factory()->create(['category' => 'clinic']);
        $this->configureBackend();
        Http::fake([self::BACKEND."/api/v1/shops/{$shop->id}" => Http::response(['shop' => []])]);

        $shop->update(['category' => 'salon']);

        Http::assertSent(fn (Request $request): bool => $request['industry'] === 'beauty_salon' && $request['autoCreatives'] === false);
    }

    public function test_nothing_is_sent_without_a_backend_token(): void
    {
        $this->seed(PackageSeeder::class);
        Http::preventStrayRequests();
        config(['services.dikho_backend.url' => self::BACKEND, 'services.dikho_backend.token' => null]);

        $shop = Shop::factory()->ready()->create();
        $shop->update(['name' => 'Renamed']);

        Http::assertNothingSent();
    }

    public function test_saving_fields_the_backend_does_not_use_sends_nothing(): void
    {
        $this->seed(PackageSeeder::class);
        $shop = Shop::factory()->create();
        $this->configureBackend();
        Http::fake([]);

        $shop->update(['setup_step' => 4]);

        Http::assertNothingSent();
    }
}
