<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AbsensiHarianKelas;
use App\Models\Kelas;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AbsensiHarianKelasController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $guru = $user->guru;
        $isAdmin = $user->role === 'admin';
        abort_unless($isAdmin || $guru, 403);

        $activeTerm = TahunAjaran::query()->where('is_aktif', true)->first();
        abort_unless($activeTerm, 404);

        $classOptions = $isAdmin
            ? Kelas::query()
                ->whereIn('tahun_ajaran_id', $activeTerm->kelasTahunAjaranIds())
                ->with('waliKelas:id,nama_lengkap,nip')
                ->orderBy('nama_kelas')
                ->get()
            : $guru->kelasWalianAktif()->load('waliKelas:id,nama_lengkap,nip');
        abort_unless($isAdmin || $classOptions->isNotEmpty(), 403);

        $validated = $request->validate([
            'kelas_id' => ['nullable', 'integer', Rule::exists('kelas', 'id')],
            'tanggal' => ['nullable', 'date'],
        ]);
        $selectedClassId = $validated['kelas_id'] ?? $classOptions->first()?->id;
        $kelas = $selectedClassId
            ? $classOptions->firstWhere('id', (int) $selectedClassId)
            : null;

        abort_unless($kelas, 404);

        $tanggal = $validated['tanggal'] ?? now()->toDateString();
        $students = Siswa::query()
            ->where('kelas_id', $kelas->id)
            ->where('status_siswa', 'aktif')
            ->orderBy('nama_lengkap')
            ->get(['id', 'nis', 'nisn', 'nama_lengkap', 'jenis_kelamin']);
        $attendance = AbsensiHarianKelas::query()
            ->where('kelas_id', $kelas->id)
            ->whereDate('tanggal', $tanggal)
            ->with([
                'updatedBy:id,name,role',
                'updatedBy.guru:id,user_id',
                'absensiJpPikets:id,absensi_harian_kelas_id,jp_ke,status',
            ])
            ->get([
                'id',
                'siswa_id',
                'status',
                'keterangan',
                'menit_terlambat',
                'catatan_piket',
                'updated_by',
            ]);

        return Inertia::render('Guru/PresensiHarianKelas/Index', [
            'pengaturanSekolah' => $this->schoolSettings(),
            'kelas' => $this->classPayload($kelas),
            'kelasOptions' => $classOptions->map(fn (Kelas $option): array => [
                'id' => $option->id,
                'nama_kelas' => $option->nama_kelas,
                'tingkat' => $option->tingkat,
                'fase' => $option->fase,
                'tahun_ajaran_id' => $option->tahun_ajaran_id,
                'wali_kelas' => $option->waliKelas ? [
                    'id' => $option->waliKelas->id,
                    'nama_lengkap' => $option->waliKelas->nama_lengkap,
                    'nip' => $option->waliKelas->nip,
                ] : null,
            ]),
            'tahunAjaran' => $activeTerm->only(['id', 'nama_tahun', 'semester']),
            'tanggal' => $tanggal,
            'siswas' => $students->map(fn (Siswa $student): array => [
                'id' => $student->id,
                'nis' => $student->nis,
                'nisn' => $student->nisn,
                'nama_lengkap' => $student->nama_lengkap,
                'jenis_kelamin' => $student->jenis_kelamin,
            ]),
            'presensi' => $attendance->mapWithKeys(
                fn (AbsensiHarianKelas $row): array => [
                    $row->siswa_id => [
                        'status' => $row->status,
                        'keterangan' => $row->keterangan,
                        'menit_terlambat' => $row->menit_terlambat,
                        'catatan_piket' => $row->catatan_piket,
                        'jp_bolos' => $row->absensiJpPikets
                            ->where('status', 'B')
                            ->pluck('jp_ke')
                            ->map(fn ($jp): int => (int) $jp)
                            ->sort()
                            ->values()
                            ->all(),
                        'updated_by' => $row->updatedBy?->name,
                        'sumber' => $row->updatedBy === null
                            ? null
                            : (
                                $row->updatedBy->role === 'admin'
                                    ? 'Input Admin'
                                    : ((int) $row->updatedBy->guru?->id === (int) $kelas->wali_kelas_id
                                    ? 'Koreksi Wali Kelas'
                                    : 'Input Piket')
                            ),
                    ],
                ],
            ),
            'isAdmin' => $isAdmin,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $guru = $user->guru;
        $isAdmin = $user->role === 'admin';
        abort_unless($isAdmin || $guru, 403);

        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'tanggal' => ['required', 'date'],
            'presensi' => ['required', 'array', 'min:1'],
            'presensi.*.siswa_id' => ['required', 'integer', 'distinct'],
            'presensi.*.status' => ['required', Rule::in(['H', 'S', 'I', 'A', 'B', 'T'])],
            'presensi.*.keterangan' => ['nullable', 'string', 'max:255'],
            'presensi.*.menit_terlambat' => [
                'nullable',
                'integer',
                'required_if:presensi.*.status,T',
                'min:1',
                'max:1440',
            ],
        ]);

        $kelas = Kelas::query()->findOrFail($validated['kelas_id']);
        $term = TahunAjaran::query()->where('is_aktif', true)->firstOrFail();
        abort_unless(
            in_array((int) $kelas->tahun_ajaran_id, $term->kelasTahunAjaranIds(), true),
            404,
        );
        if (! $isAdmin) {
            abort_unless(
                $guru->kelasWalianAktif()->contains('id', $kelas->id),
                404,
            );
        }

        $activeStudentIds = Siswa::query()
            ->where('kelas_id', $kelas->id)
            ->where('status_siswa', 'aktif')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->sort()
            ->values();
        $submittedStudentIds = collect($validated['presensi'])
            ->pluck('siswa_id')
            ->map(fn ($id): int => (int) $id)
            ->sort()
            ->values();

        if ($activeStudentIds->all() !== $submittedStudentIds->all()) {
            throw ValidationException::withMessages([
                'presensi' => 'Presensi harus mencakup seluruh siswa aktif pada kelas ini.',
            ]);
        }

        DB::transaction(function () use ($validated, $kelas, $term, $guru, $user): void {
            foreach ($validated['presensi'] as $row) {
                $attendance = AbsensiHarianKelas::query()
                    ->where('kelas_id', $kelas->id)
                    ->where('siswa_id', $row['siswa_id'])
                    ->whereDate('tanggal', $validated['tanggal'])
                    ->first()
                    ?? new AbsensiHarianKelas([
                        'kelas_id' => $kelas->id,
                        'siswa_id' => $row['siswa_id'],
                        'tanggal' => $validated['tanggal'],
                    ]);

                if ($attendance->exists && $attendance->status === 'T' && $row['status'] !== 'T') {
                    $attendance->menit_terlambat = null;
                }

                $attendance->fill([
                    'tahun_ajaran_id' => $term->id,
                    'semester' => $term->semester,
                    'status' => $row['status'],
                    'keterangan' => $row['keterangan'] ?? null,
                    'menit_terlambat' => $row['status'] === 'T'
                        ? $row['menit_terlambat']
                        : null,
                    'updated_by' => $user->id,
                ]);
                $attendance->dicatat_oleh ??= $guru?->id;
                $attendance->save();
            }
        });

        return response()->json([
            'saved' => true,
            'message' => 'Presensi harian kelas berhasil disimpan.',
            'pengaturanSekolah' => $this->schoolSettings(),
            'kelas' => $this->classPayload($kelas),
            'tahunAjaran' => $term->only(['id', 'nama_tahun', 'semester']),
            'tanggal' => $validated['tanggal'],
        ]);
    }

    private function schoolSettings(): array
    {
        return PengaturanSekolah::query()->first()?->only([
            'kepala_sekolah',
            'niky_kepala_sekolah',
        ]) ?? [
            'kepala_sekolah' => null,
            'niky_kepala_sekolah' => null,
        ];
    }

    private function classPayload(Kelas $kelas): array
    {
        $kelas->loadMissing('waliKelas:id,nama_lengkap,nip');

        return [
            'id' => $kelas->id,
            'nama_kelas' => $kelas->nama_kelas,
            'tingkat' => $kelas->tingkat,
            'fase' => $kelas->fase,
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'wali_kelas_id' => $kelas->wali_kelas_id,
            'wali_kelas' => $kelas->waliKelas ? [
                'id' => $kelas->waliKelas->id,
                'nama_lengkap' => $kelas->waliKelas->nama_lengkap,
                'nip' => $kelas->waliKelas->nip,
            ] : null,
        ];
    }
}
