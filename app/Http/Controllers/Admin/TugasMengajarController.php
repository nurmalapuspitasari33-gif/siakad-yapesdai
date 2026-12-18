<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MapelPesantren;
use App\Models\MapelPesantrenTingkat;
use App\Models\MataPelajaran;
use App\Models\PenugasanGuruPesantren;
use App\Models\TahunAjaran;
use App\Models\TugasMengajar;
use App\Models\User;
use App\Support\MataPelajaranMatcher;
use App\Support\TugasMengajarSpreadsheet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TugasMengajarController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]);
        $tahunAjaranAktif = $this->resolveTahunAjaran($filters);
        $allMapelOptions = MataPelajaran::query()
            ->orderBy('nama_mapel')
            ->get(['id', 'kode_mapel', 'nama_mapel', 'kelompok_mapel']);
        $excludedMapelIds = $allMapelOptions
            ->filter(fn (MataPelajaran $mapel): bool => MataPelajaranMatcher::isExcludedFromGeneralReport(
                (string) $mapel->nama_mapel,
                (string) $mapel->kode_mapel,
                (string) $mapel->kelompok_mapel,
            ))
            ->pluck('id')
            ->all();
        $generalMapelOptions = $allMapelOptions
            ->reject(fn (MataPelajaran $mapel): bool => in_array($mapel->id, $excludedMapelIds, true))
            ->values();
        $pesantrenMapels = MapelPesantren::query()
            ->with('tingkat:id,mapel_pesantren_id,tingkat')
            ->orderBy('nama_mapel')
            ->get();
        $pesantrenLevels = collect([10 => 'X', 11 => 'XI', 12 => 'XII']);
        $pesantrenLevelSubjects = $pesantrenLevels->mapWithKeys(fn (string $level): array => [
            $level => $pesantrenMapels->filter(
                fn (MapelPesantren $mapel): bool => $mapel->is_active
                    && $mapel->tingkat->contains('tingkat', $level),
            )->pluck('id')->values(),
        ]);
        $pesantrenAssignments = $tahunAjaranAktif
            ? PenugasanGuruPesantren::query()
                ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                ->where('semester', $tahunAjaranAktif->semester)
                ->with([
                    'kelas:id,nama_kelas,tingkat',
                    'mapelPesantren:id,nama_mapel,kode_mapel',
                    'user:id,name',
                    'user.guru:id,user_id,nama_lengkap',
                ])
                ->withSum('jadwals', 'jumlah_jp')
                ->orderBy('kelas_id')
                ->orderBy('mapel_pesantren_id')
                ->get()
                ->map(fn (PenugasanGuruPesantren $assignment): array => [
                    'id' => $assignment->id,
                    'guru' => [
                        'id' => $assignment->user_id,
                        'nama_lengkap' => $assignment->user?->guru?->nama_lengkap ?? $assignment->user?->name,
                    ],
                    'kelas' => [
                        'id' => $assignment->kelas_id,
                        'nama_kelas' => $assignment->kelas?->nama_kelas,
                        'tingkat' => $pesantrenLevels[$assignment->kelas?->tingkat] ?? null,
                    ],
                    'mata_pelajaran' => [
                        'id' => $assignment->mapel_pesantren_id,
                        'nama_mapel' => $assignment->mapelPesantren?->nama_mapel,
                        'kode_mapel' => $assignment->mapelPesantren?->kode_mapel,
                    ],
                    'jp_per_minggu' => (int) ($assignment->jp_per_minggu ?? 0),
                    'jp_terjadwal' => (int) ($assignment->jadwals_sum_jumlah_jp ?? 0),
                ])
                ->values()
            : collect();

        $tugasMengajars = TugasMengajar::query()
            ->when($tahunAjaranAktif, fn ($query) => $query
                ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                ->where('semester', $tahunAjaranAktif->semester))
            ->when(! $tahunAjaranAktif, fn ($query) => $query->whereRaw('1 = 0'))
            ->whereNotIn('mapel_id', $excludedMapelIds)
            ->with([
                'guru:id,nama_lengkap',
                'kelas:id,nama_kelas',
                'mataPelajaran:id,kode_mapel,nama_mapel',
            ])
            ->withSum('jadwals', 'jumlah_jp')
            ->orderBy('kelas_id')
            ->orderBy('mapel_id')
            ->orderBy('guru_id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (TugasMengajar $tugasMengajar): array => [
                'id' => $tugasMengajar->id,
                'guru' => $tugasMengajar->guru,
                'kelas' => $tugasMengajar->kelas,
                'mata_pelajaran' => $tugasMengajar->mataPelajaran,
                'jp_per_minggu' => $tugasMengajar->jp_per_minggu,
                'jp_terjadwal' => (int) ($tugasMengajar->jadwals_sum_jumlah_jp ?? 0),
                'semester' => $tugasMengajar->semester,
                'status' => $tugasMengajar->status,
            ]);

        return Inertia::render('Admin/TugasMengajar/Index', [
            'tugasMengajars' => $tugasMengajars,
            'guruOptions' => Guru::query()->orderBy('nama_lengkap')->get(['id', 'nama_lengkap']),
            'kelasOptions' => $tahunAjaranAktif
                ? Kelas::query()
                    ->whereIn('tahun_ajaran_id', $tahunAjaranAktif->kelasTahunAjaranIds())
                    ->orderBy('nama_kelas')
                    ->get(['id', 'nama_kelas', 'tingkat'])
                : [],
            'mapelOptions' => $generalMapelOptions,
            'tahunAjaranAktif' => $tahunAjaranAktif
                ? [
                    'id' => $tahunAjaranAktif->id,
                    'nama_tahun' => $tahunAjaranAktif->nama_tahun,
                    'semester' => $tahunAjaranAktif->semester,
                    'is_aktif' => $tahunAjaranAktif->is_aktif,
                ]
                : null,
            'tahunAjaranOptions' => TahunAjaran::query()
                ->orderByDesc('nama_tahun')
                ->orderBy('semester')
                ->get(['id', 'nama_tahun', 'semester', 'is_aktif']),
            'pesantrenMapels' => $pesantrenMapels->map(fn (MapelPesantren $mapel): array => [
                'id' => $mapel->id,
                'nama_mapel' => $mapel->nama_mapel,
                'kode_mapel' => $mapel->kode_mapel,
                'kkm' => $mapel->kkm,
                'is_active' => $mapel->is_active,
                'tingkat' => $mapel->tingkat->pluck('tingkat')->values(),
            ]),
            'pesantrenLevels' => $pesantrenLevels->values(),
            'pesantrenLevelSubjects' => $pesantrenLevelSubjects,
            'pesantrenTeacherOptions' => User::query()
                ->where('role', 'guru')
                ->with('guru:id,user_id,nama_lengkap')
                ->whereHas('guru')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'nama_lengkap' => $user->guru?->nama_lengkap ?? $user->name,
                ]),
            'pesantrenAssignments' => $pesantrenAssignments,
            'filters' => [
                'tahun_ajaran_id' => (string) ($tahunAjaranAktif?->id ?? ''),
                'semester' => $tahunAjaranAktif?->semester ?? '',
            ],
        ]);
    }

    public function template(): StreamedResponse
    {
        return TugasMengajarSpreadsheet::template();
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'extensions:xlsx', 'max:5120'],
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]);
        $tahunAjaranAktif = $this->resolveTahunAjaran($validated);

        if (! $tahunAjaranAktif) {
            return back()->with('error', 'Pilih tahun ajaran dan semester sebelum mengimpor tugas mengajar.');
        }

        $summary = TugasMengajarSpreadsheet::import($validated['file'], $tahunAjaranAktif);
        $skippedCount = count($summary['skipped']);
        $message = $summary['imported'].' baris berhasil diimpor atau diperbarui.';

        if ($skippedCount > 0) {
            $message .= " {$skippedCount} baris dilewati.";
        }

        return $this->redirectToTerm($tahunAjaranAktif)
            ->with('success', $message)
            ->with('importSummary', $summary);
    }

    public function store(Request $request): RedirectResponse
    {
        $term = $this->resolveTahunAjaran($request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]));

        if (! $term) {
            return back()->with('error', 'Pilih tahun ajaran dan semester sebelum menambahkan tugas mengajar.');
        }

        $validated = $this->validatedTugasMengajar($request, $term);

        TugasMengajar::create([
            ...$validated,
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
        ]);

        return $this->redirectToTerm($term)->with('success', 'Tugas mengajar berhasil ditambahkan.');
    }

    public function update(Request $request, TugasMengajar $tugasMengajar): RedirectResponse
    {
        $term = $this->resolveTahunAjaran($request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]));
        abort_unless(
            $term && (int) $tugasMengajar->tahun_ajaran_id === (int) $term->id,
            404,
        );

        $validated = $this->validatedTugasMengajar($request, $term, $tugasMengajar);

        DB::transaction(function () use ($validated, $tugasMengajar): void {
            $lockedTugasMengajar = TugasMengajar::query()
                ->whereKey($tugasMengajar->id)
                ->lockForUpdate()
                ->firstOrFail();
            $hasJadwals = $lockedTugasMengajar->jadwals()->exists();

            if (
                $hasJadwals
                && (
                    (int) $validated['guru_id'] !== (int) $lockedTugasMengajar->guru_id
                    || (int) $validated['kelas_id'] !== (int) $lockedTugasMengajar->kelas_id
                    || (int) $validated['mapel_id'] !== (int) $lockedTugasMengajar->mapel_id
                )
            ) {
                throw ValidationException::withMessages([
                    'kelas_id' => 'Guru, kelas, dan mata pelajaran tidak dapat diubah setelah penugasan dipakai pada jadwal.',
                ]);
            }

            $scheduledJp = $lockedTugasMengajar->jadwals()->sum('jumlah_jp');

            if ($scheduledJp > $validated['jp_per_minggu']) {
                throw ValidationException::withMessages([
                    'jp_per_minggu' => 'Target JP tidak boleh lebih kecil dari JP yang sudah dijadwalkan.',
                ]);
            }

            $lockedTugasMengajar->update($validated);
        });

        return $this->redirectToTerm($term)->with('success', 'Tugas mengajar berhasil diperbarui.');
    }

    public function destroy(Request $request, TugasMengajar $tugasMengajar): RedirectResponse
    {
        $term = $this->resolveTahunAjaran($request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]));
        abort_unless(
            $term && (int) $tugasMengajar->tahun_ajaran_id === (int) $term->id,
            404,
        );

        $hasJadwals = DB::transaction(function () use ($tugasMengajar): bool {
            $lockedTugasMengajar = TugasMengajar::query()
                ->whereKey($tugasMengajar->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTugasMengajar->jadwals()->exists()) {
                return true;
            }

            $lockedTugasMengajar->delete();

            return false;
        });

        if ($hasJadwals) {
            return back()->with('error', 'Penugasan tidak dapat dihapus karena sudah digunakan oleh jadwal.');
        }

        return $this->redirectToTerm($term)->with('success', 'Tugas mengajar berhasil dihapus.');
    }

    public function copySemester(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_ajaran_ganjil_id' => [
                'required',
                'integer',
                Rule::exists('tahun_ajarans', 'id')->where('semester', 'ganjil'),
            ],
            'tahun_ajaran_genap_id' => [
                'required',
                'integer',
                'different:tahun_ajaran_ganjil_id',
                Rule::exists('tahun_ajarans', 'id')->where('semester', 'genap'),
            ],
        ], [
            'tahun_ajaran_genap_id.different' => 'Pilih tahun ajaran Semester Genap yang berbeda.',
        ]);
        $result = DB::transaction(function () use ($validated): array {
            $source = TahunAjaran::query()
                ->whereKey($validated['tahun_ajaran_ganjil_id'])
                ->where('semester', 'ganjil')
                ->lockForUpdate()
                ->firstOrFail();
            $target = TahunAjaran::query()
                ->whereKey($validated['tahun_ajaran_genap_id'])
                ->where('semester', 'genap')
                ->lockForUpdate()
                ->firstOrFail();

            if ($source->nama_tahun !== $target->nama_tahun) {
                throw ValidationException::withMessages([
                    'tahun_ajaran_genap_id' => 'Semester Ganjil dan Genap harus berasal dari tahun ajaran yang sama.',
                ]);
            }

            $sourceClasses = $source->kelas()
                ->with('tugasMengajars')
                ->get(['id', 'nama_kelas'])
                ->groupBy('nama_kelas');
            $targetClasses = Kelas::query()
                ->whereIn('tahun_ajaran_id', $target->kelasTahunAjaranIds())
                ->get(['id', 'nama_kelas'])
                ->groupBy('nama_kelas');
            $legacyTargetClasses = $target->kelas()
                ->get(['id', 'nama_kelas'])
                ->groupBy('nama_kelas');
            $copied = 0;
            $skipped = 0;

            foreach ($sourceClasses as $className => $classes) {
                if ($classes->count() !== 1 || $targetClasses->get($className)?->count() !== 1) {
                    $skipped += $classes->sum(fn (Kelas $kelas): int => $kelas->tugasMengajars->count());

                    continue;
                }

                $targetClass = $targetClasses->get($className)->first();
                $existingClassIds = $legacyTargetClasses->get($className, collect())
                    ->pluck('id')
                    ->push($targetClass->id)
                    ->unique()
                    ->all();

                foreach ($classes->first()->tugasMengajars as $assignment) {
                    $alreadyExists = TugasMengajar::query()
                        ->where('tahun_ajaran_id', $target->id)
                        ->where('semester', 'genap')
                        ->where('guru_id', $assignment->guru_id)
                        ->whereIn('kelas_id', $existingClassIds)
                        ->where('mapel_id', $assignment->mapel_id)
                        ->exists();

                    if ($alreadyExists) {
                        $skipped++;

                        continue;
                    }

                    TugasMengajar::create([
                        'tahun_ajaran_id' => $target->id,
                        'semester' => 'genap',
                        'status' => 'published',
                        'guru_id' => $assignment->guru_id,
                        'kelas_id' => $targetClass->id,
                        'mapel_id' => $assignment->mapel_id,
                        'jp_per_minggu' => $assignment->jp_per_minggu,
                    ]);
                    $copied++;
                }
            }

            $sourcePesantrenAssignments = PenugasanGuruPesantren::query()
                ->where('tahun_ajaran_id', $source->id)
                ->where('semester', 'ganjil')
                ->get();

            foreach ($sourcePesantrenAssignments as $assignment) {
                $sourceClass = Kelas::query()->find($assignment->kelas_id);
                $targetClass = $sourceClass
                    ? $targetClasses->get($sourceClass->nama_kelas)?->first()
                    : null;

                if (! $targetClass) {
                    $skipped++;

                    continue;
                }

                $alreadyExists = PenugasanGuruPesantren::query()
                    ->where('tahun_ajaran_id', $target->id)
                    ->where('semester', 'genap')
                    ->where('user_id', $assignment->user_id)
                    ->where('kelas_id', $targetClass->id)
                    ->where('mapel_pesantren_id', $assignment->mapel_pesantren_id)
                    ->exists();

                if ($alreadyExists) {
                    $skipped++;

                    continue;
                }

                PenugasanGuruPesantren::create([
                    'tahun_ajaran_id' => $target->id,
                    'semester' => 'genap',
                    'user_id' => $assignment->user_id,
                    'kelas_id' => $targetClass->id,
                    'mapel_pesantren_id' => $assignment->mapel_pesantren_id,
                    'jp_per_minggu' => $assignment->jp_per_minggu,
                ]);
                $copied++;
            }

            return ['copied' => $copied, 'skipped' => $skipped, 'target' => $target];
        });

        return $this->redirectToTerm($result['target'])->with(
            'success',
            "Penugasan Semester Ganjil disalin: {$result['copied']} dibuat, {$result['skipped']} dilewati tanpa menimpa data Semester Genap.",
        );
    }

    /**
     * @return array{guru_id: int, kelas_id: int, mapel_id: int, jp_per_minggu: int}
     */
    private function validatedTugasMengajar(
        Request $request,
        TahunAjaran $tahunAjaran,
        ?TugasMengajar $tugasMengajar = null,
    ): array {
        $uniqueMapelRule = Rule::unique('tugas_mengajars', 'mapel_id')
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('semester', $tahunAjaran->semester)
            ->where('guru_id', $request->integer('guru_id'))
            ->where('kelas_id', $request->integer('kelas_id'));

        if ($tugasMengajar) {
            $uniqueMapelRule->ignore($tugasMengajar);
        }

        $validated = $request->validate([
            'guru_id' => ['required', 'integer', Rule::exists('gurus', 'id')],
            'kelas_id' => [
                'required',
                'integer',
                Rule::exists('kelas', 'id')->where(fn ($query) => $query
                    ->whereIn('tahun_ajaran_id', $tahunAjaran->kelasTahunAjaranIds())),
            ],
            'mapel_id' => ['required', 'integer', Rule::exists('mata_pelajarans', 'id'), $uniqueMapelRule],
            'jp_per_minggu' => ['required', 'integer', 'min:1', 'max:255'],
        ], [
            'kelas_id.exists' => 'Pilih kelas pada tahun ajaran aktif.',
            'mapel_id.exists' => 'Mata pelajaran yang dipilih tidak ditemukan.',
            'mapel_id.unique' => 'Kombinasi guru, kelas, dan mata pelajaran tersebut sudah terdaftar.',
            'jp_per_minggu.required' => 'Target JP per minggu wajib diisi.',
            'jp_per_minggu.integer' => 'Target JP harus berupa bilangan bulat.',
            'jp_per_minggu.min' => 'Target JP minimal satu.',
            'jp_per_minggu.max' => 'Target JP maksimal 255.',
        ]);

        if ($this->isExcludedMapel((int) $validated['mapel_id'])) {
            throw ValidationException::withMessages([
                'mapel_id' => 'Mapel kepesantrenan dan BK tidak dikelola sebagai penugasan Rapor Umum.',
            ]);
        }

        return [
            'guru_id' => (int) $validated['guru_id'],
            'kelas_id' => (int) $validated['kelas_id'],
            'mapel_id' => (int) $validated['mapel_id'],
            'jp_per_minggu' => (int) $validated['jp_per_minggu'],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function resolveTahunAjaran(array $filters): ?TahunAjaran
    {
        if (isset($filters['tahun_ajaran_id'])) {
            return TahunAjaran::query()
                ->whereKey($filters['tahun_ajaran_id'])
                ->when(
                    isset($filters['semester']),
                    fn ($query) => $query->where('semester', $filters['semester']),
                )
                ->firstOrFail();
        }

        return TahunAjaran::query()->where('is_aktif', true)->first();
    }

    private function redirectToTerm(TahunAjaran $tahunAjaran): RedirectResponse
    {
        return to_route(
            'admin.tugas-mengajar.index',
            $tahunAjaran->is_aktif
                ? []
                : [
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'semester' => $tahunAjaran->semester,
                ],
        );
    }

    private function isExcludedMapel(int $mapelId): bool
    {
        $mapel = MataPelajaran::query()->findOrFail($mapelId);

        return MataPelajaranMatcher::isExcludedFromGeneralReport(
            (string) $mapel->nama_mapel,
            (string) $mapel->kode_mapel,
            (string) $mapel->kelompok_mapel,
        );
    }
}
