<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Support\StudentIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class WaliKelasSiswaController extends Controller
{
    public function update(Request $request, Kelas $kelas, Siswa $siswa): RedirectResponse
    {
        $guru = $request->user()->guru;
        abort_unless(
            $guru
            && $guru->kelasWalianAktif()->contains('id', $kelas->id)
            && (int) $siswa->kelas_id === (int) $kelas->id
            && $siswa->status_siswa === 'aktif',
            404,
        );

        $request->merge([
            'nisn' => blank($request->input('nisn')) ? null : $request->input('nisn'),
            'nis' => blank($request->input('nis')) ? null : $request->input('nis'),
        ]);

        $validated = $request->validate([
            'nik' => [
                'nullable',
                'string',
                'digits:16',
                Rule::unique('users', 'nik')->ignore($siswa->user),
            ],
            'nisn' => ['nullable', 'string', 'max:255', Rule::unique('siswas', 'nisn')->ignore($siswa->id)],
            'nis' => ['nullable', 'string', 'max:255', Rule::unique('siswas', 'nis')->ignore($siswa->id)],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($siswa->user),
            ],
            'no_wa_wali' => ['nullable', 'string', 'max:30'],
            ...StudentIdentity::rules($siswa),
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari 16 digit.',
            'nik.unique' => 'NIK sudah digunakan.',
            'nisn.unique' => 'NISN sudah digunakan.',
            'nis.unique' => 'NIS sudah digunakan.',
            'email.unique' => 'Email sudah digunakan.',
        ]);

        $newPhotoPath = $request->file('foto_siswa')?->store('foto-siswa', 'public');
        if ($request->hasFile('foto_siswa') && ! is_string($newPhotoPath)) {
            return back()->with('error', 'Pas foto gagal disimpan. Silakan coba kembali.');
        }

        $oldPhotoPath = $siswa->foto_siswa_path;

        DB::transaction(function () use ($siswa, $validated, $newPhotoPath): void {
            $userData = [
                'name' => $validated['nama_lengkap'],
                'nik' => $validated['nik'] ?? null,
                'email' => $validated['email'] ?? null,
            ];

            if (($siswa->user->email ?? null) !== ($validated['email'] ?? null)) {
                $userData['email_verified_at'] = null;
            }

            $siswa->user->forceFill($userData)->save();
            $siswa->update([
                'nis' => $validated['nis'] ?? null,
                'nisn' => $validated['nisn'] ?? null,
                'nama_lengkap' => $validated['nama_lengkap'],
                'no_wa_wali' => $validated['no_wa_wali'] ?? null,
                ...StudentIdentity::attributes($validated),
                ...(is_string($newPhotoPath) ? ['foto_siswa_path' => $newPhotoPath] : []),
            ]);
        });

        if ($oldPhotoPath && is_string($newPhotoPath) && ! Storage::disk('public')->delete($oldPhotoPath)) {
            Log::warning('Pas foto lama wali kelas gagal dihapus setelah penggantian.', [
                'kelas_id' => $kelas->id,
                'siswa_id' => $siswa->id,
            ]);
        }

        return back()->with('success', 'Data siswa berhasil diperbarui.');
    }
}
