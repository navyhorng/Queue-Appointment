<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TelegramStaffGroupTest extends TestCase
{
    private const API = 'https://api.telegram.org/botstaff-test/';

    private const GROUP = -1001234567890;

    private const HEADER = ['X-Telegram-Bot-Api-Secret-Token' => 'staff-test-secret'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.telegram' => [
            'bot_token' => 'staff-test',
            'webhook_secret' => 'staff-test-secret',
            'mini_app_url' => 'https://salon.example/telegram',
            'staff_group_chat_id' => (string) self::GROUP,
            'staff_notifications_enabled' => false,
        ]]);
        Http::preventStrayRequests();
    }

    public function test_discovery_requires_a_signed_group_update_and_never_changes_the_configured_destination(): void
    {
        $candidate = -551122;
        Http::fake([
            self::API.'getMe' => Http::response(['ok' => true, 'result' => ['username' => 'queuekh_bot']]),
            self::API.'getChat' => Http::response(['ok' => true, 'result' => [
                'type' => 'group', 'id' => $candidate, 'title' => 'Staff only',
            ]]),
        ]);
        $command = '/staffgroup@queuekh_bot '.str_repeat('a', 24);
        Str::createRandomStringsUsing(fn (int $length) => str_repeat('a', $length));
        try {
            $this->artisan('telegram:staff-group discover')->expectsOutput($command)->assertSuccessful();
        } finally {
            Str::createRandomStringsNormally();
        }

        $this->postJson('/api/telegram/webhook', $this->update($command, $candidate))->assertForbidden();
        $this->postJson('/api/telegram/webhook', $this->update($command.'x', $candidate), self::HEADER)->assertOk();
        $this->postJson('/api/telegram/webhook', $this->update($command, $candidate, true), self::HEADER)->assertOk();
        $this->artisan('telegram:staff-group show')->assertFailed();

        $this->postJson('/api/telegram/webhook', $this->update($command, $candidate), self::HEADER)->assertOk();
        $this->postJson('/api/telegram/webhook', $this->update($command, -42), self::HEADER)->assertOk();
        $this->artisan('telegram:staff-group show')
            ->expectsOutput('Private group verified — Staff only')
            ->expectsOutput("TELEGRAM_STAFF_GROUP_CHAT_ID={$candidate}")->assertSuccessful();

        $this->assertSame((string) self::GROUP, config('services.telegram.staff_group_chat_id'));
        $this->assertFalse(config('services.telegram.staff_notifications_enabled'));
        $this->travel(11)->minutes();
        $this->postJson('/api/telegram/webhook', $this->update($command, -43), self::HEADER)->assertOk();
        $this->artisan('telegram:staff-group show')->assertFailed();
        Http::assertSentCount(2);
    }

    public function test_check_verifies_the_configured_private_group_without_sending_any_message(): void
    {
        Http::fake([self::API.'getChat' => Http::response(['ok' => true, 'result' => $this->group()])]);

        $this->artisan('telegram:staff-group check')->expectsOutput('Live staff alerts disabled.')->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === self::API.'getChat'
            && $request['chat_id'] === self::GROUP);
    }

    public function test_explicit_test_sends_one_protected_message_with_live_alerts_off(): void
    {
        Http::fake([
            self::API.'getChat' => Http::response(['ok' => true, 'result' => $this->group()]),
            self::API.'sendMessage' => Http::response(['ok' => true]),
        ]);

        $this->artisan('telegram:staff-group test')->assertSuccessful();

        Http::assertSentInOrder([
            fn (Request $request) => $request->url() === self::API.'getChat' && $request['chat_id'] === self::GROUP,
            fn (Request $request) => $request->url() === self::API.'sendMessage'
                && $request['chat_id'] === self::GROUP && $request['protect_content']
                && $request['text'] === 'QueueKH test message. This private group can receive salon alerts. No customer data is included.',
        ]);
        $this->assertFalse(config('services.telegram.staff_notifications_enabled'));
    }

    #[TestWith([''])]
    #[TestWith(['1234'])]
    #[TestWith(['-0'])]
    #[TestWith(['-12.3'])]
    #[TestWith(['@public'])]
    #[TestWith(['-1001234567890123456789'])]
    public function test_rejects_a_missing_or_invalid_numeric_group_id(string $id): void
    {
        config(['services.telegram.staff_group_chat_id' => $id]);

        $this->artisan('telegram:staff-group test')->assertFailed();

        Http::assertNothingSent();
    }

    #[TestWith(['type', 'channel'])]
    #[TestWith(['type', 'private'])]
    #[TestWith(['id', -99])]
    #[TestWith(['username', 'public_group'])]
    #[TestWith(['active_usernames', ['public']])]
    #[TestWith(['linked_chat_id', -77])]
    public function test_rejects_public_linked_or_unexpected_destinations(string $field, mixed $value): void
    {
        Http::fake([self::API.'getChat' => Http::response([
            'ok' => true, 'result' => [$field => $value] + $this->group(),
        ])]);

        $this->artisan('telegram:staff-group test')->assertFailed();

        Http::assertSentCount(1);
    }

    #[TestWith([403])]
    #[TestWith([429])]
    #[TestWith([502])]
    public function test_failed_test_message_does_not_claim_delivery_or_leak_telegram_errors(int $status): void
    {
        Http::fake([
            self::API.'getChat' => Http::response(['ok' => true, 'result' => $this->group()]),
            self::API.'sendMessage' => Http::response(['ok' => false, 'description' => 'staff-test-secret'], $status),
        ]);

        $this->artisan('telegram:staff-group test')->doesntExpectOutputToContain('staff-test-secret')->assertFailed();

        Http::assertSentCount(2);
    }

    public function test_lookup_timeout_is_distinct_from_an_inaccessible_group_and_does_not_leak_the_token(): void
    {
        Http::fake([self::API.'getChat' => Http::failedConnection(self::API)]);

        $this->artisan('telegram:staff-group test')->assertFailed()
            ->expectsOutputToContain('timed out. No message was sent.')->doesntExpectOutputToContain('staff-test');

        Http::assertNotSent(fn (Request $request) => $request->url() === self::API.'sendMessage');
    }

    #[TestWith([403, 'HTTP 403'])]
    #[TestWith([429, 'wait of 18 seconds'])]
    public function test_lookup_failure_stops_before_sending_and_reports_safe_diagnostics(int $status, string $hint): void
    {
        Http::fake([self::API.'getChat' => Http::response([
            'ok' => false, 'parameters' => ['retry_after' => 18], 'description' => 'staff-test-secret',
        ], $status)]);

        $this->artisan('telegram:staff-group test')->assertFailed()
            ->expectsOutputToContain($hint)->doesntExpectOutputToContain('staff-test-secret');

        Http::assertSentCount(1);
    }

    private function group(): array
    {
        return ['id' => self::GROUP, 'type' => 'supergroup', 'title' => 'Staff only'];
    }

    private function update(string $text, int $chatId, bool $bot = false): array
    {
        return [
            'update_id' => 33,
            'message' => [
                'chat' => ['id' => $chatId, 'type' => 'group'],
                'from' => ['id' => 73, 'is_bot' => $bot],
                'text' => $text,
            ],
        ];
    }
}
