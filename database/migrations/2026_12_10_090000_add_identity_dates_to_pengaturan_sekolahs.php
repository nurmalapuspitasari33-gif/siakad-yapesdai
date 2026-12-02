<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_sekolahs', function (Blueprint $table): void {
            $table->date('tanggal_diterima_default')->nullable();
            $table->date('tanggal_ttd_identitas')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_sekolahs', function (Blueprint $table): void {
            $table->dropColumn(['tanggal_diterima_default', 'tanggal_ttd_identitas']);
        });
    }
};
