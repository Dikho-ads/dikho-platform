<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Business types (config/business.php), the public website, uploaded photos, and one contact list
// for leads and customers (customers + enquiries), plus customer feedback.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->string('business_type', 40)->nullable()->after('category'); // key in config/business.php types
            $table->string('main_category', 20)->nullable()->after('business_type'); // its group
            $table->string('site_template', 20)->nullable()->after('main_category'); // null = the type's template
            $table->json('site')->nullable()->after('brand'); // website content, see ShopSite
            $table->timestamp('site_published_at')->nullable()->after('site');
            $table->index('business_type');
        });

        foreach (config('business.legacy') as $category => $type) {
            DB::table('shops')->where('category', $category)->whereNull('business_type')->update([
                'business_type' => $type,
                'main_category' => config("business.types.{$type}.group"),
            ]);
        }

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 12); // logo | cover | photo | product
            $table->string('path');
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->unsignedInteger('size_bytes')->default(0);
            $table->string('caption')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['shop_id', 'kind']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('media_id')->nullable()->after('photo_slot')->constrained('media')->nullOnDelete();
            $table->string('description')->nullable()->after('name');
            $table->unsignedSmallInteger('sort')->default(0)->after('is_hero');
        });

        Schema::table('customers', function (Blueprint $table) {
            // Lead pipeline: new -> contacted -> interested -> won (bought) | lost (not interested).
            $table->string('status', 12)->default('new')->after('stage');
            $table->string('interest')->nullable()->after('status'); // what they asked about
            $table->timestamp('last_contacted_at')->nullable()->after('interest');
            $table->date('follow_up_on')->nullable()->after('last_contacted_at');
            $table->string('consent_source', 20)->nullable()->after('consent_at'); // website | offer | qr | in_shop | imported
            $table->string('consent_text')->nullable()->after('consent_source');
            $table->timestamp('opted_out_at')->nullable()->after('consent_text');
            $table->json('tags')->nullable()->after('notes');
            $table->index(['shop_id', 'status']);
        });

        DB::table('customers')->where('visits', '>', 0)->update(['status' => 'won']);

        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('content_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 12); // website | offer | qr | whatsapp | call | walk_in | manual
            $table->string('name')->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 10)->default('new'); // new | replied | closed
            $table->timestamp('handled_at')->nullable();
            $table->json('meta')->nullable(); // page, utm, language
            $table->timestamps();
            $table->index(['shop_id', 'status', 'created_at']);
        });

        Schema::create('feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name')->nullable();
            $table->string('phone', 20)->nullable();
            $table->unsignedTinyInteger('rating'); // 1..5
            $table->text('comment')->nullable();
            $table->string('source', 12)->default('website'); // website | qr | whatsapp | manual
            $table->boolean('show_on_site')->default(false);
            $table->text('reply')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['shop_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback');
        Schema::dropIfExists('enquiries');

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['shop_id', 'status']);
            $table->dropColumn(['status', 'interest', 'last_contacted_at', 'follow_up_on', 'consent_source', 'consent_text', 'opted_out_at', 'tags']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('media_id');
            $table->dropColumn(['description', 'sort']);
        });

        Schema::dropIfExists('media');

        Schema::table('shops', function (Blueprint $table) {
            $table->dropIndex(['business_type']);
            $table->dropColumn(['business_type', 'main_category', 'site_template', 'site', 'site_published_at']);
        });
    }
};
