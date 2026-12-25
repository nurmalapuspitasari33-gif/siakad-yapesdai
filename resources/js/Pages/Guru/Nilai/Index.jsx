import InputError from '@/Components/InputError';
import GuruInputNilaiDeadlineBadge from '@/Components/GuruInputNilaiDeadlineBadge';
import LoadingSpinner from '@/Components/LoadingSpinner';
import DashboardLayout from '@/Layouts/DashboardLayout';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';

function initialScores(siswas) {
    const capaianKompetensi = siswas.find((siswa) => siswa.nilai?.capaian_kompetensi)?.nilai?.capaian_kompetensi ?? '';

    return siswas.map((siswa) => {
        const score = siswa.nilai?.nilai_akhir;

        return {
            siswa_id: siswa.id,
            nilai_akhir: score == null || score === '' ? '' : String(Math.round(Number(score))),
            capaian_kompetensi: capaianKompetensi,
        };
    });
}

export default function GuruNilaiIndex({
    assignments = [],
    siswas = [],
    ujians = [],
    filters = {},
    tahunAjaranAktif = null,
    isWaliKelas = false,
    waliKelasName = '',
    namaGuru = '',
}) {
    const [ujianId, setUjianId] = useState('');
    const [selectedStudentIds, setSelectedStudentIds] = useState([]);
    const [isImporting, setIsImporting] = useState(false);
    const [importError, setImportError] = useState('');
    const [isImportingAssessment, setIsImportingAssessment] = useState(false);
    const [assessmentImportError, setAssessmentImportError] = useState('');
    const [isPrintingArchive, setIsPrintingArchive] = useState(false);
    const [archiveDate, setArchiveDate] = useState('');
    const form = useForm({
        kelas_id: filters?.kelas_id ?? '',
        mapel_id: filters?.mapel_id ?? '',
        nilai: initialScores(siswas),
    });
    const selectedAssignment = assignments.find((assignment) =>
        String(assignment.kelas_id) === String(filters?.kelas_id)
        && String(assignment.mapel_id) === String(filters?.mapel_id),
    ) ?? null;
    const sameSubjectAssignments = selectedAssignment
        ? assignments.filter((assignment) => String(assignment.mapel_id) === String(selectedAssignment.mapel_id))
        : [];

    useEffect(() => {
        form.setData({
            kelas_id: filters?.kelas_id ?? '',
            mapel_id: filters?.mapel_id ?? '',
            nilai: initialScores(siswas),
        });
        setSelectedStudentIds([]);
        setUjianId(ujians[0]?.id ? String(ujians[0].id) : '');
        setImportError('');
    }, [siswas, ujians, filters.kelas_id, filters.mapel_id]);

    useEffect(() => {
        if (!isPrintingArchive) {
            return undefined;
        }

        const handleAfterPrint = () => setIsPrintingArchive(false);
        window.addEventListener('afterprint', handleAfterPrint);
        window.print();

        return () => window.removeEventListener('afterprint', handleAfterPrint);
    }, [isPrintingArchive]);

    const openAssignment = (assignment) => {
        router.get(route('guru.nilai.index'), {
            kelas_id: assignment.kelas_id,
            mapel_id: assignment.mapel_id,
        }, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const returnToAssignments = () => {
        router.get(route('guru.nilai.index'), {}, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const updateScore = (index, key, value) => {
        form.setData('nilai', form.data.nilai.map((row, rowIndex) =>
            rowIndex === index ? { ...row, [key]: value } : row,
        ));
    };

    const updateCompetency = (value) => {
        form.setData('nilai', form.data.nilai.map((row) => ({
            ...row,
            capaian_kompetensi: value,
        })));
    };

    const saveGrades = (event) => {
        event.preventDefault();
        form.post(route('guru.nilai.store'), {
            preserveScroll: true,
        });
    };

    const printGradeArchive = () => {
        setArchiveDate(new Intl.DateTimeFormat('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(new Date()));
        setIsPrintingArchive(true);
    };

    const importExamResults = () => {
        setImportError('');
        setIsImporting(true);
        router.post(route('guru.nilai.import-ujian'), {
            kelas_id: selectedAssignment.kelas_id,
            mapel_id: selectedAssignment.mapel_id,
            ujian_id: ujianId,
            siswa_ids: selectedStudentIds,
        }, {
            preserveScroll: true,
            onError: (errors) => setImportError(Object.values(errors)[0] ?? 'Nilai CBT gagal ditarik.'),
            onFinish: () => setIsImporting(false),
        });
    };

    const importAssessmentAverages = () => {
        setAssessmentImportError('');
        setIsImportingAssessment(true);
        router.post(route('guru.nilai.import-rata-rata-tp-lm'), {
            kelas_id: selectedAssignment.kelas_id,
            mapel_id: selectedAssignment.mapel_id,
        }, {
            preserveScroll: true,
            onError: (errors) => setAssessmentImportError(
                Object.values(errors)[0] ?? 'Rata-rata TP/LM gagal ditarik.',
            ),
            onFinish: () => setIsImportingAssessment(false),
        });
    };

    return (
        <DashboardLayout
            title="Input Nilai"
            subtitle="Masukkan nilai rapor, atau tarik rata-rata nilai TP dan Lingkup Materi."
            roleLabel="Guru"
            navigation={roleNavigationItems('guru', 'nilai', { isWaliKelas, waliKelasName })}
        >
            <Head title="Input Nilai" />

            <div className="flex flex-col gap-5 print:hidden">
                <GuruInputNilaiDeadlineBadge />
                {!selectedAssignment ? (
                    assignments.length > 0 ? (
                        <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                            <div className="mb-5">
                                <h2 className="font-bold text-slate-900">Pembagian tugas mengajar</h2>
                                <p className="mt-1 text-sm text-slate-500">
                                    {tahunAjaranAktif ?? 'Tahun ajaran aktif belum ditetapkan'}
                                </p>
                            </div>
                            <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                                {assignments.map((assignment) => {
                                    const statusStyle = assignment.status_nilai === 'Lengkap'
                                        ? 'bg-emerald-100 text-emerald-800'
                                        : 'bg-amber-100 text-amber-800';

                                    return (
                                        <button
                                            key={`${assignment.kelas_id}-${assignment.mapel_id}`}
                                            type="button"
                                            onClick={() => openAssignment(assignment)}
                                            className="group flex min-h-56 flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-300 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2"
                                        >
                                            <div className="flex w-full items-start justify-between gap-3">
                                                <div className="min-w-0">
                                                    <p className="text-xs font-semibold uppercase tracking-wide text-indigo-600">
                                                        {assignment.kode_mapel}
                                                    </p>
                                                    <h3 className="mt-1 text-lg font-bold text-slate-900">
                                                        {assignment.nama_mapel}
                                                    </h3>
                                                </div>
                                                <span className={`shrink-0 rounded-full px-3 py-1 text-xs font-bold ${statusStyle}`}>
                                                    {assignment.status_nilai}
                                                </span>
                                            </div>
                                            <div className="flex flex-wrap gap-2">
                                                <span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                                                    {assignment.nama_kelas}
                                                </span>
                                                <span className="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-800">
                                                    {assignment.kompetensi_keahlian ?? 'Kompetensi belum ditentukan'}
                                                </span>
                                                {assignment.team_teaching && (
                                                    <span className="rounded-full bg-violet-100 px-3 py-1 text-xs font-semibold text-violet-800">
                                                        Team Teaching
                                                    </span>
                                                )}
                                            </div>
                                            <div className="mt-auto flex w-full items-center justify-between gap-3 text-sm">
                                                <span className="text-slate-600">
                                                    {assignment.jumlah_nilai} dari {assignment.jumlah_siswa} siswa sudah dinilai
                                                </span>
                                                <span className="shrink-0 font-semibold text-indigo-700 transition group-hover:translate-x-1">
                                                    Klik untuk Input Nilai →
                                                </span>
                                            </div>
                                        </button>
                                    );
                                })}
                            </div>
                        </section>
                    ) : (
                        <section className="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center shadow-sm">
                            <h2 className="text-lg font-bold text-slate-900">Belum ada pembagian tugas Rapor Umum</h2>
                            <p className="mx-auto mt-2 max-w-xl text-sm leading-6 text-slate-600">
                                {tahunAjaranAktif
                                    ? 'Tugas kepesantrenan tidak tampil di daftar nilai Rapor Umum. Buka halaman khusus untuk menginput nilai kepesantrenan.'
                                    : 'Tahun ajaran dan semester aktif belum ditetapkan. Periksa jadwal mengajar Anda setelah semester diaktifkan.'}
                            </p>
                            <Link
                                href={route('guru.nilai-pesantren.index')}
                                className="mt-5 inline-flex rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2"
                            >
                                Input Nilai Kepesantrenan
                            </Link>
                            <Link
                                href={route('guru.jadwal.index')}
                                className="ml-3 mt-5 inline-flex rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2"
                            >
                                Buka Jadwal Mengajar
                            </Link>
                        </section>
                    )
                ) : (
                    <div className="flex flex-col gap-4">
                        <section className="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
                            <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                                <button
                                    type="button"
                                    onClick={returnToAssignments}
                                    className="self-start rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                                >
                                    ← Kembali ke Daftar Tugas
                                </button>
                                <div>
                                    <h2 className="font-bold text-slate-900">{selectedAssignment.nama_mapel}</h2>
                                    <p className="mt-1 text-sm text-slate-500">
                                        {selectedAssignment.nama_kelas} · {selectedAssignment.kompetensi_keahlian ?? 'Kompetensi belum ditentukan'}
                                    </p>
                                </div>
                            </div>
                            {sameSubjectAssignments.length > 1 && (
                                <label className="flex flex-col gap-1 text-sm font-semibold text-slate-700 sm:min-w-56">
                                    Pindah kelas untuk mata pelajaran ini
                                    <select
                                        value={selectedAssignment.kelas_id}
                                        onChange={(event) => {
                                            const assignment = sameSubjectAssignments.find(
                                                (item) => String(item.kelas_id) === event.target.value,
                                            );

                                            if (assignment) {
                                                openAssignment(assignment);
                                            }
                                        }}
                                        className="rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        {sameSubjectAssignments.map((assignment) => (
                                            <option key={assignment.kelas_id} value={assignment.kelas_id}>
                                                {assignment.nama_kelas}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                            )}
                        </section>

                        <section className="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-end sm:justify-between sm:p-6">
                            <div className="min-w-0 flex-1">
                                <label htmlFor="ujian-cbt" className="mb-2 block text-sm font-semibold text-slate-700">
                                    Sumber nilai CBT
                                </label>
                                <select
                                    id="ujian-cbt"
                                    value={ujianId}
                                    onChange={(event) => setUjianId(event.target.value)}
                                    disabled={ujians.length === 0}
                                    className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-slate-100"
                                >
                                    <option value="">Pilih ujian</option>
                                    {ujians.map((ujian) => (
                                        <option key={ujian.id} value={ujian.id}>
                                            {ujian.judul_ujian} · {ujian.waktu_mulai}
                                        </option>
                                    ))}
                                </select>
                                <p className="mt-2 text-xs text-slate-500">
                                    Tanpa memilih siswa, sistem hanya mengisi nilai yang masih kosong. Centang siswa untuk memperbarui nilainya dari ujian ini.
                                </p>
                                {importError && <p role="alert" className="mt-2 text-sm text-red-600">{importError}</p>}
                            </div>
                            <button
                                type="button"
                                onClick={importExamResults}
                                disabled={isImporting || !ujianId || ujians.length === 0}
                                aria-busy={isImporting}
                                className="inline-flex items-center justify-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-100 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {isImporting ? (
                                    <>
                                        <LoadingSpinner />
                                        Menarik Nilai...
                                    </>
                                ) : 'Tarik CBT Langsung ke Rapor'}
                            </button>
                        </section>

                        <form onSubmit={saveGrades} className="mx-auto w-full max-w-5xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div className="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                                <div>
                                    <h2 className="font-bold text-slate-900">Daftar nilai siswa</h2>
                                    <p className="mt-1 text-sm text-slate-500">
                                        {siswas.length} siswa · Nilai akhir bilangan bulat 0–100
                                    </p>
                                    <p className="mt-1 text-xs text-slate-500">
                                        Tarik rata-rata TP/LM akan memperbarui nilai rapor siswa yang sudah memiliki nilai TP/LM.
                                    </p>
                                </div>
                                <div className="flex flex-col gap-1">
                                    <div className="flex flex-wrap gap-3">
                                        <Link
                                            href={route('guru.administrasi-kelas.penilaian.index', {
                                                kelas_id: selectedAssignment.kelas_id,
                                                mapel_id: selectedAssignment.mapel_id,
                                            })}
                                            className="inline-flex items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                                        >
                                            Input TP &amp; LM
                                        </Link>
                                        <button
                                            type="button"
                                            onClick={importAssessmentAverages}
                                            disabled={isImportingAssessment || siswas.length === 0}
                                            aria-busy={isImportingAssessment}
                                            className="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 hover:bg-emerald-100 disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            {isImportingAssessment ? <><LoadingSpinner /> Menghitung...</> : 'Tarik Rata-rata TP/LM'}
                                        </button>
                                        <button
                                            type="button"
                                            onClick={printGradeArchive}
                                            disabled={isPrintingArchive || siswas.length === 0}
                                            className="inline-flex items-center justify-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-100 disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            Cetak / Simpan PDF
                                        </button>
                                        <button
                                            type="submit"
                                            disabled={form.processing || siswas.length === 0}
                                            aria-busy={form.processing}
                                            className="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            {form.processing ? (
                                                <>
                                                    <LoadingSpinner />
                                                    Menyimpan...
                                                </>
                                            ) : 'Simpan Nilai'}
                                        </button>
                                    </div>
                                    <p className="text-xs text-slate-500 sm:text-right">Pilih “Simpan sebagai PDF” pada dialog cetak.</p>
                                    {assessmentImportError && (
                                        <p role="alert" className="text-sm text-red-600 sm:text-right">{assessmentImportError}</p>
                                    )}
                                </div>
                            </div>
                            <InputError message={form.errors.nilai} className="px-5 pt-3 sm:px-7" />
                            <div className="border-b border-slate-100 px-5 py-4 sm:px-7">
                                <label htmlFor="capaian-kompetensi" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                    Capaian kompetensi
                                </label>
                                <textarea
                                    id="capaian-kompetensi"
                                    rows="2"
                                    maxLength="5000"
                                    aria-describedby="capaian-kompetensi-hint"
                                    value={form.data.nilai[0]?.capaian_kompetensi ?? ''}
                                    onChange={(event) => updateCompetency(event.target.value)}
                                    className="block w-full max-w-3xl rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                                <p id="capaian-kompetensi-hint" className="mt-1 text-xs text-slate-500">
                                    Capaian ini berlaku untuk seluruh siswa pada mata pelajaran yang dipilih.
                                </p>
                                <InputError message={form.errors['nilai.0.capaian_kompetensi']} className="mt-1" />
                            </div>
                            <div className="w-full overflow-x-auto">
                                <table className="w-full table-fixed divide-y divide-slate-100 text-left">
                                    <colgroup>
                                        <col className="w-12" />
                                        <col />
                                        <col className="w-48 sm:w-64" />
                                    </colgroup>
                                    <thead className="bg-slate-50">
                                        <tr>
                                            <th className="w-12 px-2.5 py-2 text-center text-xs font-semibold uppercase tracking-wide text-slate-500 sm:px-3">
                                                <button
                                                    type="button"
                                                    onClick={() => setSelectedStudentIds(
                                                        selectedStudentIds.length === siswas.length ? [] : siswas.map((siswa) => siswa.id),
                                                    )}
                                                    className="font-semibold"
                                                    aria-label="Pilih semua siswa untuk impor nilai CBT"
                                                >
                                                    Pilih
                                                </button>
                                            </th>
                                            {['Siswa', 'Nilai Akhir'].map((heading) => (
                                                <th key={heading} className="px-2.5 py-2 text-xs font-semibold uppercase tracking-wide text-slate-500 sm:px-4">
                                                    {heading}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {siswas.length > 0 ? siswas.map((siswa, index) => {
                                            const row = form.data.nilai[index];

                                            return (
                                                <tr key={siswa.id}>
                                                    <td className="px-2.5 py-2.5 text-center sm:px-3">
                                                        <input
                                                            type="checkbox"
                                                            checked={selectedStudentIds.includes(siswa.id)}
                                                            onChange={(event) => setSelectedStudentIds((current) => event.target.checked
                                                                ? [...current, siswa.id]
                                                                : current.filter((id) => id !== siswa.id))}
                                                            aria-label={`Pilih ${siswa.nama_lengkap} untuk impor CBT`}
                                                            className="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                                        />
                                                    </td>
                                                    <td className="min-w-0 px-2.5 py-2.5 sm:px-4">
                                                        <div className="flex min-w-0 flex-wrap items-baseline gap-x-2 gap-y-0.5">
                                                            <span className="min-w-0 break-words text-sm font-semibold text-slate-900">{siswa.nama_lengkap}</span>
                                                            <span className="whitespace-nowrap text-xs text-slate-500">{siswa.nisn || '—'}</span>
                                                        </div>
                                                    </td>
                                                    <td className="px-2.5 py-2.5 sm:px-4">
                                                        <div className="flex flex-wrap items-center gap-2 sm:flex-nowrap sm:gap-3">
                                                            <input
                                                                type="number"
                                                                min="0"
                                                                max="100"
                                                                step="1"
                                                                aria-label={`Nilai akhir ${siswa.nama_lengkap}`}
                                                                value={row?.nilai_akhir ?? ''}
                                                                onChange={(event) => updateScore(index, 'nilai_akhir', event.target.value)}
                                                                className="h-9 w-20 shrink-0 rounded-lg border-slate-300 text-center text-sm font-semibold shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                            />
                                                            <span className="whitespace-nowrap rounded-full bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-600 sm:text-xs">
                                                                Rapor: {siswa.nilai_rapor ?? '—'}
                                                            </span>
                                                        </div>
                                                        <InputError message={form.errors[`nilai.${index}.nilai_akhir`]} className="mt-1" />
                                                        {siswa.kontribusi_guru?.length > 0 && (
                                                            <ul className="mt-1 flex flex-col gap-0.5 text-[10px] leading-4 text-slate-500">
                                                                {siswa.kontribusi_guru.map((contribution) => (
                                                                    <li key={`${siswa.id}-${contribution.guru_id}`}>
                                                                        {contribution.nama_guru}: {contribution.nilai_akhir}
                                                                    </li>
                                                                ))}
                                                            </ul>
                                                        )}
                                                    </td>
                                                </tr>
                                            );
                                        }) : (
                                            <tr>
                                                <td colSpan="3" className="px-4 py-8 text-center text-sm text-slate-500">
                                                    Belum ada siswa aktif di kelas ini.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </form>
                    </div>
                )}
            </div>

            {selectedAssignment && (
                <section className="print-document nilai-arsip-document hidden" aria-hidden="true">
                    <header className="nilai-arsip-heading">
                        <h1>NILAI RAPOR SEMESTER</h1>
                        <p>Kelas: {selectedAssignment.nama_kelas}</p>
                        <p>
                            Mata Pelajaran: {selectedAssignment.nama_mapel}
                            {tahunAjaranAktif ? ` · ${tahunAjaranAktif}` : ''}
                        </p>
                    </header>
                    <table className="nilai-arsip-table">
                        <colgroup>
                            <col className="nilai-arsip-number-column" />
                            <col className="nilai-arsip-nisn-column" />
                            <col className="nilai-arsip-name-column" />
                            <col className="nilai-arsip-score-column" />
                            <col />
                        </colgroup>
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>NISN</th>
                                <th>Nama</th>
                                <th>Nilai</th>
                                <th>Deskripsi Capaian Kompetensi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {siswas.map((siswa, index) => {
                                const row = form.data.nilai[index];
                                const score = row?.nilai_akhir;

                                return (
                                    <tr key={siswa.id}>
                                        <td className="nilai-arsip-center">{index + 1}</td>
                                        <td>{siswa.nisn || '—'}</td>
                                        <td>{siswa.nama_lengkap || '—'}</td>
                                        <td className="nilai-arsip-center">{score === '' || score == null ? '—' : score}</td>
                                        <td className="nilai-arsip-description">{row?.capaian_kompetensi?.trim() || '—'}</td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                    <footer className="nilai-arsip-signature">
                        <p>Tanggal: {archiveDate}</p>
                        <p>Guru Mata Pelajaran</p>
                        <p className="nilai-arsip-teacher-name">{namaGuru || '—'}</p>
                    </footer>
                </section>
            )}
        </DashboardLayout>
    );
}
