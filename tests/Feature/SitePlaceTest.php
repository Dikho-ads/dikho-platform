<?php

namespace Tests\Feature;

use App\Models\Shop;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SitePlaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.places.gap' => 0, 'services.places.contact' => 'help@dikho.test']);
        $this->seed(PackageSeeder::class);
        Sanctum::actingAs(Shop::factory()->ready()->create()->owner);
    }

    /** @return array<string, mixed> */
    private function street(): array
    {
        return [
            'lat' => '20.0059123', 'lon' => '73.7652456', 'name' => 'College Road',
            'display_name' => 'College Road, Gangapur, Nashik, Maharashtra, 422005, India',
            'boundingbox' => ['20.0040', '20.0075', '73.7630', '73.7670'],
        ];
    }

    public function test_words_are_looked_up_in_india_and_the_answer_is_kept(): void
    {
        Http::fake(['nominatim.openstreetmap.org/search*' => Http::response([$this->street()])]);

        foreach ([1, 2] as $time) {
            $this->getJson('/api/v1/site/places?q=College Road, Nashik&lang=mr')
                ->assertOk()
                ->assertJsonPath('problem', null)
                ->assertJsonPath('data.0', [
                    'title' => 'College Road', 'detail' => 'Gangapur, Nashik, Maharashtra, 422005',
                    'lat' => 20.005912, 'lng' => 73.765246, 'zoom' => 16, 'exact' => false,
                ]);
        }

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r): bool => $r['countrycodes'] === 'in' && $r['accept-language'] === 'mr,hi,en'
            && str_contains($r->header('User-Agent')[0], 'help@dikho.test'));
    }

    public function test_a_shop_name_the_map_does_not_know_is_left_out(): void
    {
        Http::fake(fn (Request $r) => Http::response(str_starts_with((string) $r['q'], 'Sai Mobile') ? [] : [$this->street()]));

        $this->getJson('/api/v1/site/places?q=Sai Mobile Point, College Road, Nashik')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'College Road');

        Http::assertSentCount(2);
    }

    public function test_nothing_found_and_a_server_that_does_not_answer_are_told_apart(): void
    {
        Http::fakeSequence()->push([])->push('', 503);

        $this->getJson('/api/v1/site/places?q=Zzzzzz')->assertOk()->assertExactJson(['data' => [], 'problem' => 'none']);
        $this->getJson('/api/v1/site/places?q=Nashik')->assertOk()->assertExactJson(['data' => [], 'problem' => 'busy']);
    }

    /** @return array<string, array{0: string, 1: float, 2: float}> */
    public static function exactPlaces(): array
    {
        return [
            'coordinates' => ['20.005912, 73.765246', 20.005912, 73.765246],
            'coordinates with signs' => ['20.0059° N, 73.7652° E', 20.0059, 73.7652],
            'the pin of a place, not the middle of the map' => ['https://www.google.com/maps/place/Sai+Mobile+Point/@20.0011,73.7601,17z/data=!3m1!4b1!4m6!3m5!1s0x3bdd:0x1!8m2!3d20.0059123!4d73.7652456!16s', 20.005912, 73.765246],
            'a search link' => ['https://www.google.com/maps/search/?api=1&query=20.0059%2C73.7652', 20.0059, 73.7652],
            'a short query' => ['https://maps.google.com/?q=20.0059,73.7652', 20.0059, 73.7652],
            'the middle of the map' => ['https://www.google.co.in/maps/@20.0059,73.7652,18z', 20.0059, 73.7652],
            'words around the link' => ["Sai Mobile Point\nhttps://maps.google.com/?q=20.0059,73.7652", 20.0059, 73.7652],
        ];
    }

    #[DataProvider('exactPlaces')]
    public function test_coordinates_and_full_map_links_are_read_without_asking_anyone(string $query, float $lat, float $lng): void
    {
        Http::fake();

        $this->getJson('/api/v1/site/places?'.http_build_query(['q' => $query]))
            ->assertOk()
            ->assertJsonPath('data.0.lat', $lat)
            ->assertJsonPath('data.0.lng', $lng)
            ->assertJsonPath('data.0.exact', true);

        Http::assertNothingSent();
    }

    public function test_a_short_map_link_is_followed_to_the_place(): void
    {
        Http::fake(['maps.app.goo.gl/*' => Http::response('', 302, ['Location' => 'https://www.google.com/maps/place/Sai+Mobile+Point/@20.1,73.1,17z/data=!8m2!3d20.0059!4d73.7652'])]);

        $this->getJson('/api/v1/site/places?q='.urlencode('https://maps.app.goo.gl/AbC123'))
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Sai Mobile Point')
            ->assertJsonPath('data.0.lat', 20.0059)
            ->assertJsonPath('data.0.exact', true);

        Http::assertSentCount(1);
    }

    public function test_a_link_with_only_an_address_is_looked_up(): void
    {
        Http::fake([
            'maps.app.goo.gl/*' => Http::response('', 302, ['Location' => 'https://maps.google.com/?q=Sai+Mobile+Point,+College+Road,+Nashik&ftid=0x1:0x2']),
            'maps.google.com/*' => Http::response('<html></html>'),
            'nominatim.openstreetmap.org/*' => fn (Request $r) => Http::response(str_starts_with((string) $r['q'], 'Sai') ? [] : [$this->street()]),
        ]);

        $this->getJson('/api/v1/site/places?q='.urlencode('https://maps.app.goo.gl/AbC123'))
            ->assertOk()
            ->assertJsonPath('data.0.title', 'College Road')
            ->assertJsonPath('data.0.exact', false);
    }

    public function test_only_google_maps_addresses_are_ever_opened(): void
    {
        Http::fake(['maps.app.goo.gl/*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data'])]);

        foreach (['http://127.0.0.1:8000/admin', 'https://www.google.com:8443/maps', 'https://www.google.com@evil.test/maps', 'https://evil.test/?q=20.0059,73.7652', 'https://maps.app.goo.gl/AbC123'] as $link) {
            $this->getJson('/api/v1/site/places?q='.urlencode($link))->assertOk()->assertExactJson(['data' => [], 'problem' => 'link']);
        }

        Http::assertSentCount(1);
    }

    public function test_it_tells_what_stands_under_the_pin(): void
    {
        Http::fake(['nominatim.openstreetmap.org/reverse*' => Http::response(['address' => ['road' => 'College Road', 'suburb' => 'Gangapur', 'city' => 'Nashik', 'state' => 'Maharashtra', 'postcode' => '422 005']])]);

        $this->getJson('/api/v1/site/places/near?lat=20.005912&lng=73.765246')
            ->assertOk()
            ->assertExactJson(['data' => ['line' => 'College Road, Gangapur, Nashik', 'pincode' => '422005']]);
    }

    public function test_an_unknown_point_and_a_silent_server_give_no_line(): void
    {
        Http::fakeSequence()->push(['error' => 'Unable to geocode'])->pushFailedConnection();

        $this->getJson('/api/v1/site/places/near?lat=10&lng=70')->assertOk()->assertExactJson(['data' => null]);
        $this->getJson('/api/v1/site/places/near?lat=11&lng=70')->assertOk()->assertExactJson(['data' => null]);
        $this->getJson('/api/v1/site/places/near?lat=200&lng=70')->assertUnprocessable();
    }
}
