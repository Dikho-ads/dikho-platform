<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Feedback;
use App\Models\Product;
use App\Models\Shop;
use App\Services\ConsentText;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PublicFormsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
    }

    private function publishedShop(array $attributes = []): Shop
    {
        return Shop::factory()->ready()->create($attributes + ['site_published_at' => now(), 'languages' => ['en', 'hi']]);
    }

    public function test_an_enquiry_creates_a_contact_and_records_consent_with_the_words_shown(): void
    {
        $shop = $this->publishedShop();
        $product = Product::query()->create(['shop_id' => $shop->id, 'name' => 'Redmi Note 13 5G', 'price_paise' => 1749900]);

        $this->postJson("/api/v1/public/sites/{$shop->slug}/enquiries", [
            'name' => 'Priya Kulkarni',
            'phone' => '+91 98765 43210',
            'message' => 'Is the Redmi Note 13 in stock?',
            'product_id' => $product->id,
            'source' => 'website',
            'consent' => true,
            'birthday' => '1994-03-12',
            'page' => 'products',
            'language' => 'hi',
            'website' => '',
        ], ['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) Chrome/120.0'])
            ->assertCreated()
            ->assertExactJson(['ok' => true]);

        $customer = Customer::query()->where('shop_id', $shop->id)->sole();
        $this->assertSame('9876543210', $customer->phone);
        $this->assertSame('Priya Kulkarni', $customer->name);
        $this->assertSame('new', $customer->status);
        $this->assertSame('new', $customer->stage);
        $this->assertSame('website', $customer->source);
        $this->assertSame('Redmi Note 13 5G', $customer->interest);
        $this->assertSame('1994-03-12', $customer->birthday->toDateString());
        $this->assertTrue($customer->whatsapp_consent);
        $this->assertNotNull($customer->consent_at);
        $this->assertSame('website', $customer->consent_source);
        $this->assertSame(ConsentText::for($shop, 'hi'), $customer->consent_text);
        $this->assertStringContainsString('WhatsApp', $customer->consent_text);

        $enquiry = Enquiry::query()->sole();
        $this->assertSame($customer->id, $enquiry->customer_id);
        $this->assertSame($product->id, $enquiry->product_id);
        $this->assertSame('new', $enquiry->status);
        $this->assertSame(['page' => 'products', 'language' => 'hi', 'user_agent' => 'Android · Chrome'], $enquiry->meta);

        $note = $shop->feed()->sole();
        $this->assertSame('New enquiry from Priya Kulkarni', $note->title);
        $this->assertSame('/app/customers?tab=enquiries', $note->link);
    }

    public function test_an_existing_contact_keeps_its_status_but_a_lost_one_becomes_new_again(): void
    {
        $shop = $this->publishedShop();
        $won = Customer::factory()->for($shop)->create(['phone' => '9822001122', 'whatsapp_consent' => false]);
        $lost = Customer::factory()->for($shop)->lead('lost')->create(['phone' => '8805123456']);

        $this->postJson("/api/v1/public/sites/{$shop->slug}/enquiries", ['name' => 'Someone Else', 'phone' => '9822001122', 'birthday' => '1990-01-05'])->assertCreated();
        $this->postJson("/api/v1/public/sites/{$shop->slug}/enquiries", ['name' => 'Lost Lead', 'phone' => '8805123456', 'message' => 'Back again'])->assertCreated();

        $won->refresh();
        $this->assertSame('won', $won->status);
        $this->assertNotSame('Someone Else', $won->name);
        $this->assertSame('1990-01-05', $won->birthday->toDateString());
        $this->assertFalse($won->whatsapp_consent);
        $this->assertSame('new', $lost->refresh()->status);
        $this->assertSame(2, $shop->customers()->count());
        $this->assertSame(2, $shop->enquiries()->count());
    }

    public function test_a_filled_honeypot_pretends_success_and_stores_nothing(): void
    {
        $shop = $this->publishedShop();

        $this->postJson("/api/v1/public/sites/{$shop->slug}/enquiries", ['name' => 'Bot', 'phone' => '9876543210', 'website' => 'http://spam.example'])
            ->assertCreated()
            ->assertExactJson(['ok' => true]);

        $this->assertSame(0, Customer::query()->count());
        $this->assertSame(0, Enquiry::query()->count());
        $this->assertSame(0, $shop->feed()->count());
    }

    public function test_bad_numbers_are_rejected(): void
    {
        $shop = $this->publishedShop();

        foreach (['12345', '5876543210', '98765432101'] as $phone) {
            $this->postJson("/api/v1/public/sites/{$shop->slug}/enquiries", ['name' => 'Priya', 'phone' => $phone])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('phone');
        }
        $this->assertSame(0, Enquiry::query()->count());
    }

    public function test_an_unknown_or_unpublished_site_is_not_found(): void
    {
        $draft = Shop::factory()->ready()->create(['site_published_at' => null]);

        $this->postJson("/api/v1/public/sites/{$draft->slug}/enquiries", ['name' => 'Priya', 'phone' => '9876543210'])->assertNotFound();
        $this->postJson('/api/v1/public/sites/no-such-shop/enquiries', ['name' => 'Priya', 'phone' => '9876543210'])->assertNotFound();
        $this->assertSame(0, Enquiry::query()->count());
    }

    public function test_reviews_work_without_a_published_website_but_not_before_setup(): void
    {
        $draft = Shop::factory()->ready()->create(['site_published_at' => null]);
        $new = Shop::factory()->create(['setup_completed_at' => null]);

        $this->postJson("/api/v1/public/sites/{$draft->slug}/feedback", ['rating' => 5])->assertCreated();
        $this->postJson("/api/v1/public/sites/{$new->slug}/feedback", ['rating' => 5])->assertNotFound();
        $this->postJson('/api/v1/public/sites/no-such-shop/feedback', ['rating' => 5])->assertNotFound();
    }

    public function test_one_phone_can_send_three_enquiries_an_hour(): void
    {
        $shop = $this->publishedShop();

        for ($i = 0; $i < 3; $i++) {
            $this->postJson("/api/v1/public/sites/{$shop->slug}/enquiries", ['name' => 'Priya', 'phone' => '9876543210'])->assertCreated();
        }
        $this->postJson("/api/v1/public/sites/{$shop->slug}/enquiries", ['name' => 'Priya', 'phone' => '9876543210'])->assertTooManyRequests();
        $this->assertSame(3, Enquiry::query()->count());
    }

    public function test_an_enquiry_only_reaches_the_shop_whose_site_it_was_sent_from(): void
    {
        $shop = $this->publishedShop();
        $other = $this->publishedShop();
        $otherProduct = Product::query()->create(['shop_id' => $other->id, 'name' => 'Kaju katli', 'price_paise' => 120000]);
        Customer::factory()->for($other)->create(['phone' => '9876543210', 'status' => 'lost']);

        $this->postJson("/api/v1/public/sites/{$shop->slug}/enquiries", ['name' => 'Priya', 'phone' => '9876543210', 'product_id' => $otherProduct->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('product_id');
        $this->postJson("/api/v1/public/sites/{$shop->slug}/enquiries", ['name' => 'Priya', 'phone' => '9876543210'])->assertCreated();

        $this->assertSame(1, $shop->customers()->count());
        $this->assertSame('lost', $other->customers()->sole()->status);
        $this->assertSame(0, $other->enquiries()->count());

        Sanctum::actingAs($other->owner);
        $this->getJson('/api/v1/enquiries')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_ticking_the_box_stores_consent_and_a_later_form_without_it_does_not_remove_it(): void
    {
        $shop = $this->publishedShop();
        $url = "/api/v1/public/sites/{$shop->slug}/enquiries";

        $this->postJson($url, ['name' => 'Priya', 'phone' => '9876543210', 'consent' => false])->assertCreated();
        $customer = $shop->customers()->sole();
        $this->assertFalse($customer->whatsapp_consent);
        $this->assertNull($customer->consent_text);

        $this->postJson($url, ['name' => 'Priya', 'phone' => '9876543210', 'consent' => true, 'source' => 'qr', 'language' => 'mr'])->assertCreated();
        $customer->refresh();
        $this->assertTrue($customer->whatsapp_consent);
        $this->assertSame('qr', $customer->consent_source);
        $this->assertSame(ConsentText::for($shop, 'en'), $customer->consent_text);

        $this->postJson($url, ['name' => 'Priya', 'phone' => '9876543210'])->assertCreated();
        $this->assertTrue($customer->refresh()->whatsapp_consent);
    }

    public function test_the_owner_turning_consent_off_is_an_opt_out_and_fresh_consent_on_the_form_brings_it_back(): void
    {
        $shop = $this->publishedShop();
        $customer = Customer::factory()->for($shop)->create(['phone' => '9876543210', 'whatsapp_consent' => true, 'consent_at' => now()->subMonth()]);

        Sanctum::actingAs($shop->owner);
        $this->patchJson("/api/v1/customers/{$customer->id}", ['whatsapp_consent' => false])
            ->assertOk()
            ->assertJsonPath('data.opted_out', true);
        $customer->refresh();
        $this->assertFalse($customer->whatsapp_consent);
        $this->assertNotNull($customer->opted_out_at);

        $this->postJson("/api/v1/public/sites/{$shop->slug}/enquiries", ['name' => 'Priya', 'phone' => '9876543210', 'consent' => true])->assertCreated();
        $customer->refresh();
        $this->assertTrue($customer->whatsapp_consent);
        $this->assertNull($customer->opted_out_at);
    }

    public function test_feedback_is_stored_and_every_rating_gets_the_google_link(): void
    {
        $shop = $this->publishedShop(['site' => ['google_review_url' => 'https://g.page/r/abc/review']]);
        $url = "/api/v1/public/sites/{$shop->slug}/feedback";

        $this->postJson($url, ['rating' => 5, 'comment' => 'Lovely', 'name' => 'Asha', 'phone' => '+91 98765 43210', 'source' => 'qr'])
            ->assertCreated()
            ->assertExactJson(['ok' => true, 'google_review_url' => 'https://g.page/r/abc/review']);
        $this->postJson($url, ['rating' => 1, 'comment' => 'Rude staff'])
            ->assertCreated()
            ->assertJsonPath('google_review_url', 'https://g.page/r/abc/review');

        $this->assertSame(2, Feedback::query()->count());
        $first = Feedback::query()->where('rating', 5)->sole();
        $this->assertSame('qr', $first->source);
        $this->assertSame('9876543210', $first->phone);
        $this->assertSame($shop->customers()->sole()->id, $first->customer_id);
        $this->assertSame('new', $shop->customers()->sole()->status);

        $notes = $shop->feed()->pluck('title');
        $this->assertCount(1, $notes);
        $this->assertStringContainsString('1-star', $notes->first());
    }

    public function test_feedback_is_validated_and_the_honeypot_stores_nothing(): void
    {
        $shop = $this->publishedShop();
        $url = "/api/v1/public/sites/{$shop->slug}/feedback";

        $this->postJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('rating');
        $this->postJson($url, ['rating' => 6])->assertUnprocessable()->assertJsonValidationErrors('rating');
        $this->postJson($url, ['rating' => 4, 'phone' => '12345'])->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->postJson($url, ['rating' => 5, 'website' => 'http://spam.example'])->assertCreated()->assertJsonPath('ok', true);

        $this->assertSame(0, Feedback::query()->count());
    }

    public function test_the_form_endpoints_are_limited_per_ip(): void
    {
        $shop = $this->publishedShop();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson("/api/v1/public/sites/{$shop->slug}/feedback", ['rating' => 5])->assertCreated();
        }
        $this->postJson("/api/v1/public/sites/{$shop->slug}/feedback", ['rating' => 5])->assertTooManyRequests();
    }
}
