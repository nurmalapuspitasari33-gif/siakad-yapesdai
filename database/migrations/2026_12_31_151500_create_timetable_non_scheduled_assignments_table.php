<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timetable_non_scheduled_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->restrictOnDelete();
            $table->string('semester', 10);
            $table->foreignId('teacher_id')->constrained('gurus')->restrictOnDelete();
            $table->string('label');
            $table->unsignedInteger('jp');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['tahun_ajaran_id', 'semester', 'sort_order'], 'non_scheduled_term_sort_idx');
            $table->unique(
                ['tahun_ajaran_id', 'semester', 'teacher_id', 'label'],
                'non_scheduled_teacher_label_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_non_scheduled_assignments');
    }
};
