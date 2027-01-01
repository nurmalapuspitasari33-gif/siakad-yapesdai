import AdminNavigationItems from '@/Components/AdminNavigationItems';
import InputError from '@/Components/InputError';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

const numberFormatter = new Intl.NumberFormat('id-ID');
const currencyFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});
const REPORT_IDS = [
    'dashboard',
    'monitoring-rapor',
    'nilai-umum',
    'nilai-pesantren',
    'presensi-jurnal',
    'pkl',
    'kepesantrenan',
    'ujian',
    'keuangan',
    'demografi',
];

function PrintHeading({ schoolSettings, title, yearLabel }) {
    return (
        <header className="hidden print:block executive-report-print-heading">
            <h1>{schoolSettings?.nama_sekolah ?? "SMK Al Mu'allim Kesugihan"}</h1>
            <p>
                {[schoolSettings?.alamat, schoolSettings?.npsn ? `NPSN ${schoolSettings.npsn}` : null]
                    .filter(Boolean)
                    .join(' · ') || 'Alamat sekolah belum diatur'}
            </p>
            <h2>{title}</h2>
            <p>Tahun Ajaran: {yearLabel}</p>
        </header>
    );
}

function ReportTable({ headers, rows, emptyMessage, renderRow }) {
    return (
        <div className="w-full overflow-x-auto executive-report-table-wrapper">
            <table className="report-table executive-report-table min-w-full text-left">
                <thead>
                    <tr>
                        {headers.map((header) => (
                            <th key={header} scope="col">
                                {header}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.length ? rows.map(renderRow) : (
                        <tr>
                            <td colSpan={headers.length} className="text-center text-slate-500">
                                {emptyMessage}
                            </td>
                        </tr>
                    )}
                </tbody>
            </table>
        </div>
    );
}

function ReportAccordion({ id, title, description, isOpen, onToggle, onPrint, children }) {
    return (
        <section
            data-report-print={onPrint ? id : undefined}
            className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
        >
            <div className="flex flex-col gap-3 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6 print:hidden">
                <button
                    type="button"
                    aria-expanded={isOpen}
                    aria-controls={`${id}-content`}
                    onClick={onToggle}
                    className="flex min-w-0 flex-1 items-start gap-3 text-left"
                >
                    <span
                        aria-hidden="true"
                        className={`mt-0.5 text-sm text-slate-400 transition-transform ${isOpen ? 'rotate-180' : ''}`}
                    >
                        ▼
                    </span>
                    <span>
                        <span className="block font-bold text-slate-900">{title}</span>
                        <span className="mt-1 block text-sm font-normal text-slate-500">{description}</span>
                    </span>
                </button>
                {onPrint && (
                    <button
                        type="button"
                        onClick={onPrint}
                        className="inline-flex min-h-[42px] items-center justify-center gap-2 self-start whitespace-nowrap rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700 sm:min-h-[38px] sm:self-center"
                    >
                        <svg
                            aria-hidden="true"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.8"
                            className="h-4 w-4"
                        >
                            <path strokeLinecap="round" strokeLinejoin="round" d="M6 8V3h12v5M6 17H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                            <path strokeLinecap="round" strokeLinejoin="round" d="M6 14h12v7H6zM18 11h.01" />
                        </svg>
                        Cetak Laporan (Print A4)
                    </button>
                )}
            </div>
            <div id={`${id}-content`} className="executive-report-content" hidden={!isOpen}>
                {children}
            </div>
        </section>
    );
}

function CompletenessBadge({ complete }) {
    return (
        <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${
            complete ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'
        }`}>
            {complete ? 'Lengkap' : 'Belum Lengkap'}
        </span>
    );
}

function InputStatusBadge({ complete }) {
    return (
        <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${
            complete ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'
        }`}>
            {complete ? 'Sudah Input' : 'Belum Input'}
        </span>
    );
}

function CompletionChart({ metrics }) {
    return (
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            {metrics.map((metric) => {
                const percent = metric.total > 0
                    ? Math.min(100, Math.round((metric.complete / metric.total) * 100))
                    : 0;

                return (
                    <div key={metric.label} className="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <div className="flex items-start justify-between gap-3">
                            <p className="text-sm font-semibold text-slate-700">{metric.label}</p>
                            <span className="whitespace-nowrap text-xs font-bold text-indigo-700">
                                {metric.total > 0 ? `${percent}%` : '—'}
                            </span>
                        </div>
                        <p className="mt-1 text-xs text-slate-500">
                            {numberFormatter.format(metric.complete)} / {numberFormatter.format(metric.total)} data
                        </p>
                        <div
                            className="mt-3 h-2 overflow-hidden rounded-full bg-slate-200"
                            role="progressbar"
                            aria-label={metric.label}
                            aria-valuemin="0"
                            aria-valuemax={metric.total || 1}
                            aria-valuenow={metric.total > 0 ? Math.min(metric.complete, metric.total) : 0}
                        >
                            <div
                                className="h-full rounded-full bg-indigo-600 transition-all"
                                style={{ width: `${percent}%` }}
                            />
                        </div>
                    </div>
                );
            })}
        </div>
    );
}

export default function LaporanIndex({
    tahunAjaranOptions = [],
    filters,
    laporanKeuangan = [],
    demografiSiswa = [],
    monitoringNilai = [],
    monitoringNilaiPesantren = [],
    monitoringPresensiJurnal = [],
    monitoringPkl = [],
    monitoringSholat = [],
    monitoringUjian = [],
    monitoringRapor = [],
}) {
    const { pengaturanSekolah } = usePage().props;
    const filterForm = useForm(filters);
    const [openReports, setOpenReports] = useState(['dashboard']);
    const selectedYear = tahunAjaranOptions.find(
        (option) => String(option.id) === String(filterForm.data.tahun_ajaran_id),
    );
    const yearLabel = selectedYear
        ? `${selectedYear.nama_tahun} · ${selectedYear.semester}`
        : 'Semua Tahun Ajaran';
    const sum = (rows, field) => rows.reduce((total, row) => total + Number(row[field] || 0), 0);
    const readinessMetric = (field) => monitoringRapor.filter((row) => row[field]).length;
    const completionMetrics = [
        {
            label: 'Nilai mapel oleh guru',
            complete: sum(monitoringNilai, 'jumlah_nilai'),
            total: sum(monitoringNilai, 'total_siswa'),
        },
        {
            label: 'Nilai kepesantrenan',
            complete: sum(monitoringNilaiPesantren, 'jumlah_nilai'),
            total: sum(monitoringNilaiPesantren, 'total_siswa'),
        },
        {
            label: 'Cakupan presensi pada hari tercatat',
            complete: sum(monitoringPresensiJurnal, 'jumlah_presensi'),
            total: monitoringPresensiJurnal.reduce(
                (total, row) => total + (Number(row.jumlah_hari_input) * Number(row.total_siswa)),
                0,
            ),
        },
        {
            label: 'Jurnal pada presensi tercatat',
            complete: sum(monitoringPresensiJurnal, 'jumlah_jurnal'),
            total: sum(monitoringPresensiJurnal, 'jumlah_presensi'),
        },
        {
            label: 'Nilai TP PKL lengkap',
            complete: sum(monitoringPkl, 'jumlah_nilai_lengkap'),
            total: sum(monitoringPkl, 'total_siswa'),
        },
        {
            label: 'Rekap sholat bulanan',
            complete: sum(monitoringSholat, 'jumlah_rekap'),
            total: monitoringSholat.reduce(
                (total, row) => total + (Number(row.total_siswa) * Number(row.jumlah_bulan_aktif)),
                0,
            ),
        },
        {
            label: 'Nilai ujian pada peserta tercatat',
            complete: sum(monitoringUjian, 'jumlah_nilai'),
            total: sum(monitoringUjian, 'jumlah_peserta'),
        },
        {
            label: 'Absensi BK pada rapor',
            complete: readinessMetric('absensi_bk_diinput'),
            total: monitoringRapor.length,
        },
        {
            label: 'Ekstrakurikuler pada rapor',
            complete: readinessMetric('ekstrakurikuler_diinput'),
            total: monitoringRapor.length,
        },
        {
            label: 'Kokurikuler pada rapor',
            complete: readinessMetric('kokurikuler_diinput'),
            total: monitoringRapor.length,
        },
        {
            label: 'Catatan wali kelas',
            complete: readinessMetric('catatan_wali_diinput'),
            total: monitoringRapor.length,
        },
        {
            label: 'Keputusan kenaikan kelas',
            complete: readinessMetric('kenaikan_diinput'),
            total: monitoringRapor.length,
        },
    ];

    const applyFilters = (event) => {
        event.preventDefault();
        filterForm.get(route('admin.laporan.index'), {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    };

    const toggleReport = (id) => {
        setOpenReports((current) => (
            current.includes(id)
                ? current.filter((reportId) => reportId !== id)
                : [...current, id]
        ));
    };

    const expandAll = () => setOpenReports(REPORT_IDS);
    const collapseAll = () => setOpenReports([]);

    const printReport = (id) => {
        document.body.dataset.adminReportPrint = id;

        try {
            window.print();
        } finally {
            delete document.body.dataset.adminReportPrint;
        }
    };

    return (
        <DashboardLayout
            title="Laporan Sekolah"
            subtitle="Pantau seluruh input akademik guru dan tugas tambahan berdasarkan tahun ajaran."
            roleLabel="Administrator"
            navigation={AdminNavigationItems('laporan')}
        >
            <Head title="Laporan Sekolah" />

            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 print:hidden">
                <form onSubmit={applyFilters} className="flex flex-col gap-4 sm:flex-row sm:items-end">
                    <div className="w-full sm:max-w-md">
                        <label htmlFor="filter-tahun-ajaran" className="mb-1.5 block text-sm font-semibold text-slate-700">
                            Tahun Ajaran
                        </label>
                        <select
                            id="filter-tahun-ajaran"
                            value={filterForm.data.tahun_ajaran_id}
                            onChange={(event) => filterForm.setData('tahun_ajaran_id', event.target.value)}
                            className="block min-h-[42px] w-full rounded-xl border-slate-300 text-base shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:min-h-[38px] sm:text-sm"
                        >
                            <option value="">Semua tahun ajaran</option>
                            {tahunAjaranOptions.map((tahunAjaran) => (
                                <option key={tahunAjaran.id} value={tahunAjaran.id}>
                                    {tahunAjaran.nama_tahun} · {tahunAjaran.semester}
                                    {tahunAjaran.is_aktif ? ' (Aktif)' : ''}
                                </option>
                            ))}
                        </select>
                        <InputError message={filterForm.errors.tahun_ajaran_id} className="mt-1" />
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <button
                            type="submit"
                            disabled={filterForm.processing}
                            className="min-h-[42px] whitespace-nowrap rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-60 sm:min-h-[38px]"
                        >
                            {filterForm.processing ? 'Memuat...' : 'Terapkan Filter'}
                        </button>
                        <Link
                            href={route('admin.laporan.index')}
                            preserveScroll
                            className="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                        >
                            Kembali ke Tahun Aktif
                        </Link>
                    </div>
                </form>
            </section>

            <div className="flex flex-wrap justify-end gap-2 print:hidden">
                <button
                    type="button"
                    onClick={expandAll}
                    className="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                >
                    Buka Semua Bagian
                </button>
                <button
                    type="button"
                    onClick={collapseAll}
                    className="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                >
                    Tutup Semua Bagian
                </button>
            </div>

            <div className="space-y-4">
                <ReportAccordion
                    id="dashboard"
                    title="Grafik Monitoring Input Akademik"
                    description={`Ringkasan kelengkapan input guru dan tugas tambahan · ${yearLabel}.`}
                    isOpen={openReports.includes('dashboard')}
                    onToggle={() => toggleReport('dashboard')}
                >
                    <div className="p-5 sm:p-6">
                        <CompletionChart metrics={completionMetrics} />
                        <p className="mt-4 text-xs text-slate-500">
                            Rasio dihitung dari siswa aktif dan input yang tercatat. Presensi/jurnal dihitung pada hari yang memiliki data presensi; ujian yang belum dilaksanakan dapat terlihat belum lengkap.
                        </p>
                    </div>
                </ReportAccordion>

                <ReportAccordion
                    id="monitoring-rapor"
                    title="Monitoring Isian Rapor per Siswa"
                    description="Absensi BK, ekstrakurikuler, kokurikuler, catatan wali, dan keputusan kenaikan."
                    isOpen={openReports.includes('monitoring-rapor')}
                    onToggle={() => toggleReport('monitoring-rapor')}
                    onPrint={() => printReport('monitoring-rapor')}
                >
                    <PrintHeading
                        schoolSettings={pengaturanSekolah}
                        title="Monitoring Isian Rapor per Siswa"
                        yearLabel={yearLabel}
                    />
                    <ReportTable
                        headers={['Tahun Ajaran', 'Kelas', 'Nama Siswa', 'Absensi BK', 'Rincian BK', 'Ekstrakurikuler', 'Kokurikuler', 'Catatan Wali Kelas', 'Kenaikan Kelas']}
                        rows={monitoringRapor}
                        emptyMessage="Belum ada siswa aktif untuk filter tahun ajaran ini."
                        renderRow={(row, index) => (
                            <tr key={`${row.siswa_id}-${row.nama_tahun ?? 'tanpa-tahun'}-${index}`}>
                                <td>{row.nama_tahun ? `${row.nama_tahun} · ${row.semester}` : '—'}</td>
                                <td className="font-semibold text-slate-800">{row.nama_kelas}</td>
                                <td>
                                    <p className="font-semibold text-slate-800">{row.nama_lengkap}</p>
                                    <p className="font-mono text-xs text-slate-500">{row.nisn || '—'}</p>
                                </td>
                                <td><InputStatusBadge complete={row.absensi_bk_diinput} /></td>
                                <td className="whitespace-nowrap">
                                    Sakit {row.sakit ?? '—'} · Izin {row.izin ?? '—'} · Alpa {row.tanpa_keterangan ?? '—'}
                                </td>
                                <td className="min-w-52">
                                    <InputStatusBadge complete={row.ekstrakurikuler_diinput} />
                                    <p className="mt-1 text-xs text-slate-600">
                                        {row.ekstrakurikulers.length > 0
                                            ? row.ekstrakurikulers.map((ekstra) => `${ekstra.nama}: ${ekstra.predikat || '—'}`).join(' · ')
                                            : 'Belum ada rincian'}
                                    </p>
                                </td>
                                <td className="min-w-52">
                                    <InputStatusBadge complete={row.kokurikuler_diinput} />
                                    <p className="mt-1 text-xs text-slate-600">
                                        {[row.kokurikuler_predikat, row.kokurikuler_deskripsi].filter(Boolean).join(' · ') || 'Belum diisi'}
                                    </p>
                                </td>
                                <td className="min-w-52">
                                    <InputStatusBadge complete={row.catatan_wali_diinput} />
                                    <p className="mt-1 text-xs text-slate-600">{row.catatan_wali_kelas || 'Belum diisi'}</p>
                                </td>
                                <td>
                                    <InputStatusBadge complete={row.kenaikan_diinput} />
                                    <p className="mt-1 text-xs text-slate-600">
                                        {[row.status_kenaikan, row.naik_ke_kelas].filter(Boolean).join(' · ') || 'Belum diisi'}
                                    </p>
                                </td>
                            </tr>
                        )}
                    />
                </ReportAccordion>

                <ReportAccordion
                    id="nilai-umum"
                    title="Input Nilai Mapel oleh Guru"
                    description="Membandingkan nilai yang diinput setiap guru dengan nilai rapor akhir yang tersinkron."
                    isOpen={openReports.includes('nilai-umum')}
                    onToggle={() => toggleReport('nilai-umum')}
                    onPrint={() => printReport('nilai-umum')}
                >
                    <PrintHeading
                        schoolSettings={pengaturanSekolah}
                        title="Input Nilai Mapel oleh Guru"
                        yearLabel={yearLabel}
                    />
                    <ReportTable
                        headers={['Tahun Ajaran', 'Kelas', 'Kode Mapel', 'Mata Pelajaran', 'Guru Pengampu', 'Input Guru', 'Nilai Rapor Akhir', 'Status Input']}
                        rows={monitoringNilai}
                        emptyMessage="Belum ada jadwal terbit untuk filter tahun ajaran ini."
                        renderRow={(row, index) => {
                            const isComplete = row.jumlah_nilai >= row.total_siswa;

                            return (
                                <tr key={`${row.nama_tahun}-${row.nama_kelas}-${row.kode_mapel}-${row.nama_guru}-${index}`}>
                                    <td>{row.nama_tahun} · {row.semester}</td>
                                    <td className="font-semibold text-slate-800">{row.nama_kelas}</td>
                                    <td>{row.kode_mapel}</td>
                                    <td>{row.nama_mapel}</td>
                                    <td>{row.nama_guru}</td>
                                    <td>{numberFormatter.format(row.jumlah_nilai)} / {numberFormatter.format(row.total_siswa)}</td>
                                    <td>{numberFormatter.format(row.jumlah_nilai_rapor)} / {numberFormatter.format(row.total_siswa)}</td>
                                    <td><CompletenessBadge complete={isComplete} /></td>
                                </tr>
                            );
                        }}
                    />
                </ReportAccordion>

                <ReportAccordion
                    id="nilai-pesantren"
                    title="Input Nilai Kepesantrenan"
                    description="Monitoring nilai mapel pesantren menurut kelas dan pengampu."
                    isOpen={openReports.includes('nilai-pesantren')}
                    onToggle={() => toggleReport('nilai-pesantren')}
                    onPrint={() => printReport('nilai-pesantren')}
                >
                    <PrintHeading
                        schoolSettings={pengaturanSekolah}
                        title="Input Nilai Kepesantrenan"
                        yearLabel={yearLabel}
                    />
                    <ReportTable
                        headers={['Tahun Ajaran', 'Kelas', 'Mata Pelajaran', 'Pengampu', 'Nilai Terinput', 'Status']}
                        rows={monitoringNilaiPesantren}
                        emptyMessage="Belum ada penugasan mapel kepesantrenan untuk filter ini."
                        renderRow={(row, index) => (
                            <tr key={`${row.nama_tahun}-${row.nama_kelas}-${row.nama_mapel}-${index}`}>
                                <td>{row.nama_tahun} · {row.semester}</td>
                                <td className="font-semibold text-slate-800">{row.nama_kelas}</td>
                                <td>{row.nama_mapel}</td>
                                <td>{row.nama_guru}</td>
                                <td>{numberFormatter.format(row.jumlah_nilai)} / {numberFormatter.format(row.total_siswa)}</td>
                                <td><CompletenessBadge complete={row.jumlah_nilai >= row.total_siswa} /></td>
                            </tr>
                        )}
                    />
                </ReportAccordion>

                <ReportAccordion
                    id="presensi-jurnal"
                    title="Presensi Kelas & Jurnal Mengajar"
                    description="Kehadiran dan jurnal materi yang tercatat pada jadwal terbit, per kelas dan guru."
                    isOpen={openReports.includes('presensi-jurnal')}
                    onToggle={() => toggleReport('presensi-jurnal')}
                    onPrint={() => printReport('presensi-jurnal')}
                >
                    <PrintHeading
                        schoolSettings={pengaturanSekolah}
                        title="Presensi Kelas & Jurnal Mengajar"
                        yearLabel={yearLabel}
                    />
                    <ReportTable
                        headers={['Tahun Ajaran', 'Kelas', 'Mata Pelajaran', 'Guru', 'Jadwal', 'Hari Input', 'Presensi Siswa', 'Hadir / Sakit / Izin / Alpa', 'Jurnal Terisi']}
                        rows={monitoringPresensiJurnal}
                        emptyMessage="Belum ada jadwal terbit untuk filter tahun ajaran ini."
                        renderRow={(row, index) => (
                            <tr key={`${row.nama_tahun}-${row.nama_kelas}-${row.nama_mapel}-${row.hari}-${index}`}>
                                <td>{row.nama_tahun} · {row.semester}</td>
                                <td className="font-semibold text-slate-800">{row.nama_kelas}</td>
                                <td>{row.nama_mapel}</td>
                                <td>{row.nama_guru}</td>
                                <td className="whitespace-nowrap">
                                    {row.hari} · {row.jam_mulai}–{row.jam_selesai}
                                </td>
                                <td>{numberFormatter.format(row.jumlah_hari_input)}</td>
                                <td>
                                    {numberFormatter.format(row.jumlah_presensi)} / {numberFormatter.format(row.jumlah_hari_input * row.total_siswa)}
                                </td>
                                <td className="whitespace-nowrap">
                                    H {row.jumlah_hadir} · S {row.jumlah_sakit} · I {row.jumlah_izin} · A {row.jumlah_alpa}
                                </td>
                                <td>
                                    {numberFormatter.format(row.jumlah_jurnal)} / {numberFormatter.format(row.jumlah_presensi)}
                                </td>
                            </tr>
                        )}
                    />
                </ReportAccordion>

                <ReportAccordion
                    id="pkl"
                    title="Input Data & Nilai PKL"
                    description="Pemantauan data tempat PKL, nilai tujuan pembelajaran, catatan PKL, dan catatan wali."
                    isOpen={openReports.includes('pkl')}
                    onToggle={() => toggleReport('pkl')}
                    onPrint={() => printReport('pkl')}
                >
                    <PrintHeading
                        schoolSettings={pengaturanSekolah}
                        title="Input Data & Nilai PKL"
                        yearLabel={yearLabel}
                    />
                    <ReportTable
                        headers={['Tahun Ajaran', 'Kelas', 'Konsentrasi', 'Data PKL', 'Nilai TP 1–4 Lengkap', 'Tempat PKL', 'Catatan PKL', 'Catatan Wali']}
                        rows={monitoringPkl}
                        emptyMessage="Belum ada kelas tingkat XII pada filter ini."
                        renderRow={(row, index) => (
                            <tr key={`${row.nama_tahun}-${row.nama_kelas}-${index}`}>
                                <td>{row.nama_tahun} · {row.semester}</td>
                                <td className="font-semibold text-slate-800">{row.nama_kelas}</td>
                                <td>{row.konsentrasi_keahlian || '—'}</td>
                                <td>{numberFormatter.format(row.jumlah_data)} / {numberFormatter.format(row.total_siswa)}</td>
                                <td>{numberFormatter.format(row.jumlah_nilai_lengkap)} / {numberFormatter.format(row.total_siswa)}</td>
                                <td>{numberFormatter.format(row.jumlah_tempat_pkl)} / {numberFormatter.format(row.total_siswa)}</td>
                                <td>{numberFormatter.format(row.jumlah_catatan_pkl)} / {numberFormatter.format(row.total_siswa)}</td>
                                <td>{numberFormatter.format(row.jumlah_catatan_wali)} / {numberFormatter.format(row.total_siswa)}</td>
                            </tr>
                        )}
                    />
                </ReportAccordion>

                <ReportAccordion
                    id="kepesantrenan"
                    title="Rekap Sholat & Kepesantrenan"
                    description="Monitoring rekap bulanan sholat berdasarkan bulan aktif dan jumlah siswa per kelas."
                    isOpen={openReports.includes('kepesantrenan')}
                    onToggle={() => toggleReport('kepesantrenan')}
                    onPrint={() => printReport('kepesantrenan')}
                >
                    <PrintHeading
                        schoolSettings={pengaturanSekolah}
                        title="Rekap Sholat & Kepesantrenan"
                        yearLabel={yearLabel}
                    />
                    <ReportTable
                        headers={['Tahun Ajaran', 'Kelas', 'Siswa Aktif', 'Bulan Aktif', 'Rekap Terisi', 'Target Rekap', 'Status']}
                        rows={monitoringSholat}
                        emptyMessage="Belum ada kelas untuk filter tahun ajaran ini."
                        renderRow={(row, index) => {
                            const expected = row.total_siswa * row.jumlah_bulan_aktif;

                            return (
                                <tr key={`${row.nama_tahun}-${row.nama_kelas}-${index}`}>
                                    <td>{row.nama_tahun} · {row.semester}</td>
                                    <td className="font-semibold text-slate-800">{row.nama_kelas}</td>
                                    <td>{numberFormatter.format(row.total_siswa)}</td>
                                    <td>{numberFormatter.format(row.jumlah_bulan_aktif)}</td>
                                    <td>{numberFormatter.format(row.jumlah_rekap)}</td>
                                    <td>{numberFormatter.format(expected)}</td>
                                    <td><CompletenessBadge complete={expected > 0 && row.jumlah_rekap >= expected} /></td>
                                </tr>
                            );
                        }}
                    />
                </ReportAccordion>

                <ReportAccordion
                    id="ujian"
                    title="Bank Soal, Hasil & Penilaian Ujian"
                    description="Jumlah soal, siswa yang mengerjakan, serta hasil ujian yang sudah memiliki nilai."
                    isOpen={openReports.includes('ujian')}
                    onToggle={() => toggleReport('ujian')}
                    onPrint={() => printReport('ujian')}
                >
                    <PrintHeading
                        schoolSettings={pengaturanSekolah}
                        title="Bank Soal, Hasil & Penilaian Ujian"
                        yearLabel={yearLabel}
                    />
                    <ReportTable
                        headers={['Tahun Ajaran', 'Kelas', 'Mata Pelajaran', 'Judul Ujian', 'Guru', 'Jumlah Soal', 'Peserta Tercatat', 'Nilai Terisi / Peserta']}
                        rows={monitoringUjian}
                        emptyMessage="Belum ada ujian pada filter tahun ajaran ini."
                        renderRow={(row, index) => (
                            <tr key={`${row.nama_tahun}-${row.nama_kelas}-${row.judul_ujian}-${index}`}>
                                <td>{row.nama_tahun} · {row.semester}</td>
                                <td className="font-semibold text-slate-800">{row.nama_kelas}</td>
                                <td>{row.nama_mapel}</td>
                                <td>{row.judul_ujian}</td>
                                <td>{row.nama_guru}</td>
                                <td>{numberFormatter.format(row.jumlah_soal)}</td>
                                <td>{numberFormatter.format(row.jumlah_peserta)}</td>
                                <td>{numberFormatter.format(row.jumlah_nilai)} / {numberFormatter.format(row.jumlah_peserta)}</td>
                            </tr>
                        )}
                    />
                </ReportAccordion>

                <ReportAccordion
                    id="keuangan"
                    title="Laporan Rekapitulasi Keuangan per Kelas"
                    description="Ringkasan tagihan, pembayaran, dan tunggakan siswa aktif."
                    isOpen={openReports.includes('keuangan')}
                    onToggle={() => toggleReport('keuangan')}
                    onPrint={() => printReport('keuangan')}
                >
                    <PrintHeading
                        schoolSettings={pengaturanSekolah}
                        title="Laporan Rekapitulasi Keuangan per Kelas"
                        yearLabel={yearLabel}
                    />
                    <ReportTable
                        headers={['Kelas', 'Jumlah Siswa', 'Total Tagihan (Rp)', 'Total Terbayar / Lunas (Rp)', 'Total Tunggakan (Rp)', 'Pelunasan (%)']}
                        rows={laporanKeuangan}
                        emptyMessage="Belum ada data kelas untuk tahun ajaran ini."
                        renderRow={(row) => (
                            <tr key={row.kelas_id}>
                                <td className="font-semibold text-slate-800">{row.nama_kelas}</td>
                                <td>{numberFormatter.format(row.jumlah_siswa)}</td>
                                <td>{currencyFormatter.format(Number(row.total_tagihan))}</td>
                                <td>{currencyFormatter.format(Number(row.total_terbayar))}</td>
                                <td>{currencyFormatter.format(Number(row.total_tunggakan))}</td>
                                <td>{Number(row.persentase_pelunasan).toFixed(2)}%</td>
                            </tr>
                        )}
                    />
                </ReportAccordion>

                <ReportAccordion
                    id="demografi"
                    title="Laporan Demografi Siswa, Santri, & Beasiswa"
                    description="Rekap siswa aktif menurut program keahlian, jenis kelamin, tipe program, dan afirmasi."
                    isOpen={openReports.includes('demografi')}
                    onToggle={() => toggleReport('demografi')}
                    onPrint={() => printReport('demografi')}
                >
                    <PrintHeading
                        schoolSettings={pengaturanSekolah}
                        title="Laporan Demografi Siswa, Santri, & Beasiswa"
                        yearLabel={yearLabel}
                    />
                    <ReportTable
                        headers={['Program Keahlian', 'Konsentrasi Keahlian', 'Jumlah Aktif', 'Laki-laki', 'Perempuan', 'Reguler', 'Santri Internal', 'Santri Eksternal', 'Beasiswa', 'Afirmasi']}
                        rows={demografiSiswa}
                        emptyMessage="Belum ada siswa aktif untuk tahun ajaran ini."
                        renderRow={(row, index) => (
                            <tr key={`${row.program_keahlian}-${row.konsentrasi_keahlian}-${index}`}>
                                <td className="font-semibold text-slate-800">{row.program_keahlian}</td>
                                <td>{row.konsentrasi_keahlian}</td>
                                <td>{numberFormatter.format(row.jumlah_aktif)}</td>
                                <td>{numberFormatter.format(row.laki_laki)}</td>
                                <td>{numberFormatter.format(row.perempuan)}</td>
                                <td>{numberFormatter.format(row.reguler)}</td>
                                <td>{numberFormatter.format(row.santri_internal)}</td>
                                <td>{numberFormatter.format(row.santri_eksternal)}</td>
                                <td>{numberFormatter.format(row.beasiswa)}</td>
                                <td>{numberFormatter.format(row.afirmasi)}</td>
                            </tr>
                        )}
                    />
                </ReportAccordion>

            </div>
        </DashboardLayout>
    );
}
