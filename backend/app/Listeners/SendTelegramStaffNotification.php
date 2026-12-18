<?php

namespace App\Listeners;

use App\Enums\AppointmentStatus;
use App\Events\AppointmentStatusChanged;
use App\Models\Appointment;
use App\Models\SalonSetting;
use App\Services\TelegramBotClient;
use App\Services\TelegramStaffGroup;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SendTelegramStaffNotification implements ShouldBeEncrypted, ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'telegram';

    public int $tries = 3;

    public array $backoff = [5, 20];

    public function __construct(private readonly TelegramBotClient $client) {}

    public function shouldQueue(AppointmentStatusChanged $event): bool
    {
        return $event->staffGroupChatId !== null
            && $event->staffGroupChatId === TelegramStaffGroup::enabledId()
            && in_array($event->status, [AppointmentStatus::Pending, AppointmentStatus::Cancelled], true)
            && $this->client->miniAppUrl() !== null;
    }

    public function handle(AppointmentStatusChanged $event): void
    {
        // An old job must never follow a configuration change to a different group.
        if (! $this->shouldQueue($event)) {
            return;
        }

        $key = "telegram:staff:{$event->appointmentId}:{$event->status->value}";
        Cache::lock($key.':lock', 20)->get(function () use ($event, $key): void {
            if (Cache::has($key)) {
                return;
            }

            $appointment = Appointment::find($event->appointmentId);
            if (! $appointment || $appointment->customer_id !== $event->customerId
                || $appointment->status !== $event->status
                || $appointment->appointment_date < now(SalonSetting::TIMEZONE)->toDateString()) {
                return;
            }

            $link = Str::beforeLast($this->client->miniAppUrl(), '/telegram').'/staff/appointments';
            $delay = $this->client->sendNotification($event->staffGroupChatId, $this->message($appointment), $link);
            if ($delay !== null) {
                $this->release($delay);

                return;
            }

            Cache::put($key, true, now()->addDay());
        });
    }

    private function message(Appointment $appointment): string
    {
        $title = $appointment->status === AppointmentStatus::Pending
            ? 'New appointment request · Pending'
            : 'Appointment cancelled by customer';
        $name = str($appointment->service_name_snapshot)->squish();
        $time = $appointment->startDateTime()->format('d/m/Y H:i');

        return "{$title}\n\nBooking #{$appointment->id} · {$name}\n{$time} (UTC+7)"
            ."\n{$appointment->service_duration_snapshot} min · \${$appointment->service_price_snapshot}";
    }
}
