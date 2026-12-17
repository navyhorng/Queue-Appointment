<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TelegramWebhookRequest;
use App\Services\TelegramBotService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class TelegramWebhookController extends Controller
{
    public function __invoke(TelegramWebhookRequest $request, TelegramBotService $bot): JsonResponse
    {
        if (! $bot->handle($request->validated())) {
            return ApiResponse::error('Telegram delivery temporarily unavailable.', 503);
        }

        return ApiResponse::success(null, 'Update received.');
    }
}
