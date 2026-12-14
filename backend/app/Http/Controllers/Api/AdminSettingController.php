<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSalonSettingRequest;
use App\Http\Resources\SalonSettingResource;
use App\Models\SalonSetting;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class AdminSettingController extends Controller
{
    public function show(): JsonResponse
    {
        return ApiResponse::success(
            new SalonSettingResource(SalonSetting::current()),
            'Salon settings fetched successfully.',
        );
    }

    public function update(UpdateSalonSettingRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $settings = SalonSetting::current();

        $settings->update([
            'salon_name' => $validated['salon_name'],
            'open_time' => "{$validated['open_time']}:00",
            'close_time' => "{$validated['close_time']}:00",
            'slot_interval_minutes' => $validated['slot_interval_minutes'],
            'max_concurrent_bookings' => $validated['max_concurrent_bookings'],
            'cancellation_cutoff_minutes' => $validated['cancellation_cutoff_minutes'],
        ]);

        return ApiResponse::success(
            new SalonSettingResource($settings->refresh()),
            'Salon settings updated successfully.',
        );
    }
}
