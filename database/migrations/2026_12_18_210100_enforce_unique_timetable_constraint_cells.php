<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

return new class extends Migration
{
    public function up(): void
    {
        $duplicateCell = DB::table('timetable_constraints')
            ->select('academic_year_id', 'semester', 'entity_type', 'entity_id', 'timetable_period_id')
            ->groupBy('academic_year_id', 'semester', 'entity_type', 'entity_id', 'timetable_period_id')
            ->havingRaw('COUNT(*) > 1')
            ->first();

        if ($duplicateCell !== null) {
            throw new RuntimeException(
                'Resolve multiple timetable constraint statuses for the same target and period before migrating.',
            );
        }

        Schema::table('timetable_constraints', function (Blueprint $table): void {
            $table->dropUnique('timetable_constraints_scope_unique');
            $table->unique(
                [
                    'academic_year_id',
                    'semester',
                    'entity_type',
                    'entity_id',
                    'timetable_period_id',
                ],
                'timetable_constraints_cell_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::table('timetable_constraints', function (Blueprint $table): void {
            $table->dropUnique('timetable_constraints_cell_unique');
            $table->unique(
                [
                    'academic_year_id',
                    'semester',
                    'entity_type',
                    'entity_id',
                    'timetable_period_id',
                    'constraint_type',
                ],
                'timetable_constraints_scope_unique',
            );
        });
    }
};
