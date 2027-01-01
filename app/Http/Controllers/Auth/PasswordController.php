<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $mustChangePassword = $user->must_change_password;
        $validated = $request->validate([
            'current_password' => $mustChangePassword
                ? []
                : ['required', 'current_password'],
            'password' => [
                'required',
                $mustChangePassword ? Password::min(8) : Password::defaults(),
                'confirmed',
            ],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi baru minimal :min karakter.',
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ])->save();

        if ($mustChangePassword) {
            $dashboardRoute = match ($user->role) {
                'admin' => 'admin.dashboard',
                'guru' => 'guru.dashboard',
                'siswa' => 'siswa.dashboard',
                'waka_kesiswaan' => 'rekap-kehadiran.index',
                'kepala_sekolah' => 'rekap-kehadiran.index',
                default => 'dashboard',
            };

            return to_route($dashboardRoute)->with('password_changed', true);
        }

        return back();
    }
}
