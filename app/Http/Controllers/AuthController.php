<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        // A fresh session on every login prevents stale guard/session state after logout
        // or when a different account is used in the same browser.
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $identifier = trim($validated['identifier']);
        $user = User::query()
            ->where('email', $identifier)
            ->orWhere('student_number', $identifier)
            ->orWhere('employee_number', $identifier)
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password) || !$user->is_active) {
            throw ValidationException::withMessages([
                'identifier' => ['Email/NIM/NIP atau password tidak sesuai, atau akun tidak aktif.'],
            ]);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'role' => $user->role,
            'csrf_token' => csrf_token(),
        ]);
    }

    public function session(Request $request)
    {
        $user = $request->user();
        if (!$user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return response()->json(['message' => 'Akun ini sudah dinonaktifkan.'], 401);
        }

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'role' => $user->role,
            'csrf_token' => csrf_token(),
        ]);
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logout berhasil.']);
    }
}
