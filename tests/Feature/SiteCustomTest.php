<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Shop;
use App\Services\SiteCustom;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SiteCustomTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        Storage::fake('public');
        $this->seed(PackageSeeder::class);
    }

    private function owner(): Shop
    {
        $shop = Shop::factory()->ready()->create(['business_type' => 'mobile_shop', 'site_published_at' => now()]);
        Sanctum::actingAs($shop->owner);

        return $shop;
    }

    private function photo(Shop $shop): Media
    {
        return $shop->media()->create(['kind' => 'section', 'path' => "shops/{$shop->id}/s.jpg", 'width' => 10, 'height' => 10, 'size_bytes' => 1, 'sort' => 1]);
    }

    public function test_a_website_starts_with_the_look_of_its_design(): void
    {
        $this->owner();

        $response = $this->getJson('/api/v1/site')->assertOk()->assertJsonPath('preview.custom', null);

        $this->assertStringContainsString('"custom":{}', $response->getContent());
    }

    public function test_only_the_parts_that_were_sent_change_and_null_puts_a_part_back(): void
    {
        $this->owner();

        $this->patchJson('/api/v1/site', ['custom' => ['accent' => '#0F766E', 'dark' => '#0d2b28', 'fonts' => 'clean', 'corners' => 'round', 'mode' => 'dark']])
            ->assertOk()
            ->assertJsonPath('data.custom.accent', '#0f766e')
            ->assertJsonPath('preview.custom.mode', 'dark');

        $this->patchJson('/api/v1/site', ['custom' => ['hero' => ['title' => '  Phones for every pocket.  ', 'text' => '', 'facts' => false], 'button' => ['to' => 'call']]])
            ->assertOk()
            ->assertJsonPath('data.custom.accent', '#0f766e')
            ->assertJsonPath('data.custom.hero', ['title' => 'Phones for every pocket.', 'facts' => false])
            ->assertJsonPath('data.custom.button', ['to' => 'call']);

        $this->patchJson('/api/v1/site', ['custom' => ['accent' => null, 'hero' => null]])
            ->assertOk()
            ->assertJsonMissingPath('data.custom.accent')
            ->assertJsonMissingPath('data.custom.hero')
            ->assertJsonPath('data.custom.dark', '#0d2b28');
    }

    public function test_the_whole_look_can_be_cleared_together_with_a_new_design(): void
    {
        $shop = $this->owner();
        $this->patchJson('/api/v1/site', ['custom' => ['accent' => '#0f766e']])->assertOk();

        $this->patchJson('/api/v1/site', ['template' => 'kirana', 'custom' => null])
            ->assertOk()
            ->assertJsonPath('preview.template', 'kirana')
            ->assertJsonPath('preview.custom', null);

        $this->assertSame([], $shop->fresh()->site['custom']);
    }

    public function test_sections_keep_their_order_words_and_photos(): void
    {
        $shop = $this->owner();
        $photo = $this->photo($shop);

        $this->patchJson('/api/v1/site', ['custom' => ['sections' => [
            ['key' => 'services', 'title' => ' What we do ', 'look' => 'cards', 'tone' => 'night'],
            ['key' => 'own_abc123', 'title' => 'Bulk orders', 'text' => "For offices.\nAsk for a price list.", 'look' => 'flip', 'photo_id' => $photo->id, 'button' => 'Call us', 'link' => 'main'],
            ['key' => 'products', 'on' => false],
            ['key' => 'about', 'photo_id' => 0, 'look' => 'cards', 'button' => 'Not for this one'],
        ]]])->assertOk()
            ->assertJsonPath('data.custom.sections.1.photo_id', $photo->id)
            ->assertJsonPath('preview.custom.sections.0', ['key' => 'services', 'title' => 'What we do', 'look' => 'cards', 'tone' => 'night'])
            ->assertJsonPath('preview.custom.sections.1.text', "For offices.\nAsk for a price list.")
            ->assertJsonPath('preview.custom.sections.1.photo', $photo->url())
            ->assertJsonMissingPath('preview.custom.sections.1.photo_id')
            ->assertJsonPath('preview.custom.sections.2', ['key' => 'products', 'on' => false])
            ->assertJsonPath('preview.custom.sections.3', ['key' => 'about', 'photo' => false]);
    }

    public function test_a_removed_photo_leaves_the_section_with_the_photo_of_its_design(): void
    {
        $shop = $this->owner();
        $photo = $this->photo($shop);
        $this->patchJson('/api/v1/site', ['custom' => ['sections' => [['key' => 'about', 'photo_id' => $photo->id]]]])->assertOk();

        $this->deleteJson("/api/v1/media/{$photo->id}")->assertSuccessful();

        $this->getJson('/api/v1/site')->assertOk()->assertJsonPath('preview.custom.sections.0', ['key' => 'about']);
    }

    public function test_details_the_law_asks_for_cannot_be_hidden(): void
    {
        $this->owner();

        $this->patchJson('/api/v1/site', ['custom' => ['sections' => [['key' => 'trade', 'on' => false], ['key' => 'faq', 'on' => false]]]])
            ->assertOk()
            ->assertJsonPath('data.custom.sections', [['key' => 'trade'], ['key' => 'faq', 'on' => false]]);
    }

    public function test_an_owner_can_add_six_sections_of_their_own(): void
    {
        $this->owner();
        $sections = array_map(fn (int $i): array => ['key' => "own_s{$i}", 'title' => "Section {$i}"], range(1, 7));

        $this->patchJson('/api/v1/site', ['custom' => ['sections' => $sections]])
            ->assertOk()
            ->assertJsonCount(6, 'data.custom.sections');
    }

    public function test_wrong_values_are_refused(): void
    {
        $this->owner();
        $foreign = $this->photo(Shop::factory()->ready()->create());

        $wrong = [
            'custom.accent' => ['accent' => 'red;}'],
            'custom.fonts' => ['fonts' => 'comic'],
            'custom.corners' => ['corners' => 'pill'],
            'custom.hero.title' => ['hero' => ['title' => str_repeat('a', 81)]],
            'custom.button.to' => ['button' => ['to' => 'fax']],
            'custom.sections.0.key' => ['sections' => [['key' => 'footer']]],
            'custom.sections.0.photo_id' => ['sections' => [['key' => 'about', 'photo_id' => $foreign->id]]],
            'custom.sections.0.link' => ['sections' => [['key' => 'own_a', 'link' => 'javascript:alert(1)']]],
            'custom.sections.1.key' => ['sections' => [['key' => 'faq'], ['key' => 'faq']]],
        ];

        foreach ($wrong as $field => $custom) {
            $this->patchJson('/api/v1/site', ['custom' => $custom])->assertUnprocessable()->assertJsonValidationErrors($field);
        }
    }

    public function test_the_live_website_and_the_review_page_show_the_look(): void
    {
        $shop = $this->owner();
        $this->patchJson('/api/v1/site', ['custom' => ['accent' => '#0f766e', 'hero' => ['title' => 'Phones for every pocket.']]])->assertOk();

        $this->getJson("/api/v1/public/sites/{$shop->slug}")->assertOk()
            ->assertJsonPath('custom.accent', '#0f766e')
            ->assertJsonPath('custom.hero.title', 'Phones for every pocket.');
        $this->getJson("/api/v1/public/sites/{$shop->slug}/feedback")->assertOk();
        $this->assertSame(['accent' => '#0f766e'], app(SiteCustom::class)->style($shop->fresh()));
    }

    public function test_section_photos_stay_out_of_the_gallery(): void
    {
        $this->owner();

        $url = $this->post('/api/v1/media', ['file' => UploadedFile::fake()->image('team.jpg', 800, 600), 'kind' => 'section'], ['Accept' => 'application/json'])
            ->assertSuccessful()
            ->assertJsonPath('data.kind', 'section')
            ->json('data.url');

        $gallery = $this->getJson('/api/v1/site')->assertOk()->json('preview.gallery');
        $this->assertNotContains($url, array_column($gallery, 'url'));
    }
}
