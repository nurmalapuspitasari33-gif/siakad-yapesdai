<?php

namespace App\Http\Middleware;

use App\Models\PengaturanSekolah;
use App\Models\PenugasanGuruBk;
use App\Models\PenugasanGuruPesantren;
use App\Models\PenugasanPembinaEkstra;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            'roleCapabilities' => function () use ($request): array {
                $user = $request->user();

                if (! $user || $user->role !== 'guru') {
                    return [
                        'guru_bk' => false,
                        'pembina_ekstra' => false,
                        'has_nilai_pesantren' => false,
                        'is_kaprog_pkl' => false,
                        'is_wali_kelas' => false,
                        'has_rapor_pkl' => false,
                        'wali_kelas_name' => '',
                    ];
                }

                $activeYear = TahunAjaran::query()
                    ->where('is_aktif', true)
                    ->first(['id', 'semester']);
                $activeYearId = $activeYear?->id;
                $guru = $user->guru;
                $waliClasses = $activeYear && $guru
                    ? $guru->kelasWalian()
                        ->where('tahun_ajaran_id', $activeYearId)
                        ->orderBy('nama_kelas')
                        ->get(['id', 'nama_kelas', 'tingkat'])
                    : collect();

                return [
                    'guru_bk' => $activeYearId !== null && PenugasanGuruBk::query()
                        ->where('user_id', $user->id)
                        ->where('tahun_ajaran_id', $activeYearId)
                        ->exists(),
                    'pembina_ekstra' => $activeYearId !== null && PenugasanPembinaEkstra::query()
                        ->where('user_id', $user->id)
                        ->where('tahun_ajaran_id', $activeYearId)
                        ->exists(),
                    'has_nilai_pesantren' => $activeYear !== null && PenugasanGuruPesantren::query()
                        ->where('user_id', $user->id)
                        ->where('tahun_ajaran_id', $activeYear->id)
                        ->where('semester', $activeYear->semester)
                        ->exists(),
                    'is_kaprog_pkl' => $user->penugasanKaprogKonsentrasis()->exists(),
                    'is_wali_kelas' => $waliClasses->isNotEmpty(),
                    'has_rapor_pkl' => $activeYear?->semester === 'ganjil'
                        && $waliClasses->contains(fn ($kelas): bool => (int) $kelas->tingkat === 12),
                    'wali_kelas_name' => $waliClasses->pluck('nama_kelas')->implode(', '),
                ];
            },
            'activeTahunAjaran' => function (): ?array {
                $tahunAjaran = TahunAjaran::query()
                    ->where('is_aktif', true)
                    ->first(['nama_tahun', 'semester']);

                if (! $tahunAjaran) {
                    return null;
                }

                return [
                    'tahun' => $tahunAjaran->nama_tahun,
                    'nama_tahun' => $tahunAjaran->nama_tahun,
                    'semester' => $tahunAjaran->semester,
                    'label' => $tahunAjaran->nama_tahun.' • '.ucfirst($tahunAjaran->semester),
                ];
            },
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'temporaryPassword' => fn () => $request->session()->pull('temporary_password'),
                'temporaryPasswordStudent' => fn () => $request->session()->pull('temporary_password_student'),
            ],
            'assetUrls' => [
                'logoSekolah' => asset('logo.png'),
                'logoYapesdai' => asset('yapesdai.png'),
            ],
            'pengaturanSekolah' => function (): ?array {
                $settings = PengaturanSekolah::query()->find(1);

                if (! $settings) {
                    return null;
                }

                return [
                    'nama_sekolah' => $settings->nama_sekolah,
                    'npsn' => $settings->npsn,
                    'alamat' => $settings->alamat,
                    'tempat_rapor' => $settings->tempat_rapor,
                    'tanggal_rapor' => $settings->tanggal_rapor?->toDateString(),
                    'tanggal_diterima_default' => $settings->tanggal_diterima_default?->toDateString(),
                    'tanggal_ttd_identitas' => $settings->tanggal_ttd_identitas?->toDateString(),
                    'status_rilis_rapor' => $settings->status_rilis_rapor,
                    'telepon' => $settings->telepon,
                    'email' => $settings->email,
                    'kepala_sekolah' => $settings->kepala_sekolah,
                    'niky_kepala_sekolah' => $settings->niky_kepala_sekolah,
                    'tarif_spp_reguler' => $settings->tarif_spp_reguler,
                    'tarif_praktikum' => $settings->tarif_praktikum,
                    'nominal_daftar_ulang_reguler' => $settings->nominal_daftar_ulang_reguler,
                    'nominal_daftar_ulang_pondok' => $settings->nominal_daftar_ulang_pondok,
                ];
            },
        ];
    }
}
