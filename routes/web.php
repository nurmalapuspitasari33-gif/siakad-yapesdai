<?php

use App\Http\Controllers\Admin\BeasiswaController;
use App\Http\Controllers\Admin\EkstrakurikulerController;
use App\Http\Controllers\Admin\EkstrakurikulerReportController;
use App\Http\Controllers\Admin\GuruController as AdminGuruController;
use App\Http\Controllers\Admin\HasilUjianController as AdminHasilUjianController;
use App\Http\Controllers\Admin\JadwalController as AdminJadwalController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\KepesantrenanController as AdminKepesantrenanController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\MataPelajaranController;
use App\Http\Controllers\Admin\PengaturanSekolahController;
use App\Http\Controllers\Admin\PenugasanRaporController;
use App\Http\Controllers\Admin\ProgramKeahlianController;
use App\Http\Controllers\Admin\SiswaController as AdminSiswaController;
use App\Http\Controllers\Admin\SpmbCmsController;
use App\Http\Controllers\Admin\SpmbController as AdminSpmbController;
use App\Http\Controllers\Admin\TagihanController as AdminTagihanController;
use App\Http\Controllers\Admin\TahunAjaranController;
use App\Http\Controllers\Admin\TimetableConstraintController;
use App\Http\Controllers\Admin\TimetableMasterController;
use App\Http\Controllers\Admin\TimetableRuleSettingController;
use App\Http\Controllers\Admin\TimetableScheduleRunController;
use App\Http\Controllers\Admin\TugasMengajarController as AdminTugasMengajarController;
use App\Http\Controllers\Admin\UjianController as AdminUjianController;
use App\Http\Controllers\Dashboard\AdminDashboardController;
use App\Http\Controllers\Dashboard\GuruDashboardController;
use App\Http\Controllers\Dashboard\SiswaDashboardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Ekstrakurikuler\NilaiController as EkstrakurikulerNilaiController;
use App\Http\Controllers\Guru\AbsensiHarianKelasController;
use App\Http\Controllers\Guru\AdministrasiKelasController;
use App\Http\Controllers\Guru\GuruPiketController;
use App\Http\Controllers\Guru\JadwalController as GuruJadwalController;
use App\Http\Controllers\Guru\NilaiController as GuruNilaiController;
use App\Http\Controllers\Guru\NilaiPesantrenController as GuruNilaiPesantrenController;
use App\Http\Controllers\Guru\NilaiPklController;
use App\Http\Controllers\Guru\RaporPklController;
use App\Http\Controllers\Guru\RaporWaliController;
use App\Http\Controllers\Guru\RekapKehadiranController;
use App\Http\Controllers\Guru\SertifikatPklController;
use App\Http\Controllers\Guru\UjianController as GuruUjianController;
use App\Http\Controllers\Guru\WaliKelasSiswaController;
use App\Http\Controllers\GuruBk\RekapAbsensiController as GuruBkRekapAbsensiController;
use App\Http\Controllers\Kepesantrenan\KaprogKepesantrenanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RaporPesantrenController;
use App\Http\Controllers\Siswa\JadwalController as SiswaJadwalController;
use App\Http\Controllers\Siswa\RaporController as SiswaRaporController;
use App\Http\Controllers\Siswa\SpmbController as SiswaSpmbController;
use App\Http\Controllers\Siswa\TagihanController as SiswaTagihanController;
use App\Http\Controllers\Siswa\UjianController as SiswaUjianController;
use App\Http\Controllers\SpmbPortalController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

Route::get('/', SpmbPortalController::class)->name('home');

Route::get('/spmb', SpmbPortalController::class)->name('spmb.home');

Route::get('/spmb/lihat-brosur', [SpmbPortalController::class, 'brochure'])
    ->name('spmb.brochure');

Route::middleware(['auth', 'force-password-change', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/admin/dashboard', [AdminDashboardController::class, '__invoke'])
        ->middleware('role:admin')
        ->name('admin.dashboard');

    Route::get('/guru/dashboard', [GuruDashboardController::class, '__invoke'])
        ->middleware('role:guru')
        ->name('guru.dashboard');

    Route::get('/siswa/dashboard', [SiswaDashboardController::class, '__invoke'])
        ->middleware('role:siswa')
        ->name('siswa.dashboard');
});

