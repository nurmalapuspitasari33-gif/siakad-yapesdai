<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_kaprog_kepesantrenan')->default(false);
        });

        Schema::create('mapel_pesantrens', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_mapel')->unique();
            $table->string('kode_mapel')->nullable()->unique();
            $table->unsignedTinyInteger('kkm')->default(75);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('mapel_pesantren_tingkat', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('mapel_pesantren_id')->constrained()->restrictOnDelete();
            $table->enum('tingkat', ['X', 'XI', 'XII']);
            $table->timestamps();
            $table->unique(['mapel_pesantren_id', 'tingkat'], 'mapel_pesantren_tingkat_unique');
        });

        Schema::create('penugasan_guru_pesantrens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('mapel_pesantren_id')->constrained()->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained()->restrictOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained()->restrictOnDelete();
            $table->string('semester', 10);
            $table->timestamps();
            $table->unique(
                ['mapel_pesantren_id', 'kelas_id', 'tahun_ajaran_id', 'semester'],
                'penugasan_pesantren_scope_unique',
            );
            $table->index(['user_id', 'tahun_ajaran_id', 'semester'], 'penugasan_pesantren_user_term_index');
        });

        Schema::create('nilai_pesantrens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('siswa_id')->constrained()->restrictOnDelete();
            $table->foreignId('mapel_pesantren_id')->constrained()->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained()->restrictOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained()->restrictOnDelete();
            $table->string('semester', 10);
            $table->unsignedTinyInteger('nilai_akhir');
            $table->timestamps();
            $table->unique(
                ['siswa_id', 'mapel_pesantren_id', 'kelas_id', 'tahun_ajaran_id', 'semester'],
                'nilai_pesantren_scope_unique',
            );
            $table->index(['kelas_id', 'tahun_ajaran_id', 'semester'], 'nilai_pesantren_class_term_index');
        });

        Schema::create('pengaturan_bulan_sholats', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained()->restrictOnDelete();
            $table->string('semester', 10);
            $table->unsignedTinyInteger('bulan');
            $table->string('nama_bulan');
            $table->boolean('is_aktif')->default(true);
            $table->unsignedSmallInteger('target_dhuha')->default(0);
            $table->unsignedSmallInteger('target_dhuhur')->default(0);
            $table->timestamps();
            $table->unique(['tahun_ajaran_id', 'semester', 'bulan'], 'pengaturan_bulan_sholat_scope_unique');
        });

        Schema::create('rekap_sholat_bulanans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('siswa_id')->constrained()->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained()->restrictOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained()->restrictOnDelete();
            $table->string('semester', 10);
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('hadir_dhuha')->default(0);
            $table->unsignedSmallInteger('hadir_dhuhur')->default(0);
            $table->timestamps();
            $table->unique(
                ['siswa_id', 'kelas_id', 'tahun_ajaran_id', 'semester', 'bulan'],
                'rekap_sholat_bulanan_scope_unique',
            );
            $table->index(['kelas_id', 'tahun_ajaran_id', 'semester', 'bulan'], 'rekap_sholat_bulanan_class_month_index');
        });

        Schema::create('pengaturan_kepesantrenans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained()->restrictOnDelete();
            $table->string('semester', 10);
            $table->text('template_akhlak');
            $table->text('template_kepribadian');
            $table->timestamps();
            $table->unique(['tahun_ajaran_id', 'semester'], 'pengaturan_kepesantrenan_term_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaturan_kepesantrenans');
        Schema::dropIfExists('rekap_sholat_bulanans');
        Schema::dropIfExists('pengaturan_bulan_sholats');
        Schema::dropIfExists('nilai_pesantrens');
        Schema::dropIfExists('penugasan_guru_pesantrens');
        Schema::dropIfExists('mapel_pesantren_tingkat');
        Schema::dropIfExists('mapel_pesantrens');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('is_kaprog_kepesantrenan');
        });
    }
};
