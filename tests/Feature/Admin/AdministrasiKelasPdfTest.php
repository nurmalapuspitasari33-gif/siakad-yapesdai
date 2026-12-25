<?php

namespace Tests\Feature\Admin;

use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdministrasiKelasPdfTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_blanko_download_contains_one_pdf_page_for_every_class_in_selected_term(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => 'X AKL',
            'tingkat' => 10,
        ]);
        Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => 'XI AKL',
            'tingkat' => 11,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.administrasi-kelas.pdf', [
            'tab' => 'absen-kelas',
            'mode' => 'blanko',
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => 'ganjil',
            'bulan' => 12,
        ]));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        preg_match_all('/\/Type\s*\/Page\b/', $response->getContent(), $pages);
        $this->assertSame(2, count($pages[0]));
    }
}
