<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriBeasiswa;
use App\Models\Kelas;
use App\Models\PendaftaranSpmb;
use App\Models\PendaftaranSpmbTarget;
use App\Models\ProgramKeahlian;
use App\Models\Siswa;
use App\Models\SpmbContent;
use App\Models\TahunAjaran;
use App\Support\SpmbDocumentsPdf;
use App\Support\StudentIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpmbController extends Controller
{
    public function index(Request $request): Response
    {
        $tahunAjaranAktif = TahunAjaran::query()->where('is_aktif', true)->first();
        $tahunAjaranSemesterLain = $tahunAjaranAktif
            ? $this->sameYearOtherSemester($tahunAjaranAktif)
            : null;
        $filters = $request->validate([
            'program_keahlian_id' => ['nullable', 'integer', Rule::exists('program_keahlians', 'id')],
            'konsentrasi_keahlian_id' => [
                'nullable',
                'integer',
                Rule::exists('konsentrasi_keahlians', 'id')
                    ->where('program_keahlian_id', $request->input('program_keahlian_id')),
            ],
            'status_seleksi' => ['nullable', Rule::in(['pending', 'diterima', 'ditolak'])],
        ]);
        $query = PendaftaranSpmb::query()
            ->when(
                $filters['program_keahlian_id'] ?? null,
                fn ($query, $id) => $query->where('program_keahlian_id', $id),
            )
            ->when(
                $filters['konsentrasi_keahlian_id'] ?? null,
                fn ($query, $id) => $query->where('konsentrasi_keahlian_id', $id),
            )
            ->when(
                $filters['status_seleksi'] ?? null,
                fn ($query, $status) => $query->where('status_seleksi', $status),
            );
        $pendaftarans = (clone $query)
            ->with([
                'user:id,name,username,email,nik',
                'user.siswa',
                'user.siswa.kelas:id,nama_kelas',
                'user.siswa.kategoriBeasiswa:id,nama_beasiswa,is_afirmasi',
                'berkas:id,pendaftaran_spmb_id,path,caption,sort_order',
                'targets.kelas:id,nama_kelas',
                'kategoriBeasiswa:id,nama_beasiswa,is_afirmasi',
                'programKeahlian:id,kode_jurusan,nama_jurusan',
                'konsentrasiKeahlian:id,program_keahlian_id,kode_konsentrasi,nama_konsentrasi',
            ])
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();
        $pendaftarans->getCollection()->each(function (PendaftaranSpmb $pendaftaran): void {
            $pendaftaran->user?->makeVisible('nik');
            $pendaftaran->setAttribute('target_options', $this->targetDetails($pendaftaran));
            $pendaftaran->setRelation(
                'berkas',
                $pendaftaran->berkas->map(fn ($berkas): array => [
                    'id' => $berkas->id,
                    'caption' => $berkas->caption,
                    'url' => Storage::disk('public')->url($berkas->path),
                ]),
            );
        });
        $printPendaftarans = (clone $query)
            ->with([
                'user:id,name',
                'user.siswa:id,user_id,nama_lengkap,nisn',
                'programKeahlian:id,nama_jurusan',
                'konsentrasiKeahlian:id,nama_konsentrasi',
                'targets.kelas:id,nama_kelas',
            ])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (PendaftaranSpmb $pendaftaran): array => [
                'no_pendaftaran' => $pendaftaran->no_pendaftaran,
                'nama_lengkap' => $pendaftaran->user?->siswa?->nama_lengkap ?? $pendaftaran->user?->name,
                'nisn' => $pendaftaran->nisn ?? $pendaftaran->user?->siswa?->nisn,
                'asal_sekolah' => $pendaftaran->sekolah_asal ?? $pendaftaran->asal_sekolah,
                'program_keahlian' => $pendaftaran->programKeahlian?->nama_jurusan,
                'konsentrasi_keahlian' => $pendaftaran->konsentrasiKeahlian?->nama_konsentrasi,
                'tipe_program' => $pendaftaran->tipe_program,
                'status_seleksi' => $pendaftaran->status_seleksi,
                'targets' => $this->targetDetails($pendaftaran),
            ])
            ->values();

        return Inertia::render('Admin/Spmb/Index', [
            'pendaftarans' => $pendaftarans,
            'openPendaftaranId' => $request->integer('open') ?: null,
            'printPendaftarans' => $printPendaftarans,
            'filters' => [
                'program_keahlian_id' => (string) ($filters['program_keahlian_id'] ?? ''),
                'konsentrasi_keahlian_id' => (string) ($filters['konsentrasi_keahlian_id'] ?? ''),
                'status_seleksi' => $filters['status_seleksi'] ?? '',
            ],
            'programKeahlians' => ProgramKeahlian::query()
                ->with('konsentrasiKeahlians:id,program_keahlian_id,nama_konsentrasi')
                ->orderBy('nama_jurusan')
                ->get(['id', 'kode_jurusan', 'nama_jurusan']),
            'kategoriBeasiswas' => KategoriBeasiswa::query()
                ->orderBy('nama_beasiswa')
                ->get(['id', 'nama_beasiswa']),
            'fotoSiswaUrls' => $pendaftarans->getCollection()->mapWithKeys(
                fn (PendaftaranSpmb $pendaftaran): array => [
                    $pendaftaran->id => $pendaftaran->foto_siswa_path
                        ? Storage::disk('public')->url($pendaftaran->foto_siswa_path)
                        : null,
                ],
            ),
            'kelasOptions' => $tahunAjaranAktif
                ? $tahunAjaranAktif->kelas()
                    ->orderBy('nama_kelas')
                    ->get(['id', 'nama_kelas', 'program_keahlian_id', 'konsentrasi_keahlian_id'])
                : [],
            'fallbackKelasOptions' => $tahunAjaranSemesterLain
                ? $tahunAjaranSemesterLain->kelas()
                    ->orderBy('nama_kelas')
                    ->get(['id', 'nama_kelas', 'program_keahlian_id', 'konsentrasi_keahlian_id'])
                : [],
            'tahunAjaranAktif' => $tahunAjaranAktif
                ? [
                    'nama_tahun' => $tahunAjaranAktif->nama_tahun,
                    'semester' => $tahunAjaranAktif->semester,
                ]
                : null,
        ]);
    }

    public function update(Request $request, PendaftaranSpmb $spmb): RedirectResponse
    {
        if (! $request->filled('sekolah_asal') && $request->filled('asal_sekolah')) {
            $request->merge(['sekolah_asal' => $request->input('asal_sekolah')]);
        }

        $siswa = $spmb->user?->siswa;
        $spmb->loadMissing('targets');
        $hasSmkTarget = $spmb->targets->isEmpty() || $spmb->targets->contains('unit', 'smk');
        $identityRules = StudentIdentity::rules($siswa);
        unset($identityRules['nis']);
        $programRules = $hasSmkTarget
            ? [
                'program_keahlian_id' => [
                    'nullable',
                    'integer',
                    'required_with:konsentrasi_keahlian_id',
                    Rule::exists('program_keahlians', 'id'),
                ],
                'konsentrasi_keahlian_id' => [
                    'nullable',
                    'integer',
                    'required_with:program_keahlian_id',
                    Rule::exists('konsentrasi_keahlians', 'id')
                        ->where('program_keahlian_id', $request->input('program_keahlian_id')),
                ],
            ]
            : [
                'program_keahlian_id' => ['prohibited'],
                'konsentrasi_keahlian_id' => ['prohibited'],
            ];
        $validated = $request->validate([
            ...$identityRules,
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'sekolah_asal' => ['required', 'string', 'max:255'],
            'no_wa_wali' => ['required', 'string', 'max:30'],
            'kategori_daftar_ulang' => [
                'required',
                Rule::in(['reguler', 'pondok_pesantren_al_fiel_kesugihan']),
            ],
            ...$programRules,
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'sekolah_asal.required' => 'Asal sekolah wajib diisi.',
            'no_wa_wali.required' => 'Nomor WhatsApp wali wajib diisi.',
        ]);

        DB::transaction(function () use ($spmb, $validated): void {
            $pendaftaran = PendaftaranSpmb::query()->lockForUpdate()->findOrFail($spmb->id);
            abort_unless(
                ! $pendaftaran->targets()->where('status_seleksi', '<>', 'pending')->exists(),
                403,
                'Data pendaftar tidak dapat diubah setelah keputusan target ditetapkan.',
            );
            $user = $pendaftaran->user()->lockForUpdate()->firstOrFail();
            $siswa = Siswa::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();
            $profileAttributes = StudentIdentity::attributes($validated);
            unset($profileAttributes['nis']);
            $profileAttributes['nisn'] = array_key_exists('nisn', $validated)
                ? $validated['nisn']
                : $siswa->nisn;
            $programKeahlianId = $validated['program_keahlian_id'] ?? null;
            $konsentrasiKeahlianId = $validated['konsentrasi_keahlian_id'] ?? null;

            $pendaftaran->update([
                'asal_sekolah' => $validated['sekolah_asal'],
                'kategori_daftar_ulang' => $validated['kategori_daftar_ulang'],
                'program_keahlian_id' => $programKeahlianId,
                'konsentrasi_keahlian_id' => $konsentrasiKeahlianId,
                ...$profileAttributes,
            ]);
            $siswa->update([
                'kategori_daftar_ulang' => $validated['kategori_daftar_ulang'],
                'nama_lengkap' => $validated['nama_lengkap'],
                'no_wa_wali' => $validated['no_wa_wali'],
                'program_keahlian_id' => $programKeahlianId,
                'konsentrasi_keahlian_id' => $konsentrasiKeahlianId,
                ...$profileAttributes,
                'sekolah_asal' => $validated['sekolah_asal'],
            ]);
            $user->update(['name' => $validated['nama_lengkap']]);
        });

        return to_route('admin.spmb.index')->with('success', 'Data pendaftar SPMB berhasil diperbarui.');
    }

    public function destroy(PendaftaranSpmb $spmb): RedirectResponse
    {
        $filePaths = DB::transaction(function () use ($spmb): array {
            $pendaftaran = PendaftaranSpmb::query()->lockForUpdate()->findOrFail($spmb->id);
            $user = $pendaftaran->user()->lockForUpdate()->first();
            $siswa = $user?->siswa()->lockForUpdate()->first();
            $filePaths = array_values(array_unique(array_filter([
                $pendaftaran->berkas_path,
                $pendaftaran->foto_siswa_path,
                $siswa?->foto_siswa_path,
                ...$pendaftaran->berkas()->pluck('path')->all(),
            ])));

            if (! $user) {
                $pendaftaran->delete();
            } elseif (! $siswa || ($siswa->status_siswa === 'calon_spmb' && $siswa->kelas_id === null)) {
                $user->delete();
            } else {
                $pendaftaran->delete();
            }

            return $filePaths;
        });

        foreach ($filePaths as $filePath) {
            if (
                Storage::disk('public')->exists($filePath)
                && ! Storage::disk('public')->delete($filePath)
            ) {
                Log::warning('Berkas pendaftar SPMB gagal dihapus.', [
                    'pendaftaran_spmb_id' => $spmb->id,
                    'path' => $filePath,
                ]);
            }
        }

        return to_route('admin.spmb.index')->with('success', 'Data pendaftar SPMB berhasil dihapus.');
    }

    public function accept(Request $request, PendaftaranSpmb $spmb): RedirectResponse
    {
        abort_unless($spmb->status_seleksi === 'pending', 404);
        $spmb->loadMissing('targets');
        abort_if($spmb->targets->count() > 1, 409, 'Pendaftaran dengan beberapa target harus diproses per target.');
        abort_if($spmb->targets->first() && $spmb->targets->first()->unit !== 'smk', 409);

        $tahunAjaranAktif = TahunAjaran::query()->where('is_aktif', true)->first();

        if (! $tahunAjaranAktif) {
            return back()->with('error', 'Aktifkan tahun ajaran sebelum menerima pendaftar.');
        }

        $tahunAjaranKelas = $this->classYearWithEligibleClasses($spmb, $tahunAjaranAktif);
        $kelasIdRule = Rule::exists('kelas', 'id')
            ->where('tahun_ajaran_id', $tahunAjaranKelas->id);

        if ($spmb->program_keahlian_id) {
            $kelasIdRule = $kelasIdRule
                ->where('program_keahlian_id', $spmb->program_keahlian_id)
                ->where('konsentrasi_keahlian_id', $spmb->konsentrasi_keahlian_id);
        }

        $validated = $request->validate([
            'kelas_id' => [
                'required',
                'integer',
                $kelasIdRule,
            ],
            'kategori_daftar_ulang' => [
                'sometimes',
                'required',
                Rule::in(['reguler', 'pondok_pesantren_al_fiel_kesugihan']),
            ],
        ], [
            'kelas_id.required' => 'Kelas tujuan wajib dipilih.',
            'kelas_id.exists' => 'Kelas yang dipilih tidak sesuai dengan tahun ajaran dan pilihan keahlian pendaftar.',
        ]);

        DB::transaction(function () use ($spmb, $validated): void {
            $pendaftaran = PendaftaranSpmb::query()->lockForUpdate()->findOrFail($spmb->id);
            abort_unless($pendaftaran->status_seleksi === 'pending', 404);
            abort_if($pendaftaran->targets()->count() > 1, 409);
            $target = $this->legacySmkTarget($pendaftaran);
            abort_unless($target->unit === 'smk' && $target->status_seleksi === 'pending', 404);

            $siswa = Siswa::query()->where('user_id', $pendaftaran->user_id)->firstOrFail();
            abort_unless($siswa->status_siswa === 'calon_spmb', 404);
            $kelas = Kelas::query()->findOrFail($validated['kelas_id']);
            $tanggalDiterima = now()->toDateString();
            $studentIdentity = StudentIdentity::attributes($siswa->getAttributes());

            foreach (StudentIdentity::PROFILE_FIELDS as $field) {
                if ($pendaftaran->{$field} !== null) {
                    $studentIdentity[$field] = $pendaftaran->{$field};
                }
            }

            $studentIdentity['foto_siswa_path'] = $pendaftaran->foto_siswa_path ?? $siswa->foto_siswa_path;
            $studentIdentity['diterima_di_kelas'] = $kelas->nama_kelas;
            $studentIdentity['tanggal_diterima'] = $tanggalDiterima;
            $kategoriDaftarUlang = $validated['kategori_daftar_ulang']
                ?? $pendaftaran->kategori_daftar_ulang
                ?? 'reguler';

            $siswa->update([
                'kelas_id' => $validated['kelas_id'],
                'program_keahlian_id' => $pendaftaran->program_keahlian_id,
                'konsentrasi_keahlian_id' => $pendaftaran->konsentrasi_keahlian_id,
                'status_siswa' => 'aktif',
                'kategori_daftar_ulang' => $kategoriDaftarUlang,
                ...$studentIdentity,
            ]);
            $pendaftaran->update([
                'status_seleksi' => 'diterima',
                'kategori_daftar_ulang' => $kategoriDaftarUlang,
                'diterima_at' => now(),
                'notifikasi_penerimaan_dilihat' => false,
                'diterima_di_kelas' => $kelas->nama_kelas,
                'tanggal_diterima' => $tanggalDiterima,
            ]);
            $target->update([
                'kelas_id' => $kelas->id,
                'status_seleksi' => 'diterima',
                'kategori_daftar_ulang' => $kategoriDaftarUlang,
                'diterima_at' => now(),
                'notifikasi_penerimaan_dilihat' => false,
            ]);
            $this->syncOverallStatus($pendaftaran);
        });

        return to_route('admin.spmb.index')->with('success', 'Pendaftar berhasil diterima.');
    }

    public function reject(PendaftaranSpmb $spmb): RedirectResponse
    {
        abort_unless($spmb->status_seleksi === 'pending', 404);
        $spmb->loadMissing('targets');
        abort_if($spmb->targets->count() > 1, 409, 'Pendaftaran dengan beberapa target harus diproses per target.');
        abort_if($spmb->targets->first() && $spmb->targets->first()->unit !== 'smk', 409);

        DB::transaction(function () use ($spmb): void {
            $pendaftaran = PendaftaranSpmb::query()->lockForUpdate()->findOrFail($spmb->id);
            abort_unless($pendaftaran->status_seleksi === 'pending', 404);
            $target = $this->legacySmkTarget($pendaftaran);
            abort_unless($target->unit === 'smk' && $target->status_seleksi === 'pending', 404);
            $target->update(['status_seleksi' => 'ditolak']);
            $this->syncOverallStatus($pendaftaran);
        });

        return to_route('admin.spmb.index')->with('success', 'Status pendaftar berhasil diperbarui.');
    }

    public function acceptTarget(
        Request $request,
        PendaftaranSpmb $spmb,
        PendaftaranSpmbTarget $target,
    ): RedirectResponse {
        abort_unless($target->pendaftaran_spmb_id === $spmb->id, 404);
        abort_unless($target->status_seleksi === 'pending', 404);

        $kelasIdRule = null;
        if ($target->unit === 'smk') {
            $tahunAjaranAktif = TahunAjaran::query()->where('is_aktif', true)->first();

            if (! $tahunAjaranAktif) {
                return back()->with('error', 'Aktifkan tahun ajaran sebelum menerima target SMK.');
            }

            $tahunAjaranKelas = $this->classYearWithEligibleClasses($spmb, $tahunAjaranAktif);
            $kelasIdRule = Rule::exists('kelas', 'id')
                ->where('tahun_ajaran_id', $tahunAjaranKelas->id);

            if ($spmb->program_keahlian_id) {
                $kelasIdRule = $kelasIdRule
                    ->where('program_keahlian_id', $spmb->program_keahlian_id)
                    ->where('konsentrasi_keahlian_id', $spmb->konsentrasi_keahlian_id);
            }
        }

        $validated = $request->validate([
            'kelas_id' => $target->unit === 'smk'
                ? ['required', 'integer', $kelasIdRule]
                : ['prohibited'],
            'kategori_daftar_ulang' => [
                'required',
                Rule::in(array_keys(PendaftaranSpmbTarget::CATEGORIES)),
            ],
        ], [
            'kelas_id.required' => 'Kelas tujuan wajib dipilih untuk target SMK.',
            'kelas_id.exists' => 'Kelas yang dipilih tidak sesuai dengan tahun ajaran dan pilihan keahlian pendaftar.',
        ]);

        DB::transaction(function () use ($spmb, $target, $validated): void {
            $pendaftaran = PendaftaranSpmb::query()->lockForUpdate()->findOrFail($spmb->id);
            $lockedTarget = $pendaftaran->targets()->lockForUpdate()->findOrFail($target->id);
            abort_unless($lockedTarget->status_seleksi === 'pending', 404);

            if ($lockedTarget->unit === 'smk') {
                $siswa = Siswa::query()
                    ->where('user_id', $pendaftaran->user_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                abort_unless($siswa->status_siswa === 'calon_spmb', 404);

                $kelas = Kelas::query()->findOrFail($validated['kelas_id']);
                $tanggalDiterima = now()->toDateString();
                $studentIdentity = StudentIdentity::attributes($siswa->getAttributes());

                foreach (StudentIdentity::PROFILE_FIELDS as $field) {
                    if ($pendaftaran->{$field} !== null) {
                        $studentIdentity[$field] = $pendaftaran->{$field};
                    }
                }

                $studentIdentity['foto_siswa_path'] = $pendaftaran->foto_siswa_path ?? $siswa->foto_siswa_path;
                $studentIdentity['diterima_di_kelas'] = $kelas->nama_kelas;
                $studentIdentity['tanggal_diterima'] = $tanggalDiterima;
                $siswa->update([
                    'kelas_id' => $kelas->id,
                    'program_keahlian_id' => $pendaftaran->program_keahlian_id,
                    'konsentrasi_keahlian_id' => $pendaftaran->konsentrasi_keahlian_id,
                    'status_siswa' => 'aktif',
                    'kategori_daftar_ulang' => $validated['kategori_daftar_ulang'],
                    ...$studentIdentity,
                ]);
                $pendaftaran->update([
                    'diterima_di_kelas' => $kelas->nama_kelas,
                    'tanggal_diterima' => $tanggalDiterima,
                ]);
            }

            $lockedTarget->update([
                'kelas_id' => $validated['kelas_id'] ?? null,
                'status_seleksi' => 'diterima',
                'kategori_daftar_ulang' => $validated['kategori_daftar_ulang'],
                'diterima_at' => now(),
                'notifikasi_penerimaan_dilihat' => false,
            ]);
            $this->syncOverallStatus($pendaftaran);
        });

        return to_route('admin.spmb.index')->with('success', 'Target pendaftaran berhasil diterima.');
    }

    public function rejectTarget(
        PendaftaranSpmb $spmb,
        PendaftaranSpmbTarget $target,
    ): RedirectResponse {
        abort_unless($target->pendaftaran_spmb_id === $spmb->id, 404);
        abort_unless($target->status_seleksi === 'pending', 404);

        DB::transaction(function () use ($spmb, $target): void {
            $pendaftaran = PendaftaranSpmb::query()->lockForUpdate()->findOrFail($spmb->id);
            $lockedTarget = $pendaftaran->targets()->lockForUpdate()->findOrFail($target->id);
            abort_unless($lockedTarget->status_seleksi === 'pending', 404);
            $lockedTarget->update(['status_seleksi' => 'ditolak']);
            $this->syncOverallStatus($pendaftaran);
        });

        return to_route('admin.spmb.index')->with('success', 'Status target pendaftaran berhasil diperbarui.');
    }

    public function download(PendaftaranSpmb $spmb): StreamedResponse
    {
        abort_unless($spmb->berkas_path && Storage::disk('public')->exists($spmb->berkas_path), 404);

        return Storage::disk('public')->download($spmb->berkas_path);
    }

    public function downloadDocumentsPdf(PendaftaranSpmb $spmb, SpmbDocumentsPdf $pdf): StreamedResponse
    {
        $documents = $spmb->berkas()->get();
        abort_unless($documents->isNotEmpty(), 404);

        foreach ($documents as $document) {
            abort_unless(Storage::disk('public')->exists($document->path), 404);
        }

        $spmb->loadMissing('user.siswa');
        $contents = $pdf->generate($spmb, $documents->all());
        $filename = Str::slug($spmb->no_pendaftaran).'-berkas.pdf';

        return response()->streamDownload(
            static function () use ($contents): void {
                echo $contents;
            },
            $filename,
            ['Content-Type' => 'application/pdf'],
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function targetDetails(PendaftaranSpmb $pendaftaran): array
    {
        $targets = $pendaftaran->targets;

        if ($targets->isEmpty()) {
            return [[
                'id' => null,
                'unit' => 'smk',
                'unit_label' => SpmbContent::UNITS['smk']['name'],
                'no_pendaftaran' => $pendaftaran->no_pendaftaran,
                'status_seleksi' => $pendaftaran->status_seleksi,
                'kategori_daftar_ulang' => $pendaftaran->kategori_daftar_ulang ?? 'reguler',
                'diterima_at' => $pendaftaran->diterima_at?->toIso8601String(),
                'notifikasi_penerimaan_dilihat' => $pendaftaran->notifikasi_penerimaan_dilihat,
                'kelas' => $pendaftaran->diterima_di_kelas,
            ]];
        }

        return $targets->map(fn (PendaftaranSpmbTarget $target): array => [
            'id' => $target->id,
            'unit' => $target->unit,
            'unit_label' => SpmbContent::UNITS[$target->unit]['name'],
            'no_pendaftaran' => $target->no_pendaftaran,
            'status_seleksi' => $target->status_seleksi,
            'kategori_daftar_ulang' => $target->kategori_daftar_ulang,
            'diterima_at' => $target->diterima_at?->toIso8601String(),
            'notifikasi_penerimaan_dilihat' => $target->notifikasi_penerimaan_dilihat,
            'kelas' => $target->kelas?->nama_kelas,
        ])->all();
    }

    private function classYearWithEligibleClasses(
        PendaftaranSpmb $pendaftaran,
        TahunAjaran $tahunAjaranAktif,
    ): TahunAjaran {
        if ($this->hasEligibleClasses($pendaftaran, $tahunAjaranAktif)) {
            return $tahunAjaranAktif;
        }

        $tahunAjaranSemesterLain = $this->sameYearOtherSemester($tahunAjaranAktif);

        return $tahunAjaranSemesterLain
            && $this->hasEligibleClasses($pendaftaran, $tahunAjaranSemesterLain)
                ? $tahunAjaranSemesterLain
                : $tahunAjaranAktif;
    }

    private function hasEligibleClasses(PendaftaranSpmb $pendaftaran, TahunAjaran $tahunAjaran): bool
    {
        $query = $tahunAjaran->kelas();

        if ($pendaftaran->program_keahlian_id) {
            $query->where('program_keahlian_id', $pendaftaran->program_keahlian_id)
                ->where('konsentrasi_keahlian_id', $pendaftaran->konsentrasi_keahlian_id);
        }

        return $query->exists();
    }

    private function sameYearOtherSemester(TahunAjaran $tahunAjaran): ?TahunAjaran
    {
        return TahunAjaran::query()
            ->where('nama_tahun', $tahunAjaran->nama_tahun)
            ->where('semester', $tahunAjaran->semester === 'genap' ? 'ganjil' : 'genap')
            ->first();
    }

    private function legacySmkTarget(PendaftaranSpmb $pendaftaran): PendaftaranSpmbTarget
    {
        return $pendaftaran->targets()->first() ?? $pendaftaran->targets()->create([
            'unit' => 'smk',
            'no_pendaftaran' => $pendaftaran->no_pendaftaran,
            'status_seleksi' => $pendaftaran->status_seleksi,
            'kategori_daftar_ulang' => $pendaftaran->kategori_daftar_ulang ?? 'reguler',
            'diterima_at' => $pendaftaran->diterima_at,
            'notifikasi_penerimaan_dilihat' => $pendaftaran->notifikasi_penerimaan_dilihat ?? false,
        ]);
    }

    private function syncOverallStatus(PendaftaranSpmb $pendaftaran): void
    {
        $targets = $pendaftaran->targets()->orderBy('id')->get();
        $acceptedTargets = $targets->where('status_seleksi', 'diterima');
        $hasPendingTargets = $targets->contains('status_seleksi', 'pending');
        $firstAcceptedTarget = $acceptedTargets->first();

        $pendaftaran->update([
            'status_seleksi' => $hasPendingTargets
                ? 'pending'
                : ($acceptedTargets->isNotEmpty() ? 'diterima' : 'ditolak'),
            'kategori_daftar_ulang' => $firstAcceptedTarget?->kategori_daftar_ulang
                ?? $pendaftaran->kategori_daftar_ulang
                ?? 'reguler',
            'diterima_at' => $firstAcceptedTarget?->diterima_at,
            'notifikasi_penerimaan_dilihat' => $acceptedTargets->isNotEmpty()
                && $acceptedTargets->every(fn (PendaftaranSpmbTarget $target): bool => $target->notifikasi_penerimaan_dilihat),
        ]);
    }
}
