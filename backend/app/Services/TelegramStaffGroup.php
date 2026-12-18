<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class TelegramStaffGroup
{
    private const DISCOVERY_KEY = 'telegram:staff:discovery';

    public static function configuredId(): ?int
    {
        $id = config('services.telegram.staff_group_chat_id');

        if ((! is_int($id) && ! is_string($id)) || ! preg_match('/^-[1-9][0-9]{0,15}$/D', (string) $id)) {
            return null;
        }

        return (int) $id;
    }

    public static function enabledId(): ?int
    {
        return config('services.telegram.staff_notifications_enabled') === true
            && filled(config('services.telegram.bot_token')) ? self::configuredId() : null;
    }

    public static function beginDiscovery(string $username): string
    {
        $command = "/staffgroup@{$username} ".Str::random(24);
        Cache::put(self::DISCOVERY_KEY, hash('sha256', $command), now()->addMinutes(10));

        return $command;
    }

    /** Discovery only reports the ID to the operator. It can never select a delivery destination. */
    public static function capture(array $message): void
    {
        $id = $message['chat']['id'] ?? null;
        $text = $message['text'] ?? '';
        if (! is_int($id) || $id >= 0 || ($message['from']['is_bot'] ?? true) !== false
            || ! str_starts_with($text, '/staffgroup@')) {
            return;
        }

        $digest = Cache::get(self::DISCOVERY_KEY);
        if (is_string($digest) && hash_equals($digest, hash('sha256', trim($text)))) {
            Cache::add(self::DISCOVERY_KEY.':'.$digest, $id, now()->addMinutes(10));
        }
    }

    public static function discoveredId(): ?int
    {
        $digest = Cache::get(self::DISCOVERY_KEY);

        return $digest ? Cache::get(self::DISCOVERY_KEY.':'.$digest) : null;
    }
}
