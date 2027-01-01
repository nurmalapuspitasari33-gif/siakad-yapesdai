import roleNavigationItems from '@/Components/RoleNavigationItems';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const cardClassName = 'rounded-2xl border border-slate-200 bg-white p-5 shadow-sm';
const statuses = [
    { key: 'H', label: 'Hadir', color: 'text-emerald-700' },
    { key: 'S', label: 'Sakit', color: 'text-amber-700' },
    { key: 'I', label: 'Izin', color: 'text-sky-700' },
    { key: 'A', label: 'Alpha', color: 'text-rose-700' },
    { key: 'B', label: 'Bolos', color: 'text-orange-700' },
    { key: 'T', label: 'Terlambat', color: 'text-violet-700' },
];

const monthOptions = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

function DailyReport({ tanggal, kelasRekap, guruTidakHadir, canViewMonthly }) {
    const changeDate = (event) => {
        router.get(route('rekap-kehadiran.index'), { tanggal: event.target.value }, {
            preserveScroll: true,
            preserveState: false,
            replace: true,
        });
    };

    return (
        <div className="flex flex-col gap-6">
            <section className={cardClassName}>
                <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 className="text-lg font-bold text-slate-900">Rekap Harian Semua Kelas</h2>
                        <p className="mt-1 text-sm text-slate-600">Ringkasan status kehadiran dan daftar siswa per kelas.</p>
                    </div>
                    <div className="flex flex-wrap items-end gap-3">
                        <div>
                            <label htmlFor="rekap-harian-date" className="mb-2 block text-sm font-semibold text-slate-800">Tanggal</label>
                            <input
                                id="rekap-harian-date"
                                type="date"
                                value={tanggal}
                                onChange={changeDate}
                                className="block min-h-11 rounded-lg border-slate-300 text-sm focus:border-brand-blue focus:ring-brand-blue"
                            />
                        </div>
                        {canViewMonthly && (
                            <button
                                type="button"
                                onClick={() => router.get(route('rekap-kehadiran.bulanan'))}
                                className="min-h-11 rounded-lg border border-brand-blue px-4 text-sm font-semibold text-brand-blue hover:bg-blue-50"
                            >
                                Rekap Bulanan
                            </button>
                        )}
                    </div>
                </div>
            </section>
            {kelasRekap.length === 0 ? (
                <section className={cardClassName}>
                    <p className="text-sm text-slate-600">Belum ada kelas aktif yang dapat ditampilkan.</p>
                </section>
            ) : kelasRekap.map((kelas) => (
                <section key={kelas.id} className={cardClassName}>
                    <div className="mb-5 flex flex-wrap items-baseline justify-between gap-2">
                        <h3 className="text-base font-bold text-slate-900">{kelas.nama_kelas}</h3>
                        <p className="text-sm text-slate-500">{kelas.jumlah_siswa} siswa aktif</p>
                    </div>
                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                        {statuses.map((status) => (
                            <div key={status.key} className="rounded-xl bg-slate-50 px-4 py-3">
                                <p className={`text-xs font-semibold uppercase tracking-wide ${status.color}`}>{status.label}</p>
                                <p className="mt-1 text-2xl font-bold text-slate-900">{kelas.counts[status.key] ?? 0}</p>
                            </div>
                        ))}
                    </div>
                    <div className="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {[
                            ['S', 'Sakit'],
                            ['I', 'Izin'],
                            ['A', 'Alpha'],
                            ['B', 'Bolos'],
                            ['T', 'Terlambat'],
                        ].map(([key, label]) => (
                            <div key={key} className="rounded-xl border border-slate-100 p-4">
                                <h4 className="mb-2 text-sm font-bold text-slate-800">{label}</h4>
                                {kelas.details[key]?.length ? (
                                    <ul className="flex flex-col gap-2 text-sm text-slate-600">
                                        {kelas.details[key].map((student) => (
                                            <li key={student.id} className="flex flex-wrap justify-between gap-2">
                                                <span>{student.nama_lengkap}</span>
                                                <span className="text-xs text-slate-500">
                                                    {key === 'B'
                                                        ? `JP ${student.jp_ke.join(', ') || '—'}`
                                                        : key === 'T'
                                                            ? `${student.menit_terlambat ?? '—'} menit`
                                                            : ''}
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                ) : <p className="text-sm text-slate-400">Tidak ada siswa.</p>}
                            </div>
                        ))}
                    </div>
                </section>
            ))}
            <section className={cardClassName}>
                <h2 className="mb-4 text-lg font-bold text-slate-900">Guru Tidak Hadir</h2>
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-100 text-left text-sm">
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>{['Nama Guru', 'Jam ke', 'Kelas', 'Rincian Tugas', 'Alasan Tidak Hadir'].map((label) => <th key={label} className="whitespace-nowrap px-4 py-3">{label}</th>)}</tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {guruTidakHadir.length === 0 ? (
                                <tr><td colSpan="5" className="px-4 py-7 text-center text-slate-500">Belum ada laporan guru tidak hadir.</td></tr>
                            ) : guruTidakHadir.map((report) => (
                                <tr key={report.id}>
                                    <td className="px-4 py-3 font-medium text-slate-800">{report.guru}</td>
                                    <td className="px-4 py-3">{report.jp_ke}</td>
                                    <td className="px-4 py-3">{report.kelas}</td>
                                    <td className="px-4 py-3">{report.rincian_tugas || '—'}</td>
                                    <td className="px-4 py-3">{report.alasan}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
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
    kelasRekap = [],
    guruTidakHadir = [],
    bulan = 1,
    tahun = new Date().getFullYear(),
    siswaPelanggaran = [],
}) {
    const { auth = {}, roleCapabilities = {} } = usePage().props;
    const user = auth?.user;
    const isMonthly = mode === 'bulanan';
    const navigation = roleNavigationItems(
        user?.role ?? 'guru',
        isMonthly ? 'rekap-kehadiran-bulanan' : 'rekap-kehadiran',
        {
            isWaliKelas: roleCapabilities.is_wali_kelas,
            hasPklClass: roleCapabilities.has_rapor_pkl,
            waliKelasName: roleCapabilities.wali_kelas_name,
        },
    );

    return (
        <DashboardLayout
            title={isMonthly ? 'Rekap Kehadiran Bulanan' : 'Rekap Kehadiran'}
            subtitle={isMonthly ? 'Pemantauan Alpha dan Bolos oleh Waka Kesiswaan.' : 'Pantau kehadiran siswa dan laporan guru tidak hadir.'}
            roleLabel={user?.role === 'waka_kesiswaan' ? 'Waka Kesiswaan' : 'Guru'}
            navigation={navigation}
        >
            <Head title={isMonthly ? 'Rekap Kehadiran Bulanan' : 'Rekap Kehadiran'} />
            {isMonthly ? (
                <MonthlyReport bulan={bulan} tahun={tahun} siswaPelanggaran={siswaPelanggaran} />
            ) : (
                <DailyReport
                    tanggal={tanggal}
                    kelasRekap={kelasRekap}
                    guruTidakHadir={guruTidakHadir}
                    canViewMonthly={canViewMonthly}
                />
            )}
        </DashboardLayout>
    );
}
