<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sanpham1')) {
            DB::unprepared(file_get_contents(database_path('schema/legacy.mysql.sql')));
        }
        DB::statement('ALTER TABLE taikhoan MODIFY matkhau VARCHAR(255) NOT NULL');
        if (! Schema::hasTable('order_accounts')) {
            Schema::create('order_accounts', function (Blueprint $table) {
                $table->integer('bill_id')->primary();
                $table->string('tendangnhap', 50);
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Business data imports are not reversed by rollback. Restore a verified V2 backup instead.');
    }
};
