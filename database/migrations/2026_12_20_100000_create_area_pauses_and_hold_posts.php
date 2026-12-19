<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Final_phase-3: when something sad or serious happens in an area (a disaster, a tragedy), dikho-backend asks the
 * platform to hold cheerful posts of the businesses there for a few days. The pause is kept here and every
 * held post remembers which pause holds it and until when.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('area_pauses', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->json('regions');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('sensitivity', 12)->nullable();
            $table->json('title');
            $table->json('guidance')->nullable();
            $table->timestamp('lifted_at')->nullable();
            $table->timestamps();
        });

        Schema::table('content_items', function (Blueprint $table) {
            $table->string('held_by', 80)->nullable()->after('status')->index();
            $table->date('held_until')->nullable()->after('held_by');
        });
    }

    public function down(): void
    {
        Schema::table('content_items', function (Blueprint $table) {
            $table->dropIndex(['held_by']);
            $table->dropColumn(['held_by', 'held_until']);
        });
        Schema::dropIfExists('area_pauses');
    }
};
