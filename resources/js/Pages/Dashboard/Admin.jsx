import DashboardKpiStrip from '@/Components/DashboardKpiStrip';
import DashboardMenuGrid from '@/Components/DashboardMenuGrid';
import DashboardWorkPanel from '@/Components/DashboardWorkPanel';
import DashboardLayout from '@/Layouts/DashboardLayout';
import AdminNavigationItems from '@/Components/AdminNavigationItems';
import { Head, Link } from '@inertiajs/react';

const numberFormatter = new Intl.NumberFormat('id-ID');
const currencyFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

export default function AdminDashboard({
    statistics = {},
    hariIni = 'Hari ini',
}) {
    const navigation = AdminNavigationItems('dashboard');
    const activeStudentLevels = statistics.siswaAktifPerJenjang ?? {};
    const activeStudentTotal = Number(activeStudentLevels.total ?? statistics.siswaAktif ?? 0);
    const activeStudentsWithoutClass = activeStudentLevels.belum_masuk_kelas
        ?? statistics.siswaTanpaKelas
        ?? 0;
    const studentLevelProgress = [
        { label: 'Kelas X', value: Number(activeStudentLevels.kelas_x ?? 0), tone: 'bg-[#4f46e5]' },
        { label: 'Kelas XI', value: Number(activeStudentLevels.kelas_xi ?? 0), tone: 'bg-[#0ea5e9]' },
        { label: 'Kelas XII', value: Number(activeStudentLevels.kelas_xii ?? 0), tone: 'bg-amber-400' },
    ];
    const guruTotal = Number(statistics.guru ?? 0);
    const waliKelasTotal = Number(statistics.waliKelas ?? 0);
    const pendaftarTotal = Number(statistics.pendaftarSpmb ?? 0);
    const pendaftarMenunggu = Number(statistics.pendaftarMenunggu ?? 0);
    const kpis = [
        {
            label: 'Siswa Aktif',
            value: numberFormatter.format(activeStudentTotal),
            details: [
                { label: 'Kelas X', value: numberFormatter.format(activeStudentLevels.kelas_x ?? 0) },
                { label: 'Kelas XI', value: numberFormatter.format(activeStudentLevels.kelas_xi ?? 0) },
                { label: 'Kelas XII', value: numberFormatter.format(activeStudentLevels.kelas_xii ?? 0) },
            ],
            detail: activeStudentsWithoutClass > 0
                ? `${numberFormatter.format(activeStudentsWithoutClass)} belum masuk kelas`
                : null,
            progress: {
                label: `Proporsi siswa per jenjang: ${studentLevelProgress.map((level) => `${level.label} ${numberFormatter.format(level.value)}`).join(', ')}`,
                segments: studentLevelProgress.map((level) => ({
                    ...level,
                    value: activeStudentTotal > 0 ? (level.value / activeStudentTotal) * 100 : 0,
                })),
            },
            icon: 'users',
            href: route('admin.siswa.index'),
            tone: 'blue',
        },
        {
            label: 'Guru & Wali Kelas',
            value: numberFormatter.format(guruTotal),
            detail: `${numberFormatter.format(waliKelasTotal)} dari ${numberFormatter.format(guruTotal)} guru bertugas sebagai wali`,
            progress: {
                label: `Rasio wali kelas: ${numberFormatter.format(waliKelasTotal)} dari ${numberFormatter.format(guruTotal)} guru`,
                value: guruTotal > 0 ? (waliKelasTotal / guruTotal) * 100 : 0,
                tone: 'bg-amber-500',
            },
            icon: 'school',
            href: route('admin.guru.index'),
            tone: 'gold',
        },
        {
            label: 'Pendaftar SPMB',
            value: numberFormatter.format(pendaftarTotal),
            detail: `${numberFormatter.format(pendaftarMenunggu)} menunggu verifikasi`,
            ring: {
                label: `${numberFormatter.format(pendaftarMenunggu)} dari ${numberFormatter.format(pendaftarTotal)} pendaftar menunggu verifikasi`,
                value: pendaftarTotal > 0 ? (pendaftarMenunggu / pendaftarTotal) * 100 : 0,
                tone: 'text-amber-500',
            },
            icon: 'document',
            href: route('admin.spmb.index'),
            tone: 'blue',
        },
        {
            label: 'Tagihan Berjalan',
            value: numberFormatter.format(statistics.tagihanBelumLunas ?? 0),
            detail: `${currencyFormatter.format(Number(statistics.nominalBelumLunas ?? 0))} belum lunas`,
            icon: 'wallet',
            href: route('admin.tagihan.index'),
            tone: 'green',
        },
    ];
    const menuMetrics = {
        'Data Master': `${numberFormatter.format(statistics.kelas ?? 0)} kelas · ${numberFormatter.format(statistics.tahunAjaran ?? 0)} tahun ajaran`,
        'Data Guru': `${numberFormatter.format(guruTotal)} guru · ${numberFormatter.format(waliKelasTotal)} wali kelas`,
        'Kurikulum & Jadwal': `${numberFormatter.format(statistics.jadwal ?? 0)} jadwal · ${numberFormatter.format(statistics.mataPelajaran ?? 0)} mapel`,
        'Data Siswa': `${numberFormatter.format(statistics.siswaAktif ?? 0)} siswa aktif`,
        'SPMB & PPDB': `${numberFormatter.format(pendaftarMenunggu)} pendaftar menunggu verifikasi`,
        'Laporan & Pengaturan': `${numberFormatter.format(statistics.laporan ?? 0)} catatan nilai dan rapor`,
    };
    const followUps = [
        {
            label: 'Siswa aktif tanpa kelas',
            count: statistics.siswaTanpaKelas ?? 0,
            detail: 'Periksa penempatan rombel siswa.',
            status: (statistics.siswaTanpaKelas ?? 0) > 0 ? 'Perlu tindak lanjut' : 'Terkendali',
            href: route('admin.siswa.index', { kelas_id: 'tanpa_kelas' }),
            tone: 'amber',
        },
        {
            label: `Jadwal pelajaran hari ${hariIni.toLowerCase()}`,
            count: statistics.jadwalHariIni ?? 0,
            detail: 'Jadwal pada tahun ajaran aktif.',
            status: 'Hari ini',
            href: route('admin.jadwal.index', { hari: hariIni.toLowerCase() }),
            tone: 'blue',
        },
        {
            label: 'Ujian terjadwal hari ini',
            count: statistics.ujianHariIni ?? 0,
            detail: 'Pantau sesi ujian yang dimulai hari ini.',
            status: 'Hari ini',
            href: route('admin.ujian.index'),
            tone: 'blue',
        },
        {
            label: 'NIK siswa belum lengkap',
            count: statistics.siswaTanpaNIK ?? 0,
            detail: 'Identitas siswa menggunakan NIK 16 digit.',
            status: (statistics.siswaTanpaNIK ?? 0) > 0 ? 'Perlu dilengkapi' : 'Terkendali',
            href: route('admin.siswa.index'),
            tone: (statistics.siswaTanpaNIK ?? 0) > 0 ? 'amber' : 'green',
        },
    ];

    return (
        <DashboardLayout
            title="Dasbor Administrator"
            subtitle="Ringkasan operasional sekolah dan tindak lanjut akademik."
            roleLabel="Administrator"
            navigation={navigation}
        >
            <Head title="Dasbor Administrator" />

            <div className="flex min-w-0 flex-col gap-4">
                <section className="rounded-2xl border border-indigo-100 bg-gradient-to-r from-indigo-50/90 via-white to-sky-50/80 p-4 shadow-[0_1px_2px_rgba(15,23,42,0.04)] sm:p-5">
                    <div className="grid gap-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
                        <div className="min-w-0">
                            <span className="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-white/80 px-3 py-1 text-[11px] font-semibold text-indigo-700">
                                <span className="h-1.5 w-1.5 rounded-full bg-emerald-500" />
                                Aktivitas hari ini · {hariIni}
                            </span>
                            <h2 className="mt-2 text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">
                                Selamat datang di pusat administrasi
                            </h2>
                            <p className="mt-1 text-sm text-slate-600">
                                Pantau aktivitas sekolah dan tindak lanjut yang memerlukan perhatian.
                            </p>
                        </div>
                        <div className="grid grid-cols-3 gap-2 sm:min-w-[21rem]">
                            {[
                                ['Siswa aktif', activeStudentTotal],
                                ['Guru', guruTotal],
                                ['Menunggu verifikasi', pendaftarMenunggu],
                            ].map(([label, value]) => (
                                <div key={label} className="min-w-0 rounded-xl border border-white/90 bg-white/80 px-2.5 py-2 text-center">
                                    <p className="truncate text-[10px] font-medium text-slate-500 sm:text-xs">{label}</p>
                                    <p className="mt-0.5 text-lg font-bold tabular-nums tracking-tight text-slate-900 sm:text-xl">
                                        {numberFormatter.format(value)}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>
                <DashboardKpiStrip items={kpis} compact />
                <DashboardMenuGrid navigation={navigation} metrics={menuMetrics} />

                <DashboardWorkPanel
                    title="Tindak Lanjut Akademik"
                    description="Indikator ringkas untuk pemeriksaan rutin."
                    className="w-full"
                >
                    <ul className="grid grid-cols-1 gap-3 md:grid-cols-2">
                        {followUps.map((item) => (
                            <li key={item.label} className="min-w-0">
                                <Link
                                    href={item.href}
                                    aria-label={`Buka ${item.label}`}
                                    className="group flex min-h-[4.5rem] min-w-0 items-center gap-2.5 rounded-xl border border-slate-200/70 bg-white p-3 transition-all duration-150 hover:-translate-y-0.5 hover:border-indigo-100 hover:bg-slate-50/70 hover:shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                >
                                    <span className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-xs font-bold ${
                                        item.tone === 'amber'
                                            ? 'bg-amber-50 text-amber-800'
                                            : item.tone === 'green'
                                                ? 'bg-emerald-50 text-emerald-800'
                                                : 'bg-indigo-50 text-indigo-700'
                                    }`}>
                                        {numberFormatter.format(item.count)}
                                    </span>
                                    <span className="min-w-0 flex-1">
                                        <span className="block text-sm font-semibold text-slate-900">{item.label}</span>
                                        <span className="block truncate text-xs text-slate-600">{item.detail}</span>
                                    </span>
                                    <span className="inline-flex shrink-0 items-center gap-1 rounded-full bg-slate-50 px-2 py-1 text-[10px] font-semibold text-slate-600">
                                        <span className={`h-1.5 w-1.5 rounded-full ${
                                            item.tone === 'amber'
                                                ? 'bg-amber-500'
                                                : item.tone === 'green'
                                                    ? 'bg-emerald-500'
                                                    : 'bg-indigo-600'
                                        }`} />
                                        <span className="hidden sm:inline">{item.status}</span>
                                        <span className="sm:hidden">{item.count > 0 ? 'Aktif' : 'OK'}</span>
                                    </span>
                                    <span className="shrink-0 text-sm font-semibold text-indigo-600 transition-transform group-hover:translate-x-0.5" aria-hidden="true">
                                        →
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                    <Link
                        href={route('admin.ekstrakurikuler.rekap')}
                        className="mt-3 flex min-h-12 items-center justify-between gap-3 rounded-xl border border-indigo-100 bg-indigo-50/60 px-3.5 py-3 text-sm transition-all duration-150 hover:border-indigo-200 hover:bg-indigo-50"
                    >
                        <span className="min-w-0">
                            <span className="block font-semibold text-indigo-900">Rekap Ekstrakurikuler</span>
                            <span className="text-xs text-slate-600">Daftar siswa per kegiatan</span>
                        </span>
                        <span className="shrink-0 font-semibold text-indigo-700" aria-hidden="true">→</span>
                    </Link>
                </DashboardWorkPanel>
            </div>
        </DashboardLayout>
    );
}
