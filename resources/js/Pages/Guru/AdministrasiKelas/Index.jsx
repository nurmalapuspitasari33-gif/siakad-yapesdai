import AdminNavigationItems from '@/Components/AdminNavigationItems';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, Link, usePage } from '@inertiajs/react';
import { Fragment, useEffect, useState } from 'react';

const tabs = [
    { id: 'absen-kelas', label: 'Absen Siswa (Kelas)' },
    { id: 'absen-guru', label: 'Absen Siswa (Guru)' },
    { id: 'nilai-akhir', label: 'Nilai Akhir' },
];

const monthNames = [
    '', 'JANUARI', 'FEBRUARI', 'MARET', 'APRIL', 'MEI', 'JUNI',
    'JULI', 'AGUSTUS', 'SEPTEMBER', 'OKTOBER', 'NOVEMBER', 'DESEMBER',
];

function formatPrintDate() {
    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date());
}

function statusSummary(student) {
    return {
        S: student.total_sakit ?? 0,
        I: student.total_izin ?? 0,
        A: student.total_alpha ?? 0,
        percent: student.persentase_hadir ?? 0,
    };
}

function PrintHeader({ title, yearName, semester, leftInfo, rightInfo = null }) {
    return (
        <>
            <div className="text-center text-base font-bold leading-tight">
                <div>{title}</div>
                <div>SMK AL MU&apos;ALLIM KESUGIHAN</div>
                <div>TAHUN AJARAN {yearName ?? '-'}</div>
            </div>
            <div className="mt-3 flex items-start justify-between gap-6 text-[9pt]">
                <div className="space-y-1">
                    {leftInfo}
                    <div>SEMESTER : {semester?.toUpperCase() ?? '-'}</div>
                </div>
                {rightInfo}
            </div>
        </>
    );
}

