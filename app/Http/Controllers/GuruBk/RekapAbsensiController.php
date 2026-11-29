<?php

namespace App\Http\Controllers\GuruBk;

use App\Http\Controllers\Controller;
use App\Models\CatatanRapor;
use App\Models\Kelas;
use App\Models\PenugasanGuruBk;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RekapAbsensiController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $assignments = PenugasanGuruBk::query()
            ->where('user_id', $user->id)
            ->with([
                'tahunAjaran:id,nama_tahun,semester,is_aktif',
                'kelas:id,nama_kelas,tingkat,tahun_ajaran_id',
            ])
            ->orderByDesc('tahun_ajaran_id')
            ->get();
        $terms = $assignments
            ->pluck('tahunAjaran')
            ->filter()
            ->unique('id')
            ->values();
        $yearNames = $terms->pluck('nama_tahun')->unique()->values();
        $filters = $request->validate([
            'tahun_ajaran' => ['nullable', 'string', Rule::in($yearNames->all())],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
            'kelas_id' => ['nullable', 'integer'],
        ]);
        $defaultTerm = $terms->first(fn (TahunAjaran $term): bool => $term->is_aktif) ?? $terms->first();
        $selectedYear = $filters['tahun_ajaran'] ?? $defaultTerm?->nama_tahun;
        $semesterOptions = $terms
            ->where('nama_tahun', $selectedYear)
            ->pluck('semester')
            ->unique()
            ->values();
        $selectedSemester = $semesterOptions->contains($filters['semester'] ?? null)
            ? $filters['semester']
            : $semesterOptions->first();
        $selectedTerm = $terms->first(
            fn (TahunAjaran $term): bool => $term->nama_tahun === $selectedYear
                && $term->semester === $selectedSemester,
        );
        $termAssignments = $selectedTerm
            ? $assignments->where('tahun_ajaran_id', $selectedTerm->id)
            : collect();
        $kelasOptions = $termAssignments
            ->pluck('kelas')
            ->filter()
            ->unique('id')
            ->sortBy('nama_kelas')
            ->values();
        $selectedKelasId = $filters['kelas_id'] ?? $kelasOptions->first()?->id;

        if ($selectedKelasId && ! $kelasOptions->contains('id', (int) $selectedKelasId)) {
            abort(404);
        }

        $siswas = $selectedTerm && $selectedKelasId
            ? Siswa::query()
                ->where('kelas_id', $selectedKelasId)
                ->where('status_siswa', 'aktif')
                ->with([
                    'catatanRapors' => fn ($query) => $query
                        ->where('tahun_ajaran_id', $selectedTerm->id),
                ])
                ->orderBy('nama_lengkap')
                ->get()
                ->map(function (Siswa $siswa): array {
                    $catatan = $siswa->catatanRapors->first();

                    return [
                        'id' => $siswa->id,
                        'nama_lengkap' => $siswa->nama_lengkap,
                        'nisn' => $siswa->nisn,
                        'sakit' => $catatan?->sakit ?? 0,
                        'izin' => $catatan?->izin ?? 0,
                        'alpa' => $catatan?->tanpa_keterangan ?? 0,
                        'sudah_input' => (bool) $catatan?->absensi_bk_diinput,
                    ];
                })
            : collect();

        return Inertia::render('GuruBk/RekapAbsensi/Index', [
            'tahunAjaranOptions' => $yearNames,
            'semesterOptions' => $semesterOptions,
            'kelasOptions' => $kelasOptions->map(fn (Kelas $kelas): array => [
                'id' => $kelas->id,
                'nama_kelas' => $kelas->nama_kelas,
                'tingkat' => $kelas->tingkat,
            ]),
            'filters' => [
                'tahun_ajaran' => (string) ($selectedYear ?? ''),
                'semester' => (string) ($selectedSemester ?? ''),
                'kelas_id' => (string) ($selectedKelasId ?? ''),
            ],
            'tahunAjaran' => $selectedTerm ? [
                'id' => $selectedTerm->id,
                'nama_tahun' => $selectedTerm->nama_tahun,
                'semester' => $selectedTerm->semester,
            ] : null,
            'siswas' => $siswas,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'kelas_id' => [
                'required',
                'integer',
                Rule::exists('kelas', 'id')->where('tahun_ajaran_id', $request->input('tahun_ajaran_id')),
            ],
            'catatan_absensi' => ['required', 'array', 'min:1'],
            'catatan_absensi.*.siswa_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('siswas', 'id')
                    ->where('kelas_id', $request->input('kelas_id'))
                    ->where('status_siswa', 'aktif'),
            ],
            'catatan_absensi.*.sakit' => ['required', 'integer', 'between:0,366'],
            'catatan_absensi.*.izin' => ['required', 'integer', 'between:0,366'],
            'catatan_absensi.*.alpa' => ['required', 'integer', 'between:0,366'],
        ]);

        abort_unless(
            PenugasanGuruBk::query()
                ->where('user_id', $user->id)
                ->where('tahun_ajaran_id', $validated['tahun_ajaran_id'])
                ->where('kelas_id', $validated['kelas_id'])
                ->exists(),
            404,
        );
        $tahunAjaran = TahunAjaran::query()->findOrFail($validated['tahun_ajaran_id']);

        DB::transaction(function () use ($validated): void {
            foreach ($validated['catatan_absensi'] as $row) {
                $catatan = CatatanRapor::query()->firstOrNew([
                    'tahun_ajaran_id' => $validated['tahun_ajaran_id'],
                    'siswa_id' => $row['siswa_id'],
                ]);
                $catatan->fill([
                    'sakit' => $row['sakit'],
                    'izin' => $row['izin'],
                    'tanpa_keterangan' => $row['alpa'],
                    'absensi_bk_diinput' => true,
                ])->save();
            }
        });

        return to_route('bk.rekap-absensi.index', [
            'tahun_ajaran' => $tahunAjaran->nama_tahun,
            'semester' => $tahunAjaran->semester,
            'kelas_id' => $validated['kelas_id'],
        ])->with('success', 'Rekap absensi BK berhasil disimpan.');
    }
}
