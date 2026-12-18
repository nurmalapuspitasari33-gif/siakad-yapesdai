<?php

namespace App\Http\Controllers\Admin;

use App\Enums\KelompokMapel;
use App\Http\Controllers\Controller;
use App\Models\Ekstrakurikuler;
use App\Models\KonsentrasiKeahlian;
use App\Models\MapelPesantren;
use App\Models\MapelPesantrenTingkat;
use App\Models\MataPelajaran;
use App\Models\PengaturanSekolah;
use App\Models\ProgramKeahlian;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MataPelajaranController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'kelompok_mapel' => ['nullable', Rule::enum(KelompokMapel::class)],
        ]);
        $search = trim($filters['search'] ?? '');
        $group = $filters['kelompok_mapel'] ?? null;
        $requestedTab = $request->query('tab');
        $isKurikulumManager = $request->user()?->role === 'guru'
            && in_array(
                $request->user()?->guru?->jabatan_kurikulum,
                ['waka_kurikulum', 'asisten_waka_kurikulum'],
                true,
            );

        $mataPelajarans = MataPelajaran::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('kode_mapel', 'like', "%{$search}%")
                        ->orWhere('nama_mapel', 'like', "%{$search}%");
                });
            })
            ->when($group, fn ($query) => $query->where('kelompok_mapel', $group))
            ->orderBy('nama_mapel')
            ->paginate(10)
            ->withQueryString()
            ->appends(['tab' => 'mapel']);

        return Inertia::render('Admin/Mapel/Index', [
            'mataPelajarans' => $mataPelajarans,
            'filters' => ['search' => $search, 'kelompok_mapel' => $group],
            'ekstrakurikulers' => Ekstrakurikuler::query()
                ->orderBy('nama_ekstra')
                ->get(['id', 'nama_ekstra', 'is_aktif']),
            'templateKokurikuler' => PengaturanSekolah::query()->value('template_kokurikuler'),
            'programKeahlians' => ProgramKeahlian::query()
                ->with(['mataPelajaranRaporKelasX' => fn ($query) => $query
                    ->where('kelompok_mapel', '!=', KelompokMapel::Kepesantrenan->value)
                    ->select('mata_pelajarans.id', 'kode_mapel', 'nama_mapel', 'kelompok_mapel')])
                ->orderBy('nama_jurusan')
                ->get(['id', 'kode_jurusan', 'nama_jurusan'])
                ->map(fn (ProgramKeahlian $program): array => [
                    'id' => $program->id,
                    'kode_jurusan' => $program->kode_jurusan,
                    'nama_jurusan' => $program->nama_jurusan,
                    'mata_pelajaran_ids' => $program->mataPelajaranRaporKelasX->pluck('id')->all(),
                    'mata_pelajaran_kkm' => $program->mataPelajaranRaporKelasX
                        ->mapWithKeys(fn (MataPelajaran $mapel): array => [
                            $mapel->id => (int) $mapel->pivot->kkm,
                        ])
                        ->all(),
                ]),
            'konsentrasiKeahlians' => KonsentrasiKeahlian::query()
                ->with([
                    'programKeahlian:id,nama_jurusan',
                    'mataPelajarans' => fn ($query) => $query
                        ->where('kelompok_mapel', '!=', KelompokMapel::Kepesantrenan->value)
                        ->select('mata_pelajarans.id', 'kode_mapel', 'nama_mapel', 'kelompok_mapel'),
                ])
                ->orderBy('nama_konsentrasi')
                ->get(['id', 'program_keahlian_id', 'kode_konsentrasi', 'nama_konsentrasi'])
                ->map(fn (KonsentrasiKeahlian $konsentrasi): array => [
                    'id' => $konsentrasi->id,
                    'kode_konsentrasi' => $konsentrasi->kode_konsentrasi,
                    'nama_konsentrasi' => $konsentrasi->nama_konsentrasi,
                    'program_keahlian' => $konsentrasi->programKeahlian?->nama_jurusan,
                    'mata_pelajaran_ids' => $konsentrasi->mataPelajarans->pluck('id')->all(),
                    'mata_pelajaran_kkm' => $konsentrasi->mataPelajarans
                        ->mapWithKeys(fn (MataPelajaran $mapel): array => [
                            $mapel->id => (int) $mapel->pivot->kkm,
                        ])
                        ->all(),
                ]),
            'mapelOptions' => MataPelajaran::query()
                ->where('kelompok_mapel', '!=', KelompokMapel::Kepesantrenan->value)
                ->orderBy('nama_mapel')
                ->get(['id', 'kode_mapel', 'nama_mapel', 'kelompok_mapel']),
            'pesantrenMapelOptions' => MapelPesantren::query()
                ->orderBy('nama_mapel')
                ->get(['id', 'kode_mapel', 'nama_mapel', 'is_active'])
                ->map(fn (MapelPesantren $mapel): array => [
                    'id' => 'pesantren-'.$mapel->id,
                    'mapel_pesantren_id' => $mapel->id,
                    'kode_mapel' => $mapel->kode_mapel,
                    'nama_mapel' => $mapel->nama_mapel,
                    'is_active' => $mapel->is_active,
                    'kkm' => (int) $mapel->kkm,
                    'kelompok_mapel' => KelompokMapel::Kepesantrenan->value,
                ]),
            'pesantrenLevels' => collect(['X', 'XI', 'XII'])
                ->map(fn (string $level): array => [
                    'id' => $level,
                    'label' => 'Kelas '.$level,
                    'mata_pelajaran_ids' => MapelPesantrenTingkat::query()
                        ->where('tingkat', $level)
                        ->orderBy('urutan')
                        ->orderBy('id')
                        ->pluck('mapel_pesantren_id')
                        ->map(fn (int $id): string => 'pesantren-'.$id)
                        ->all(),
                    'mata_pelajaran_kkm' => MapelPesantrenTingkat::query()
                        ->where('tingkat', $level)
                        ->get(['mapel_pesantren_id', 'kkm'])
                        ->mapWithKeys(fn (MapelPesantrenTingkat $pivot): array => [
                            'pesantren-'.$pivot->mapel_pesantren_id => (int) $pivot->kkm,
                        ])
                        ->all(),
                ]),
            'activeTab' => $isKurikulumManager
                ? (in_array($requestedTab, ['mapel', 'kokurikuler', 'urutan-rapor'], true) ? $requestedTab : 'urutan-rapor')
                : (in_array($requestedTab, ['ekstrakurikuler', 'kokurikuler', 'urutan-rapor'], true)
                    ? $requestedTab
                    : 'mapel'),
            'isKurikulumManager' => $isKurikulumManager,
        ]);
    }

    public function updateConcentrationReportSubjects(
        Request $request,
        KonsentrasiKeahlian $konsentrasiKeahlian,
    ): RedirectResponse {
        return $this->syncReportSubjects(
            $request,
            $konsentrasiKeahlian->mataPelajarans(),
            'Mata pelajaran rapor berhasil disimpan untuk konsentrasi keahlian.',
        );
    }

    public function updateProgramClassXReportSubjects(
        Request $request,
        ProgramKeahlian $programKeahlian,
    ): RedirectResponse {
        return $this->syncReportSubjects(
            $request,
            $programKeahlian->mataPelajaranRaporKelasX(),
            'Mata pelajaran rapor kelas X berhasil disimpan untuk program keahlian.',
        );
    }

    private function syncReportSubjects(
        Request $request,
        BelongsToMany $subjects,
        string $successMessage,
    ): RedirectResponse {
        $validated = $request->validate([
            'mapel_ids' => ['required', 'array', 'min:1'],
            'mapel_kkm' => ['nullable', 'array'],
            'mapel_kkm.*' => ['required', 'integer', 'between:0,100'],
            'mapel_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('mata_pelajarans', 'id')
                    ->where(fn ($query) => $query->where(
                        'kelompok_mapel',
                        '!=',
                        KelompokMapel::Kepesantrenan->value,
                    )),
            ],
        ], [
            'mapel_ids.required' => 'Pilih setidaknya satu mata pelajaran untuk rapor.',
            'mapel_ids.min' => 'Pilih setidaknya satu mata pelajaran untuk rapor.',
            'mapel_ids.*.distinct' => 'Mata pelajaran tidak boleh dipilih lebih dari satu kali.',
            'mapel_ids.*.exists' => 'Salah satu mata pelajaran yang dipilih tidak tersedia.',
        ]);

        $pivotData = collect($validated['mapel_ids'])
            ->mapWithKeys(fn (int|string $mapelId, int $index): array => [
                (int) $mapelId => [
                    'urutan' => $index + 1,
                    'kkm' => (int) ($validated['mapel_kkm'][$mapelId] ?? 75),
                ],
            ])
            ->all();

        DB::transaction(function () use ($subjects, $pivotData): void {
            $subjects->sync($pivotData);
        });

        return to_route('admin.mapel.index', ['tab' => 'urutan-rapor'])
            ->with('success', $successMessage);
    }

    public function updateKokurikulerTemplate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'template_kokurikuler' => ['present', 'nullable', 'string', 'max:5000'],
        ], [
            'template_kokurikuler.present' => 'Kolom templat kokurikuler wajib dikirim.',
            'template_kokurikuler.max' => 'Templat deskripsi kokurikuler tidak boleh lebih dari 5000 karakter.',
        ]);

        PengaturanSekolah::query()->findOrFail(1)->update($validated);

        return to_route('admin.mapel.index', ['tab' => 'kokurikuler'])
            ->with('success', 'Templat deskripsi kokurikuler berhasil diperbarui.');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_mapel' => ['required', 'string', 'max:255', Rule::unique('mata_pelajarans', 'kode_mapel')],
            'nama_mapel' => ['required', 'string', 'max:255'],
            'kelompok_mapel' => ['required', Rule::enum(KelompokMapel::class)],
        ], [
            'kode_mapel.required' => 'Kode mata pelajaran wajib diisi.',
            'kode_mapel.unique' => 'Kode mata pelajaran sudah digunakan.',
            'nama_mapel.required' => 'Nama mata pelajaran wajib diisi.',
        ]);

        MataPelajaran::create($validated);

        return $this->redirectToSubjectManagement($request)
            ->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function update(Request $request, MataPelajaran $mapel): RedirectResponse
    {
        $validated = $request->validate([
            'kode_mapel' => [
                'required',
                'string',
                'max:255',
                Rule::unique('mata_pelajarans', 'kode_mapel')->ignore($mapel),
            ],
            'nama_mapel' => ['required', 'string', 'max:255'],
            'kelompok_mapel' => ['required', Rule::enum(KelompokMapel::class)],
        ], [
            'kode_mapel.required' => 'Kode mata pelajaran wajib diisi.',
            'kode_mapel.unique' => 'Kode mata pelajaran sudah digunakan.',
            'nama_mapel.required' => 'Nama mata pelajaran wajib diisi.',
        ]);

        $mapel->update($validated);

        return $this->redirectToSubjectManagement($request)
            ->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy(Request $request, MataPelajaran $mapel): RedirectResponse
    {
        if (
            $mapel->jadwals()->exists()
            || $mapel->tugasMengajars()->exists()
            || $mapel->ujians()->exists()
            || $mapel->nilais()->exists()
            || $mapel->konsentrasiKeahlians()->exists()
            || $mapel->programKeahliansKelasX()->exists()
        ) {
            return back()->with('error', 'Mata pelajaran tidak dapat dihapus karena masih digunakan oleh jadwal, penugasan mengajar, ujian, nilai, atau pengaturan urutan rapor.');
        }

        $mapel->delete();

        return $this->redirectToSubjectManagement($request)
            ->with('success', 'Mata pelajaran berhasil dihapus.');
    }

    private function redirectToSubjectManagement(Request $request): RedirectResponse
    {
        $isKurikulumManager = $request->user()?->role === 'guru'
            && in_array(
                $request->user()?->guru?->jabatan_kurikulum,
                ['waka_kurikulum', 'asisten_waka_kurikulum'],
                true,
            );

        return to_route(
            'admin.mapel.index',
            $isKurikulumManager ? ['tab' => 'mapel'] : [],
        );
    }
}
