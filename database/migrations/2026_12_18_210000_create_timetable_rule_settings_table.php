<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timetable_rule_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->string('semester', 10);
            $table->unsignedTinyInteger('max_teacher_jp_per_day')->nullable();
            $table->unsignedTinyInteger('max_teacher_gaps_per_day')->nullable();
            $table->unsignedTinyInteger('max_teacher_teaching_days')->nullable();
            $table->unsignedTinyInteger('break_cutting_weight')->default(50);
            $table->unsignedTinyInteger('productive_block_weight')->default(50);
            $table->timestamps();
            $table->unique(
                ['academic_year_id', 'semester'],
                'timetable_rule_settings_term_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_rule_settings');
    }
};
