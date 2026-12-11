<?php

namespace App\Http\Controllers;

use App\Models\GelombangSpmb;
use App\Models\ProgramKeahlian;
use App\Models\SpmbBanner;
use App\Models\SpmbContent;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SpmbPortalController extends Controller
{
    public function brochure(): Response
    {
        $brochureImages = SpmbBanner::query()
            ->where('unit', 'smk')
            ->where('is_active', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->limit(3)
            ->get(['gambar_path'])
            ->map(fn (SpmbBanner $banner): ?string => $banner->gambar_path
                ? Storage::disk('public')->url($banner->gambar_path)
                : null)
            ->values();

        return Inertia::render('Brochure', [
            'brochureImages' => $brochureImages,
        ]);
    }

    public function __invoke(Request $request): Response
    {
        $requestedUnit = $request->query('unit');
        $unit = is_string($requestedUnit) && array_key_exists($requestedUnit, SpmbContent::UNITS)
            ? $requestedUnit
            : 'smk';
        $isSmk = $unit === 'smk';
        $wave = $isSmk
            ? GelombangSpmb::query()
                ->where('is_active', true)
                ->latest('tanggal_mulai')
                ->first()
            : null;
        $registrationOpen = $wave !== null
            && today()->greaterThanOrEqualTo($wave->tanggal_mulai)
            && today()->lessThanOrEqualTo($wave->tanggal_selesai);
        $contents = SpmbContent::query()
            ->where('unit', $unit)
            ->get()
            ->mapWithKeys(fn (SpmbContent $content): array => [$content->content_key => $content->content]);
        $tahunAjaran = $isSmk
            ? TahunAjaran::query()->where('is_aktif', true)->first()
            : null;
        $programKeahlians = $isSmk
            ? ProgramKeahlian::query()
                ->with('konsentrasiKeahlians:id,program_keahlian_id,nama_konsentrasi')
                ->orderBy('nama_jurusan')
                ->get(['id', 'kode_jurusan', 'nama_jurusan'])
            : collect();
        $slides = SpmbBanner::query()
            ->where('unit', $unit)
            ->where('is_active', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->map(fn (SpmbBanner $banner): array => [
                'id' => $banner->id,
                'kicker' => $banner->kicker,
                'judul' => $banner->judul,
                'subjudul' => $banner->subjudul,
                'gambar_url' => $banner->gambar_path
                    ? Storage::disk('public')->url($banner->gambar_path)
                    : null,
                'cta_label' => $banner->cta_label,
                'cta_url' => $banner->cta_url,
            ]);
        $pathways = collect($contents->get('jalur_seleksi', []))
            ->map(fn (array $pathway): array => [
                ...$pathway,
                'status_buka' => (bool) ($pathway['status_buka'] ?? false),
            ])
            ->values();

        return Inertia::render('Welcome', [
            'unit' => $unit,
            'institution' => ['key' => $unit, ...SpmbContent::UNITS[$unit]],
            'units' => collect(SpmbContent::UNITS)
                ->map(fn (array $unitData, string $key): array => ['key' => $key, ...$unitData])
                ->values(),
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'programKeahlians' => $programKeahlians,
            'slides' => $slides,
            'pathways' => $pathways,
            'requirements' => $contents->get('persyaratan', []),
            'processSteps' => $contents->get('alur', []),
            'portalContacts' => $contents->get('kontak', []),
            'tahunAjaranAktif' => $tahunAjaran ? [
                'nama_tahun' => $tahunAjaran->nama_tahun,
                'semester' => $tahunAjaran->semester,
                'label' => $tahunAjaran->nama_tahun.' · Semester '.ucfirst($tahunAjaran->semester),
            ] : null,
            'wave' => $wave ? [
                'nama_gelombang' => $wave->nama_gelombang,
                'tahun_ajaran' => $wave->tahun_ajaran,
                'tanggal_mulai' => $wave->tanggal_mulai?->format('d/m/Y'),
                'tanggal_selesai' => $wave->tanggal_selesai?->format('d/m/Y'),
                'kuota' => $wave->kuota,
                'status_label' => $registrationOpen ? 'Pendaftaran Dibuka' : 'Pendaftaran Ditutup',
            ] : null,
            'statistics' => [
                'competencies' => $programKeahlians->count(),
                'pathways' => $pathways->count(),
                'registration' => $registrationOpen ? 'Pendaftaran Dibuka' : 'Pendaftaran Ditutup',
                'registration_open' => $registrationOpen,
            ],
        ]);
    }
}
