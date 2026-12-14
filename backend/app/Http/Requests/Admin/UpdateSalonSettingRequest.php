<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSalonSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'salon_name' => ['required', 'string', 'max:255'],
            'open_time' => ['required', 'date_format:H:i'],
            'close_time' => ['required', 'date_format:H:i', 'after:open_time'],
            'slot_interval_minutes' => ['required', 'integer', 'min:5', 'max:120'],
            'max_concurrent_bookings' => ['required', 'integer', 'min:1', 'max:50'],
            'cancellation_cutoff_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
        ];
    }
}
