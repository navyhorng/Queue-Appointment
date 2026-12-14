<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TelegramAuthService
{
    public const TOKEN_NAME = 'telegram-mini-app';

    private const LAUNCH_SECONDS = 300;

    /** @return array{User, string} */
    public function authenticate(string $initData, ?string $email, ?string $password): array
    {
        $identity = $this->verifyLaunch($initData);

        try {
            return DB::transaction(function () use ($identity, $email, $password): array {
                if ($email !== null) {
                    $customer = User::where('email', $email)->lockForUpdate()->first();

                    if (! $customer?->matchesPassword($password)) {
                        throw new BusinessRuleException('Invalid email or password.', 401, [
                            'email' => ['Invalid email or password.'],
                        ]);
                    }

                    if ($customer->telegram_user_id !== null && $customer->telegram_user_id !== $identity['id']) {
                        throw new BusinessRuleException('This account already has a different Telegram link.');
                    }
                } else {
                    $customer = User::where('telegram_user_id', $identity['id'])->lockForUpdate()->first()
                        ?? new User(['name' => $identity['name'], 'role' => UserRole::Customer, 'is_active' => true]);
                }

                if (! $customer->isCustomer() || ! $customer->is_active) {
                    throw new BusinessRuleException('An active customer account is required.', 403);
                }

                $customer->telegram_user_id = $identity['id'];
                $customer->save();

                // Claim only successful launches so a mistyped password can be retried.
                if (! Cache::add('telegram:launch:'.$identity['hash'], true, self::LAUNCH_SECONDS + 30)) {
                    throw new BusinessRuleException('Reopen the Mini App to sign in again.', 401);
                }

                $token = $customer->createToken(self::TOKEN_NAME, ['customer'], now()->addHour());

                return [$customer, $token->plainTextToken];
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException('This Telegram identity is already linked. Reopen the Mini App.');
        }
    }

    public function setWebCredentials(User $user, string $email, string $password): User
    {
        if ($user->currentAccessToken()->created_at->lt(now()->subMinutes(10))) {
            throw new BusinessRuleException('Reopen the Mini App before adding browser sign-in.', 401);
        }

        try {
            return DB::transaction(function () use ($user, $email, $password): User {
                $customer = User::lockForUpdate()->findOrFail($user->id);

                if (! $customer->is_active || ! $customer->isCustomer() || $customer->telegram_user_id === null) {
                    throw new BusinessRuleException('An active Telegram customer account is required.', 403);
                }

                if ($customer->email !== null || $customer->password !== null) {
                    throw new BusinessRuleException('Browser sign-in is already enabled.');
                }

                $customer->update(['email' => $email, 'password' => $password]);

                return $customer;
            });
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException('This email is unavailable. Your account has not changed.');
        }
    }

    /** @return array{id: int, name: string, hash: string} */
    private function verifyLaunch(string $initData): array
    {
        $token = config('services.telegram.bot_token');
        if (! is_string($token) || blank($token)) {
            throw new BusinessRuleException('Telegram sign-in is unavailable.', 503);
        }

        $invalid = new BusinessRuleException('Invalid or expired Telegram launch. Reopen the Mini App.', 401);
        $fields = [];
        foreach (explode('&', $initData) as $pair) {
            $parts = explode('=', $pair, 2);
            $key = urldecode($parts[0]);
            if (count($parts) !== 2 || ! preg_match('/^[a-zA-Z0-9_]+$/D', $key) || isset($fields[$key])) {
                throw $invalid;
            }
            $fields[$key] = urldecode($parts[1]);
            if (strpbrk($fields[$key], "\r\n") !== false) {
                throw $invalid;
            }
        }

        $hash = $fields['hash'] ?? '';
        unset($fields['hash']);
        ksort($fields, SORT_STRING);
        $lines = [];
        foreach ($fields as $key => $value) {
            $lines[] = $key.'='.$value;
        }

        $secret = hash_hmac('sha256', $token, 'WebAppData', true);
        $expected = hash_hmac('sha256', implode("\n", $lines), $secret);
        $timestamp = filter_var($fields['auth_date'] ?? '', FILTER_VALIDATE_INT);
        $now = now()->timestamp;
        if (! hash_equals($expected, $hash) || $timestamp === false
            || $timestamp < $now - self::LAUNCH_SECONDS || $timestamp > $now + 30) {
            throw $invalid;
        }

        $user = json_decode($fields['user'] ?? '', true);
        $id = $user['id'] ?? null;
        if (! is_int($id) || $id < 1 || ! is_string($user['first_name'] ?? null)
            || ! is_string($user['last_name'] ?? '') || ($user['is_bot'] ?? false)) {
            throw $invalid;
        }
        $name = trim($user['first_name'].' '.($user['last_name'] ?? ''));
        if ($name === '') {
            throw $invalid;
        }

        return ['id' => $id, 'name' => mb_substr($name, 0, 255), 'hash' => $hash];
    }
}
