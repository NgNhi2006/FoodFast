<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('taikhoan', function (Blueprint $table) {
            $table->unsignedBigInteger('session_version')->default(1);
            $table->boolean('password_change_required')->default(false);
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->unsignedBigInteger('two_factor_last_used')->nullable();
        });
        \App\Support\LegacyPasswords::upgrade();
        Schema::create('account_reset_tokens', function (Blueprint $table) {
            $table->string('username',50)->primary();$table->string('token_hash',64);$table->timestamp('created_at');
        });
        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();$table->string('actor',50)->nullable();$table->string('action',80);$table->string('section',40)->nullable();$table->string('record_id',100)->nullable();$table->json('changes')->nullable();$table->timestamp('created_at');
        });
    }
    public function down(): void
    {
        throw new RuntimeException('Do not restore plaintext passwords. Use a verified encrypted V2 backup for recovery.');
    }
};
