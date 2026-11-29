import AdminNavigationItems from '@/Components/AdminNavigationItems';
import InputError from '@/Components/InputError';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';

function toggleId(values, id) {
    const selectedIds = new Set(values.map(Number));

    if (selectedIds.has(Number(id))) {
        selectedIds.delete(Number(id));
    } else {
        selectedIds.add(Number(id));
    }

    return [...selectedIds];
}

export default function PenugasanRaporIndex({
    tahunAjaranAktif = null,
    guruOptions = [],
    kelasOptions = [],
    ekstrakurikulers = [],
    bkAssignments = {},
    ekstraAssignments = {},
}) {
    const firstGuruId = guruOptions[0]?.user_id ?? '';
    const [selectedBkGuruId, setSelectedBkGuruId] = useState(String(firstGuruId));
    const [selectedPembinaId, setSelectedPembinaId] = useState(String(firstGuruId));
    const bkForm = useForm({
        user_id: firstGuruId,
        kelas_ids: bkAssignments[firstGuruId] ?? [],
    });
    const ekstraForm = useForm({
        user_id: firstGuruId,
        ekstrakurikuler_ids: ekstraAssignments[firstGuruId] ?? [],
    });

    useEffect(() => {
        bkForm.setData({
            user_id: selectedBkGuruId,
            kelas_ids: bkAssignments[selectedBkGuruId] ?? [],
        });
        bkForm.clearErrors();
    }, [selectedBkGuruId, bkAssignments]);

    useEffect(() => {
        ekstraForm.setData({
            user_id: selectedPembinaId,
            ekstrakurikuler_ids: ekstraAssignments[selectedPembinaId] ?? [],
        });
        ekstraForm.clearErrors();
    }, [selectedPembinaId, ekstraAssignments]);

    const submitBkAssignments = (event) => {
        event.preventDefault();
        bkForm.put(route('admin.penugasan-rapor.guru-bk.update'), {
            preserveScroll: true,
        });
    };

    const submitEkstraAssignments = (event) => {
        event.preventDefault();
        ekstraForm.put(route('admin.penugasan-rapor.pembina-ekstra.update'), {
            preserveScroll: true,
        });
    };

    const selectAllClasses = () => {
        bkForm.setData('kelas_ids', bkForm.data.kelas_ids.length === kelasOptions.length
            ? []
            : kelasOptions.map((kelas) => kelas.id));
    };

    return (
        <DashboardLayout
            title="Penugasan BK & Ekstrakurikuler"
            subtitle="Tetapkan tanggung jawab input rapor untuk Guru BK dan Pembina Ekstrakurikuler."
            roleLabel="Administrator"
            navigation={AdminNavigationItems('penugasan-rapor')}
        >
            <Head title="Penugasan BK & Ekstrakurikuler" />

            <div className="flex flex-col gap-6">
                <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <h2 className="font-bold text-slate-900">Tahun ajaran aktif</h2>
                    <p className="mt-1 text-sm text-slate-600">
                        {tahunAjaranAktif
                            ? `${tahunAjaranAktif.nama_tahun} · ${tahunAjaranAktif.semester}`
                            : 'Tahun ajaran aktif belum ditetapkan.'}
                    </p>
                </section>

                {!tahunAjaranAktif && (
                    <p role="alert" className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        Aktifkan tahun ajaran terlebih dahulu sebelum mengatur penugasan.
                    </p>
                )}

                <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div className="mb-5">
                        <h2 className="font-bold text-slate-900">Penugasan Guru BK</h2>
                        <p className="mt-1 text-sm text-slate-500">
                            Pilih kelas yang dapat dikelola Guru BK. Satu guru dapat menangani seluruh kelas atau berbagi kelas dengan guru lain.
                        </p>
                    </div>
                    <form onSubmit={submitBkAssignments} className="flex flex-col gap-5">
                        <div>
                            <label htmlFor="bk-guru" className="mb-1.5 block text-sm font-semibold text-slate-700">Akun Guru BK</label>
                            <select
                                id="bk-guru"
                                value={selectedBkGuruId}
                                onChange={(event) => setSelectedBkGuruId(event.target.value)}
                                disabled={guruOptions.length === 0 || !tahunAjaranAktif}
                                className="block w-full max-w-xl rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-slate-100"
                            >
                                {guruOptions.map((guru) => (
                                    <option key={guru.user_id} value={String(guru.user_id)}>
                                        {guru.nama_lengkap}{guru.username ? ` · ${guru.username}` : ''}
                                    </option>
                                ))}
                            </select>
                            <InputError message={bkForm.errors.user_id} className="mt-1" />
                        </div>

                        <div>
                            <div className="mb-3 flex flex-wrap items-center justify-between gap-3">
                                <h3 className="text-sm font-semibold text-slate-700">Kelas yang ditangani</h3>
                                <button
                                    type="button"
                                    onClick={selectAllClasses}
                                    disabled={kelasOptions.length === 0 || !tahunAjaranAktif}
                                    className="rounded-lg border border-indigo-200 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50 disabled:opacity-50"
                                >
                                    {bkForm.data.kelas_ids.length === kelasOptions.length && kelasOptions.length > 0
                                        ? 'Batalkan Semua'
                                        : 'Pilih Semua Kelas'}
                                </button>
                            </div>
                            {kelasOptions.length === 0 ? (
                                <p className="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Belum ada kelas pada tahun ajaran aktif.</p>
                            ) : (
                                <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                    {kelasOptions.map((kelas) => (
                                        <label key={kelas.id} className="flex items-center gap-3 rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-700">
                                            <input
                                                type="checkbox"
                                                checked={bkForm.data.kelas_ids.map(Number).includes(Number(kelas.id))}
                                                onChange={() => bkForm.setData('kelas_ids', toggleId(bkForm.data.kelas_ids, kelas.id))}
                                                className="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                            />
                                            <span>{kelas.nama_kelas}</span>
                                        </label>
                                    ))}
                                </div>
                            )}
                            <InputError message={bkForm.errors.kelas_ids} className="mt-2" />
                            {Object.keys(bkForm.errors)
                                .filter((key) => key.startsWith('kelas_ids.'))
                                .map((key) => <InputError key={key} message={bkForm.errors[key]} className="mt-1" />)}
                        </div>

                        <div>
                            <button
                                type="submit"
                                disabled={bkForm.processing || guruOptions.length === 0 || !tahunAjaranAktif}
                                className="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {bkForm.processing ? 'Menyimpan...' : 'Simpan Penugasan Guru BK'}
                            </button>
                        </div>
                    </form>
                </section>

                <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div className="mb-5">
                        <h2 className="font-bold text-slate-900">Penugasan Pembina Ekstrakurikuler</h2>
                        <p className="mt-1 text-sm text-slate-500">
                            Pilih cabang ekstrakurikuler yang menjadi tanggung jawab akun pembina pada tahun ajaran aktif.
                        </p>
                    </div>
                    <form onSubmit={submitEkstraAssignments} className="flex flex-col gap-5">
                        <div>
                            <label htmlFor="pembina-guru" className="mb-1.5 block text-sm font-semibold text-slate-700">Akun Pembina</label>
                            <select
                                id="pembina-guru"
                                value={selectedPembinaId}
                                onChange={(event) => setSelectedPembinaId(event.target.value)}
                                disabled={guruOptions.length === 0 || !tahunAjaranAktif}
                                className="block w-full max-w-xl rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-slate-100"
                            >
                                {guruOptions.map((guru) => (
                                    <option key={guru.user_id} value={String(guru.user_id)}>
                                        {guru.nama_lengkap}{guru.username ? ` · ${guru.username}` : ''}
                                    </option>
                                ))}
                            </select>
                            <InputError message={ekstraForm.errors.user_id} className="mt-1" />
                        </div>

                        {ekstrakurikulers.length === 0 ? (
                            <p className="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Belum ada ekstrakurikuler aktif di data master.</p>
                        ) : (
                            <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                {ekstrakurikulers.map((ekstrakurikuler) => (
                                    <label key={ekstrakurikuler.id} className="flex items-center gap-3 rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-700">
                                        <input
                                            type="checkbox"
                                            checked={ekstraForm.data.ekstrakurikuler_ids.map(Number).includes(Number(ekstrakurikuler.id))}
                                            onChange={() => ekstraForm.setData(
                                                'ekstrakurikuler_ids',
                                                toggleId(ekstraForm.data.ekstrakurikuler_ids, ekstrakurikuler.id),
                                            )}
                                            className="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                        />
                                        <span>{ekstrakurikuler.nama_ekstra}</span>
                                    </label>
                                ))}
                            </div>
                        )}
                        <InputError message={ekstraForm.errors.ekstrakurikuler_ids} />
                        {Object.keys(ekstraForm.errors)
                            .filter((key) => key.startsWith('ekstrakurikuler_ids.'))
                            .map((key) => <InputError key={key} message={ekstraForm.errors[key]} />)}
                        <div>
                            <button
                                type="submit"
                                disabled={ekstraForm.processing || guruOptions.length === 0 || !tahunAjaranAktif}
                                className="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {ekstraForm.processing ? 'Menyimpan...' : 'Simpan Penugasan Pembina'}
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </DashboardLayout>
    );
}
