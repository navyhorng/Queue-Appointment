<?php

namespace App\Listeners;

use App\Enums\AppointmentStatus;
use App\Events\AppointmentStatusChanged;
use App\Models\Appointment;
use App\Models\SalonSetting;
use App\Services\TelegramBotClient;
use App\Services\TelegramBotService;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;

class SendTelegramAppointmentNotification implements ShouldBeEncrypted, ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'telegram';

    public int $tries = 3;

    public array $backoff = [5, 20];

    public function __construct(private readonly TelegramBotClient $client) {}

    public function shouldQueue(AppointmentStatusChanged $event): bool
    {
        return config('services.telegram.notifications_enabled')
            && filled(config('services.telegram.bot_token'))
            && $event->telegramUserId > 0
            && in_array($event->status, [
                AppointmentStatus::Confirmed, AppointmentStatus::Rejected, AppointmentStatus::Cancelled,
                AppointmentStatus::CheckedIn, AppointmentStatus::Serving,
            ], true);
    }

    public function handle(AppointmentStatusChanged $event): void
    {
        if (! $this->shouldQueue($event)) {
            return;
        }

        // Each of these transitions can occur only once for an appointment.
        $key = "telegram:notification:{$event->appointmentId}:{$event->status->value}";
        Cache::lock($key.':lock', 20)->get(function () use ($key, $event): void {
            if (Cache::has($key)) {
                return;
            }

            $appointment = Appointment::with('customer')->find($event->appointmentId);
            if (! $appointment || $appointment->status !== $event->status || $appointment->customer_id !== $event->customerId) {
                return;
            }

            $customer = $appointment->customer;
            if (! $customer?->is_active || ! $customer->isCustomer() || $customer->telegram_user_id !== $event->telegramUserId) {
                return;
            }

            $now = now(SalonSetting::TIMEZONE);
            if ($appointment->appointment_date < $now->toDateString()) {
                return;
            }

            if ($event->status === AppointmentStatus::Serving
                && (! $appointment->called_at || $appointment->called_at->lt($now->subMinutes(5)))) {
                return;
            }

            $chatId = $event->telegramUserId;
            $text = $this->message($appointment, TelegramBotService::preferredLanguage($chatId));
            $retryAfter = $this->client->sendNotification($chatId, $text);
            if ($retryAfter !== null) {
                $this->release($retryAfter);

                return;
            }

            Cache::put($key, true, now()->addDay());
        });
    }

    private function message(Appointment $appointment, string $locale): string
    {
        $title = __('telegram.notifications.'.$appointment->status->value, [
            'number' => $appointment->queue_number,
        ], $locale);
        $reference = __('telegram.notifications.reference', ['id' => $appointment->id], $locale);
        $service = str($appointment->serviceNameFor($locale))->squish();
        $date = $appointment->startDateTime()->format('d/m/Y H:i');

        return "{$title}\n\n{$reference} · {$service}\n{$date} (UTC+7)";
    }
}
