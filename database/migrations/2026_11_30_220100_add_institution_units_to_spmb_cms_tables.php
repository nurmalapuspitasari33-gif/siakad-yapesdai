<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spmb_contents', function (Blueprint $table): void {
            $table->dropUnique('spmb_contents_key_unique');
            $table->string('unit', 20)->default('smk')->after('id');
            $table->unique(['unit', 'content_key'], 'spmb_contents_unit_key_unique');
        });

        Schema::table('spmb_banners', function (Blueprint $table): void {
            $table->string('unit', 20)->default('smk')->after('id');
            $table->index(['unit', 'is_active', 'urutan'], 'spmb_banners_unit_active_order_idx');
        });

        $this->seedNonSmkDefaults();
    }

    public function down(): void
    {
        if (
            DB::table('spmb_contents')->where('unit', '<>', 'smk')->exists()
            || DB::table('spmb_banners')->where('unit', '<>', 'smk')->exists()
        ) {
            throw new RuntimeException('Cannot roll back institution CMS data without deleting non-SMK content.');
        }

        Schema::table('spmb_contents', function (Blueprint $table): void {
            $table->dropUnique('spmb_contents_unit_key_unique');
            $table->dropColumn('unit');
            $table->unique('content_key', 'spmb_contents_key_unique');
        });

        Schema::table('spmb_banners', function (Blueprint $table): void {
            $table->dropIndex('spmb_banners_unit_active_order_idx');
            $table->dropColumn('unit');
        });
    }

    private function seedNonSmkDefaults(): void
    {
        $institutions = [
            'mts' => [
                'label' => 'MTs',
                'name' => 'Madrasah Tsanawiyah YAPESDAI',
            ],
            'ma' => [
                'label' => 'MA / Ulya',
                'name' => 'Madrasah Aliyah / Ulya YAPESDAI',
            ],
            'ponpes' => [
                'label' => 'Pondok Pesantren Al Fiel Kesugihan',
                'name' => 'Pondok Pesantren Al Fiel Kesugihan',
            ],
        ];
        $now = now();

        foreach ($institutions as $unit => $institution) {
            DB::table('spmb_banners')->insert([
                'unit' => $unit,
                'kicker' => 'YAPESDAI · Informasi Pendidikan · '.$institution['label'],
                'judul' => 'Selamat Datang di '.$institution['name'],
                'subjudul' => 'Temukan informasi program, persyaratan, dan kegiatan pendidikan melalui portal YAPESDAI.',
                'gambar_path' => null,
                'cta_label' => 'Jelajahi Informasi',
                'cta_url' => '/#jalur-seleksi',
                'urutan' => 0,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($this->defaultContents($institution) as $contentKey => $content) {
                DB::table('spmb_contents')->insert([
                    'unit' => $unit,
                    'content_key' => $contentKey,
                    'content' => json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    /**
     * @param  array{label: string, name: string}  $institution
     * @return array<string, array<mixed>>
     */
    private function defaultContents(array $institution): array
    {
        return [
            'jalur_seleksi' => [[
                'judul' => 'Informasi Program Pendidikan',
                'badge' => $institution['label'],
                'deskripsi' => 'Informasi program pendidikan '.$institution['name'].' dapat diperbarui melalui CMS YAPESDAI.',
                'jadwal_kuota' => 'Hubungi lembaga untuk memperoleh jadwal dan informasi terbaru.',
                'status_buka' => true,
            ]],
            'persyaratan' => [[
                'judul' => 'Informasi Pendaftaran',
                'deskripsi' => 'Persyaratan dan jadwal pendaftaran mengikuti ketentuan lembaga. Hubungi kontak resmi untuk informasi terbaru.',
            ]],
            'alur' => [
                [
                    'judul' => 'Hubungi Lembaga',
                    'deskripsi' => 'Tanyakan program dan jadwal pendidikan yang tersedia.',
                ],
                [
                    'judul' => 'Dapatkan Informasi',
                    'deskripsi' => 'Pelajari persyaratan dan ketentuan dari lembaga.',
                ],
                [
                    'judul' => 'Lengkapi Persyaratan',
                    'deskripsi' => 'Siapkan dokumen sesuai informasi resmi lembaga.',
                ],
                [
                    'judul' => 'Ikuti Proses Pendaftaran',
                    'deskripsi' => 'Ikuti arahan panitia atau pengelola lembaga.',
                ],
            ],
            'kontak' => [
                'nomor_whatsapp' => '',
                'nomor_telepon' => '',
                'email' => '',
                'alamat' => '',
            ],
        ];
    }
};
