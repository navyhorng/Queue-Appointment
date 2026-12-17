<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SetupTelegramBotTest extends TestCase
{
    private const API = 'https://api.telegram.org/bottest-only/';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        URL::useOrigin('https://api.salon.example');
        URL::forceScheme('https');
        config(['services.telegram' => [
            'bot_token' => 'test-only',
            'webhook_secret' => 'test-secret',
            'mini_app_url' => 'https://salon.example/telegram',
        ]]);
    }

    public function test_check_only_validates_local_settings_and_rejects_insecure_webhooks(): void
    {
        $this->artisan('telegram:setup --check')->assertSuccessful();

        URL::forceScheme('http');
        $this->artisan('telegram:setup')->assertFailed();

        Http::assertNothingSent();
    }

    public function test_registers_private_commands_in_both_languages_and_only_selected_updates(): void
    {
        Http::fake([
            self::API.'setMyCommands' => Http::response(['ok' => true]),
            self::API.'setWebhook' => Http::response(['ok' => true]),
        ]);

        $this->artisan('telegram:setup')->assertSuccessful();

        Http::assertSentInOrder([
            fn (Request $request) => $request->url() === self::API.'setMyCommands'
                && $request['scope'] === ['type' => 'all_private_chats'] && $request['language_code'] === ''
                && array_column($request['commands'], 'command') === ['start', 'services', 'book', 'appointments', 'queue', 'language', 'help'],
            fn (Request $request) => $request->url() === self::API.'setMyCommands'
                && $request['language_code'] === 'km' && $request['commands'][0]['description'] === 'បើកម៉ឺនុយមេ',
            fn (Request $request) => $request->url() === self::API.'setWebhook'
                && $request['url'] === 'https://api.salon.example/api/telegram/webhook'
                && $request['secret_token'] === 'test-secret'
                && $request['allowed_updates'] === ['message', 'callback_query'],
        ]);
    }

    public function test_aborts_before_webhook_changes_if_command_registration_fails(): void
    {
        Http::fake([self::API.'setMyCommands' => Http::response(['ok' => false], 401)]);

        $this->artisan('telegram:setup')->assertFailed();

        Http::assertSentCount(1);
    }

    public function test_reports_webhook_failure_without_printing_telegram_errors(): void
    {
        Http::fake([
            self::API.'setMyCommands' => Http::response(['ok' => true]),
            self::API.'setWebhook' => Http::response(['ok' => false, 'description' => 'test-secret']),
        ]);

        $this->artisan('telegram:setup')->doesntExpectOutputToContain('test-secret')->assertFailed();

        Http::assertSentCount(3);
    }
}
