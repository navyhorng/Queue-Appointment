<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Appointment\CancelAppointmentRequest;
use App\Http\Requests\Appointment\StoreAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\SalonSetting;
use App\Services\AppointmentService;
use App\Services\QueueService;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AppointmentController extends Controller
{
    public function __construct(
        private readonly AppointmentService $appointmentService,
        private readonly QueueService $queueService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $today = Carbon::now(SalonSetting::TIMEZONE)->toDateString();
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 50);

        $query = Appointment::query()
            ->with(['service', 'handler'])
            ->where('customer_id', $request->user()->id);

        if ($status = AppointmentStatus::tryFrom((string) $request->query('status'))) {
            $query->where('status', $status->value);
        }

        $scope = $request->query('scope');
        if ($scope === 'upcoming') {
            $query->where('appointment_date', '>=', $today)
                ->whereIn('status', AppointmentStatus::blockingValues())
                ->orderBy('appointment_date')
                ->orderBy('start_time');
        } elseif ($scope === 'past') {
            $query->where(function ($sub) use ($today): void {
                $sub->where('appointment_date', '<', $today)
                    ->orWhereNotIn('status', AppointmentStatus::blockingValues());
            })
                ->orderByDesc('appointment_date')
                ->orderByDesc('start_time');
        } else {
            $query->orderByDesc('appointment_date')
                ->orderByDesc('start_time');
        }

        $appointments = $query->paginate($perPage);
        $this->queueService->attachQueuePositions($appointments->items());

        return ApiResponse::paginated(
            $appointments,
            AppointmentResource::class,
            'Appointments fetched successfully.',
        );
    }

    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $appointment = $this->appointmentService->createBooking(
            $request->user(),
            (int) $validated['service_id'],
            $validated['appointment_date'],
            $validated['start_time'],
            $validated['notes'] ?? null,
        );

        return ApiResponse::success(
            new AppointmentResource($appointment),
            'Appointment request created successfully.',
            201,
        );
    }

    public function show(Appointment $appointment): JsonResponse
    {
        Gate::authorize('view', $appointment);

        $appointment->load(['customer', 'service', 'handler']);
        $appointment->setAttribute('queue_position', $this->queueService->queuePositionFor($appointment));

        return ApiResponse::success(
            new AppointmentResource($appointment),
            'Appointment fetched successfully.',
        );
    }

    public function cancel(CancelAppointmentRequest $request, Appointment $appointment): JsonResponse
    {
        Gate::authorize('cancelAsCustomer', $appointment);

        $updated = $this->appointmentService->cancelByCustomer(
            $appointment,
            $request->user(),
            $request->validated('reason'),
        );

        return ApiResponse::success(
            new AppointmentResource($updated),
            'Appointment cancelled successfully.',
        );
    }
}
