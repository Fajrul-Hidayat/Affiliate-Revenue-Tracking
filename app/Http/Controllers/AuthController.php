<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * AuthController
 *
 * Handles login (Sanctum token issuance) and logout (token revocation).
 * Registration is handled by UserController (admin only).
 */
class AuthController extends Controller
{
    /**
     * POST /api/v1/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        if (!Auth::attempt($credentials)) {
            return response()->json([
                'success'    => false,
                'error_code' => 'INVALID_CREDENTIALS',
                'message'    => 'Email or password is incorrect.',
            ], 401);
        }

        /** @var User $user */
        $user = Auth::user();

        if (!$user->is_active) {
            Auth::logout();
            return response()->json([
                'success'    => false,
                'error_code' => 'ACCOUNT_INACTIVE',
                'message'    => 'Your account has been deactivated.',
            ], 403);
        }

        $token = $user->createToken('spa-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'data'    => [
                'access_token' => $token,
                'user'         => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                    'role'  => $user->role,
                ],
            ],
        ], 200);
    }

    /**
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Successfully logged out.',
        ], 200);
    }
}
