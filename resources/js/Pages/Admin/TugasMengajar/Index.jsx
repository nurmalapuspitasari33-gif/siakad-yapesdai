import AdminNavigationItems from '@/Components/AdminNavigationItems';
import AdminPagination from '@/Components/AdminPagination';
import {
    AdminDeleteModal,
    AdminResourceModal,
} from '@/Components/AdminResourceModal';
import InputError from '@/Components/InputError';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';

export default function TugasMengajarIndex({
    tugasMengajars,
    guruOptions,
    kelasOptions,
    mapelOptions,
    tahunAjaranAktif,
    tahunAjaranOptions = [],
    filters = {},
}) {
    const { flash = {} } = usePage().props;
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editingTugasMengajar, setEditingTugasMengajar] = useState(null);
    const [deletingTugasMengajar, setDeletingTugasMengajar] = useState(null);
    const [isImporting, setIsImporting] = useState(false);
    const [importError, setImportError] = useState('');
    const importInput = useRef(null);
    const form = useForm({
        guru_id: '',
        kelas_id: '',
        mapel_id: '',
        jp_per_minggu: '1',
        tahun_ajaran_id: tahunAjaranAktif?.id ?? '',
        semester: tahunAjaranAktif?.semester ?? '',
    });
    const deleteForm = useForm({});
    const filterForm = useForm({
        tahun_ajaran_id: filters.tahun_ajaran_id ?? '',
        semester: filters.semester ?? '',
    });
    const selectedTerm = tahunAjaranOptions.find(
        (term) => String(term.id) === String(tahunAjaranAktif?.id ?? ''),
    );
    const genapTerm = selectedTerm?.semester === 'ganjil'
        ? tahunAjaranOptions.find((term) => term.nama_tahun === selectedTerm.nama_tahun && term.semester === 'genap')
        : null;
    const [isCopying, setIsCopying] = useState(false);
    const isTermFilterPending = String(filterForm.data.tahun_ajaran_id)
        !== String(selectedTerm?.id ?? '');
    const createBlockers = [
        !tahunAjaranAktif && 'Pilih tahun ajaran dan semester terlebih dahulu.',
        isTermFilterPending && 'Klik Tampilkan setelah mengganti semester.',
        guruOptions.length === 0 && 'Belum ada data guru.',
        kelasOptions.length === 0 && 'Belum ada kelas pada tahun ajaran dan semester ini.',
        mapelOptions.length === 0 && 'Belum ada mata pelajaran Rapor Umum.',
    ].filter(Boolean);
    const canCreate = createBlockers.length === 0;

    const closeForm = () => {
        setIsFormOpen(false);
        setEditingTugasMengajar(null);
        form.reset();
        form.clearErrors();
    };

    const openCreateForm = () => {
        setEditingTugasMengajar(null);
        form.setData({
            guru_id: '',
            kelas_id: '',
            mapel_id: '',
            jp_per_minggu: '1',
            tahun_ajaran_id: tahunAjaranAktif?.id ?? '',
            semester: tahunAjaranAktif?.semester ?? '',
        });
        form.clearErrors();
        setIsFormOpen(true);
    };

    const openEditForm = (tugasMengajar) => {
        setEditingTugasMengajar(tugasMengajar);
        form.setData({
            guru_id: String(tugasMengajar.guru.id),
            kelas_id: String(tugasMengajar.kelas.id),
            mapel_id: String(tugasMengajar.mata_pelajaran.id),
            jp_per_minggu: String(tugasMengajar.jp_per_minggu),
            tahun_ajaran_id: tahunAjaranAktif?.id ?? '',
            semester: tahunAjaranAktif?.semester ?? '',
        });
        form.clearErrors();
        setIsFormOpen(true);
    };

    const submitForm = (event) => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: closeForm,
        };

        if (editingTugasMengajar) {
            form.put(route('admin.tugas-mengajar.update', editingTugasMengajar.id), options);
            return;
        }

        form.post(route('admin.tugas-mengajar.store'), options);
    };

    const submitImportFile = (event) => {
        const file = event.target.files?.[0];
        event.target.value = '';

        if (!file) {
            return;
        }

        setImportError('');
        setIsImporting(true);
        router.post(route('admin.tugas-mengajar.import'), {
            file,
            tahun_ajaran_id: tahunAjaranAktif?.id,
            semester: tahunAjaranAktif?.semester,
        }, {
            forceFormData: true,
            preserveScroll: true,
            onError: (errors) => setImportError(errors.file ?? ''),
            onFinish: () => setIsImporting(false),
        });
    };

    const deleteTugasMengajar = () => {
        if (!deletingTugasMengajar) {
            return;
        }

        deleteForm.delete(route('admin.tugas-mengajar.destroy', deletingTugasMengajar.id), {
            data: {
                tahun_ajaran_id: tahunAjaranAktif?.id,
                semester: tahunAjaranAktif?.semester,
            },
            preserveScroll: true,
            onSuccess: () => setDeletingTugasMengajar(null),
        });
    };

    const applyTermFilter = (event) => {
        event.preventDefault();
        filterForm.get(route('admin.tugas-mengajar.index'), {
            preserveScroll: true,
            preserveState: false,
            replace: true,
        });
    };

    const selectTerm = (termId) => {
        const term = tahunAjaranOptions.find((option) => String(option.id) === termId);
        filterForm.setData({
            tahun_ajaran_id: term?.id ?? '',
            semester: term?.semester ?? '',
        });
    };

    const copyAssignments = () => {
        router.post(route('admin.tugas-mengajar.copy-semester'), {
            tahun_ajaran_ganjil_id: selectedTerm?.id,
            tahun_ajaran_genap_id: genapTerm?.id,
        }, {
            preserveScroll: true,
            onStart: () => setIsCopying(true),
            onFinish: () => setIsCopying(false),
        });
    };

    return (
        <DashboardLayout
            title="Pembagian Tugas Mengajar"
            subtitle="Tetapkan guru, kelas, mata pelajaran, dan target JP mingguan sebelum menyusun jadwal."
            roleLabel="Administrator"
            navigation={AdminNavigationItems('tugas-mengajar')}
        >
            <Head title="Pembagian Tugas Mengajar" />

            <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                    <div>
                        <h2 className="font-bold text-slate-900">Daftar penugasan</h2>
                        <p className="mt-1 text-sm text-slate-500">
                            {tahunAjaranAktif
                                ? `${tahunAjaranAktif.nama_tahun} · ${tahunAjaranAktif.semester} · ${tugasMengajars.total} penugasan`
                                : 'Belum ada tahun ajaran aktif'}
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <input
                            ref={importInput}
                            type="file"
                            accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                            onChange={submitImportFile}
                            className="sr-only"
                            aria-label="Pilih file Excel penugasan mengajar"
                        />
                        <button
                            type="button"
                            onClick={() => importInput.current?.click()}
                            disabled={!tahunAjaranAktif || isImporting || isTermFilterPending}
                            className="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {isImporting ? 'Mengimpor...' : 'Impor Excel'}
                        </button>
                        <a
                            href={route('admin.tugas-mengajar.template')}
                            className="inline-flex items-center justify-center rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-100"
                        >
                            Download Template Excel
                        </a>
                        <button
                            type="button"
                            onClick={openCreateForm}
                            disabled={!canCreate}
                            className="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span className="text-lg leading-none" aria-hidden="true">+</span>
                            Tambah Penugasan
                        </button>
                    </div>
                </div>

                <div className="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4 sm:flex-row sm:items-end sm:justify-between sm:px-7">
                    <form onSubmit={applyTermFilter} className="flex flex-col gap-2 sm:flex-row sm:items-end">
                        <div>
                            <label htmlFor="filter-tugas-term" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                Tahun Ajaran · Semester
                            </label>
                            <select
                                id="filter-tugas-term"
                                value={filterForm.data.tahun_ajaran_id}
                                onChange={(event) => selectTerm(event.target.value)}
                                className="block min-h-11 w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:min-w-64"
                            >
                                {tahunAjaranOptions.map((term) => (
                                    <option key={term.id} value={term.id}>
                                        {term.nama_tahun} · {term.semester === 'ganjil' ? 'Ganjil' : 'Genap'}
                                        {term.is_aktif ? ' (Aktif)' : ''}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <button
                            type="submit"
                            disabled={filterForm.processing || !filterForm.data.tahun_ajaran_id}
                            className="min-h-11 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            Tampilkan
                        </button>
                    </form>
                    {selectedTerm?.semester === 'ganjil' && (
                        <div>
                            <button
                                type="button"
                                onClick={copyAssignments}
                                disabled={!genapTerm || isCopying || isTermFilterPending}
                                className="min-h-11 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-100 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {isCopying ? 'Menyalin...' : 'Salin Penugasan Ganjil ke Genap'}
                            </button>
                            {!genapTerm && (
                                <p className="mt-1 text-xs text-amber-700">Buat record Tahun Ajaran semester Genap terlebih dahulu.</p>
                            )}
                        </div>
                    )}
                </div>

                {selectedTerm?.semester === 'genap' && tugasMengajars.total === 0 && (
                    <div className="border-b border-amber-100 bg-amber-50 px-5 py-4 text-sm leading-6 text-amber-900 sm:px-7">
                        Untuk menyalin pengampu, pilih Semester Ganjil pada tahun ajaran yang sama, klik Tampilkan, lalu pilih Salin Penugasan Ganjil ke Genap. Setelah itu pilih kembali Genap untuk meninjau dan mengedit hasilnya. Penyalinan tidak menimpa data Genap; kelas tujuan harus sudah tersedia.
                    </div>
                )}

                {!canCreate && (
                    <div className="border-b border-slate-100 bg-slate-50 px-5 py-3 text-sm text-slate-600 sm:px-7" role="status">
                        Tombol Tambah Penugasan belum aktif: {createBlockers.join(' ')}
                    </div>
                )}

                {importError && (
                    <p className="border-b border-rose-100 bg-rose-50 px-5 py-3 text-sm text-rose-700 sm:px-7" role="alert">
                        {importError}
                    </p>
                )}

                {flash.importSummary && (
                    <div className="border-b border-slate-100 bg-emerald-50 px-5 py-4 text-sm text-emerald-900 sm:px-7" role="status">
                        <p className="font-semibold">
                            {flash.importSummary.imported} baris berhasil diimpor/diperbarui.
                        </p>
                        {(flash.importSummary.skipped ?? []).length > 0 && (
                            <div className="mt-3">
                                <p className="font-semibold">
                                    {flash.importSummary.skipped.length} baris dilewati:
                                </p>
                                <ul className="mt-2 flex list-inside list-disc flex-col gap-1">
                                    {flash.importSummary.skipped.map((item) => (
                                        <li key={`${item.row}-${item.reason}`}>
                                            Baris {item.row}: {item.reason}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}
                    </div>
                )}

                <div className="border-b border-slate-100 bg-indigo-50/70 px-5 py-4 text-sm leading-6 text-indigo-900 sm:px-7">
                    Masukkan target JP untuk setiap guru, kelas, dan mata pelajaran. Satu JP berdurasi 40 menit; jadwal tidak dapat melebihi target mingguan.
                </div>

                <div className="w-full overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-100 text-left">
                        <thead className="bg-slate-50">
                            <tr>
                                {['Guru', 'Kelas', 'Mata Pelajaran', 'JP Target/Minggu', 'Status', 'Sudah Dijadwalkan', 'Aksi'].map((label) => (
                                    <th
                                        key={label}
                                        className="whitespace-nowrap px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500 first:sm:px-7 last:sm:px-7"
                                    >
                                        {label}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {tugasMengajars.data.length === 0 ? (
                                <tr>
                                    <td colSpan="7" className="px-5 py-12 text-center text-sm text-slate-500">
                                        Belum ada pembagian tugas mengajar untuk semester yang dipilih.
                                    </td>
                                </tr>
                            ) : tugasMengajars.data.map((tugasMengajar) => (
                                <tr key={tugasMengajar.id} className="hover:bg-slate-50/70">
                                    <td className="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-900 sm:px-7">
                                        {tugasMengajar.guru.nama_lengkap}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4 text-sm text-slate-700">
                                        {tugasMengajar.kelas.nama_kelas}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4 text-sm text-slate-700">
                                        {tugasMengajar.mata_pelajaran.nama_mapel}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-800">
                                        {tugasMengajar.jp_per_minggu} JP
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4 text-sm text-slate-700">
                                        {tugasMengajar.status === 'draft' ? 'Draft' : 'Terbit'}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4 text-sm text-slate-700">
                                        {tugasMengajar.jp_terjadwal} / {tugasMengajar.jp_per_minggu} JP
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4 sm:px-7">
                                        <div className="flex justify-end gap-2">
                                            <button
                                                type="button"
                                                onClick={() => openEditForm(tugasMengajar)}
                                                className="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-50"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => setDeletingTugasMengajar(tugasMengajar)}
                                                className="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-50"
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

                <div className="border-t border-slate-100 px-5 py-4 sm:px-7">
                    <AdminPagination links={tugasMengajars.links} />
                </div>
            </section>

            <AdminResourceModal
                show={isFormOpen}
                title={editingTugasMengajar ? 'Edit Penugasan Mengajar' : 'Tambah Penugasan Mengajar'}
                description="Penugasan berlaku untuk tahun ajaran dan semester yang dipilih."
                processing={form.processing}
                submitLabel={editingTugasMengajar ? 'Simpan Perubahan' : 'Tambah Penugasan'}
                onClose={closeForm}
                onSubmit={submitForm}
                maxWidth="2xl"
            >
                <div className="rounded-xl bg-indigo-50 px-4 py-3 text-sm font-medium text-indigo-800">
                    Tahun ajaran dan semester:{' '}
                    {tahunAjaranAktif
                        ? `${tahunAjaranAktif.nama_tahun} · ${tahunAjaranAktif.semester}`
                        : 'belum ditetapkan'}
                </div>

                <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label htmlFor="tugas-mengajar-guru" className="mb-2 block text-sm font-semibold text-slate-700">
                            Guru
                        </label>
                        <select
                            id="tugas-mengajar-guru"
                            value={form.data.guru_id}
                            onChange={(event) => form.setData('guru_id', event.target.value)}
                            className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Pilih guru</option>
                            {guruOptions.map((guru) => (
                                <option key={guru.id} value={guru.id}>{guru.nama_lengkap}</option>
                            ))}
                        </select>
                        <InputError message={form.errors.guru_id} className="mt-2" />
                    </div>
                    <div>
                        <label htmlFor="tugas-mengajar-kelas" className="mb-2 block text-sm font-semibold text-slate-700">
                            Kelas
                        </label>
                        <select
                            id="tugas-mengajar-kelas"
                            value={form.data.kelas_id}
                            onChange={(event) => form.setData('kelas_id', event.target.value)}
                            className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Pilih kelas</option>
                            {kelasOptions.map((kelas) => (
                                <option key={kelas.id} value={kelas.id}>{kelas.nama_kelas}</option>
                            ))}
                        </select>
                        <InputError message={form.errors.kelas_id} className="mt-2" />
                    </div>
                    <div>
                        <label htmlFor="tugas-mengajar-mapel" className="mb-2 block text-sm font-semibold text-slate-700">
                            Mata Pelajaran
                        </label>
                        <select
                            id="tugas-mengajar-mapel"
                            value={form.data.mapel_id}
                            onChange={(event) => form.setData('mapel_id', event.target.value)}
                            className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Pilih mata pelajaran</option>
                            {mapelOptions.map((mapel) => (
                                <option key={mapel.id} value={mapel.id}>
                                    {mapel.kode_mapel} · {mapel.nama_mapel}
                                </option>
                            ))}
                        </select>
                        <InputError message={form.errors.mapel_id} className="mt-2" />
                    </div>
                    <div>
                        <label htmlFor="tugas-mengajar-jp" className="mb-2 block text-sm font-semibold text-slate-700">
                            Target JP per Minggu
                        </label>
                        <input
                            id="tugas-mengajar-jp"
                            type="number"
                            min="1"
                            max="255"
                            step="1"
                            value={form.data.jp_per_minggu}
                            onChange={(event) => form.setData('jp_per_minggu', event.target.value)}
                            className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <p className="mt-1 text-xs text-slate-500">Jumlah ini fleksibel; jadwal akan mengurangi sisa target.</p>
                        <InputError message={form.errors.jp_per_minggu} className="mt-2" />
                    </div>
                </div>
            </AdminResourceModal>

            <AdminDeleteModal
                show={Boolean(deletingTugasMengajar)}
                title="Hapus penugasan mengajar?"
                description="Penugasan yang sudah digunakan oleh jadwal tidak dapat dihapus."
                processing={deleteForm.processing}
                onClose={() => setDeletingTugasMengajar(null)}
                onConfirm={deleteTugasMengajar}
            />
        </DashboardLayout>
    );
}
