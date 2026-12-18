<?php

namespace App\Events;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Services\TelegramStaffGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class AppointmentStatusChanged
{
    public function __construct(
        public int $appointmentId,
        public int $customerId,
        public ?int $telegramUserId,
        public AppointmentStatus $status,
        public ?int $staffGroupChatId = null,
    ) {}

    public static function dispatchAfterCommit(Appointment $appointment, bool $byCustomer = false): void
    {
        $customer = $appointment->customer;
        $event = new self(
            $appointment->id,
            $appointment->customer_id,
            $customer->is_active && $customer->isCustomer() ? $customer->telegram_user_id : null,
            $appointment->status,
            $byCustomer ? TelegramStaffGroup::enabledId() : null,
        );

        DB::afterCommit(static function () use ($event): void {
            try {
                event($event);
            } catch (Throwable $exception) {
                // The appointment is already committed. A queue outage must not invite a second staff action.
                Log::error('Could not dispatch the appointment status event.', [
                    'appointment_id' => $event->appointmentId,
                    'status' => $event->status->value,
                    'error' => $exception::class,
                ]);
            }
        });
    }
}
