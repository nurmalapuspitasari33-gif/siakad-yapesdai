import AdminNavigationItems from '@/Components/AdminNavigationItems';
import AdminPagination from '@/Components/AdminPagination';
import ExcelImportPanel from '@/Components/ExcelImportPanel';
import {
    AdminDeleteModal,
    AdminResourceModal,
} from '@/Components/AdminResourceModal';
import InputError from '@/Components/InputError';
import TemporaryCredentialsModal from '@/Components/TemporaryCredentialsModal';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

export default function GuruIndex({
    gurus,
    kaprogConcentrations = [],
    kaprogGuruOptions = [],
    kurikulumAssignments = {},
    kurikulumGuruOptions = [],
    wakaKesiswaanUserId = '',
    wakaKesiswaanGuruOptions = [],
    kepalaSekolahUserId = '',
    kepalaSekolahGuruOptions = [],
}) {
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editingGuru, setEditingGuru] = useState(null);
    const [deletingGuru, setDeletingGuru] = useState(null);
    const [resettingGuru, setResettingGuru] = useState(null);
    const [credentialsPdfError, setCredentialsPdfError] = useState('');
    const [temporaryCredentials, setTemporaryCredentials] = useState([]);
    const [dismissedTemporaryCredentials, setDismissedTemporaryCredentials] = useState(false);
    const { flash = {} } = usePage().props;
    const temporaryPassword = String(flash.temporaryPasswordTeacherGuru ?? '') === String(resettingGuru?.id ?? '')
        ? flash.temporaryPasswordTeacher
        : null;
    const form = useForm({
        nip: '',
        kode_guru: '',
        nama_lengkap: '',
        username: '',
        email: '',
        no_wa: '',
        password: '',
        is_wali_kelas: false,
        is_kaprog_kepesantrenan: false,
    });
    const deleteForm = useForm({});
    const resetPasswordForm = useForm({});
    const kaprogForm = useForm({
        kaprog_assignments: kaprogConcentrations.map((concentration) => ({
            konsentrasi_keahlian_id: concentration.id,
            user_id: concentration.user_id,
        })),
    });
    const kurikulumForm = useForm({
        waka_guru_id: String(kurikulumAssignments.waka_guru_id ?? ''),
        asisten_guru_id: String(kurikulumAssignments.asisten_guru_id ?? ''),
    });
    const wakaKesiswaanForm = useForm({
        user_id: String(wakaKesiswaanUserId ?? ''),
    });
    const kepalaSekolahForm = useForm({
        user_id: String(kepalaSekolahUserId ?? ''),
    });

    useEffect(() => {
        setTemporaryCredentials(flash.temporaryCredentials ?? []);
        setDismissedTemporaryCredentials(false);
    }, [flash.temporaryCredentials]);

    const closeForm = () => {
        setIsFormOpen(false);
        setEditingGuru(null);
        form.reset();
        form.clearErrors();
    };

    const openCreateForm = () => {
        setEditingGuru(null);
        form.setData({
            nip: '',
            kode_guru: '',
            nama_lengkap: '',
            username: '',
            email: '',
            no_wa: '',
            password: '',
            is_wali_kelas: false,
            is_kaprog_kepesantrenan: false,
        });
        form.clearErrors();
        setIsFormOpen(true);
    };

    const openEditForm = (guru) => {
        setEditingGuru(guru);
        form.setData({
            nip: guru.nip,
            kode_guru: guru.kode_guru ?? '',
            nama_lengkap: guru.nama_lengkap,
            username: guru.user.username ?? '',
            email: guru.user.email ?? '',
            no_wa: guru.user.no_wa ?? '',
            password: '',
            is_wali_kelas: guru.is_wali_kelas,
            is_kaprog_kepesantrenan: Boolean(guru.user.is_kaprog_kepesantrenan),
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

        if (editingGuru) {
            form.put(route('admin.guru.update', editingGuru.id), options);
            return;
        }

        form.post(route('admin.guru.store'), options);
    };

    const deleteGuru = () => {
        if (!deletingGuru) {
            return;
        }

        deleteForm.delete(route('admin.guru.destroy', deletingGuru.id), {
            preserveScroll: true,
            onSuccess: () => setDeletingGuru(null),
        });
    };

    const closeResetPassword = () => {
        setResettingGuru(null);
        resetPasswordForm.reset();
        resetPasswordForm.clearErrors();
    };

    const submitResetPassword = (event) => {
        event.preventDefault();

        if (!resettingGuru) {
            return;
        }

        if (temporaryPassword) {
            closeResetPassword();
            return;
        }

        resetPasswordForm.patch(route('admin.guru.reset-password', resettingGuru.id), {
            preserveScroll: true,
            onSuccess: () => resetPasswordForm.reset(),
        });
    };

    const updateKaprogAssignment = (index, userId) => {
        kaprogForm.setData('kaprog_assignments', kaprogForm.data.kaprog_assignments.map((assignment, assignmentIndex) =>
            assignmentIndex === index ? { ...assignment, user_id: userId } : assignment,
        ));
    };

    const submitKaprogAssignments = (event) => {
        event.preventDefault();
        kaprogForm.put(route('admin.guru.penugasan-kaprog.update'), {
            preserveScroll: true,
        });
    };

    const submitKurikulumAssignments = (event) => {
        event.preventDefault();
        kurikulumForm.put(route('admin.guru.penugasan-kurikulum.update'), {
            preserveScroll: true,
        });
    };

    const submitWakaKesiswaanAssignment = (event) => {
        event.preventDefault();
        wakaKesiswaanForm.put(route('admin.guru.penugasan-waka-kesiswaan.update'), {
            preserveScroll: true,
        });
    };

    const submitKepalaSekolahAssignment = (event) => {
        event.preventDefault();
        kepalaSekolahForm.put(route('admin.guru.penugasan-kepala-sekolah.update'), {
            preserveScroll: true,
        });
    };

    const submitCredentialsPdf = (event) => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const csrfInput = event.currentTarget.querySelector('input[name="_token"]');

        if (!csrfToken || !csrfInput) {
            event.preventDefault();
            setCredentialsPdfError('Token keamanan tidak ditemukan. Muat ulang halaman lalu coba lagi.');

            return;
        }

        if (!window.confirm('Password semua akun guru akan direset menjadi password sementara unik. Lanjutkan dan buat PDF kredensial?')) {
            event.preventDefault();

            return;
        }

        csrfInput.value = csrfToken;
        setCredentialsPdfError('');
    };

    return (
        <DashboardLayout
            title="Manajemen Guru"
            subtitle="Kelola akun, NIKY, dan penugasan wali kelas guru."
            roleLabel="Administrator"
            navigation={AdminNavigationItems('guru')}
        >
            <Head title="Data Guru" />

            <section className="mb-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div className="mb-5">
                    <h2 className="font-bold text-slate-900">Hak Akses dan Penugasan Khusus</h2>
                    <p className="mt-1 text-sm text-slate-600">
                        Atur akses kurikulum, kesiswaan, dan kepala sekolah dalam satu panel.
                    </p>
                </div>
                <div className="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
                    <div className="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                        <h3 className="font-semibold text-slate-900">Hak Akses Kurikulum</h3>
                        <p className="mt-1 text-xs leading-5 text-slate-600">
                            Tetapkan Waka Kurikulum dan Asisten Waka kepada dua guru berbeda. Akses dibatasi pada penugasan, jadwal, susunan mapel rapor, dan templat kokurikuler.
                        </p>
                        <form onSubmit={submitKurikulumAssignments} className="mt-4 flex flex-col gap-4">
                            <div className="grid grid-cols-1 gap-4">
                                {[
                                    ['waka_guru_id', 'Waka Kurikulum'],
                                    ['asisten_guru_id', 'Asisten Waka Kurikulum'],
                                ].map(([field, label]) => (
                                    <div key={field}>
                                        <label htmlFor={field} className="mb-2 block text-sm font-semibold text-slate-800">
                                            {label}
                                        </label>
                                        <select
                                            id={field}
                                            value={kurikulumForm.data[field]}
                                            onChange={(event) => kurikulumForm.setData(field, event.target.value)}
                                            className="block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-brand-blue focus:ring-brand-blue"
                                        >
                                            <option value="">Belum ditugaskan</option>
                                            {kurikulumGuruOptions.map((guru) => (
                                                <option key={guru.id} value={guru.id}>{guru.nama_lengkap}</option>
                                            ))}
                                        </select>
                                        <InputError message={kurikulumForm.errors[field]} className="mt-2" />
                                    </div>
                                ))}
                            </div>
                            <button
                                type="submit"
                                disabled={kurikulumForm.processing}
                                className="inline-flex min-h-11 items-center justify-center self-start rounded-lg bg-brand-blue px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-navy focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {kurikulumForm.processing ? 'Menyimpan...' : 'Simpan Hak Akses Kurikulum'}
                            </button>
                        </form>
                    </div>

                    <div className="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                        <h3 className="font-semibold text-slate-900">Hak Akses Waka Kesiswaan</h3>
                        <p className="mt-1 text-xs leading-5 text-slate-600">
                            Pilih satu guru untuk mengelola rekap pelanggaran kehadiran bulanan.
                        </p>
                        <form onSubmit={submitWakaKesiswaanAssignment} className="mt-4 flex flex-col gap-4">
                            <div>
                                <label htmlFor="waka-kesiswaan-user" className="mb-2 block text-sm font-semibold text-slate-800">
                                    Waka Kesiswaan
                                </label>
                                <select
                                    id="waka-kesiswaan-user"
                                    value={wakaKesiswaanForm.data.user_id}
                                    onChange={(event) => wakaKesiswaanForm.setData('user_id', event.target.value)}
                                    className="block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-brand-blue focus:ring-brand-blue"
                                >
                                    <option value="">Belum ditugaskan</option>
                                    {wakaKesiswaanGuruOptions.map((guru) => (
                                        <option key={guru.id} value={guru.id}>{guru.nama_lengkap}</option>
                                    ))}
                                </select>
                                <InputError message={wakaKesiswaanForm.errors.user_id} className="mt-2" />
                            </div>
                            <button
                                type="submit"
                                disabled={wakaKesiswaanForm.processing}
                                className="inline-flex min-h-11 items-center justify-center self-start rounded-lg bg-brand-blue px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-navy focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {wakaKesiswaanForm.processing ? 'Menyimpan...' : 'Simpan Penugasan'}
                            </button>
                        </form>
                    </div>

                    <div className="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                        <h3 className="font-semibold text-slate-900">Hak Akses Kepala Sekolah</h3>
                        <p className="mt-1 text-xs leading-5 text-slate-600">
                            Pilih satu guru untuk melihat rekap kehadiran seluruh kelas.
                        </p>
                        <form onSubmit={submitKepalaSekolahAssignment} className="mt-4 flex flex-col gap-4">
                            <div>
                                <label htmlFor="kepala-sekolah-user" className="mb-2 block text-sm font-semibold text-slate-800">
                                    Kepala Sekolah
                                </label>
                                <select
                                    id="kepala-sekolah-user"
                                    value={kepalaSekolahForm.data.user_id}
                                    onChange={(event) => kepalaSekolahForm.setData('user_id', event.target.value)}
                                    className="block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-brand-blue focus:ring-brand-blue"
                                >
                                    <option value="">Belum ditugaskan</option>
                                    {kepalaSekolahGuruOptions.map((guru) => (
                                        <option key={guru.id} value={guru.id}>{guru.nama_lengkap}</option>
                                    ))}
                                </select>
                                <InputError message={kepalaSekolahForm.errors.user_id} className="mt-2" />
                            </div>
                            <button
                                type="submit"
                                disabled={kepalaSekolahForm.processing}
                                className="inline-flex min-h-11 items-center justify-center self-start rounded-lg bg-brand-blue px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-navy focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {kepalaSekolahForm.processing ? 'Menyimpan...' : 'Simpan Penugasan'}
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            <section className="mb-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div className="mb-5 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 className="font-bold text-slate-900">Penugasan Kaprog Konsentrasi Keahlian</h2>
                        <p className="mt-1 text-sm text-slate-600">
                            Pilih akun guru untuk setiap konsentrasi. Satu guru dapat menangani lebih dari satu konsentrasi.
                        </p>
                    </div>
                    <span className="text-xs font-medium text-slate-600">Akun guru yang sama tetap digunakan</span>
                </div>

                {kaprogConcentrations.length > 0 ? (
                    <form onSubmit={submitKaprogAssignments} className="flex flex-col gap-4">
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                            {kaprogConcentrations.map((concentration, index) => (
                                <div key={concentration.id}>
                                    <label
                                        htmlFor={`kaprog-konsentrasi-${concentration.id}`}
                                        className="mb-2 block text-sm font-semibold text-slate-800"
                                    >
                                        {concentration.program}
                                        <span className="mt-1 block font-normal text-slate-600">{concentration.nama}</span>
                                    </label>
                                    <select
                                        id={`kaprog-konsentrasi-${concentration.id}`}
                                        value={kaprogForm.data.kaprog_assignments[index]?.user_id ?? ''}
                                        onChange={(event) => updateKaprogAssignment(index, event.target.value)}
                                        className="block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-brand-blue focus:ring-brand-blue"
                                    >
                                        <option value="">Belum ditugaskan</option>
                                        {kaprogGuruOptions.map((guru) => (
                                            <option key={guru.id} value={guru.id}>{guru.nama}</option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={kaprogForm.errors[`kaprog_assignments.${index}.user_id`]}
                                        className="mt-2"
                                    />
                                </div>
                            ))}
                        </div>
                        <InputError message={kaprogForm.errors.kaprog_assignments} />
                        <div>
                            <button
                                type="submit"
                                disabled={kaprogForm.processing}
                                className="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-blue px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-navy focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {kaprogForm.processing ? 'Menyimpan...' : 'Simpan Penugasan Kaprog'}
                            </button>
                        </div>
                    </form>
                ) : (
                    <p className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        Data konsentrasi keahlian belum tersedia. Periksa data master program keahlian.
                    </p>
                )}
            </section>

            <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                    <div>
                        <h2 className="font-bold text-slate-900">Daftar guru</h2>
                        <p className="mt-1 text-sm text-slate-500">{gurus.total} guru terdaftar</p>
                    </div>
                    <div className="flex flex-col gap-3 sm:flex-row">
                        <form
                            method="POST"
                            action={route('admin.guru.credentials-pdf')}
                            target="_blank"
                            onSubmit={submitCredentialsPdf}
                        >
                            <input type="hidden" name="_token" value="" readOnly />
                            <button
                                type="submit"
                                title="Aksi ini mereset password seluruh akun guru."
                                className="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-sm font-semibold text-amber-900 transition hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 sm:w-auto"
                            >
                                Simpan Semua Kredensial ke PDF
                            </button>
                        </form>
                        <button
                            type="button"
                            onClick={openCreateForm}
                            className="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                        >
                            <span className="text-lg leading-none" aria-hidden="true">+</span>
                            Tambah Guru
                        </button>
                    </div>
                </div>

                {credentialsPdfError && (
                    <p className="mx-5 mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 sm:mx-7" role="alert">
                        {credentialsPdfError}
                    </p>
                )}
                <p className="px-5 pt-4 text-xs leading-5 text-amber-800 sm:px-7">
                    Membuat PDF akan mereset password seluruh akun guru. Setiap guru mendapat password sementara unik dan wajib menggantinya saat login.
                </p>

                <details className="border-t border-slate-100 px-5 py-4 sm:px-7">
                    <summary className="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700">
                        <span>Template dan Impor Excel</span>
                        <span className="text-xs font-medium text-slate-500">Buka atau tutup</span>
                    </summary>
                    <div className="pt-3">
                        <ExcelImportPanel
                            templateUrl={route('admin.guru.template')}
                            importUrl={route('admin.guru.import')}
                            description="Kolom NIKY dan nama wajib. Kode Guru (maksimal 10 karakter), email, WhatsApp, dan data wali kelas boleh dikosongkan. Username dan password sementara dibuat otomatis; simpan password yang ditampilkan setelah impor."
                        />
                    </div>
                </details>

                <div className="w-full overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-100 text-left">
                        <thead className="bg-slate-50">
                            <tr>
                                {['NIKY', 'Kode Guru', 'Nama Lengkap', 'Username', 'Email', 'No. WhatsApp', 'Status', 'Aksi'].map((label) => (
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
                            {gurus.data.length === 0 ? (
                                <tr>
                                    <td colSpan="8" className="px-5 py-12 text-center text-sm text-slate-500">
                                        Belum ada data guru.
                                    </td>
                                </tr>
                            ) : gurus.data.map((guru) => (
                                <tr key={guru.id} className="hover:bg-slate-50/70">
                                    <td className="whitespace-nowrap px-5 py-4 font-mono text-sm font-semibold text-slate-700 sm:px-7">
                                        {guru.nip}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4">
                                        <span className="rounded-full bg-indigo-50 px-3 py-1 font-mono text-xs font-semibold text-indigo-700">
                                            {guru.kode_guru || '—'}
                                        </span>
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-900">
                                        {guru.nama_lengkap}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4 font-mono text-sm text-slate-600">
                                        {guru.user.username || '—'}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                        {guru.user.email || '—'}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                        {guru.user.no_wa || '—'}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4">
                                        <span className={`rounded-full px-3 py-1 text-xs font-semibold ${
                                            guru.is_wali_kelas
                                                ? 'bg-indigo-50 text-indigo-700'
                                                : 'bg-slate-100 text-slate-600'
                                        }`}>
                                            {guru.user.is_kaprog_kepesantrenan
                                                ? 'Kaprog Kepesantrenan'
                                                : guru.user.role === 'waka_kesiswaan'
                                                    ? 'Waka Kesiswaan'
                                                : guru.is_wali_kelas ? 'Wali Kelas' : 'Guru'}
                                        </span>
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4 sm:px-7">
                                        <div className="flex justify-end gap-2">
                                            <button
                                                type="button"
                                                onClick={() => openEditForm(guru)}
                                                className="admin-table-action admin-table-action-edit"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => setResettingGuru(guru)}
                                                className="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-amber-700 transition hover:bg-amber-50"
                                            >
                                                Reset Password
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => setDeletingGuru(guru)}
                                                className="admin-table-action admin-table-action-delete"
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
                    <AdminPagination links={gurus.links} />
                </div>
            </section>

            <AdminResourceModal
                show={isFormOpen}
                title={editingGuru ? 'Edit Data Guru' : 'Tambah Guru'}
                description={editingGuru
                    ? 'Username dapat diubah. Isi kata sandi baru hanya jika ingin menggantinya; guru wajib mengganti password saat login berikutnya.'
                    : 'Tentukan username akun guru. Password sementara dibuat otomatis dan wajib diganti saat login pertama.'}
                processing={form.processing}
                submitLabel={editingGuru ? 'Simpan Perubahan' : 'Tambah Guru'}
                onClose={closeForm}
                onSubmit={submitForm}
            >
                <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label htmlFor="niky-guru" className="mb-2 block text-sm font-semibold text-slate-700">NIKY</label>
                        <input
                            id="niky-guru"
                            value={form.data.nip}
                            onChange={(event) => form.setData('nip', event.target.value)}
                            className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <InputError message={form.errors.nip} className="mt-2" />
                    </div>
                    <div>
                        <label htmlFor="nama-guru" className="mb-2 block text-sm font-semibold text-slate-700">Nama Lengkap</label>
                        <input
                            id="nama-guru"
                            value={form.data.nama_lengkap}
                            onChange={(event) => form.setData('nama_lengkap', event.target.value)}
                            className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <InputError message={form.errors.nama_lengkap} className="mt-2" />
                    </div>
                    <div>
                        <label htmlFor="kode-guru" className="mb-2 block text-sm font-semibold text-slate-700">
                            Kode Guru <span className="font-normal text-slate-400">(opsional)</span>
                        </label>
                        <input
                            id="kode-guru"
                            maxLength={10}
                            value={form.data.kode_guru}
                            onChange={(event) => form.setData('kode_guru', event.target.value)}
                            className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <InputError message={form.errors.kode_guru} className="mt-2" />
                    </div>
                    <div>
                        <label htmlFor="username-guru" className="mb-2 block text-sm font-semibold text-slate-700">Username</label>
                        <input
                            id="username-guru"
                            type="text"
                            autoComplete="username"
                            required
                            maxLength={255}
                            value={form.data.username}
                            onChange={(event) => form.setData('username', event.target.value)}
                            className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <p className="mt-1 text-xs text-slate-500">Gunakan huruf kecil, angka, titik, garis bawah, atau tanda hubung.</p>
                        <InputError message={form.errors.username} className="mt-2" />
                    </div>
                    <div>
                        <label htmlFor="email-guru" className="mb-2 block text-sm font-semibold text-slate-700">
                            Email Akun <span className="font-normal text-slate-400">(opsional)</span>
                        </label>
                        <input
                            id="email-guru"
                            type="email"
                            autoComplete="email"
                            value={form.data.email}
                            onChange={(event) => form.setData('email', event.target.value)}
                            className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <InputError message={form.errors.email} className="mt-2" />
                    </div>
                    <div>
                        <label htmlFor="wa-guru" className="mb-2 block text-sm font-semibold text-slate-700">No. WhatsApp</label>
                        <input
                            id="wa-guru"
                            type="tel"
                            value={form.data.no_wa}
                            onChange={(event) => form.setData('no_wa', event.target.value)}
                            className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <InputError message={form.errors.no_wa} className="mt-2" />
                    </div>
                    {editingGuru ? (
                        <div className="sm:col-span-2">
                            <label htmlFor="password-guru" className="mb-2 block text-sm font-semibold text-slate-700">
                                Kata Sandi Baru <span className="font-normal text-slate-400">(kosongkan jika tidak diubah)</span>
                            </label>
                            <input
                                id="password-guru"
                                type="password"
                                autoComplete="new-password"
                                minLength={8}
                                value={form.data.password}
                                onChange={(event) => form.setData('password', event.target.value)}
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <InputError message={form.errors.password} className="mt-2" />
                        </div>
                    ) : (
                        <p className="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900 sm:col-span-2">
                            Sistem akan membuat password sementara acak 8 karakter. Password ditampilkan satu kali setelah akun dibuat.
                        </p>
                    )}
                    <label className="flex items-start gap-3 rounded-xl border border-slate-200 p-4 sm:col-span-2">
                        <input
                            type="checkbox"
                            checked={form.data.is_wali_kelas}
                            onChange={(event) => form.setData('is_wali_kelas', event.target.checked)}
                            className="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span>
                            <span className="block text-sm font-semibold text-slate-800">Guru bertugas sebagai wali kelas</span>
                            <span className="mt-1 block text-xs text-slate-500">Guru ini akan tersedia pada pilihan wali kelas.</span>
                        </span>
                    </label>
                    <InputError message={form.errors.is_wali_kelas} className="sm:col-span-2" />
                    <label className="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50/60 p-4 sm:col-span-2">
                        <input
                            type="checkbox"
                            checked={form.data.is_kaprog_kepesantrenan}
                            onChange={(event) => form.setData('is_kaprog_kepesantrenan', event.target.checked)}
                            className="mt-0.5 rounded border-slate-300 text-amber-600 focus:ring-amber-500"
                        />
                        <span>
                            <span className="block text-sm font-semibold text-slate-800">Tetapkan sebagai Kaprog Kepesantrenan</span>
                            <span className="mt-1 block text-xs text-slate-500">Penugasan ini membuka akses pengaturan bulan, target, template, dan rekap sholat. Hanya satu guru yang menjadi kaprog.</span>
                        </span>
                    </label>
                    <InputError message={form.errors.is_kaprog_kepesantrenan} className="sm:col-span-2" />
                </div>
            </AdminResourceModal>

            <AdminDeleteModal
                show={Boolean(deletingGuru)}
                title="Hapus akun guru?"
                description="Guru yang masih mengampu jadwal, ujian, atau kelas wali tidak dapat dihapus."
                processing={deleteForm.processing}
                onClose={() => setDeletingGuru(null)}
                onConfirm={deleteGuru}
            />

            <AdminResourceModal
                show={Boolean(resettingGuru)}
                title="Reset kata sandi akun guru?"
                description={temporaryPassword
                    ? `Password sementara untuk ${resettingGuru?.nama_lengkap ?? 'guru'} hanya ditampilkan pada respons ini.`
                    : `Password akun ${resettingGuru?.nama_lengkap ?? 'guru'} akan diatur ulang.`}
                processing={resetPasswordForm.processing}
                processingLabel="Mereset..."
                submitLabel={temporaryPassword ? 'Selesai' : 'Buat Password Sementara'}
                onClose={closeResetPassword}
                onSubmit={submitResetPassword}
            >
                {temporaryPassword ? (
                    <div className="flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950">
                        <p>Sampaikan password ini secara aman. Guru wajib menggantinya saat login berikutnya.</p>
                        <code className="select-all rounded-lg bg-white px-3 py-2 text-base font-bold tracking-wider">
                            {temporaryPassword}
                        </code>
                    </div>
                ) : (
                    <p className="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900">
                        Sistem akan membuat password sementara acak yang hanya ditampilkan satu kali.
                    </p>
                )}
            </AdminResourceModal>

            <TemporaryCredentialsModal
                credentials={dismissedTemporaryCredentials ? [] : temporaryCredentials}
                onClose={() => {
                    setTemporaryCredentials([]);
                    setDismissedTemporaryCredentials(true);
                }}
            />
        </DashboardLayout>
    );
}