Route::middleware(['auth', 'force-password-change', 'verified', 'kurikulum-access'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::patch('tahun-ajaran/{tahun_ajaran}/aktifkan', [TahunAjaranController::class, 'activate'])
            ->name('tahun-ajaran.activate');

        Route::resource('tahun-ajaran', TahunAjaranController::class)
            ->except(['create', 'edit', 'show'])
            ->parameters(['tahun-ajaran' => 'tahun_ajaran']);

        Route::post('kelas/salin', [KelasController::class, 'copy'])->name('kelas.copy');

        Route::resource('kelas', KelasController::class)
            ->except(['create', 'edit', 'show'])
            ->parameters(['kelas' => 'kelas']);

        Route::post('program-keahlian', [ProgramKeahlianController::class, 'store'])
            ->name('program-keahlian.store');
        Route::put('program-keahlian/{programKeahlian}', [ProgramKeahlianController::class, 'update'])
            ->name('program-keahlian.update');
        Route::delete('program-keahlian/{programKeahlian}', [ProgramKeahlianController::class, 'destroy'])
            ->name('program-keahlian.destroy');
        Route::post('program-keahlian/{programKeahlian}/konsentrasi', [ProgramKeahlianController::class, 'storeConcentration'])
            ->name('program-keahlian.konsentrasi.store');
        Route::put('konsentrasi-keahlian/{konsentrasiKeahlian}', [ProgramKeahlianController::class, 'updateConcentration'])
            ->name('konsentrasi-keahlian.update');
        Route::delete('konsentrasi-keahlian/{konsentrasiKeahlian}', [ProgramKeahlianController::class, 'destroyConcentration'])
            ->name('konsentrasi-keahlian.destroy');

        Route::put('mapel/template-kokurikuler', [MataPelajaranController::class, 'updateKokurikulerTemplate'])
            ->name('mapel.template-kokurikuler.update');
        Route::put(
            'mapel/konsentrasi/{konsentrasiKeahlian}/urutan-rapor',
            [MataPelajaranController::class, 'updateConcentrationReportSubjects'],
        )->name('mapel.urutan-rapor.update');
        Route::put(
            'mapel/program-keahlian/{programKeahlian}/urutan-rapor-kelas-x',
            [MataPelajaranController::class, 'updateProgramClassXReportSubjects'],
        )->name('mapel.urutan-rapor.program-kelas-x.update');
        Route::resource('mapel', MataPelajaranController::class)
            ->except(['create', 'edit', 'show']);

        Route::post('guru/credentials-pdf', [AdminGuruController::class, 'credentialsPdf'])
            ->name('guru.credentials-pdf');
        Route::patch('guru/{guru}/reset-password', [AdminGuruController::class, 'resetPassword'])
            ->name('guru.reset-password');
        Route::get('guru/template', [AdminGuruController::class, 'template'])->name('guru.template');
        Route::post('guru/import', [AdminGuruController::class, 'import'])->name('guru.import');
        Route::put('guru/penugasan-kaprog', [AdminGuruController::class, 'updateKaprogKonsentrasi'])
            ->name('guru.penugasan-kaprog.update');
        Route::put('guru/penugasan-kurikulum', [AdminGuruController::class, 'updateKurikulumRoles'])
            ->name('guru.penugasan-kurikulum.update');
        Route::put('guru/penugasan-waka-kesiswaan', [AdminGuruController::class, 'updateWakaKesiswaan'])
            ->middleware('role:admin')
            ->name('guru.penugasan-waka-kesiswaan.update');
        Route::put('guru/penugasan-kepala-sekolah', [AdminGuruController::class, 'updateKepalaSekolah'])
            ->middleware('role:admin')
            ->name('guru.penugasan-kepala-sekolah.update');
        Route::resource('guru', AdminGuruController::class)
            ->except(['create', 'edit', 'show'])
            ->parameters(['guru' => 'guru']);
        Route::get('penugasan-rapor', [PenugasanRaporController::class, 'index'])
            ->name('penugasan-rapor.index');
        Route::put('penugasan-rapor/guru-bk', [PenugasanRaporController::class, 'updateGuruBk'])
            ->name('penugasan-rapor.guru-bk.update');
        Route::put('penugasan-rapor/pembina-ekstra', [PenugasanRaporController::class, 'updatePembinaEkstra'])
            ->name('penugasan-rapor.pembina-ekstra.update');

        Route::get('kepesantrenan', [AdminKepesantrenanController::class, 'index'])
            ->name('kepesantrenan.index');
        Route::post('kepesantrenan/mapel', [AdminKepesantrenanController::class, 'storeMapel'])
            ->name('kepesantrenan.mapel.store');
        Route::put('kepesantrenan/mapel/{mapelPesantren}', [AdminKepesantrenanController::class, 'updateMapel'])
            ->name('kepesantrenan.mapel.update');
        Route::delete('kepesantrenan/mapel/{mapelPesantren}', [AdminKepesantrenanController::class, 'destroyMapel'])
            ->name('kepesantrenan.mapel.destroy');
        Route::put('kepesantrenan/tingkat', [AdminKepesantrenanController::class, 'updateLevelSubjects'])
            ->name('kepesantrenan.tingkat.update');
        Route::put('kepesantrenan/rapor-urutan', [AdminKepesantrenanController::class, 'updateLevelSubjects'])
            ->name('kepesantrenan.rapor-urutan.update');
        Route::post('kepesantrenan/penugasan', [AdminKepesantrenanController::class, 'storeAssignment'])
            ->name('kepesantrenan.penugasan.store');
        Route::put(
            'kepesantrenan/penugasan/{penugasanGuruPesantren}',
            [AdminKepesantrenanController::class, 'updateAssignment'],
        )->name('kepesantrenan.penugasan.update');
        Route::delete(
            'kepesantrenan/penugasan/{penugasanGuruPesantren}',
            [AdminKepesantrenanController::class, 'destroyAssignment'],
        )->name('kepesantrenan.penugasan.destroy');

        Route::get('rapor-pesantren', [RaporPesantrenController::class, 'adminIndex'])
            ->name('rapor-pesantren.index');
        Route::get('rapor-pesantren/{kelas}/cetak', [RaporPesantrenController::class, 'adminPrintClass'])
            ->name('rapor-pesantren.kelas.cetak');
        Route::get('rapor-pesantren/{kelas}/{siswa}/cetak', [RaporPesantrenController::class, 'adminPrintStudent'])
            ->name('rapor-pesantren.siswa.cetak');

        Route::get('rapor-wali', [RaporWaliController::class, 'adminIndex'])
            ->middleware('role:admin')
            ->name('rapor-wali.index');
        Route::get('rapor-pkl', [RaporPklController::class, 'adminIndex'])
            ->middleware('role:admin')
            ->name('rapor-pkl.index');
        Route::get('rapor-pkl/{kelas}/cetak', [RaporPklController::class, 'adminPrintClass'])
            ->middleware('role:admin')
            ->name('rapor-pkl.kelas.cetak');
        Route::get('rapor-pkl/{kelas}/{siswa}/cetak', [RaporPklController::class, 'adminPrintStudent'])
            ->middleware('role:admin')
            ->name('rapor-pkl.siswa.cetak');
        Route::get('sertifikat-pkl', [SertifikatPklController::class, 'adminIndex'])
            ->middleware('role:admin')
            ->name('sertifikat-pkl.index');
        Route::post('sertifikat-pkl/pengaturan', [SertifikatPklController::class, 'adminUpdateSettings'])
            ->middleware('role:admin')
            ->name('sertifikat-pkl.pengaturan.update');
        Route::get('sertifikat-pkl/asset/{kelasId}/{asset}', [SertifikatPklController::class, 'adminAsset'])
            ->whereNumber('kelasId')
            ->whereIn('asset', ['depan', 'belakang', 'font'])
            ->middleware('role:admin')
            ->name('sertifikat-pkl.asset');
        Route::get('sertifikat-pkl/cetak', [SertifikatPklController::class, 'adminPrint'])
            ->middleware('role:admin')
            ->name('sertifikat-pkl.cetak');

        Route::get('tugas-mengajar/template', [AdminTugasMengajarController::class, 'template'])
            ->name('tugas-mengajar.template');
        Route::post('tugas-mengajar/import', [AdminTugasMengajarController::class, 'import'])
            ->name('tugas-mengajar.import');
        Route::post('tugas-mengajar/salin-semester', [AdminTugasMengajarController::class, 'copySemester'])
            ->name('tugas-mengajar.copy-semester');
        Route::delete('tugas-mengajar/hapus-semua', [AdminTugasMengajarController::class, 'destroyAll'])
            ->middleware('role:admin')
            ->name('tugas-mengajar.destroy-all');
        Route::post('tugas-mengajar/non-scheduled', [AdminTugasMengajarController::class, 'storeNonScheduled'])
            ->name('tugas-mengajar.non-scheduled.store');
        Route::put(
            'tugas-mengajar/non-scheduled/{nonScheduledAssignment}',
            [AdminTugasMengajarController::class, 'updateNonScheduled'],
        )->name('tugas-mengajar.non-scheduled.update');
        Route::delete(
            'tugas-mengajar/non-scheduled/{nonScheduledAssignment}',
            [AdminTugasMengajarController::class, 'destroyNonScheduled'],
        )->name('tugas-mengajar.non-scheduled.destroy');
        Route::resource('tugas-mengajar', AdminTugasMengajarController::class)
            ->except(['create', 'edit', 'show'])
            ->parameters(['tugas-mengajar' => 'tugasMengajar']);

        Route::post('siswa/credentials/print', [AdminSiswaController::class, 'printCredentials'])
            ->name('siswa.credentials.print');
        Route::post('siswa/credentials/print/batch', [AdminSiswaController::class, 'printCredentialsBatch'])
            ->name('siswa.credentials.print.batch');
        Route::get('siswa/credentials/print', [AdminSiswaController::class, 'showCredentialsPrint'])
            ->name('siswa.credentials.print.show');
        Route::patch('siswa/batch-kelas', [AdminSiswaController::class, 'batchUpdateKelas'])
            ->name('siswa.batch-update-kelas');
        Route::patch('siswa/{siswa}/kelas', [AdminSiswaController::class, 'updateKelas'])
            ->name('siswa.update-kelas');
        Route::patch('siswa/{siswa}/reset-password', [AdminSiswaController::class, 'resetPassword'])
            ->name('siswa.reset-password');
        Route::patch('siswa/generate-usernames', [AdminSiswaController::class, 'generateUsernames'])
            ->name('siswa.generate-usernames');
        Route::get('siswa/export', [AdminSiswaController::class, 'export'])
            ->name('siswa.export');
        Route::get('siswa/template', [AdminSiswaController::class, 'template'])->name('siswa.template');
        Route::post('siswa/import', [AdminSiswaController::class, 'import'])->name('siswa.import');
        Route::resource('siswa', AdminSiswaController::class)
            ->except(['create', 'edit', 'show'])
            ->parameters(['siswa' => 'siswa']);

        Route::get('spmb', [AdminSpmbController::class, 'index'])->name('spmb.index');
        Route::get('spmb-cms', [SpmbCmsController::class, 'index'])->name('spmb-cms.index');
        Route::post('spmb-cms/gelombang', [SpmbCmsController::class, 'storeWave'])->name('spmb-cms.gelombang.store');
        Route::put('spmb-cms/gelombang/{gelombang}', [SpmbCmsController::class, 'updateWave'])
            ->name('spmb-cms.gelombang.update');
        Route::patch('spmb-cms/gelombang/{gelombang}/aktifkan', [SpmbCmsController::class, 'activateWave'])
            ->name('spmb-cms.gelombang.activate');
        Route::patch('spmb-cms/gelombang/{gelombang}/tutup', [SpmbCmsController::class, 'closeWave'])
            ->name('spmb-cms.gelombang.close');
        Route::delete('spmb-cms/gelombang/{gelombang}', [SpmbCmsController::class, 'destroyWave'])
            ->name('spmb-cms.gelombang.destroy');
        Route::post('spmb-cms/banner', [SpmbCmsController::class, 'storeBanner'])->name('spmb-cms.banner.store');
        Route::put('spmb-cms/banner/{banner}', [SpmbCmsController::class, 'updateBanner'])
            ->name('spmb-cms.banner.update');
        Route::delete('spmb-cms/banner/{banner}', [SpmbCmsController::class, 'destroyBanner'])
            ->name('spmb-cms.banner.destroy');
        Route::put('spmb-cms/konten', [SpmbCmsController::class, 'updateContents'])
            ->name('spmb-cms.contents.update');
        Route::put('spmb/{spmb}', [AdminSpmbController::class, 'update'])->name('spmb.update');
        Route::delete('spmb/{spmb}', [AdminSpmbController::class, 'destroy'])->name('spmb.destroy');
        Route::patch('spmb/{spmb}/terima', [AdminSpmbController::class, 'accept'])->name('spmb.accept');
        Route::patch('spmb/{spmb}/tolak', [AdminSpmbController::class, 'reject'])->name('spmb.reject');
        Route::patch('spmb/{spmb}/targets/{target}/terima', [AdminSpmbController::class, 'acceptTarget'])
            ->name('spmb.targets.accept');
        Route::patch('spmb/{spmb}/targets/{target}/tolak', [AdminSpmbController::class, 'rejectTarget'])
            ->name('spmb.targets.reject');
        Route::get('spmb/{spmb}/berkas-pdf', [AdminSpmbController::class, 'downloadDocumentsPdf'])
            ->name('spmb.berkas-pdf');
        Route::get('spmb/{spmb}/berkas', [AdminSpmbController::class, 'download'])->name('spmb.berkas');

        Route::resource('beasiswa', BeasiswaController::class)
            ->except(['create', 'edit', 'show']);

        Route::get('jadwal/template', [AdminJadwalController::class, 'template'])
            ->name('jadwal.template');
        Route::post('jadwal/import', [AdminJadwalController::class, 'import'])
            ->name('jadwal.import');
        Route::post('jadwal/generate', [AdminJadwalController::class, 'generate'])
            ->name('jadwal.generate');
        Route::get('jadwal/cetak', [AdminJadwalController::class, 'printSchedule'])
            ->name('jadwal.cetak');
        Route::patch('jadwal/{tahun_ajaran}/publish', [AdminJadwalController::class, 'publish'])
            ->name('jadwal.publish');

        Route::resource('jadwal', AdminJadwalController::class)
            ->except(['create', 'edit', 'show'])
            ->parameters(['jadwal' => 'jadwal']);

        Route::get('timetable/master', [TimetableMasterController::class, 'index'])
            ->name('timetable.master.index');
        Route::post(
            'timetable/master/periods/initialize-standard',
            [TimetableMasterController::class, 'initializeStandardPeriods'],
        )->name('timetable.master.periods.initialize');
        Route::post('timetable/master/periods', [TimetableMasterController::class, 'storePeriod'])
            ->name('timetable.master.periods.store');
        Route::put('timetable/master/periods/{timetablePeriod}', [TimetableMasterController::class, 'updatePeriod'])
            ->name('timetable.master.periods.update');
        Route::delete(
            'timetable/master/periods/{timetablePeriod}',
            [TimetableMasterController::class, 'destroyPeriod'],
        )->name('timetable.master.periods.destroy');
        Route::post('timetable/master/room-groups', [TimetableMasterController::class, 'storeRoomGroup'])
            ->name('timetable.master.room-groups.store');
        Route::put(
            'timetable/master/room-groups/{timetableRoomGroup}',
            [TimetableMasterController::class, 'updateRoomGroup'],
        )->name('timetable.master.room-groups.update');
        Route::delete(
            'timetable/master/room-groups/{timetableRoomGroup}',
            [TimetableMasterController::class, 'destroyRoomGroup'],
        )->name('timetable.master.room-groups.destroy');
        Route::post('timetable/master/lessons/sync', [TimetableMasterController::class, 'syncLessons'])
            ->name('timetable.master.lessons.sync');
        Route::put(
            'timetable/master/lessons/{timetableLesson}',
            [TimetableMasterController::class, 'updateLesson'],
        )->name('timetable.master.lessons.update');
        Route::get('timetable/constraints', [TimetableConstraintController::class, 'index'])
            ->name('timetable.constraints.index');
        Route::put('timetable/constraints', [TimetableConstraintController::class, 'update'])
            ->name('timetable.constraints.update');
        Route::delete('timetable/constraints', [TimetableConstraintController::class, 'destroy'])
            ->name('timetable.constraints.destroy');
        Route::post('timetable/constraints/copy', [TimetableConstraintController::class, 'copy'])
            ->name('timetable.constraints.copy');
        Route::put('timetable/constraints/rules', [TimetableRuleSettingController::class, 'update'])
            ->name('timetable.constraints.rules.update');
        Route::delete('timetable/constraints/rules', [TimetableRuleSettingController::class, 'destroy'])
            ->name('timetable.constraints.rules.destroy');
        Route::post('timetable/constraints/rules/copy', [TimetableRuleSettingController::class, 'copy'])
            ->name('timetable.constraints.rules.copy');
        Route::get('timetable/runs', [TimetableScheduleRunController::class, 'index'])
            ->name('timetable.runs.index');
        Route::post('timetable/runs/generate', [TimetableScheduleRunController::class, 'generate'])
            ->name('timetable.runs.generate');
        Route::get('timetable/runs/solver/snapshot', [TimetableScheduleRunController::class, 'solverSnapshot'])
            ->name('timetable.runs.solver.snapshot');
        Route::post('timetable/runs/solver/results', [TimetableScheduleRunController::class, 'storeSolverResult'])
            ->name('timetable.runs.solver.store');
        Route::post('timetable/runs/{scheduleRun}/publish', [TimetableScheduleRunController::class, 'publishDraft'])
            ->whereNumber('scheduleRun')
            ->name('timetable.runs.publish');
        Route::post('timetable/runs/{scheduleRun}/unpublish', [TimetableScheduleRunController::class, 'unpublish'])
            ->whereNumber('scheduleRun')
            ->name('timetable.runs.unpublish');
        Route::post('timetable/runs/{scheduleRun}/regenerate', [TimetableScheduleRunController::class, 'regenerateDraft'])
            ->whereNumber('scheduleRun')
            ->name('timetable.runs.regenerate');
        Route::post('timetable/runs/{scheduleRun}/auto-place-unplaced', [TimetableScheduleRunController::class, 'autoPlaceUnplaced'])
            ->whereNumber('scheduleRun')
            ->name('timetable.runs.auto-place-unplaced');
        Route::get('timetable/runs/{scheduleRun}/preview', [TimetableScheduleRunController::class, 'preview'])
            ->whereNumber('scheduleRun')
            ->name('timetable.runs.preview');
        Route::get('timetable/runs/{scheduleRun}', [TimetableScheduleRunController::class, 'show'])
            ->whereNumber('scheduleRun')
            ->name('timetable.runs.show');
        Route::patch('timetable/runs/{scheduleRun}/cards/{timetableLesson}/lock', [TimetableScheduleRunController::class, 'updateCardLock'])
            ->whereNumber(['scheduleRun', 'timetableLesson'])
            ->name('timetable.runs.cards.lock');
        Route::patch('timetable/runs/{scheduleRun}/blocks', [TimetableScheduleRunController::class, 'moveBlock'])
            ->whereNumber('scheduleRun')
            ->name('timetable.runs.blocks.move');
        Route::post('timetable/runs/{scheduleRun}/clone', [TimetableScheduleRunController::class, 'cloneDraft'])
            ->whereNumber('scheduleRun')
            ->name('timetable.runs.clone');
        Route::delete('timetable/runs/{scheduleRun}', [TimetableScheduleRunController::class, 'destroy'])
            ->whereNumber('scheduleRun')
            ->name('timetable.runs.destroy');

        Route::get('tagihan', [AdminTagihanController::class, 'index'])->name('tagihan.index');
        Route::delete('tagihan/bulk', [AdminTagihanController::class, 'destroyMany'])
            ->name('tagihan.bulk-destroy');
        Route::post('tagihan/generate', [AdminTagihanController::class, 'generate'])->name('tagihan.generate');
        Route::delete('tagihan/{tagihan}', [AdminTagihanController::class, 'destroy'])
            ->name('tagihan.destroy');
        Route::patch('tagihan/{tagihan}/lunas', [AdminTagihanController::class, 'markPaid'])->name('tagihan.mark-paid');
        Route::patch('tagihan/{tagihan}/whatsapp-terkirim', [AdminTagihanController::class, 'markWhatsAppSent'])
            ->name('tagihan.mark-whatsapp-sent');

        Route::get('ujian', [AdminUjianController::class, 'index'])->name('ujian.index');
        Route::delete('ujian/{ujian}/peserta/{siswa}', [AdminUjianController::class, 'resetSession'])
            ->name('ujian.reset-session');
        Route::get('hasil-ujian', [AdminHasilUjianController::class, 'index'])->name('hasil-ujian.index');
        Route::get('hasil-ujian/export', [AdminHasilUjianController::class, 'export'])
            ->name('hasil-ujian.export');
        Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('presensi-harian-kelas', [AbsensiHarianKelasController::class, 'index'])
            ->name('presensi-harian-kelas.index');
        Route::post('presensi-harian-kelas', [AbsensiHarianKelasController::class, 'store'])
            ->name('presensi-harian-kelas.store');
        Route::get('administrasi-kelas', [AdministrasiKelasController::class, 'index'])
            ->name('administrasi-kelas.index');
        Route::get('administrasi-kelas/pdf', [AdministrasiKelasController::class, 'pdf'])
            ->name('administrasi-kelas.pdf');
        Route::get('administrasi-kelas/absen-kelas', [AdministrasiKelasController::class, 'absenKelas'])
            ->name('administrasi-kelas.absen-kelas');
        Route::get('administrasi-kelas/absen-guru', [AdministrasiKelasController::class, 'absenGuru'])
            ->name('administrasi-kelas.absen-guru');
        Route::get('administrasi-kelas/nilai-akhir', [AdministrasiKelasController::class, 'nilaiAkhir'])
            ->name('administrasi-kelas.nilai-akhir');

        Route::get('pengaturan', [PengaturanSekolahController::class, 'index'])->name('pengaturan.index');
        Route::put('pengaturan', [PengaturanSekolahController::class, 'update'])->name('pengaturan.update');
        Route::post('pengaturan/logo-cover', [PengaturanSekolahController::class, 'updateCoverLogo'])
            ->name('pengaturan.logo-cover.update');
        Route::get('ekstrakurikuler/rekap', [EkstrakurikulerReportController::class, 'index'])
            ->name('ekstrakurikuler.rekap');
        Route::post('ekstrakurikuler', [EkstrakurikulerController::class, 'store'])
            ->name('ekstrakurikuler.store');
        Route::put('ekstrakurikuler/{ekstrakurikuler}', [EkstrakurikulerController::class, 'update'])
            ->name('ekstrakurikuler.update');
    });

