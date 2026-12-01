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
        Schema::create('penugasan_kaprog_konsentrasis', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('konsentrasi_keahlian_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->unique('konsentrasi_keahlian_id', 'penugasan_kaprog_kons_unique');
            $table->index('user_id', 'penugasan_kaprog_konsentrasi_user_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penugasan_kaprog_konsentrasis');
    }
};
