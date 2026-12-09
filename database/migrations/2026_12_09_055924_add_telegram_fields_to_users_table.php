<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // ID akun Telegram (angka unik dari Telegram) -> kunci login
            $table->unsignedBigInteger('telegram_id')->nullable()->unique()->after('id');
            $table->string('username', 32)->nullable()->after('name');
            $table->string('photo_url')->nullable()->after('username');

            // Login lewat Telegram tidak memakai email & password
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['telegram_id']);
            $table->dropColumn(['telegram_id', 'username', 'photo_url']);
        });
    }
};