Route::middleware(['auth', 'force-password-change', 'verified', 'role:guru'])
    ->prefix('guru')
    ->name('guru.')
    ->group(function () {
        Route::get('jadwal', GuruJadwalController::class)->name('jadwal.index');
        Route::get('hasil-ujian', [GuruUjianController::class, 'resultsIndex'])
            ->name('hasil-ujian.index');
        Route::get('ujian', [GuruUjianController::class, 'index'])->name('ujian.index');
        Route::get('ujian/{ujian}/hasil/export', [GuruUjianController::class, 'exportResults'])
            ->name('ujian.hasil.export');
        Route::get('ujian/{ujian}/hasil', [GuruUjianController::class, 'results'])
            ->name('ujian.hasil');
        Route::put('ujian/{ujian}/hasil/{siswa}/esai', [GuruUjianController::class, 'gradeEssays'])
            ->name('ujian.hasil.esai');
        Route::delete('ujian/{ujian}/peserta/{siswa}', [GuruUjianController::class, 'resetSession'])
            ->name('ujian.reset-session');
        Route::post('ujian', [GuruUjianController::class, 'store'])->name('ujian.store');
        Route::put('ujian/{ujian}', [GuruUjianController::class, 'update'])->name('ujian.update');
        Route::delete('ujian/{ujian}', [GuruUjianController::class, 'destroy'])->name('ujian.destroy');
        Route::get('ujian/{ujian}/soal/template', [GuruUjianController::class, 'questionTemplate'])
            ->name('ujian.soal.template');
        Route::post('ujian/{ujian}/soal/import', [GuruUjianController::class, 'importQuestions'])
            ->name('ujian.soal.import');
        Route::post('ujian/{ujian}/soal', [GuruUjianController::class, 'storeQuestion'])->name('ujian.soal.store');
        Route::put('ujian/{ujian}/soal/{soal}', [GuruUjianController::class, 'updateQuestion'])
            ->name('ujian.soal.update');
        Route::delete('ujian/{ujian}/soal/{soal}', [GuruUjianController::class, 'destroyQuestion'])
            ->name('ujian.soal.destroy');
        Route::get('nilai', [GuruNilaiController::class, 'index'])->name('nilai.index');
        Route::post('nilai', [GuruNilaiController::class, 'store'])->name('nilai.store');
        Route::get('nilai-pesantren', [GuruNilaiPesantrenController::class, 'index'])->name('nilai-pesantren.index');
        Route::post('nilai-pesantren', [GuruNilaiPesantrenController::class, 'store'])->name('nilai-pesantren.store');
        Route::get('nilai-pkl', [NilaiPklController::class, 'index'])->name('nilai-pkl.index');
        Route::get('nilai-pkl/template', [NilaiPklController::class, 'template'])->name('nilai-pkl.template');
        Route::post('nilai-pkl', [NilaiPklController::class, 'store'])->name('nilai-pkl.store');
        Route::post('nilai-pkl/import', [NilaiPklController::class, 'import'])->name('nilai-pkl.import');
        Route::get('sertifikat-pkl', [SertifikatPklController::class, 'index'])->name('sertifikat-pkl.index');
        Route::post('sertifikat-pkl/pengaturan', [SertifikatPklController::class, 'updateSettings'])
            ->name('sertifikat-pkl.pengaturan.update');
        Route::get('sertifikat-pkl/asset/{kelasId}/{asset}', [SertifikatPklController::class, 'asset'])
            ->whereNumber('kelasId')
            ->whereIn('asset', ['depan', 'belakang', 'font'])
            ->name('sertifikat-pkl.asset');
        Route::get('sertifikat-pkl/cetak', [SertifikatPklController::class, 'print'])
            ->name('sertifikat-pkl.cetak');
        Route::get('rapor-wali', [RaporWaliController::class, 'index'])->name('rapor-wali.index');
        Route::post('rapor-wali', [RaporWaliController::class, 'store'])->name('rapor-wali.store');
        Route::match(['put', 'post'],
            'wali-kelas/{kelas}/siswa/{siswa}',
            [WaliKelasSiswaController::class, 'update'],
        )->name('wali-kelas.siswa.update');
    });

