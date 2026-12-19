<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Shop;
use App\Models\User;
use App\Services\ShopSetup;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BusinessesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Shop $first;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
        $this->owner = User::factory()->create(['phone' => '9810000001']);
        $this->first = app(ShopSetup::class)->complete(Shop::factory()->create(['owner_id' => $this->owner->id, 'name' => 'Sai Mobile', 'package_id' => 'shuruaat']));
        Sanctum::actingAs($this->owner);
    }

    public function test_an_owner_adds_a_second_business_and_lands_in_its_setup(): void
    {
        $this->postJson('/api/v1/businesses', ['name' => 'Sai Sweets'])
            ->assertCreated()
            ->assertJsonPath('account.shop.name', 'Sai Sweets')
            ->assertJsonPath('account.shop.setup_complete', false)
            ->assertJsonPath('account.role', 'owner')
            ->assertJsonPath('account.businesses', 2)
            ->assertJsonPath('account.plan.free_taken', true);

        $this->getJson('/api/v1/businesses')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Sai Mobile')
            ->assertJsonPath('data.0.current', false)
            ->assertJsonPath('data.1.name', 'Sai Sweets')
            ->assertJsonPath('data.1.current', true);
    }

    public function test_only_one_business_can_be_on_the_free_plan(): void
    {
        $this->postJson('/api/v1/businesses', ['name' => 'Sai Sweets'])->assertCreated();

        $this->postJson('/api/v1/shop/setup/complete')
            ->assertStatus(402)
            ->assertJsonPath('code', 'free_business_taken');

        $this->postJson('/api/v1/shop/setup/complete', ['package_id' => 'dukaan'])
            ->assertOk()
            ->assertJsonPath('package.id', 'dukaan')
            ->assertJsonPath('credits.left', 150);
    }

    public function test_switching_changes_which_business_every_screen_reads(): void
    {
        $second = Shop::factory()->ready()->create(['owner_id' => $this->owner->id, 'name' => 'Sai Sweets']);
        Customer::factory()->for($second)->create();

        $this->getJson('/api/v1/customers')->assertOk()->assertJsonPath('meta.total', 0);

        $this->postJson("/api/v1/businesses/{$second->id}/switch")->assertOk()->assertJsonPath('account.shop.name', 'Sai Sweets');
        $this->getJson('/api/v1/customers')->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_a_business_of_someone_else_cannot_be_opened(): void
    {
        $theirs = Shop::factory()->ready()->create();

        $this->postJson("/api/v1/businesses/{$theirs->id}/switch")->assertNotFound();
        $this->assertNotSame($theirs->id, $this->owner->refresh()->current_shop_id);
    }

    public function test_a_team_member_sees_the_businesses_they_joined(): void
    {
        $member = User::factory()->create(['phone' => '9810000009']);
        $this->first->members()->create(['user_id' => $member->id, 'name' => $member->name, 'phone' => '9810000009', 'role' => 'staff', 'joined_at' => now()]);
        Sanctum::actingAs($member);

        $this->getJson('/api/v1/businesses')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.role', 'staff')
            ->assertJsonPath('data.0.current', true);
    }
}
