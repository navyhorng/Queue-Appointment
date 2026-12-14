<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class TelegramAuthRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = ['init_data' => ['required', 'string', 'max:16384']];

        if ($this->routeIs('telegram.link')) {
            $rules['email'] = ['required', 'string', 'email', 'max:255'];
            $rules['password'] = ['required', 'string'];
        }

        return $rules;
    }
}
