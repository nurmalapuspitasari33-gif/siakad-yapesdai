import InputError from '@/Components/InputError';
import DashboardLayout from '@/Layouts/DashboardLayout';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import { Head, router, useForm } from '@inertiajs/react';
import { useEffect } from 'react';

function InputStatusBadge({ complete }) {
    return (
        <span className={`inline-flex rounded-full px-3 py-1 text-xs font-semibold ${
            complete ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'
        }`}>
            {complete ? 'Sudah Input' : 'Belum Input'}
        </span>
    );
}

export default function RekapAbsensiIndex({
    tahunAjaranOptions = [],
    semesterOptions = [],
    kelasOptions = [],
    filters,
    tahunAjaran = null,
    siswas = [],
}) {
    const form = useForm({
        tahun_ajaran_id: tahunAjaran?.id ?? '',
        kelas_id: filters.kelas_id,
        catatan_absensi: siswas.map((siswa) => ({
            siswa_id: siswa.id,
            sakit: siswa.sakit,
            izin: siswa.izin,
            alpa: siswa.alpa,
        })),
    });

    useEffect(() => {
        form.setData({
            tahun_ajaran_id: tahunAjaran?.id ?? '',
            kelas_id: filters.kelas_id,
            catatan_absensi: siswas.map((siswa) => ({
                siswa_id: siswa.id,
                sakit: siswa.sakit,
                izin: siswa.izin,
                alpa: siswa.alpa,
            })),
        });
        form.clearErrors();
    }, [siswas, filters.kelas_id, tahunAjaran?.id]);

    const applyFilters = (nextFilters) => {
        router.get(route('bk.rekap-absensi.index'), nextFilters, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    };

    const updateAttendance = (index, key, value) => {
        form.setData('catatan_absensi', form.data.catatan_absensi.map((row, rowIndex) =>
            rowIndex === index ? { ...row, [key]: value } : row,
        ));
    };

    const submit = (event) => {
        event.preventDefault();
        form.post(route('bk.rekap-absensi.store'), {
            preserveScroll: true,
        });
    };

    return (
        <DashboardLayout
            title="Rekap Absensi Rapor"
            subtitle="Input ketidakhadiran siswa untuk rapor semester pada kelas yang ditugaskan."
            roleLabel="Guru BK"
            navigation={roleNavigationItems('guru', 'rekap-absensi')}
        >
            <Head title="Rekap Absensi Rapor" />

            <div className="flex flex-col gap-6">
                <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div className="mb-5">
                        <h2 className="font-bold text-slate-900">Filter rekap</h2>
                        <p className="mt-1 text-sm text-slate-500">
                            Pilihan kelas terbatas pada penugasan BK Anda.
                        </p>
                    </div>
                    <div className="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label htmlFor="bk-tahun-ajaran" className="mb-1.5 block text-sm font-semibold text-slate-700">Tahun Ajaran</label>
                            <select
                                id="bk-tahun-ajaran"
                                value={filters.tahun_ajaran}
                                onChange={(event) => applyFilters({
                                    tahun_ajaran: event.target.value,
                                    kelas_id: '',
                                })}
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                {tahunAjaranOptions.map((year) => <option key={year} value={year}>{year}</option>)}
                            </select>
                        </div>
                        <div>
                            <label htmlFor="bk-semester" className="mb-1.5 block text-sm font-semibold text-slate-700">Semester</label>
                            <select
                                id="bk-semester"
                                value={filters.semester}
                                onChange={(event) => applyFilters({
                                    tahun_ajaran: filters.tahun_ajaran,
                                    semester: event.target.value,
                                    kelas_id: '',
                                })}
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                {semesterOptions.map((semester) => (
                                    <option key={semester} value={semester}>{semester === 'ganjil' ? 'Ganjil' : 'Genap'}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label htmlFor="bk-kelas" className="mb-1.5 block text-sm font-semibold text-slate-700">Kelas</label>
                            <select
                                id="bk-kelas"
                                value={filters.kelas_id}
                                onChange={(event) => applyFilters({
                                    tahun_ajaran: filters.tahun_ajaran,
                                    semester: filters.semester,
                                    kelas_id: event.target.value,
                                })}
                                disabled={kelasOptions.length === 0}
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-slate-100"
                            >
                                {kelasOptions.map((kelas) => (
                                    <option key={kelas.id} value={String(kelas.id)}>{kelas.nama_kelas}</option>
                                ))}
                            </select>
                        </div>
                    </div>
                    {tahunAjaran && (
                        <p className="mt-4 text-xs text-slate-500">
                            Periode: {tahunAjaran.nama_tahun} · {tahunAjaran.semester}
                        </p>
                    )}
                </section>

                <form onSubmit={submit} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div className="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 className="font-bold text-slate-900">Daftar Ketidakhadiran Siswa</h2>
                            <p className="mt-1 text-sm text-slate-500">Angka disimpan ke catatan rapor dan digunakan pada cetak Rapor Umum.</p>
                        </div>
                        <button
                            type="submit"
                            disabled={form.processing || siswas.length === 0 || !tahunAjaran}
                            className="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {form.processing ? 'Menyimpan...' : 'Simpan Rekap Absensi'}
                        </button>
                    </div>

                    {siswas.length === 0 ? (
                        <p className="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                            Pilih periode dan kelas yang ditugaskan untuk menampilkan siswa.
                        </p>
                    ) : (
                        <div className="overflow-x-auto rounded-xl border border-slate-200">
                            <table className="min-w-full divide-y divide-slate-100 text-left">
                                <thead className="bg-slate-50">
                                    <tr>
                                        {['No.', 'Nama Siswa', 'NISN', 'Sakit', 'Izin', 'Alpa', 'Status'].map((heading) => (
                                            <th key={heading} className="whitespace-nowrap px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                                {heading}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {siswas.map((siswa, index) => {
                                        const row = form.data.catatan_absensi[index] ?? {};

                                        return (
                                            <tr key={siswa.id}>
                                                <td className="px-4 py-3 text-sm text-slate-500">{index + 1}</td>
                                                <td className="px-4 py-3 text-sm font-semibold text-slate-900">{siswa.nama_lengkap}</td>
                                                <td className="px-4 py-3 font-mono text-sm text-slate-600">{siswa.nisn || '—'}</td>
                                                {['sakit', 'izin', 'alpa'].map((key) => (
                                                    <td key={key} className="px-4 py-3">
                                                        <input
                                                            type="number"
                                                            min="0"
                                                            max="366"
                                                            value={row[key] ?? 0}
                                                            aria-label={`${key} ${siswa.nama_lengkap}`}
                                                            onChange={(event) => updateAttendance(index, key, event.target.value)}
                                                            className="block w-24 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                        />
                                                        <InputError message={form.errors[`catatan_absensi.${index}.${key}`]} className="mt-1" />
                                                    </td>
                                                ))}
                                                <td className="px-4 py-3">
                                                    <InputStatusBadge complete={siswa.sudah_input} />
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    )}
                    <InputError message={form.errors.tahun_ajaran_id ?? form.errors.kelas_id ?? form.errors.catatan_absensi} className="mt-3" />
                </form>
            </div>
        </DashboardLayout>
    );
}
