<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_posts', function (Blueprint $table) {
            $table->string('slug', 200)->nullable()->unique();
            $table->string('category', 32)->default('chuyen-trong-bep')->index();
            $table->string('excerpt', 500)->nullable();
            $table->string('cover_image', 200)->nullable();
            $table->json('related_products')->nullable();
            $table->boolean('featured')->default(false);
        });
        Schema::table('shop_post_revisions', fn (Blueprint $table) => $table->json('metadata')->nullable());
    }

    public function down(): void
    {
        Schema::table('shop_posts', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropIndex(['category']);
            $table->dropColumn(['slug', 'category', 'excerpt', 'cover_image', 'related_products', 'featured']);
        });
        Schema::table('shop_post_revisions', fn (Blueprint $table) => $table->dropColumn('metadata'));
    }
};
