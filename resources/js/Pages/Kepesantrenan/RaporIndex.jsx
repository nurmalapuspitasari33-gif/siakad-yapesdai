import roleNavigationItems from '@/Components/RoleNavigationItems';
import AdminNavigationItems from '@/Components/AdminNavigationItems';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';

export default function RaporIndex({ kelasOptions = [], selectedKelasId = '', kelas, siswas = [], tahunAjaran, isAdmin }) {
    const indexRoute = isAdmin ? 'admin.rapor-pesantren.index' : 'walikelas.rapor-pesantren.index';
    const classPrintRoute = isAdmin ? 'admin.rapor-pesantren.kelas.cetak' : 'walikelas.rapor-pesantren.kelas.cetak';
    const studentPrintRoute = isAdmin ? 'admin.rapor-pesantren.siswa.cetak' : 'walikelas.rapor-pesantren.siswa.cetak';
    const navigation = isAdmin
        ? AdminNavigationItems('rapor-pesantren')
        : roleNavigationItems('guru', 'rapor-pesantren', { isWaliKelas: true });

    return (
        <DashboardLayout
            title="Rapor Kepesantrenan"
            subtitle="Daftar siswa dan cetak rapor kepesantrenan per siswa atau satu kelas."
            roleLabel={isAdmin ? 'Administrator' : 'Wali Kelas'}
            navigation={navigation}
        >
            <Head title="Rapor Kepesantrenan" />

            <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-end sm:justify-between sm:px-7">
                    <div>
                        <h2 className="font-bold text-slate-900">{kelas?.nama_kelas ?? 'Pilih kelas'}</h2>
                        <p className="mt-1 text-sm text-slate-500">
                            {tahunAjaran ? `${tahunAjaran.nama_tahun} · Semester ${tahunAjaran.semester}` : 'Tahun ajaran aktif belum ditetapkan.'}
                        </p>
                    </div>
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <label className="text-sm font-semibold text-slate-700">
                            Kelas
                            <select
                                value={selectedKelasId}
                                onChange={(event) => router.get(route(indexRoute), { kelas_id: event.target.value }, { preserveState: true, preserveScroll: true, replace: true })}
                                className="mt-1 block w-full min-w-56 rounded-xl border-slate-300 text-sm"
                            >
                                {kelasOptions.map((item) => <option key={item.id} value={item.id}>{item.nama_kelas}</option>)}
                            </select>
                        </label>
                        {kelas && (
                            <a
                                href={route(classPrintRoute, kelas.id)}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                            >
                                Cetak Satu Kelas
                            </a>
                        )}
                    </div>
                </div>

                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-100 text-left">
                        <thead className="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-5 py-3 sm:px-7">No.</th>
                                <th className="px-5 py-3">Nama Siswa</th>
                                <th className="px-5 py-3">NISN</th>
                                <th className="px-5 py-3 sm:px-7">Cetak</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {siswas.length === 0 ? (
                                <tr><td colSpan="4" className="px-5 py-12 text-center text-sm text-slate-500">Belum ada siswa aktif untuk ditampilkan.</td></tr>
                            ) : siswas.map((student, index) => (
                                <tr key={student.id}>
                                    <td className="px-5 py-4 text-sm text-slate-500 sm:px-7">{index + 1}</td>
                                    <td className="px-5 py-4 text-sm font-semibold text-slate-800">{student.nama_lengkap}</td>
                                    <td className="px-5 py-4 text-sm text-slate-600">{student.nisn || '—'}</td>
                                    <td className="px-5 py-4 sm:px-7">
                                        <a
                                            href={route(studentPrintRoute, { kelas: kelas.id, siswa: student.id })}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="rounded-lg px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-50"
                                        >
                                            Cetak Rapor
                                        </a>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>
        </DashboardLayout>
    );
}
