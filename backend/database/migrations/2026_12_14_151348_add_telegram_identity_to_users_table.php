<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
            $table->unsignedBigInteger('telegram_user_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->whereNotNull('telegram_user_id')->orWhereNull('email')->orWhereNull('password')->exists()) {
            throw new RuntimeException('Preserve Telegram accounts and restore browser access before rolling back.');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['telegram_user_id']);
            $table->dropColumn('telegram_user_id');
            $table->string('email')->nullable(false)->change();
            $table->string('password')->nullable(false)->change();
        });
    }
};
