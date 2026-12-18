<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\MapelPesantren;
use App\Models\MapelPesantrenTingkat;
use App\Models\NilaiPesantren;
use App\Models\PenugasanGuruPesantren;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class KepesantrenanController extends Controller
{
    private const LEVELS = [
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    public function index(Request $request): Response
    {
        $activeYear = TahunAjaran::query()->where('is_aktif', true)->first();
        $isKurikulumManager = $request->user()?->role === 'guru'
            && in_array(
                $request->user()?->guru?->jabatan_kurikulum,
                ['waka_kurikulum', 'asisten_waka_kurikulum'],
                true,
            );
        $mapels = MapelPesantren::query()
            ->with('tingkat:id,mapel_pesantren_id,tingkat')
            ->orderBy('nama_mapel')
            ->get();
        $classes = $activeYear
            ? Kelas::query()
                ->whereIn('tahun_ajaran_id', $activeYear->kelasTahunAjaranIds())
                ->with([
                    'penugasanGuruPesantrens.mapelPesantren:id,nama_mapel',
                    'penugasanGuruPesantrens.user:id,name',
                ])
                ->orderBy('tingkat')
                ->orderBy('nama_kelas')
                ->get(['id', 'nama_kelas', 'tingkat', 'tahun_ajaran_id'])
            : collect();

        return Inertia::render('Admin/Kepesantrenan/Index', [
            'mapels' => $mapels->map(fn (MapelPesantren $mapel): array => [
                'id' => $mapel->id,
                'nama_mapel' => $mapel->nama_mapel,
                'kode_mapel' => $mapel->kode_mapel,
                'kkm' => $mapel->kkm,
                'is_active' => $mapel->is_active,
                'tingkat' => $mapel->tingkat->pluck('tingkat')->values(),
            ]),
            'levels' => array_values(self::LEVELS),
            'levelSubjects' => collect(self::LEVELS)->mapWithKeys(fn (string $level): array => [
                $level => $mapels->filter(
                    fn (MapelPesantren $mapel): bool => $mapel->is_active
                        && $mapel->tingkat->contains('tingkat', $level),
                )->pluck('id')->values(),
            ]),
            'teachers' => User::query()
                ->where('role', 'guru')
                ->with('guru:id,user_id,nama_lengkap,nip')
                ->whereHas('guru')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->guru?->nama_lengkap ?? $user->name,
                ]),
            'classes' => $classes->map(fn (Kelas $class): array => [
                'id' => $class->id,
                'nama_kelas' => $class->nama_kelas,
                'tingkat' => self::LEVELS[$class->tingkat] ?? null,
                'assignments' => $class->penugasanGuruPesantrens
                    ->filter(fn (PenugasanGuruPesantren $assignment): bool => $assignment->tahun_ajaran_id === $activeYear?->id)
                    ->map(fn (PenugasanGuruPesantren $assignment): array => [
                        'id' => $assignment->id,
                        'mapel_pesantren_id' => $assignment->mapel_pesantren_id,
                        'mapel' => $assignment->mapelPesantren?->nama_mapel,
                        'guru' => $assignment->user?->name,
                        'user_id' => $assignment->user_id,
                    ])
                    ->values(),
            ]),
            'tahunAjaranAktif' => $activeYear ? [
                'id' => $activeYear->id,
                'nama_tahun' => $activeYear->nama_tahun,
                'semester' => $activeYear->semester,
            ] : null,
            'isKurikulumManager' => $isKurikulumManager,
        ]);
    }

    public function storeMapel(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_mapel' => ['required', 'string', 'max:255', Rule::unique('mapel_pesantrens', 'nama_mapel')],
            'kode_mapel' => ['nullable', 'string', 'max:100', Rule::unique('mapel_pesantrens', 'kode_mapel')],
            'kkm' => ['required', 'integer', 'between:0,100'],
        ]);

        MapelPesantren::query()->create([
            ...$validated,
            'kkm' => (int) $validated['kkm'],
            'is_active' => true,
        ]);

        return to_route('admin.tugas-mengajar.index')->with('success', 'Mata pelajaran kepesantrenan berhasil ditambahkan.');
    }

    public function updateMapel(Request $request, MapelPesantren $mapelPesantren): RedirectResponse
    {
        $validated = $request->validate([
            'nama_mapel' => ['required', 'string', 'max:255', Rule::unique('mapel_pesantrens', 'nama_mapel')->ignore($mapelPesantren)],
            'kode_mapel' => ['nullable', 'string', 'max:100', Rule::unique('mapel_pesantrens', 'kode_mapel')->ignore($mapelPesantren)],
            'kkm' => ['required', 'integer', 'between:0,100'],
            'is_active' => ['required', 'boolean'],
        ]);

        if (! $validated['is_active'] && $mapelPesantren->penugasanGuru()->exists()) {
            throw ValidationException::withMessages([
                'is_active' => 'Mata pelajaran dengan penugasan guru tidak dapat dinonaktifkan.',
            ]);
        }

        $mapelPesantren->update($validated);

        return to_route('admin.tugas-mengajar.index')->with('success', 'Mata pelajaran kepesantrenan berhasil diperbarui.');
    }

    public function destroyMapel(MapelPesantren $mapelPesantren): RedirectResponse
    {
        if (
            $mapelPesantren->penugasanGuru()->exists()
            || $mapelPesantren->nilai()->exists()
            || $mapelPesantren->tingkat()->exists()
        ) {
            throw ValidationException::withMessages([
                'mapel_pesantren' => 'Mata pelajaran yang sudah dikonfigurasi atau digunakan tidak dapat dihapus.',
            ]);
        }

        $mapelPesantren->delete();

        return to_route('admin.tugas-mengajar.index')->with('success', 'Mata pelajaran kepesantrenan berhasil dihapus.');
    }

    public function updateLevelSubjects(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tingkat' => ['required', Rule::in(array_values(self::LEVELS))],
            'mapel_ids' => ['present', 'array'],
            'mapel_ids.*' => ['required', 'integer', 'distinct', Rule::exists('mapel_pesantrens', 'id')],
            'mapel_kkm' => ['sometimes', 'array'],
            'mapel_kkm.*' => ['required', 'integer', 'between:0,100'],
        ]);
        $mapelIds = array_map('intval', $validated['mapel_ids']);
        $kkmBySubject = collect($validated['mapel_kkm'] ?? [])
            ->mapWithKeys(fn (int|string $kkm, int|string $mapelId): array => [(int) $mapelId => (int) $kkm]);

        if ($kkmBySubject->keys()->diff($mapelIds)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'mapel_kkm' => 'KKM hanya dapat diatur untuk mata pelajaran yang dipilih.',
            ]);
        }

        $removedSubjectIds = MapelPesantrenTingkat::query()
            ->where('tingkat', $validated['tingkat'])
            ->whereNotIn('mapel_pesantren_id', $mapelIds ?: [0])
            ->pluck('mapel_pesantren_id');
        $classLevels = array_keys(self::LEVELS, $validated['tingkat'], true);

        if (
            $removedSubjectIds->isNotEmpty()
            && (
                PenugasanGuruPesantren::query()
                    ->whereIn('mapel_pesantren_id', $removedSubjectIds)
                    ->whereHas('kelas', fn ($query) => $query->whereIn('tingkat', $classLevels))
                    ->exists()
                || NilaiPesantren::query()
                    ->whereIn('mapel_pesantren_id', $removedSubjectIds)
                    ->whereHas('kelas', fn ($query) => $query->whereIn('tingkat', $classLevels))
                    ->exists()
            )
        ) {
            throw ValidationException::withMessages([
                'mapel_ids' => 'Mata pelajaran dengan penugasan atau nilai historis tidak dapat dilepas dari tingkatnya.',
            ]);
        }

        DB::transaction(function () use ($validated, $mapelIds, $kkmBySubject): void {
            $existingPivots = MapelPesantrenTingkat::query()
                ->where('tingkat', $validated['tingkat'])
                ->lockForUpdate()
                ->get()
                ->keyBy('mapel_pesantren_id');
            $defaultKkmBySubject = MapelPesantren::query()
                ->whereIn('id', $mapelIds)
                ->pluck('kkm', 'id');

            foreach ($mapelIds as $index => $mapelId) {
                $pivot = $existingPivots->get($mapelId) ?? new MapelPesantrenTingkat([
                    'mapel_pesantren_id' => $mapelId,
                    'tingkat' => $validated['tingkat'],
                ]);
                $pivot->fill([
                    'urutan' => $index + 1,
                    'kkm' => $kkmBySubject->get(
                        $mapelId,
                        $pivot->exists ? $pivot->kkm : (int) $defaultKkmBySubject->get($mapelId, 75),
                    ),
                ])->save();
            }

            MapelPesantrenTingkat::query()
                ->where('tingkat', $validated['tingkat'])
                ->whereNotIn('mapel_pesantren_id', $mapelIds ?: [0])
                ->delete();
        });

        return $request->routeIs('admin.kepesantrenan.rapor-urutan.update')
            ? to_route('admin.mapel.index', ['tab' => 'urutan-rapor'])
                ->with('success', 'Urutan dan KKM rapor kepesantrenan berhasil disimpan.')
            : to_route('admin.tugas-mengajar.index')
                ->with('success', 'Pengaturan mapel per tingkat berhasil disimpan.');
    }

    public function storeAssignment(Request $request): RedirectResponse
    {
        $activeYear = TahunAjaran::query()->where('is_aktif', true)->firstOrFail();
        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'guru')],
            'mapel_pesantren_id' => [
                'required',
                'integer',
                Rule::exists('mapel_pesantrens', 'id')->where('is_active', true),
                Rule::unique('penugasan_guru_pesantrens', 'mapel_pesantren_id')
                    ->where(fn ($query) => $query
                        ->where('kelas_id', $request->input('kelas_id'))
                        ->where('tahun_ajaran_id', $activeYear->id)
                        ->where('semester', $activeYear->semester)),
            ],
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')
                ->where(fn ($query) => $query
                    ->whereIn('tahun_ajaran_id', $activeYear->kelasTahunAjaranIds())
                    ->whereIn('tingkat', [10, 11, 12]))],
            'jp_per_minggu' => ['required', 'integer', 'min:1', 'max:255'],
        ], [
            'mapel_pesantren_id.unique' => 'Mata pelajaran tersebut sudah memiliki guru pengampu di kelas ini.',
        ]);
        $class = Kelas::query()->findOrFail($validated['kelas_id']);
        $subject = MapelPesantren::query()->with('tingkat')->findOrFail($validated['mapel_pesantren_id']);
        $teacher = User::query()->with('guru')->findOrFail($validated['user_id']);

        if (! $teacher->guru) {
            throw ValidationException::withMessages([
                'user_id' => 'Akun guru harus memiliki data guru.',
            ]);
        }

        if (! $subject->tingkat->contains('tingkat', self::LEVELS[$class->tingkat] ?? '')) {
            throw ValidationException::withMessages([
                'mapel_pesantren_id' => 'Mata pelajaran tidak diatur untuk tingkat kelas yang dipilih.',
            ]);
        }

        PenugasanGuruPesantren::query()->create([
            ...$validated,
            'tahun_ajaran_id' => $activeYear->id,
            'semester' => $activeYear->semester,
        ]);

        return to_route('admin.tugas-mengajar.index')->with('success', 'Guru pengampu kepesantrenan berhasil ditugaskan.');
    }

    public function updateAssignment(
        Request $request,
        PenugasanGuruPesantren $penugasanGuruPesantren,
    ): RedirectResponse {
        $activeYear = TahunAjaran::query()->where('is_aktif', true)->firstOrFail();
        abort_unless(
            (int) $penugasanGuruPesantren->tahun_ajaran_id === (int) $activeYear->id
            && $penugasanGuruPesantren->semester === $activeYear->semester,
            404,
        );

        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'guru')],
            'mapel_pesantren_id' => [
                'required',
                'integer',
                Rule::exists('mapel_pesantrens', 'id')->where('is_active', true),
                Rule::unique('penugasan_guru_pesantrens', 'mapel_pesantren_id')
                    ->ignore($penugasanGuruPesantren)
                    ->where(fn ($query) => $query
                        ->where('kelas_id', $request->integer('kelas_id'))
                        ->where('tahun_ajaran_id', $activeYear->id)
                        ->where('semester', $activeYear->semester)),
            ],
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')
                ->where(fn ($query) => $query
                    ->whereIn('tahun_ajaran_id', $activeYear->kelasTahunAjaranIds())
                    ->whereIn('tingkat', [10, 11, 12]))],
            'jp_per_minggu' => ['required', 'integer', 'min:1', 'max:255'],
        ]);

        $class = Kelas::query()->findOrFail($validated['kelas_id']);
        $subject = MapelPesantren::query()->with('tingkat')->findOrFail($validated['mapel_pesantren_id']);

        if (! $subject->tingkat->contains('tingkat', self::LEVELS[$class->tingkat] ?? '')) {
            throw ValidationException::withMessages([
                'mapel_pesantren_id' => 'Mata pelajaran tidak diatur untuk tingkat kelas yang dipilih.',
            ]);
        }

        $scheduledJp = $penugasanGuruPesantren->jadwals()->sum('jumlah_jp');
        if ($scheduledJp > (int) $validated['jp_per_minggu']) {
            throw ValidationException::withMessages([
                'jp_per_minggu' => 'Target JP tidak boleh lebih kecil dari JP yang sudah dijadwalkan.',
            ]);
        }

        if (
            (
                $penugasanGuruPesantren->jadwals()->exists()
                || $penugasanGuruPesantren->timetableLesson()->exists()
            )
            && (
                (int) $penugasanGuruPesantren->user_id !== (int) $validated['user_id']
                || (int) $penugasanGuruPesantren->kelas_id !== (int) $validated['kelas_id']
                || (int) $penugasanGuruPesantren->mapel_pesantren_id !== (int) $validated['mapel_pesantren_id']
            )
        ) {
            throw ValidationException::withMessages([
                'kelas_id' => 'Guru, kelas, dan mata pelajaran tidak dapat diubah setelah penugasan dipakai pada jadwal atau kartu.',
            ]);
        }

        $penugasanGuruPesantren->update($validated);

        return to_route('admin.tugas-mengajar.index')->with('success', 'Penugasan guru kepesantrenan berhasil diperbarui.');
    }

    public function destroyAssignment(PenugasanGuruPesantren $penugasanGuruPesantren): RedirectResponse
    {
        abort_unless($penugasanGuruPesantren->tahunAjaran?->is_aktif, 404);

        if (
            $penugasanGuruPesantren->jadwals()->exists()
            || $penugasanGuruPesantren->timetableLesson()->exists()
        ) {
            throw ValidationException::withMessages([
                'penugasan_guru_pesantren' => 'Penugasan tidak dapat dihapus karena sudah digunakan oleh jadwal atau kartu jadwal.',
            ]);
        }

        $penugasanGuruPesantren->delete();

        return to_route('admin.tugas-mengajar.index')->with('success', 'Penugasan guru kepesantrenan berhasil dihapus.');
    }
}
