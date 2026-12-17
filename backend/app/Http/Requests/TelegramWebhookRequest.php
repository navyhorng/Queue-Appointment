<?php

namespace App\Http\Requests;

use App\Services\TelegramBotClient;
use App\Support\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class TelegramWebhookRequest extends FormRequest
{
    public function authorize(TelegramBotClient $client): bool
    {
        if (! $client->configured()) {
            throw new HttpResponseException(ApiResponse::error('Telegram bot is unavailable.', 503));
        }

        $secret = $this->header('X-Telegram-Bot-Api-Secret-Token');

        return is_string($secret) && hash_equals(config('services.telegram.webhook_secret'), $secret);
    }

    public function validationData(): array
    {
        return $this->isJson() ? $this->json()->all() : [];
    }

    public function rules(): array
    {
        return [
            'update_id' => ['required', 'integer:strict', 'min:0'],
            'message' => ['sometimes', 'array', 'prohibits:callback_query'],
            'message.from.id' => ['sometimes', 'integer:strict', 'min:1'],
            'message.from.is_bot' => ['sometimes', 'boolean:strict'],
            'message.from.language_code' => ['sometimes', 'string', 'max:64'],
            'message.chat.type' => ['sometimes', 'string'],
            'message.chat.id' => ['sometimes', 'integer:strict'],
            'message.text' => ['sometimes', 'nullable', 'string'],
            'callback_query' => ['sometimes', 'array'],
            'callback_query.id' => ['required_with:callback_query', 'string', 'max:256'],
            'callback_query.from.id' => ['required_with:callback_query', 'integer:strict', 'min:1'],
            'callback_query.from.is_bot' => ['sometimes', 'boolean:strict'],
            'callback_query.from.language_code' => ['sometimes', 'string', 'max:64'],
            'callback_query.message.chat.id' => ['sometimes', 'integer:strict'],
            'callback_query.message.chat.type' => ['sometimes', 'string'],
            'callback_query.data' => ['sometimes', 'string', 'max:64'],
        ];
    }
}
