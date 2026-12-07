<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Services\QueueService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StaffQueueController extends Controller
{
    public function __construct(
        private readonly QueueService $queueService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('manage', Appointment::class);

        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $queue = $this->queueService->getDailyQueue($validated['date'] ?? null);

        return ApiResponse::success([
            'date' => $queue['date'],
            'timezone' => $queue['timezone'],
            'summary' => $queue['summary'],
            'serving' => AppointmentResource::collection($queue['serving']),
            'waiting' => AppointmentResource::collection($queue['waiting']),
        ], 'Daily queue fetched successfully.');
    }

    public function callNext(Request $request): JsonResponse
    {
        Gate::authorize('manage', Appointment::class);

        $next = $this->queueService->callNext($request->user());

        return ApiResponse::success(
            new AppointmentResource($next),
            'Next customer called successfully.',
        );
    }

    public function start(Request $request, Appointment $appointment): JsonResponse
    {
        Gate::authorize('manage', Appointment::class);

        $started = $this->queueService->startServing($appointment, $request->user());

        return ApiResponse::success(
            new AppointmentResource($started),
            'Customer service started successfully.',
        );
    }

    public function complete(Request $request, Appointment $appointment): JsonResponse
    {
        Gate::authorize('manage', Appointment::class);

        $completed = $this->queueService->complete($appointment, $request->user());

        return ApiResponse::success(
            new AppointmentResource($completed),
            'Appointment completed successfully.',
        );
    }

    public function noShow(Request $request, Appointment $appointment): JsonResponse
    {
        Gate::authorize('manage', Appointment::class);

        $updated = $this->queueService->markNoShow($appointment, $request->user());

        return ApiResponse::success(
            new AppointmentResource($updated),
            'Appointment marked as no-show.',
        );
    }
}