Route::middleware(['auth', 'force-password-change', 'verified', 'role:guru'])
    ->prefix('bk')
    ->name('bk.')
    ->group(function (): void {
        Route::get('rekap-absensi', [GuruBkRekapAbsensiController::class, 'index'])
            ->name('rekap-absensi.index');
        Route::post('rekap-absensi', [GuruBkRekapAbsensiController::class, 'store'])
            ->name('rekap-absensi.store');
    });

Route::middleware(['auth', 'force-password-change', 'verified', 'role:guru'])
    ->prefix('ekstrakurikuler')
    ->name('ekstrakurikuler.')
    ->group(function (): void {
        Route::get('input-nilai', [EkstrakurikulerNilaiController::class, 'index'])
            ->name('input-nilai.index');
        Route::post('input-nilai/kelas', [EkstrakurikulerNilaiController::class, 'storeClass'])
            ->name('input-nilai.kelas.store');
        Route::post('input-nilai/anggota', [EkstrakurikulerNilaiController::class, 'storeMember'])
            ->name('input-nilai.member.store');
        Route::delete('input-nilai/anggota/{siswa}', [EkstrakurikulerNilaiController::class, 'destroyMember'])
            ->name('input-nilai.member.destroy');
    });

Route::middleware(['auth', 'force-password-change', 'verified', 'role:guru'])
    ->prefix('kepesantrenan')
    ->name('kepesantrenan.')
    ->group(function (): void {
        Route::get('rekap-sholat', [KaprogKepesantrenanController::class, 'index'])
            ->name('rekap-sholat.index');
        Route::put('rekap-sholat/bulan', [KaprogKepesantrenanController::class, 'updateMonths'])
            ->name('rekap-sholat.months.update');
        Route::put('rekap-sholat/template', [KaprogKepesantrenanController::class, 'updateTemplates'])
            ->name('rekap-sholat.templates.update');
        Route::post('rekap-sholat/rekap', [KaprogKepesantrenanController::class, 'storeAttendance'])
            ->name('rekap-sholat.attendance.store');
    });

