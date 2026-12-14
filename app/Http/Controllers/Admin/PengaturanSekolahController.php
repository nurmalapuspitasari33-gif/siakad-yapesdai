<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PengaturanSekolahController extends Controller
{
    public function index(): Response
    {
        $this->settings();

        return Inertia::render('Admin/PengaturanSekolah/Index');
    }

    public function update(Request $request): RedirectResponse
    {
        if ($request->hasFile('logo_cover_rapor') && ! Schema::hasColumn('pengaturan_sekolahs', 'logo_cover_rapor_path')) {
            return back()->with('error', 'Kolom logo cover rapor belum tersedia. Jalankan php artisan migrate, lalu unggah kembali.');
        }

        $settings = $this->settings();
        $validated = $request->validate([
            'nama_sekolah' => ['required', 'string', 'max:255'],
            'npsn' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:2000'],
            'tempat_rapor' => ['nullable', 'string', 'max:100'],
            'tanggal_rapor' => ['nullable', 'date'],
            'tanggal_diterima_default' => [
                'nullable',
                'date',
                Rule::requiredIf($request->boolean('terapkan_tanggal_diterima')),
            ],
            'tanggal_ttd_identitas' => ['nullable', 'date'],
            'terapkan_tanggal_diterima' => ['sometimes', 'boolean'],
            'target_tanggal_diterima' => [
                Rule::requiredIf($request->boolean('terapkan_tanggal_diterima')),
                Rule::in(['semua_aktif', '10', '11', '12']),
            ],
            'timpa_tanggal_diterima' => ['sometimes', 'boolean'],
            'status_rilis_rapor' => ['sometimes', 'required', Rule::in(['otomatis', 'buka', 'kunci'])],
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'kepala_sekolah' => ['nullable', 'string', 'max:255'],
            'niky_kepala_sekolah' => ['nullable', 'string', 'max:50'],
            'logo_cover_rapor' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tarif_spp_reguler' => ['required', 'numeric', 'gte:0', 'max:9999999999.99'],
            'tarif_praktikum' => ['required', 'numeric', 'gte:0', 'max:9999999999.99'],
            'nominal_daftar_ulang_reguler' => ['sometimes', 'required', 'numeric', 'gte:0', 'max:9999999999.99'],
            'nominal_daftar_ulang_pondok' => ['sometimes', 'required', 'numeric', 'gte:0', 'max:9999999999.99'],
        ], [
            'nama_sekolah.required' => 'Nama sekolah wajib diisi.',
            'email.email' => 'Format email sekolah tidak valid.',
            'status_rilis_rapor.in' => 'Pilihan kontrol rilis rapor tidak valid.',
            'logo_cover_rapor.image' => 'Logo cover rapor harus berupa gambar.',
            'logo_cover_rapor.mimes' => 'Logo cover rapor harus berformat PNG, JPG, JPEG, atau WEBP.',
            'logo_cover_rapor.max' => 'Ukuran logo cover rapor maksimal 2 MB.',
            'tarif_spp_reguler.required' => 'Tarif SPP Reguler wajib diisi.',
            'tarif_praktikum.required' => 'Tarif praktikum wajib diisi.',
        ]);

        $newCoverLogoPath = $request->file('logo_cover_rapor')?->store('logo-cover-rapor', 'public');

        if ($request->hasFile('logo_cover_rapor') && ! is_string($newCoverLogoPath)) {
            return back()->with('error', 'Logo cover rapor gagal disimpan. Silakan coba kembali.');
        }

        $oldCoverLogoPath = $settings->logo_cover_rapor_path;
        $updatedStudents = 0;

        try {
            DB::transaction(function () use ($request, $settings, $validated, $newCoverLogoPath, &$updatedStudents): void {
                $settings->update([
                    ...Arr::only($validated, [
                        'nama_sekolah',
                        'npsn',
                        'alamat',
                        'tempat_rapor',
                        'tanggal_rapor',
                        'tanggal_diterima_default',
                        'tanggal_ttd_identitas',
                        'status_rilis_rapor',
                        'telepon',
                        'email',
                        'kepala_sekolah',
                        'niky_kepala_sekolah',
                        'tarif_spp_reguler',
                        'tarif_praktikum',
                        'nominal_daftar_ulang_reguler',
                        'nominal_daftar_ulang_pondok',
                    ]),
                    ...(is_string($newCoverLogoPath) ? ['logo_cover_rapor_path' => $newCoverLogoPath] : []),
                ]);

                if (! $request->boolean('terapkan_tanggal_diterima')) {
                    return;
                }

                $students = Siswa::query()->where('status_siswa', 'aktif');
                $target = $validated['target_tanggal_diterima'] ?? 'semua_aktif';

                if ($target !== 'semua_aktif') {
                    $students->whereHas('kelas', fn (Builder $query): Builder => $query
                        ->where('tingkat', (int) $target));
                }

                if (! $request->boolean('timpa_tanggal_diterima')) {
                    $students->whereNull('tanggal_diterima');
                }

                $updatedStudents = $students->update([
                    'tanggal_diterima' => $validated['tanggal_diterima_default'],
                ]);
            });
        } catch (Throwable $exception) {
            if (is_string($newCoverLogoPath)) {
                $this->deleteStoredFile(
                    $newCoverLogoPath,
                    'Logo cover rapor baru gagal dibersihkan setelah penyimpanan pengaturan gagal.',
                );
            }

            throw $exception;
        }

        if (is_string($newCoverLogoPath) && is_string($oldCoverLogoPath)) {
            $this->deleteStoredFile(
                $oldCoverLogoPath,
                'Logo cover rapor lama gagal dihapus setelah penggantian.',
            );
        }

        $message = 'Identitas sekolah berhasil diperbarui.';

        if (is_string($newCoverLogoPath)) {
            $message .= ' Logo cover rapor berhasil diperbarui.';
        }

        if ($request->boolean('terapkan_tanggal_diterima')) {
            $message .= " Tanggal diterapkan pada {$updatedStudents} siswa.";
        }

        return to_route('admin.pengaturan.index')->with('success', $message);
    }

    private function settings(): PengaturanSekolah
    {
        return PengaturanSekolah::query()->firstOrCreate(
            ['id' => 1],
            [
                'nama_sekolah' => "SMK Al Mu'allim Kesugihan",
                'tempat_rapor' => 'Kesugihan',
            ],
        );
    }

    private function deleteStoredFile(string $path, string $message): void
    {
        if (Storage::disk('public')->exists($path) && ! Storage::disk('public')->delete($path)) {
            Log::warning($message, ['path' => $path]);
        }
    }
}
