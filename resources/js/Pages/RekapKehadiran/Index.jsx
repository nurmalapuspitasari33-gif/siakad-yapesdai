import roleNavigationItems from '@/Components/RoleNavigationItems';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, router, usePage } from '@inertiajs/react';
import { toPng } from 'html-to-image';
import { Fragment, useEffect, useRef, useState } from 'react';

const cardClassName = 'rounded-2xl border border-slate-200 bg-white p-5 shadow-sm';
const statuses = [
    { key: 'H', label: 'Hadir', color: 'text-emerald-700' },
    { key: 'S', label: 'Sakit', color: 'text-amber-700' },
    { key: 'I', label: 'Izin', color: 'text-sky-700' },
    { key: 'A', label: 'Alpha', color: 'text-rose-700' },
    { key: 'B', label: 'Bolos', color: 'text-orange-700' },
    { key: 'T', label: 'Terlambat', color: 'text-violet-700' },
];

const detailStatuses = [
    ['S', 'Sakit'],
    ['I', 'Izin'],
    ['A', 'Alpha'],
    ['B', 'Bolos'],
    ['T', 'Terlambat'],
];

const monthOptions = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

function formatTanggal(tanggal) {
    if (!tanggal) {
        return '—';
    }

    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date(`${tanggal}T00:00:00`));
}

function formatTanggalSingkat(tanggal) {
    if (!tanggal) {
        return '—';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date(`${tanggal}T00:00:00`));
}

function printNote(student, bolosJp) {
    const notes = [];

    if (student.status === 'T' && student.menit_terlambat) {
        notes.push(`Terlambat ${student.menit_terlambat} menit`);
    }

    if (student.has_bolos) {
        notes.push(`Bolos JP ${bolosJp?.join(', ') || '—'}`);
    }

    const normalizedKeterangan = student.keterangan?.toLocaleLowerCase('id-ID');
    const hasDuplicateNote = normalizedKeterangan
        && notes.some((note) => {
            const normalizedNote = note.toLocaleLowerCase('id-ID');

            return normalizedNote.includes(normalizedKeterangan)
                || normalizedKeterangan.includes(normalizedNote);
        });

    if (student.keterangan && !hasDuplicateNote) {
        notes.push(student.keterangan);
    }

    return notes.join(' · ') || '—';
}

function OfficialReportHeading({ title, tanggal, activeTahunAjaran }) {
    const tahunAjaran = activeTahunAjaran?.nama_tahun
        ?? activeTahunAjaran?.tahun
        ?? '—';
    const semester = activeTahunAjaran?.semester
        ? `${activeTahunAjaran.semester.charAt(0).toLocaleUpperCase('id-ID')}${activeTahunAjaran.semester.slice(1)}`
        : '—';

    return (
        <header className="attendance-report-heading">
            <p className="attendance-report-school">SMK AL MU&apos;ALLIM KESUGIHAN</p>
            <h1 className="attendance-report-title">{title}</h1>
            <div className="attendance-report-meta">
                <span><strong>Tahun Ajaran:</strong> {tahunAjaran}</span>
                <span><strong>Semester:</strong> {semester}</span>
                <span><strong>Hari/Tanggal:</strong> {formatTanggal(tanggal)}</span>
            </div>
        </header>
    );
}

function OfficialReportSignatures({ tanggal, guruPiketSchedules, guruPiketSignature }) {
    return (
        <footer className="attendance-report-signatures">
            <div className="attendance-report-signature-grid">
                <div>
                    <p className="attendance-report-signature-date attendance-report-signature-date-empty">&nbsp;</p>
                    <p>Guru Piket</p>
                    <p className="attendance-report-signature-role-spacer">&nbsp;</p>
                    <div className="attendance-report-signature-space">
                        {guruPiketSignature && (
                            <img
                                src={guruPiketSignature}
                                alt="Tanda tangan Guru Piket"
                                className="attendance-report-signature-image"
                            />
                        )}
                    </div>
                    <p className="attendance-report-signature-name">
                        {guruPiketSchedules.length
                            ? guruPiketSchedules.join(', ')
                            : 'Petugas belum terjadwal'}
                    </p>
                </div>
                <div>
                    <p className="attendance-report-signature-date">Kesugihan, {formatTanggalSingkat(tanggal)}</p>
                    <p>Mengetahui,</p>
                    <p>Kepala Sekolah</p>
                    <div className="attendance-report-signature-space" />
                    <p className="attendance-report-signature-name">Mochammad Habibulloh, M.Pd.</p>
                </div>
            </div>
        </footer>
    );
}

