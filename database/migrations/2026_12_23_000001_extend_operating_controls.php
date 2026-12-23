<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sanpham1', function (Blueprint $t) {
            $t->time('sell_from')->nullable();
            $t->time('sell_until')->nullable();
        });
        Schema::table('taikhoan', fn (Blueprint $t) => $t->json('operation_permissions')->nullable());
        Schema::table('shop_promotions', function (Blueprint $t) {
            $t->json('product_ids')->nullable();
            $t->json('category_ids')->nullable();
            $t->json('customer_ids')->nullable();
        });
        Schema::table('lienhe', function (Blueprint $t) {
            $t->integer('bill_id')->nullable();
            $t->string('customer_id', 50)->nullable();
        });
        Schema::create('shop_posts', function (Blueprint $t) {
            $t->id();
            $t->string('title', 200);
            $t->text('body');
            $t->string('status', 16)->default('draft');
            $t->string('actor', 50)->nullable();
            $t->timestamps();
        });
        Schema::create('shop_post_revisions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('post_id')->index();
            $t->string('title', 200);
            $t->text('body');
            $t->string('status', 16);
            $t->string('actor', 50)->nullable();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Preserve editorial and operating history.');
    }
};
