<?php

namespace Tests\Feature;

use App\Models\SpmbBanner;
use App\Models\User;
use Database\Seeders\SpmbCmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WelcomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_visiting_home_sees_the_public_spmb_portal(): void
    {
        $this->travelTo('2026-11-26 12:00:00');
        $this->seed(SpmbCmsSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('canLogin', true)
                ->where('canRegister', true)
                ->where('wave.tanggal_mulai', '01/11/2026')
                ->where('wave.tanggal_selesai', '31/07/2027')
                ->where('statistics.pathways', 3)
                ->where('statistics.registration_open', true)
                ->has('slides', 2)
                ->has('requirements', 5));
    }

    public function test_spmb_landing_page_displays_spmb_information_and_registration_options(): void
    {
        $this->seed(SpmbCmsSeeder::class);

        $this->get(route('spmb.home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('canLogin', true)
                ->where('canRegister', true));
    }

    public function test_spmb_brochure_page_is_public_and_renders_the_brochure_component(): void
    {
        $this->get(route('spmb.brochure'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Brochure')
                ->has('brochureImages', 0));
    }

    public function test_spmb_brochure_uses_active_smk_banner_images_in_order(): void
    {
        Storage::fake('public');

        $this->createBrochureBanner('Hero', 1, 'spmb/banners/hero.jpg');
        $this->createBrochureBanner('Tanpa gambar', 2, null);
        $this->createBrochureBanner('Foto pendukung', 3, 'spmb/banners/pendukung.jpg');
        $this->createBrochureBanner('Banner nonaktif', 0, 'spmb/banners/nonaktif.jpg', false);
        $this->createBrochureBanner('Banner unit lain', 0, 'spmb/banners/mts.jpg', true, 'mts');

        $this->get(route('spmb.brochure'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Brochure')
                ->has('brochureImages', 3)
                ->where('brochureImages.0', Storage::disk('public')->url('spmb/banners/hero.jpg'))
                ->where('brochureImages.1', null)
                ->where('brochureImages.2', Storage::disk('public')->url('spmb/banners/pendukung.jpg')));
    }

    public function test_homepage_displays_default_content_for_each_non_smk_institution(): void
    {
        foreach ([
            'mts' => 'Madrasah Tsanawiyah YAPESDAI',
            'ma' => 'Madrasah Aliyah / Ulya YAPESDAI',
            'ponpes' => 'Pondok Pesantren Al Fiel Kesugihan',
        ] as $unit => $institutionName) {
            $this->get(route('home', ['unit' => $unit]))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Welcome')
                    ->where('unit', $unit)
                    ->where('institution.name', $institutionName)
                    ->where('slides.0.judul', 'Selamat Datang di '.$institutionName)
                    ->where('pathways.0.judul', 'Informasi Program Pendidikan')
                    ->where('requirements.0.judul', 'Informasi Pendaftaran'));
        }
    }

    public function test_portal_shows_closed_status_when_no_wave_is_active(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('wave', null)
                ->where('statistics.registration', 'Pendaftaran Ditutup')
                ->where('statistics.registration_open', false));
    }

    public function test_authenticated_user_can_still_open_the_public_spmb_portal(): void
    {
        $this->seed(SpmbCmsSeeder::class);
        $teacher = User::factory()->create(['role' => 'guru']);

        $this->actingAs($teacher)
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Welcome'));
    }

    private function createBrochureBanner(
        string $title,
        int $order,
        ?string $imagePath,
        bool $isActive = true,
        string $unit = 'smk',
    ): SpmbBanner {
        return SpmbBanner::create([
            'unit' => $unit,
            'kicker' => 'SPMB',
            'judul' => $title,
            'subjudul' => 'Informasi penerimaan murid baru.',
            'gambar_path' => $imagePath,
            'cta_label' => 'Daftar Sekarang',
            'cta_url' => '/register',
            'urutan' => $order,
            'is_active' => $isActive,
        ]);
    }
}
