<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Availability\CheckAvailabilityRequest;
use App\Models\Service;
use App\Services\AvailabilityService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class AvailabilityController extends Controller
{
    public function __construct(
        private readonly AvailabilityService $availabilityService,
    ) {}

    public function index(CheckAvailabilityRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $service = Service::findOrFail((int) $validated['service_id']);

        $availability = $this->availabilityService->getSlotsForDate(
            $service,
            $validated['date'],
        );

        return ApiResponse::success($availability, 'Availability fetched successfully.');
    }
}
