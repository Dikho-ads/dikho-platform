<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Shop;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * What the law asks a business to show on its website, and what its trade may not show.
 */
class SiteRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->seed(PackageSeeder::class);
    }

    private function owner(string $type): Shop
    {
        $shop = Shop::factory()->ready()->create([
            'business_type' => $type, 'site_published_at' => now(), 'rating' => 4.8, 'reviews_count' => 120,
            'site' => ['offer' => ['title' => '20% off', 'detail' => '', 'ends_on' => null], 'google_review_url' => 'https://g.page/r/x/review'],
        ]);
        $shop->feedback()->create(['rating' => 5, 'comment' => 'Very good', 'name' => 'Asha', 'show_on_site' => true, 'source' => 'website']);
        Sanctum::actingAs($shop->owner);

        return $shop;
    }

    public function test_a_restaurant_is_asked_for_its_fssai_number_and_shows_it(): void
    {
        $shop = $this->owner('restaurant');

        $this->getJson('/api/v1/site')->assertOk()
            ->assertJsonPath('data.rules.fssai', true)
            ->assertJsonPath('data.rules.missing', ['fssai']);
        $this->patchJson('/api/v1/site', ['legal' => ['fssai' => '12345']])->assertUnprocessable()->assertJsonValidationErrors('legal.fssai');
        $this->patchJson('/api/v1/site', ['legal' => ['fssai' => '11526001000123']])->assertOk()->assertJsonPath('data.rules.missing', []);

        $this->getJson("/api/v1/public/sites/{$shop->slug}")->assertOk()
            ->assertJsonPath('legal.fssai', '11526001000123')
            ->assertJsonPath('rating.value', 4.8)
            ->assertJsonPath('offer.title', '20% off');
    }

    public function test_a_clinic_shows_rates_and_doctors_but_no_reviews_or_offers(): void
    {
        $shop = $this->owner('clinic');

        $this->getJson('/api/v1/site')->assertOk()
            ->assertJsonPath('data.rules.missing', ['rates', 'people'])
            ->assertJsonPath('data.rules.reviews', false)
            ->assertJsonPath('data.rules.offers', false);
        $this->patchJson('/api/v1/site', [
            'people' => [['name' => 'Dr. Asha Kulkarni', 'qualification' => 'MBBS, MD', 'registration' => 'MMC 2010/01/0001', 'timing' => ''], ['name' => ' ']],
            'rates' => [['en' => 'First consultation', 'hi' => 'पहला परामर्श', 'mr' => 'पहिली तपासणी', 'price' => '400'], ['en' => 'ECG', 'price' => '']],
        ])->assertOk()->assertJsonPath('data.rules.missing', []);

        $this->getJson("/api/v1/public/sites/{$shop->slug}")->assertOk()
            ->assertJsonCount(1, 'people')
            ->assertJsonCount(1, 'rates')
            ->assertJsonPath('rates.0.price', '₹400')
            ->assertJsonPath('rates_updated_on', fn (?string $date): bool => filled($date))
            ->assertJsonPath('consent_text', "Yes, {$shop->name} may send me updates on WhatsApp. I can stop them any time by replying STOP.")
            ->assertJsonPath('rating', null)
            ->assertJsonPath('reviews', [])
            ->assertJsonPath('offer', null)
            ->assertJsonPath('google_review_url', null)
            ->assertJsonPath('feedback_url', null);
    }

    public function test_a_builder_shows_rera_numbers_with_the_authoritys_website(): void
    {
        $shop = $this->owner('builder');

        $this->patchJson('/api/v1/site', ['legal' => ['rera' => [['name' => 'Green Park', 'number' => 'P52100012345', 'url' => 'not a link']]]])
            ->assertUnprocessable()->assertJsonValidationErrors('legal.rera.0.url');
        $this->patchJson('/api/v1/site', ['legal' => [
            'rera' => [['name' => 'Green Park', 'number' => 'P52100012345', 'url' => 'https://maharera.maharashtra.gov.in/project/1'], ['name' => 'No number yet']],
            'rera_site' => 'https://maharera.maharashtra.gov.in/',
        ]])->assertOk();

        $this->getJson("/api/v1/public/sites/{$shop->slug}")->assertOk()
            ->assertJsonCount(1, 'legal.rera')
            ->assertJsonPath('legal.rera.0.number', 'P52100012345')
            ->assertJsonPath('legal.rera_site', 'https://maharera.maharashtra.gov.in/');
    }

    public function test_company_details_and_a_food_licence_show_for_every_type(): void
    {
        $shop = $this->owner('mobile_shop');

        $this->patchJson('/api/v1/site', ['legal' => ['company' => ['name' => 'Sai Mobile Private Limited', 'cin' => 'WRONG']]])
            ->assertUnprocessable()->assertJsonValidationErrors('legal.company.cin');
        $this->patchJson('/api/v1/site', ['legal' => [
            'fssai' => '11526001000123',
            'company' => ['name' => 'Sai Mobile Private Limited', 'cin' => 'U52100MH2020PTC123456', 'office' => 'College Road, Nashik'],
        ]])->assertOk()->assertJsonPath('data.rules.missing', []);

        $this->getJson("/api/v1/public/sites/{$shop->slug}")->assertOk()
            ->assertJsonPath('legal.fssai', '11526001000123')
            ->assertJsonPath('legal.company.cin', 'U52100MH2020PTC123456');
    }

    private function certificateLogo(Shop $shop): Media
    {
        return $shop->media()->create(['kind' => 'certificate', 'path' => "shops/{$shop->id}/certificate-".fake()->unique()->lexify('????').'.webp', 'width' => 10, 'height' => 10, 'size_bytes' => 1, 'sort' => 1]);
    }

    public function test_an_owner_adds_registrations_and_certificates_with_their_logos(): void
    {
        $shop = $this->owner('mobile_shop');
        $logo = $this->certificateLogo($shop);
        $fssaiLogo = $this->certificateLogo($shop);

        $this->patchJson('/api/v1/site', ['legal' => [
            'fssai' => '11526001000123',
            'fssai_logo_id' => $fssaiLogo->id,
            'certificates' => [
                ['kind' => 'udyam', 'name' => 'not kept', 'number' => 'UDYAM-MH-18-0012345', 'url' => 'https://udyamregistration.gov.in/', 'logo_id' => $logo->id],
                ['kind' => 'shop_act', 'number' => ' 2231000312345678 '],
                ['kind' => 'other', 'name' => 'Best Dealer Award 2026'],
                ['kind' => 'iso', 'number' => ' '],
            ],
        ]])->assertOk()
            ->assertJsonCount(3, 'data.legal.certificates')
            ->assertJsonPath('data.legal.fssai_logo', $fssaiLogo->url())
            ->assertJsonPath('data.legal.certificates.0.logo_id', $logo->id);

        $this->getJson("/api/v1/public/sites/{$shop->slug}")->assertOk()
            ->assertJsonPath('legal.fssai_logo', $fssaiLogo->url())
            ->assertJsonPath('legal.certificates', [
                ['kind' => 'udyam', 'name' => null, 'number' => 'UDYAM-MH-18-0012345', 'url' => 'https://udyamregistration.gov.in/', 'logo' => $logo->url()],
                ['kind' => 'shop_act', 'name' => null, 'number' => '2231000312345678', 'url' => null, 'logo' => null],
                ['kind' => 'other', 'name' => 'Best Dealer Award 2026', 'number' => null, 'url' => null, 'logo' => null],
            ]);
    }

    public function test_wrong_certificates_are_refused(): void
    {
        $shop = $this->owner('mobile_shop');
        $foreign = $this->certificateLogo(Shop::factory()->ready()->create());

        $wrong = [
            'number' => [['kind' => 'udyam', 'number' => 'MH-123'], ['kind' => 'gst', 'number' => '27ABCDE1234F1X5'], ['kind' => 'gst', 'number' => null]],
            'kind' => [['kind' => 'nobel_prize', 'number' => '1']],
            'name' => [['kind' => 'other', 'number' => '12']],
            'url' => [['kind' => 'iso', 'number' => '9001', 'url' => 'javascript:alert(1)']],
            'logo_id' => [['kind' => 'iso', 'number' => '9001', 'logo_id' => $foreign->id]],
        ];
        foreach ($wrong as $field => $certificates) {
            foreach ($certificates as $certificate) {
                $this->patchJson('/api/v1/site', ['legal' => ['certificates' => [$certificate]]])
                    ->assertUnprocessable()->assertJsonValidationErrors("legal.certificates.0.{$field}");
            }
        }

        $this->assertArrayNotHasKey('legal', $shop->fresh()->site);
    }

    public function test_logos_that_are_no_longer_used_are_removed(): void
    {
        $shop = $this->owner('mobile_shop');
        [$old, $new] = [$this->certificateLogo($shop), $this->certificateLogo($shop)];
        $section = $shop->media()->create(['kind' => 'section', 'path' => 'shops/1/s.jpg', 'width' => 10, 'height' => 10, 'size_bytes' => 1, 'sort' => 1]);

        $this->patchJson('/api/v1/site', ['legal' => ['certificates' => [['kind' => 'iso', 'number' => 'ISO 9001:2015', 'logo_id' => $new->id]]]])->assertOk();

        $this->assertModelMissing($old);
        $this->assertModelExists($new);
        $this->assertModelExists($section);

        $this->patchJson('/api/v1/site', ['tagline' => 'Phones and repairs'])->assertOk()->assertJsonPath('data.legal.certificates.0.logo', $new->url());
    }

    public function test_the_owner_can_turn_off_the_ready_answers_and_the_message_form(): void
    {
        $shop = $this->owner('mobile_shop');

        $this->getJson("/api/v1/public/sites/{$shop->slug}")->assertOk()->assertJsonPath('faq_basics', true)->assertJsonPath('show_enquiry', true);
        $this->patchJson('/api/v1/site', ['faq_basics' => false, 'show_enquiry' => false])->assertOk();
        $this->getJson("/api/v1/public/sites/{$shop->slug}")->assertOk()->assertJsonPath('faq_basics', false)->assertJsonPath('show_enquiry', false);
    }

    public function test_a_packed_product_shows_what_its_label_says(): void
    {
        $shop = $this->owner('kirana_store');

        $this->postJson('/api/v1/products', ['name' => 'Toor dal', 'price_paise' => 16000, 'label' => ['net_quantity' => ' 1 kg ', 'origin' => 'India', 'maker' => '']])
            ->assertCreated()->assertJsonPath('data.label', ['net_quantity' => '1 kg', 'origin' => 'India']);
        $this->postJson('/api/v1/products', ['name' => 'Sugar', 'label' => ['weight' => '1 kg']])->assertUnprocessable();

        $this->getJson("/api/v1/public/sites/{$shop->slug}")->assertOk()->assertJsonPath('products.0.label.net_quantity', '1 kg');
    }
}