function AttendancePrint({ data, activeTab, pengaturanSekolah }) {
    const isClassAttendance = activeTab === 'absen-kelas';
    const students = Array.isArray(data?.siswa) ? data.siswa : [];
    const meetings = isClassAttendance
        ? Array.from({ length: 31 }, (_, index) => ({ index, label: String(index + 1) }))
        : (Array.isArray(data?.pertemuan) ? data.pertemuan : []);
    const meetingByIndex = new Map(meetings.map((meeting, index) => [index, meeting]));
    const selectedTerm = data?.tahunAjaran;
    const kepalaSekolah = pengaturanSekolah?.kepala_sekolah
        || 'Mochammad Habibulloh, M.Pd.';
    const guruName = data?.guru?.nama_lengkap
        || data?.gurus?.map((guru) => guru.nama_lengkap).filter(Boolean).join(', ')
        || '-';

    return (
        <section className="administrasi-print mt-6 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <PrintHeader
                title="DAFTAR ABSENSI MURID"
                yearName={selectedTerm?.nama_tahun}
                semester={selectedTerm?.semester ?? data?.semester}
                leftInfo={
                    <>
                        <div>KELAS : {data?.kelas?.nama_kelas ?? '-'}</div>
                        {!isClassAttendance && (
                            <>
                                <div>MATA PELAJARAN : {data?.mataPelajaran?.nama_mapel ?? '-'}</div>
                                <div>GURU MAPEL : {guruName}</div>
                            </>
                        )}
                    </>
                }
                rightInfo={!isClassAttendance ? (
                    <div className="text-right">
                        <div>Mata Pelajaran : {data?.mataPelajaran?.nama_mapel ?? '-'}</div>
                        <div>Guru Mapel : {guruName}</div>
                    </div>
                ) : null}
            />

            <div className="mt-3 overflow-x-auto">
                <table className="min-w-[1120px] border border-black text-center text-xs">
                    <thead>
                        <tr>
                            <th rowSpan="2" className="w-[22px]">NO</th>
                            <th rowSpan="2" className="w-[92px]">NAMA</th>
                            <th colSpan="31">
                                {isClassAttendance
                                    ? `BULAN ${monthNames[data?.bulan] ?? '-'}`
                                    : 'TANGGAL/BULAN SETIAP PERTEMUAN'}
                            </th>
                            <th colSpan="4">PRESENSI</th>
                        </tr>
                        <tr>
                            {Array.from({ length: 31 }, (_, index) => (
                                <th key={index} className="w-[15px]">
                                    {isClassAttendance
                                        ? index + 1
                                        : meetingByIndex.get(index)?.tanggal
                                            ? `${meetingByIndex.get(index).tanggal.slice(8, 10)}/${meetingByIndex.get(index).tanggal.slice(5, 7)}`
                                            : index + 1}
                                </th>
                            ))}
                            <th>S</th>
                            <th>I</th>
                            <th>A</th>
                            <th>%</th>
                        </tr>
                    </thead>
                    <tbody>
                        {students.map((student, index) => {
                            const summary = statusSummary(student);
                            const matrix = Array.isArray(student.matriks) ? student.matriks : [];

                            return (
                                <tr key={student.id}>
                                    <td>{index + 1}</td>
                                    <td className="text-left">{student.nama_lengkap}</td>
                                    {Array.from({ length: 31 }, (_, dayIndex) => (
                                        <td key={dayIndex}>
                                            {isClassAttendance
                                                ? matrix[dayIndex]?.status ?? ''
                                                : matrix[dayIndex]?.status ?? ''}
                                        </td>
                                    ))}
                                    <td>{summary.S}</td>
                                    <td>{summary.I}</td>
                                    <td>{summary.A}</td>
                                    <td>{summary.percent}%</td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>

            <div className="mt-4 flex items-start justify-between gap-10 text-[8pt]">
                <div className="space-y-1">
                    <div className="font-bold">Keterangan :</div>
                    <div>Jumlah laki-laki : {data?.jumlah_laki_laki ?? 0}</div>
                    <div>Jumlah perempuan : {data?.jumlah_perempuan ?? 0}</div>
                    <div>Jumlah murid : {data?.total_siswa ?? 0}</div>
                </div>
                <div className="w-64 text-center">
                    <div>Kesugihan, {formatPrintDate()}</div>
                    <div className="mt-2">{isClassAttendance ? 'Wali kelas,' : 'Guru Mata Pelajaran,'}</div>
                    <div className="mt-10 font-bold">{isClassAttendance ? kepalaSekolah : guruName}</div>
                    {!isClassAttendance && (
                        <>
                            <div className="mt-5">Kepala Sekolah,</div>
                            <div className="mt-10 font-bold">{kepalaSekolah}</div>
                        </>
                    )}
                </div>
            </div>
        </section>
    );
}

function NilaiAkhirPrint({ data, pengaturanSekolah }) {
    const students = Array.isArray(data?.siswa) ? data.siswa : [];
    const kepalaSekolah = pengaturanSekolah?.kepala_sekolah
        || 'Mochammad Habibulloh, M.Pd.';
    const guruName = data?.guru?.nama_lengkap ?? '-';

    return (
        <section className="administrasi-print mt-6 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <PrintHeader
                title={`FORMAT PENILAIAN SEMESTER ${data?.semester?.toUpperCase() ?? '-'}`}
                yearName={data?.tahunAjaran?.nama_tahun}
                semester={data?.semester}
                leftInfo={
                    <>
                        <div>MATA PELAJARAN : {data?.mataPelajaran?.nama_mapel ?? '-'}</div>
                        <div>KELAS : {data?.kelas?.nama_kelas ?? '-'}</div>
                    </>
                }
            />

            <div className="mt-3 grid grid-cols-2 gap-2 text-[7pt]">
                <table className="border border-black text-center">
                    <thead>
                        <tr>
                            <th>NO</th>
                            <th>TUJUAN PEMBELAJARAN</th>
                        </tr>
                    </thead>
                    <tbody>
                        {Array.from({ length: 5 }, (_, index) => (
                            <tr key={index}>
                                <td>{index + 1}</td>
                                <td>{data?.tujuanPembelajaran?.[index] ?? ''}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
                <table className="border border-black text-center">
                    <thead>
                        <tr>
                            <th>NO</th>
                            <th>LINGKUP MATERI (LM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        {Array.from({ length: 5 }, (_, index) => (
                            <tr key={index}>
                                <td>{index + 1}</td>
                                <td>{data?.lingkupMateri?.[index] ?? ''}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <div className="mt-3 overflow-x-auto">
                <table className="min-w-[1050px] border border-black text-center text-xs">
                    <thead>
                        <tr>
                            <th rowSpan="3">NO</th>
                            <th rowSpan="3" className="w-[100px]">NAMA MURID</th>
                            <th colSpan="5">ASESMEN FORMATIF</th>
                            <th colSpan="12">ASESMEN SUMATIF</th>
                            <th rowSpan="3">NILAI RAPOR</th>
                            <th rowSpan="3" className="w-[120px]">DESKRIPSI CAPAIAN KOMPETENSI</th>
                        </tr>
                        <tr>
                            <th colSpan="5">TP</th>
                            <th colSpan="10">AKHIR LINGKUP MATERI</th>
                            <th rowSpan="2">RATA-RATA LM</th>
                            <th rowSpan="2">TENGAH SEMESTER</th>
                            <th rowSpan="2">AKHIR SEMESTER</th>
                        </tr>
                        <tr>
                            {Array.from({ length: 5 }, (_, index) => <th key={index}>TP{index + 1}</th>)}
                            {Array.from({ length: 5 }, (_, index) => (
                                <th colSpan="2" key={index}>LM{index + 1}</th>
                            ))}
                        </tr>
                        <tr>
                            <th colSpan="2"></th>
                            {Array.from({ length: 5 }, (_, index) => <th key={index}></th>)}
                            {Array.from({ length: 5 }, (_, index) => (
                                <Fragment key={index}>
                                    <th>TES</th>
                                    <th>NON TES</th>
                                </Fragment>
                            ))}
                            <th colSpan="3"></th>
                            <th colSpan="2"></th>
                        </tr>
                    </thead>
                    <tbody>
                        {students.map((student, index) => {
                            const score = student.penilaian;

                            return (
                                <tr key={student.id}>
                                    <td>{index + 1}</td>
                                    <td className="text-left">{student.nama_lengkap}</td>
                                    {[1, 2, 3, 4, 5].map((tp) => (
                                        <td key={tp}>{score?.[`tp${tp}`] ?? ''}</td>
                                    ))}
                                    {[1, 2, 3, 4, 5].map((lm) => (
                                        <Fragment key={lm}>
                                            <td>{score?.[`lm${lm}_tes`] ?? ''}</td>
                                            <td>{score?.[`lm${lm}_nontes`] ?? ''}</td>
                                        </Fragment>
                                    ))}
                                    <td>{score?.rata_rata_lm ?? ''}</td>
                                    <td>{score?.tengah_semester ?? ''}</td>
                                    <td>{score?.nilai_rapor ?? ''}</td>
                                    <td>{score?.akhir_semester ?? ''}</td>
                                    <td className="text-left">{score?.deskripsi_capaian ?? ''}</td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>

            <div className="mt-5 flex justify-between gap-10 text-[8pt]">
                <div className="text-center">
                    <div>Guru Mata Pelajaran,</div>
                    <div className="mt-10 font-bold">{guruName}</div>
                </div>
                <div className="text-center">
                    <div>Kesugihan, {formatPrintDate()}</div>
                    <div>Kepala Sekolah,</div>
                    <div className="mt-10 font-bold">{kepalaSekolah}</div>
                </div>
            </div>
        </section>
    );
}

export default function AdministrasiKelasIndex({
    isAdmin = false,
    canAccessAllClasses = false,
    guruId = null,
    pengaturanSekolah = {},
    kelasOptions = [],
    mapelOptions = [],
    tahunAjaranOptions = [],
    selectedFilters = {},
}) {
    const { roleCapabilities = {} } = usePage().props;
    const initialClass = kelasOptions.find(
        (kelas) => String(kelas.id) === String(selectedFilters.kelas_id ?? ''),
    );
    const canAccessInitialClassAttendance = canAccessAllClasses
        || String(initialClass?.wali_kelas?.id ?? '') === String(guruId ?? '');
    const [activeTab, setActiveTab] = useState(
        canAccessInitialClassAttendance ? 'absen-kelas' : 'absen-guru',
    );
    const [mode, setMode] = useState('rekap');
    const [filters, setFilters] = useState({
        tahun_ajaran_id: selectedFilters.tahun_ajaran_id ?? '',
        semester: selectedFilters.semester ?? '',
        kelas_id: selectedFilters.kelas_id ?? '',
        mapel_id: selectedFilters.mapel_id ?? '',
        bulan: selectedFilters.bulan ?? new Date().getMonth() + 1,
    });
    const [data, setData] = useState(null);
    const [loading, setLoading] = useState(false);
    const [errorMessage, setErrorMessage] = useState('');
    const selectedClass = kelasOptions.find(
        (kelas) => String(kelas.id) === String(filters.kelas_id),
    );
    const canAccessClassAttendance = canAccessAllClasses
        || String(selectedClass?.wali_kelas?.id ?? '') === String(guruId ?? '');
    const visibleTabs = tabs.filter(
        (tab) => tab.id !== 'absen-kelas' || canAccessClassAttendance,
    );
    const visibleMapelOptions = canAccessAllClasses
        ? mapelOptions
        : mapelOptions.filter(
            (mapel) => String(mapel.kelas_id) === String(filters.kelas_id),
        );
    useEffect(() => {
        setFilters({
            tahun_ajaran_id: selectedFilters.tahun_ajaran_id ?? '',
            semester: selectedFilters.semester ?? '',
            kelas_id: selectedFilters.kelas_id ?? '',
            mapel_id: selectedFilters.mapel_id ?? '',
            bulan: selectedFilters.bulan ?? new Date().getMonth() + 1,
        });
    }, [selectedFilters]);

    useEffect(() => {
        if (!canAccessClassAttendance) {
            setActiveTab((currentTab) => currentTab === 'absen-kelas' ? 'absen-guru' : currentTab);
            setMode('rekap');
        }
    }, [canAccessClassAttendance]);

    const endpointRoute = canAccessAllClasses
        ? `admin.administrasi-kelas.${activeTab}`
        : `guru.administrasi-kelas.${activeTab}`;
    const pdfRoute = canAccessAllClasses
        ? 'admin.administrasi-kelas.pdf'
        : 'guru.administrasi-kelas.pdf';
    const isBlanko = mode === 'blanko';
    const isBulkBlanko = canAccessAllClasses && isBlanko;

    const changeFilter = (field, value) => {
        setFilters((current) => {
            if (field === 'tahun_ajaran_id') {
                const nextTerm = tahunAjaranOptions.find(
                    (term) => String(term.id) === String(value),
                );

                return {
                    ...current,
                    tahun_ajaran_id: value,
                    semester: nextTerm?.semester ?? current.semester,
                };
            }

            if (field === 'semester') {
                const currentTerm = tahunAjaranOptions.find(
                    (term) => String(term.id) === String(current.tahun_ajaran_id),
                );
                const matchingTerm = tahunAjaranOptions.find(
                    (term) => term.nama_tahun === currentTerm?.nama_tahun
                        && term.semester === value,
                );

                return {
                    ...current,
                    tahun_ajaran_id: matchingTerm?.id ?? current.tahun_ajaran_id,
                    semester: value,
                };
            }

            if (field === 'kelas_id' && !canAccessAllClasses) {
                const firstMapel = mapelOptions.find(
                    (mapel) => String(mapel.kelas_id) === String(value),
                );

                return {
                    ...current,
                    kelas_id: value,
                    mapel_id: firstMapel?.id ?? '',
                };
            }

            return { ...current, [field]: value };
        });
        setData(null);
        setErrorMessage('');
    };

    const fetchData = async () => {
        setLoading(true);
        setErrorMessage('');

        try {
            const params = new URLSearchParams({
                kelas_id: filters.kelas_id,
                tahun_ajaran_id: filters.tahun_ajaran_id,
                semester: filters.semester,
            });

            if (activeTab === 'absen-kelas') {
                params.set('bulan', filters.bulan);
            } else {
                params.set('mapel_id', filters.mapel_id);
                if (!canAccessAllClasses && guruId) {
                    params.set('guru_id', guruId);
                }
            }

            const response = await fetch(`${route(endpointRoute)}?${params}`, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message ?? 'Data Administrasi Kelas gagal dimuat.');
            }

            setData(result);
        } catch (error) {
            setErrorMessage(error.message ?? 'Data Administrasi Kelas gagal dimuat.');
        } finally {
            setLoading(false);
        }
    };

    const navigation = canAccessAllClasses
        ? AdminNavigationItems('administrasi-kelas')
        : roleNavigationItems('guru', 'administrasi-kelas', {
            isWaliKelas: roleCapabilities.is_wali_kelas,
            waliKelasName: roleCapabilities.wali_kelas_name ?? '',
        });
    const printData = data ?? {};
    const printPengaturan = printData.pengaturanSekolah ?? pengaturanSekolah;
    const previewParams = new URLSearchParams({
        tab: activeTab,
        mode,
        tahun_ajaran_id: String(filters.tahun_ajaran_id),
        semester: String(filters.semester),
    });

    if (!isBulkBlanko) {
        previewParams.set('kelas_id', String(filters.kelas_id));
    }

    if (!isBlanko) {
        if (activeTab === 'absen-kelas') {
            previewParams.set('bulan', String(filters.bulan));
        } else {
            previewParams.set('mapel_id', String(filters.mapel_id));
            if (activeTab === 'absen-guru' && !canAccessAllClasses && guruId) {
                previewParams.set('guru_id', String(guruId));
            }
        }
    }

    const canPrintPreview = Boolean(
        filters.tahun_ajaran_id
        && filters.semester
        && (isBulkBlanko || filters.kelas_id)
        && (isBlanko || activeTab === 'absen-kelas' || filters.mapel_id),
    );
    const printPreviewUrl = `${route(pdfRoute)}?${previewParams.toString()}`;

    return (
        <DashboardLayout
            title="Administrasi Kelas"
            subtitle="Preview dan cetak absensi serta nilai akhir per kelas."
            roleLabel={isAdmin ? 'Administrator' : canAccessClassAttendance ? 'Wali Kelas' : 'Guru'}
            navigation={navigation}
        >
            <Head title="Administrasi Kelas" />

            <div className="space-y-6 print:hidden">
                <section className="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] sm:p-7">
                    <div className="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                        <div className="flex min-w-0 flex-wrap gap-2">
                            {visibleTabs.map((tab) => (
                                <button
                                    key={tab.id}
                                    type="button"
                                    onClick={() => {
                                        setActiveTab(tab.id);
                                        setData(null);
                                        setErrorMessage('');
                                    }}
                                    className={`min-h-[42px] whitespace-nowrap rounded-xl px-4 py-2.5 text-sm font-bold transition sm:min-h-[38px] ${
                                        activeTab === tab.id
                                            ? 'bg-indigo-700 text-white'
                                            : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                                    }`}
                                >
                                    {tab.label}
                                </button>
                            ))}
                        </div>
                        {!canAccessAllClasses && guruId && filters.kelas_id && filters.mapel_id && (
                            <Link
                                href={route('guru.administrasi-kelas.penilaian.index', {
                                    kelas_id: filters.kelas_id,
                                    mapel_id: filters.mapel_id,
                                })}
                                className="inline-flex min-h-[42px] w-full max-w-full items-center justify-center whitespace-nowrap rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 sm:min-h-[38px] sm:w-auto sm:shrink-0"
                            >
                                Input Nilai TP &amp; Lingkup Materi
                            </Link>
                        )}
                    </div>

                    <div className="mt-5 flex flex-wrap items-center gap-2">
                        <span className="mr-2 text-sm font-bold text-slate-700">Mode Cetak</span>
                        {[
                            { id: 'rekap', label: 'Rekap Online' },
                            ...(canAccessClassAttendance
                                ? [{ id: 'blanko', label: 'Blanko Kosong (Hardfile)' }]
                                : []),
                        ].map((option) => (
                            <button
                                key={option.id}
                                type="button"
                                aria-pressed={mode === option.id}
                                onClick={() => {
                                    setMode(option.id);
                                    setData(null);
                                    setErrorMessage('');
                                }}
                                className={`rounded-xl px-4 py-2 text-sm font-semibold transition ${
                                    mode === option.id
                                        ? 'bg-slate-800 text-white'
                                        : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                                }`}
                            >
                                {option.label}
                            </button>
                        ))}
                    </div>

                    <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <label className="min-w-0 text-sm font-semibold text-slate-700">
                            Tahun Ajaran
                            <select
                                value={filters.tahun_ajaran_id}
                                onChange={(event) => changeFilter('tahun_ajaran_id', event.target.value)}
                                className="mt-2 block w-full rounded-xl border-slate-300 text-base sm:text-sm"
                            >
                                {tahunAjaranOptions.map((term) => (
                                    <option key={term.id} value={term.id}>
                                        {term.nama_tahun} · {term.semester}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="min-w-0 text-sm font-semibold text-slate-700">
                            Semester
                            <select
                                value={filters.semester}
                                onChange={(event) => changeFilter('semester', event.target.value)}
                                className="mt-2 block w-full rounded-xl border-slate-300 text-base sm:text-sm"
                            >
                                <option value="ganjil">GANJIL</option>
                                <option value="genap">GENAP</option>
                            </select>
                        </label>
                        {!isBulkBlanko && (canAccessAllClasses || kelasOptions.length > 1) && (
                            <label className="min-w-0 text-sm font-semibold text-slate-700">
                                Kelas
                                <select
                                    value={filters.kelas_id}
                                    onChange={(event) => changeFilter('kelas_id', event.target.value)}
                                    className="mt-2 block w-full rounded-xl border-slate-300 text-base sm:text-sm"
                                >
                                    {kelasOptions.map((kelas) => (
                                        <option key={kelas.id} value={kelas.id}>
                                            {kelas.nama_kelas}
                                        </option>
                                    ))}
                                </select>
                            </label>
                        )}
                        {isBulkBlanko && (
                            <div className="rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-3 text-sm text-indigo-900">
                                <div className="font-bold">Cakupan Blanko</div>
                                <div className="mt-1">
                                    Semua kelas pada tahun ajaran dan semester yang dipilih
                                </div>
                            </div>
                        )}
                        {!canAccessAllClasses && mode === 'blanko' && (
                            <div className="rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-3 text-sm text-indigo-900">
                                <div className="font-bold">Kelas Binaan</div>
                                <div className="mt-1">{selectedClass?.nama_kelas ?? '-'}</div>
                            </div>
                        )}
                        {!isBlanko && (
                            activeTab === 'absen-kelas' ? (
                                <label className="min-w-0 text-sm font-semibold text-slate-700">
                                    Bulan
                                    <select
                                        value={filters.bulan}
                                        onChange={(event) => changeFilter('bulan', event.target.value)}
                                        className="mt-2 block w-full rounded-xl border-slate-300 text-base sm:text-sm"
                                    >
                                        {monthNames.slice(1).map((month, index) => (
                                            <option key={month} value={index + 1}>{month}</option>
                                        ))}
                                    </select>
                                </label>
                            ) : (
                                <label className="min-w-0 text-sm font-semibold text-slate-700">
                                    Mata Pelajaran
                                    <select
                                        value={filters.mapel_id}
                                        onChange={(event) => changeFilter('mapel_id', event.target.value)}
                                        className="mt-2 block w-full rounded-xl border-slate-300 text-base sm:text-sm"
                                    >
                                        {visibleMapelOptions.map((mapel) => (
                                            <option key={`${mapel.kelas_id ?? 'all'}-${mapel.id}`} value={mapel.id}>
                                                {mapel.nama_mapel}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                            )
                        )}
                        <div className="col-span-full flex min-w-0 flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                            {!isBlanko && (
                                <button
                                    type="button"
                                    onClick={fetchData}
                                    disabled={
                                        loading
                                        || !filters.tahun_ajaran_id
                                        || !filters.semester
                                        || !filters.kelas_id
                                        || (activeTab !== 'absen-kelas' && !filters.mapel_id)
                                    }
                                    className="inline-flex min-h-[42px] w-full items-center justify-center whitespace-nowrap rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50 sm:min-h-[38px] sm:w-auto"
                                >
                                    {loading ? 'Memuat...' : 'Tampilkan Data'}
                                </button>
                            )}
                            <a
                                href={canPrintPreview ? printPreviewUrl : undefined}
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-disabled={!canPrintPreview}
                                className={`inline-flex min-h-[42px] w-full items-center justify-center whitespace-nowrap rounded-xl border px-4 py-2.5 text-center text-sm font-semibold sm:min-h-[38px] sm:w-auto ${
                                    canPrintPreview
                                        ? 'border-slate-300 text-slate-700 hover:bg-slate-50'
                                        : 'cursor-not-allowed border-slate-200 text-slate-400'
                                }`}
                            >
                                Buka Preview Cetak Ringan
                            </a>
                        </div>
                    </div>
                    <p className="mt-3 text-xs text-slate-500">
                        {isBulkBlanko
                            ? 'Membuka pratinjau HTML ringan untuk semua kelas. Gunakan tombol Cetak / Simpan PDF di halaman pratinjau.'
                            : mode === 'blanko'
                                ? 'Pratinjau blanko kelas hanya memuat nama kelas dan daftar siswa; isian lainnya berupa titik-titik atau ruang kosong.'
                                : 'Pratinjau mengambil data tersimpan untuk kelas dan filter yang dipilih; PDF dapat disimpan dari dialog cetak browser.'}
                    </p>
                    {errorMessage && (
                        <p role="alert" className="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
                            {errorMessage}
                        </p>
                    )}
                </section>

                {!data && !isBlanko && (
                    <section className="rounded-3xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500 shadow-sm">
                        Pilih filter lalu klik <strong>Tampilkan Data</strong>.
                    </section>
                )}
            </div>

            {data && activeTab === 'absen-kelas' && (
                <AttendancePrint
                    data={printData}
                    activeTab="absen-kelas"
                    pengaturanSekolah={printPengaturan}
                />
            )}
            {data && activeTab === 'absen-guru' && (
                <AttendancePrint
                    data={printData}
                    activeTab="absen-guru"
                    pengaturanSekolah={printPengaturan}
                />
            )}
            {data && activeTab === 'nilai-akhir' && (
                <NilaiAkhirPrint
                    data={printData}
                    pengaturanSekolah={printPengaturan}
                />
            )}
        </DashboardLayout>
    );
}
