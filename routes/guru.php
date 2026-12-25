<?php

use App\Http\Controllers\Guru\AbsensiHarianKelasController;
use App\Http\Controllers\Guru\AdministrasiKelasController;
use App\Http\Controllers\Guru\NilaiController;
use App\Http\Controllers\Guru\PresensiController;
use App\Http\Controllers\Guru\PenilaianAdministrasiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'force-password-change', 'verified', 'role:guru'])
    ->prefix('guru')
    ->name('guru.')
    ->group(function (): void {
        Route::get('presensi/{jadwal}', [PresensiController::class, 'show'])->name('presensi.show');
        Route::post('presensi/{jadwal}', [PresensiController::class, 'store'])->name('presensi.store');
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
        Route::get('administrasi-kelas/penilaian', [PenilaianAdministrasiController::class, 'index'])
            ->name('administrasi-kelas.penilaian.index');
        Route::post('administrasi-kelas/penilaian', [PenilaianAdministrasiController::class, 'store'])
            ->name('administrasi-kelas.penilaian.store');
        Route::post('administrasi-kelas/penilaian/tarik-ujian', [PenilaianAdministrasiController::class, 'importExamResults'])
            ->name('administrasi-kelas.penilaian.import-ujian');
        Route::post('nilai/tarik-ujian', [NilaiController::class, 'importExamResults'])
            ->name('nilai.import-ujian');
        Route::post('nilai/tarik-rata-rata-tp-lm', [NilaiController::class, 'importAdministrativeAssessmentAverages'])
            ->name('nilai.import-rata-rata-tp-lm');
    });
