<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What the label of a packed product says (net quantity, unit price, maker, country of origin, best before), shown
     * with the product on the website as the Legal Metrology (Packaged Commodities) Rules ask.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('label')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('label');
        });
    }
};
