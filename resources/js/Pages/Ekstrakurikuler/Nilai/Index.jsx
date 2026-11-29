import InputError from '@/Components/InputError';
import DashboardLayout from '@/Layouts/DashboardLayout';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

function InputStatusBadge({ complete }) {
    return (
        <span className={`inline-flex rounded-full px-3 py-1 text-xs font-semibold ${
            complete ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'
        }`}>
            {complete ? 'Sudah Input' : 'Belum Input'}
        </span>
    );
}

export default function NilaiEkstrakurikulerIndex({
    tahunAjaran = null,
    ekstrakurikulers = [],
    kelasOptions = [],
    filters,
    siswas = [],
    members = [],
    studentOptions = [],
    predicates = [],
}) {
    const { errors = {} } = usePage().props;
    const form = useForm({
        ekstrakurikuler_id: filters.ekstrakurikuler_id,
        kelas_id: filters.kelas_id,
        nilai: siswas.map((siswa) => ({
            siswa_id: siswa.id,
            predikat: siswa.predikat,
        })),
    });
    const [search, setSearch] = useState(filters.search);
    const [memberPredicates, setMemberPredicates] = useState({});
    const [candidatePredicates, setCandidatePredicates] = useState({});

    useEffect(() => {
        form.setData({
            ekstrakurikuler_id: filters.ekstrakurikuler_id,
            kelas_id: filters.kelas_id,
            nilai: siswas.map((siswa) => ({
                siswa_id: siswa.id,
                predikat: siswa.predikat,
            })),
        });
        form.clearErrors();
    }, [siswas, filters.ekstrakurikuler_id, filters.kelas_id]);

    useEffect(() => {
        setSearch(filters.search);
        setMemberPredicates(Object.fromEntries(members.map((member) => [member.id, member.predikat])));
        setCandidatePredicates({});
    }, [filters.search, members]);

    const applyFilters = (nextFilters) => {
        router.get(route('ekstrakurikuler.input-nilai.index'), nextFilters, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    };

    const updateClassPredicate = (index, predikat) => {
        form.setData('nilai', form.data.nilai.map((row, rowIndex) =>
            rowIndex === index ? { ...row, predikat } : row,
        ));
    };

    const submitClassValues = (event) => {
        event.preventDefault();
        form.post(route('ekstrakurikuler.input-nilai.kelas.store'), {
            preserveScroll: true,
        });
    };

    const submitSearch = (event) => {
        event.preventDefault();
        applyFilters({
            mode: 'siswa',
            ekstrakurikuler_id: filters.ekstrakurikuler_id,
            search,
        });
    };

    const saveIndividualValue = (siswaId, predikat) => {
        router.post(route('ekstrakurikuler.input-nilai.member.store'), {
            ekstrakurikuler_id: filters.ekstrakurikuler_id,
            siswa_id: siswaId,
            predikat,
        }, {
            preserveScroll: true,
        });
    };

    const removeMember = (siswaId) => {
        router.delete(route('ekstrakurikuler.input-nilai.member.destroy', siswaId), {
            data: { ekstrakurikuler_id: filters.ekstrakurikuler_id },
            preserveScroll: true,
        });
    };

    const selectedEkstra = ekstrakurikulers.find(
        (ekstrakurikuler) => String(ekstrakurikuler.id) === String(filters.ekstrakurikuler_id),
    );

    return (
        <DashboardLayout
            title="Input Nilai Ekstrakurikuler"
            subtitle="Kelola predikat peserta ekstrakurikuler pada rapor umum."
            roleLabel="Pembina Ekstrakurikuler"
            navigation={roleNavigationItems('guru', 'input-nilai-ekstra')}
        >
            <Head title="Input Nilai Ekstrakurikuler" />

            <div className="flex flex-col gap-6">
                <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label htmlFor="ekstra-cabang" className="mb-1.5 block text-sm font-semibold text-slate-700">Cabang Ekstrakurikuler</label>
                            <select
                                id="ekstra-cabang"
                                value={filters.ekstrakurikuler_id}
                                onChange={(event) => applyFilters({
                                    mode: filters.mode,
                                    ekstrakurikuler_id: event.target.value,
                                    kelas_id: filters.kelas_id,
                                    search: filters.search,
                                })}
                                disabled={ekstrakurikulers.length === 0}
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-slate-100"
                            >
                                {ekstrakurikulers.map((ekstrakurikuler) => (
                                    <option key={ekstrakurikuler.id} value={String(ekstrakurikuler.id)}>
                                        {ekstrakurikuler.nama_ekstra}
                                    </option>
                                ))}
                            </select>
                            {!selectedEkstra && (
                                <p className="mt-2 text-sm text-rose-700">Belum ada cabang ekstrakurikuler yang ditugaskan kepada akun ini.</p>
                            )}
                        </div>
                        <div className="flex items-end text-sm text-slate-500">
                            Periode: {tahunAjaran
                                ? `${tahunAjaran.nama_tahun} · ${tahunAjaran.semester}`
                                : 'Tahun ajaran aktif belum ditetapkan'}
                        </div>
                    </div>
                </section>

                <div className="grid grid-cols-2 gap-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-sm" role="tablist" aria-label="Mode input nilai ekstrakurikuler">
                    {[
                        ['kelas', 'Mode Per Kelas'],
                        ['siswa', 'Mode Per Siswa'],
                    ].map(([mode, label]) => (
                        <button
                            key={mode}
                            type="button"
                            role="tab"
                            aria-selected={filters.mode === mode}
                            onClick={() => applyFilters({
                                mode,
                                ekstrakurikuler_id: filters.ekstrakurikuler_id,
                                kelas_id: filters.kelas_id,
                            })}
                            className={`rounded-xl px-3 py-2.5 text-sm font-semibold transition ${
                                filters.mode === mode ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100'
                            }`}
                        >
                            {label}
                        </button>
                    ))}
                </div>

                {filters.mode === 'kelas' ? (
                    <form onSubmit={submitClassValues} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                        <div className="mb-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            <div className="w-full sm:max-w-sm">
                                <label htmlFor="ekstra-kelas" className="mb-1.5 block text-sm font-semibold text-slate-700">Kelas</label>
                                <select
                                    id="ekstra-kelas"
                                    value={filters.kelas_id}
                                    onChange={(event) => applyFilters({
                                        mode: 'kelas',
                                        ekstrakurikuler_id: filters.ekstrakurikuler_id,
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
                            <button
                                type="submit"
                                disabled={form.processing || siswas.length === 0 || !selectedEkstra}
                                className="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {form.processing ? 'Menyimpan...' : 'Simpan Nilai Ekstra'}
                            </button>
                        </div>

                        {siswas.length === 0 ? (
                            <p className="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                                Pilih cabang dan kelas yang ditugaskan untuk menampilkan siswa.
                            </p>
                        ) : (
                            <div className="overflow-x-auto rounded-xl border border-slate-200">
                                <table className="min-w-full divide-y divide-slate-100 text-left">
                                    <thead className="bg-slate-50">
                                        <tr>
                                            {['No.', 'Nama Siswa', 'NISN', 'Predikat', 'Status'].map((heading) => (
                                                <th key={heading} className="whitespace-nowrap px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                                    {heading}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {siswas.map((siswa, index) => {
                                            const row = form.data.nilai[index] ?? {};

                                            return (
                                                <tr key={siswa.id}>
                                                    <td className="px-4 py-3 text-sm text-slate-500">{index + 1}</td>
                                                    <td className="px-4 py-3 text-sm font-semibold text-slate-900">{siswa.nama_lengkap}</td>
                                                    <td className="px-4 py-3 font-mono text-sm text-slate-600">{siswa.nisn || '—'}</td>
                                                    <td className="px-4 py-3">
                                                        <select
                                                            value={row.predikat ?? ''}
                                                            onChange={(event) => updateClassPredicate(index, event.target.value)}
                                                            aria-label={`Predikat ${siswa.nama_lengkap}`}
                                                            className="block min-w-36 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                        >
                                                            <option value="">Pilih predikat</option>
                                                            {predicates.map((predicate) => <option key={predicate} value={predicate}>{predicate}</option>)}
                                                        </select>
                                                        <InputError message={form.errors[`nilai.${index}.predikat`]} className="mt-1" />
                                                    </td>
                                                    <td className="px-4 py-3"><InputStatusBadge complete={siswa.sudah_input} /></td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>
                        )}
                        <InputError message={form.errors.nilai} className="mt-3" />
                    </form>
                ) : (
                    <section className="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                        <div>
                            <h2 className="font-bold text-slate-900">Daftar Anggota {selectedEkstra?.nama_ekstra ?? 'Ekstrakurikuler'}</h2>
                            <p className="mt-1 text-sm text-slate-500">Anggota dapat berasal dari kelas X, XI, dan XII. Perubahan disinkronkan ke slot ekstrakurikuler pada catatan rapor.</p>
                        </div>

                        <form onSubmit={submitSearch} className="flex flex-col gap-2 sm:flex-row">
                            <label htmlFor="cari-anggota-ekstra" className="sr-only">Cari siswa</label>
                            <input
                                id="cari-anggota-ekstra"
                                value={search}
                                onChange={(event) => setSearch(event.target.value)}
                                placeholder="Cari nama atau NISN siswa"
                                className="block min-w-0 flex-1 rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <button
                                type="submit"
                                disabled={!selectedEkstra}
                                className="rounded-xl border border-indigo-200 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-50 disabled:opacity-50"
                            >
                                Cari Siswa
                            </button>
                        </form>
                        <InputError message={errors.predikat ?? errors.siswa_id ?? errors.ekstrakurikuler_id} />

                        {studentOptions.length > 0 && (
                            <div className="overflow-x-auto rounded-xl border border-slate-200">
                                <table className="min-w-full divide-y divide-slate-100 text-left">
                                    <thead className="bg-slate-50">
                                        <tr>
                                            {['Siswa', 'Kelas', 'Predikat', 'Aksi'].map((heading) => (
                                                <th key={heading} className="whitespace-nowrap px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">{heading}</th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {studentOptions.map((siswa) => (
                                            <tr key={siswa.id}>
                                                <td className="px-4 py-3 text-sm font-semibold text-slate-900">
                                                    {siswa.nama_lengkap}
                                                    <span className="ml-2 font-mono text-xs font-normal text-slate-500">{siswa.nisn || '—'}</span>
                                                </td>
                                                <td className="px-4 py-3 text-sm text-slate-600">{siswa.nama_kelas}</td>
                                                <td className="px-4 py-3">
                                                    <select
                                                        value={candidatePredicates[siswa.id] ?? ''}
                                                        onChange={(event) => setCandidatePredicates((current) => ({
                                                            ...current,
                                                            [siswa.id]: event.target.value,
                                                        }))}
                                                        aria-label={`Predikat ${siswa.nama_lengkap}`}
                                                        className="block min-w-36 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                    >
                                                        <option value="">Pilih predikat</option>
                                                        {predicates.map((predicate) => <option key={predicate} value={predicate}>{predicate}</option>)}
                                                    </select>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <button
                                                        type="button"
                                                        disabled={!candidatePredicates[siswa.id] || !selectedEkstra}
                                                        onClick={() => saveIndividualValue(siswa.id, candidatePredicates[siswa.id])}
                                                        className="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                                                    >
                                                        Tambah
                                                    </button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}

                        {members.length === 0 ? (
                            <p className="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                                Belum ada anggota yang tersimpan untuk cabang ini.
                            </p>
                        ) : (
                            <div className="overflow-x-auto rounded-xl border border-slate-200">
                                <table className="min-w-full divide-y divide-slate-100 text-left">
                                    <thead className="bg-slate-50">
                                        <tr>
                                            {['No.', 'Nama Siswa', 'Kelas', 'Predikat', 'Status', 'Aksi'].map((heading) => (
                                                <th key={heading} className="whitespace-nowrap px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">{heading}</th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {members.map((member, index) => (
                                            <tr key={member.id}>
                                                <td className="px-4 py-3 text-sm text-slate-500">{index + 1}</td>
                                                <td className="px-4 py-3 text-sm font-semibold text-slate-900">
                                                    {member.nama_lengkap}
                                                    <span className="ml-2 font-mono text-xs font-normal text-slate-500">{member.nisn || '—'}</span>
                                                </td>
                                                <td className="px-4 py-3 text-sm text-slate-600">{member.nama_kelas}</td>
                                                <td className="px-4 py-3">
                                                    <select
                                                        value={memberPredicates[member.id] ?? ''}
                                                        onChange={(event) => setMemberPredicates((current) => ({
                                                            ...current,
                                                            [member.id]: event.target.value,
                                                        }))}
                                                        aria-label={`Predikat ${member.nama_lengkap}`}
                                                        className="block min-w-36 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                    >
                                                        <option value="">Pilih predikat</option>
                                                        {predicates.map((predicate) => <option key={predicate} value={predicate}>{predicate}</option>)}
                                                    </select>
                                                </td>
                                                <td className="px-4 py-3"><InputStatusBadge complete /></td>
                                                <td className="px-4 py-3">
                                                    <div className="flex flex-wrap gap-2">
                                                        <button
                                                            type="button"
                                                            disabled={!memberPredicates[member.id]}
                                                            onClick={() => saveIndividualValue(member.id, memberPredicates[member.id])}
                                                            className="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
                                                        >
                                                            Simpan
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => removeMember(member.id)}
                                                            className="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50"
                                                        >
                                                            Hapus
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                        <p className="text-xs text-slate-500">Hasil input Pembina tersimpan pada data yang dibaca oleh cetak Rapor Umum.</p>
                    </section>
                )}
            </div>
        </DashboardLayout>
    );
}
