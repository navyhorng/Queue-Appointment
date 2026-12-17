<?php

namespace App\Console\Commands;

use App\Services\TelegramBotClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('telegram:setup {--check : Validate local configuration without contacting Telegram}')]
#[Description('Register the QueueKH private chat commands and webhook with Telegram')]
class SetupTelegramBot extends Command
{
    public function handle(TelegramBotClient $client): int
    {
        $url = route('telegram.webhook');
        if (! $client->configured() || ! filter_var($url, FILTER_VALIDATE_URL)
            || ! str_starts_with($url, 'https://') || strpbrk($url, '?#@')) {
            $this->error('Set HTTPS APP_URL, TELEGRAM_MINI_APP_URL ending in /telegram, TELEGRAM_BOT_TOKEN and TELEGRAM_WEBHOOK_SECRET.');

            return self::FAILURE;
        }

        if ($this->option('check')) {
            $this->info('Local Telegram bot settings passed validation.');

            return self::SUCCESS;
        }

        foreach (['en', 'km'] as $locale) {
            $commands = [];
            foreach (__('telegram.commands', [], $locale) as $command => $description) {
                $commands[] = compact('command', 'description');
            }

            if (! $client->post('setMyCommands', [
                'scope' => ['type' => 'all_private_chats'],
                'language_code' => $locale === 'en' ? '' : $locale,
                'commands' => $commands,
            ])) {
                $this->error("Telegram command registration failed for {$locale}.");

                return self::FAILURE;
            }
        }

        if (! $client->post('setWebhook', [
            'url' => $url,
            'secret_token' => config('services.telegram.webhook_secret'),
            'allowed_updates' => ['message', 'callback_query'],
        ])) {
            $this->error('Telegram webhook registration failed.');

            return self::FAILURE;
        }

        $this->info('Registered Telegram commands and webhook.');

        return self::SUCCESS;
    }
}