function PiketSignaturePad({ signature, onChange, error }) {
    const canvasRef = useRef(null);
    const drawingRef = useRef(false);

    useEffect(() => {
        const canvas = canvasRef.current;
        const context = canvas?.getContext('2d');

        if (!canvas || !context) {
            return;
        }

        context.clearRect(0, 0, canvas.width, canvas.height);

        if (!signature) {
            return;
        }

        const image = new Image();
        image.onload = () => context.drawImage(image, 0, 0, canvas.width, canvas.height);
        image.src = signature;
    }, [signature]);

    const canvasPoint = (event) => {
        const canvas = canvasRef.current;
        const bounds = canvas.getBoundingClientRect();

        return {
            x: (event.clientX - bounds.left) * (canvas.width / bounds.width),
            y: (event.clientY - bounds.top) * (canvas.height / bounds.height),
        };
    };

    const startDrawing = (event) => {
        event.preventDefault();
        const canvas = canvasRef.current;
        const context = canvas?.getContext('2d');

        if (!canvas || !context) {
            return;
        }

        canvas.setPointerCapture(event.pointerId);
        const point = canvasPoint(event);
        context.beginPath();
        context.moveTo(point.x, point.y);
        context.lineCap = 'round';
        context.lineJoin = 'round';
        context.lineWidth = 4;
        context.strokeStyle = '#111827';
        drawingRef.current = true;
    };

    const continueDrawing = (event) => {
        if (!drawingRef.current) {
            return;
        }

        const canvas = canvasRef.current;
        const context = canvas?.getContext('2d');

        if (!canvas || !context) {
            return;
        }

        event.preventDefault();
        const point = canvasPoint(event);
        context.lineTo(point.x, point.y);
        context.stroke();
    };

    const finishDrawing = () => {
        if (!drawingRef.current) {
            return;
        }

        drawingRef.current = false;
        onChange(canvasRef.current.toDataURL('image/png'));
    };

    const uploadSignature = (event) => {
        const file = event.target.files?.[0];

        if (!file) {
            return;
        }

        if (!['image/png', 'image/jpeg'].includes(file.type)) {
            event.target.value = '';
            onChange(signature, 'Pilih gambar tanda tangan berformat PNG atau JPG.');
            return;
        }

        const reader = new FileReader();
        reader.onload = () => {
            if (typeof reader.result === 'string') {
                onChange(reader.result);
            }
        };
        reader.onerror = () => onChange(signature, 'Gambar tanda tangan gagal dibaca.');
        reader.readAsDataURL(file);
        event.target.value = '';
    };

    return (
        <section className={cardClassName}>
            <div className="mb-4">
                <h2 className="text-lg font-bold text-slate-900">Tanda Tangan Guru Piket</h2>
                <p className="mt-1 text-sm text-slate-600">
                    Tanda tangan tersimpan untuk akun dan tanggal ini, lalu ikut ditampilkan pada PDF dan PNG.
                </p>
            </div>
            <canvas
                ref={canvasRef}
                width="1000"
                height="180"
                aria-label="Area tanda tangan Guru Piket"
                className="h-36 w-full touch-none rounded-lg border border-dashed border-slate-300 bg-white"
                onPointerDown={startDrawing}
                onPointerMove={continueDrawing}
                onPointerUp={finishDrawing}
                onPointerCancel={finishDrawing}
                onLostPointerCapture={finishDrawing}
            />
            <div className="mt-3 flex flex-wrap items-center gap-3">
                <button
                    type="button"
                    onClick={() => onChange('')}
                    className="min-h-10 rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Bersihkan / Ulangi
                </button>
                <label className="flex min-h-10 cursor-pointer items-center rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Upload Gambar TTD
                    <input
                        type="file"
                        accept="image/png,image/jpeg"
                        onChange={uploadSignature}
                        className="sr-only"
                    />
                </label>
                {error && <p className="text-sm text-rose-700" role="alert">{error}</p>}
            </div>
        </section>
    );
}

function hasAttendanceIssues(kelas) {
    return detailStatuses.some(([status]) => (kelas.counts[status] ?? 0) > 0);
}

