<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TelegramBotTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const WEBHOOK = '/api/telegram/webhook';

    private const HEADER = 'X-Telegram-Bot-Api-Secret-Token';

    private const SECRET = 'webhook-test-secret';

    private const CHAT = 5100000000;

    private const API = 'https://api.telegram.org/bottest-only/';

    private const APP = 'https://salon.example/telegram';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.telegram' => [
            'bot_token' => 'test-only',
            'webhook_secret' => self::SECRET,
            'mini_app_url' => self::APP,
        ]]);
        Http::preventStrayRequests();
    }

    public function test_returns_403_without_a_valid_secret_even_for_an_existing_customer(): void
    {
        $this->fakeBot();
        User::factory()->create(['telegram_user_id' => self::CHAT]);

        $this->postJson(self::WEBHOOK, $this->message('/queue'))->assertForbidden();
        $this->postJson(self::WEBHOOK, $this->message('/queue'), [self::HEADER => 'wrong'])->assertForbidden();

        Http::assertNothingSent();
    }

    #[TestWith(['webhook_secret', ''])]
    #[TestWith(['bot_token', ''])]
    #[TestWith(['mini_app_url', 'http://salon.example/telegram'])]
    #[TestWith(['mini_app_url', 'https://salon.example/telegram?view=owner'])]
    public function test_returns_503_when_bot_configuration_is_incomplete(string $key, string $value): void
    {
        $this->fakeBot();
        config(["services.telegram.{$key}" => $value]);

        $this->postJson(self::WEBHOOK, $this->message('/start'), [self::HEADER => self::SECRET])
            ->assertServiceUnavailable()->assertJsonPath('status', false);

        Http::assertNothingSent();
    }

    public function test_returns_422_for_invalid_or_ambiguous_json_updates(): void
    {
        $this->fakeBot();
        $this->withHeader(self::HEADER, self::SECRET);
        $invalid = $this->message('/appointments');
        $invalid['message']['from']['id'] = '5100000000';

        $this->postJson(self::WEBHOOK.'?update_id=1', [])->assertUnprocessable()->assertJsonValidationErrors('update_id');
        $this->postJson(self::WEBHOOK, $invalid)->assertUnprocessable()->assertJsonValidationErrors('message.from.id');
        $this->postJson(self::WEBHOOK, $this->message('/start') + $this->buttonUpdate('queue'))
            ->assertUnprocessable()->assertJsonValidationErrors('message');

        Http::assertNothingSent();
    }

    public function test_ignores_groups_bots_mismatched_senders_and_unsupported_updates(): void
    {
        $this->fakeBot();
        $group = $this->message('/queue');
        $group['message']['chat']['type'] = 'group';
        $bot = $this->message('/appointments');
        $bot['message']['from']['is_bot'] = true;
        $mismatch = $this->buttonUpdate('appointments');
        $mismatch['callback_query']['from']['id'] = 888;
        $inline = $this->buttonUpdate('queue');
        unset($inline['callback_query']['message']);

        foreach ([$group, $bot, $mismatch, $inline, ['update_id' => 5, 'edited_message' => []]] as $update) {
            $this->deliver($update);
        }

        Http::assertNothingSent();
    }

    public function test_start_displays_a_private_menu_once_for_duplicate_updates_without_registering_a_user(): void
    {
        $this->fakeBot();
        $start = $this->message('/start referral');

        $this->deliver($start);
        $this->deliver($start);

        Http::assertSentCount(1);
        $reply = $this->lastReply();
        $this->assertSame(self::CHAT, $reply['chat_id']);
        $this->assertTrue($reply['protect_content']);
        $this->assertSame(__('telegram.welcome', [], 'km'), $reply['text']);
        $buttons = $reply['reply_markup']['inline_keyboard'];
        $this->assertSame('កក់ការណាត់ជួប', $buttons[0][0]['text']);
        $this->assertSame(self::APP.'?view=booking&lang=km', $buttons[0][0]['web_app']['url']);
        $this->assertSame(['services', 'appointments', 'queue', 'language', 'help'], array_column(array_merge(...$buttons), 'callback_data'));
        $this->assertDatabaseCount('users', 0);
    }

    public function test_language_buttons_acknowledge_taps_and_remember_the_choice_for_only_that_chat(): void
    {
        $this->fakeBot();
        $this->deliver($this->message('/language'));
        $choice = $this->lastReply()['reply_markup']['inline_keyboard'][0][1];

        $this->deliver($this->buttonUpdate($choice['callback_data'], 2));
        Http::assertSent(fn (Request $request) => $request->url() === self::API.'answerCallbackQuery'
            && $request['callback_query_id'] === 'tap-2');
        $this->assertStringContainsString('Welcome to Glow Studio', $this->lastReply()['text']);

        $this->deliver($this->message('/book', 3));
        $this->assertStringContainsString('Choose a service', $this->lastReply()['text']);
        $this->assertSame(self::APP.'?view=booking&lang=en', $this->lastReply()['reply_markup']['inline_keyboard'][0][0]['web_app']['url']);
        $this->deliver($this->message('/book', 4, 42));
        $this->assertSame(self::APP.'?view=booking&lang=km', $this->lastReply()['reply_markup']['inline_keyboard'][0][0]['web_app']['url']);
        $this->deliver($this->buttonUpdate('language:km', 5));
        $this->assertStringContainsString('សូមស្វាគមន៍', $this->lastReply()['text']);
    }

    public function test_english_device_still_gets_khmer_help_until_the_customer_chooses_otherwise(): void
    {
        $this->fakeBot();
        $update = $this->message('/help@queuekh_bot');
        $update['message']['from']['language_code'] = 'en-US';

        $this->deliver($update);
        $this->assertStringContainsString('/book — កក់ការណាត់ជួប', $this->lastReply()['text']);
        $this->deliver($this->message('hello', 2));
        $this->assertStringContainsString('/appointments', $this->lastReply()['text']);
        $this->deliver($this->buttonUpdate('cancel:123', 3));
        $this->assertStringContainsString('កុំផ្ញើពាក្យសម្ងាត់', $this->lastReply()['text']);
    }

    public function test_service_menu_uses_khmer_by_default_and_respects_english_selection(): void
    {
        $this->fakeBot();
        Service::factory()->create(['name' => 'Hair Coloring', 'name_km' => 'លាបពណ៌សក់', 'price' => 35, 'duration_minutes' => 90]);

        $this->deliver($this->message('/services'));
        $this->assertStringContainsString('លាបពណ៌សក់ · $35.00 · 90 នាទី', $this->lastReply()['text']);

        $this->deliver($this->buttonUpdate('language:en', 2));
        $this->deliver($this->buttonUpdate('services', 3));
        $this->assertStringContainsString('Hair Coloring · $35.00 · 90 min', $this->lastReply()['text']);
    }

    public function test_services_show_active_prices_and_duration_with_working_pagination(): void
    {
        $this->fakeBot();
        Service::factory()->inactive()->create(['name' => 'A hidden service']);
        Service::factory()->count(5)->create(['name' => 'Cut & Style', 'price' => 8, 'duration_minutes' => 45]);
        Service::factory()->create(['name' => 'Z treatment']);

        $this->deliver($this->message('/services'));
        $first = $this->lastReply();
        $this->assertStringContainsString('Cut & Style · $8.00 · 45 នាទី', $first['text']);
        $this->assertStringNotContainsString('hidden', $first['text']);
        $this->assertStringNotContainsString('Z treatment', $first['text']);
        $this->assertArrayNotHasKey('parse_mode', $first);

        $this->deliver($this->buttonUpdate($first['reply_markup']['inline_keyboard'][0][0]['callback_data'], 2));
        $this->assertStringContainsString('Z treatment', $this->lastReply()['text']);
        $this->assertSame('services:1', $this->lastReply()['reply_markup']['inline_keyboard'][0][0]['callback_data']);
    }

    #[TestWith(['appointments'])]
    #[TestWith(['queue'])]
    public function test_unlinked_customer_gets_a_safe_mini_app_link_without_automatic_registration(string $action): void
    {
        $this->fakeBot();

        $this->deliver($this->buttonUpdate($action));

        $reply = $this->lastReply();
        $this->assertStringContainsString('ខ្ញុំមានគណនី QueueKH រួចហើយ', $reply['text']);
        $this->assertSame(self::APP."?view={$action}&lang=km", $reply['reply_markup']['inline_keyboard'][0][0]['web_app']['url']);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    #[TestWith([UserRole::Owner, true])]
    #[TestWith([UserRole::Staff, true])]
    #[TestWith([UserRole::Customer, false])]
    public function test_rechecks_active_customer_access_for_private_commands_and_buttons(UserRole $role, bool $active): void
    {
        $this->fakeBot();
        User::factory()->create(['telegram_user_id' => self::CHAT, 'role' => $role, 'is_active' => $active]);

        $this->deliver($this->message('/appointments'));
        $this->assertStringContainsString('គណនីអតិថិជនដែលនៅសកម្មប៉ុណ្ណោះ', $this->lastReply()['text']);
        $this->deliver($this->buttonUpdate('queue', 2));
        $this->assertStringContainsString('គណនីអតិថិជនដែលនៅសកម្មប៉ុណ្ណោះ', $this->lastReply()['text']);
    }

    public function test_appointments_only_show_the_senders_upcoming_snapshots_and_manage_link(): void
    {
        $this->travelTo('2026-12-17 08:00:00');
        $this->fakeBot();
        $customer = User::factory()->create(['telegram_user_id' => self::CHAT]);
        $other = Appointment::factory()->create(['service_name_snapshot' => 'Private service']);
        $own = Appointment::factory()->for($customer, 'customer');
        $own->confirmed()->create(['service_name_snapshot' => 'Haircut', 'service_name_km_snapshot' => 'កាត់សក់', 'service_price_snapshot' => '12.50', 'notes' => 'Private notes']);
        $own->cancelled()->create(['service_name_snapshot' => 'Cancelled service']);
        $own->create(['appointment_date' => '2026-12-16', 'service_name_snapshot' => 'Past service']);
        $own->create(['appointment_date' => '2026-12-17', 'service_name_snapshot' => 'Manicure']);
        $update = $this->message('/appointments '.$other->id);
        $update['customer_id'] = $other->customer_id;

        $this->deliver($update);

        $reply = $this->lastReply();
        $this->assertStringContainsString('18/12/2026 10:00', $reply['text']);
        $this->assertStringContainsString('កាត់សក់ · $12.50 · 30 នាទី', $reply['text']);
        $this->assertStringContainsString('បានបញ្ជាក់', $reply['text']);
        $this->assertStringContainsString('Manicure', $reply['text']);
        $this->assertStringNotContainsString('Private', $reply['text']);
        $this->assertStringNotContainsString('Cancelled service', $reply['text']);
        $this->assertStringNotContainsString('Past service', $reply['text']);
        $this->assertSame(self::APP.'?view=appointments&lang=km', $reply['reply_markup']['inline_keyboard'][0][0]['web_app']['url']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_queue_refresh_reads_current_ticket_and_hides_other_customers(): void
    {
        $this->travelTo('2026-12-17 10:00:00');
        $this->fakeBot();
        $customer = User::factory()->create(['telegram_user_id' => self::CHAT]);
        $today = Appointment::factory()->state(['appointment_date' => '2026-12-17', 'status' => AppointmentStatus::CheckedIn, 'checked_in_at' => now()]);
        $today->create(['queue_number' => 1, 'status' => AppointmentStatus::Serving, 'started_at' => now()]);
        $other = $today->create(['queue_number' => 2]);
        $mine = $today->for($customer, 'customer')->create(['queue_number' => 3]);

        $this->deliver($this->message('/queue'));

        $reply = $this->lastReply();
        $this->assertStringContainsString('#3 · កំពុងរង់ចាំ', $reply['text']);
        $this->assertStringContainsString('លំដាប់ទី 2 · មានអ្នករង់ចាំខាងមុខ 1 នាក់', $reply['text']);
        $this->assertStringContainsString('កំពុងបម្រើលេខ #1', $reply['text']);
        $this->assertStringContainsString('ពេលរង់ចាំប្រហែល 60 នាទី', $reply['text']);
        $this->assertStringNotContainsString($other->customer->name, $reply['text']);

        $mine->update(['called_at' => now()]);
        $this->deliver($this->buttonUpdate($reply['reply_markup']['inline_keyboard'][0][0]['callback_data'], 2));
        $this->assertStringContainsString('ដល់វេនរបស់អ្នកហើយ!', $this->lastReply()['text']);
        $this->assertStringNotContainsString('ពេលរង់ចាំប្រហែល', $this->lastReply()['text']);
    }

    public function test_empty_lists_and_todays_booking_before_check_in_have_clear_replies(): void
    {
        $this->travelTo('2026-12-17 08:00:00');
        $this->fakeBot();
        $customer = User::factory()->create(['telegram_user_id' => self::CHAT]);

        $this->deliver($this->message('/services'));
        $this->assertStringContainsString('មិនមានសេវាកម្ម', $this->lastReply()['text']);
        $this->deliver($this->message('/appointments', 2));
        $this->assertStringContainsString('មិនមានការណាត់ជួបខាងមុខ', $this->lastReply()['text']);
        $this->deliver($this->message('/queue', 3));
        $this->assertStringContainsString('មិនទាន់មានលេខរង់ចាំ', $this->lastReply()['text']);

        $appointment = Appointment::factory()->for($customer, 'customer')->create(['appointment_date' => '2026-12-17']);
        $this->deliver($this->message('/queue', 4));
        $this->assertStringContainsString('10:00 កំពុងរង់ចាំការបញ្ជាក់', $this->lastReply()['text']);
        $appointment->update(['status' => AppointmentStatus::Confirmed]);
        $this->deliver($this->message('/queue', 5));
        $this->assertStringContainsString('10:00 ត្រូវបានបញ្ជាក់', $this->lastReply()['text']);
    }

    public function test_returns_503_then_allows_redelivery_after_an_outage_without_leaking_tokens(): void
    {
        Http::fake([self::API.'sendMessage' => Http::sequence()
            ->push(['ok' => false], 429)->push(['ok' => true])]);
        $update = $this->message('/start');

        $this->postJson(self::WEBHOOK, $update, [self::HEADER => self::SECRET])
            ->assertServiceUnavailable()->assertDontSee('test-only');
        $this->deliver($update);
        $this->deliver($update);

        Http::assertSentCount(2);
    }

    public function test_overlapping_delivery_returns_503_until_the_first_worker_releases_its_lock(): void
    {
        $this->fakeBot();
        $lock = Cache::lock('telegram:update:1:lock', 30);
        $this->assertTrue($lock->get());

        $this->postJson(self::WEBHOOK, $this->message('/start'), [self::HEADER => self::SECRET])
            ->assertServiceUnavailable();
        Http::assertNothingSent();
        $lock->release();
        $this->deliver($this->message('/start'));
        Http::assertSentCount(1);
    }

    public function test_replies_stop_for_a_blocked_chat_without_triggering_repeated_delivery(): void
    {
        Http::fake([self::API.'sendMessage' => Http::response(['ok' => false], 403)]);

        $this->deliver($this->message('/help'));
        $this->deliver($this->message('/help'));

        Http::assertSentCount(1);
    }

    public function test_chat_limit_is_per_sender_and_resets_after_a_minute(): void
    {
        $this->freezeTime();
        $this->fakeBot();

        for ($id = 1; $id <= 31; $id++) {
            $this->deliver($this->message('/help', $id));
        }
        Http::assertSentCount(30);
        $this->deliver($this->message('/help', 32, 42));
        $this->assertSame(42, $this->lastReply()['chat_id']);
        $this->travel(61)->seconds();
        $this->deliver($this->message('/help', 33));
        $this->assertSame(self::CHAT, $this->lastReply()['chat_id']);
    }

    public function test_connection_failure_returns_503_without_exposing_credentials(): void
    {
        Http::fake([self::API.'sendMessage' => Http::failedConnection(self::API)]);

        $this->postJson(self::WEBHOOK, $this->message('/start'), [self::HEADER => self::SECRET])
            ->assertServiceUnavailable()->assertDontSee('test-only');
        Http::assertSentCount(1);
    }

    private function fakeBot(): void
    {
        Http::fake([
            self::API.'sendMessage' => Http::response(['ok' => true]),
            self::API.'answerCallbackQuery' => Http::response(['ok' => true]),
        ]);
    }

    private function deliver(array $update): void
    {
        $this->postJson(self::WEBHOOK, $update, [self::HEADER => self::SECRET])->assertOk();
    }

    private function lastReply(): array
    {
        $messages = Http::recorded(fn (Request $request) => $request->url() === self::API.'sendMessage');
        $this->assertNotEmpty($messages);

        return $messages->last()[0]->data();
    }

    private function message(string $text, int $update = 1, int $chat = self::CHAT): array
    {
        return ['update_id' => $update, 'message' => [
            'from' => ['id' => $chat, 'is_bot' => false],
            'chat' => ['type' => 'private', 'id' => $chat],
            'text' => $text,
        ]];
    }

    private function buttonUpdate(string $data, int $update = 1): array
    {
        return ['update_id' => $update, 'callback_query' => [
            'id' => 'tap-'.$update,
            'from' => ['id' => self::CHAT, 'is_bot' => false],
            'message' => ['chat' => ['type' => 'private', 'id' => self::CHAT], 'from' => ['id' => 2, 'is_bot' => true]],
            'data' => $data,
        ]];
    }
}
