<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $column = DB::selectOne("SHOW FULL COLUMNS FROM taikhoan LIKE 'tendangnhap'");
        Schema::table('taikhoan', fn (Blueprint $t) => $t->index('tendangnhap', 'address_owner_index'));
        Schema::create('delivery_addresses', function (Blueprint $t) use ($column) {
            $t->id();
            $t->string('account_id', 50)->charset(explode('_', $column->Collation)[0])->collation($column->Collation);
            $t->foreign('account_id')->references('tendangnhap')->on('taikhoan')->cascadeOnDelete()->cascadeOnUpdate();
            $t->string('recipient', 100);
            $t->string('phone', 16)->nullable();
            $t->string('detail', 200);
            $t->string('area', 200)->nullable();
            $t->string('label', 10)->default('home');
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->boolean('is_default')->default(false);
            $t->timestamps();
        });
        DB::statement("INSERT INTO delivery_addresses (account_id, recipient, phone, detail, is_default, created_at, updated_at)
            SELECT tendangnhap, COALESCE(NULLIF(hoten,''), tendangnhap), phone, default_address, 1, NOW(), NOW()
            FROM taikhoan WHERE TRIM(default_address) <> ''");
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_addresses');
        Schema::table('taikhoan', fn (Blueprint $t) => $t->dropIndex('address_owner_index'));
    }
};
