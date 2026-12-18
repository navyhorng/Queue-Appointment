<?php

namespace App\Services;

use App\Models\SalonSetting;
use App\Models\Service;
use App\Models\User;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

class TelegramBotService
{
    private string $locale;

    public function __construct(
        private readonly TelegramBotClient $client,
        private readonly QueueService $queue,
    ) {}

    public function handle(array $update): bool
    {
        $callback = $update['callback_query'] ?? null;
        $message = $callback['message'] ?? $update['message'] ?? [];
        $sender = $callback['from'] ?? $message['from'] ?? [];
        $id = $sender['id'] ?? null;
        $chat = $message['chat'] ?? [];

        if ($callback === null && in_array($chat['type'] ?? null, ['group', 'supergroup'], true)) {
            TelegramStaffGroup::capture($message);

            return true;
        }

        // For callbacks the original message was sent by the bot, not the person tapping it.
        if (($chat['type'] ?? null) !== 'private' || $id === null || $id !== ($chat['id'] ?? null)
            || ($sender['is_bot'] ?? true) !== false) {
            return true;
        }

        $input = $callback === null ? ($message['text'] ?? null) : ($callback['data'] ?? null);
        if ($input === null) {
            return true;
        }

        $key = 'telegram:update:'.$update['update_id'];

        // A concurrent delivery can retry later. Only cache success after Telegram accepts the reply.
        return Cache::lock($key.':lock', 30)->get(function () use ($key, $id, $callback, $input): bool {
            if (Cache::has($key)) {
                return true;
            }

            $limit = 'telegram:chat:'.$id;
            if (RateLimiter::tooManyAttempts($limit, 30)) {
                return true;
            }
            RateLimiter::hit($limit);

            if ($callback !== null) {
                // A stale callback can fail to acknowledge while its requested reply is still useful.
                $this->client->post('answerCallbackQuery', ['callback_query_id' => $callback['id']]);
            }

            $action = $callback !== null ? $input : $this->command($input);
            $this->locale = self::preferredLanguage($id, $action);
            [$text, $buttons] = $this->reply($action, $id);

            if (! $this->client->post('sendMessage', [
                'chat_id' => $id,
                'text' => $text,
                'reply_markup' => ['inline_keyboard' => $buttons],
                'link_preview_options' => ['is_disabled' => true],
                'protect_content' => true,
            ])) {
                return false;
            }

            Cache::put($key, true, now()->addDay());

            return true;
        });
    }

    private function command(string $text): string
    {
        if (preg_match('~^/([a-z]+)(?:@[a-z0-9_]+)?(?:\s|$)~i', $text, $matches)) {
            return strtolower($matches[1]);
        }

        return 'help';
    }

    public static function preferredLanguage(int $id, ?string $action = null): string
    {
        $key = 'telegram:language:'.$id;
        if (in_array($action, ['language:km', 'language:en'], true)) {
            $locale = substr($action, -2);
            Cache::put($key, $locale, now()->addDays(90));

            return $locale;
        }

        return Cache::get($key, 'km');
    }

    /** @return array{string, array} */
    private function reply(string $action, int $id): array
    {
        $page = 1;
        if (preg_match('/^(services|appointments):([1-9][0-9]{0,5})$/D', $action, $matches)) {
            $action = $matches[1];
            $page = (int) $matches[2];
        }

        $menu = [$this->button('start')];
        if ($action === 'appointments' || $action === 'queue') {
            $customer = User::where('telegram_user_id', $id)->first();
            if (! $customer) {
                return [$this->text('link'), [[$this->appButton('open', $action)], $menu]];
            }

            if (! $customer->isCustomer() || ! $customer->is_active) {
                return [$this->text('restricted'), [$menu]];
            }

            return $action === 'queue'
                ? $this->queueStatus($customer)
                : $this->appointments($customer, $page);
        }

        return match ($action) {
            'start', 'language:km', 'language:en' => [$this->text('welcome'), [
                [$this->appButton('book', 'booking'), $this->button('services')],
                [$this->button('appointments'), $this->button('queue')],
                [$this->button('language'), $this->button('help')],
            ]],
            'services' => $this->services($page),
            'book' => [$this->text('booking'), [[$this->appButton('book', 'booking')], $menu]],
            'language' => [$this->text('choose'), [[
                ['text' => 'ខ្មែរ', 'callback_data' => 'language:km'],
                ['text' => 'English', 'callback_data' => 'language:en'],
            ], $menu]],
            default => [$this->help(), [$menu]],
        };
    }

