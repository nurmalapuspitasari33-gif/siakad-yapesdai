<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sertifikat_pkl_settings', function (Blueprint $table): void {
            $table->json('layout_depan')->nullable();
            $table->json('layout_belakang')->nullable();
            $table->string('custom_font_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sertifikat_pkl_settings', function (Blueprint $table): void {
            $table->dropColumn(['layout_depan', 'layout_belakang', 'custom_font_path']);
        });
    }
};
