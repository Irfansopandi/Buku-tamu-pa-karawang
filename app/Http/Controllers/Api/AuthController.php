<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\Admin;
use App\Models\Officer;

class AuthController extends Controller
{
    /**
     * Unified Login: Automatically detects whether the user is an Admin or an Officer.
     * Enforces active account checks and role-specific Sanctum tokens.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $email = trim($request->email);

        $admin = Admin::whereRaw('LOWER(email) = ?', [strtolower($email)])->first();
        $officer = Officer::whereRaw('LOWER(email) = ?', [strtolower($email)])->first();

        // 1. If admin exists and credentials match
        if ($admin && Hash::check($request->password, $admin->password)) {
            if (!$admin->is_active) {
                return response()->json(['message' => 'Akun admin Anda telah dinonaktifkan. Silakan hubungi pengelola.'], 403);
            }

            $token = $admin->createToken('admin-token')->plainTextToken;

            return response()->json([
                'role' => 'admin',
                'token' => $token,
                'user' => $admin,
            ]);
        }

        // 2. If officer exists and credentials match
        if ($officer && Hash::check($request->password, $officer->password)) {
            if (!$officer->is_active) {
                return response()->json(['message' => 'Akun petugas Anda telah dinonaktifkan. Silakan hubungi pengelola.'], 403);
            }

            $token = $officer->createToken('officer-token')->plainTextToken;

            return response()->json([
                'role' => 'officer',
                'token' => $token,
                'user' => $officer,
            ]);
        }

        // 3. If account exists in either table but password check failed
        if ($admin || $officer) {
            return response()->json(['message' => 'Kata sandi yang Anda masukkan salah.'], 401);
        }

        // 4. Email is not registered at all
        return response()->json(['message' => 'Alamat email tidak terdaftar dalam sistem.'], 401);
    }

    public function loginAdmin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $admin = Admin::whereRaw('LOWER(email) = ?', [strtolower(trim($request->email))])->first();

        if (!$admin) {
            return response()->json(['message' => 'Alamat email tidak ditemukan.'], 401);
        }

        if (!Hash::check($request->password, $admin->password)) {
            return response()->json(['message' => 'Kata sandi yang Anda masukkan salah.'], 401);
        }

        if (!$admin->is_active) {
            return response()->json(['message' => 'Akun admin Anda telah dinonaktifkan.'], 403);
        }

        $token = $admin->createToken('admin-token')->plainTextToken;

        return response()->json(['token' => $token, 'user' => $admin, 'role' => 'admin']);
    }

    public function loginOfficer(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $officer = Officer::whereRaw('LOWER(email) = ?', [strtolower(trim($request->email))])->first();

        if (!$officer) {
            return response()->json(['message' => 'Alamat email tidak ditemukan.'], 401);
        }

        if (!Hash::check($request->password, $officer->password)) {
            return response()->json(['message' => 'Kata sandi yang Anda masukkan salah.'], 401);
        }

        if (!$officer->is_active) {
            return response()->json(['message' => 'Akun petugas Anda telah dinonaktifkan.'], 403);
        }

        $token = $officer->createToken('officer-token')->plainTextToken;

        return response()->json(['token' => $token, 'user' => $officer, 'role' => 'officer']);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user && method_exists($user, 'currentAccessToken') && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }
        return response()->json(['message' => 'Logged out successfully.']);
    }
}
