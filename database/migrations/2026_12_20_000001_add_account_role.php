<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('taikhoan', function (Blueprint $table) {
            $table->enum('role', ['customer', 'admin'])->default('customer');
        });
    }

    public function down(): void
    {
        Schema::table('taikhoan', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
