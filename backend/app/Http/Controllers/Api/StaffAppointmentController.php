<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Appointment\CancelAppointmentRequest;
use App\Http\Requests\Appointment\RejectAppointmentRequest;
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

class StaffAppointmentController extends Controller
{
    public function __construct(
        private readonly AppointmentService $appointmentService,
        private readonly QueueService $queueService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('manage', Appointment::class);

        $today = Carbon::now(SalonSetting::TIMEZONE)->toDateString();
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 50);

        $query = Appointment::query()
            ->with(['customer', 'service', 'handler']);

        if ($date = $request->query('date')) {
            $query->where('appointment_date', (string) $date);
        }

        if ($status = AppointmentStatus::tryFrom((string) $request->query('status'))) {
            $query->where('status', $status->value);
        }

        $scope = $request->query('scope');
        if ($scope === 'pending') {
            $query->where('status', AppointmentStatus::Pending->value)
                ->orderBy('appointment_date')
                ->orderBy('start_time');
        } elseif ($scope === 'today') {
            $query->where('appointment_date', $today)
                ->orderBy('start_time');
        } else {
            $query->orderByDesc('appointment_date')
                ->orderBy('start_time');
        }

        $appointments = $query->paginate($perPage);

        return ApiResponse::paginated(
            $appointments,
            AppointmentResource::class,
            'Salon appointments fetched successfully.',
        );
    }

    public function confirm(Request $request, Appointment $appointment): JsonResponse
    {
        Gate::authorize('manage', Appointment::class);

        $updated = $this->appointmentService->confirm($appointment, $request->user());

        return ApiResponse::success(
            new AppointmentResource($updated),
            'Appointment confirmed successfully.',
        );
    }

    public function reject(RejectAppointmentRequest $request, Appointment $appointment): JsonResponse
    {
        Gate::authorize('manage', Appointment::class);

        $updated = $this->appointmentService->reject(
            $appointment,
            $request->user(),
            $request->validated('reason'),
        );

        return ApiResponse::success(
            new AppointmentResource($updated),
            'Appointment rejected successfully.',
        );
    }

    public function cancel(CancelAppointmentRequest $request, Appointment $appointment): JsonResponse
    {
        Gate::authorize('manage', Appointment::class);

        $updated = $this->appointmentService->cancelByStaff(
            $appointment,
            $request->user(),
            $request->validated('reason'),
        );

        return ApiResponse::success(
            new AppointmentResource($updated),
            'Appointment cancelled successfully.',
        );
    }

    public function checkIn(Request $request, Appointment $appointment): JsonResponse
    {
        Gate::authorize('manage', Appointment::class);

        $checkedIn = $this->queueService->checkIn($appointment, $request->user());

        return ApiResponse::success(
            new AppointmentResource($checkedIn),
            'Customer checked in successfully.',
        );
    }
}
