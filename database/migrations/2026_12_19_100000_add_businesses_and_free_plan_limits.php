<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Final_phase-1: one account can run several businesses, the Free plan gives 7 free posts per
 * account, and free grants are remembered by email, phone, device and network so the Free plan
 * cannot be claimed again with throwaway or extra email addresses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // The business this account is working in right now (switchable from the sidebar).
            $table->foreignId('current_shop_id')->nullable()->after('locale')->constrained('shops')->nullOnDelete();
            // The email in a canonical form (lowercase, no +tag, no dots for Gmail) to stop duplicate sign-ups.
            $table->string('email_key', 190)->nullable()->after('email')->index();
            $table->unsignedTinyInteger('free_posts_used')->default(0)->after('is_admin');
        });

        // Messages are paid with credits (per person reached) instead of the wallet.
        Schema::table('messages', function (Blueprint $table) {
            $table->unsignedInteger('credits')->default(0)->after('recipients');
        });

        Schema::create('free_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email_key', 64)->index(); // sha256 of the canonical email
            $table->string('phone_key', 64)->nullable()->index();
            $table->string('device_key', 64)->nullable()->index();
            $table->string('ip_key', 64)->nullable()->index();
            $table->unsignedTinyInteger('posts'); // 7, or 0 when the grant was refused
            $table->string('refused_because', 20)->nullable(); // email | phone | device | network
            $table->timestamp('created_at')->useCurrent();
        });

        // Existing accounts keep working where they are: their current business is the one they own.
        DB::table('users')->orderBy('id')->each(function (object $user): void {
            $shopId = DB::table('shops')->where('owner_id', $user->id)->orderBy('id')->value('id');
            DB::table('users')->where('id', $user->id)->update([
                'current_shop_id' => $shopId,
                'email_key' => self::emailKey((string) $user->email),
            ]);
        });

        // Owners always have a members row so the team list and roles are complete.
        DB::table('shops')->orderBy('id')->each(function (object $shop): void {
            $exists = DB::table('shop_members')->where('shop_id', $shop->id)->where('user_id', $shop->owner_id)->exists();
            if (! $exists) {
                $owner = DB::table('users')->where('id', $shop->owner_id)->first(['name', 'phone']);
                DB::table('shop_members')->insert([
                    'shop_id' => $shop->id,
                    'user_id' => $shop->owner_id,
                    'name' => $owner->name ?? 'Owner',
                    'phone' => $owner->phone ?? null,
                    'role' => 'owner',
                    'joined_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('free_grants');

        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn('credits');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_shop_id');
            $table->dropIndex(['email_key']);
            $table->dropColumn(['email_key', 'free_posts_used']);
        });
    }

    /**
     * Same rule as App\Services\EmailAddress::key(), copied so the migration never depends on app code.
     */
    private static function emailKey(string $email): string
    {
        $email = mb_strtolower(trim($email));
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $local = explode('+', $local, 2)[0];
        if (in_array($domain, ['gmail.com', 'googlemail.com'], true)) {
            $local = str_replace('.', '', $local);
            $domain = 'gmail.com';
        }

        return $local.'@'.$domain;
    }
};
