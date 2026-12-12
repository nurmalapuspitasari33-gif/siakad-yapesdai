<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\NilaiPkl;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Support\PklLearningObjectives;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class LaporanController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $tahunAjaranId = $this->validatedYearFilter($request);

        return Inertia::render('Admin/Laporan/Index', [
            'tahunAjaranOptions' => TahunAjaran::query()
                ->orderByDesc('nama_tahun')
                ->orderBy('semester')
                ->get(['id', 'nama_tahun', 'semester', 'is_aktif']),
            'filters' => [
                'tahun_ajaran_id' => $tahunAjaranId === null ? '' : (string) $tahunAjaranId,
            ],
            'laporanKeuangan' => $this->financialReport($tahunAjaranId),
            'demografiSiswa' => $this->studentDemographicsReport($tahunAjaranId),
            'monitoringNilai' => $this->gradeCompletenessReport($tahunAjaranId),
            'monitoringNilaiPesantren' => $this->pesantrenGradeReport($tahunAjaranId),
            'monitoringPresensiJurnal' => $this->attendanceJournalReport($tahunAjaranId),
            'monitoringPkl' => $this->pklReport($tahunAjaranId),
            'monitoringSholat' => $this->prayerAttendanceReport($tahunAjaranId),
            'monitoringUjian' => $this->examReport($tahunAjaranId),
            'monitoringRapor' => $this->reportReadiness($tahunAjaranId),
        ]);
    }

    private function validatedYearFilter(Request $request): ?int
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => ['sometimes', 'nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
        ]);

        $tahunAjaranId = $request->query->has('tahun_ajaran_id')
            ? ($validated['tahun_ajaran_id'] ?? null)
            : TahunAjaran::query()->where('is_aktif', true)->value('id');

        return $tahunAjaranId === null ? null : (int) $tahunAjaranId;
    }

    /**
     * @return array<int, array{
     *     kelas_id: int,
     *     nama_kelas: string,
     *     jumlah_siswa: int,
     *     total_tagihan: float,
     *     total_terbayar: float,
     *     total_tunggakan: float,
     *     persentase_pelunasan: float
     * }>
     */
    private function financialReport(?int $tahunAjaranId): array
    {
        return DB::table('kelas')
            ->leftJoin('siswas', function (JoinClause $join): void {
                $join->on('siswas.kelas_id', '=', 'kelas.id')
                    ->where('siswas.status_siswa', '=', 'aktif');
            })
            ->leftJoin('tagihans', 'tagihans.siswa_id', '=', 'siswas.id')
            ->when($tahunAjaranId !== null, fn (QueryBuilder $query) => $query
                ->where('kelas.tahun_ajaran_id', $tahunAjaranId))
            ->select('kelas.id as kelas_id', 'kelas.nama_kelas')
            ->selectRaw('COUNT(DISTINCT siswas.id) as jumlah_siswa')
            ->selectRaw('COALESCE(SUM(tagihans.nominal), 0) as total_tagihan')
            ->selectRaw("COALESCE(SUM(CASE WHEN tagihans.status_bayar = 'lunas' THEN tagihans.nominal ELSE 0 END), 0) as total_terbayar")
            ->selectRaw("COALESCE(SUM(CASE WHEN tagihans.status_bayar = 'belum_lunas' THEN tagihans.nominal ELSE 0 END), 0) as total_tunggakan")
            ->groupBy('kelas.id', 'kelas.nama_kelas')
            ->orderBy('kelas.nama_kelas')
            ->get()
            ->map(static function (object $row): array {
                $totalTagihan = (float) $row->total_tagihan;
                $totalTerbayar = (float) $row->total_terbayar;

                return [
                    'kelas_id' => (int) $row->kelas_id,
                    'nama_kelas' => $row->nama_kelas,
                    'jumlah_siswa' => (int) $row->jumlah_siswa,
                    'total_tagihan' => $totalTagihan,
                    'total_terbayar' => $totalTerbayar,
                    'total_tunggakan' => (float) $row->total_tunggakan,
                    'persentase_pelunasan' => $totalTagihan > 0
                        ? round($totalTerbayar / $totalTagihan * 100, 2)
                        : 0.0,
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array{
     *     program_keahlian: string,
     *     konsentrasi_keahlian: string,
     *     jumlah_aktif: int,
     *     laki_laki: int,
     *     perempuan: int,
     *     reguler: int,
     *     santri_internal: int,
     *     santri_eksternal: int,
     *     beasiswa: int,
     *     afirmasi: int
     * }>
     */
    private function studentDemographicsReport(?int $tahunAjaranId): array
    {
        $rows = DB::table('siswas')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswas.kelas_id')
            ->leftJoin('program_keahlians', 'program_keahlians.id', '=', 'siswas.program_keahlian_id')
            ->leftJoin('konsentrasi_keahlians', 'konsentrasi_keahlians.id', '=', 'siswas.konsentrasi_keahlian_id')
            ->leftJoin('kategori_beasiswas', 'kategori_beasiswas.id', '=', 'siswas.kategori_beasiswa_id')
            ->where('siswas.status_siswa', 'aktif')
            ->when($tahunAjaranId !== null, fn (QueryBuilder $query) => $query
                ->where('kelas.tahun_ajaran_id', $tahunAjaranId))
            ->select('siswas.program_keahlian_id', 'siswas.konsentrasi_keahlian_id')
            ->selectRaw("COALESCE(program_keahlians.nama_jurusan, 'Belum ditentukan') as program_keahlian")
            ->selectRaw("COALESCE(konsentrasi_keahlians.nama_konsentrasi, 'Belum ditentukan') as konsentrasi_keahlian")
            ->selectRaw('COUNT(siswas.id) as jumlah_aktif')
            ->selectRaw("SUM(CASE WHEN siswas.jenis_kelamin = 'L' THEN 1 ELSE 0 END) as laki_laki")
            ->selectRaw("SUM(CASE WHEN siswas.jenis_kelamin = 'P' THEN 1 ELSE 0 END) as perempuan")
            ->selectRaw("SUM(CASE WHEN siswas.tipe_program = 'reguler' THEN 1 ELSE 0 END) as reguler")
            ->selectRaw("SUM(CASE WHEN siswas.tipe_program = 'santri_internal' THEN 1 ELSE 0 END) as santri_internal")
            ->selectRaw("SUM(CASE WHEN siswas.tipe_program = 'santri_eksternal' THEN 1 ELSE 0 END) as santri_eksternal")
            ->selectRaw('SUM(CASE WHEN siswas.kategori_beasiswa_id IS NOT NULL THEN 1 ELSE 0 END) as beasiswa')
            ->selectRaw('SUM(CASE WHEN kategori_beasiswas.is_afirmasi = 1 THEN 1 ELSE 0 END) as afirmasi')
            ->groupBy(
                'siswas.program_keahlian_id',
                'program_keahlians.nama_jurusan',
                'siswas.konsentrasi_keahlian_id',
                'konsentrasi_keahlians.nama_konsentrasi',
            )
            ->orderBy('program_keahlians.nama_jurusan')
            ->orderBy('konsentrasi_keahlians.nama_konsentrasi')
            ->get()
            ->map(static fn (object $row): array => [
                'program_keahlian_id' => $row->program_keahlian_id === null ? null : (int) $row->program_keahlian_id,
                'konsentrasi_keahlian_id' => $row->konsentrasi_keahlian_id === null ? null : (int) $row->konsentrasi_keahlian_id,
                'program_keahlian' => $row->program_keahlian,
                'konsentrasi_keahlian' => $row->konsentrasi_keahlian,
                'jumlah_aktif' => (int) $row->jumlah_aktif,
                'laki_laki' => (int) $row->laki_laki,
                'perempuan' => (int) $row->perempuan,
                'reguler' => (int) $row->reguler,
                'santri_internal' => (int) $row->santri_internal,
                'santri_eksternal' => (int) $row->santri_eksternal,
                'beasiswa' => (int) $row->beasiswa,
                'afirmasi' => (int) $row->afirmasi,
            ])
            ->all();

        $existingConcentrations = [];

        foreach ($rows as &$row) {
            $existingConcentrations[$row['program_keahlian_id'].':'.$row['konsentrasi_keahlian_id']] = true;
            unset($row['program_keahlian_id'], $row['konsentrasi_keahlian_id']);
        }
        unset($row);

        $definedConcentrations = DB::table('konsentrasi_keahlians')
            ->join('program_keahlians', 'program_keahlians.id', '=', 'konsentrasi_keahlians.program_keahlian_id')
            ->select(
                'program_keahlians.id as program_keahlian_id',
                'program_keahlians.nama_jurusan as program_keahlian',
                'konsentrasi_keahlians.id as konsentrasi_keahlian_id',
                'konsentrasi_keahlians.nama_konsentrasi as konsentrasi_keahlian',
            )
            ->orderBy('program_keahlians.nama_jurusan')
            ->orderBy('konsentrasi_keahlians.nama_konsentrasi')
            ->get();

        foreach ($definedConcentrations as $concentration) {
            $key = $concentration->program_keahlian_id.':'.$concentration->konsentrasi_keahlian_id;

            if (isset($existingConcentrations[$key])) {
                continue;
            }

            $rows[] = [
                'program_keahlian' => $concentration->program_keahlian,
                'konsentrasi_keahlian' => $concentration->konsentrasi_keahlian,
                'jumlah_aktif' => 0,
                'laki_laki' => 0,
                'perempuan' => 0,
                'reguler' => 0,
                'santri_internal' => 0,
                'santri_eksternal' => 0,
                'beasiswa' => 0,
                'afirmasi' => 0,
            ];
        }

        usort($rows, static fn (array $first, array $second): int => [
            $first['program_keahlian'],
            $first['konsentrasi_keahlian'],
        ] <=> [
            $second['program_keahlian'],
            $second['konsentrasi_keahlian'],
        ]);

        return $rows;
    }

    /**
     * @return array<int, array{
     *     nama_tahun: string,
     *     semester: string,
     *     nama_kelas: string,
     *     kode_mapel: string,
     *     nama_mapel: string,
     *     nama_guru: string,
     *     jumlah_nilai: int,
     *     total_siswa: int
     * }>
     */
    private function gradeCompletenessReport(?int $tahunAjaranId): array
    {
        return DB::table('jadwals')
            ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'jadwals.tahun_ajaran_id')
            ->join('kelas', 'kelas.id', '=', 'jadwals.kelas_id')
            ->join('mata_pelajarans', 'mata_pelajarans.id', '=', 'jadwals.mapel_id')
            ->join('gurus', 'gurus.id', '=', 'jadwals.guru_id')
            ->leftJoin('siswas', function (JoinClause $join): void {
                $join->on('siswas.kelas_id', '=', 'jadwals.kelas_id')
                    ->where('siswas.status_siswa', '=', 'aktif');
            })
            ->leftJoin('nilai_gurus', function (JoinClause $join): void {
                $join->on('nilai_gurus.siswa_id', '=', 'siswas.id')
                    ->on('nilai_gurus.kelas_id', '=', 'jadwals.kelas_id')
                    ->on('nilai_gurus.mapel_id', '=', 'jadwals.mapel_id')
                    ->on('nilai_gurus.guru_id', '=', 'jadwals.guru_id')
                    ->on('nilai_gurus.tahun_ajaran_id', '=', 'jadwals.tahun_ajaran_id');
            })
            ->leftJoin('nilais', function (JoinClause $join): void {
                $join->on('nilais.siswa_id', '=', 'siswas.id')
                    ->on('nilais.mapel_id', '=', 'jadwals.mapel_id')
                    ->on('nilais.tahun_ajaran_id', '=', 'jadwals.tahun_ajaran_id');
            })
            ->when($tahunAjaranId !== null, fn (QueryBuilder $query) => $query
                ->where('jadwals.tahun_ajaran_id', $tahunAjaranId))
            ->where('jadwals.status', 'published')
            ->whereColumn('jadwals.semester', 'tahun_ajarans.semester')
            ->select(
                'tahun_ajarans.nama_tahun',
                'tahun_ajarans.semester',
                'kelas.nama_kelas',
                'mata_pelajarans.kode_mapel',
                'mata_pelajarans.nama_mapel',
                'gurus.nama_lengkap as nama_guru',
            )
            ->selectRaw('COUNT(DISTINCT siswas.id) as total_siswa')
            ->selectRaw('COUNT(DISTINCT CASE WHEN nilai_gurus.id IS NOT NULL THEN siswas.id END) as jumlah_nilai')
            ->selectRaw('COUNT(DISTINCT CASE WHEN nilais.id IS NOT NULL THEN siswas.id END) as jumlah_nilai_rapor')
            ->groupBy(
                'jadwals.tahun_ajaran_id',
                'tahun_ajarans.nama_tahun',
                'tahun_ajarans.semester',
                'kelas.id',
                'kelas.nama_kelas',
                'mata_pelajarans.id',
                'mata_pelajarans.kode_mapel',
                'mata_pelajarans.nama_mapel',
                'gurus.id',
                'gurus.nama_lengkap',
            )
            ->orderBy('kelas.nama_kelas')
            ->orderBy('mata_pelajarans.nama_mapel')
            ->orderBy('gurus.nama_lengkap')
            ->get()
            ->map(static fn (object $row): array => [
                'nama_tahun' => $row->nama_tahun,
                'semester' => $row->semester,
                'nama_kelas' => $row->nama_kelas,
                'kode_mapel' => $row->kode_mapel,
                'nama_mapel' => $row->nama_mapel,
                'nama_guru' => $row->nama_guru,
                'jumlah_nilai' => (int) $row->jumlah_nilai,
                'jumlah_nilai_rapor' => (int) $row->jumlah_nilai_rapor,
                'total_siswa' => (int) $row->total_siswa,
            ])
            ->all();
    }

    /**
     * @return array<int, array{
     *     nama_tahun: string,
     *     semester: string,
     *     nama_kelas: string,
     *     nama_mapel: string,
     *     nama_guru: string,
     *     jumlah_nilai: int,
     *     total_siswa: int
     * }>
     */
    private function pesantrenGradeReport(?int $tahunAjaranId): array
    {
        return DB::table('penugasan_guru_pesantrens as penugasan')
            ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'penugasan.tahun_ajaran_id')
            ->join('kelas', 'kelas.id', '=', 'penugasan.kelas_id')
            ->join('mapel_pesantrens', 'mapel_pesantrens.id', '=', 'penugasan.mapel_pesantren_id')
            ->join('users', 'users.id', '=', 'penugasan.user_id')
            ->leftJoin('siswas', function (JoinClause $join): void {
                $join->on('siswas.kelas_id', '=', 'penugasan.kelas_id')
                    ->where('siswas.status_siswa', '=', 'aktif');
            })
            ->leftJoin('nilai_pesantrens', function (JoinClause $join): void {
                $join->on('nilai_pesantrens.siswa_id', '=', 'siswas.id')
                    ->on('nilai_pesantrens.mapel_pesantren_id', '=', 'penugasan.mapel_pesantren_id')
                    ->on('nilai_pesantrens.kelas_id', '=', 'penugasan.kelas_id')
                    ->on('nilai_pesantrens.tahun_ajaran_id', '=', 'penugasan.tahun_ajaran_id')
                    ->on('nilai_pesantrens.semester', '=', 'penugasan.semester');
            })
            ->whereColumn('penugasan.semester', 'tahun_ajarans.semester')
            ->when($tahunAjaranId !== null, fn (QueryBuilder $query) => $query
                ->where('penugasan.tahun_ajaran_id', $tahunAjaranId))
            ->select(
                'tahun_ajarans.nama_tahun',
                'tahun_ajarans.semester',
                'kelas.nama_kelas',
                'mapel_pesantrens.nama_mapel',
                'users.name as nama_guru',
            )
            ->selectRaw('COUNT(DISTINCT siswas.id) as total_siswa')
            ->selectRaw('COUNT(DISTINCT nilai_pesantrens.siswa_id) as jumlah_nilai')
            ->groupBy(
                'penugasan.id',
                'tahun_ajarans.nama_tahun',
                'tahun_ajarans.semester',
                'kelas.nama_kelas',
                'mapel_pesantrens.nama_mapel',
                'users.name',
            )
            ->orderBy('kelas.nama_kelas')
            ->orderBy('mapel_pesantrens.nama_mapel')
            ->get()
            ->map(static fn (object $row): array => [
                'nama_tahun' => $row->nama_tahun,
                'semester' => $row->semester,
                'nama_kelas' => $row->nama_kelas,
                'nama_mapel' => $row->nama_mapel,
                'nama_guru' => $row->nama_guru,
                'jumlah_nilai' => (int) $row->jumlah_nilai,
                'total_siswa' => (int) $row->total_siswa,
            ])
            ->all();
    }

    /**
     * @return array<int, array{
     *     nama_tahun: string,
     *     semester: string,
     *     nama_kelas: string,
     *     nama_mapel: string,
     *     nama_guru: string,
     *     hari: string,
     *     jam_mulai: string,
     *     jam_selesai: string,
     *     total_siswa: int,
     *     jumlah_hari_input: int,
     *     jumlah_presensi: int,
     *     jumlah_jurnal: int,
     *     jumlah_hadir: int,
     *     jumlah_sakit: int,
     *     jumlah_izin: int,
     *     jumlah_alpa: int
     * }>
     */
    private function attendanceJournalReport(?int $tahunAjaranId): array
    {
        $attendanceByDate = DB::table('presensi_kelas')
            ->select('jadwal_id', 'tanggal')
            ->selectRaw('COUNT(DISTINCT siswa_id) as jumlah_presensi')
            ->selectRaw("COUNT(DISTINCT CASE WHEN status = 'H' THEN siswa_id END) as jumlah_hadir")
            ->selectRaw("COUNT(DISTINCT CASE WHEN status = 'S' THEN siswa_id END) as jumlah_sakit")
            ->selectRaw("COUNT(DISTINCT CASE WHEN status = 'I' THEN siswa_id END) as jumlah_izin")
            ->selectRaw("COUNT(DISTINCT CASE WHEN status = 'A' THEN siswa_id END) as jumlah_alpa")
            ->selectRaw(
                "COUNT(DISTINCT CASE WHEN materi_jurnal IS NOT NULL AND TRIM(materi_jurnal) <> '' THEN siswa_id END) as jumlah_jurnal",
            )
            ->groupBy('jadwal_id', 'tanggal');

        return DB::table('jadwals')
            ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'jadwals.tahun_ajaran_id')
            ->join('kelas', 'kelas.id', '=', 'jadwals.kelas_id')
            ->join('mata_pelajarans', 'mata_pelajarans.id', '=', 'jadwals.mapel_id')
            ->join('gurus', 'gurus.id', '=', 'jadwals.guru_id')
            ->leftJoinSub($this->activeStudentCounts(), 'student_counts', function (JoinClause $join): void {
                $join->on('student_counts.kelas_id', '=', 'jadwals.kelas_id');
            })
            ->leftJoinSub($attendanceByDate, 'attendance_days', function (JoinClause $join): void {
                $join->on('attendance_days.jadwal_id', '=', 'jadwals.id');
            })
            ->when($tahunAjaranId !== null, fn (QueryBuilder $query) => $query
                ->where('jadwals.tahun_ajaran_id', $tahunAjaranId))
            ->where('jadwals.status', 'published')
            ->whereColumn('jadwals.semester', 'tahun_ajarans.semester')
            ->select(
                'tahun_ajarans.nama_tahun',
                'tahun_ajarans.semester',
                'kelas.nama_kelas',
                'mata_pelajarans.nama_mapel',
                'gurus.nama_lengkap as nama_guru',
                'jadwals.hari',
                'jadwals.jam_mulai',
                'jadwals.jam_selesai',
            )
            ->selectRaw('COALESCE(MAX(student_counts.total_siswa), 0) as total_siswa')
            ->selectRaw('COUNT(attendance_days.tanggal) as jumlah_hari_input')
            ->selectRaw('COALESCE(SUM(attendance_days.jumlah_presensi), 0) as jumlah_presensi')
            ->selectRaw('COALESCE(SUM(attendance_days.jumlah_jurnal), 0) as jumlah_jurnal')
            ->selectRaw('COALESCE(SUM(attendance_days.jumlah_hadir), 0) as jumlah_hadir')
            ->selectRaw('COALESCE(SUM(attendance_days.jumlah_sakit), 0) as jumlah_sakit')
            ->selectRaw('COALESCE(SUM(attendance_days.jumlah_izin), 0) as jumlah_izin')
            ->selectRaw('COALESCE(SUM(attendance_days.jumlah_alpa), 0) as jumlah_alpa')
            ->groupBy(
                'jadwals.id',
                'tahun_ajarans.nama_tahun',
                'tahun_ajarans.semester',
                'kelas.nama_kelas',
                'mata_pelajarans.nama_mapel',
                'gurus.nama_lengkap',
                'jadwals.hari',
                'jadwals.jam_mulai',
                'jadwals.jam_selesai',
            )
            ->orderBy('kelas.nama_kelas')
            ->orderBy('jadwals.hari')
            ->orderBy('jadwals.jam_mulai')
            ->get()
            ->map(static fn (object $row): array => [
                'nama_tahun' => $row->nama_tahun,
                'semester' => $row->semester,
                'nama_kelas' => $row->nama_kelas,
                'nama_mapel' => $row->nama_mapel,
                'nama_guru' => $row->nama_guru,
                'hari' => $row->hari,
                'jam_mulai' => $row->jam_mulai,
                'jam_selesai' => $row->jam_selesai,
                'total_siswa' => (int) $row->total_siswa,
                'jumlah_hari_input' => (int) $row->jumlah_hari_input,
                'jumlah_presensi' => (int) $row->jumlah_presensi,
                'jumlah_jurnal' => (int) $row->jumlah_jurnal,
                'jumlah_hadir' => (int) $row->jumlah_hadir,
                'jumlah_sakit' => (int) $row->jumlah_sakit,
                'jumlah_izin' => (int) $row->jumlah_izin,
                'jumlah_alpa' => (int) $row->jumlah_alpa,
            ])
            ->all();
    }

    /**
     * @return array<int, array{
     *     nama_tahun: string,
     *     semester: string,
     *     nama_kelas: string,
     *     konsentrasi_keahlian: ?string,
     *     jumlah_data: int,
     *     jumlah_nilai_lengkap: int,
     *     jumlah_tempat_pkl: int,
     *     jumlah_catatan_pkl: int,
     *     jumlah_catatan_wali: int,
     *     total_siswa: int
     * }>
     */
    private function pklReport(?int $tahunAjaranId): array
    {
        $classes = Kelas::query()
            ->with([
                'tahunAjaran:id,nama_tahun,semester',
                'konsentrasiKeahlian:id,nama_konsentrasi,tujuan_pembelajaran_pkl',
            ])
            ->withCount(['siswas as total_siswa' => fn (EloquentBuilder $query): EloquentBuilder => $query
                ->where('status_siswa', 'aktif')])
            ->where('kelas.tingkat', 12)
            ->when($tahunAjaranId !== null, fn (EloquentBuilder $query): EloquentBuilder => $query
                ->where('kelas.tahun_ajaran_id', $tahunAjaranId))
            ->orderBy('kelas.nama_kelas')
            ->get(['id', 'tahun_ajaran_id', 'konsentrasi_keahlian_id', 'nama_kelas']);

        if ($classes->isEmpty()) {
            return [];
        }

        $classIds = $classes->modelKeys();
        $records = NilaiPkl::query()
            ->whereIn('kelas_id', $classIds)
            ->whereIn('tahun_ajaran_id', $classes->pluck('tahun_ajaran_id')->unique())
            ->whereIn('siswa_id', Siswa::query()
                ->whereColumn('siswas.kelas_id', 'nilai_pkl.kelas_id')
                ->where('status_siswa', 'aktif')
                ->select('id'))
            ->get([
                'id',
                'siswa_id',
                'kelas_id',
                'tahun_ajaran_id',
                'semester',
                'tujuan_pembelajaran_pkl',
                'skor_tujuan_pembelajaran',
                'tp1_skor',
                'tp2_skor',
                'tp3_skor',
                'tp4_skor',
                'tempat_pkl',
                'catatan_pkl',
                'catatan_wali_kelas',
            ])
            ->groupBy(fn (NilaiPkl $record): string => "{$record->kelas_id}:{$record->tahun_ajaran_id}:{$record->semester}");

        return $classes
            ->map(function (Kelas $class) use ($records): array {
                $semester = $class->tahunAjaran?->semester;
                $classRecords = $records->get("{$class->id}:{$class->tahun_ajaran_id}:{$semester}", collect());
                $configuredObjectives = $class->konsentrasiKeahlian?->tujuan_pembelajaran_pkl;

                return [
                    'nama_tahun' => $class->tahunAjaran?->nama_tahun,
                    'semester' => $semester,
                    'nama_kelas' => $class->nama_kelas,
                    'konsentrasi_keahlian' => $class->konsentrasiKeahlian?->nama_konsentrasi,
                    'jumlah_data' => $classRecords->count(),
                    'jumlah_nilai_lengkap' => $classRecords->filter(
                        fn (NilaiPkl $record): bool => PklLearningObjectives::scoresComplete($record, $configuredObjectives),
                    )->count(),
                    'jumlah_tempat_pkl' => $classRecords->filter(
                        fn (NilaiPkl $record): bool => filled($record->tempat_pkl),
                    )->count(),
                    'jumlah_catatan_pkl' => $classRecords->filter(
                        fn (NilaiPkl $record): bool => filled($record->catatan_pkl),
                    )->count(),
                    'jumlah_catatan_wali' => $classRecords->filter(
                        fn (NilaiPkl $record): bool => filled($record->catatan_wali_kelas),
                    )->count(),
                    'total_siswa' => (int) $class->total_siswa,
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array{
     *     nama_tahun: string,
     *     semester: string,
     *     nama_kelas: string,
     *     jumlah_bulan_aktif: int,
     *     jumlah_rekap: int,
     *     total_siswa: int
     * }>
     */
    private function prayerAttendanceReport(?int $tahunAjaranId): array
    {
        return DB::table('kelas')
            ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'kelas.tahun_ajaran_id')
            ->leftJoin('siswas', function (JoinClause $join): void {
                $join->on('siswas.kelas_id', '=', 'kelas.id')
                    ->where('siswas.status_siswa', '=', 'aktif');
            })
            ->leftJoin('pengaturan_bulan_sholats', function (JoinClause $join): void {
                $join->on('pengaturan_bulan_sholats.tahun_ajaran_id', '=', 'kelas.tahun_ajaran_id')
                    ->on('pengaturan_bulan_sholats.semester', '=', 'tahun_ajarans.semester')
                    ->where('pengaturan_bulan_sholats.is_aktif', '=', true);
            })
            ->leftJoin('rekap_sholat_bulanans', function (JoinClause $join): void {
                $join->on('rekap_sholat_bulanans.siswa_id', '=', 'siswas.id')
                    ->on('rekap_sholat_bulanans.kelas_id', '=', 'kelas.id')
                    ->on('rekap_sholat_bulanans.tahun_ajaran_id', '=', 'kelas.tahun_ajaran_id')
                    ->on('rekap_sholat_bulanans.semester', '=', 'tahun_ajarans.semester')
                    ->on('rekap_sholat_bulanans.bulan', '=', 'pengaturan_bulan_sholats.bulan');
            })
            ->when($tahunAjaranId !== null, fn (QueryBuilder $query) => $query
                ->where('kelas.tahun_ajaran_id', $tahunAjaranId))
            ->select('tahun_ajarans.nama_tahun', 'tahun_ajarans.semester', 'kelas.nama_kelas')
            ->selectRaw('COUNT(DISTINCT siswas.id) as total_siswa')
            ->selectRaw('COUNT(DISTINCT pengaturan_bulan_sholats.bulan) as jumlah_bulan_aktif')
            ->selectRaw('COUNT(DISTINCT rekap_sholat_bulanans.id) as jumlah_rekap')
            ->groupBy('kelas.id', 'tahun_ajarans.nama_tahun', 'tahun_ajarans.semester', 'kelas.nama_kelas')
            ->orderBy('kelas.nama_kelas')
            ->get()
            ->map(static fn (object $row): array => [
                'nama_tahun' => $row->nama_tahun,
                'semester' => $row->semester,
                'nama_kelas' => $row->nama_kelas,
                'jumlah_bulan_aktif' => (int) $row->jumlah_bulan_aktif,
                'jumlah_rekap' => (int) $row->jumlah_rekap,
                'total_siswa' => (int) $row->total_siswa,
            ])
            ->all();
    }

    /**
     * @return array<int, array{
     *     nama_tahun: string,
     *     semester: string,
     *     nama_kelas: string,
     *     nama_mapel: string,
     *     nama_guru: string,
     *     judul_ujian: string,
     *     jumlah_soal: int,
     *     jumlah_peserta: int,
     *     jumlah_nilai: int
     * }>
     */
    private function examReport(?int $tahunAjaranId): array
    {
        $questionCounts = DB::table('bank_soals')
            ->select('ujian_id')
            ->selectRaw('COUNT(*) as jumlah_soal')
            ->groupBy('ujian_id');
        $resultCounts = DB::table('hasil_ujians')
            ->select('ujian_id')
            ->selectRaw('COUNT(DISTINCT siswa_id) as jumlah_peserta')
            ->selectRaw('COUNT(DISTINCT CASE WHEN skor_akhir IS NOT NULL THEN siswa_id END) as jumlah_nilai')
            ->groupBy('ujian_id');

        return DB::table('ujians')
            ->join('kelas', 'kelas.id', '=', 'ujians.kelas_id')
            ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'kelas.tahun_ajaran_id')
            ->join('mata_pelajarans', 'mata_pelajarans.id', '=', 'ujians.mapel_id')
            ->join('gurus', 'gurus.id', '=', 'ujians.guru_id')
            ->leftJoinSub($questionCounts, 'question_counts', function (JoinClause $join): void {
                $join->on('question_counts.ujian_id', '=', 'ujians.id');
            })
            ->leftJoinSub($resultCounts, 'result_counts', function (JoinClause $join): void {
                $join->on('result_counts.ujian_id', '=', 'ujians.id');
            })
            ->when($tahunAjaranId !== null, fn (QueryBuilder $query) => $query
                ->where('kelas.tahun_ajaran_id', $tahunAjaranId))
            ->select(
                'tahun_ajarans.nama_tahun',
                'tahun_ajarans.semester',
                'kelas.nama_kelas',
                'mata_pelajarans.nama_mapel',
                'gurus.nama_lengkap as nama_guru',
                'ujians.judul_ujian',
            )
            ->selectRaw('COALESCE(question_counts.jumlah_soal, 0) as jumlah_soal')
            ->selectRaw('COALESCE(result_counts.jumlah_peserta, 0) as jumlah_peserta')
            ->selectRaw('COALESCE(result_counts.jumlah_nilai, 0) as jumlah_nilai')
            ->orderBy('kelas.nama_kelas')
            ->orderBy('ujians.waktu_mulai')
            ->get()
            ->map(static fn (object $row): array => [
                'nama_tahun' => $row->nama_tahun,
                'semester' => $row->semester,
                'nama_kelas' => $row->nama_kelas,
                'nama_mapel' => $row->nama_mapel,
                'nama_guru' => $row->nama_guru,
                'judul_ujian' => $row->judul_ujian,
                'jumlah_soal' => (int) $row->jumlah_soal,
                'jumlah_peserta' => (int) $row->jumlah_peserta,
                'jumlah_nilai' => (int) $row->jumlah_nilai,
            ])
            ->all();
    }

    private function activeStudentCounts(): QueryBuilder
    {
        return DB::table('siswas')
            ->where('status_siswa', 'aktif')
            ->select('kelas_id')
            ->selectRaw('COUNT(*) as total_siswa')
            ->groupBy('kelas_id');
    }

    /**
     * @return array<int, array{
     *     siswa_id: int,
     *     nama_lengkap: string,
     *     nisn: ?string,
     *     nama_kelas: string,
     *     nama_tahun: ?string,
     *     semester: ?string,
     *     absensi_bk_diinput: bool,
     *     sakit: int,
     *     izin: int,
     *     tanpa_keterangan: int,
     *     ekstrakurikuler_diinput: bool,
     *     ekstrakurikulers: array<int, array{nama: string, predikat: ?string}>,
     *     kokurikuler_diinput: bool,
     *     kokurikuler_predikat: ?string,
     *     kokurikuler_deskripsi: ?string,
     *     catatan_wali_diinput: bool,
     *     catatan_wali_kelas: ?string,
     *     kenaikan_diinput: bool,
     *     status_kenaikan: ?string,
     *     naik_ke_kelas: ?string,
     *     presensi_manual_sakit: int,
     *     presensi_manual_izin: int,
     *     presensi_manual_tanpa_keterangan: int,
     *     presensi_manual_diinput: bool
     * }>
     */
    private function reportReadiness(?int $tahunAjaranId): array
    {
        return DB::table('siswas')
            ->join('kelas', 'kelas.id', '=', 'siswas.kelas_id')
            ->leftJoin('catatan_rapors', function (JoinClause $join): void {
                $join->on('catatan_rapors.siswa_id', '=', 'siswas.id');
                $join->on('catatan_rapors.tahun_ajaran_id', '=', 'kelas.tahun_ajaran_id');
            })
            ->leftJoin('tahun_ajarans', 'tahun_ajarans.id', '=', 'kelas.tahun_ajaran_id')
            ->where('siswas.status_siswa', 'aktif')
            ->when($tahunAjaranId !== null, fn (QueryBuilder $query) => $query
                ->where('kelas.tahun_ajaran_id', $tahunAjaranId))
            ->select(
                'siswas.id as siswa_id',
                'siswas.nama_lengkap',
                'siswas.nisn',
                'kelas.nama_kelas',
                'tahun_ajarans.nama_tahun',
                'tahun_ajarans.semester',
                'catatan_rapors.absensi_bk_diinput',
                'catatan_rapors.sakit',
                'catatan_rapors.izin',
                'catatan_rapors.tanpa_keterangan',
                'catatan_rapors.presensi_manual_sakit',
                'catatan_rapors.presensi_manual_izin',
                'catatan_rapors.presensi_manual_tanpa_keterangan',
                'catatan_rapors.ekstra_1_nama',
                'catatan_rapors.ekstra_1_ket',
                'catatan_rapors.ekstra_2_nama',
                'catatan_rapors.ekstra_2_ket',
                'catatan_rapors.ekstra_3_nama',
                'catatan_rapors.ekstra_3_ket',
                'catatan_rapors.ekstra_4_nama',
                'catatan_rapors.ekstra_4_ket',
                'catatan_rapors.kokurikuler_predikat',
                'catatan_rapors.kokurikuler_deskripsi',
                'catatan_rapors.catatan_wali_kelas',
                'catatan_rapors.status_kenaikan',
                'catatan_rapors.naik_ke_kelas',
            )
            ->orderBy('kelas.nama_kelas')
            ->orderBy('siswas.nama_lengkap')
            ->get()
            ->map(static function (object $row): array {
                $ekstrakurikulers = [];

                foreach (range(1, 4) as $slot) {
                    $nama = $row->{"ekstra_{$slot}_nama"};

                    if (filled($nama)) {
                        $ekstrakurikulers[] = [
                            'nama' => $nama,
                            'predikat' => $row->{"ekstra_{$slot}_ket"},
                        ];
                    }
                }

                return [
                    'siswa_id' => (int) $row->siswa_id,
                    'nama_lengkap' => $row->nama_lengkap,
                    'nisn' => $row->nisn,
                    'nama_kelas' => $row->nama_kelas,
                    'nama_tahun' => $row->nama_tahun,
                    'semester' => $row->semester,
                    'absensi_bk_diinput' => (bool) $row->absensi_bk_diinput,
                    'sakit' => (int) ($row->sakit ?? 0),
                    'izin' => (int) ($row->izin ?? 0),
                    'tanpa_keterangan' => (int) ($row->tanpa_keterangan ?? 0),
                    'presensi_manual_sakit' => (int) ($row->presensi_manual_sakit ?? 0),
                    'presensi_manual_izin' => (int) ($row->presensi_manual_izin ?? 0),
                    'presensi_manual_tanpa_keterangan' => (int) ($row->presensi_manual_tanpa_keterangan ?? 0),
                    'presensi_manual_diinput' => $row->presensi_manual_sakit !== null
                        || $row->presensi_manual_izin !== null
                        || $row->presensi_manual_tanpa_keterangan !== null,
                    'ekstrakurikuler_diinput' => $ekstrakurikulers !== [],
                    'ekstrakurikulers' => $ekstrakurikulers,
                    'kokurikuler_diinput' => filled($row->kokurikuler_predikat) || filled($row->kokurikuler_deskripsi),
                    'kokurikuler_predikat' => $row->kokurikuler_predikat,
                    'kokurikuler_deskripsi' => $row->kokurikuler_deskripsi,
                    'catatan_wali_diinput' => filled($row->catatan_wali_kelas),
                    'catatan_wali_kelas' => $row->catatan_wali_kelas,
                    'kenaikan_diinput' => filled($row->status_kenaikan) || filled($row->naik_ke_kelas),
                    'status_kenaikan' => $row->status_kenaikan,
                    'naik_ke_kelas' => $row->naik_ke_kelas,
                ];
            })
            ->all();
    }
}
