<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lienhe', function (Blueprint $table) {
            $table->string('sdt', 20)->change();
            $table->text('noidung')->change();
            $table->string('topic', 32)->default('khac')->index();
            $table->string('order_reference', 50)->nullable();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Preserve customer-care messages and phone numbers.');
    }
};
