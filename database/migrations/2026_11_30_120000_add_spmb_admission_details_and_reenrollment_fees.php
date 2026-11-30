<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siswas', function (Blueprint $table): void {
            $table->string('kategori_daftar_ulang')->default('reguler');
        });

        Schema::table('pendaftaran_spmbs', function (Blueprint $table): void {
            $table->string('nisn')->nullable();
            $table->string('kategori_daftar_ulang')->default('reguler');
            $table->timestamp('diterima_at')->nullable();
            $table->boolean('notifikasi_penerimaan_dilihat')->default(false);
        });

        Schema::table('pengaturan_sekolahs', function (Blueprint $table): void {
            $table->decimal('nominal_daftar_ulang_reguler', 12, 2)->default(0);
            $table->decimal('nominal_daftar_ulang_pondok', 12, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_sekolahs', function (Blueprint $table): void {
            $table->dropColumn(['nominal_daftar_ulang_reguler', 'nominal_daftar_ulang_pondok']);
        });

        Schema::table('pendaftaran_spmbs', function (Blueprint $table): void {
            $table->dropColumn([
                'nisn',
                'kategori_daftar_ulang',
                'diterima_at',
                'notifikasi_penerimaan_dilihat',
            ]);
        });

        Schema::table('siswas', function (Blueprint $table): void {
            $table->dropColumn('kategori_daftar_ulang');
        });
    }
};
