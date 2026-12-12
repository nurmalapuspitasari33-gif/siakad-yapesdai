<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\NilaiPkl;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Support\PklLearningObjectives;
use App\Support\StudentReportData;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RaporPklController extends Controller
{
    private const MAX_WALI_CLASS_NOTE_LENGTH = 180;

    private const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function index(Request $request): Response
    {
        return $this->renderIndex($request);
    }

    public function adminIndex(Request $request): Response
    {
        return $this->renderIndex($request, true);
    }

    private function renderIndex(Request $request, bool $isAdmin = false): Response
    {
        $guru = $request->user()->guru;
        abort_unless($isAdmin || $guru, 403);
        $activeYear = TahunAjaran::query()->where('is_aktif', true)->first();
        $classes = $activeYear?->semester === 'ganjil'
            ? ($isAdmin
                ? Kelas::query()
                    ->where('tahun_ajaran_id', $activeYear->id)
                    ->where('tingkat', 12)
                    ->with([
                        'waliKelas:id,nama_lengkap,nip',
                        'konsentrasiKeahlian:id,nama_konsentrasi,tujuan_pembelajaran_pkl',
                    ])
                    ->orderBy('nama_kelas')
                    ->get([
                        'id',
                        'nama_kelas',
                        'tingkat',
                        'tahun_ajaran_id',
                        'wali_kelas_id',
                        'konsentrasi_keahlian_id',
                    ])
                : $guru->kelasWalian()
                    ->where('tahun_ajaran_id', $activeYear->id)
                    ->where('tingkat', 12)
                    ->with('konsentrasiKeahlian:id,nama_konsentrasi,tujuan_pembelajaran_pkl')
                    ->orderBy('nama_kelas')
                    ->get(['id', 'nama_kelas', 'tingkat', 'tahun_ajaran_id', 'konsentrasi_keahlian_id']))
            : collect();
        $filters = $request->validate([
            'kelas_id' => ['nullable', 'integer', Rule::exists('kelas', 'id')],
        ]);
        $selectedClassId = (int) ($filters['kelas_id'] ?? $classes->first()?->id ?? 0);

        if ($selectedClassId > 0 && ! $classes->contains('id', $selectedClassId)) {
            abort(404);
        }

        $selectedClass = $classes->firstWhere('id', $selectedClassId);
        $students = $selectedClass
            ? Siswa::query()
                ->where('kelas_id', $selectedClass->id)
                ->where('status_siswa', 'aktif')
                ->with([
                    'nilaiPkls' => fn ($query) => $query
                        ->where('kelas_id', $selectedClass->id)
                        ->where('tahun_ajaran_id', $activeYear->id)
                        ->where('semester', 'ganjil'),
                ])
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap', 'nisn'])
                ->map(function (Siswa $student) use ($selectedClass): array {
                    $record = $student->nilaiPkls->first();
                    $objectives = PklLearningObjectives::normalize(
                        $record?->tujuan_pembelajaran_pkl
                            ?? $selectedClass->konsentrasiKeahlian?->tujuan_pembelajaran_pkl,
                    );
                    $scores = $record?->skor_tujuan_pembelajaran ?? [];
                    $isScoreComplete = $objectives !== [];

                    foreach (array_keys($objectives) as $index) {
                        $score = $scores[$index] ?? $record?->{'tp'.($index + 1).'_skor'};

                        if ($score === null || $score === '') {
                            $isScoreComplete = false;
                            break;
                        }
                    }

                    return [
                        'id' => $student->id,
                        'nama_lengkap' => $student->nama_lengkap,
                        'nisn' => $student->nisn,
                        'status_nilai_lengkap' => $isScoreComplete,
                        'nilai_pkl' => $record?->only([
                            'tempat_pkl',
                            'tanggal_mulai',
                            'tanggal_selesai',
                            'nama_pembimbing',
                            'nama_instruktur',
                            'tujuan_pembelajaran_pkl',
                            'skor_tujuan_pembelajaran',
                            'tp1_skor',
                            'tp1_deskripsi',
                            'tp2_skor',
                            'tp2_deskripsi',
                            'tp3_skor',
                            'tp3_deskripsi',
                            'tp4_skor',
                            'tp4_deskripsi',
                            'catatan_pkl',
                            'sakit',
                            'izin',
                            'tanpa_keterangan',
                            'catatan_wali_kelas',
                        ]) ?? [],
                    ];
                })
            : collect();
        $objectives = PklLearningObjectives::normalize(
            $students->first()['nilai_pkl']['tujuan_pembelajaran_pkl']
                ?? $selectedClass?->konsentrasiKeahlian?->tujuan_pembelajaran_pkl,
        );

        return Inertia::render('Guru/RaporPkl/Index', [
            'kelasOptions' => $classes->map(fn (Kelas $class): array => [
                'id' => $class->id,
                'nama_kelas' => $class->nama_kelas,
                'nama_konsentrasi' => $class->konsentrasiKeahlian?->nama_konsentrasi,
            ]),
            'selectedKelasId' => (string) ($selectedClass?->id ?? ''),
            'kelas' => $selectedClass ? [
                'id' => $selectedClass->id,
                'nama_kelas' => $selectedClass->nama_kelas,
            ] : null,
            'siswas' => $students,
            'tujuanPembelajaran' => $objectives,
            'tahunAjaran' => $activeYear ? [
                'nama_tahun' => $activeYear->nama_tahun,
                'semester' => $activeYear->semester,
            ] : null,
            'namaWaliKelas' => $selectedClass?->waliKelas?->nama_lengkap ?? $guru?->nama_lengkap,
            'canEdit' => ! $isAdmin,
            'isAdmin' => $isAdmin,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $guru = $request->user()->guru;
        abort_unless($guru, 403);
        $activeYear = $this->activeGanjilYear();
        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'catatan' => ['required', 'array', 'min:1'],
            'catatan.*.siswa_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('siswas', 'id')
                    ->where('kelas_id', $request->input('kelas_id'))
                    ->where('status_siswa', 'aktif'),
            ],
            'catatan.*.catatan_wali_kelas' => [
                'nullable',
                'string',
                'max:'.self::MAX_WALI_CLASS_NOTE_LENGTH,
            ],
        ], [
            'catatan.*.catatan_wali_kelas.max' => 'Catatan wali kelas tidak boleh lebih dari '
                .self::MAX_WALI_CLASS_NOTE_LENGTH.' karakter.',
        ]);
        $class = $this->authorizedClass($guru->user, (int) $validated['kelas_id'], $activeYear);
        $now = now();
        $rows = collect($validated['catatan'])
            ->map(fn (array $item): array => [
                'siswa_id' => $item['siswa_id'],
                'kelas_id' => $class->id,
                'tahun_ajaran_id' => $activeYear->id,
                'semester' => 'ganjil',
                'catatan_wali_kelas' => $item['catatan_wali_kelas'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        DB::transaction(function () use ($rows): void {
            NilaiPkl::query()->upsert(
                $rows,
                ['siswa_id', 'kelas_id', 'tahun_ajaran_id', 'semester'],
                ['catatan_wali_kelas', 'updated_at'],
            );
        });

        return to_route('walikelas.rapor-pkl.index', ['kelas_id' => $class->id])
            ->with('success', 'Catatan wali kelas rapor PKL berhasil disimpan.');
    }

    public function printClass(Request $request, Kelas $kelas): Response
    {
        $this->assertWaliClass($request->user(), $kelas);

        return $this->printReports($kelas);
    }

    public function printStudent(Request $request, Kelas $kelas, Siswa $siswa): Response
    {
        $this->assertWaliClass($request->user(), $kelas);
        abort_unless($siswa->kelas_id === $kelas->id && $siswa->status_siswa === 'aktif', 404);

        return $this->printReports($kelas, $siswa);
    }

    public function adminPrintClass(Request $request, Kelas $kelas): Response
    {
        $this->assertAdminClass($request->user(), $kelas);

        return $this->printReports($kelas);
    }

    public function adminPrintStudent(Request $request, Kelas $kelas, Siswa $siswa): Response
    {
        $this->assertAdminClass($request->user(), $kelas);
        abort_unless($siswa->kelas_id === $kelas->id && $siswa->status_siswa === 'aktif', 404);

        return $this->printReports($kelas, $siswa);
    }

    private function activeGanjilYear(): TahunAjaran
    {
        $activeYear = TahunAjaran::query()->where('is_aktif', true)->first();
        abort_unless($activeYear && $activeYear->semester === 'ganjil', 404);

        return $activeYear;
    }

    private function authorizedClass(User $user, int $classId, TahunAjaran $activeYear): Kelas
    {
        abort_unless($user->role === 'guru' && $user->guru, 403);

        return $user->guru->kelasWalian()
            ->whereKey($classId)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('tingkat', 12)
            ->firstOrFail();
    }

    private function assertWaliClass(User $user, Kelas $kelas): void
    {
        $activeYear = TahunAjaran::query()->where('is_aktif', true)->first();
        abort_unless(
            $activeYear
                && $activeYear->semester === 'ganjil'
                && $kelas->tahun_ajaran_id === $activeYear->id
                && $kelas->tingkat === 12
                && $user->role === 'guru'
                && $user->guru
                && $user->guru->kelasWalian()->whereKey($kelas->id)->exists(),
            404,
        );
    }

    private function assertAdminClass(User $user, Kelas $kelas): void
    {
        $activeYear = $this->activeGanjilYear();
        abort_unless(
            $user->role === 'admin'
                && $kelas->tahun_ajaran_id === $activeYear->id
                && $kelas->tingkat === 12,
            404,
        );
    }

    private function printReports(Kelas $kelas, ?Siswa $singleStudent = null): Response
    {
        $activeYear = $this->activeGanjilYear();
        $reportDate = Carbon::parse(PengaturanSekolah::query()->value('tanggal_rapor') ?? now());
        $students = Siswa::query()
            ->where('kelas_id', $kelas->id)
            ->where('status_siswa', 'aktif')
            ->when($singleStudent, fn ($query) => $query->whereKey($singleStudent->id))
            ->with([
                'kelas.tahunAjaran:id,nama_tahun,semester',
                'kelas.konsentrasiKeahlian:id,nama_konsentrasi,tujuan_pembelajaran_pkl',
                'kelas.waliKelas:id,nama_lengkap,nip',
                'programKeahlian:id,nama_jurusan',
                'konsentrasiKeahlian:id,nama_konsentrasi',
                'nilaiPkls' => fn ($query) => $query
                    ->where('kelas_id', $kelas->id)
                    ->where('tahun_ajaran_id', $activeYear->id)
                    ->where('semester', 'ganjil'),
            ])
            ->orderBy('nama_lengkap')
            ->get();
        $reports = $students->map(function (Siswa $student): array {
            $nilaiPkl = $student->nilaiPkls->first();

            return [
                ...StudentReportData::identity($student),
                'siswa_id' => $student->id,
                'tempat_pkl' => $nilaiPkl?->tempat_pkl,
                'tanggal_mulai' => $nilaiPkl?->tanggal_mulai?->toDateString(),
                'tanggal_selesai' => $nilaiPkl?->tanggal_selesai?->toDateString(),
                'nama_pembimbing' => $nilaiPkl?->nama_pembimbing,
                'nama_instruktur' => $nilaiPkl?->nama_instruktur,
                'tujuan_pembelajaran' => PklLearningObjectives::forReport(
                    $student->kelas?->konsentrasiKeahlian?->tujuan_pembelajaran_pkl,
                    $nilaiPkl,
                ),
                'catatan_pkl' => $nilaiPkl?->catatan_pkl,
                'ketidakhadiran' => [
                    'sakit' => $nilaiPkl?->sakit ?? 0,
                    'izin' => $nilaiPkl?->izin ?? 0,
                    'tanpa_keterangan' => $nilaiPkl?->tanpa_keterangan ?? 0,
                ],
                'catatan_wali_kelas' => $nilaiPkl?->catatan_wali_kelas,
                'wali_kelas' => $student->kelas?->waliKelas?->nama_lengkap,
                'wali_niky' => $student->kelas?->waliKelas?->nip,
                'nama_kelas' => $student->kelas?->nama_kelas,
                'tahun_ajaran' => $student->kelas?->tahunAjaran?->nama_tahun,
            ];
        });

        return Inertia::render('Guru/RaporPkl/Print', [
            'reports' => $reports,
            'kelasId' => $kelas->id,
            'tanggalRapor' => $reportDate->day.' '.self::MONTHS[$reportDate->month].' '.$reportDate->year,
            'kepalaSekolah' => 'Mochammad Habibulloh, M.Pd.',
            'nikyKepalaSekolah' => '684 002 013',
        ]);
    }
}