Route::middleware(['auth', 'force-password-change', 'verified', 'role:guru'])
    ->prefix('walikelas')
    ->name('walikelas.')
    ->group(function (): void {
        Route::get('rapor-pesantren', [RaporPesantrenController::class, 'waliIndex'])
            ->name('rapor-pesantren.index');
        Route::get('rapor-pesantren/{kelas}/cetak', [RaporPesantrenController::class, 'waliPrintClass'])
            ->name('rapor-pesantren.kelas.cetak');
        Route::get('rapor-pesantren/{kelas}/{siswa}/cetak', [RaporPesantrenController::class, 'waliPrintStudent'])
            ->name('rapor-pesantren.siswa.cetak');
        Route::get('rapor-pkl', [RaporPklController::class, 'index'])
            ->name('rapor-pkl.index');
        Route::put('rapor-pkl', [RaporPklController::class, 'store'])
            ->name('rapor-pkl.store');
        Route::get('rapor-pkl/{kelas}/cetak', [RaporPklController::class, 'printClass'])
            ->name('rapor-pkl.kelas.cetak');
        Route::get('rapor-pkl/{kelas}/{siswa}/cetak', [RaporPklController::class, 'printStudent'])
            ->name('rapor-pkl.siswa.cetak');
    });

Route::middleware(['auth', 'force-password-change', 'verified', 'role:siswa'])
    ->prefix('siswa')
    ->name('siswa.')
    ->group(function () {
        Route::get('spmb/cetak', [SiswaSpmbController::class, 'print'])->name('spmb.cetak');
        Route::get('spmb', [SiswaSpmbController::class, 'index'])->name('spmb.index');
        Route::post('spmb', [SiswaSpmbController::class, 'store'])->name('spmb.store');
        Route::patch('spmb/notifikasi-penerimaan', [SiswaSpmbController::class, 'markAcceptanceNotificationSeen'])
            ->name('spmb.acceptance-notification.seen');
        Route::delete('spmb/berkas/{berkas}', [SiswaSpmbController::class, 'destroyDocument'])
            ->name('spmb.berkas.destroy');
        Route::get('spmb/berkas', [SiswaSpmbController::class, 'download'])->name('spmb.berkas');
        Route::get('jadwal', SiswaJadwalController::class)->name('jadwal.index');
        Route::get('tagihan', [SiswaTagihanController::class, 'index'])->name('tagihan.index');
        Route::get('ujian', [SiswaUjianController::class, 'index'])->name('ujian.index');
        Route::post('ujian/{ujian}/mulai', [SiswaUjianController::class, 'start'])->name('ujian.start');
        Route::patch('ujian/{ujian}/jawaban', [SiswaUjianController::class, 'saveAnswer'])
            ->name('ujian.save-answer');
        Route::post('ujian/{ujian}/pelanggaran', [SiswaUjianController::class, 'recordViolation'])
            ->name('ujian.violation');
        Route::post('ujian/{ujian}/selesai', [SiswaUjianController::class, 'finish'])->name('ujian.finish');
        Route::get('ujian/{ujian}', [SiswaUjianController::class, 'show'])->name('ujian.show');
        Route::get('rapor', [SiswaRaporController::class, 'index'])->name('rapor.index');
    });

