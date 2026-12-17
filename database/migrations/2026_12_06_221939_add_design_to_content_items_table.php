<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_items', function (Blueprint $table) {
            $table->string('design_status', 8)->nullable(); // making | ready | failed
            $table->string('design_creative_id', 64)->nullable()->index();
            $table->string('design_path')->nullable();
            $table->json('design_meta')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('content_items', function (Blueprint $table) {
            $table->dropIndex(['design_creative_id']);
            $table->dropColumn(['design_status', 'design_creative_id', 'design_path', 'design_meta']);
        });
    }
};
