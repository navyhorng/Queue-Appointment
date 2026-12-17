<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramBotClient
{
    public function configured(): bool
    {
        $secret = config('services.telegram.webhook_secret');
        $url = config('services.telegram.mini_app_url');

        return filled(config('services.telegram.bot_token'))
            && is_string($secret) && preg_match('/^[a-zA-Z0-9_-]{1,256}$/D', $secret)
            && is_string($url) && filter_var($url, FILTER_VALIDATE_URL)
            && str_starts_with($url, 'https://')
            && ! strpbrk($url, '?#@')
            && str_ends_with($url, '/telegram');
    }

    public function post(string $method, array $parameters): bool
    {
        $response = $this->request($method, $parameters);

        return $response && (($method === 'sendMessage' && $response->forbidden())
            || ($response->successful() && $response->json('ok') === true));
    }

    /** Returns a delay in seconds only when Telegram requests a later attempt. */
    public function sendNotification(int $chatId, string $text): ?int
    {
        $response = $this->request('sendMessage', [
            'chat_id' => $chatId,
            'text' => $text,
            'protect_content' => true,
            'link_preview_options' => ['is_disabled' => true],
        ]);

        if ($response?->status() === 429) {
            return max(1, (int) $response->json('parameters.retry_after', 5));
        }

        // A blocked bot or a chat that was never started cannot receive a retry.
        if ($response?->forbidden() || ($response?->badRequest() && $response->json('description') === 'Bad Request: chat not found')) {
            return null;
        }

        if (! $response?->successful() || $response->json('ok') !== true) {
            throw new RuntimeException('Unable to deliver Telegram appointment notification.');
        }

        return null;
    }

    private function request(string $method, array $parameters): ?Response
    {
        $token = config('services.telegram.bot_token');

        try {
            return Http::withoutRedirecting()->connectTimeout(2)->timeout(4)
                ->post("https://api.telegram.org/bot{$token}/{$method}", $parameters);
        } catch (ConnectionException) {
            // Transport exceptions can contain the bot token in the request URL.
            return null;
        }
    }
}
