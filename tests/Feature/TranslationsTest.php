<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Models\User;
use App\Services\Playbooks;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TranslationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_backend_string_has_hindi_and_marathi(): void
    {
        $keys = collect(File::allFiles(app_path()))
            ->flatMap(function ($file): array {
                preg_match_all("/(?:__|trans_choice)\\('((?:[^'\\\\]|\\\\.)*)'/", $file->getContents(), $matches);

                return $matches[1];
            })
            ->reject(fn (string $key): bool => str_ends_with($key, '.'))
            ->merge(array_values(Shop::CATEGORIES))
            ->merge(array_column(Playbooks::FORMATS, 'label'))
            ->merge(array_values(Playbooks::ANGLE_WHY))
            ->merge([':count reel|:count reels', ':count post|:count posts', ':count WhatsApp offer|:count WhatsApp offers'])
            ->merge(['role.owner', 'role.manager', 'role.staff'])
            ->merge(array_map(fn (string $status): string => "status.{$status}", ['draft', 'ready', 'approved', 'scheduled', 'posted', 'skipped']))
            ->unique();

        foreach (['hi', 'mr'] as $locale) {
            $lines = json_decode(File::get(lang_path("{$locale}.json")), true);
            $missing = $keys->reject(fn (string $key): bool => isset($lines[$key]))->values()->all();

            $this->assertSame([], $missing, "Missing {$locale} translations");
        }
    }

    public function test_api_answers_in_the_language_the_client_asks_for(): void
    {
        $this->postJson('/api/v1/auth/request-code', ['phone' => '9000000000', 'purpose' => 'login'], ['Accept-Language' => 'mr'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone.0', 'या मोबाइल नंबरने अजून खाते नाही. नवीन खाते तयार करा.');

        $this->postJson('/api/v1/auth/request-code', ['phone' => '9000000000', 'purpose' => 'login'])
            ->assertJsonPath('errors.phone.0', 'No account uses this mobile number yet. Create one instead.');
    }

    public function test_role_label_follows_the_language(): void
    {
        $this->seed(PackageSeeder::class);
        $user = User::factory()->create();
        Shop::factory()->ready()->create(['owner_id' => $user->id]);

        $this->actingAs($user)
            ->getJson('/api/v1/me', ['Accept-Language' => 'hi'])
            ->assertOk()
            ->assertJsonPath('user.role_label', 'मालिक');
    }
}
