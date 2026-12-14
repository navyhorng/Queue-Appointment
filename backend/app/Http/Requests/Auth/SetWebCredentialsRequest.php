<?php

namespace App\Http\Requests\Auth;

use App\Services\TelegramAuthService;
use Illuminate\Foundation\Http\FormRequest;

class SetWebCredentialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isCustomer()
            && $this->user()->currentAccessToken()?->name === TelegramAuthService::TOKEN_NAME;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
