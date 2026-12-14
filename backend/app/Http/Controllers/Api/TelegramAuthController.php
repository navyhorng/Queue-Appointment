<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SetWebCredentialsRequest;
use App\Http\Requests\Auth\TelegramAuthRequest;
use App\Http\Resources\UserResource;
use App\Services\TelegramAuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class TelegramAuthController extends Controller
{
    public function __construct(private readonly TelegramAuthService $telegram) {}

    public function authenticate(TelegramAuthRequest $request): JsonResponse
    {
        [$customer, $token] = $this->telegram->authenticate(
            $request->validated('init_data'),
            $request->validated('email'),
            $request->validated('password'),
        );

        return ApiResponse::success([
            'user' => new UserResource($customer),
            'token' => $token,
        ], 'Signed in with Telegram.', $customer->wasRecentlyCreated ? 201 : 200);
    }

    public function setWebCredentials(SetWebCredentialsRequest $request): JsonResponse
    {
        $customer = $this->telegram->setWebCredentials(
            $request->user(),
            $request->validated('email'),
            $request->validated('password'),
        );

        return ApiResponse::success(new UserResource($customer), 'Browser sign-in enabled.');
    }
}
