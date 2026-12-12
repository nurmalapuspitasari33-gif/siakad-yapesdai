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

        abort_unless(
            $user?->role === 'guru'
                && in_array($user->guru?->jabatan_kurikulum, ['waka_kurikulum', 'asisten_waka_kurikulum'], true)
                && in_array($request->route()?->getName(), self::ALLOWED_ROUTE_NAMES, true),
            403,
        );

        return $next($request);
    }
}
