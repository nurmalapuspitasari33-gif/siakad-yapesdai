import InputError from '@/Components/InputError';
import LoadingSpinner from '@/Components/LoadingSpinner';
import DashboardLayout from '@/Layouts/DashboardLayout';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const scoreColumns = [
    'tp1', 'tp2', 'tp3', 'tp4', 'tp5',
    'lm1_tes', 'lm1_nontes',
    'lm2_tes', 'lm2_nontes',
    'lm3_tes', 'lm3_nontes',
    'lm4_tes', 'lm4_nontes',
    'lm5_tes', 'lm5_nontes',
    'tengah_semester', 'akhir_semester',
];

function initialScoreRows(siswas, nilai) {
    const scoresByStudentId = new Map(nilai.map((row) => [String(row.siswa_id), row]));

    return siswas.map((siswa) => {
        const savedScore = scoresByStudentId.get(String(siswa.id));

        return {
            siswa_id: siswa.id,
            ...Object.fromEntries(scoreColumns.map((column) => [
                column,
                savedScore?.[column] == null ? '' : String(savedScore[column]),
            ])),
            deskripsi_capaian: savedScore?.deskripsi_capaian ?? '',
        };
    });
}

function ScoreInput({ value, label, onChange }) {
    return (
        <input
            type="number"
            min="0"
            max="100"
            step="1"
            value={value ?? ''}
            onChange={(event) => onChange(event.target.value)}
            aria-label={label}
            className="h-9 w-16 rounded-lg border-slate-300 px-1 text-center text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        />
    );
}

