<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\NilaiPesantren;
use App\Models\PenugasanGuruPesantren;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Support\KepesantrenanCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class NilaiPesantrenController extends Controller
{
    public function index(Request $request, KepesantrenanCalculator $calculator): Response
    {
        $user = $request->user();
        abort_unless($user->role === 'guru' && $user->guru, 403);
        $activeYear = TahunAjaran::query()->where('is_aktif', true)->first();
        $assignments = $activeYear
            ? PenugasanGuruPesantren::query()
                ->where('user_id', $user->id)
                ->where('tahun_ajaran_id', $activeYear->id)
                ->where('semester', $activeYear->semester)
                ->with(['kelas:id,nama_kelas,tingkat', 'mapelPesantren:id,nama_mapel,kkm'])
                ->orderBy('kelas_id')
                ->get()
            : collect();
        $filters = $request->validate([
            'kelas_id' => ['nullable', 'integer'],
            'mapel_pesantren_id' => ['nullable', 'integer'],
        ]);
        $selectedAssignment = $assignments->first(
            fn (PenugasanGuruPesantren $assignment): bool => (int) $assignment->kelas_id === (int) ($filters['kelas_id'] ?? 0)
                && (int) $assignment->mapel_pesantren_id === (int) ($filters['mapel_pesantren_id'] ?? 0),
        );

        if (($filters['kelas_id'] ?? null) && ($filters['mapel_pesantren_id'] ?? null) && ! $selectedAssignment) {
            throw ValidationException::withMessages([
                'mapel_pesantren_id' => 'Pilih kelas dan mata pelajaran yang ditugaskan kepada Anda.',
            ]);
        }

        $students = collect();

        if ($selectedAssignment && $activeYear) {
            $students = Siswa::query()
                ->where('kelas_id', $selectedAssignment->kelas_id)
                ->where('status_siswa', 'aktif')
                ->with(['nilaiPesantrens' => fn ($query) => $query
                    ->where('mapel_pesantren_id', $selectedAssignment->mapel_pesantren_id)
                    ->where('kelas_id', $selectedAssignment->kelas_id)
                    ->where('tahun_ajaran_id', $activeYear->id)
                    ->where('semester', $activeYear->semester)])
                ->orderBy('nama_lengkap')
                ->get(['id', 'nisn', 'nama_lengkap', 'kelas_id'])
                ->map(function (Siswa $student) use ($calculator): array {
                    $score = $student->nilaiPesantrens->first()?->nilai_akhir;

                    return [
                        'id' => $student->id,
                        'nisn' => $student->nisn,
                        'nama_lengkap' => $student->nama_lengkap,
                        'nilai_akhir' => $score,
                        'huruf' => $score === null ? '' : $calculator->terbilang((int) $score),
                    ];
                });
        }

        return Inertia::render('Guru/NilaiPesantren/Index', [
            'assignments' => $assignments->map(fn (PenugasanGuruPesantren $assignment): array => [
                'kelas_id' => $assignment->kelas_id,
                'mapel_pesantren_id' => $assignment->mapel_pesantren_id,
                'nama_kelas' => $assignment->kelas?->nama_kelas,
                'tingkat' => $assignment->kelas?->tingkat,
                'nama_mapel' => $assignment->mapelPesantren?->nama_mapel,
                'kkm' => $assignment->mapelPesantren?->kkm,
            ]),
            'selected' => [
                'kelas_id' => (string) ($selectedAssignment?->kelas_id ?? ''),
                'mapel_pesantren_id' => (string) ($selectedAssignment?->mapel_pesantren_id ?? ''),
            ],
            'tahunAjaranAktif' => $activeYear ? [
                'nama_tahun' => $activeYear->nama_tahun,
                'semester' => $activeYear->semester,
            ] : null,
            'siswas' => $students,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'guru' && $user->guru, 403);
        $activeYear = TahunAjaran::query()->where('is_aktif', true)->firstOrFail();
        $validated = $request->validate([
            'kelas_id' => ['required', 'integer'],
            'mapel_pesantren_id' => ['required', 'integer'],
            'nilai' => ['required', 'array', 'min:1'],
            'nilai.*.siswa_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('siswas', 'id')
                    ->where('kelas_id', $request->input('kelas_id'))
                    ->where('status_siswa', 'aktif'),
            ],
            'nilai.*.nilai_akhir' => ['required', 'integer', 'between:0,100'],
        ], [
            'nilai.*.siswa_id.exists' => 'Daftar siswa berubah. Muat ulang halaman sebelum menyimpan nilai.',
            'nilai.*.nilai_akhir.integer' => 'Nilai akhir harus berupa bilangan bulat.',
            'nilai.*.nilai_akhir.between' => 'Nilai akhir harus berada pada rentang 0 sampai 100.',
        ]);
        $isAssigned = PenugasanGuruPesantren::query()
            ->where('user_id', $user->id)
            ->where('kelas_id', $validated['kelas_id'])
            ->where('mapel_pesantren_id', $validated['mapel_pesantren_id'])
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('semester', $activeYear->semester)
            ->exists();

        if (! $isAssigned) {
            throw ValidationException::withMessages([
                'kelas_id' => 'Anda hanya dapat menginput nilai untuk kelas dan mata pelajaran yang ditugaskan.',
            ]);
        }

        $now = now();
        $rows = collect($validated['nilai'])->map(fn (array $row): array => [
            'siswa_id' => $row['siswa_id'],
            'mapel_pesantren_id' => $validated['mapel_pesantren_id'],
            'kelas_id' => $validated['kelas_id'],
            'tahun_ajaran_id' => $activeYear->id,
            'semester' => $activeYear->semester,
            'nilai_akhir' => $row['nilai_akhir'],
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        DB::transaction(fn () => NilaiPesantren::query()->upsert(
            $rows,
            ['siswa_id', 'mapel_pesantren_id', 'kelas_id', 'tahun_ajaran_id', 'semester'],
            ['nilai_akhir', 'updated_at'],
        ));

        return to_route('guru.nilai-pesantren.index', [
            'kelas_id' => $validated['kelas_id'],
            'mapel_pesantren_id' => $validated['mapel_pesantren_id'],
        ])->with('success', 'Nilai kepesantrenan berhasil disimpan.');
    }
}
