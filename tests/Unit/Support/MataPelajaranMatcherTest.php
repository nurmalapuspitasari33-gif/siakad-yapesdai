<?php

namespace Tests\Unit\Support;

use App\Support\MataPelajaranMatcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MataPelajaranMatcherTest extends TestCase
{
    #[DataProvider('curriculumSubjectNames')]
    public function test_equivalent_curriculum_names_share_a_match_key(
        string $importedName,
        string $curriculumName,
    ): void {
        $this->assertSame(
            MataPelajaranMatcher::normalize($curriculumName),
            MataPelajaranMatcher::normalize($importedName),
        );
    }

    public static function curriculumSubjectNames(): array
    {
        return [
            'AKL abbreviation' => [
                'Dasar-dasar AKL',
                'Dasar-Dasar Akuntansi dan Keuangan Lembaga',
            ],
            'DDTO parenthetical abbreviation' => [
                'Dasar-dasar Teknik Otomotif (DDTO)',
                'Dasar-Dasar Teknik Otomotif',
            ],
            'Artificial spelling and KKA abbreviation' => [
                'Koding dan Kecerdasan Artifisial (KKA)',
                'Koding dan Kecerdasan Artificial',
            ],
            'KIK parenthetical abbreviation' => [
                'Kreativitas, Inovasi dan Kewirausahaan (KIK)',
                'Kreativitas Inovasi dan Kewirausahaan',
            ],
            'PIPAS abbreviation' => [
                'PIPAS',
                'Projek Ilmu Pengetahuan Alam dan Sosial',
            ],
            'IPAS after project' => [
                'Projek IPAS',
                'Projek Ilmu Pengetahuan Alam dan Sosial',
            ],
            'PAIBP parenthetical abbreviation' => [
                'Pendidikan Agama Islam dan Budi Pekerti (PAIBP)',
                'Pendidikan Agama Islam dan Budi Pekerti',
            ],
            'PJOK punctuation and abbreviation' => [
                'Pendidikan Jasmani, Olahraga, dan Kesehatan (PJOK)',
                'Pendidikan Jasmani Olahraga dan Kesehatan',
            ],
            'Layanan Farmasi synonym' => [
                'Layanan Farmasi',
                'Pelayanan Farmasi',
            ],
        ];
    }

    public function test_layanan_farmasi_names_resolve_to_the_curriculum_code(): void
    {
        $this->assertSame('KJ06.d', MataPelajaranMatcher::curriculumCode('Layanan Farmasi'));
        $this->assertSame('KJ06.d', MataPelajaranMatcher::curriculumCode('Pelayanan Farmasi'));
    }

    #[DataProvider('pesantrenSubjectNames')]
    public function test_pesantren_names_are_classified_without_creating_general_subjects(
        string $name,
        ?string $code,
        string $canonicalName,
    ): void {
        $this->assertSame($canonicalName, MataPelajaranMatcher::pesantrenSubject($name, $code));
        $this->assertTrue(MataPelajaranMatcher::isExcludedFromGeneralReport($name, $code));
    }

    public static function pesantrenSubjectNames(): array
    {
        return [
            'imported BTQ code' => ['Unknown label', 'IMP-BTQ', 'BTQ'],
            'BTQ name' => ["Baca Tulis Al-Qur'an", null, 'BTQ'],
            'Nahwu' => ['Nahwu', null, 'Nahwu'],
            'NU studies' => ['Ke-NU-an', null, 'Ke-NU-an'],
            'Fiqih' => ['Fiqih', null, 'Fiqih'],
        ];
    }

    public function test_bimbingan_counseling_is_excluded_from_the_general_report(): void
    {
        $this->assertTrue(MataPelajaranMatcher::isExcludedFromGeneralReport('Bimbingan dan Konseling'));
        $this->assertTrue(MataPelajaranMatcher::isExcludedFromGeneralReport('BK', 'BK'));
        $this->assertFalse(MataPelajaranMatcher::isExcludedFromGeneralReport('Bahasa Indonesia'));
    }

    public function test_group_d_is_excluded_even_when_the_subject_name_is_unrecognized(): void
    {
        $this->assertTrue(MataPelajaranMatcher::isExcludedFromGeneralReport(
            'Materi Pesantren Baru',
            'MPB-01',
            'kepesantrenan',
        ));
        $this->assertFalse(MataPelajaranMatcher::isExcludedFromGeneralReport(
            'Materi Pesantren Baru',
            'MPB-01',
            'umum',
        ));
    }
}
