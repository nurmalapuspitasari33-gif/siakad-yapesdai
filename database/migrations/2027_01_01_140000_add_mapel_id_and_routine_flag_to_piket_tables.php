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
        Schema::table('guru_tidak_hadir_pikets', function (Blueprint $table): void {
            $table->foreignId('mapel_id')
                ->nullable()
                ->constrained('mata_pelajarans')
                ->nullOnDelete();
        });

        Schema::table('guru_piket_schedules', function (Blueprint $table): void {
            $table->boolean('is_rutin')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('guru_tidak_hadir_pikets', function (Blueprint $table): void {
            $table->dropForeign(['mapel_id']);
            $table->dropColumn('mapel_id');
        });

        Schema::table('guru_piket_schedules', function (Blueprint $table): void {
            $table->dropColumn('is_rutin');
        });
    }
};
