<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table): void {
            $table->string('name_km')->nullable();
            $table->text('description_km')->nullable();
        });

        Schema::table('appointments', function (Blueprint $table): void {
            $table->string('service_name_km_snapshot')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropColumn('service_name_km_snapshot');
        });

        Schema::table('services', function (Blueprint $table): void {
            $table->dropColumn(['name_km', 'description_km']);
        });
    }
};
