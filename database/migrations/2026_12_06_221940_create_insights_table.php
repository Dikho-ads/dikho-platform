<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10); // shop | market
            $table->json('items');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['shop_id', 'kind', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insights');
    }
};
