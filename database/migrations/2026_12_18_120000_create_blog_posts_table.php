<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The public blog (/blog): guides for local business owners, written in en, hi and mr and managed
// by Dikho admins from /admin/blog. users.is_admin marks the people who may write them.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('locale');
        });

        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('topic', 20)->default('general'); // google | whatsapp | reviews | festivals | marketing | general
            $table->json('title'); // {"en": "...", "hi": "...", "mr": "..."}
            $table->json('summary')->nullable();
            $table->json('body'); // markdown per language
            $table->unsignedTinyInteger('reading_minutes')->default(3);
            $table->string('status', 10)->default('draft'); // draft | published
            $table->timestamp('published_at')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};
