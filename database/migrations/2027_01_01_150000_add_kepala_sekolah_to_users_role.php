<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['admin', 'guru', 'siswa', 'waka_kesiswaan', 'kepala_sekolah'])
                ->default('siswa')
                ->change();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->where('role', 'kepala_sekolah')->exists()) {
            throw new RuntimeException(
                'Cannot roll back: assign Kepala Sekolah users another role first.',
            );
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['admin', 'guru', 'siswa', 'waka_kesiswaan'])
                ->default('siswa')
                ->change();
        });
    }
};
