<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Services\QueueService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerQueueController extends Controller
{
    public function __construct(
        private readonly QueueService $queueService,
    ) {}

    public function myStatus(Request $request): JsonResponse
    {
        $snapshot = $this->queueService->getCustomerQueueStatus($request->user());

        $activeEntry = null;
        if ($snapshot['active_entry'] !== null) {
            $entry = $snapshot['active_entry'];
            $activeEntry = [
                'queue_number' => $entry['queue_number'],
                'queue_date' => $entry['queue_date'],
                'queue_status' => $entry['queue_status'],
                'queue_position' => $entry['queue_position'],
                'people_ahead' => $entry['people_ahead'],
                'estimated_wait_minutes' => $entry['estimated_wait_minutes'],
                'appointment' => new AppointmentResource($entry['appointment']),
            ];
        }

        return ApiResponse::success([
            'date' => $snapshot['date'],
            'timezone' => $snapshot['timezone'],
            'last_updated_at' => $snapshot['last_updated_at'],
            'currently_serving_number' => $snapshot['currently_serving_number'],
            'active_entry' => $activeEntry,
            'confirmed_today' => $snapshot['confirmed_today']
                ? new AppointmentResource($snapshot['confirmed_today'])
                : null,
            'pending_today' => $snapshot['pending_today']
                ? new AppointmentResource($snapshot['pending_today'])
                : null,
        ], 'Customer queue status fetched successfully.');
    }
}
