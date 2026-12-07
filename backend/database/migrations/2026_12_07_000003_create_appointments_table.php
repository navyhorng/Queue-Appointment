<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('service_id')->constrained('services')->restrictOnDelete();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('service_name_snapshot');
            $table->decimal('service_price_snapshot', 10, 2);
            $table->unsignedSmallInteger('service_duration_snapshot');

            $table->date('appointment_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status', 20)->default('pending');

            $table->unsignedInteger('queue_number')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('called_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->string('cancellation_reason', 500)->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['appointment_date', 'status', 'start_time'], 'appointments_date_status_start_idx');
            $table->index(['customer_id', 'appointment_date'], 'appointments_customer_date_idx');
            $table->unique(['appointment_date', 'queue_number'], 'appointments_date_queue_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
