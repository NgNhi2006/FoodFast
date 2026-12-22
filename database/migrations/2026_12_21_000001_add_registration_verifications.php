<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('taikhoan', fn(Blueprint $table) => $table->timestamp('email_verified_at')->nullable());
        Schema::create('registration_verifications', function(Blueprint $table) {
            $table->string('id',64)->primary();
            $table->string('username',50);
            $table->string('password_hash',255);
            $table->string('name',100)->nullable();
            $table->string('email',100);
            $table->string('code_hash',255);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at')->index();
            $table->timestamp('sent_at');
        });
    }
    public function down(): void {
        Schema::dropIfExists('registration_verifications');
        Schema::table('taikhoan', fn(Blueprint $table) => $table->dropColumn('email_verified_at'));
    }
};
