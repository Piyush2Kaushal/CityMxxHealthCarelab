<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    /**
     * POST /api/admin/auth/login
     * Throttled per email+IP so a single account can't be brute-forced
     * from one host, and one host can't spray many accounts.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email', 'max:160'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = strtolower($credentials['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->status(429);
        }

        $token = Auth::guard('api')->attempt($credentials);

        if (! $token) {
            RateLimiter::hit($throttleKey, 300); // 5-minute decay

            return $this->error('The provided credentials are incorrect.', 401);
        }

        /** @var User $user */
        $user = Auth::guard('api')->user();

        if (! $user->is_active) {
            Auth::guard('api')->logout();

            return $this->error('This account has been deactivated. Contact an administrator.', 403);
        }

        RateLimiter::clear($throttleKey);

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        ActivityLog::create([
            'user_id'     => $user->id,
            'action'      => 'login',
            'description' => "{$user->name} logged in",
            'ip_address'  => $request->ip(),
        ]);

        return $this->success(
            $this->tokenPayload($token, $user),
            'Logged in successfully.'
        );
    }

    /** GET /api/admin/auth/me */
    public function me(): JsonResponse
    {
        return $this->success(
            new UserResource(Auth::user()),
            'Profile retrieved.'
        );
    }

    /** POST /api/admin/auth/refresh */
    public function refresh(): JsonResponse
    {
        $token = Auth::guard('api')->refresh();

        return $this->success(
            $this->tokenPayload($token, Auth::guard('api')->user()),
            'Token refreshed.'
        );
    }

    /** POST /api/admin/auth/logout — invalidates the token server-side. */
    public function logout(Request $request): JsonResponse
    {
        $user = Auth::user();

        ActivityLog::create([
            'user_id'     => $user?->id,
            'action'      => 'logout',
            'description' => "{$user?->name} logged out",
            'ip_address'  => $request->ip(),
        ]);

        JWTAuth::invalidate(JWTAuth::getToken());

        return $this->success(null, 'Logged out successfully.');
    }

    /** PUT /api/admin/auth/profile */
    public function updateProfile(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $data = $request->validate([
            'name'  => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email,' . $user->id],
        ]);

        $user->update($data);

        return $this->success(new UserResource($user->fresh()), 'Profile updated.');
    }

    /** PUT /api/admin/auth/password */
    public function changePassword(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Your current password is incorrect.',
            ]);
        }

        $user->update(['password' => $data['password']]);

        // Force a fresh login everywhere else — the old token must die with the old password.
        JWTAuth::invalidate(JWTAuth::getToken());

        return $this->success(null, 'Password changed. Please log in again.');
    }

    private function tokenPayload(string $token, User $user): array
    {
        return [
            'access_token' => $token,
            'token_type'   => 'bearer',
            'expires_in'   => Auth::guard('api')->factory()->getTTL() * 60, // seconds
            'user'         => new UserResource($user),
        ];
    }
}
