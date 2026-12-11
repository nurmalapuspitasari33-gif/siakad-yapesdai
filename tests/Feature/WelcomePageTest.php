<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SpmbCmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Inertia;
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

    public function test_spmb_brochure_page_redirects_guests_to_the_static_html_brochure(): void
    {
        $this->get(route('spmb.brochure'))
            ->assertRedirect(url('/spmb/brosur/lihat-brosur.html'));
    }

    public function test_spmb_brochure_uses_full_page_navigation_for_inertia_visits(): void
    {
        $this->get(route('spmb.home'))->assertOk();

        $this->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => Inertia::getVersion(),
        ])
            ->get(route('spmb.brochure'))
            ->assertConflict()
            ->assertHeader('X-Inertia-Location', url('/spmb/brosur/lihat-brosur.html'));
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
}
