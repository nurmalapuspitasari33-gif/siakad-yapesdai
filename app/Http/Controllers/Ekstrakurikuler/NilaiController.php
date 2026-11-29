<?php

namespace App\Http\Controllers\Ekstrakurikuler;

use App\Http\Controllers\Controller;
use App\Models\CatatanRapor;
use App\Models\Ekstrakurikuler as EkstrakurikulerModel;
use App\Models\Kelas;
use App\Models\PenugasanPembinaEkstra;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class NilaiController extends Controller
{
    private const PREDICATES = ['Sangat Baik', 'Baik', 'Cukup', 'Kurang'];

    public function index(Request $request): Response
    {
        $user = $request->user();
        $tahunAjaran = TahunAjaran::query()->where('is_aktif', true)->first();
        $assignmentQuery = PenugasanPembinaEkstra::query()->where('user_id', $user->id);

        if ($tahunAjaran) {
            $assignmentQuery->where('tahun_ajaran_id', $tahunAjaran->id);
        } else {
            $assignmentQuery->whereRaw('1 = 0');
        }

        $ekstrakurikulers = $assignmentQuery
            ->with('ekstrakurikuler:id,nama_ekstra,is_aktif')
            ->get()
            ->pluck('ekstrakurikuler')
            ->filter(fn (EkstrakurikulerModel $ekstrakurikuler): bool => $ekstrakurikuler->is_aktif)
            ->unique('id')
            ->values();
        $kelasOptions = $tahunAjaran
            ? Kelas::query()
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->whereBetween('tingkat', [10, 12])
                ->orderBy('tingkat')
                ->orderBy('nama_kelas')
                ->get(['id', 'nama_kelas', 'tingkat'])
            : collect();
        $filters = $request->validate([
            'mode' => ['nullable', Rule::in(['kelas', 'siswa'])],
            'ekstrakurikuler_id' => ['nullable', 'integer'],
            'kelas_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $mode = $filters['mode'] ?? 'kelas';
        $selectedEkstrakurikulerId = $filters['ekstrakurikuler_id'] ?? $ekstrakurikulers->first()?->id;
        $ekstrakurikuler = $ekstrakurikulers->firstWhere('id', (int) $selectedEkstrakurikulerId);

        if ($selectedEkstrakurikulerId && ! $ekstrakurikuler) {
            abort(404);
        }

        $selectedKelasId = $filters['kelas_id'] ?? $kelasOptions->first()?->id;

        if ($selectedKelasId && ! $kelasOptions->contains('id', (int) $selectedKelasId)) {
            abort(404);
        }

        $siswas = $mode === 'kelas' && $tahunAjaran && $ekstrakurikuler && $selectedKelasId
            ? Siswa::query()
                ->where('kelas_id', $selectedKelasId)
                ->where('status_siswa', 'aktif')
                ->with([
                    'kelas:id,nama_kelas',
                    'catatanRapors' => fn ($query) => $query
                        ->where('tahun_ajaran_id', $tahunAjaran->id),
                ])
                ->orderBy('nama_lengkap')
                ->get()
                ->map(fn (Siswa $siswa): array => $this->studentRow($siswa, $ekstrakurikuler->nama_ekstra))
            : collect();
        $members = collect();
        $studentOptions = collect();
        $search = trim((string) ($filters['search'] ?? ''));

        if ($mode === 'siswa' && $tahunAjaran && $ekstrakurikuler) {
            $memberNotes = $this->memberNotes($tahunAjaran->id, $ekstrakurikuler->nama_ekstra);
            $members = $memberNotes
                ->map(function (CatatanRapor $catatan) use ($ekstrakurikuler): ?array {
                    $siswa = $catatan->siswa;
                    $slot = $siswa ? $this->matchingSlot($catatan, $ekstrakurikuler->nama_ekstra) : null;

                    if (! $siswa || ! $slot) {
                        return null;
                    }

                    return [
                        'id' => $siswa->id,
                        'nama_lengkap' => $siswa->nama_lengkap,
                        'nisn' => $siswa->nisn,
                        'nama_kelas' => $siswa->kelas?->nama_kelas,
                        'predikat' => $slot['predikat'],
                    ];
                })
                ->filter()
                ->values();
            $memberIds = $members->pluck('id');

            if ($search !== '') {
                $studentOptions = Siswa::query()
                    ->where('status_siswa', 'aktif')
                    ->whereHas('kelas', fn ($query) => $query
                        ->where('tahun_ajaran_id', $tahunAjaran->id)
                        ->whereBetween('tingkat', [10, 12]))
                    ->when($memberIds->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $memberIds))
                    ->where(fn ($query) => $query
                        ->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%"))
                    ->with('kelas:id,nama_kelas')
                    ->orderBy('nama_lengkap')
                    ->limit(50)
                    ->get(['id', 'kelas_id', 'nisn', 'nama_lengkap'])
                    ->map(fn (Siswa $siswa): array => [
                        'id' => $siswa->id,
                        'nama_lengkap' => $siswa->nama_lengkap,
                        'nisn' => $siswa->nisn,
                        'nama_kelas' => $siswa->kelas?->nama_kelas,
                    ]);
            }
        }

        return Inertia::render('Ekstrakurikuler/Nilai/Index', [
            'tahunAjaran' => $tahunAjaran ? [
                'id' => $tahunAjaran->id,
                'nama_tahun' => $tahunAjaran->nama_tahun,
                'semester' => $tahunAjaran->semester,
            ] : null,
            'ekstrakurikulers' => $ekstrakurikulers->map(fn (EkstrakurikulerModel $ekstrakurikuler): array => [
                'id' => $ekstrakurikuler->id,
                'nama_ekstra' => $ekstrakurikuler->nama_ekstra,
            ]),
            'kelasOptions' => $kelasOptions->map(fn (Kelas $kelas): array => [
                'id' => $kelas->id,
                'nama_kelas' => $kelas->nama_kelas,
                'tingkat' => $kelas->tingkat,
            ]),
            'filters' => [
                'mode' => $mode,
                'ekstrakurikuler_id' => (string) ($selectedEkstrakurikulerId ?? ''),
                'kelas_id' => (string) ($selectedKelasId ?? ''),
                'search' => $search,
            ],
            'siswas' => $siswas,
            'members' => $members,
            'studentOptions' => $studentOptions,
            'predicates' => self::PREDICATES,
        ]);
    }

    public function storeClass(Request $request): RedirectResponse
    {
        $tahunAjaran = $this->activeYear();
        $validated = $request->validate([
            'ekstrakurikuler_id' => ['required', 'integer'],
            'kelas_id' => [
                'required',
                'integer',
                Rule::exists('kelas', 'id')->where('tahun_ajaran_id', $tahunAjaran->id),
            ],
            'nilai' => ['required', 'array', 'min:1'],
            'nilai.*.siswa_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('siswas', 'id')
                    ->where('kelas_id', $request->input('kelas_id'))
                    ->where('status_siswa', 'aktif'),
            ],
            'nilai.*.predikat' => ['nullable', Rule::in(self::PREDICATES)],
        ]);
        $ekstrakurikuler = $this->assignedEkstrakurikuler(
            $request->user()->id,
            (int) $validated['ekstrakurikuler_id'],
            $tahunAjaran->id,
        );
        $classIsAssignedToYear = Kelas::query()
            ->whereKey($validated['kelas_id'])
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->whereBetween('tingkat', [10, 12])
            ->exists();
        abort_unless($classIsAssignedToYear, 404);

        DB::transaction(function () use ($validated, $ekstrakurikuler, $tahunAjaran): void {
            foreach ($validated['nilai'] as $row) {
                if (blank($row['predikat'] ?? null)) {
                    continue;
                }

                $this->savePredicate(
                    (int) $row['siswa_id'],
                    $tahunAjaran->id,
                    $ekstrakurikuler->nama_ekstra,
                    $row['predikat'],
                );
            }
        });

        return to_route('ekstrakurikuler.input-nilai.index', [
            'mode' => 'kelas',
            'ekstrakurikuler_id' => $ekstrakurikuler->id,
            'kelas_id' => $validated['kelas_id'],
        ])->with('success', 'Nilai ekstrakurikuler kelas berhasil disimpan.');
    }

    public function storeMember(Request $request): RedirectResponse
    {
        $tahunAjaran = $this->activeYear();
        $validated = $request->validate([
            'ekstrakurikuler_id' => ['required', 'integer'],
            'siswa_id' => ['required', 'integer', Rule::exists('siswas', 'id')->where('status_siswa', 'aktif')],
            'predikat' => ['required', Rule::in(self::PREDICATES)],
        ]);
        $ekstrakurikuler = $this->assignedEkstrakurikuler(
            $request->user()->id,
            (int) $validated['ekstrakurikuler_id'],
            $tahunAjaran->id,
        );
        $siswa = Siswa::query()
            ->whereKey($validated['siswa_id'])
            ->where('status_siswa', 'aktif')
            ->whereHas('kelas', fn ($query) => $query
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->whereBetween('tingkat', [10, 12]))
            ->firstOrFail();

        DB::transaction(fn () => $this->savePredicate(
            $siswa->id,
            $tahunAjaran->id,
            $ekstrakurikuler->nama_ekstra,
            $validated['predikat'],
        ));

        return to_route('ekstrakurikuler.input-nilai.index', [
            'mode' => 'siswa',
            'ekstrakurikuler_id' => $ekstrakurikuler->id,
        ])->with('success', 'Anggota dan predikat ekstrakurikuler berhasil disimpan.');
    }

    public function destroyMember(Request $request, Siswa $siswa): RedirectResponse
    {
        $tahunAjaran = $this->activeYear();
        $validated = $request->validate([
            'ekstrakurikuler_id' => ['required', 'integer'],
        ]);
        $ekstrakurikuler = $this->assignedEkstrakurikuler(
            $request->user()->id,
            (int) $validated['ekstrakurikuler_id'],
            $tahunAjaran->id,
        );

        DB::transaction(function () use ($siswa, $tahunAjaran, $ekstrakurikuler): void {
            $catatan = CatatanRapor::query()
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->where('siswa_id', $siswa->id)
                ->lockForUpdate()
                ->firstOrFail();
            $matchedSlots = [];

            foreach (range(1, 4) as $slot) {
                if ($catatan->{"ekstra_{$slot}_nama"} === $ekstrakurikuler->nama_ekstra) {
                    $matchedSlots[] = $slot;
                }
            }

            abort_if($matchedSlots === [], 404);

            foreach ($matchedSlots as $slot) {
                $catatan->setAttribute("ekstra_{$slot}_nama", null);
                $catatan->setAttribute("ekstra_{$slot}_ket", null);
            }

            $catatan->save();
        });

        return to_route('ekstrakurikuler.input-nilai.index', [
            'mode' => 'siswa',
            'ekstrakurikuler_id' => $ekstrakurikuler->id,
        ])->with('success', 'Siswa berhasil dihapus dari daftar ekstrakurikuler.');
    }

    private function activeYear(): TahunAjaran
    {
        return TahunAjaran::query()->where('is_aktif', true)->firstOrFail();
    }

    private function assignedEkstrakurikuler(int $userId, int $ekstrakurikulerId, int $tahunAjaranId): EkstrakurikulerModel
    {
        $assignment = PenugasanPembinaEkstra::query()
            ->where('user_id', $userId)
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->where('ekstrakurikuler_id', $ekstrakurikulerId)
            ->with('ekstrakurikuler')
            ->firstOrFail();

        abort_unless($assignment->ekstrakurikuler?->is_aktif, 404);

        return $assignment->ekstrakurikuler;
    }

    /**
     * @return EloquentCollection<int, CatatanRapor>
     */
    private function memberNotes(int $tahunAjaranId, string $namaEkstra): EloquentCollection
    {
        return CatatanRapor::query()
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->where(function ($query) use ($namaEkstra): void {
                foreach (range(1, 4) as $slot) {
                    $query->orWhere("ekstra_{$slot}_nama", $namaEkstra);
                }
            })
            ->whereHas('siswa', fn ($query) => $query
                ->where('status_siswa', 'aktif')
                ->whereHas('kelas', fn ($query) => $query
                    ->where('tahun_ajaran_id', $tahunAjaranId)
                    ->whereBetween('tingkat', [10, 12])))
            ->with([
                'siswa:id,kelas_id,nisn,nama_lengkap',
                'siswa.kelas:id,nama_kelas',
            ])
            ->get();
    }

    /**
     * @return array{id: int, nama_lengkap: string, nisn: ?string, nama_kelas: ?string, predikat: string, sudah_input: bool}
     */
    private function studentRow(Siswa $siswa, string $namaEkstra): array
    {
        $catatan = $siswa->catatanRapors->first();
        $slot = $catatan ? $this->matchingSlot($catatan, $namaEkstra) : null;

        return [
            'id' => $siswa->id,
            'nama_lengkap' => $siswa->nama_lengkap,
            'nisn' => $siswa->nisn,
            'nama_kelas' => $siswa->kelas?->nama_kelas,
            'predikat' => $slot['predikat'] ?? '',
            'sudah_input' => $slot !== null,
        ];
    }

    /**
     * @return array{slot: int, predikat: string}|null
     */
    private function matchingSlot(CatatanRapor $catatan, string $namaEkstra): ?array
    {
        foreach (range(1, 4) as $slot) {
            if ($catatan->{"ekstra_{$slot}_nama"} === $namaEkstra) {
                return [
                    'slot' => $slot,
                    'predikat' => (string) ($catatan->{"ekstra_{$slot}_ket"} ?? ''),
                ];
            }
        }

        return null;
    }

    private function savePredicate(int $siswaId, int $tahunAjaranId, string $namaEkstra, string $predikat): void
    {
        $catatan = CatatanRapor::query()
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->where('siswa_id', $siswaId)
            ->lockForUpdate()
            ->first();

        if (! $catatan) {
            $catatan = new CatatanRapor([
                'tahun_ajaran_id' => $tahunAjaranId,
                'siswa_id' => $siswaId,
            ]);
        }

        $matchingSlots = [];
        $emptySlots = [];

        foreach (range(1, 4) as $slot) {
            $name = $catatan->{"ekstra_{$slot}_nama"};

            if ($name === $namaEkstra) {
                $matchingSlots[] = $slot;
            } elseif (blank($name)) {
                $emptySlots[] = $slot;
            }
        }

        $slotToUpdate = $matchingSlots[0] ?? $emptySlots[0] ?? null;

        if ($slotToUpdate === null) {
            throw ValidationException::withMessages([
                'nilai' => 'Semua empat slot ekstrakurikuler rapor sudah terisi untuk siswa ini.',
            ]);
        }

        foreach ($matchingSlots as $slot) {
            if ($slot !== $slotToUpdate) {
                $catatan->setAttribute("ekstra_{$slot}_nama", null);
                $catatan->setAttribute("ekstra_{$slot}_ket", null);
            }
        }

        $catatan->setAttribute("ekstra_{$slotToUpdate}_nama", $namaEkstra);
        $catatan->setAttribute("ekstra_{$slotToUpdate}_ket", $predikat);
        $catatan->save();
    }
}
