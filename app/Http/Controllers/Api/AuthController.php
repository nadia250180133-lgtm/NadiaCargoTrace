<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Endpoint Register Customer Baru via REST API (Slide 12).
     * POST /api/register
     */
    public function register(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
                'phone' => ['nullable', 'string', 'max:20'],
            ]);

            // Default role pendaftar API adalah CUSTOMER (Slide 5)
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => User::ROLE_CUSTOMER,
                'phone' => $validated['phone'] ?? null,
            ]);

            // Terbitkan Sanctum Bearer Token
            $token = $user->createToken('cargotrace_api_token')->plainTextToken;

            // Audit Log
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'API_REGISTER',
                'entity_type' => 'User',
                'entity_id' => $user->id,
                'description' => "New customer registered via REST API: {$user->email}",
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Registrasi akun customer berhasil.',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role,
                        'phone' => $user->phone,
                    ],
                    'token_type' => 'Bearer',
                    'access_token' => $token,
                ]
            ], 201); // 201 Created
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $e->errors(),
            ], 422); // 422 Unprocessable Entity
        }
    }

    /**
     * Endpoint Login & Penerbitan Token Sanctum (Slide 12).
     * POST /api/login
     */
    public function login(Request $request): JsonResponse
    {
        try {
            $credentials = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ]);

            if (!Auth::attempt($credentials)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kredensial yang diberikan salah (Email atau Password tidak cocok).',
                ], 401); // 401 Unauthorized
            }

            /** @var \App\Models\User $user */
            $user = Auth::user();

            // Terbitkan Bearer Token Sanctum
            $token = $user->createToken('cargotrace_api_token')->plainTextToken;

            // Audit Log
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'API_LOGIN',
                'entity_type' => 'User',
                'entity_id' => $user->id,
                'description' => "User {$user->email} ({$user->role}) logged in via REST API.",
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Login berhasil.',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role,
                    ],
                    'token_type' => 'Bearer',
                    'access_token' => $token,
                ]
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * Endpoint Mengambil Data Profil User yang Sedang Login.
     * GET /api/user
     */
    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Data profil user berhasil diambil.',
            'data' => $request->user(),
        ], 200);
    }

    /**
     * Endpoint Logout / Pencabutan Token Sanctum (Slide 12).
     * POST /api/logout
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        // Type-hinting agar VS Code mengenali model PersonalAccessToken dengan sempurna
        /** @var \Laravel\Sanctum\PersonalAccessToken|null $token */
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        // Audit Log
        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'API_LOGOUT',
            'entity_type' => 'User',
            'entity_id' => $user->id,
            'description' => "User {$user->email} revoked API token (Logged out).",
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Token API berhasil dicabut. Anda telah berhasil logout.',
        ], 200);
    }
}