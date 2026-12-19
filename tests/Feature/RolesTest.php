<?php

namespace Tests\Feature;

use App\Models\ContentItem;
use App\Models\Customer;
use App\Models\Shop;
use App\Models\ShopRole;
use App\Models\User;
use App\Services\ShopSetup;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
        $this->shop = app(ShopSetup::class)->complete(Shop::factory()->create(['package_id' => 'dukaan']));
    }

    private function member(ShopRole $role, string $phone): User
    {
        $user = User::factory()->create(['phone' => $phone]);
        $this->shop->members()->create(['user_id' => $user->id, 'name' => $user->name, 'phone' => $phone, 'role' => $role->value, 'joined_at' => now()]);

        return $user;
    }

    public function test_staff_look_after_customers_but_cannot_make_posts_or_see_billing(): void
    {
        Sanctum::actingAs($this->member(ShopRole::Staff, '9810000011'));
        $customer = Customer::factory()->for($this->shop)->create();
        $item = ContentItem::factory()->for($this->shop)->create(['credits' => 2]);

        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('role', 'staff')->assertJsonPath('abilities', ['customers']);
        $this->patchJson("/api/v1/customers/{$customer->id}", ['name' => 'Priya J'])->assertOk();
        $this->getJson('/api/v1/content')->assertOk();

        $this->postJson("/api/v1/content/{$item->id}/approve")->assertForbidden()->assertJsonPath('code', 'role');
        $this->patchJson('/api/v1/site', ['tagline' => 'x'])->assertForbidden();
        $this->getJson('/api/v1/billing')->assertForbidden();
        $this->postJson('/api/v1/team', ['name' => 'Ravi', 'phone' => '9810000012', 'role' => 'staff'])->assertForbidden();
    }

    public function test_managers_run_marketing_but_not_billing_or_the_team(): void
    {
        Sanctum::actingAs($this->member(ShopRole::Manager, '9810000021'));
        $item = ContentItem::factory()->for($this->shop)->create(['credits' => 2]);

        $this->postJson("/api/v1/content/{$item->id}/approve")->assertOk();
        $this->patchJson('/api/v1/shop', ['city' => 'Pune'])->assertOk();
        $this->getJson('/api/v1/billing')->assertForbidden();
        $this->postJson('/api/v1/team', ['name' => 'Ravi', 'phone' => '9810000022', 'role' => 'staff'])->assertForbidden();
    }

    public function test_the_owner_invites_changes_and_removes_people(): void
    {
        Sanctum::actingAs($this->shop->owner);
        $existing = User::factory()->create(['phone' => '9810000031']);

        $id = $this->postJson('/api/v1/team', ['name' => 'Ravi', 'phone' => '9810000031', 'role' => 'staff'])->assertCreated()->json('data.id');
        $this->assertNotNull($this->shop->members()->find($id)->joined_at, 'An existing account joins at once.');
        $this->assertSame(ShopRole::Staff, $this->shop->roleFor($existing));

        $this->patchJson("/api/v1/team/{$id}", ['role' => 'manager'])->assertOk();
        $this->assertSame(ShopRole::Manager, $this->shop->roleFor($existing));

        $this->postJson('/api/v1/team', ['name' => 'Ravi again', 'phone' => '9810000031', 'role' => 'staff'])->assertUnprocessable()->assertJsonValidationErrors('phone');

        $this->deleteJson("/api/v1/team/{$id}")->assertNoContent();
        $this->assertNull($this->shop->roleFor($existing));

        $ownerRow = $this->shop->members()->create(['user_id' => $this->shop->owner_id, 'name' => 'Owner', 'role' => 'owner', 'joined_at' => now()]);
        $this->deleteJson("/api/v1/team/{$ownerRow->id}")->assertUnprocessable();
    }

    public function test_an_invited_number_that_signs_up_joins_the_business_instead_of_getting_its_own(): void
    {
        $this->shop->members()->create(['name' => 'Kavita', 'phone' => '9810000041', 'role' => 'manager', 'invited_at' => now()]);

        $code = $this->postJson('/api/v1/auth/request-code', ['email' => 'kavita@example.test', 'purpose' => 'signup', 'name' => 'Kavita More', 'phone' => '9810000041'])->json('debug_code');
        $this->postJson('/api/v1/auth/verify', ['email' => 'kavita@example.test', 'code' => $code, 'purpose' => 'signup', 'name' => 'Kavita More', 'phone' => '9810000041'])
            ->assertOk()
            ->assertJsonPath('account.shop.id', $this->shop->id)
            ->assertJsonPath('account.role', 'manager');

        $this->assertSame(0, User::query()->where('email', 'kavita@example.test')->first()->ownedShops()->count());
    }
}