export default function PenilaianAdministrasiIndex({
    tahunAjaranAktif = null,
    assignments = [],
    selectedAssignment = null,
    tujuanPembelajaran = [],
    lingkupMateri = [],
    siswas = [],
    nilai = [],
    ujians = [],
    isWaliKelas = false,
    waliKelasName = '',
}) {
    const [ujianId, setUjianId] = useState('');
    const [lingkupMateriUjian, setLingkupMateriUjian] = useState('1');
    const [isImporting, setIsImporting] = useState(false);
    const [importError, setImportError] = useState('');
    const [importMessage, setImportMessage] = useState('');
    const form = useForm({
        tahun_ajaran_id: tahunAjaranAktif?.id ?? '',
        semester: tahunAjaranAktif?.semester ?? '',
        kelas_id: selectedAssignment?.kelas_id ?? '',
        mapel_id: selectedAssignment?.mapel_id ?? '',
        tujuan_pembelajaran: Array.from({ length: 5 }, (_, index) => tujuanPembelajaran[index] ?? ''),
        lingkup_materi: Array.from({ length: 5 }, (_, index) => lingkupMateri[index] ?? ''),
        nilai: initialScoreRows(siswas, nilai),
    });

    useEffect(() => {
        form.setData({
            tahun_ajaran_id: tahunAjaranAktif?.id ?? '',
            semester: tahunAjaranAktif?.semester ?? '',
            kelas_id: selectedAssignment?.kelas_id ?? '',
            mapel_id: selectedAssignment?.mapel_id ?? '',
            tujuan_pembelajaran: Array.from({ length: 5 }, (_, index) => tujuanPembelajaran[index] ?? ''),
            lingkup_materi: Array.from({ length: 5 }, (_, index) => lingkupMateri[index] ?? ''),
            nilai: initialScoreRows(siswas, nilai),
        });
        setUjianId(ujians[0]?.id ? String(ujians[0].id) : '');
        setImportError('');
        setImportMessage('');
    }, [tahunAjaranAktif, selectedAssignment, tujuanPembelajaran, lingkupMateri, siswas, nilai, ujians]);

    const openAssignment = (assignment) => {
        router.get(route('guru.administrasi-kelas.penilaian.index'), {
            kelas_id: assignment.kelas_id,
            mapel_id: assignment.mapel_id,
        }, {
            preserveScroll: true,
        });
    };

    const updateDescription = (field, index, value) => {
        form.setData(field, form.data[field].map((current, currentIndex) => (
            currentIndex === index ? value : current
        )));
    };

    const updateScore = (index, column, value) => {
        form.setData('nilai', form.data.nilai.map((row, rowIndex) => (
            rowIndex === index ? { ...row, [column]: value } : row
        )));
    };

    const saveAssessment = (event) => {
        event.preventDefault();
        form.post(route('guru.administrasi-kelas.penilaian.store'), {
            preserveScroll: true,
        });
    };

    const importExamResults = async () => {
        setImportError('');
        setImportMessage('');
        setIsImporting(true);

        try {
            const response = await fetch(route('guru.administrasi-kelas.penilaian.import-ujian'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                },
                body: JSON.stringify({
                    kelas_id: selectedAssignment.kelas_id,
                    mapel_id: selectedAssignment.mapel_id,
                    ujian_id: ujianId,
                    lingkup_materi: Number(lingkupMateriUjian),
                }),
            });
            const result = await response.json();

            if (!response.ok) {
                const validationMessage = Object.values(result.errors ?? {}).flat()[0];
                throw new Error(validationMessage ?? result.message ?? 'Nilai ujian gagal ditarik.');
            }

            const importedScores = new Map(result.scores.map((score) => [
                String(score.siswa_id),
                String(score.nilai),
            ]));
            const testColumn = `lm${result.lingkup_materi}_tes`;

            form.setData('nilai', form.data.nilai.map((row) => (
                importedScores.has(String(row.siswa_id))
                    ? { ...row, [testColumn]: importedScores.get(String(row.siswa_id)) }
                    : row
            )));
            setImportMessage(result.message);
        } catch (error) {
            setImportError(error.message ?? 'Nilai ujian gagal ditarik.');
        } finally {
            setIsImporting(false);
        }
    };

    const navigation = roleNavigationItems('guru', 'administrasi-kelas', {
        isWaliKelas,
        waliKelasName,
    });

    return (
        <DashboardLayout
            title="Input Penilaian TP & Lingkup Materi"
            subtitle="Isi tujuan pembelajaran, lingkup materi, serta nilai siswa untuk semester aktif."
            roleLabel="Guru"
            navigation={navigation}
        >
            <Head title="Input Penilaian TP & Lingkup Materi" />

            <div className="flex flex-col gap-5">
                <section className="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-end sm:justify-between">
                    <div className="flex flex-col gap-1">
                        <h2 className="text-lg font-bold text-slate-900">
                            {selectedAssignment
                                ? `${selectedAssignment.nama_kelas} · ${selectedAssignment.nama_mapel}`
                                : 'Tugas mengajar belum tersedia'}
                        </h2>
                        <p className="text-sm text-slate-600">
                            Tahun ajaran: {tahunAjaranAktif?.nama_tahun ?? '—'} · Semester: {tahunAjaranAktif?.semester ?? '—'}
                        </p>
                    </div>
                    {assignments.length > 1 && (
                        <label className="flex flex-col gap-1 text-sm font-semibold text-slate-700 sm:min-w-72">
                            Pilih kelas dan mata pelajaran
                            <select
                                value={selectedAssignment
                                    ? `${selectedAssignment.kelas_id}:${selectedAssignment.mapel_id}`
                                    : ''}
                                onChange={(event) => {
                                    const assignment = assignments.find(
                                        (item) => `${item.kelas_id}:${item.mapel_id}` === event.target.value,
                                    );

                                    if (assignment) {
                                        openAssignment(assignment);
                                    }
                                }}
                                className="rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                {assignments.map((assignment) => (
                                    <option
                                        key={`${assignment.kelas_id}:${assignment.mapel_id}`}
                                        value={`${assignment.kelas_id}:${assignment.mapel_id}`}
                                    >
                                        {assignment.nama_kelas} · {assignment.nama_mapel}
                                    </option>
                                ))}
                            </select>
                        </label>
                    )}
                </section>

                {!selectedAssignment ? (
                    <section className="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
                        <p className="font-semibold text-slate-800">Jadwal mengajar aktif belum tersedia untuk akun ini.</p>
                        <p className="mt-2 text-sm text-slate-600">Periksa penugasan kelas dan mata pelajaran pada semester aktif.</p>
                    </section>
                ) : (
                    <form onSubmit={saveAssessment} className="flex flex-col gap-5">
                        <section className="grid grid-cols-1 gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:grid-cols-2">
                            <div>
                                <h2 className="mb-3 font-bold text-slate-900">Tujuan Pembelajaran (TP)</h2>
                                <div className="flex flex-col gap-2">
                                    {form.data.tujuan_pembelajaran.map((description, index) => (
                                        <label key={`tp-${index}`} className="grid grid-cols-[52px_1fr] items-start gap-2 text-sm">
                                            <span className="pt-2 font-semibold text-slate-600">TP{index + 1}</span>
                                            <div>
                                                <textarea
                                                    rows="2"
                                                    maxLength="1000"
                                                    value={description}
                                                    onChange={(event) => updateDescription('tujuan_pembelajaran', index, event.target.value)}
                                                    aria-label={`Tujuan Pembelajaran ${index + 1}`}
                                                    className="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                />
                                                <InputError message={form.errors[`tujuan_pembelajaran.${index}`]} />
                                            </div>
                                        </label>
                                    ))}
                                </div>
                            </div>
                            <div>
                                <h2 className="mb-3 font-bold text-slate-900">Lingkup Materi (LM)</h2>
                                <div className="flex flex-col gap-2">
                                    {form.data.lingkup_materi.map((description, index) => (
                                        <label key={`lm-${index}`} className="grid grid-cols-[52px_1fr] items-start gap-2 text-sm">
                                            <span className="pt-2 font-semibold text-slate-600">LM{index + 1}</span>
                                            <div>
                                                <textarea
                                                    rows="2"
                                                    maxLength="1000"
                                                    value={description}
                                                    onChange={(event) => updateDescription('lingkup_materi', index, event.target.value)}
                                                    aria-label={`Lingkup Materi ${index + 1}`}
                                                    className="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                />
                                                <InputError message={form.errors[`lingkup_materi.${index}`]} />
                                            </div>
                                        </label>
                                    ))}
                                </div>
                            </div>
                        </section>

                        <section className="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:flex-row lg:items-end lg:justify-between">
                            <div className="grid flex-1 grid-cols-1 gap-3 sm:grid-cols-2">
                                <label className="flex flex-col gap-1 text-sm font-semibold text-slate-700">
                                    Sumber ujian online
                                    <select
                                        value={ujianId}
                                        onChange={(event) => setUjianId(event.target.value)}
                                        disabled={ujians.length === 0}
                                        className="rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-slate-100"
                                    >
                                        <option value="">Pilih ujian</option>
                                        {ujians.map((ujian) => (
                                            <option key={ujian.id} value={ujian.id}>
                                                {ujian.judul_ujian} · {ujian.waktu_mulai}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                                <label className="flex flex-col gap-1 text-sm font-semibold text-slate-700">
                                    Masukkan ke LM Tes
                                    <select
                                        value={lingkupMateriUjian}
                                        onChange={(event) => setLingkupMateriUjian(event.target.value)}
                                        className="rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        {[1, 2, 3, 4, 5].map((number) => (
                                            <option key={number} value={number}>LM{number} · Tes</option>
                                        ))}
                                    </select>
                                </label>
                                <p className="text-xs leading-5 text-slate-500 sm:col-span-2">
                                    Hanya hasil ujian yang sudah selesai yang ditarik. Nilai ini akan masuk satu kali ke rata-rata TP/LM.
                                </p>
                                {importError && <p role="alert" className="text-sm text-red-600 sm:col-span-2">{importError}</p>}
                                {importMessage && <p role="status" className="text-sm text-emerald-700 sm:col-span-2">{importMessage}</p>}
                            </div>
                            <button
                                type="button"
                                onClick={importExamResults}
                                disabled={isImporting || !ujianId || ujians.length === 0}
                                aria-busy={isImporting}
                                className="inline-flex items-center justify-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-100 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {isImporting ? <><LoadingSpinner /> Menarik nilai...</> : 'Tarik Nilai Ujian ke LM Tes'}
                            </button>
                        </section>

                        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div className="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h2 className="font-bold text-slate-900">Nilai Siswa</h2>
                                    <p className="mt-1 text-sm text-slate-500">
                                        Nilai TP/LM kosong tidak ikut rata-rata; nilai 0 tetap dihitung. UTS dan Akhir Semester tidak masuk rata-rata TP/LM.
                                    </p>
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    <Link
                                        href={route('guru.nilai.index', {
                                            kelas_id: selectedAssignment.kelas_id,
                                            mapel_id: selectedAssignment.mapel_id,
                                        })}
                                        className="inline-flex items-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                                    >
                                        Buka Input Nilai Rapor
                                    </Link>
                                    <button
                                        type="submit"
                                        disabled={form.processing}
                                        className="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        {form.processing ? <><LoadingSpinner /> Menyimpan...</> : 'Simpan Nilai TP & LM'}
                                    </button>
                                </div>
                            </div>
                            <div className="overflow-x-auto">
                                <table className="min-w-[1530px] border-collapse text-center">
                                    <thead className="bg-slate-50">
                                        <tr className="text-xs font-semibold uppercase tracking-wide text-slate-600">
                                            <th rowSpan="3" className="border border-slate-200 px-3 py-2">No.</th>
                                            <th rowSpan="3" className="min-w-60 border border-slate-200 px-3 py-2 text-left">Nama Siswa</th>
                                            <th colSpan="5" className="border border-slate-200 px-3 py-2">TP</th>
                                            <th colSpan="10" className="border border-slate-200 px-3 py-2">Lingkup Materi</th>
                                            <th rowSpan="3" className="border border-slate-200 px-3 py-2">Tengah Semester</th>
                                            <th rowSpan="3" className="border border-slate-200 px-3 py-2">Akhir Semester</th>
                                        </tr>
                                        <tr className="text-xs font-semibold text-slate-600">
                                            {[1, 2, 3, 4, 5].map((number) => (
                                                <th rowSpan="2" key={`tp-${number}`} className="border border-slate-200 px-2 py-2">TP{number}</th>
                                            ))}
                                            {[1, 2, 3, 4, 5].map((number) => (
                                                <th colSpan="2" key={`lm-${number}`} className="border border-slate-200 px-2 py-2">LM{number}</th>
                                            ))}
                                        </tr>
                                        <tr className="text-xs font-medium text-slate-500">
                                            {[1, 2, 3, 4, 5].map((number) => (
                                                <th key={`tes-${number}`} className="border border-slate-200 px-2 py-2">Tes</th>
                                            )).flatMap((testHeader, index) => [
                                                testHeader,
                                                <th key={`nontes-${index + 1}`} className="border border-slate-200 px-2 py-2">Non-tes</th>,
                                            ])}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {siswas.length > 0 ? siswas.map((siswa, index) => {
                                            const row = form.data.nilai[index];

                                            return (
                                                <tr key={siswa.id} className="border-t border-slate-100">
                                                    <td className="border border-slate-200 px-3 py-2 text-sm">{index + 1}</td>
                                                    <td className="border border-slate-200 px-3 py-2 text-left">
                                                        <div className="font-semibold text-slate-900">{siswa.nama_lengkap}</div>
                                                        <div className="text-xs text-slate-500">{siswa.nisn || siswa.nis || '—'}</div>
                                                    </td>
                                                    {[1, 2, 3, 4, 5].map((number) => {
                                                        const column = `tp${number}`;

                                                        return (
                                                            <td key={column} className="border border-slate-200 px-1 py-2">
                                                                <ScoreInput
                                                                    value={row?.[column]}
                                                                    label={`${column.toUpperCase()} ${siswa.nama_lengkap}`}
                                                                    onChange={(value) => updateScore(index, column, value)}
                                                                />
                                                                <InputError message={form.errors[`nilai.${index}.${column}`]} />
                                                            </td>
                                                        );
                                                    })}
                                                    {[1, 2, 3, 4, 5].map((number) => (
                                                        ['tes', 'nontes'].map((type) => {
                                                            const column = `lm${number}_${type}`;

                                                            return (
                                                                <td key={column} className="border border-slate-200 px-1 py-2">
                                                                    <ScoreInput
                                                                        value={row?.[column]}
                                                                        label={`LM${number} ${type} ${siswa.nama_lengkap}`}
                                                                        onChange={(value) => updateScore(index, column, value)}
                                                                    />
                                                                    <InputError message={form.errors[`nilai.${index}.${column}`]} />
                                                                </td>
                                                            );
                                                        })
                                                    ))}
                                                    {['tengah_semester', 'akhir_semester'].map((column) => (
                                                        <td key={column} className="border border-slate-200 px-1 py-2">
                                                            <ScoreInput
                                                                value={row?.[column]}
                                                                label={`${column.replace('_', ' ')} ${siswa.nama_lengkap}`}
                                                                onChange={(value) => updateScore(index, column, value)}
                                                            />
                                                            <InputError message={form.errors[`nilai.${index}.${column}`]} />
                                                        </td>
                                                    ))}
                                                </tr>
                                            );
                                        }) : (
                                            <tr>
                                                <td colSpan="19" className="border border-slate-200 px-4 py-8 text-sm text-slate-500">
                                                    Belum ada siswa aktif pada kelas ini.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                            <div className="px-5 py-3">
                                <InputError message={form.errors.nilai} />
                            </div>
                        </section>
                    </form>
                )}
            </div>
        </DashboardLayout>
    );
}
