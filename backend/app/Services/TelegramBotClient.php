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

        return filled(config('services.telegram.bot_token'))
            && is_string($secret) && preg_match('/^[a-zA-Z0-9_-]{1,256}$/D', $secret)
            && $this->miniAppUrl() !== null;
    }

    public function miniAppUrl(): ?string
    {
        $url = config('services.telegram.mini_app_url');

        return is_string($url) && filter_var($url, FILTER_VALIDATE_URL)
            && str_starts_with($url, 'https://')
            && ! strpbrk($url, '?#@')
            && str_ends_with($url, '/telegram') ? $url : null;
    }

    public function botUsername(): ?string
    {
        $response = $this->request('getMe', []);
        $username = $response?->json('result.username');

        return $response?->successful() && $response->json('ok') === true
            && is_string($username) && preg_match('/^\w+$/D', $username) ? $username : null;
    }

    /** Returns the verified title, or the delay requested by Telegram when rate limited. */
    public function privateGroupTitle(int $chatId): string|int
    {
        $response = $this->request('getChat', ['chat_id' => $chatId]);
        if (! $response) {
            throw new RuntimeException('Telegram group lookup could not connect or timed out. No message was sent.');
        }
        if ($response->status() === 429) {
            return max(1, (int) $response->json('parameters.retry_after', 5));
        }
        if (! $response->successful() || $response->json('ok') !== true) {
            throw new RuntimeException("Telegram group lookup failed (HTTP {$response->status()}). Check bot access and the group ID.");
        }
        $chat = $response->json('result');
        if (($chat['id'] ?? null) !== $chatId || $chatId >= 0
            || ! in_array($chat['type'] ?? null, ['group', 'supergroup'], true)
            || ! empty($chat['username']) || ! empty($chat['active_usernames']) || ! empty($chat['linked_chat_id'])
            || ! is_string($chat['title'] ?? null) || blank($chat['title'])) {
            throw new RuntimeException('Could not verify a private, unlinked Telegram group. Check the group ID, privacy and bot membership.');
        }

        return $chat['title'];
    }

    public function post(string $method, array $parameters): bool
    {
        $response = $this->request($method, $parameters);

        return $response && (($method === 'sendMessage' && $response->forbidden())
            || ($response->successful() && $response->json('ok') === true));
    }

    /** Returns a delay in seconds only when Telegram requests a later attempt. */
    public function sendNotification(int $chatId, string $text, ?string $buttonUrl = null): ?int
    {
        $parameters = [
            'chat_id' => $chatId,
            'text' => $text,
            'protect_content' => true,
            'link_preview_options' => ['is_disabled' => true],
        ];
        if ($chatId < 0) {
            if ($chatId !== TelegramStaffGroup::configuredId()) {
                throw new RuntimeException('The group does not match the configured staff destination.');
            }
            // Membership and visibility can change after initial setup.
            $verification = $this->privateGroupTitle($chatId);
            if (is_int($verification)) {
                return $verification;
            }
        }
        if ($buttonUrl !== null) {
            $parameters['reply_markup'] = [
                'inline_keyboard' => [[['text' => 'View appointments', 'url' => $buttonUrl]]],
            ];
        }
        $response = $this->request('sendMessage', $parameters);

        if ($response?->status() === 429) {
            return max(1, (int) $response->json('parameters.retry_after', 5));
        }

        // A blocked bot or a chat that was never started cannot receive a retry.
        if ($chatId > 0 && ($response?->forbidden() || ($response?->badRequest() && $response->json('description') === 'Bad Request: chat not found'))) {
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
        // A staff job does one lookup and one send within the worker's 15-second timeout.
        $groupRequest = ($parameters['chat_id'] ?? 0) < 0 || $method === 'getMe';

        try {
            return Http::withoutRedirecting()->connectTimeout($groupRequest ? 4 : 2)->timeout($groupRequest ? 6 : 4)
                ->post("https://api.telegram.org/bot{$token}/{$method}", $parameters);
        } catch (ConnectionException) {
            // Transport exceptions can contain the bot token in the request URL.
            return null;
        }
    }
}
