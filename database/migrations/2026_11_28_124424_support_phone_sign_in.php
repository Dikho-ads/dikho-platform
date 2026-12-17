<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('login_codes', function (Blueprint $table) {
            $table->renameColumn('email', 'identifier');
        });

        Schema::table('login_codes', function (Blueprint $table) {
            $table->string('channel', 10)->default('email');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone']);
        });

        Schema::table('login_codes', function (Blueprint $table) {
            $table->dropColumn('channel');
        });

        Schema::table('login_codes', function (Blueprint $table) {
            $table->renameColumn('identifier', 'email');
        });
    }
};
