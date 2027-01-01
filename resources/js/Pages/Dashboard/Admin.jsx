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
        { label: 'Kelas X', value: Number(activeStudentLevels.kelas_x ?? 0), tone: 'bg-blue-700' },
        { label: 'Kelas XI', value: Number(activeStudentLevels.kelas_xi ?? 0), tone: 'bg-sky-500' },
        { label: 'Kelas XII', value: Number(activeStudentLevels.kelas_xii ?? 0), tone: 'bg-amber-400' },
    ];
    const guruTotal = Number(statistics.guru ?? 0);
    const waliKelasTotal = Number(statistics.waliKelas ?? 0);
    const pendaftarTotal = Number(statistics.pendaftarSpmb ?? 0);
    const pendaftarMenunggu = Number(statistics.pendaftarMenunggu ?? 0);
    const pendaftarDiproses = Math.max(0, pendaftarTotal - pendaftarMenunggu);
    const pendaftarMenungguPercent = pendaftarTotal > 0
        ? Math.min(100, (pendaftarMenunggu / pendaftarTotal) * 100)
        : 0;
    const pendaftarDiprosesPercent = pendaftarTotal > 0
        ? Math.min(100, (pendaftarDiproses / pendaftarTotal) * 100)
        : 0;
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
                <DashboardKpiStrip items={kpis} compact />
                <DashboardMenuGrid navigation={navigation} metrics={menuMetrics} />

                <div className="grid min-w-0 grid-cols-1 items-stretch gap-4 xl:grid-cols-2">
                    <DashboardWorkPanel
                        title="Status Antrean SPMB"
                        description="Ringkasan status seluruh pendaftar."
                        className="flex h-full flex-col"
                        contentClassName="flex flex-1 flex-col"
                    >
                        <div className="flex items-end gap-3">
                            <span className="text-3xl font-bold leading-none tabular-nums text-brand-navy">
                                {numberFormatter.format(pendaftarTotal)}
                            </span>
                            <span className="pb-0.5 text-sm text-slate-600">total pendaftar</span>
                        </div>
                        <div
                            role="img"
                            aria-label={`${numberFormatter.format(pendaftarMenunggu)} menunggu verifikasi, ${numberFormatter.format(pendaftarDiproses)} sudah diproses`}
                            className="mt-4 flex h-3 w-full overflow-hidden rounded-full bg-slate-100"
                        >
                            <span
                                className="h-full bg-amber-500"
                                style={{ width: `${pendaftarMenungguPercent}%` }}
                            />
                            <span
                                className="h-full bg-emerald-500"
                                style={{ width: `${pendaftarDiprosesPercent}%` }}
                            />
                        </div>
                        <ul className="mt-4 flex flex-col gap-2">
                            <li className="flex items-center justify-between gap-3 rounded-xl border border-amber-100 bg-amber-50/70 px-3 py-2.5">
                                <span className="flex min-w-0 items-center gap-2 text-sm font-medium text-slate-700">
                                    <span className="h-2.5 w-2.5 shrink-0 rounded-full bg-amber-500" />
                                    <span className="truncate">Menunggu verifikasi</span>
                                </span>
                                <span className="shrink-0 text-sm font-bold tabular-nums text-slate-900">
                                    {numberFormatter.format(pendaftarMenunggu)}
                                </span>
                            </li>
                            <li className="flex items-center justify-between gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 px-3 py-2.5">
                                <span className="flex min-w-0 items-center gap-2 text-sm font-medium text-slate-700">
                                    <span className="h-2.5 w-2.5 shrink-0 rounded-full bg-emerald-500" />
                                    <span className="truncate">Sudah diproses</span>
                                </span>
                                <span className="shrink-0 text-sm font-bold tabular-nums text-slate-900">
                                    {numberFormatter.format(pendaftarDiproses)}
                                </span>
                            </li>
                        </ul>
                        <Link
                            href={route('admin.spmb.index')}
                            className="mt-auto flex min-h-11 items-center justify-between gap-3 rounded-xl border border-blue-100 bg-blue-50/70 px-3.5 py-3 text-sm font-semibold text-brand-navy transition hover:border-blue-200 hover:bg-blue-50"
                        >
                            <span>Tinjau Antrean Verifikasi</span>
                            <span className="shrink-0 text-brand-blue" aria-hidden="true">→</span>
                        </Link>
                    </DashboardWorkPanel>

                    <DashboardWorkPanel
                        title="Tindak Lanjut Akademik"
                        description="Indikator ringkas untuk pemeriksaan rutin."
                        className="flex h-full flex-col"
                        contentClassName="flex flex-1 flex-col"
                    >
                        <ul className="flex flex-col divide-y divide-slate-100">
                            {followUps.map((item) => (
                                <li key={item.label} className="flex min-w-0 items-center gap-2.5 py-3 first:pt-0 last:pb-0">
                                    <span className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-xs font-bold ${
                                        item.tone === 'amber'
                                            ? 'bg-amber-50 text-amber-800'
                                            : item.tone === 'green'
                                                ? 'bg-emerald-50 text-emerald-800'
                                                : 'bg-blue-50 text-brand-blue'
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
                                                    : 'bg-blue-600'
                                        }`} />
                                        <span className="hidden sm:inline">{item.status}</span>
                                        <span className="sm:hidden">{item.count > 0 ? 'Aktif' : 'OK'}</span>
                                    </span>
                                    <Link
                                        href={item.href}
                                        aria-label={`Buka ${item.label}`}
                                        className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-brand-blue transition hover:bg-blue-50"
                                    >
                                        <span aria-hidden="true">→</span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                        <Link
                            href={route('admin.ekstrakurikuler.rekap')}
                            className="mt-auto flex items-center justify-between gap-3 rounded-xl border border-blue-100 bg-blue-50/70 px-3.5 py-3 text-sm transition hover:border-blue-200 hover:bg-blue-50"
                        >
                            <span>
                            <span className="block font-semibold text-brand-navy">Rekap Ekstrakurikuler</span>
                            <span className="text-xs text-slate-600">Daftar siswa per kegiatan</span>
                            </span>
                            <span className="shrink-0 font-semibold text-brand-blue" aria-hidden="true">→</span>
                        </Link>
                    </DashboardWorkPanel>
                </div>
            </div>
        </DashboardLayout>
    );
}
