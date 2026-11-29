import roleNavigationItems from '@/Components/RoleNavigationItems';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useEffect } from 'react';

export default function NilaiPesantrenIndex({ assignments = [], selected = {}, tahunAjaranAktif, siswas = [] }) {
    const form = useForm({ kelas_id: selected.kelas_id ?? '', mapel_pesantren_id: selected.mapel_pesantren_id ?? '', nilai: [] });
    const selectedAssignment = assignments.find((item) => String(item.kelas_id) === String(selected.kelas_id)
        && String(item.mapel_pesantren_id) === String(selected.mapel_pesantren_id));

    useEffect(() => {
        form.setData({
            kelas_id: selected.kelas_id ?? '',
            mapel_pesantren_id: selected.mapel_pesantren_id ?? '',
            nilai: siswas.map((student) => ({
                siswa_id: student.id,
                nilai_akhir: student.nilai_akhir ?? '',
            })),
        });
    }, [selected.kelas_id, selected.mapel_pesantren_id, siswas]);

    const selectAssignment = (assignment) => {
        router.get(route('guru.nilai-pesantren.index'), {
            kelas_id: assignment.kelas_id,
            mapel_pesantren_id: assignment.mapel_pesantren_id,
        }, { preserveState: true, preserveScroll: true });
    };

    const submit = (event) => {
        event.preventDefault();
        form.post(route('guru.nilai-pesantren.store'), { preserveScroll: true });
    };

    const updateScore = (index, value) => {
        form.setData('nilai', form.data.nilai.map((row, rowIndex) => (
            rowIndex === index ? { ...row, nilai_akhir: value } : row
        )));
    };

    return (
        <DashboardLayout
            title="Input Nilai Kepesantrenan"
            subtitle="Masukkan satu nilai akhir untuk setiap siswa pada mata pelajaran yang diampu."
            roleLabel="Guru Mapel"
            navigation={roleNavigationItems('guru', 'nilai-pesantren')}
        >
            <Head title="Nilai Kepesantrenan" />

            <div className="flex flex-col gap-6">
                <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 className="text-lg font-bold text-slate-900">Tugas Mengajar Kepesantrenan</h2>
                            <p className="mt-1 text-sm text-slate-500">
                                {tahunAjaranAktif ? `${tahunAjaranAktif.nama_tahun} · Semester ${tahunAjaranAktif.semester}` : 'Tahun ajaran aktif belum ditetapkan.'}
                            </p>
                        </div>
                        <label className="text-sm font-semibold text-slate-700 sm:min-w-72">
                            Kelas dan Mata Pelajaran
                            <select
                                value={selectedAssignment ? `${selectedAssignment.kelas_id}:${selectedAssignment.mapel_pesantren_id}` : ''}
                                onChange={(event) => {
                                    const assignment = assignments.find((item) => `${item.kelas_id}:${item.mapel_pesantren_id}` === event.target.value);
                                    if (assignment) selectAssignment(assignment);
                                }}
                                className="mt-1 block w-full rounded-xl border-slate-300 text-sm"
                            >
                                <option value="">Pilih penugasan</option>
                                {assignments.map((item) => (
                                    <option key={`${item.kelas_id}:${item.mapel_pesantren_id}`} value={`${item.kelas_id}:${item.mapel_pesantren_id}`}>
                                        {item.nama_kelas} · {item.nama_mapel}
                                    </option>
                                ))}
                            </select>
                        </label>
                    </div>
                    {assignments.length === 0 && (
                        <p className="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Belum ada tugas mengajar kepesantrenan untuk akun ini.</p>
                    )}
                </section>

                {selectedAssignment && (
                    <form onSubmit={submit} className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div className="flex flex-col gap-1 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                            <div>
                                <h2 className="font-bold text-slate-900">{selectedAssignment.nama_mapel} · {selectedAssignment.nama_kelas}</h2>
                                <p className="mt-1 text-sm text-slate-500">KKM {selectedAssignment.kkm} · {siswas.length} siswa aktif</p>
                            </div>
                        </div>
                        {siswas.length === 0 ? (
                            <p className="px-5 py-12 text-center text-sm text-slate-500">Tidak ada siswa aktif pada kelas ini.</p>
                        ) : (
                            <>
                                <div className="overflow-x-auto">
                                    <table className="min-w-full divide-y divide-slate-100 text-left text-sm">
                                        <thead className="bg-slate-50 text-xs uppercase text-slate-500">
                                            <tr>
                                                <th className="px-5 py-3 sm:px-7">Nama Siswa</th>
                                                <th className="px-5 py-3">NISN</th>
                                                <th className="px-5 py-3">Nilai Akhir</th>
                                                <th className="px-5 py-3 sm:px-7">Huruf (Terbilang)</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {siswas.map((student, index) => {
                                                const value = form.data.nilai[index]?.nilai_akhir ?? '';
                                                const liveWords = value === '' ? '' : value === '0' || Number(value) === 0
                                                    ? 'Nol'
                                                    : value === '100' || Number(value) === 100
                                                        ? 'Seratus'
                                                        : Number.isInteger(Number(value)) && Number(value) >= 0 && Number(value) <= 100
                                                            ? numberToWords(Number(value))
                                                            : '';

                                                return (
                                                    <tr key={student.id}>
                                                        <td className="px-5 py-4 font-semibold text-slate-800 sm:px-7">{student.nama_lengkap}</td>
                                                        <td className="px-5 py-4 text-slate-600">{student.nisn || '—'}</td>
                                                        <td className="px-5 py-4">
                                                            <input
                                                                type="number"
                                                                min="0"
                                                                max="100"
                                                                step="1"
                                                                required
                                                                value={value}
                                                                onChange={(event) => updateScore(index, event.target.value)}
                                                                className="w-28 rounded-lg border-slate-300 text-sm"
                                                                aria-label={`Nilai akhir ${student.nama_lengkap}`}
                                                            />
                                                            {form.errors[`nilai.${index}.nilai_akhir`] && <span className="mt-1 block text-xs text-rose-600">{form.errors[`nilai.${index}.nilai_akhir`]}</span>}
                                                        </td>
                                                        <td className="px-5 py-4 font-medium text-indigo-700 sm:px-7">{liveWords || '—'}</td>
                                                    </tr>
                                                );
                                            })}
                                        </tbody>
                                    </table>
                                </div>
                                {form.errors.kelas_id && <p className="px-5 pt-4 text-sm text-rose-600">{form.errors.kelas_id}</p>}
                                <div className="flex justify-end border-t border-slate-100 px-5 py-4 sm:px-7">
                                    <button disabled={form.processing} className="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">
                                        {form.processing ? 'Menyimpan...' : 'Simpan Nilai'}
                                    </button>
                                </div>
                            </>
                        )}
                    </form>
                )}
            </div>
        </DashboardLayout>
    );
}

function numberToWords(value) {
    const ones = ['Nol', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan'];
    if (value < 10) return ones[value];
    if (value === 10) return 'Sepuluh';
    if (value === 11) return 'Sebelas';
    if (value < 20) return `${ones[value - 10]} Belas`;
    if (value % 10 === 0) return `${ones[Math.floor(value / 10)]} Puluh`;
    return `${ones[Math.floor(value / 10)]} Puluh ${ones[value % 10]}`;
}
