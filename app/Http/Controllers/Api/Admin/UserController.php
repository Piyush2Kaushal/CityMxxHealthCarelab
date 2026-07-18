<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Super-admin only — enforced at the route level via `role:super_admin`.
 */
class UserController extends Controller
{
    /** GET /api/admin/users */
    public function index(Request $request): JsonResponse
    {
        $users = User::query()
            ->when($request->filled('search'), fn ($q) =>
                $q->where(fn ($s) => $s->where('name', 'like', '%' . $request->query('search') . '%')
                                       ->orWhere('email', 'like', '%' . $request->query('search') . '%')))
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->query('role')))
            ->latest()
            ->paginate((int) $request->query('per_page', 15))
            ->withQueryString();

        return $this->paginated($users, UserResource::class, 'Users retrieved.');
    }

    /** POST /api/admin/users */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:120'],
            'email'    => ['required', 'email', 'max:160', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role'     => ['required', Rule::in([User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN, User::ROLE_EDITOR])],
            'is_active'=> ['sometimes', 'boolean'],
        ]);

        $user = User::create($data);

        return $this->created(new UserResource($user), 'User created successfully.');
    }

    /** PUT /api/admin/users/{id} */
    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $data = $request->validate([
            'name'      => ['required', 'string', 'max:120'],
            'email'     => ['required', 'email', 'max:160', 'unique:users,email,' . $user->id],
            'password'  => ['nullable', 'string', 'min:8', 'confirmed'],
            'role'      => ['required', Rule::in([User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN, User::ROLE_EDITOR])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        // Don't let the last super admin demote themselves and lock everyone out.
        if ($user->isSuperAdmin() && $data['role'] !== User::ROLE_SUPER_ADMIN) {
            $remaining = User::where('role', User::ROLE_SUPER_ADMIN)
                ->where('id', '!=', $user->id)
                ->active()
                ->count();

            abort_if($remaining === 0, 422, 'You cannot demote the only remaining super admin.');
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        return $this->success(new UserResource($user->fresh()), 'User updated successfully.');
    }

    /** DELETE /api/admin/users/{id} */
    public function destroy(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        abort_if($user->id === Auth::id(), 422, 'You cannot delete your own account.');

        if ($user->isSuperAdmin()) {
            $remaining = User::where('role', User::ROLE_SUPER_ADMIN)
                ->where('id', '!=', $user->id)
                ->active()
                ->count();

            abort_if($remaining === 0, 422, 'You cannot delete the only remaining super admin.');
        }

        $user->delete();

        return $this->success(null, 'User deleted successfully.');
    }

    /** PATCH /api/admin/users/{id}/toggle */
    public function toggle(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        abort_if($user->id === Auth::id(), 422, 'You cannot deactivate your own account.');

        $user->is_active = ! $user->is_active;
        $user->save();

        return $this->success(
            new UserResource($user->fresh()),
            $user->is_active ? 'User activated.' : 'User deactivated.'
        );
    }
}
