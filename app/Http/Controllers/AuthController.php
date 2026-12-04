<?php

namespace App\Http\Controllers;

use App\Models\UserAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (session()->has('user_id')) {
            return redirect()->route('monitoring');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        // 1. Cari user di tabel USER_ACCESS
        $user = UserAccess::where('USERNAME', $request->username)->first();

        if (!$user) {
            return back()->withErrors([
                'username' => 'Username atau password salah.',
            ])->withInput();
        }

        // 2. Validasi password (mendukung Bcrypt & auto-upgrade dari plain text)
        $isValid = false;
        $storedPassword = (string) $user->USER_PASSWORD;

        if (str_starts_with($storedPassword, '$2y$') || str_starts_with($storedPassword, '$2a$') || str_starts_with($storedPassword, '$2b$')) {
            $isValid = Hash::check($request->password, $storedPassword);
        } elseif (hash_equals($storedPassword, $request->password)) {
            // Cocok sebagai plain text -> otomatis enkripsi ke Bcrypt di Supabase
            $user->USER_PASSWORD = Hash::make($request->password);
            $user->save();
            $isValid = true;
        }

        if (!$isValid) {
            return back()->withErrors([
                'username' => 'Username atau password salah.',
            ])->withInput();
        }

        // 3. Pertahankan session dengan menyimpan data user
        $request->session()->regenerate();
        session([
            'user_id'   => $user->USER_ID,
            'username'  => $user->USERNAME,
            'user_role' => $user->USER_ROLE,
        ]);

        return redirect()->route('monitoring');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}