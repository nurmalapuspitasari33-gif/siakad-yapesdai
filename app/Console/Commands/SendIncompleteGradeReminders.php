<?php

namespace App\Console\Commands;

use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\OneSignalService;
use App\Support\GuruGradeAssignments;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SendIncompleteGradeReminders extends Command
{
    protected $signature = 'reminders:incomplete-grades';

    protected $description = 'Kirim pengingat nilai yang belum lengkap kepada guru.';

    public function handle(GuruGradeAssignments $guruGradeAssignments, OneSignalService $oneSignal): int
    {
        $activeYear = TahunAjaran::query()
            ->where('is_aktif', true)
            ->first(['id', 'semester']);

        if (! $activeYear) {
            $this->info('Tidak ada tahun ajaran aktif; pengingat tidak dikirim.');

            return self::SUCCESS;
        }

        if (! filled(config('services.onesignal.app_id')) || ! filled(config('services.onesignal.rest_api_key'))) {
            $this->error('Konfigurasi OneSignal belum lengkap. Periksa ONESIGNAL_APP_ID dan ONESIGNAL_REST_API_KEY.');

            return self::FAILURE;
        }

        $sent = 0;
        $skipped = 0;
        $failed = 0;

        User::query()
            ->where('role', 'guru')
            ->with('guru:id,user_id')
            ->orderBy('id')
            ->chunkById(100, function (Collection $teachers) use (
                $activeYear,
                $guruGradeAssignments,
                $oneSignal,
                &$failed,
                &$sent,
                &$skipped,
            ): void {
                foreach ($teachers as $teacher) {
                    $incompleteAssignments = collect($guruGradeAssignments->forUser(
                        $teacher,
                        (int) $activeYear->id,
                        (string) $activeYear->semester,
                    ))
                        ->where('is_complete', false)
                        ->values();

                    if ($incompleteAssignments->isEmpty()) {
                        $skipped++;

                        continue;
                    }

                    $hasGeneralAssignments = $incompleteAssignments->contains(
                        fn (array $assignment): bool => $assignment['type'] === 'general',
                    );
                    $url = $hasGeneralAssignments
                        ? route('guru.nilai.index')
                        : route('guru.nilai-pesantren.index');
                    $summary = $incompleteAssignments
                        ->take(5)
                        ->map(fn (array $assignment): string => sprintf(
                            '- %s / %s: %d dari %d nilai',
                            $assignment['nama_kelas'],
                            $assignment['nama_mapel'],
                            $assignment['completed_students'],
                            $assignment['total_students'],
                        ))
                        ->implode("\n");
                    $remainingAssignments = $incompleteAssignments->count() - min(5, $incompleteAssignments->count());

                    if ($remainingAssignments > 0) {
                        $summary .= "\n- Dan {$remainingAssignments} penugasan lainnya.";
                    }

                    $message = Str::limit(
                        "Masih ada {$incompleteAssignments->count()} penugasan nilai yang belum lengkap:\n{$summary}\nSilakan melengkapi input nilai.",
                        3500,
                    );

                    try {
                        $oneSignal->sendToUser(
                            (int) $teacher->id,
                            'Pengingat Input Nilai',
                            $message,
                            $url,
                        );
                        $sent++;
                    } catch (Throwable $exception) {
                        $failed++;
                        $this->error("Gagal mengirim pengingat ke akun guru {$teacher->id}.");
                        Log::error('OneSignal incomplete-grade reminder failed.', [
                            'user_id' => $teacher->id,
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }
            });

        $this->info("Pengingat terkirim: {$sent}; dilewati: {$skipped}; gagal: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
