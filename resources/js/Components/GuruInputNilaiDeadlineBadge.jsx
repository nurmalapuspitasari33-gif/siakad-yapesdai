import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const dayInMilliseconds = 24 * 60 * 60 * 1000;
const hourInMilliseconds = 60 * 60 * 1000;

export default function GuruInputNilaiDeadlineBadge() {
    const { guruInputNilaiDeadline } = usePage().props;
    const [now, setNow] = useState(() => Date.now());

    useEffect(() => {
        const interval = window.setInterval(() => setNow(Date.now()), 60_000);

        return () => window.clearInterval(interval);
    }, []);

    if (!guruInputNilaiDeadline?.deadline_input_nilai) {
        return null;
    }

    const deadline = new Date(guruInputNilaiDeadline.deadline_input_nilai);
    const remaining = deadline.getTime() - now;
    const isOverdue = remaining < 0;
    const progress = guruInputNilaiDeadline.progress;
    const isComplete = progress.is_complete;
    const tone = isComplete
        ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
        : isOverdue || remaining <= 2 * dayInMilliseconds
            ? 'border-rose-200 bg-rose-50 text-rose-700'
            : remaining <= 5 * dayInMilliseconds
                ? 'border-amber-200 bg-amber-50 text-amber-700'
                : 'border-sky-200 bg-sky-50 text-sky-700';
    const deadlineDate = formatDate(deadline);
    const reportDate = formatDate(new Date(`${guruInputNilaiDeadline.tanggal_cetak_rapor}T00:00:00+07:00`));
    const remainingLabel = isComplete
        ? 'Seluruh nilai guru sudah lengkap'
        : isOverdue
            ? 'Batas input nilai telah terlewati • Segera koordinasi dengan Wali Kelas / Admin'
            : `${formatRemaining(remaining)} Tersisa`;

    return (
        <div className={`rounded-xl border px-3.5 py-3 text-sm ${tone}`} aria-live="off">
            <p className="font-semibold">{remainingLabel}</p>
            <p className="mt-1 text-xs">
                Batas Input: {deadlineDate} • Cetak Rapor: {reportDate}
            </p>
            <p className="mt-1 text-xs">
                Progres kelengkapan nilai: {progress.completed_assignments}/{progress.total_assignments} penugasan lengkap
            </p>
        </div>
    );
}

function formatRemaining(milliseconds) {
    const totalHours = Math.floor(milliseconds / hourInMilliseconds);
    const days = Math.floor(totalHours / 24);
    const hours = totalHours % 24;

    if (days > 0) {
        return `${days} Hari ${hours} Jam`;
    }

    return totalHours > 0 ? `${hours} Jam` : 'Kurang dari 1 Jam';
}

function formatDate(date) {
    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: 'Asia/Jakarta',
    }).format(date);
}
