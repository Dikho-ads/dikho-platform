<?php

namespace Tests\Feature;

use App\Models\Occasion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\UsesDikhoBackend;
use Tests\TestCase;

class SyncOccasionsCommandTest extends TestCase
{
    use RefreshDatabase;
    use UsesDikhoBackend;

    public function test_upserts_events_by_slug_and_keeps_weights_the_backend_leaves_out(): void
    {
        $this->freezeTime();
        Occasion::query()->create(['slug' => 'holi', 'name' => 'Holi (old)', 'kind' => 'festival', 'region' => 'india', 'starts_on' => '2027-03-20', 'ends_on' => '2027-03-20', 'weights' => ['sweets' => 0.8], 'photo_slot' => 'occasion-holi']);
        Occasion::query()->create(['slug' => 'sawai-gandharva', 'name' => 'Sawai Gandharva', 'kind' => 'local', 'region' => 'pune', 'starts_on' => '2026-12-09', 'ends_on' => '2026-12-13']);
        $this->configureBackend();
        Http::fake([self::BACKEND.'/api/v1/events*' => Http::response(['data' => [
            ['slug' => 'holi', 'name' => 'Holi', 'nameHi' => 'होली', 'nameMr' => 'होळी', 'kind' => 'festival', 'region' => 'india', 'startsOn' => '2027-03-22', 'endsOn' => '2027-03-22', 'weights' => [], 'rule' => 'Colours, not chemicals'],
            ['slug' => 'akshaya-tritiya', 'name' => 'Akshaya Tritiya', 'kind' => 'unknown-kind', 'region' => 'maharashtra', 'startsOn' => '2027-05-09', 'weights' => ['grocery' => 0.6, 'jewellery' => 1]],
            ['slug' => '', 'name' => 'No slug', 'startsOn' => '2027-01-01'],
        ]])]);

        $this->artisan('dikho:sync-occasions')->expectsOutputToContain('2 occasions synced')->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request->url() === self::BACKEND.'/api/v1/events?from='.now()->subDays(7)->toDateString().'&to='.now()->addDays(150)->toDateString());
        $holi = Occasion::query()->where('slug', 'holi')->sole();
        $this->assertSame(['Holi', 'होळी', '2027-03-22', ['sweets' => 0.8], 'Colours, not chemicals'], [$holi->name, $holi->name_mr, $holi->starts_on->toDateString(), $holi->weights, $holi->rule]);
        $new = Occasion::query()->where('slug', 'akshaya-tritiya')->sole();
        $this->assertSame(['moment', '2027-05-09', ['kirana' => 0.6], 'occasion-akshaya-tritiya'], [$new->kind, $new->ends_on->toDateString(), $new->weights, $new->photo_slot]);
        $this->assertTrue(Occasion::query()->where('slug', 'sawai-gandharva')->exists());
    }

    public function test_reports_failure_when_the_backend_is_down(): void
    {
        $this->configureBackend();
        Http::fake([self::BACKEND.'/api/v1/events*' => Http::response(['message' => 'down'], 500)]);

        $this->artisan('dikho:sync-occasions')->assertFailed();
    }

    public function test_does_nothing_without_a_backend(): void
    {
        Http::preventStrayRequests();
        config(['services.dikho_backend.token' => null]);

        $this->artisan('dikho:sync-occasions')->assertSuccessful();
    }
}
