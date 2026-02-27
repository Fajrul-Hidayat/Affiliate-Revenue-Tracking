<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * UserController (Admin only)
 *
 * CRUD for platform users. Password is hashed by the User model casts.
 */
class UserController extends Controller
{
    /** GET /api/v1/users */
    public function index(Request $request): JsonResponse
    {
        $users = User::query()
            ->when($request->query('role'), fn($q, $role) => $q->where('role', $role))
            ->when($request->query('is_active'), fn($q, $active) => $q->where('is_active', (bool) $active))
            ->orderByDesc('created_at')
            ->paginate($request->query('per_page', 25));

        return response()->json(['success' => true, 'data' => $users]);
    }

    /** GET /api/v1/users/{id} */
    public function show(int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        return response()->json(['success' => true, 'data' => $user]);
    }

    /** POST /api/v1/users */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role'     => ['required', Rule::in(['admin', 'manager', 'referrer', 'affiliate'])],
            'is_active'=> 'boolean',
        ]);

        $user = User::create($validated);

        return response()->json(['success' => true, 'data' => $user], 201);
    }

    /** PUT /api/v1/users/{id} */
    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name'      => 'sometimes|string|max:100',
            'email'     => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($id)],
            'password'  => 'sometimes|string|min:8',
            'role'      => ['sometimes', Rule::in(['admin', 'manager', 'referrer', 'affiliate'])],
            'is_active' => 'sometimes|boolean',
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return response()->json(['success' => true, 'data' => $user]);
    }

    /** DELETE /api/v1/users/{id} */
    public function destroy(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        // Cannot delete yourself
        if (auth()->id() === $user->id) {
            return response()->json([
                'success'    => false,
                'error_code' => 'SELF_DELETE_FORBIDDEN',
                'message'    => 'You cannot delete your own account.',
            ], 422);
        }

        $user->delete(); // soft delete

        return response()->json(['success' => true, 'message' => 'User deleted.']);
    }
}
