<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KurikulumAccessMiddleware
{
    private const ALLOWED_ROUTE_NAMES = [
        'admin.tugas-mengajar.index',
        'admin.tugas-mengajar.store',
        'admin.tugas-mengajar.update',
        'admin.tugas-mengajar.destroy',
        'admin.tugas-mengajar.template',
        'admin.tugas-mengajar.import',
        'admin.tugas-mengajar.copy-semester',
        'admin.jadwal.index',
        'admin.jadwal.store',
        'admin.jadwal.update',
        'admin.jadwal.destroy',
        'admin.jadwal.template',
        'admin.jadwal.import',
        'admin.jadwal.generate',
        'admin.jadwal.cetak',
        'admin.jadwal.publish',
        'admin.mapel.index',
        'admin.mapel.store',
        'admin.mapel.update',
        'admin.mapel.destroy',
        'admin.mapel.template-kokurikuler.update',
        'admin.mapel.urutan-rapor.update',
        'admin.mapel.urutan-rapor.program-kelas-x.update',
        'admin.kepesantrenan.index',
        'admin.kepesantrenan.mapel.store',
        'admin.kepesantrenan.mapel.update',
        'admin.kepesantrenan.mapel.destroy',
        'admin.kepesantrenan.tingkat.update',
        'admin.kepesantrenan.rapor-urutan.update',
        'admin.administrasi-kelas.index',
        'admin.administrasi-kelas.pdf',
        'admin.administrasi-kelas.absen-kelas',
        'admin.administrasi-kelas.absen-guru',
        'admin.administrasi-kelas.nilai-akhir',
        'admin.timetable.master.index',
        'admin.timetable.master.periods.initialize',
        'admin.timetable.master.periods.store',
        'admin.timetable.master.periods.update',
        'admin.timetable.master.periods.destroy',
        'admin.timetable.master.room-groups.store',
        'admin.timetable.master.room-groups.update',
        'admin.timetable.master.room-groups.destroy',
        'admin.timetable.master.lessons.sync',
        'admin.timetable.master.lessons.update',
        'admin.timetable.constraints.index',
        'admin.timetable.constraints.update',
        'admin.timetable.constraints.destroy',
        'admin.timetable.constraints.copy',
        'admin.timetable.constraints.rules.update',
        'admin.timetable.constraints.rules.destroy',
        'admin.timetable.constraints.rules.copy',
        'admin.timetable.runs.index',
        'admin.timetable.runs.generate',
        'admin.timetable.runs.regenerate',
        'admin.timetable.runs.auto-place-unplaced',
        'admin.timetable.runs.show',
        'admin.timetable.runs.cards.lock',
        'admin.timetable.runs.blocks.move',
        'admin.timetable.runs.clone',
        'admin.timetable.runs.destroy',
    ];

    private const ASISTEN_ROUTE_NAMES = [
        'admin.tugas-mengajar.index',
        'admin.tugas-mengajar.store',
        'admin.tugas-mengajar.update',
        'admin.tugas-mengajar.template',
        'admin.tugas-mengajar.import',
        'admin.jadwal.index',
        'admin.jadwal.cetak',
        'admin.mapel.index',
        'admin.administrasi-kelas.index',
        'admin.administrasi-kelas.pdf',
        'admin.administrasi-kelas.absen-kelas',
        'admin.administrasi-kelas.absen-guru',
        'admin.administrasi-kelas.nilai-akhir',
        'admin.timetable.master.index',
        'admin.timetable.master.lessons.sync',
        'admin.timetable.master.lessons.update',
        'admin.timetable.constraints.index',
        'admin.timetable.constraints.update',
        'admin.timetable.constraints.destroy',
        'admin.timetable.constraints.copy',
        'admin.timetable.runs.index',
        'admin.timetable.runs.show',
    ];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->role === 'admin') {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        $canManageCurriculum = $user?->isWakaKurikulum()
            && in_array($routeName, self::ALLOWED_ROUTE_NAMES, true);
        $canAssistWithTimetable = $user?->isAsistenKurikulum()
            && in_array($routeName, self::ASISTEN_ROUTE_NAMES, true);

        abort_unless($canManageCurriculum || $canAssistWithTimetable, 403);

        return $next($request);
    }
}