function DailyReport({
    tanggal,
    activeTahunAjaran,
    kelasRekap,
    guruTidakHadir,
    guruPiketSchedules,
    canDownloadPng,
    userId,
}) {
    const reportRef = useRef(null);
    const [exportError, setExportError] = useState('');
    const [signatureError, setSignatureError] = useState('');
    const [guruPiketSignature, setGuruPiketSignature] = useState('');
    const [selectedKelasId, setSelectedKelasId] = useState('');
    const [expandedClassIds, setExpandedClassIds] = useState(() => new Set(
        kelasRekap.filter(hasAttendanceIssues).map((kelas) => String(kelas.id)),
    ));
    const signatureStorageKey = userId
        ? `rekap-kehadiran.signature.${userId}.${tanggal}`
        : '';
    const visibleKelas = selectedKelasId
        ? kelasRekap.filter((kelas) => String(kelas.id) === selectedKelasId)
        : kelasRekap;

    useEffect(() => {
        setSignatureError('');

        if (!signatureStorageKey) {
            setGuruPiketSignature('');
            return;
        }

        try {
            setGuruPiketSignature(window.localStorage.getItem(signatureStorageKey) ?? '');
        } catch {
            setGuruPiketSignature('');
            setSignatureError('Penyimpanan tanda tangan lokal tidak tersedia pada browser ini.');
        }
    }, [signatureStorageKey]);

    useEffect(() => {
        setExpandedClassIds(new Set(
            kelasRekap.filter(hasAttendanceIssues).map((kelas) => String(kelas.id)),
        ));
    }, [kelasRekap]);

    useEffect(() => {
        setSelectedKelasId('');
    }, [tanggal]);

    const toggleClassDetails = (kelasId) => {
        setExpandedClassIds((previous) => {
            const next = new Set(previous);
            const id = String(kelasId);

            if (next.has(id)) {
                next.delete(id);
            } else {
                next.add(id);
            }

            return next;
        });
    };

    const updateGuruPiketSignature = (signature, error = '') => {
        setGuruPiketSignature(signature);
        setSignatureError(error);

        if (!signatureStorageKey) {
            return;
        }

        try {
            if (signature) {
                window.localStorage.setItem(signatureStorageKey, signature);
            } else {
                window.localStorage.removeItem(signatureStorageKey);
            }
        } catch {
            setSignatureError(error || 'Tanda tangan dipakai pada laporan ini, tetapi gagal disimpan di browser.');
        }
    };

    const changeDate = (event) => {
        router.get(route('rekap-kehadiran.index'), { tanggal: event.target.value }, {
            preserveScroll: true,
            preserveState: false,
            replace: true,
        });
    };

    const downloadPng = async () => {
        if (!reportRef.current) {
            setExportError('Area laporan belum siap untuk diekspor.');
            return;
        }

        setExportError('');

        try {
            if (document.fonts?.ready) {
                await document.fonts.ready;
            }

            const { scrollWidth, scrollHeight } = reportRef.current;
            if (scrollWidth === 0 || scrollHeight === 0) {
                throw new Error('Area laporan belum memiliki ukuran untuk diekspor.');
            }

            const image = await toPng(reportRef.current, {
                backgroundColor: '#ffffff',
                cacheBust: true,
                height: scrollHeight,
                pixelRatio: 3,
                width: scrollWidth,
            });
            const link = document.createElement('a');
            link.download = `laporan-guru-tidak-hadir-${tanggal}.png`;
            link.href = image;
            link.click();
        } catch (error) {
            setExportError(error.message || 'Gagal membuat gambar laporan.');
        }
    };

    return (
        <>
            <style>{`
                @page { size: A4 landscape; margin: 10mm 12mm; }
                .attendance-print-document,
                .attendance-print-document *,
                .teacher-absence-export,
                .teacher-absence-export * {
                    background-color: #ffffff !important;
                    border-radius: 0 !important;
                    box-shadow: none !important;
                    color: #000000 !important;
                    font-family: "Times New Roman", Times, serif !important;
                    font-size: 12pt !important;
                }
                .attendance-report-heading {
                    border-bottom: 1px solid #000;
                    margin-bottom: 16px;
                    padding-bottom: 12px;
                    text-align: center;
                }
                .attendance-report-school {
                    font-weight: 700;
                    line-height: 1.2;
                }
                .attendance-report-title {
                    font-weight: 700;
                    line-height: 1.2;
                    margin-top: 5px;
                }
                .attendance-report-meta {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 4px 18px;
                    justify-content: center;
                    margin-top: 8px;
                }
                .attendance-report-formal-table {
                    border-collapse: collapse;
                    table-layout: fixed;
                    width: 100%;
                }
                .attendance-report-formal-table th,
                .attendance-report-formal-table td {
                    border: 1px solid #000 !important;
                    border-radius: 0 !important;
                    line-height: 1.15;
                    overflow-wrap: break-word;
                    padding: 4px 6px;
                    vertical-align: top;
                }
                .attendance-report-formal-table th {
                    background: #fff !important;
                    font-weight: 700;
                    text-align: center;
                }
                .attendance-student-table th:nth-child(-n+9),
                .attendance-student-table td:nth-child(-n+9) {
                    text-align: center;
                    white-space: nowrap;
                }
                .attendance-student-table th:nth-child(2),
                .attendance-student-table td:nth-child(2) {
                    text-align: left;
                }
                .attendance-report-signatures {
                    margin-top: 32px;
                    width: 100%;
                }
                .attendance-report-signature-date {
                    min-height: 1.3em;
                    margin-bottom: 4px;
                }
                .attendance-report-signature-date-empty {
                    visibility: hidden;
                }
                .attendance-report-signature-grid {
                    display: grid;
                    align-items: start;
                    gap: 48px;
                    grid-template-columns: 1fr 1fr;
                    text-align: center;
                }
                .attendance-report-signature-grid > div > p {
                    margin: 0;
                    min-height: 1.3em;
                }
                .attendance-report-signature-role-spacer {
                    visibility: hidden;
                }
                .attendance-report-signature-space {
                    align-items: center;
                    display: flex;
                    height: 60px;
                    justify-content: center;
                }
                .attendance-report-signature-name {
                    border-top: 1px solid #000;
                    font-weight: 700;
                    padding-top: 4px;
                }
                .attendance-report-signature-image {
                    height: 58px;
                    max-width: 220px;
                    object-fit: contain;
                    width: 100%;
                }
                .teacher-absence-export {
                    background: #fff;
                    box-sizing: border-box;
                    color: #000;
                    display: flex;
                    flex-direction: column;
                    min-height: 794px;
                    padding: 42px;
                    width: 1122px;
                }
                .teacher-absence-export,
                .teacher-absence-export * {
                    box-sizing: border-box;
                    color: #000;
                }
                .teacher-absence-export .attendance-report-signatures {
                    margin-top: auto;
                    padding-top: 40px;
                }
                @media print {
                    @page { size: A4 landscape; margin: 10mm 12mm; }
                    .attendance-print-document {
                        border-radius: 0 !important;
                        color: #000 !important;
                        font-family: "Times New Roman", Times, serif !important;
                        font-size: 12pt !important;
                    }
                    .attendance-print-document table,
                    .attendance-print-document th,
                    .attendance-print-document td {
                        border-collapse: collapse !important;
                        border-radius: 0 !important;
                    }
                    .attendance-print-document .attendance-report-formal-table th,
                    .attendance-print-document .attendance-report-formal-table td {
                        border: 1px solid #000 !important;
                        font-family: "Times New Roman", Times, serif !important;
                        font-size: 12pt !important;
                        padding: 4px 6px !important;
                    }
                    .attendance-print-document .attendance-report-formal-table th {
                        background: #fff !important;
                    }
                    .attendance-report-formal-table tr,
                    .attendance-report-signatures {
                        break-inside: avoid;
                        page-break-inside: avoid;
                    }
                }
            `}</style>
            <div className="flex flex-col gap-6 print:hidden">
                <section className={cardClassName}>
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 className="text-lg font-bold text-slate-900">Rekap Harian Semua Kelas</h2>
                            <p className="mt-1 text-sm text-slate-600">Ringkasan status kehadiran dan daftar siswa per kelas.</p>
                        </div>
                        <div className="grid w-full gap-3 sm:w-auto sm:grid-cols-2 sm:items-end">
                            <div>
                                <label htmlFor="rekap-harian-date" className="mb-2 block text-sm font-semibold text-slate-800">Tanggal</label>
                                <input
                                    id="rekap-harian-date"
                                    type="date"
                                    value={tanggal}
                                    onChange={changeDate}
                                    className="block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-brand-blue focus:ring-brand-blue"
                                />
                            </div>
                            <div>
                                <label htmlFor="rekap-harian-class" className="mb-2 block text-sm font-semibold text-slate-800">Kelas</label>
                                <select
                                    id="rekap-harian-class"
                                    value={selectedKelasId}
                                    onChange={(event) => setSelectedKelasId(event.target.value)}
                                    className="block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-brand-blue focus:ring-brand-blue"
                                >
                                    <option value="">Semua Kelas</option>
                                    {kelasRekap.map((kelas) => (
                                        <option key={kelas.id} value={kelas.id}>{kelas.nama_kelas}</option>
                                    ))}
                                </select>
                            </div>
                            <button
                                type="button"
                                onClick={() => window.print()}
                                className="min-h-11 rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 sm:col-span-2"
                            >
                                Cetak / PDF A4
                            </button>
                        </div>
                    </div>
                </section>
                <section className={cardClassName}>
                    <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <h2 className="text-lg font-bold text-slate-900">Guru Tidak Hadir</h2>
                        {canDownloadPng && (
                            <button
                                type="button"
                                onClick={downloadPng}
                                className="min-h-11 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800"
                            >
                                Download Gambar (PNG)
                            </button>
                        )}
                    </div>
                    {exportError && <p className="mb-4 text-sm text-rose-700" role="alert">{exportError}</p>}
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-100 text-left text-sm">
                            <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    {['Nama Guru', 'Jam ke', 'Kelas', 'Mapel', 'Rincian Tugas', 'Alasan Tidak Hadir'].map((label) => (
                                        <th key={label} className="whitespace-nowrap px-4 py-3">{label}</th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {guruTidakHadir.length === 0 ? (
                                    <tr><td colSpan="6" className="px-4 py-7 text-center text-slate-500">Belum ada laporan guru tidak hadir.</td></tr>
                                ) : guruTidakHadir.map((report) => (
                                    <tr key={report.id}>
                                        <td className="px-4 py-3 font-medium text-slate-800">{report.guru}</td>
                                        <td className="px-4 py-3">{report.jp_ke}</td>
                                        <td className="px-4 py-3">{report.kelas}</td>
                                        <td className="px-4 py-3">{report.mapel || '—'}</td>
                                        <td className="px-4 py-3">{report.rincian_tugas || '—'}</td>
                                        <td className="px-4 py-3">{report.alasan}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
                <section className={cardClassName}>
                    <div className="overflow-x-auto">
                        <table className="min-w-[760px] w-full divide-y divide-slate-100 text-left text-sm">
                            <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    {['Kelas', 'Siswa Aktif', 'H', 'S', 'I', 'A', 'B', 'T', 'Aksi/Detail'].map((label) => (
                                        <th key={label} className="whitespace-nowrap px-3 py-3 text-center first:text-left">{label}</th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {visibleKelas.length === 0 ? (
                                    <tr>
                                        <td colSpan="9" className="px-4 py-7 text-center text-slate-500">
                                            {kelasRekap.length === 0
                                                ? 'Belum ada kelas aktif yang dapat ditampilkan.'
                                                : 'Tidak ada kelas yang sesuai dengan pilihan.'}
                                        </td>
                                    </tr>
                                ) : visibleKelas.map((kelas) => {
                                    const hasIssues = hasAttendanceIssues(kelas);
                                    const isExpanded = expandedClassIds.has(String(kelas.id));
                                    const detailId = `kelas-detail-${kelas.id}`;

                                    return (
                                        <Fragment key={kelas.id}>
                                            <tr>
                                                <th scope="row" className="whitespace-nowrap px-3 py-3 text-left font-semibold text-slate-800">
                                                    {kelas.nama_kelas}
                                                </th>
                                                <td className="px-3 py-3 text-center text-slate-600">{kelas.jumlah_siswa}</td>
                                                {statuses.map(({ key }) => (
                                                    <td key={key} className="px-3 py-3 text-center font-semibold text-slate-700">
                                                        {kelas.counts[key] ?? 0}
                                                    </td>
                                                ))}
                                                <td className="px-3 py-3">
                                                    <div className="flex items-center justify-center gap-2">
                                                        {!hasIssues && !isExpanded && (
                                                            <span className="whitespace-nowrap text-xs text-slate-400">Hadir semua</span>
                                                        )}
                                                        <button
                                                            type="button"
                                                            aria-expanded={isExpanded}
                                                            aria-controls={detailId}
                                                            aria-label={`${isExpanded ? 'Tutup' : 'Buka'} detail ${kelas.nama_kelas}`}
                                                            onClick={() => toggleClassDetails(kelas.id)}
                                                            className="rounded-md px-2 py-1 text-xs font-semibold text-brand-blue hover:bg-blue-50"
                                                        >
                                                            {isExpanded ? 'Tutup' : 'Detail'}
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                            {isExpanded && (
                                                <tr id={detailId}>
                                                    <td colSpan="9" className="bg-slate-50/70 px-4 py-3">
                                                        {hasIssues ? (
                                                            <div className="flex flex-col gap-2">
                                                                {detailStatuses.map(([status, label]) => {
                                                                    const students = kelas.details[status] ?? [];

                                                                    if (students.length === 0) {
                                                                        return null;
                                                                    }

                                                                    return (
                                                                        <div key={status} className="flex flex-col gap-1 text-sm sm:flex-row sm:gap-3">
                                                                            <span className="shrink-0 font-semibold text-slate-700">{label}</span>
                                                                            <ul className="flex flex-wrap gap-x-4 gap-y-1 text-slate-600">
                                                                                {students.map((student) => (
                                                                                    <li key={student.id}>
                                                                                        {student.nama_lengkap}
                                                                                        {status === 'B' && (
                                                                                            <span className="ml-1 text-xs text-slate-500">
                                                                                                (JP {student.jp_ke?.join(', ') || '—'})
                                                                                            </span>
                                                                                        )}
                                                                                        {status === 'T' && (
                                                                                            <span className="ml-1 text-xs text-slate-500">
                                                                                                ({student.menit_terlambat ?? '—'} menit)
                                                                                            </span>
                                                                                        )}
                                                                                    </li>
                                                                                ))}
                                                                            </ul>
                                                                        </div>
                                                                    );
                                                                })}
                                                            </div>
                                                        ) : (
                                                            <p className="text-xs text-slate-500">Semua siswa hadir.</p>
                                                        )}
                                                    </td>
                                                </tr>
                                            )}
                                        </Fragment>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <section className="print-document attendance-print-document hidden bg-white text-black print:block">
                <OfficialReportHeading
                    title="REKAPITULASI KEHADIRAN HARIAN SISWA"
                    tanggal={tanggal}
                    activeTahunAjaran={activeTahunAjaran}
                />
                <table className="attendance-report-formal-table attendance-student-table">
                    <colgroup>
                        <col style={{ width: '32px' }} />
                        <col style={{ width: '80px' }} />
                        <col style={{ width: '42px' }} />
                        {statuses.map(({ key }) => <col key={key} style={{ width: '34px' }} />)}
                        <col style={{ width: 'auto' }} />
                    </colgroup>
                    <thead>
                        <tr>
                            {['No', 'Kelas', 'Jml', 'H', 'S', 'I', 'A', 'B', 'T', 'Daftar Siswa Tidak Hadir (Keterangan / JP)'].map((label) => (
                                <th key={label}>{label}</th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {kelasRekap.length === 0 ? (
                            <tr>
                                <td colSpan="10" className="text-center">Belum ada data kelas.</td>
                            </tr>
                        ) : kelasRekap.map((kelas, index) => {
                            const absentStudents = (kelas.students ?? [])
                                .filter((student) => student.status !== 'H' || student.has_bolos);
                            const bolosDetails = kelas.details.B ?? [];

                            return (
                                <tr key={kelas.id}>
                                    <td className="text-center">{index + 1}</td>
                                    <td>{kelas.nama_kelas}</td>
                                    <td className="text-center">{kelas.jumlah_siswa}</td>
                                    {statuses.map(({ key }) => (
                                        <td key={key} className="text-center">{kelas.counts[key] ?? 0}</td>
                                    ))}
                                    <td>
                                        {absentStudents.length === 0
                                            ? 'Tidak ada siswa absen.'
                                            : absentStudents.map((student) => {
                                                const statusLabels = [];
                                                if (student.status !== 'H') {
                                                    statusLabels.push(student.status);
                                                }
                                                if (student.has_bolos) {
                                                    statusLabels.push('B');
                                                }
                                                const statusLabel = [...new Set(statusLabels)]
                                                    .map((status) => ({
                                                        S: 'Sakit',
                                                        I: 'Izin',
                                                        A: 'Alpha',
                                                        B: 'Bolos',
                                                        T: 'Terlambat',
                                                    })[status] ?? status)
                                                    .join('/');
                                                const note = printNote(
                                                    student,
                                                    bolosDetails.find((detail) => detail.id === student.id)?.jp_ke,
                                                );

                                                return `${student.nama_lengkap} (${statusLabel}${note !== '—' ? `: ${note}` : ''})`;
                                            }).join('; ')}
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
                <OfficialReportSignatures
                    tanggal={tanggal}
                    guruPiketSchedules={guruPiketSchedules}
                    guruPiketSignature={guruPiketSignature}
                />
            </section>
            {canDownloadPng && (
                <section
                    ref={reportRef}
                    aria-hidden="true"
                    className="teacher-absence-export"
                    style={{ left: '-10000px', position: 'fixed', top: 0 }}
                >
                    <OfficialReportHeading
                        title="LAPORAN GURU TIDAK HADIR"
                        tanggal={tanggal}
                        activeTahunAjaran={activeTahunAjaran}
                    />
                    <table className="attendance-report-formal-table">
                        <colgroup>
                            <col style={{ width: '5%' }} />
                            <col style={{ width: '20%' }} />
                            <col style={{ width: '8%' }} />
                            <col style={{ width: '12%' }} />
                            <col style={{ width: '15%' }} />
                            <col style={{ width: '20%' }} />
                            <col style={{ width: '20%' }} />
                        </colgroup>
                        <thead>
                            <tr>
                                {['No', 'Nama Guru', 'Jam Ke', 'Kelas', 'Mapel', 'Rincian Tugas', 'Alasan Tidak Hadir'].map((label) => (
                                    <th key={label}>{label}</th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {guruTidakHadir.length === 0 ? (
                                <tr><td colSpan="7" className="text-center">Belum ada laporan guru tidak hadir.</td></tr>
                            ) : guruTidakHadir.map((report, index) => (
                                <tr key={report.id}>
                                    <td className="text-center">{index + 1}</td>
                                    <td>{report.guru}</td>
                                    <td className="text-center">{report.jp_ke}</td>
                                    <td>{report.kelas}</td>
                                    <td>{report.mapel || '—'}</td>
                                    <td>{report.rincian_tugas || '—'}</td>
                                    <td>{report.alasan}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    <OfficialReportSignatures
                        tanggal={tanggal}
                        guruPiketSchedules={guruPiketSchedules}
                        guruPiketSignature={guruPiketSignature}
                    />
                </section>
            )}
            {canDownloadPng && (
                <PiketSignaturePad
                    signature={guruPiketSignature}
                    onChange={updateGuruPiketSignature}
                    error={signatureError}
                />
            )}
        </>
    );
}

function MonthlyReport({ bulan, tahun, siswaPelanggaran, activeTahunAjaran, wakaKesiswaanName }) {
    const [selectedMonth, setSelectedMonth] = useState(String(bulan));
    const [selectedYear, setSelectedYear] = useState(String(tahun));
    const printedMonth = monthOptions[Number(bulan) - 1] ?? '—';
    const currentDate = new Date();
    const printedDate = formatTanggalSingkat([
        currentDate.getFullYear(),
        String(currentDate.getMonth() + 1).padStart(2, '0'),
        String(currentDate.getDate()).padStart(2, '0'),
    ].join('-'));
    const semester = activeTahunAjaran?.semester;
    const printedSemester = semester
        ? `${semester.charAt(0).toLocaleUpperCase('id-ID')}${semester.slice(1)}`
        : '—';

    useEffect(() => {
        setSelectedMonth(String(bulan));
        setSelectedYear(String(tahun));
    }, [bulan, tahun]);

    const submitFilters = (event) => {
        event.preventDefault();
        router.get(route('rekap-kehadiran.bulanan'), {
            bulan: selectedMonth,
            tahun: selectedYear,
        }, {
            preserveScroll: true,
            preserveState: false,
            replace: true,
        });
    };

    return (
        <>
            <style>{`
                @media print {
                    @page { size: A4 landscape; margin: 10mm 12mm; }
                    .monthly-report-screen { display: none !important; }
                    .monthly-report-print {
                        background: #ffffff !important;
                        border: 0 !important;
                        border-radius: 0 !important;
                        color: #000000 !important;
                        display: block !important;
                        font-family: "Times New Roman", Times, serif !important;
                        font-size: 12pt !important;
                        left: 0 !important;
                        opacity: 1 !important;
                        position: absolute !important;
                        top: 0 !important;
                        visibility: visible !important;
                        width: 100% !important;
                    }
                    .monthly-report-print,
                    .monthly-report-print * {
                        background-color: #ffffff !important;
                        border-radius: 0 !important;
                        box-shadow: none !important;
                        color: #000000 !important;
                        font-family: "Times New Roman", Times, serif !important;
                        opacity: 1 !important;
                        visibility: visible !important;
                    }
                    .monthly-report-print table {
                        border-collapse: collapse !important;
                        table-layout: fixed;
                        width: 100% !important;
                    }
                    .monthly-report-print th,
                    .monthly-report-print td {
                        border: 1px solid #000 !important;
                        font-size: 12pt !important;
                        padding: 6px 5px !important;
                        vertical-align: middle;
                    }
                    .monthly-report-print th {
                        background: #ffffff !important;
                        line-height: 1.2;
                        overflow-wrap: break-word;
                        text-align: center;
                        white-space: normal !important;
                        word-wrap: break-word;
                    }
                    .monthly-report-print .monthly-report-number {
                        text-align: center;
                        white-space: nowrap;
                    }
                    .monthly-report-signatures .monthly-signature-row {
                        height: 1.3em;
                        line-height: 1.3;
                        margin: 0;
                    }
                    .monthly-report-print tr,
                    .monthly-report-signatures {
                        break-inside: avoid;
                        page-break-inside: avoid;
                    }
                }
            `}</style>
            <div className="monthly-report-screen flex flex-col gap-6 print:hidden">
                <section className={cardClassName}>
                    <form onSubmit={submitFilters} className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 className="text-lg font-bold text-slate-900">Rekap Pelanggaran Bulanan</h2>
                            <p className="mt-1 text-sm text-slate-600">Daftar siswa dengan catatan Alpha dan Bolos beserta tanggal dan JP.</p>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-[minmax(9rem,1fr)_8rem_auto_auto]">
                            <div>
                                <label htmlFor="rekap-month" className="mb-2 block text-sm font-semibold text-slate-800">Bulan</label>
                                <select id="rekap-month" value={selectedMonth} onChange={(event) => setSelectedMonth(event.target.value)} className="block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-brand-blue focus:ring-brand-blue">
                                    {monthOptions.map((month, index) => <option key={month} value={index + 1}>{month}</option>)}
                                </select>
                            </div>
                            <div>
                                <label htmlFor="rekap-year" className="mb-2 block text-sm font-semibold text-slate-800">Tahun</label>
                                <input id="rekap-year" type="number" min="2000" max="2100" value={selectedYear} onChange={(event) => setSelectedYear(event.target.value)} className="block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-brand-blue focus:ring-brand-blue" />
                            </div>
                            <button type="submit" className="min-h-11 self-end rounded-lg bg-brand-blue px-4 text-sm font-semibold text-white hover:bg-brand-navy">Tampilkan</button>
                            <button type="button" onClick={() => window.print()} className="min-h-11 self-end rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                Cetak / PDF A4
                            </button>
                        </div>
                    </form>
                    <button type="button" onClick={() => router.get(route('rekap-kehadiran.index'))} className="mt-4 text-sm font-semibold text-brand-blue hover:underline">
                        Kembali ke rekap harian
                    </button>
                </section>
                <section className={cardClassName}>
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-100 text-left text-sm">
                            <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>{['Siswa', 'Kelas', 'Jumlah Alpha', 'Tanggal Alpha', 'Jumlah Hari Bolos', 'Jumlah JP Bolos', 'Rincian Bolos (Tanggal/JP)'].map((label) => <th key={label} className="whitespace-nowrap px-4 py-3">{label}</th>)}</tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {siswaPelanggaran.length === 0 ? (
                                    <tr><td colSpan="7" className="px-4 py-8 text-center text-slate-500">Tidak ada catatan Alpha atau Bolos pada bulan ini.</td></tr>
                                ) : siswaPelanggaran.map((student) => (
                                    <tr key={student.siswa_id} className="align-top">
                                        <td className="whitespace-nowrap px-4 py-3">
                                            <p className="font-semibold text-slate-800">{student.nama_lengkap}</p>
                                            <p className="text-xs text-slate-500">{student.nis || '—'}</p>
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-3">{student.kelas || '—'}</td>
                                        <td className="px-4 py-3 font-semibold">{student.alpha_count}</td>
                                        <td className="min-w-36 px-4 py-3">{student.alpha_dates.length ? student.alpha_dates.join(', ') : '—'}</td>
                                        <td className="px-4 py-3 font-semibold">{student.bolos_count}</td>
                                        <td className="px-4 py-3 font-semibold">{student.bolos_jp_count}</td>
                                        <td className="min-w-48 px-4 py-3">
                                            {student.bolos_jp.length
                                                ? student.bolos_jp.map((absence) => `${absence.tanggal} (JP ${absence.jp_ke})`).join('; ')
                                                : '—'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <section className="monthly-report-print attendance-print-document print-document hidden" aria-label="Cetak rekap pelanggaran bulanan">
                <header style={{ borderBottom: '1px solid #000', marginBottom: '16px', paddingBottom: '12px', textAlign: 'center' }}>
                    <p style={{ fontWeight: 700, lineHeight: 1.2 }}>SMK AL MU&apos;ALLIM KESUGIHAN</p>
                    <h1 style={{ fontSize: '15pt', fontWeight: 700, lineHeight: 1.2, marginTop: '5px' }}>
                        REKAPITULASI PELANGGARAN KEHADIRAN BULANAN (ALPHA &amp; BOLOS)
                    </h1>
                    <div style={{ display: 'flex', gap: '4px 18px', justifyContent: 'center', marginTop: '8px' }}>
                        <span><strong>Bulan / Tahun:</strong> {printedMonth} {tahun}</span>
                        <span><strong>Tahun Ajaran:</strong> {activeTahunAjaran?.nama_tahun ?? activeTahunAjaran?.tahun ?? '—'}</span>
                        <span><strong>Semester:</strong> {printedSemester}</span>
                    </div>
                </header>
                <table>
                    <colgroup>
                        {['4%', '18%', '9%', '8%', '16%', '9%', '9%', '27%'].map((width, index) => (
                            <col key={index} style={{ width }} />
                        ))}
                    </colgroup>
                    <thead>
                        <tr>
                            {['NO', 'SISWA', 'KELAS', 'JUMLAH ALPHA', 'TANGGAL ALPHA', 'JUMLAH HARI BOLOS', 'JUMLAH JP BOLOS', 'RINCIAN BOLOS (TANGGAL/JP)'].map((label, index) => (
                                <th
                                    key={label}
                                    style={{ textAlign: index === 1 || index === 4 || index === 7 ? 'left' : 'center' }}
                                >
                                    {label}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {siswaPelanggaran.length === 0 ? (
                            <tr><td colSpan="8" style={{ textAlign: 'center' }}>Tidak ada catatan Alpha atau Bolos pada bulan ini.</td></tr>
                        ) : siswaPelanggaran.map((student, index) => (
                            <tr key={student.siswa_id}>
                                <td className="monthly-report-number">{index + 1}</td>
                                <td>{student.nama_lengkap}{student.nis ? ` (${student.nis})` : ''}</td>
                                <td className="monthly-report-number">{student.kelas || '—'}</td>
                                <td className="monthly-report-number">{student.alpha_count}</td>
                                <td>{student.alpha_dates.length ? student.alpha_dates.join(', ') : '—'}</td>
                                <td className="monthly-report-number">{student.bolos_count}</td>
                                <td className="monthly-report-number">{student.bolos_jp_count}</td>
                                <td>{student.bolos_jp.length
                                    ? student.bolos_jp.map((absence) => `${absence.tanggal} (JP ${absence.jp_ke})`).join('; ')
                                    : '—'}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
                <footer className="monthly-report-signatures" style={{ marginTop: '32px', width: '100%' }}>
                    <div style={{ alignItems: 'start', display: 'grid', gap: '48px', gridTemplateColumns: '1fr 1fr', textAlign: 'center' }}>
                        <div>
                            <p className="monthly-signature-row">&nbsp;</p>
                            <p className="monthly-signature-row">&nbsp;</p>
                            <p className="monthly-signature-row">Waka Kesiswaan</p>
                            <div style={{ height: '60px' }} />
                            <p style={{ margin: 0 }}>
                                <span style={{ borderBottom: '1px solid #000', display: 'inline-block', fontWeight: 700, minWidth: '220px', paddingBottom: '4px' }}>
                                    {wakaKesiswaanName || 'Waka Kesiswaan'}
                                </span>
                            </p>
                        </div>
                        <div>
                            <p className="monthly-signature-row">Kesugihan, {printedDate}</p>
                            <p className="monthly-signature-row">Mengetahui,</p>
                            <p className="monthly-signature-row">Kepala Sekolah</p>
                            <div style={{ height: '60px' }} />
                            <p style={{ margin: 0 }}>
                                <span style={{ borderBottom: '1px solid #000', display: 'inline-block', fontWeight: 700, minWidth: '220px', paddingBottom: '4px' }}>
                                    Mochammad Habibulloh, M.Pd.
                                </span>
                            </p>
                        </div>
                    </div>
                </footer>
            </section>
        </>
    );
}

export default function RekapKehadiranIndex({
    mode = 'harian',
    tanggal = '',
    canViewMonthly = false,
    canDownloadPng = false,
    kelasRekap = [],
    guruTidakHadir = [],
    guruPiketSchedules = [],
    bulan = 1,
    tahun = new Date().getFullYear(),
    siswaPelanggaran = [],
}) {
    const {
        activeTahunAjaran = null,
        auth = {},
        roleCapabilities = {},
    } = usePage().props;
    const user = auth?.user;
    const isMonthly = mode === 'bulanan';
    const canAccessMonthly = canViewMonthly
        || user?.role === 'admin'
        || user?.role === 'waka_kesiswaan';
    const wakaKesiswaanName = user?.role === 'admin'
        ? user?.name?.replace(/^Admin_/i, '')
        : user?.name;
    const navigation = roleNavigationItems(
        user?.role ?? 'guru',
        isMonthly ? 'rekap-kehadiran-bulanan' : 'rekap-kehadiran',
        {
            isWaliKelas: roleCapabilities.is_wali_kelas,
            hasPklClass: roleCapabilities.has_rapor_pkl,
            waliKelasName: roleCapabilities.wali_kelas_name,
            hasGuruPiketSchedule: roleCapabilities.has_guru_piket_schedule,
            canViewRekap: true,
        },
    );

    return (
        <DashboardLayout
            title={isMonthly ? 'Rekap Kehadiran Bulanan' : 'Rekap Kehadiran'}
            subtitle={isMonthly ? 'Pemantauan Alpha dan Bolos oleh Waka Kesiswaan.' : 'Pantau kehadiran siswa dan laporan guru tidak hadir.'}
            roleLabel={user?.role === 'waka_kesiswaan'
                ? 'Waka Kesiswaan'
                : user?.role === 'kepala_sekolah'
                    ? 'Kepala Sekolah'
                    : user?.role === 'admin'
                        ? 'Administrator'
                        : 'Guru'}
            navigation={navigation}
        >
            <Head title={isMonthly ? 'Rekap Kehadiran Bulanan' : 'Rekap Kehadiran'} />
            <div role="tablist" aria-label="Periode rekap kehadiran" className="mb-6 flex gap-2 overflow-x-auto border-b border-slate-200 print:hidden">
                <button
                    id="rekap-tab-harian"
                    type="button"
                    role="tab"
                    aria-selected={!isMonthly}
                    onClick={() => router.get(route('rekap-kehadiran.index'))}
                    className={`min-h-11 shrink-0 border-b-2 px-4 text-sm font-semibold ${!isMonthly ? 'border-brand-blue text-brand-blue' : 'border-transparent text-slate-500 hover:text-slate-800'}`}
                >
                    Harian
                </button>
                {canAccessMonthly && (
                    <button
                        id="rekap-tab-bulanan"
                        type="button"
                        role="tab"
                        aria-selected={isMonthly}
                        onClick={() => router.get(route('rekap-kehadiran.bulanan'))}
                        className={`min-h-11 shrink-0 border-b-2 px-4 text-sm font-semibold ${isMonthly ? 'border-brand-blue text-brand-blue' : 'border-transparent text-slate-500 hover:text-slate-800'}`}
                    >
                        Bulanan
                    </button>
                )}
            </div>
            {isMonthly ? (
                <MonthlyReport
                    bulan={bulan}
                    tahun={tahun}
                    siswaPelanggaran={siswaPelanggaran}
                    activeTahunAjaran={activeTahunAjaran}
                    wakaKesiswaanName={wakaKesiswaanName}
                />
            ) : (
                <DailyReport
                    tanggal={tanggal}
                    activeTahunAjaran={activeTahunAjaran}
                    kelasRekap={kelasRekap}
                    guruTidakHadir={guruTidakHadir}
                    guruPiketSchedules={guruPiketSchedules}
                    canDownloadPng={canDownloadPng}
                    userId={user?.id}
                />
            )}
        </DashboardLayout>
    );
}
