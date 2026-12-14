<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStaffRequest;
use App\Http\Requests\Admin\UpdateStaffStatusRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminStaffController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $staff = User::query()
            ->where('role', UserRole::Staff->value)
            ->orderBy('name')
            ->get();

        return ApiResponse::success(
            UserResource::collection($staff),
            'Staff accounts fetched successfully.',
        );
    }

    public function store(StoreStaffRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $staff = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'role' => UserRole::Staff,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return ApiResponse::success(
            new UserResource($staff),
            'Staff account created successfully.',
            201,
        );
    }

    public function updateStatus(UpdateStaffStatusRequest $request, User $user): JsonResponse
    {
        if (! $user->isStaff()) {
            throw new BusinessRuleException('Only staff accounts can be managed via this endpoint.', 422);
        }

        $isActive = $request->boolean('is_active');
        $user->update(['is_active' => $isActive]);

        if (! $isActive) {
            $user->tokens()->delete();
        }

        return ApiResponse::success(
            new UserResource($user->refresh()),
            $isActive ? 'Staff account activated successfully.' : 'Staff account deactivated successfully.',
        );
    }
}
