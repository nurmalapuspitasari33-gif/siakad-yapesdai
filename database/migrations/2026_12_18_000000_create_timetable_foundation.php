<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        foreach (['tahun_ajarans', 'tugas_mengajars', 'jadwals'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->foreignId('academic_year_id')
                    ->nullable()
                    ->constrained('academic_years')
                    ->restrictOnDelete();
                $table->index(
                    ['academic_year_id', 'semester'],
                    $tableName.'_academic_term_idx',
                );
            });
        }

        DB::table('tahun_ajarans')
            ->orderBy('id')
            ->chunkById(100, function ($terms): void {
                foreach ($terms as $term) {
                    $now = now();
                    DB::table('academic_years')->insertOrIgnore([
                        'name' => $term->nama_tahun,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    $academicYearId = DB::table('academic_years')
                        ->where('name', $term->nama_tahun)
                        ->value('id');

                    DB::table('tahun_ajarans')
                        ->where('id', $term->id)
                        ->update(['academic_year_id' => $academicYearId]);

                    DB::table('tugas_mengajars')
                        ->where('tahun_ajaran_id', $term->id)
                        ->update(['academic_year_id' => $academicYearId]);

                    DB::table('jadwals')
                        ->where('tahun_ajaran_id', $term->id)
                        ->update(['academic_year_id' => $academicYearId]);
                }
            });

        foreach (['tahun_ajarans', 'tugas_mengajars', 'jadwals'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('academic_year_id')->nullable(false)->change();
            });
        }

        Schema::table('tugas_mengajars', function (Blueprint $table): void {
            $table->unique(
                ['academic_year_id', 'semester', 'guru_id', 'kelas_id', 'mapel_id'],
                'tugas_mengajar_academic_scope_unique',
            );
        });

        Schema::create('timetable_periods', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->string('semester', 10);
            $table->enum('day_of_week', [
                'senin',
                'selasa',
                'rabu',
                'kamis',
                'jumat',
                'sabtu',
                'minggu',
            ]);
            $table->unsignedSmallInteger('slot_order');
            $table->unsignedSmallInteger('period_number')->nullable();
            $table->enum('slot_type', ['lesson', 'break']);
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(
                ['academic_year_id', 'semester', 'day_of_week', 'slot_order'],
                'timetable_periods_day_slot_unique',
            );
            $table->unique(
                ['id', 'academic_year_id', 'semester'],
                'timetable_periods_scope_unique',
            );
            $table->index(
                ['academic_year_id', 'semester', 'day_of_week', 'period_number'],
                'timetable_periods_lookup_idx',
            );
        });

        Schema::create('timetable_room_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->enum('room_type', ['theory', 'lab', 'workshop', 'other'])->default('theory');
            $table->json('room_names');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('timetable_lessons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->string('semester', 10);
            $table->foreignId('tugas_mengajar_id')
                ->nullable()
                ->constrained('tugas_mengajars')
                ->restrictOnDelete();
            $table->foreignId('source_jadwal_id')
                ->nullable()
                ->unique()
                ->constrained('jadwals')
                ->nullOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->foreignId('guru_id')->constrained('gurus')->restrictOnDelete();
            $table->foreignId('mapel_id')
                ->nullable()
                ->constrained('mata_pelajarans')
                ->restrictOnDelete();
            $table->foreignId('mapel_pesantren_id')
                ->nullable()
                ->constrained('mapel_pesantrens')
                ->restrictOnDelete();
            $table->unsignedTinyInteger('jp_per_week');
            $table->unsignedTinyInteger('min_block')->default(1);
            $table->unsignedTinyInteger('max_block')->default(3);
            $table->json('split_pattern')->nullable();
            $table->timestamps();
            $table->unique(
                ['id', 'academic_year_id', 'semester'],
                'timetable_lessons_scope_unique',
            );
            $table->index(
                ['academic_year_id', 'semester', 'kelas_id', 'guru_id'],
                'timetable_lessons_term_people_idx',
            );
        });

        Schema::create('timetable_constraints', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->string('semester', 10);
            $table->enum('entity_type', ['teacher', 'class', 'room']);
            $table->unsignedBigInteger('entity_id');
            $table->foreignId('timetable_period_id');
            $table->enum('constraint_type', ['available', 'avoid', 'forbidden']);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign(
                ['timetable_period_id', 'academic_year_id', 'semester'],
                'timetable_constraints_period_scope_foreign',
            )->references(['id', 'academic_year_id', 'semester'])
                ->on('timetable_periods')
                ->restrictOnDelete();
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
            $table->index(
                ['academic_year_id', 'semester', 'entity_type', 'entity_id'],
                'timetable_constraints_target_idx',
            );
        });

        Schema::create('schedule_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->string('semester', 10);
            $table->unsignedInteger('version');
            $table->string('status', 20)->default('draft');
            $table->decimal('score', 9, 4)->nullable();
            $table->json('diagnostics')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();
            $table->unique(
                ['academic_year_id', 'semester', 'version'],
                'schedule_runs_term_version_unique',
            );
            $table->unique(
                ['id', 'academic_year_id', 'semester'],
                'schedule_runs_scope_unique',
            );
            $table->index(
                ['academic_year_id', 'semester', 'status'],
                'schedule_runs_term_status_idx',
            );
        });

        Schema::create('schedule_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->string('semester', 10);
            $table->foreignId('schedule_run_id');
            $table->foreignId('timetable_lesson_id');
            $table->foreignId('timetable_period_id');
            $table->foreignId('room_group_id')
                ->nullable()
                ->constrained('timetable_room_groups')
                ->nullOnDelete();
            $table->foreignId('legacy_jadwal_id')
                ->nullable()
                ->unique()
                ->constrained('jadwals')
                ->nullOnDelete();
            $table->unsignedTinyInteger('segment_number')->default(1);
            $table->unsignedTinyInteger('duration_jp');
            $table->string('room_name_snapshot')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
            $table->foreign(
                ['schedule_run_id', 'academic_year_id', 'semester'],
                'schedule_entries_run_scope_foreign',
            )->references(['id', 'academic_year_id', 'semester'])
                ->on('schedule_runs')
                ->cascadeOnDelete();
            $table->foreign(
                ['timetable_lesson_id', 'academic_year_id', 'semester'],
                'schedule_entries_lesson_scope_foreign',
            )->references(['id', 'academic_year_id', 'semester'])
                ->on('timetable_lessons')
                ->restrictOnDelete();
            $table->foreign(
                ['timetable_period_id', 'academic_year_id', 'semester'],
                'schedule_entries_period_scope_foreign',
            )->references(['id', 'academic_year_id', 'semester'])
                ->on('timetable_periods')
                ->restrictOnDelete();
            $table->unique(
                ['schedule_run_id', 'timetable_lesson_id', 'segment_number'],
                'schedule_entries_lesson_segment_unique',
            );
            $table->index(
                ['schedule_run_id', 'timetable_period_id'],
                'schedule_entries_run_period_idx',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_entries');
        Schema::dropIfExists('timetable_constraints');
        Schema::dropIfExists('timetable_lessons');
        Schema::dropIfExists('timetable_periods');
        Schema::dropIfExists('timetable_room_groups');
        Schema::dropIfExists('schedule_runs');

        Schema::table('tugas_mengajars', function (Blueprint $table): void {
            $table->dropUnique('tugas_mengajar_academic_scope_unique');
        });

        foreach (['jadwals', 'tugas_mengajars', 'tahun_ajarans'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropIndex($table->getTable().'_academic_term_idx');
                $table->dropConstrainedForeignId('academic_year_id');
            });
        }

        Schema::dropIfExists('academic_years');
    }
};
