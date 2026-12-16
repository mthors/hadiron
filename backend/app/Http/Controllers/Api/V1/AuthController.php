<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Employees\Models\Employee;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends ApiController
{
    public function login(LoginRequest $request): JsonResponse
    {
        $identifier = (string) ($request->input('identifier') ?? $request->input('email'));
        $password = (string) $request->input('password');

        $user = User::query()->where('email', $identifier)->first();

        if ($user === null) {
            $employee = Employee::query()
                ->where('employee_number', $identifier)
                ->with('user')
                ->first();
            $user = $employee?->user;
        }

        if ($user === null || ! Hash::check($password, $user->password)) {
            return $this->error('Invalid credentials.', 401);
        }

        if ($user->status !== 'active') {
            return $this->error('Account is inactive.', 403);
        }

        $user->update(['last_login_at' => now()]);
        $token = $user->createToken($request->input('device_name', 'mobile-app'))->plainTextToken;

        return $this->success([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames()->values(),
            ],
        ], 'Authenticated.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return $this->success(null, 'Logged out.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = $user->employee?->load(['department', 'position', 'primaryWorkLocation']);

        return $this->success([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'status' => $user->status,
                'roles' => $user->getRoleNames()->values(),
            ],
            'employee' => $employee === null ? null : [
                'id' => $employee->id,
                'employee_number' => $employee->employee_number,
                'first_name' => $employee->first_name,
                'last_name' => $employee->last_name,
                'email' => $employee->email,
                'employment_status' => $employee->employment_status?->value,
                'department' => $employee->department?->only(['id', 'name', 'code']),
                'position' => $employee->position?->only(['id', 'name', 'code']),
                'primary_work_location' => $employee->primaryWorkLocation?->only(['id', 'name']),
            ],
        ]);
    }
}
