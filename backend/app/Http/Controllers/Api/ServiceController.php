<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Service\StoreServiceRequest;
use App\Http\Requests\Service\UpdateServiceRequest;
use App\Http\Requests\Service\UpdateServiceStatusRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use App\Services\TelegramAuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $includeInactive = $request->boolean('include_inactive') && $this->canViewInactive($request);

        $query = Service::query()->orderBy('name');

        if (! $includeInactive) {
            $query->active();
        }

        $services = $query->get();

        return ApiResponse::success(
            ServiceResource::collection($services),
            'Services fetched successfully.',
        );
    }

    public function show(Request $request, Service $service): JsonResponse
    {
        if (! $service->is_active && ! $this->canViewInactive($request)) {
            return ApiResponse::error('Resource not found.', 404);
        }

        return ApiResponse::success(
            new ServiceResource($service),
            'Service fetched successfully.',
        );
    }

    private function canViewInactive(Request $request): bool
    {
        $user = $request->user('sanctum');

        return $user?->is_active && $user->isOwner()
            && $user->currentAccessToken()?->name !== TelegramAuthService::TOKEN_NAME;
    }

    public function store(StoreServiceRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $service = Service::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'duration_minutes' => $validated['duration_minutes'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return ApiResponse::success(
            new ServiceResource($service),
            'Service created successfully.',
            201,
        );
    }

    public function update(UpdateServiceRequest $request, Service $service): JsonResponse
    {
        $validated = $request->validated();

        $service->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'duration_minutes' => $validated['duration_minutes'],
            'is_active' => $validated['is_active'] ?? $service->is_active,
        ]);

        return ApiResponse::success(
            new ServiceResource($service->refresh()),
            'Service updated successfully.',
        );
    }

    public function updateStatus(UpdateServiceStatusRequest $request, Service $service): JsonResponse
    {
        $service->update([
            'is_active' => $request->boolean('is_active'),
        ]);

        return ApiResponse::success(
            new ServiceResource($service->refresh()),
            $service->is_active ? 'Service activated successfully.' : 'Service deactivated successfully.',
        );
    }
}