Route::middleware(['auth', 'force-password-change', 'verified', 'role:admin,guru,waka_kurikulum,waka_kesiswaan,kepala_sekolah'])
    ->prefix('guru-piket')
    ->name('guru-piket.')
    ->middleware('guru-piket.active')
    ->group(function (): void {
        Route::get('/', [GuruPiketController::class, 'index'])->name('index');
        Route::post('jadwal/mingguan', [GuruPiketController::class, 'updateWeeklySchedules'])
            ->name('schedules.weekly.update');
        Route::post('absensi', [GuruPiketController::class, 'storeAttendance'])->name('absensi.store');
        Route::delete('absensi/{absensiHarianKelas}', [GuruPiketController::class, 'destroyAttendance'])
            ->whereNumber('absensiHarianKelas')
            ->name('absensi.destroy');

        Route::post('surat-izin', [GuruPiketController::class, 'storeSuratIzin'])->name('surat-izin.store');
        Route::put('surat-izin/{suratIzinPiket}', [GuruPiketController::class, 'updateSuratIzin'])
            ->whereNumber('suratIzinPiket')
            ->name('surat-izin.update');
        Route::delete('surat-izin/{suratIzinPiket}', [GuruPiketController::class, 'destroySuratIzin'])
            ->whereNumber('suratIzinPiket')
            ->name('surat-izin.destroy');

        Route::get('guru-tidak-hadir/jadwal', [GuruPiketController::class, 'jadwalGuru'])
            ->name('guru-tidak-hadir.jadwal');
        Route::post('guru-tidak-hadir', [GuruPiketController::class, 'storeGuruTidakHadir'])
            ->name('guru-tidak-hadir.store');
        Route::put('guru-tidak-hadir/{guruTidakHadirPiket}', [GuruPiketController::class, 'updateGuruTidakHadir'])
            ->whereNumber('guruTidakHadirPiket')
            ->name('guru-tidak-hadir.update');
        Route::delete('guru-tidak-hadir/{guruTidakHadirPiket}', [GuruPiketController::class, 'destroyGuruTidakHadir'])
            ->whereNumber('guruTidakHadirPiket')
            ->name('guru-tidak-hadir.destroy');
    });

Route::middleware(['auth', 'force-password-change', 'verified', 'role:admin,guru,waka_kurikulum,waka_kesiswaan,kepala_sekolah'])
    ->get('rekap-kehadiran', [RekapKehadiranController::class, 'index'])
    ->name('rekap-kehadiran.index');

Route::middleware(['auth', 'force-password-change', 'verified', 'role:admin,waka_kesiswaan'])
    ->get('rekap-kehadiran/bulanan', [RekapKehadiranController::class, 'monthly'])
    ->name('rekap-kehadiran.bulanan');

Route::middleware(['auth', 'force-password-change'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/username', [ProfileController::class, 'updateUsername'])->name('profile.username.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::get('/public-files/{path}', function (string $path): StreamedResponse {
    abort_unless(Storage::disk('public')->exists($path), 404);

    return Storage::disk('public')->response($path);
})->where('path', '.*')->name('public-files.show');
