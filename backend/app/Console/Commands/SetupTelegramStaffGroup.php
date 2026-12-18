<?php

namespace App\Console\Commands;

use App\Services\TelegramBotClient;
use App\Services\TelegramStaffGroup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;
use Symfony\Component\Console\Formatter\OutputFormatter;

#[Signature('telegram:staff-group {action=check : discover, show, check or test}')]
#[Description('Find or verify the private staff group. Only test sends a message.')]
class SetupTelegramStaffGroup extends Command
{
    public function handle(TelegramBotClient $client): int
    {
        $action = $this->argument('action');
        if (! in_array($action, ['discover', 'show', 'check', 'test'], true)) {
            $this->error('Choose discover, show, check or test.');

            return self::FAILURE;
        }

        if (! filled(config('services.telegram.bot_token'))) {
            $this->error('Set TELEGRAM_BOT_TOKEN on the backend.');

            return self::FAILURE;
        }

        if ($action === 'discover') {
            if (! $client->configured() || ! ($username = $client->botUsername())) {
                $this->error('Check the Telegram bot configuration and webhook before discovery.');

                return self::FAILURE;
            }
            $this->info('Send this command in the private staff group within 10 minutes.');
            $this->line(TelegramStaffGroup::beginDiscovery($username));
            $this->info('Then run php artisan telegram:staff-group show to see the group ID.');

            return self::SUCCESS;
        }

        $id = $action === 'show' ? TelegramStaffGroup::discoveredId() : TelegramStaffGroup::configuredId();
        if ($id === null) {
            $this->error($action === 'show'
                ? 'No group found. Check the webhook or run discovery again.'
                : 'Set TELEGRAM_STAFF_GROUP_CHAT_ID to the negative numeric group ID.');

            return self::FAILURE;
        }

        try {
            $result = $action === 'test'
                ? $client->sendNotification($id, 'QueueKH test message. This private group can receive salon alerts. No customer data is included.')
                : $client->privateGroupTitle($id);
            if (is_int($result)) {
                $this->error("Telegram requested a wait of {$result} seconds before retrying.");

                return self::FAILURE;
            }
            if ($action === 'test') {
                $this->info('Test message sent. Live alert settings are unchanged.');

                return self::SUCCESS;
            }

            $this->info('Private group verified — '.OutputFormatter::escape(preg_replace('/\p{C}/u', '', $result)));
            $this->line("TELEGRAM_STAFF_GROUP_CHAT_ID={$id}");
            if ($action === 'check') {
                if ($client->miniAppUrl() === null) {
                    $this->error('Set the HTTPS TELEGRAM_MINI_APP_URL ending in /telegram for the staff appointments link.');

                    return self::FAILURE;
                }
                $this->line(TelegramStaffGroup::enabledId() ? 'Live staff alerts enabled.' : 'Live staff alerts disabled.');
            }

            return self::SUCCESS;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
