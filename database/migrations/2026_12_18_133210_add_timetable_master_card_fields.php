<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('timetable_periods', function (Blueprint $table): void {
            $table->string('period_type', 20)->default('lesson');
        });

        DB::table('timetable_periods')
            ->where('slot_type', 'break')
            ->update(['period_type' => 'break']);

        Schema::table('timetable_lessons', function (Blueprint $table): void {
            $table->foreignId('required_room_group_id')
                ->nullable()
                ->constrained('timetable_room_groups')
                ->restrictOnDelete();
            $table->string('joint_group_key', 64)->nullable();
            $table->string('joint_group_type', 30)->nullable();
            $table->unique('tugas_mengajar_id', 'timetable_lessons_assignment_unique');
            $table->index(
                ['academic_year_id', 'semester', 'joint_group_key'],
                'timetable_lessons_joint_group_idx',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('timetable_lessons', function (Blueprint $table): void {
            $table->dropIndex('timetable_lessons_joint_group_idx');
            $table->dropUnique('timetable_lessons_assignment_unique');
            $table->dropConstrainedForeignId('required_room_group_id');
            $table->dropColumn(['joint_group_key', 'joint_group_type']);
        });

        Schema::table('timetable_periods', function (Blueprint $table): void {
            $table->dropColumn('period_type');
        });
    }
};
