<?php

namespace App\Http\Middleware;

use App\Services\TelegramAuthService;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return ApiResponse::error('Unauthenticated.', 401);
        }

        if (! $user->is_active) {
            return ApiResponse::error('Your account has been deactivated.', 403);
        }

        if ($user->currentAccessToken()?->name === TelegramAuthService::TOKEN_NAME
            && (! $user->isCustomer() || $user->telegram_user_id === null || blank(config('services.telegram.bot_token')))) {
            return ApiResponse::error('Telegram access is unavailable.', 403);
        }

        if ($roles !== [] && ! in_array($user->role->value, $roles, true)) {
            return ApiResponse::error('Forbidden. Insufficient permissions.', 403);
        }

        return $next($request);
    }
}
