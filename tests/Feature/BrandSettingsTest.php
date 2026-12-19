<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Models\User;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BrandSettingsTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
        $this->shop = Shop::factory()->ready()->create(['package_id' => 'shuruaat', 'brand' => ['feel' => 'Bold', 'about' => 'Phones since 2015']]);
    }

    public function test_the_owner_saves_colours_look_voice_and_tagline_on_any_plan(): void
    {
        Sanctum::actingAs($this->shop->owner);

        $this->patchJson('/api/v1/shop', ['brand' => ['colors' => ['#1D3A8A', '#FFD23F'], 'feel' => 'Modern', 'voice' => 'friendly', 'tagline' => 'Bharose ka naam', 'about' => 'Phones since 2015']])
            ->assertOk()
            ->assertJsonPath('data.brand.colors', ['#1D3A8A', '#FFD23F'])
            ->assertJsonPath('data.brand.feel', 'modern')
            ->assertJsonPath('data.brand.voice', 'friendly')
            ->assertJsonPath('data.brand.tagline', 'Bharose ka naam');
    }

    public function test_brand_values_are_checked(): void
    {
        Sanctum::actingAs($this->shop->owner);

        $this->patchJson('/api/v1/shop', ['brand' => ['colors' => ['red']]])->assertUnprocessable()->assertJsonValidationErrors('brand.colors.0');
        $this->patchJson('/api/v1/shop', ['brand' => ['colors' => ['#111111', '#222222', '#333333', '#444444']]])->assertUnprocessable()->assertJsonValidationErrors('brand.colors');
        $this->patchJson('/api/v1/shop', ['brand' => ['feel' => 'neon']])->assertUnprocessable()->assertJsonValidationErrors('brand.feel');
        $this->patchJson('/api/v1/shop', ['brand' => ['voice' => 'angry']])->assertUnprocessable()->assertJsonValidationErrors('brand.voice');
    }

    public function test_staff_can_see_the_brand_but_not_change_it(): void
    {
        $staff = User::factory()->create(['phone' => '9810000501']);
        $this->shop->members()->create(['user_id' => $staff->id, 'name' => $staff->name, 'phone' => '9810000501', 'role' => 'staff', 'joined_at' => now()]);
        Sanctum::actingAs($staff);

        $this->getJson('/api/v1/shop')->assertOk()->assertJsonPath('data.brand.about', 'Phones since 2015');
        $this->patchJson('/api/v1/shop', ['brand' => ['tagline' => 'x']])->assertForbidden()->assertJsonPath('code', 'role');
    }
}
