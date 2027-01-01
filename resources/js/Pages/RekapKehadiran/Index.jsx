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

function printNote(student, bolosJp) {
    const notes = [];

    if (student.status === 'T' && student.menit_terlambat) {
        notes.push(`Terlambat ${student.menit_terlambat} menit`);
    }

    if (student.has_bolos) {
        notes.push(`Bolos JP ${bolosJp?.join(', ') || '—'}`);
    }

    if (student.keterangan) {
        notes.push(student.keterangan);
    }

    return notes.join(' · ') || '—';
}

function hasAttendanceIssues(kelas) {
    return detailStatuses.some(([status]) => (kelas.counts[status] ?? 0) > 0);
}

function DailyReport({
    tanggal,
    kelasRekap,
    guruTidakHadir,
    guruPiketSchedules,
    canDownloadPng,
}) {
    const reportRef = useRef(null);
    const [exportError, setExportError] = useState('');
    const [selectedKelasId, setSelectedKelasId] = useState('');
    const [expandedClassIds, setExpandedClassIds] = useState(() => new Set(
        kelasRekap.filter(hasAttendanceIssues).map((kelas) => String(kelas.id)),
    ));
    const visibleKelas = selectedKelasId
        ? kelasRekap.filter((kelas) => String(kelas.id) === selectedKelasId)
        : kelasRekap;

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
            const image = await toPng(reportRef.current, {
                backgroundColor: '#ffffff',
                cacheBust: true,
                pixelRatio: 2,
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
            <div className="hidden print:block">
                <style>{`
                    @page { size: A4 portrait; margin: 12mm; }
                    @media print {
                        body { color: #000; background: #fff; }
                        .attendance-print-row { break-inside: avoid; }
                    }
                `}</style>
                <header className="mb-6 border-b-2 border-black pb-4 text-center text-black">
                    <p className="text-sm font-semibold capitalize">{formatTanggal(tanggal)}</p>
                    <h1 className="mt-2 text-2xl font-bold">Absen Anak</h1>
                </header>
                <div className="flex flex-col gap-5 text-black">
                    {kelasRekap.map((kelas) => {
                        const absentStudents = (kelas.students ?? [])
                            .filter((student) => student.status !== 'H' || student.has_bolos);
                        const bolosDetails = kelas.details.B ?? [];

                        return (
                            <section key={kelas.id} className="attendance-print-row">
                                <h2 className="mb-2 border-b border-black pb-1 text-base font-bold">{kelas.nama_kelas}</h2>
                                <table className="w-full border-collapse text-left text-xs">
                                    <thead>
                                        <tr>
                                            {['No.', 'Nama Anak', 'S', 'I', 'A', 'B', 'T', 'Keterangan'].map((label) => (
                                                <th key={label} className="border border-black px-2 py-1 text-center">{label}</th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {absentStudents.length === 0 ? (
                                            <tr><td colSpan="8" className="border border-black px-2 py-2 text-center">Tidak ada siswa absen.</td></tr>
                                        ) : absentStudents.map((student, index) => (
                                            <tr key={student.id}>
                                                <td className="border border-black px-2 py-1 text-center">{index + 1}</td>
                                                <td className="border border-black px-2 py-1">{student.nama_lengkap}</td>
                                                {['S', 'I', 'A'].map((status) => (
                                                    <td key={status} className="border border-black px-2 py-1 text-center">
                                                        {student.status === status ? 'X' : ''}
                                                    </td>
                                                ))}
                                                <td className="border border-black px-2 py-1 text-center">{student.has_bolos ? 'X' : ''}</td>
                                                <td className="border border-black px-2 py-1 text-center">{student.status === 'T' ? 'X' : ''}</td>
                                                <td className="border border-black px-2 py-1">
                                                    {printNote(
                                                        student,
                                                        bolosDetails.find((detail) => detail.id === student.id)?.jp_ke,
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </section>
                        );
                    })}
                </div>
            </div>
            {canDownloadPng && (
                <div
                    ref={reportRef}
                    aria-hidden="true"
                    className="fixed left-[-10000px] top-0 z-[-1] w-[1100px] bg-white p-10 text-black"
                >
                    <header className="mb-6 border-b-2 border-black pb-4 text-center">
                        <p className="text-sm font-semibold capitalize">{formatTanggal(tanggal)}</p>
                        <h1 className="mt-2 text-2xl font-bold">Laporan Guru Tidak Hadir</h1>
                    </header>
                    <table className="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr>
                                {['Nama Guru', 'Jam ke', 'Mapel', 'Kelas', 'Tugas', 'Keterangan'].map((label) => (
                                    <th key={label} className="border border-black px-3 py-2 text-center">{label}</th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {guruTidakHadir.length === 0 ? (
                                <tr><td colSpan="6" className="border border-black px-3 py-5 text-center">Belum ada laporan guru tidak hadir.</td></tr>
                            ) : guruTidakHadir.map((report) => (
                                <tr key={report.id}>
                                    <td className="border border-black px-3 py-2">{report.guru}</td>
                                    <td className="border border-black px-3 py-2 text-center">{report.jp_ke}</td>
                                    <td className="border border-black px-3 py-2">{report.mapel || '—'}</td>
                                    <td className="border border-black px-3 py-2">{report.kelas}</td>
                                    <td className="border border-black px-3 py-2">{report.rincian_tugas || '—'}</td>
                                    <td className="border border-black px-3 py-2">{report.alasan}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    <footer className="mt-10 flex justify-end text-center">
                        <div className="min-w-64">
                            <p>TTD Guru Piket</p>
                            <div className="h-16" />
                            <p className="border-t border-black pt-2 font-semibold">
                                {guruPiketSchedules.length ? guruPiketSchedules.join(', ') : 'Petugas belum terjadwal'}
                            </p>
                        </div>
                    </footer>
                </div>
            )}
        </>
    );
}

function MonthlyReport({ bulan, tahun, siswaPelanggaran }) {
    const [selectedMonth, setSelectedMonth] = useState(String(bulan));
    const [selectedYear, setSelectedYear] = useState(String(tahun));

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
        <div className="flex flex-col gap-6">
            <section className={cardClassName}>
                <form onSubmit={submitFilters} className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 className="text-lg font-bold text-slate-900">Rekap Pelanggaran Bulanan</h2>
                        <p className="mt-1 text-sm text-slate-600">Daftar siswa dengan catatan Alpha dan Bolos beserta tanggal dan JP.</p>
                    </div>
                    <div className="grid gap-3 sm:grid-cols-[minmax(9rem,1fr)_8rem_auto]">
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
    const { auth = {}, roleCapabilities = {} } = usePage().props;
    const user = auth?.user;
    const isMonthly = mode === 'bulanan';
    const canAccessMonthly = canViewMonthly || user?.role === 'waka_kesiswaan';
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
                <MonthlyReport bulan={bulan} tahun={tahun} siswaPelanggaran={siswaPelanggaran} />
            ) : (
                <DailyReport
                    tanggal={tanggal}
                    kelasRekap={kelasRekap}
                    guruTidakHadir={guruTidakHadir}
                    guruPiketSchedules={guruPiketSchedules}
                    canDownloadPng={canDownloadPng}
                />
            )}
        </DashboardLayout>
    );
}