    private function help(): string
    {
        $lines = [];
        foreach (__('telegram.commands', [], $this->locale) as $command => $description) {
            $lines[] = "/{$command} — {$description}";
        }

        return implode("\n", $lines)."\n\n".$this->text('safety');
    }

    private function services(int $page): array
    {
        $services = Service::active()->orderBy('name')->orderBy('id')->simplePaginate(5, page: $page);
        $lines = [$this->text('buttons.services')];

        foreach ($services as $service) {
            $name = $this->locale === 'km' && filled($service->name_km) ? $service->name_km : $service->name;
            $lines[] = $this->serviceLine($name, $service->price, $service->duration_minutes);
        }

        if ($services->isEmpty()) {
            $lines[] = $this->text('no_services');
        }

        $buttons = $this->pagination($services, 'services');
        $buttons[] = [$this->appButton('book', 'booking')];
        $buttons[] = [$this->button('start')];

        return [implode("\n\n", $lines), $buttons];
    }

    private function appointments(User $customer, int $page): array
    {
        $appointments = $customer->appointments()->upcoming(now(SalonSetting::TIMEZONE)->toDateString())
            ->simplePaginate(5, page: $page);
        $lines = [$this->text('upcoming')];

        foreach ($appointments as $appointment) {
            $service = $this->serviceLine(
                $appointment->serviceNameFor($this->locale),
                $appointment->service_price_snapshot,
                $appointment->service_duration_snapshot,
            );
            $status = $this->text('status.'.$appointment->status->value);
            $lines[] = "#{$appointment->id} · ".$appointment->startDateTime()->format('d/m/Y H:i')."\n{$service}\n{$status}";
        }

        if ($appointments->isEmpty()) {
            $lines[] = $this->text('no_appointments');
        }

        $buttons = $this->pagination($appointments, 'appointments');
        $buttons[] = [$this->appButton('manage', 'appointments')];
        $buttons[] = [$this->button('queue'), $this->button('start')];

        return [implode("\n\n", $lines), $buttons];
    }

    private function serviceLine(string $name, string $price, int $minutes): string
    {
        return str($name)->squish().' · $'.number_format((float) $price, 2, '.', '')." · {$minutes} ".$this->text('minutes');
    }

    private function queueStatus(User $customer): array
    {
        $snapshot = $this->queue->getCustomerQueueStatus($customer);
        $entry = $snapshot['active_entry'];
        $lines = [$this->text('buttons.queue').' · '.$snapshot['date']];

        if ($entry) {
            $lines[] = '#'.$entry['queue_number'].' · '.$this->text('queue.'.$entry['queue_status']);
            if ($entry['queue_status'] === 'waiting') {
                $lines[] = $this->text('position', ['position' => $entry['queue_position'], 'ahead' => $entry['people_ahead']]);
                if ($snapshot['currently_serving_number'] !== null) {
                    $lines[] = $this->text('serving', ['number' => $snapshot['currently_serving_number']]);
                }
                if ($entry['estimated_wait_minutes'] !== null) {
                    $lines[] = $this->text('estimate', ['minutes' => $entry['estimated_wait_minutes']]);
                }
            }
        } elseif ($today = $snapshot['confirmed_today'] ?? $snapshot['pending_today']) {
            $lines[] = $this->text('today.'.$today->status->value, ['time' => $today->startDateTime()->format('H:i')]);
        } else {
            $lines[] = $this->text('no_queue');
        }

        return [implode("\n", $lines), [
            [$this->button('refresh', 'queue')],
            [$this->button('appointments'), $this->button('start')],
        ]];
    }

    private function pagination(Paginator $items, string $action): array
    {
        $row = [];
        if ($items->currentPage() > 1) {
            $row[] = $this->button('previous', $action.':'.($items->currentPage() - 1));
        }
        if ($items->hasMorePages()) {
            $row[] = $this->button('next', $action.':'.($items->currentPage() + 1));
        }

        return $row ? [$row] : [];
    }

    private function button(string $label, ?string $action = null): array
    {
        return ['text' => $this->text('buttons.'.$label), 'callback_data' => $action ?? $label];
    }

    private function appButton(string $label, string $view): array
    {
        $url = config('services.telegram.mini_app_url').'?'.http_build_query(['view' => $view, 'lang' => $this->locale]);

        return ['text' => $this->text('buttons.'.$label), 'web_app' => ['url' => $url]];
    }

    private function text(string $key, array $values = []): string
    {
        return __('telegram.'.$key, $values, $this->locale);
    }
}
