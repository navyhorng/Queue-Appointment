<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Service\StoreServiceRequest;
use App\Http\Requests\Service\UpdateServiceRequest;
use App\Http\Requests\Service\UpdateServiceStatusRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $includeInactive = $user?->isOwner() && $request->boolean('include_inactive');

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
        $user = $request->user('sanctum');

        if (! $service->is_active && ! ($user?->isOwner() ?? false)) {
            return ApiResponse::error('Resource not found.', 404);
        }

        return ApiResponse::success(
            new ServiceResource($service),
            'Service fetched successfully.',
        );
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
