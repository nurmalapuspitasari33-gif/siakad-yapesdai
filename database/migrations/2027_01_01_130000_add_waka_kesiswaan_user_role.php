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
            $table->enum('role', ['admin', 'guru', 'siswa', 'waka_kesiswaan'])
                ->default('siswa')
                ->change();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->where('role', 'waka_kesiswaan')->exists()) {
            throw new RuntimeException(
                'Cannot roll back: assign Waka Kesiswaan users another role first.',
            );
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['admin', 'guru', 'siswa'])
                ->default('siswa')
                ->change();
        });
    }
};
