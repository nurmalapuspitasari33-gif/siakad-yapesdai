<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('gurus', 'kode_guru')) {
            Schema::table('gurus', function (Blueprint $table): void {
                $table->string('kode_guru', 10)->nullable()->after('nama_lengkap');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('gurus', 'kode_guru')) {
            Schema::table('gurus', function (Blueprint $table): void {
                $table->dropColumn('kode_guru');
            });
        }
    }
};
