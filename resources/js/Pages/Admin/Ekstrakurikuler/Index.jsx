import AdminNavigationItems from '@/Components/AdminNavigationItems';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head } from '@inertiajs/react';
import { useState } from 'react';

const numberFormatter = new Intl.NumberFormat('id-ID');

export default function EkstrakurikulerIndex({
    activities = [],
    summary = {},
    tahunAjaranAktif = null,
}) {
    const [search, setSearch] = useState('');
    const query = search.trim().toLocaleLowerCase();
    const filteredActivities = activities.reduce((results, activity) => {
        if (!query || activity.nama_ekstra.toLocaleLowerCase().includes(query)) {
            results.push(activity);
            return results;
        }

        const peserta = activity.peserta.filter((siswa) => [
            siswa.nama_lengkap,
            siswa.nisn,
            siswa.nama_kelas,
        ].some((value) => value?.toLocaleLowerCase().includes(query)));

        if (peserta.length > 0) {
            results.push({
                ...activity,
                peserta,
                jumlah_peserta: peserta.length,
            });
        }

        return results;
    }, []);

    const summaryCards = [
        { label: 'Kegiatan', value: summary.jumlah_kegiatan ?? 0 },
        { label: 'Siswa terdata', value: summary.jumlah_siswa ?? 0 },
        { label: 'Total keikutsertaan', value: summary.total_keikutsertaan ?? 0 },
    ];

    return (
        <DashboardLayout
            title="Rekap Ekstrakurikuler"
            subtitle="Daftar peserta dan predikat kegiatan pada tahun ajaran aktif."
            roleLabel="Administrator"
            navigation={AdminNavigationItems('rekap-ekstrakurikuler')}
        >
            <Head title="Rekap Ekstrakurikuler" />

            <div className="flex flex-col gap-5">
                {!tahunAjaranAktif && (
                    <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        Tahun ajaran aktif belum ditetapkan. Daftar peserta belum tersedia.
                    </div>
                )}

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {summaryCards.map((card) => (
                        <section
                            key={card.label}
                            className="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04)]"
                        >
                            <p className="text-sm font-medium text-slate-500">{card.label}</p>
                            <p className="mt-2 text-2xl font-bold text-slate-900">
                                {numberFormatter.format(card.value)}
                            </p>
                        </section>
                    ))}
                </div>

                <section className="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 className="text-lg font-bold text-slate-900">Peserta per kegiatan</h2>
                            <p className="mt-1 text-sm text-slate-600">
                                {tahunAjaranAktif
                                    ? `${tahunAjaranAktif.nama_tahun} • ${tahunAjaranAktif.semester}`
                                    : 'Tahun ajaran aktif tidak tersedia'}
                            </p>
                        </div>
                        <label className="flex w-full flex-col gap-1 text-sm font-medium text-slate-700 sm:max-w-sm">
                            Cari siswa atau kegiatan
                            <input
                                type="search"
                                value={search}
                                onChange={(event) => setSearch(event.target.value)}
                                placeholder="Nama, NISN, kelas, atau ekstrakurikuler"
                                className="w-full rounded-xl border-slate-300 text-base shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                            />
                        </label>
                    </div>
                </section>

                {filteredActivities.length === 0 ? (
                    <section className="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                        <h2 className="text-base font-semibold text-slate-900">
                            {activities.length === 0
                                ? 'Belum ada kegiatan ekstrakurikuler.'
                                : 'Tidak ada hasil yang cocok.'}
                        </h2>
                        <p className="mt-2 text-sm text-slate-600">
                            {activities.length === 0
                                ? 'Kegiatan aktif akan muncul di sini setelah tersedia.'
                                : 'Coba gunakan kata kunci lain.'}
                        </p>
                    </section>
                ) : (
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {filteredActivities.map((activity) => (
                            <section
                                key={activity.nama_ekstra}
                                className="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]"
                            >
                                <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
                                    <h2 className="font-bold text-slate-900">{activity.nama_ekstra}</h2>
                                    <span className="shrink-0 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-brand-blue">
                                        {numberFormatter.format(activity.jumlah_peserta)} siswa
                                    </span>
                                </div>

                                {activity.peserta.length === 0 ? (
                                    <p className="px-4 py-4 text-sm text-slate-500">
                                        Belum ada peserta yang tercatat untuk kegiatan ini.
                                    </p>
                                ) : (
                                    <div className="w-full overflow-x-auto">
                                        <table className="admin-compact-table min-w-full text-left text-sm">
                                            <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                                <tr>
                                                    <th className="px-3 py-2 font-semibold">No.</th>
                                                    <th className="px-3 py-2 font-semibold">Nama Siswa</th>
                                                    <th className="px-3 py-2 font-semibold">NISN</th>
                                                    <th className="px-3 py-2 font-semibold">Kelas</th>
                                                    <th className="px-3 py-2 font-semibold">Predikat</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-slate-100">
                                                {activity.peserta.map((siswa, index) => (
                                                    <tr key={siswa.id}>
                                                        <td className="px-3 py-2 text-slate-500">{index + 1}</td>
                                                        <td className="px-3 py-2 font-medium text-slate-900">
                                                            {siswa.nama_lengkap}
                                                        </td>
                                                        <td className="px-3 py-2 font-mono text-xs text-slate-600">
                                                            {siswa.nisn ?? '—'}
                                                        </td>
                                                        <td className="px-3 py-2 text-slate-600">
                                                            {siswa.nama_kelas ?? 'Belum ada kelas'}
                                                        </td>
                                                        <td className="px-3 py-2 text-slate-600">
                                                            {siswa.predikat ?? 'Belum dinilai'}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                )}
                            </section>
                        ))}
                    </div>
                )}
            </div>
        </DashboardLayout>
    );
}
