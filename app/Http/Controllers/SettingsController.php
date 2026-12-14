<?php

namespace App\Http\Controllers;

use App\Models\UserAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SettingsController extends Controller
{
    public function index()
    {
        $admins = strtolower(session('user_role', '')) === 'admin'
            ? UserAccess::orderBy('USERNAME')->get()
            : collect();

        return view('tasks.settings', compact('admins'));
    }

    public function addAdmin(Request $request)
    {
        // Cek role di backend
        if (strtolower($request->session()->get('user_role', '')) !== 'admin') {
            return back()->with('error', 'Akses ditolak. Hanya role Admin yang dapat menambahkan akun baru.');
        }

        $validated = $request->validate([
            'username'  => ['required', 'string', 'max:100', 'unique:USER_ACCESS,USERNAME'],
            'password'  => ['required', 'string', 'min:6', 'max:100'],
            'user_role' => ['required', 'string', 'in:Admin,Operator,Teknisi'],
        ], [
            'username.required'  => 'Username wajib diisi.',
            'username.unique'    => 'Username sudah digunakan oleh akun lain.',
            'password.required'  => 'Password wajib diisi.',
            'password.min'       => 'Password minimal 6 karakter.',
            'user_role.required' => 'Role akses wajib dipilih.',
            'user_role.in'       => 'Role akses tidak valid.',
        ]);

        $newUserId = (string) Str::uuid();
        $username  = trim($validated['username']);
        $userRole  = trim($validated['user_role']);

        // Menggunakan DB::table agar aman dari MassAssignmentException pada model
        DB::table('USER_ACCESS')->insert([
            'USER_ID'       => $newUserId,
            'USERNAME'      => $username,
            'USER_PASSWORD' => Hash::make($validated['password']),
            'USER_ROLE'     => $userRole,
        ]);

        // Catat aktivitas penambahan admin ke AUDIT_TRAIL_DELUVION
        try {
            $currentAdmin = $request->session()->get('username', 'Admin');
            DB::table('AUDIT_TRAIL_DELUVION')->insert([
                'lastUpdated'     => now('Asia/Jakarta')->toDateTimeString(),
                'affected_column' => 'USER_ACCESS',
                'affected_field'  => 'INSERT',
                'editedBy'        => $request->session()->get('user_id') ?: null,
                'notes'           => "Admin ({$currentAdmin}) menambahkan akun baru: {$username} ({$userRole})",
            ]);
        } catch (\Throwable $e) {
            // Abaikan error log sekunder agar pendaftaran admin tetap sukses
        }

        return back()
            ->with('success', "Admin '{$username}' ({$userRole}) berhasil ditambahkan ke Supabase.")
            ->with('active_tab', 'manajemen');
    }
}