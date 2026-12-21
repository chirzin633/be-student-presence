<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\LoginActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            $this->logLoginActivity(null, $request->email, 'login', false, $request);
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        if (!$user->is_active) {
            $this->logLoginActivity($user, $request->email, 'login', false, $request);
            throw ValidationException::withMessages([
                'email' => ['Akun Anda tidak aktif. Hubungi administrator.'],
            ]);
        }

        $user->tokens()->delete();

        // Buat token baru dengan abilities sesuai role
        $abilities = $user->isAdmin() ? ['*'] : ['dashboard:read', 'attendance:manage'];
        $token = $user->createToken('auth-token', $abilities);

        $this->logLoginActivity($user, $request->email, 'login', true, $request);

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $token->plainTextToken,
            'user' => new UserResource($user),
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        $user->currentAccessToken()?->delete();

        $this->logLoginActivity($user, $user->email, 'logout', true, $request);

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }

    public function profile(Request $request)
    {
        return response()->json([
            'data' => new UserResource($request->user()),
        ]);
    }

    private function logLoginActivity(?User $user, $email, $type, $success, Request $request)
    {
        LoginActivityLog::create([
            'user_id' => $user?->id,
            'email' => $email,
            'activity_type' => $type,
            'is_successful' => $success,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'logged_at' => now(),
        ]);
    }
}