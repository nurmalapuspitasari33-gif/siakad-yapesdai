import AdminNavigationItems from '@/Components/AdminNavigationItems';
import AdminPagination from '@/Components/AdminPagination';
import {
    AdminDeleteModal,
    AdminResourceModal,
} from '@/Components/AdminResourceModal';
import InputError from '@/Components/InputError';
import DashboardLayout from '@/Layouts/DashboardLayout';
import Modal from '@/Components/Modal';
import SecondaryButton from '@/Components/SecondaryButton';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';

export default function TugasMengajarIndex({
    tugasMengajars,
    hasPublishedAssignments = false,
    guruOptions,
    nonScheduledAssignments = [],
    kelasOptions,
    mapelOptions,
    pesantrenMapels = [],
    pesantrenTeacherOptions = [],
    tahunAjaranAktif,
    tahunAjaranOptions = [],
    filters = {},
}) {
    const { flash = {} } = usePage().props;
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [activeAssignmentType, setActiveAssignmentType] = useState('umum');
    const [editingTugasMengajar, setEditingTugasMengajar] = useState(null);
    const [editingPesantrenAssignment, setEditingPesantrenAssignment] = useState(null);
    const [deletingAssignment, setDeletingAssignment] = useState(null);
    const [isDeleteAllOpen, setIsDeleteAllOpen] = useState(false);
    const [editingNonScheduled, setEditingNonScheduled] = useState(null);
    const [isNonScheduledOpen, setIsNonScheduledOpen] = useState(false);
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
    const deleteAllForm = useForm({
        tahun_ajaran_id: '',
        semester: '',
        confirmation: '',
    });
    const filterForm = useForm({
        tahun_ajaran_id: filters.tahun_ajaran_id ?? '',
        semester: filters.semester ?? '',
    });
    const pesantrenAssignmentForm = useForm({
        user_id: '',
        kelas_id: '',
        mapel_pesantren_id: '',
        jp_per_minggu: '1',
    });
    const nonScheduledForm = useForm({
        teacher_id: '',
        label: '',
        jp: '1',
        sort_order: '0',
        tahun_ajaran_id: tahunAjaranAktif?.id ?? '',
        semester: tahunAjaranAktif?.semester ?? '',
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
    const hasPesantrenSubjects = pesantrenMapels.some(
        (mapel) => mapel.is_active && mapel.tingkat.length > 0,
    );
    const canCreateGeneral = guruOptions.length > 0 && mapelOptions.length > 0;
    const canCreatePesantren = pesantrenTeacherOptions.length > 0 && hasPesantrenSubjects;
    const createBlockers = [
        !tahunAjaranAktif && 'Pilih tahun ajaran dan semester terlebih dahulu.',
        isTermFilterPending && 'Klik Tampilkan setelah mengganti semester.',
        kelasOptions.length === 0 && 'Belum ada kelas pada tahun ajaran dan semester ini.',
        !canCreateGeneral && !canCreatePesantren && 'Belum ada data guru atau mata pelajaran yang dapat ditugaskan.',
    ].filter(Boolean);
    const canCreate = createBlockers.length === 0;

    const closeForm = () => {
        setIsFormOpen(false);
        setEditingTugasMengajar(null);
        setEditingPesantrenAssignment(null);
        form.reset();
        form.clearErrors();
        pesantrenAssignmentForm.reset();
        pesantrenAssignmentForm.clearErrors();
    };

    const openCreateForm = () => {
        setEditingTugasMengajar(null);
        setEditingPesantrenAssignment(null);
        setActiveAssignmentType(canCreateGeneral ? 'umum' : 'kepesantrenan');
        form.setData({
            guru_id: '',
            kelas_id: '',
            mapel_id: '',
            jp_per_minggu: '1',
            tahun_ajaran_id: tahunAjaranAktif?.id ?? '',
            semester: tahunAjaranAktif?.semester ?? '',
        });
        pesantrenAssignmentForm.setData({
            user_id: '',
            kelas_id: '',
            mapel_pesantren_id: '',
            jp_per_minggu: '1',
        });
        form.clearErrors();
        pesantrenAssignmentForm.clearErrors();
        setIsFormOpen(true);
    };

    const openEditForm = (tugasMengajar) => {
        if (tugasMengajar.type === 'kepesantrenan') {
            openPesantrenAssignmentForm(tugasMengajar);
            return;
        }

        setEditingTugasMengajar(tugasMengajar);
        setEditingPesantrenAssignment(null);
        setActiveAssignmentType('umum');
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
        if (activeAssignmentType === 'kepesantrenan') {
            submitPesantrenAssignment(event);
            return;
        }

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
        if (!deletingAssignment) {
            return;
        }

        const target = deletingAssignment.type === 'kepesantrenan'
            ? route('admin.kepesantrenan.penugasan.destroy', deletingAssignment.id)
            : route('admin.tugas-mengajar.destroy', deletingAssignment.id);

        deleteForm.delete(target, {
            data: {
                tahun_ajaran_id: tahunAjaranAktif?.id,
                semester: tahunAjaranAktif?.semester,
            },
            preserveScroll: true,
            onSuccess: () => setDeletingAssignment(null),
        });
    };

    const openDeleteAllModal = () => {
        deleteAllForm.setData({
            tahun_ajaran_id: tahunAjaranAktif?.id ?? '',
            semester: tahunAjaranAktif?.semester ?? '',
            confirmation: '',
        });
        deleteAllForm.clearErrors();
        setIsDeleteAllOpen(true);
    };

    const closeDeleteAllModal = () => {
        if (deleteAllForm.processing) {
            return;
        }

        setIsDeleteAllOpen(false);
        deleteAllForm.reset();
        deleteAllForm.clearErrors();
    };

    const closeNonScheduledForm = () => {
        setIsNonScheduledOpen(false);
        setEditingNonScheduled(null);
        nonScheduledForm.reset();
        nonScheduledForm.clearErrors();
    };

    const openNewNonScheduled = () => {
        setEditingNonScheduled(null);
        nonScheduledForm.setData({
            teacher_id: '',
            label: '',
            jp: '1',
            sort_order: String(nonScheduledAssignments.length),
            tahun_ajaran_id: tahunAjaranAktif?.id ?? '',
            semester: tahunAjaranAktif?.semester ?? '',
        });
        nonScheduledForm.clearErrors();
        setIsNonScheduledOpen(true);
    };

    const openEditNonScheduled = (assignment) => {
        setEditingNonScheduled(assignment);
        nonScheduledForm.setData({
            teacher_id: String(assignment.teacher.id),
            label: assignment.label,
            jp: String(assignment.jp),
            sort_order: String(assignment.sort_order),
            tahun_ajaran_id: tahunAjaranAktif?.id ?? '',
            semester: tahunAjaranAktif?.semester ?? '',
        });
        nonScheduledForm.clearErrors();
        setIsNonScheduledOpen(true);
    };

    const submitNonScheduled = (event) => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: closeNonScheduledForm,
        };

        if (editingNonScheduled) {
            nonScheduledForm.put(
                route('admin.tugas-mengajar.non-scheduled.update', editingNonScheduled.id),
                options,
            );
            return;
        }

        nonScheduledForm.post(route('admin.tugas-mengajar.non-scheduled.store'), options);
    };

    const deleteNonScheduled = (assignment) => {
        if (!window.confirm(`Hapus tugas tambahan "${assignment.label}" untuk ${assignment.teacher.nama_lengkap}?`)) {
            return;
        }

        router.delete(route('admin.tugas-mengajar.non-scheduled.destroy', assignment.id), {
            data: {
                tahun_ajaran_id: tahunAjaranAktif?.id,
                semester: tahunAjaranAktif?.semester,
            },
            preserveScroll: true,
        });
    };

    const deleteAllAssignments = () => {
        deleteAllForm.delete(route('admin.tugas-mengajar.destroy-all'), {
            preserveScroll: true,
            onSuccess: () => {
                setIsDeleteAllOpen(false);
                deleteAllForm.reset();
            },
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

    const selectAssignmentType = (type) => {
        if (type === 'kepesantrenan') {
            openPesantrenAssignmentForm();
            return;
        }

        setActiveAssignmentType('umum');
        setEditingTugasMengajar(null);
        setEditingPesantrenAssignment(null);
        form.setData({
            guru_id: '',
            kelas_id: '',
            mapel_id: '',
            jp_per_minggu: '1',
            tahun_ajaran_id: tahunAjaranAktif?.id ?? '',
            semester: tahunAjaranAktif?.semester ?? '',
        });
        form.clearErrors();
    };

    const openPesantrenAssignmentForm = (assignment = null) => {
        setActiveAssignmentType('kepesantrenan');
        setEditingTugasMengajar(null);
        setEditingPesantrenAssignment(assignment);
        pesantrenAssignmentForm.setData({
            user_id: assignment ? String(assignment.guru.id) : '',
            kelas_id: assignment ? String(assignment.kelas.id) : '',
            mapel_pesantren_id: assignment ? String(assignment.mata_pelajaran.id) : '',
            jp_per_minggu: assignment ? String(assignment.jp_per_minggu) : '1',
        });
        pesantrenAssignmentForm.clearErrors();
        setIsFormOpen(true);
    };

    const submitPesantrenAssignment = (event) => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: closeForm,
        };

        if (editingPesantrenAssignment) {
            pesantrenAssignmentForm.put(
                route('admin.kepesantrenan.penugasan.update', editingPesantrenAssignment.id),
                options,
            );
            return;
        }

        pesantrenAssignmentForm.post(route('admin.kepesantrenan.penugasan.store'), options);
    };

    const selectedPesantrenClass = kelasOptions.find(
        (kelas) => String(kelas.id) === String(pesantrenAssignmentForm.data.kelas_id),
    );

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
                                ? `${tahunAjaranAktif.nama_tahun} · ${tahunAjaranAktif.semester === 'ganjil' ? 'Ganjil' : 'Genap'} · ${tugasMengajars.total} penugasan`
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
                        <button
                            type="button"
                            onClick={openDeleteAllModal}
                            disabled={!tahunAjaranAktif || deleteAllForm.processing || isTermFilterPending || tugasMengajars.total === 0 || hasPublishedAssignments}
                            title={hasPublishedAssignments ? 'Penugasan yang sudah terbit tidak dapat dihapus.' : undefined}
                            className="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-100 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Hapus Semua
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
                                <tr key={`${tugasMengajar.type}-${tugasMengajar.id}`} className="hover:bg-slate-50/70">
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
                                                disabled={tugasMengajar.status !== 'draft'}
                                                title={tugasMengajar.status !== 'draft' ? 'Penugasan sudah terbit dan tidak dapat diubah.' : undefined}
                                                className="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-50 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => setDeletingAssignment(tugasMengajar)}
                                                disabled={tugasMengajar.status !== 'draft'}
                                                title={tugasMengajar.status !== 'draft' ? 'Penugasan sudah terbit dan tidak dapat dihapus.' : undefined}
                                                className="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent"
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

            <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                    <div>
                        <h2 className="font-bold text-slate-900">Tugas Tambahan / Non-Jadwal (Ekuivalensi JP)</h2>
                        <p className="mt-1 text-sm text-slate-500">
                            Tambahan JP untuk cetak Pembagian Tugas Mengajar. Tidak masuk lesson card, slot jadwal, atau verifikasi konflik.
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={openNewNonScheduled}
                        disabled={!tahunAjaranAktif || isTermFilterPending}
                        className="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span className="text-lg leading-none" aria-hidden="true">+</span>
                        Tambah Tugas
                    </button>
                </div>
                <div className="w-full overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-100 text-left">
                        <thead className="bg-slate-50">
                            <tr>
                                {['Urutan', 'Guru', 'Kode', 'Tugas / Label', 'JP', 'Aksi'].map((label) => (
                                    <th key={label} className="whitespace-nowrap px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        {label}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {nonScheduledAssignments.length === 0 ? (
                                <tr>
                                    <td colSpan="6" className="px-5 py-10 text-center text-sm text-slate-500">
                                        Belum ada tugas tambahan non-jadwal untuk semester ini.
                                    </td>
                                </tr>
                            ) : nonScheduledAssignments.map((assignment) => (
                                <tr key={assignment.id} className="hover:bg-slate-50/70">
                                    <td className="whitespace-nowrap px-5 py-4 text-sm text-slate-700">{assignment.sort_order}</td>
                                    <td className="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-900">
                                        {assignment.teacher.nama_lengkap}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4 text-sm text-slate-700">
                                        {assignment.teacher.kode_guru || '—'}
                                    </td>
                                    <td className="px-5 py-4 text-sm text-slate-700">{assignment.label}</td>
                                    <td className="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-800">
                                        {assignment.jp} JP
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4">
                                        <div className="flex justify-end gap-2">
                                            <button
                                                type="button"
                                                onClick={() => openEditNonScheduled(assignment)}
                                                className="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => deleteNonScheduled(assignment)}
                                                className="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50"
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
            </section>

            <AdminResourceModal
                show={isNonScheduledOpen}
                title={editingNonScheduled ? 'Edit Tugas Tambahan' : 'Tambah Tugas Tambahan'}
                description="Tugas ini hanya digunakan untuk ekuivalensi JP pada cetak Pembagian Tugas Mengajar."
                processing={nonScheduledForm.processing}
                submitLabel={editingNonScheduled ? 'Simpan Perubahan' : 'Tambah Tugas'}
                onClose={closeNonScheduledForm}
                onSubmit={submitNonScheduled}
                maxWidth="2xl"
            >
                <label className="flex flex-col gap-1.5 text-sm font-medium text-slate-700">
                    <span>Guru</span>
                    <select
                        value={nonScheduledForm.data.teacher_id}
                        onChange={(event) => nonScheduledForm.setData('teacher_id', event.target.value)}
                        className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option value="">Pilih guru</option>
                        {guruOptions.map((guru) => (
                            <option key={guru.id} value={guru.id}>
                                {guru.nama_lengkap}{guru.kode_guru ? ` · ${guru.kode_guru}` : ''}
                            </option>
                        ))}
                    </select>
                    <InputError message={nonScheduledForm.errors.teacher_id} />
                </label>
                <label className="flex flex-col gap-1.5 text-sm font-medium text-slate-700">
                    <span>Tugas / Label</span>
                    <input
                        value={nonScheduledForm.data.label}
                        onChange={(event) => nonScheduledForm.setData('label', event.target.value)}
                        className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                        placeholder="Kepala Sekolah"
                    />
                    <InputError message={nonScheduledForm.errors.label} />
                </label>
                <div className="grid gap-4 sm:grid-cols-2">
                    <label className="flex flex-col gap-1.5 text-sm font-medium text-slate-700">
                        <span>JP Ekuivalensi</span>
                        <input
                            type="number"
                            min="1"
                            max="255"
                            value={nonScheduledForm.data.jp}
                            onChange={(event) => nonScheduledForm.setData('jp', event.target.value)}
                            className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                        />
                        <InputError message={nonScheduledForm.errors.jp} />
                    </label>
                    <label className="flex flex-col gap-1.5 text-sm font-medium text-slate-700">
                        <span>Urutan</span>
                        <input
                            type="number"
                            min="0"
                            value={nonScheduledForm.data.sort_order}
                            onChange={(event) => nonScheduledForm.setData('sort_order', event.target.value)}
                            className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                        />
                        <InputError message={nonScheduledForm.errors.sort_order} />
                    </label>
                </div>
            </AdminResourceModal>

            <AdminResourceModal
                show={isFormOpen}
                title={editingTugasMengajar || editingPesantrenAssignment ? 'Edit Penugasan Mengajar' : 'Tambah Penugasan Mengajar'}
                description="Penugasan berlaku untuk tahun ajaran dan semester yang dipilih."
                processing={activeAssignmentType === 'kepesantrenan'
                    ? pesantrenAssignmentForm.processing
                    : form.processing}
                submitLabel={editingTugasMengajar || editingPesantrenAssignment ? 'Simpan Perubahan' : 'Tambah Penugasan'}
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

                {!editingTugasMengajar && !editingPesantrenAssignment && (
                    <div>
                        <label htmlFor="assignment-type" className="mb-2 block text-sm font-semibold text-slate-700">
                            Kelompok Mapel
                        </label>
                        <select
                            id="assignment-type"
                            value={activeAssignmentType}
                            onChange={(event) => selectAssignmentType(event.target.value)}
                            className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="umum" disabled={!canCreateGeneral}>A / B / C. Rapor Umum</option>
                            <option value="kepesantrenan" disabled={!canCreatePesantren}>D. Kepesantrenan</option>
                        </select>
                    </div>
                )}

                {activeAssignmentType === 'kepesantrenan' ? (
                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label htmlFor="pesantren-assignment-guru" className="mb-2 block text-sm font-semibold text-slate-700">Guru</label>
                            <select
                                id="pesantren-assignment-guru"
                                value={pesantrenAssignmentForm.data.user_id}
                                onChange={(event) => pesantrenAssignmentForm.setData('user_id', event.target.value)}
                                className="block w-full rounded-xl border-slate-300 text-sm"
                            >
                                <option value="">Pilih guru</option>
                                {pesantrenTeacherOptions.map((guru) => <option key={guru.id} value={guru.id}>{guru.nama_lengkap}</option>)}
                            </select>
                            <InputError message={pesantrenAssignmentForm.errors.user_id} className="mt-2" />
                        </div>
                        <div>
                            <label htmlFor="pesantren-assignment-kelas" className="mb-2 block text-sm font-semibold text-slate-700">Kelas</label>
                            <select
                                id="pesantren-assignment-kelas"
                                value={pesantrenAssignmentForm.data.kelas_id}
                                onChange={(event) => pesantrenAssignmentForm.setData({
                                    ...pesantrenAssignmentForm.data,
                                    kelas_id: event.target.value,
                                    mapel_pesantren_id: '',
                                })}
                                className="block w-full rounded-xl border-slate-300 text-sm"
                            >
                                <option value="">Pilih kelas</option>
                                {kelasOptions.map((kelas) => <option key={kelas.id} value={kelas.id}>{kelas.nama_kelas}</option>)}
                            </select>
                            <InputError message={pesantrenAssignmentForm.errors.kelas_id} className="mt-2" />
                        </div>
                        <div>
                            <label htmlFor="pesantren-assignment-mapel" className="mb-2 block text-sm font-semibold text-slate-700">Mata Pelajaran</label>
                            <select
                                id="pesantren-assignment-mapel"
                                value={pesantrenAssignmentForm.data.mapel_pesantren_id}
                                onChange={(event) => pesantrenAssignmentForm.setData('mapel_pesantren_id', event.target.value)}
                                className="block w-full rounded-xl border-slate-300 text-sm"
                            >
                                <option value="">Pilih mata pelajaran</option>
                                {pesantrenMapels.filter((mapel) => {
                                    if (!selectedPesantrenClass) return false;
                                    const level = { 10: 'X', 11: 'XI', 12: 'XII' }[selectedPesantrenClass.tingkat];
                                    return mapel.is_active && mapel.tingkat.includes(level);
                                }).map((mapel) => <option key={mapel.id} value={mapel.id}>{mapel.kode_mapel ? `${mapel.kode_mapel} · ` : ''}{mapel.nama_mapel}</option>)}
                            </select>
                            <InputError message={pesantrenAssignmentForm.errors.mapel_pesantren_id} className="mt-2" />
                        </div>
                        <div>
                            <label htmlFor="pesantren-assignment-jp" className="mb-2 block text-sm font-semibold text-slate-700">Target JP per Minggu</label>
                            <input
                                id="pesantren-assignment-jp"
                                type="number"
                                min="1"
                                max="255"
                                value={pesantrenAssignmentForm.data.jp_per_minggu}
                                onChange={(event) => pesantrenAssignmentForm.setData('jp_per_minggu', event.target.value)}
                                className="block w-full rounded-xl border-slate-300 text-sm"
                            />
                            <InputError message={pesantrenAssignmentForm.errors.jp_per_minggu} className="mt-2" />
                        </div>
                    </div>
                ) : (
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
                                {editingTugasMengajar
                                    && !mapelOptions.some((mapel) => Number(mapel.id) === Number(editingTugasMengajar.mata_pelajaran.id))
                                    && (
                                        <option value={editingTugasMengajar.mata_pelajaran.id}>
                                            {editingTugasMengajar.mata_pelajaran.kode_mapel} · {editingTugasMengajar.mata_pelajaran.nama_mapel}
                                        </option>
                                    )}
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
                )}
            </AdminResourceModal>

            <AdminDeleteModal
                show={Boolean(deletingAssignment)}
                title="Hapus penugasan mengajar?"
                description="Penugasan yang sudah digunakan oleh jadwal atau kartu jadwal tidak dapat dihapus."
                processing={deleteForm.processing}
                onClose={() => setDeletingAssignment(null)}
                onConfirm={deleteTugasMengajar}
            />

            <Modal
                show={isDeleteAllOpen}
                onClose={closeDeleteAllModal}
                closeable={!deleteAllForm.processing}
                maxWidth="md"
                labelledBy="delete-all-assignments-title"
            >
                <div className="p-6">
                    <h2 id="delete-all-assignments-title" className="text-lg font-bold text-slate-900">
                        Hapus semua penugasan?
                    </h2>
                    <p className="mt-2 text-sm leading-6 text-slate-600">
                        Tindakan ini menghapus penugasan umum dan kepesantrenan pada semester yang dipilih, termasuk jadwal, kartu jadwal, dan catatan presensi yang terkait. Penghapusan tidak dapat dibatalkan.
                    </p>
                    <dl className="mt-4 space-y-2 rounded-xl border border-rose-100 bg-rose-50 p-4 text-sm">
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-600">Tahun ajaran</dt>
                            <dd className="font-semibold text-slate-900">{tahunAjaranAktif?.nama_tahun ?? '—'}</dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-600">Semester yang dipilih</dt>
                            <dd className="font-semibold text-slate-900">
                                {tahunAjaranAktif?.semester === 'ganjil' ? 'Ganjil' : tahunAjaranAktif?.semester === 'genap' ? 'Genap' : '—'}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-600">Jumlah penugasan</dt>
                            <dd className="font-semibold text-rose-700">{tugasMengajars.total}</dd>
                        </div>
                    </dl>
                    <div className="mt-5">
                        <label htmlFor="delete-all-confirmation" className="mb-2 block text-sm font-semibold text-slate-700">
                            Ketik HAPUS untuk melanjutkan
                        </label>
                        <input
                            id="delete-all-confirmation"
                            type="text"
                            value={deleteAllForm.data.confirmation}
                            onChange={(event) => deleteAllForm.setData('confirmation', event.target.value)}
                            autoComplete="off"
                            disabled={deleteAllForm.processing}
                            className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-rose-500 focus:ring-rose-500 disabled:bg-slate-100"
                        />
                        {deleteAllForm.errors.confirmation && (
                            <p className="mt-2 text-sm text-rose-700" role="alert">{deleteAllForm.errors.confirmation}</p>
                        )}
                        {deleteAllForm.errors.assignments && (
                            <p className="mt-2 text-sm text-rose-700" role="alert">{deleteAllForm.errors.assignments}</p>
                        )}
                    </div>
                    <div className="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <SecondaryButton
                            onClick={closeDeleteAllModal}
                            disabled={deleteAllForm.processing}
                            className="justify-center rounded-xl px-5 py-2.5 text-xs"
                        >
                            Batal
                        </SecondaryButton>
                        <button
                            type="button"
                            onClick={deleteAllAssignments}
                            disabled={deleteAllForm.processing || deleteAllForm.data.confirmation !== 'HAPUS'}
                            className="inline-flex items-center justify-center rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {deleteAllForm.processing ? 'Menghapus...' : 'Hapus Semua Penugasan'}
                        </button>
                    </div>
                </div>
            </Modal>
        </DashboardLayout>
    );
}
