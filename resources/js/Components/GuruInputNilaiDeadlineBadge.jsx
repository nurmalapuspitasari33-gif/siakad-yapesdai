import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const dayInMilliseconds = 24 * 60 * 60 * 1000;
const hourInMilliseconds = 60 * 60 * 1000;
const minuteInMilliseconds = 60 * 1000;

export default function GuruInputNilaiDeadlineBadge() {
    const { guruInputNilaiDeadline } = usePage().props;
    const [now, setNow] = useState(() => new Date().getTime());
    const deadlineTime = guruInputNilaiDeadline?.deadline_input_nilai
        ? new Date(guruInputNilaiDeadline.deadline_input_nilai).getTime()
        : null;

    useEffect(() => {
        if (deadlineTime === null) {
            return undefined;
        }

        const updateClock = () => {
            const currentTime = new Date().getTime();
            setNow(currentTime);

            if (currentTime >= deadlineTime) {
                window.clearInterval(interval);
            }
        };
        const interval = window.setInterval(updateClock, 1000);
        updateClock();

        return () => window.clearInterval(interval);
    }, [deadlineTime]);

    if (!guruInputNilaiDeadline?.deadline_input_nilai) {
        return null;
    }

    const deadline = new Date(deadlineTime);
    const remaining = deadline.getTime() - now;
    const isOverdue = remaining <= 0;
    const countdown = getCountdown(remaining);
    const progress = guruInputNilaiDeadline.progress;
    const isComplete = progress.is_complete;
    const tone = isOverdue
        ? 'border-rose-200 bg-rose-50 text-rose-700'
        : isComplete
            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
            : remaining <= 2 * dayInMilliseconds
                ? 'border-rose-200 bg-rose-50 text-rose-700'
                : remaining <= 5 * dayInMilliseconds
                    ? 'border-amber-200 bg-amber-50 text-amber-700'
                    : 'border-sky-200 bg-sky-50 text-sky-700';
    const deadlineDate = formatDate(deadline);
    const reportDate = formatDate(new Date(`${guruInputNilaiDeadline.tanggal_cetak_rapor}T00:00:00+07:00`));
    const remainingLabel = isComplete && !isOverdue
        ? 'Seluruh nilai guru sudah lengkap'
        : isOverdue
            ? 'Batas input nilai telah terlewati • Segera koordinasi dengan Wali Kelas / Admin'
            : 'Sisa waktu input nilai';

    return (
        <div className={`rounded-xl border px-3.5 py-2.5 text-sm ${tone}`} aria-live="off">
            {isOverdue ? (
                <div
                    className="flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5 text-xs text-rose-800"
                    role="alert"
                >
                    <p className="font-semibold">
                        Batas input terlewati: {deadlineDate} · Cetak rapor: {reportDate}
                    </p>
                    <p className="inline-flex items-center gap-1.5 rounded-full border border-rose-200/80 bg-white/70 px-2.5 py-1 font-medium">
                        <span className="h-1.5 w-1.5 shrink-0 rounded-full bg-rose-500" aria-hidden="true" />
                        Progres: {progress.completed_assignments}/{progress.total_assignments} penugasan
                    </p>
                </div>
            ) : (
                <>
                    <p className="font-semibold">{remainingLabel}</p>
                    <div className="mt-2 flex items-center gap-1.5 sm:gap-2" aria-label={`${countdown.days} Hari, ${countdown.hours} Jam, ${countdown.minutes} Menit, ${countdown.seconds} Detik`}>
                        {[
                            ['Hari', countdown.days],
                            ['Jam', countdown.hours],
                            ['Menit', countdown.minutes],
                            ['Detik', countdown.seconds],
                        ].map(([label, value], index) => (
                            <div className="contents" key={label}>
                                {index > 0 && (
                                    <span className="animate-pulse text-xs font-semibold opacity-70" aria-hidden="true">:</span>
                                )}
                                <div className="flex min-w-0 flex-1 flex-col items-center rounded-lg border border-white/80 bg-white/70 px-1.5 py-1.5 shadow-sm backdrop-blur-md sm:px-2.5">
                                    <span key={`${label}-${value}`} className="animate-countdown-tick tabular-nums text-base font-bold leading-tight sm:text-lg">
                                        {value}
                                    </span>
                                    <span className="mt-0.5 text-[9px] font-medium uppercase tracking-wide opacity-75 sm:text-[10px]">
                                        {label}
                                    </span>
                                </div>
                            </div>
                        ))}
                    </div>
                    <p className="mt-1 text-xs">
                        Batas Input: {deadlineDate} • Cetak Rapor: {reportDate}
                    </p>
                    <p className="mt-1 text-xs">
                        Progres nilai Rapor Umum &amp; Kepesantrenan: {progress.completed_assignments}/{progress.total_assignments} penugasan lengkap
                    </p>
                </>
            )}
        </div>
    );
}

function getCountdown(milliseconds) {
    let remaining = Math.max(0, Math.floor(milliseconds / 1000) * 1000);
    const days = Math.floor(remaining / dayInMilliseconds);
    remaining %= dayInMilliseconds;
    const hours = Math.floor(remaining / hourInMilliseconds);
    remaining %= hourInMilliseconds;
    const minutes = Math.floor(remaining / minuteInMilliseconds);
    remaining %= minuteInMilliseconds;
    const seconds = Math.floor(remaining / 1000);

    return {
        days: String(days).padStart(2, '0'),
        hours: String(hours).padStart(2, '0'),
        minutes: String(minutes).padStart(2, '0'),
        seconds: String(seconds).padStart(2, '0'),
    };
}

function formatDate(date) {
    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: 'Asia/Jakarta',
    }).format(date);
}
