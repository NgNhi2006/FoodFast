<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bill', function (Blueprint $t) {
            $t->string('status', 24)->default('legacy')->index();
            $t->string('payment_status', 24)->default('unknown')->index();
            $t->timestamp('created_at')->nullable()->index();
            $t->timestamp('updated_at')->nullable();
            $t->string('assigned_to', 50)->nullable();
            $t->text('customer_note')->nullable();
            $t->text('internal_note')->nullable();
            $t->text('cancel_reason')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->string('request_key', 64)->nullable()->unique();
            $t->unsignedInteger('delivery_fee')->default(0);
            $t->unsignedInteger('discount')->default(0);
            $t->string('promotion_code', 50)->nullable();
        });
        Schema::table('cart', function (Blueprint $t) {
            $t->string('product_id', 100)->nullable()->index();
            $t->boolean('stock_reserved')->default(false);
        });
        Schema::table('sanpham1', function (Blueprint $t) {
            $t->unsignedInteger('stock')->nullable();
            $t->unsignedInteger('low_stock')->default(5);
            $t->timestamp('deleted_at')->nullable();
            $t->boolean('featured')->default(false);
            $t->integer('sort_order')->default(0);
            $t->string('unit', 30)->default('phần');
        });
        Schema::table('sanpham_nhom', function (Blueprint $t) {
            $t->boolean('visible')->default(true);
            $t->integer('sort_order')->default(0);
        });
        Schema::table('taikhoan', function (Blueprint $t) {
            $t->string('operational_role', 24)->nullable();
            $t->text('internal_note')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::table('lienhe', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('status', 24)->default('new');
            $t->string('assigned_to', 50)->nullable();
            $t->text('internal_note')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('order_events', function (Blueprint $t) {
            $t->id();
            $t->integer('bill_id')->index();
            $t->string('actor', 50)->nullable();
            $t->string('action', 60);
            $t->text('detail')->nullable();
            $t->timestamp('created_at');
        });
        Schema::create('order_payments', function (Blueprint $t) {
            $t->id();
            $t->integer('bill_id')->index();
            $t->integer('amount');
            $t->string('actor', 50);
            $t->string('reference', 100)->nullable();
            $t->text('note')->nullable();
            $t->string('request_key', 64)->unique();
            $t->timestamp('created_at')->index();
        });
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->string('product_id', 100)->index();
            $t->integer('delta');
            $t->unsignedInteger('balance')->nullable();
            $t->string('actor', 50)->nullable();
            $t->string('reason', 255);
            $t->timestamp('created_at');
        });
        Schema::create('shop_settings', function (Blueprint $t) {
            $t->string('key', 80)->primary();
            $t->longText('value');
            $t->timestamp('updated_at')->nullable();
        });
        Schema::create('content_revisions', function (Blueprint $t) {
            $t->id();
            $t->string('key', 80);
            $t->longText('value');
            $t->string('actor', 50)->nullable();
            $t->timestamp('created_at');
        });
        Schema::create('shop_promotions', function (Blueprint $t) {
            $t->string('code', 50)->primary();
            $t->string('type', 12);
            $t->unsignedInteger('value');
            $t->unsignedInteger('minimum')->default(0);
            $t->unsignedInteger('maximum')->nullable();
            $t->timestamp('starts_at');
            $t->timestamp('ends_at');
            $t->unsignedInteger('usage_limit');
            $t->unsignedInteger('used')->default(0);
            $t->boolean('active')->default(true);
        });
        Schema::create('shop_media', function (Blueprint $t) {
            $t->id();
            $t->string('filename', 200)->unique();
            $t->string('alt', 200)->nullable();
            $t->string('actor', 50)->nullable();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Operational history must be preserved. Restore a verified backup instead.');
    }
};
