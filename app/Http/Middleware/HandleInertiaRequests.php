<?php

namespace App\Http\Middleware;

use App\Models\PengaturanSekolah;
use App\Models\PenugasanGuruBk;
use App\Models\PenugasanGuruPesantren;
use App\Models\PenugasanPembinaEkstra;
use App\Models\TahunAjaran;
use App\Support\GuruInputNilaiDeadline;
use App\Support\GuruPiketAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function __construct(
        private GuruInputNilaiDeadline $guruInputNilaiDeadline,
        private GuruPiketAccess $guruPiketAccess,
    ) {}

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
        $deadlinePage = in_array($request->route()?->getName(), [
            'guru.dashboard',
            'guru.nilai.index',
            'guru.nilai-pesantren.index',
            'guru.nilai-pkl.index',
        ], true);

        return [
            ...parent::share($request),
            'guruInputNilaiDeadline' => fn (): ?array => $deadlinePage && $request->user()?->role === 'guru'
                ? $this->guruInputNilaiDeadline->forUser($request->user())
                : null,
            'auth' => [
                'user' => fn () => $request->user()
                    ? [
                        ...$request->user()->toArray(),
                        'must_change_password' => $request->user()->must_change_password,
                    ]
                    : null,
            ],
            'roleCapabilities' => function () use ($request): array {
                $user = $request->user();

                if (! $user) {
                    return [
                        'role_labels' => [],
                        'guru_bk' => false,
                        'pembina_ekstra' => false,
                        'has_nilai_pesantren' => false,
                        'is_kaprog_pkl' => false,
                        'is_wali_kelas' => false,
                        'has_rapor_pkl' => false,
                        'wali_kelas_name' => '',
                        'is_admin' => false,
                        'is_waka_kesiswaan' => false,
                        'is_kepala_sekolah' => false,
                        'is_guru_piket_today' => false,
                        'has_guru_piket_schedule' => false,
                        'can_access_guru_piket' => false,
                        'can_view_rekap_kehadiran' => false,
                        'is_waka_kurikulum' => false,
                        'is_asisten_waka_kurikulum' => false,
                        'can_manage_kurikulum' => false,
                    ];
                }

                $activeYear = TahunAjaran::query()
                    ->where('is_aktif', true)
                    ->first(['id', 'nama_tahun', 'semester']);
                $activeYearId = $activeYear?->id;
                $guru = $user->guru;
                $waliClasses = $activeYear && $guru
                    ? $guru->kelasWalian()
                        ->whereIn('tahun_ajaran_id', $activeYear->kelasTahunAjaranIds())
                        ->orderBy('nama_kelas')
                        ->get(['id', 'nama_kelas', 'tingkat'])
                    : collect();
                $isGuru = $user->role === 'guru' || $guru !== null;
                $hasNilaiPesantren = (bool) $user->is_kaprog_kepesantrenan
                    || ($activeYear !== null && PenugasanGuruPesantren::query()
                        ->where('user_id', $user->id)
                        ->where('tahun_ajaran_id', $activeYear->id)
                        ->where('semester', $activeYear->semester)
                        ->exists());
                $isKaprogPkl = $user->penugasanKaprogKonsentrasis()->exists();
                $hasGuruBk = $activeYearId !== null && PenugasanGuruBk::query()
                    ->where('user_id', $user->id)
                    ->where('tahun_ajaran_id', $activeYearId)
                    ->exists();
                $isPembinaEkstra = $activeYearId !== null && PenugasanPembinaEkstra::query()
                    ->where('user_id', $user->id)
                    ->where('tahun_ajaran_id', $activeYearId)
                    ->exists();
                $isWaliKelas = $waliClasses->isNotEmpty();
                $isWakaKesiswaan = $user->isWakaKesiswaan();
                $isKepalaSekolah = $user->isKepalaSekolah();
                $isGuruPiketToday = $this->guruPiketAccess->isScheduledToday($user);
                $hasGuruPiketSchedule = $this->guruPiketAccess->hasScheduleInActiveTerm($user);
                $isWakaKurikulum = $user->isWakaKurikulum();
                $isAsistenWakaKurikulum = $user->isAsistenKurikulum();
                $isAdmin = $user->role === 'admin';
                $canAccessGuruPiket = $isAdmin || $hasGuruPiketSchedule;
                $canViewRekapKehadiran = $isAdmin
                    || $isWakaKesiswaan
                    || $isKepalaSekolah
                    || $isGuruPiketToday;
                $roleLabels = array_values(array_filter([
                    $isAdmin ? 'Admin' : null,
                    $isGuru ? 'Guru' : null,
                    $isWaliKelas ? 'Wali Kelas' : null,
                    $isKaprogPkl ? 'Kepala Konsentrasi Keahlian' : null,
                    $hasNilaiPesantren ? 'Kepesantrenan' : null,
                    $hasGuruBk ? 'Guru BK' : null,
                    $isPembinaEkstra ? 'Pembina Ekstrakurikuler' : null,
                    $isWakaKesiswaan ? 'Waka Kesiswaan' : null,
                    $isKepalaSekolah ? 'Kepala Sekolah' : null,
                    $isWakaKurikulum ? 'Waka Kurikulum' : null,
                    $isAsistenWakaKurikulum ? 'Asisten Waka Kurikulum' : null,
                ]));

                return [
                    'role_labels' => $roleLabels,
                    'guru_bk' => $hasGuruBk,
                    'pembina_ekstra' => $isPembinaEkstra,
                    'has_nilai_pesantren' => $hasNilaiPesantren,
                    'is_kaprog_pkl' => $isKaprogPkl,
                    'is_wali_kelas' => $isWaliKelas,
                    'has_rapor_pkl' => $activeYear?->semester === 'ganjil'
                        && $waliClasses->contains(fn ($kelas): bool => (int) $kelas->tingkat === 12),
                    'wali_kelas_name' => $waliClasses->pluck('nama_kelas')->implode(', '),
                    'is_admin' => $isAdmin,
                    'is_waka_kesiswaan' => $isWakaKesiswaan,
                    'is_kepala_sekolah' => $isKepalaSekolah,
                    'is_guru_piket_today' => $isGuruPiketToday,
                    'has_guru_piket_schedule' => $hasGuruPiketSchedule,
                    'can_access_guru_piket' => $canAccessGuruPiket,
                    'can_view_rekap_kehadiran' => $canViewRekapKehadiran,
                    'is_waka_kurikulum' => $isWakaKurikulum,
                    'is_asisten_waka_kurikulum' => $isAsistenWakaKurikulum,
                    'can_manage_kurikulum' => $isAdmin || $isWakaKurikulum || $isAsistenWakaKurikulum,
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
                'deleted_count' => fn () => $request->session()->get('deleted_count'),
                'importSummary' => fn () => $request->session()->get('importSummary'),
                'temporaryPassword' => fn () => $request->session()->pull('temporary_password'),
                'temporaryPasswordStudent' => fn () => $request->session()->pull('temporary_password_student'),
                'temporaryPasswordTeacher' => fn () => $request->session()->pull('temporary_password_teacher'),
                'temporaryPasswordTeacherGuru' => fn () => $request->session()->pull('temporary_password_teacher_guru'),
                'temporaryCredentials' => fn () => $request->session()->pull('temporary_credentials'),
                'passwordChanged' => fn () => $request->session()->pull('password_changed'),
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
                    'logo_cover_rapor_url' => $settings->logo_cover_rapor_path
                        ? Storage::disk('public')->url($settings->logo_cover_rapor_path)
                        : null,
                    'tarif_spp_reguler' => $settings->tarif_spp_reguler,
                    'tarif_praktikum' => $settings->tarif_praktikum,
                    'nominal_daftar_ulang_reguler' => $settings->nominal_daftar_ulang_reguler,
                    'nominal_daftar_ulang_pondok' => $settings->nominal_daftar_ulang_pondok,
                ];
            },
        ];
    }
}
