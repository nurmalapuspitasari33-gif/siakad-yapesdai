import AdminNavigationItems from '@/Components/AdminNavigationItems';
import AdminPagination from '@/Components/AdminPagination';
import {
    AdminDeleteModal,
    AdminResourceModal,
} from '@/Components/AdminResourceModal';
import InputError from '@/Components/InputError';
import SpmbApplicantReportDocument from '@/Components/SpmbApplicantReportDocument';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

const selectionLabels = {
    pending: 'Menunggu Seleksi',
    diterima: 'Diterima',
    ditolak: 'Ditolak',
};

const emptyEditFormData = {
    nama_lengkap: '',
    nisn: '',
    kategori_daftar_ulang: 'reguler',
    sekolah_asal: '',
    no_wa_wali: '',
    program_keahlian_id: '',
    konsentrasi_keahlian_id: '',
    tempat_lahir: '',
    tanggal_lahir: '',
    jenis_kelamin: '',
    agama: '',
    status_keluarga: '',
    anak_ke: '',
    alamat_murid: '',
    telepon_rumah: '',
    diterima_di_kelas: '',
    tanggal_diterima: '',
    nama_ayah: '',
    nama_ibu: '',
    alamat_ortu: '',
    telepon_ortu: '',
    pekerjaan_ayah: '',
    pekerjaan_ibu: '',
    nama_wali: '',
    alamat_wali: '',
    telepon_wali: '',
    pekerjaan_wali: '',
    ukuran_seragam: '',
    tipe_program: 'reguler',
    kategori_beasiswa_id: '',
};

const editProfileFields = [
    { field: 'tempat_lahir', label: 'Tempat Lahir' },
    { field: 'tanggal_lahir', label: 'Tanggal Lahir', type: 'date' },
    { field: 'jenis_kelamin', label: 'Jenis Kelamin', type: 'select', options: [['L', 'Laki-laki'], ['P', 'Perempuan']] },
    { field: 'agama', label: 'Agama' },
    { field: 'status_keluarga', label: 'Status Keluarga' },
    { field: 'anak_ke', label: 'Anak Ke', type: 'number' },
    { field: 'alamat_murid', label: 'Alamat Murid', type: 'textarea' },
    { field: 'telepon_rumah', label: 'Telepon Rumah' },
    { field: 'diterima_di_kelas', label: 'Diterima di Kelas' },
    { field: 'tanggal_diterima', label: 'Tanggal Diterima', type: 'date' },
    { field: 'nama_ayah', label: 'Nama Ayah' },
    { field: 'nama_ibu', label: 'Nama Ibu' },
    { field: 'alamat_ortu', label: 'Alamat Orang Tua', type: 'textarea' },
    { field: 'telepon_ortu', label: 'Telepon Orang Tua' },
    { field: 'pekerjaan_ayah', label: 'Pekerjaan Ayah' },
    { field: 'pekerjaan_ibu', label: 'Pekerjaan Ibu' },
    { field: 'nama_wali', label: 'Nama Wali' },
    { field: 'alamat_wali', label: 'Alamat Wali', type: 'textarea' },
    { field: 'telepon_wali', label: 'Telepon Wali' },
    { field: 'pekerjaan_wali', label: 'Pekerjaan Wali' },
    { field: 'ukuran_seragam', label: 'Ukuran Seragam', type: 'select', options: [['S', 'S'], ['M', 'M'], ['L', 'L'], ['XL', 'XL'], ['XXL', 'XXL']] },
];

function dateInputValue(value) {
    return value ? String(value).slice(0, 10) : '';
}

function SelectionBadge({ status }) {
    const style = {
        pending: 'bg-amber-50 text-amber-700',
        diterima: 'bg-emerald-50 text-emerald-700',
        ditolak: 'bg-rose-50 text-rose-700',
    }[status] ?? 'bg-slate-100 text-slate-600';

    return (
        <span className={`inline-flex rounded-full px-3 py-1 text-xs font-semibold ${style}`}>
            {selectionLabels[status] ?? status}
        </span>
    );
}

export default function SpmbIndex({
    pendaftarans,
    kelasOptions,
    fallbackKelasOptions = [],
    tahunAjaranAktif,
    fotoSiswaUrls = {},
    programKeahlians = [],
    kategoriBeasiswas = [],
    printPendaftarans = [],
    filters = {},
    openPendaftaranId = null,
}) {
    const [acceptingTarget, setAcceptingTarget] = useState(null);
    const [rejectingPendaftaran, setRejectingPendaftaran] = useState(null);
    const [viewingPendaftaran, setViewingPendaftaran] = useState(() =>
        pendaftarans.data.find((pendaftaran) => String(pendaftaran.id) === String(openPendaftaranId)) ?? null,
    );
    const [editingPendaftaran, setEditingPendaftaran] = useState(null);
    const form = useForm({ kelas_id: '', kategori_daftar_ulang: 'reguler' });
    const rejectForm = useForm({});
    const editForm = useForm({ ...emptyEditFormData });
    const filterForm = useForm({
        program_keahlian_id: filters.program_keahlian_id ?? '',
        konsentrasi_keahlian_id: filters.konsentrasi_keahlian_id ?? '',
        status_seleksi: filters.status_seleksi ?? '',
    });
    const { pengaturanSekolah = {} } = usePage().props;
    const selectedFilterProgram = programKeahlians.find(
        (program) => String(program.id) === String(filterForm.data.program_keahlian_id),
    );

    const matchingClassesFor = (classes, pendaftaran) => (
        pendaftaran?.program_keahlian_id
            ? classes.filter((kelas) => (
                String(kelas.program_keahlian_id) === String(pendaftaran.program_keahlian_id)
                && String(kelas.konsentrasi_keahlian_id) === String(pendaftaran.konsentrasi_keahlian_id)
            ))
            : classes
    );
    const eligibleClassesFor = (pendaftaran) => {
        const activeClasses = matchingClassesFor(kelasOptions, pendaftaran);

        return activeClasses.length
            ? activeClasses
            : matchingClassesFor(fallbackKelasOptions, pendaftaran);
    };

    const openAcceptModal = (pendaftaran, target) => {
        setAcceptingTarget({ pendaftaran, target });
        form.setData({
            kelas_id: target.unit === 'smk'
                ? String(eligibleClassesFor(pendaftaran)[0]?.id ?? '')
                : '',
            kategori_daftar_ulang: target.kategori_daftar_ulang ?? (
                target.unit === 'ponpes' ? 'pondok_pesantren_al_fiel_kesugihan' : 'reguler'
            ),
        });
        form.clearErrors();
    };

    const acceptPendaftaran = (event) => {
        event.preventDefault();
        if (!acceptingTarget) {
            return;
        }

        const { pendaftaran, target } = acceptingTarget;
        const acceptRoute = target.id
            ? route('admin.spmb.targets.accept', { spmb: pendaftaran.id, target: target.id })
            : route('admin.spmb.accept', pendaftaran.id);

        form.patch(acceptRoute, {
            preserveScroll: true,
            onSuccess: () => setAcceptingTarget(null),
        });
    };

    const rejectPendaftaran = () => {
        if (!rejectingPendaftaran) {
            return;
        }

        const { pendaftaran, target } = rejectingPendaftaran;
        const rejectRoute = target.id
            ? route('admin.spmb.targets.reject', { spmb: pendaftaran.id, target: target.id })
            : route('admin.spmb.reject', pendaftaran.id);

        rejectForm.patch(rejectRoute, {
            preserveScroll: true,
            onSuccess: () => setRejectingPendaftaran(null),
        });
    };

    const openEditModal = (pendaftaran) => {
        const student = pendaftaran.user?.siswa ?? {};
        const profileValue = (field) => pendaftaran[field] ?? student[field] ?? '';

        editForm.setData({
            ...emptyEditFormData,
            nama_lengkap: student.nama_lengkap ?? pendaftaran.user?.name ?? '',
            nisn: pendaftaran.nisn ?? student.nisn ?? '',
            kategori_daftar_ulang: pendaftaran.kategori_daftar_ulang ?? 'reguler',
            sekolah_asal: pendaftaran.sekolah_asal ?? pendaftaran.asal_sekolah ?? '',
            no_wa_wali: student.no_wa_wali ?? '',
            program_keahlian_id: String(pendaftaran.program_keahlian_id ?? student.program_keahlian_id ?? ''),
            konsentrasi_keahlian_id: String(pendaftaran.konsentrasi_keahlian_id ?? student.konsentrasi_keahlian_id ?? ''),
            tempat_lahir: profileValue('tempat_lahir'),
            tanggal_lahir: dateInputValue(profileValue('tanggal_lahir')),
            jenis_kelamin: profileValue('jenis_kelamin'),
            agama: profileValue('agama'),
            status_keluarga: profileValue('status_keluarga'),
            anak_ke: profileValue('anak_ke') === '' ? '' : String(profileValue('anak_ke')),
            alamat_murid: profileValue('alamat_murid'),
            telepon_rumah: profileValue('telepon_rumah'),
            diterima_di_kelas: profileValue('diterima_di_kelas'),
            tanggal_diterima: dateInputValue(profileValue('tanggal_diterima')),
            nama_ayah: profileValue('nama_ayah'),
            nama_ibu: profileValue('nama_ibu'),
            alamat_ortu: profileValue('alamat_ortu'),
            telepon_ortu: profileValue('telepon_ortu'),
            pekerjaan_ayah: profileValue('pekerjaan_ayah'),
            pekerjaan_ibu: profileValue('pekerjaan_ibu'),
            nama_wali: profileValue('nama_wali'),
            alamat_wali: profileValue('alamat_wali'),
            telepon_wali: profileValue('telepon_wali'),
            pekerjaan_wali: profileValue('pekerjaan_wali'),
            ukuran_seragam: profileValue('ukuran_seragam'),
            tipe_program: profileValue('tipe_program') || 'reguler',
            kategori_beasiswa_id: String(profileValue('kategori_beasiswa_id') || ''),
        });
        editForm.clearErrors();
        setEditingPendaftaran(pendaftaran);
    };

    const submitEdit = (event) => {
        event.preventDefault();
        if (!editingPendaftaran) {
            return;
        }

        router.put(route('admin.spmb.update', editingPendaftaran.id), editForm.data, {
            preserveScroll: true,
            onSuccess: () => setEditingPendaftaran(null),
            onError: (errors) => editForm.setError(errors),
        });
    };

    const deletePendaftaran = (pendaftaran) => {
        const nama = pendaftaran.user?.siswa?.nama_lengkap ?? pendaftaran.user?.name ?? 'Pendaftar';
        const confirmation = `Hapus data pendaftar ${nama} dengan nomor pendaftaran ${pendaftaran.no_pendaftaran}? Tindakan ini tidak dapat dibatalkan.`;

        if (window.confirm(confirmation)) {
            router.delete(route('admin.spmb.destroy', pendaftaran.id), {
                preserveScroll: true,
            });
        }
    };

    const renderEditField = (field, label, type = 'text') => {
        const id = `spmb-edit-${field}`;
        const controlClassName = 'block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
        const controlProps = {
            id,
            value: editForm.data[field],
            onChange: (event) => editForm.setData(field, event.target.value),
            className: controlClassName,
        };

        return (
            <div key={field}>
                <label htmlFor={id} className="mb-1.5 block text-xs font-semibold text-slate-600">
                    {label}
                </label>
                {type === 'textarea' ? (
                    <textarea {...controlProps} rows="2" />
                ) : (
                    <input {...controlProps} type={type} />
                )}
                <InputError message={editForm.errors[field]} className="mt-1.5" />
            </div>
        );
    };

    const renderEditSelect = (field, label, options, emptyLabel) => {
        const id = `spmb-edit-${field}`;

        return (
            <div key={field}>
                <label htmlFor={id} className="mb-1.5 block text-xs font-semibold text-slate-600">
                    {label}
                </label>
                <select
                    id={id}
                    value={editForm.data[field]}
                    onChange={(event) => editForm.setData(field, event.target.value)}
                    className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">{emptyLabel}</option>
                    {options.map(([value, name]) => (
                        <option key={value} value={value}>{name}</option>
                    ))}
                </select>
                <InputError message={editForm.errors[field]} className="mt-1.5" />
            </div>
        );
    };

    const submitFilter = (event) => {
        event.preventDefault();
        filterForm.get(route('admin.spmb.index'), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const resetFilter = () => {
        filterForm.setData({
            program_keahlian_id: '',
            konsentrasi_keahlian_id: '',
            status_seleksi: '',
        });
        router.get(route('admin.spmb.index'), {}, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    return (
        <DashboardLayout
            title="Manajemen SPMB"
            subtitle="Tinjau biodata calon siswa, periksa berkas, dan tetapkan hasil seleksi."
            roleLabel="Administrator"
            navigation={AdminNavigationItems('spmb')}
        >
            <Head title="Pendaftaran SPMB" />

            <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div className="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                    <div>
                        <h2 className="font-bold text-slate-900">Daftar pendaftar</h2>
                        <p className="mt-1 text-sm text-slate-500">{pendaftarans.total} pendaftaran</p>
                    </div>
                    <div className="flex flex-col gap-2 sm:items-end">
                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="rounded-xl border border-indigo-200 px-4 py-2 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-50"
                        >
                            Cetak Rekap Pendaftar
                        </button>
                        <p className="rounded-xl bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-800">
                            Tahun ajaran aktif:{' '}
                            {tahunAjaranAktif
                                ? `${tahunAjaranAktif.nama_tahun} · ${tahunAjaranAktif.semester}`
                                : 'belum ditetapkan'}
                        </p>
                    </div>
                </div>

                <form
                    onSubmit={submitFilter}
                    className="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:flex-wrap sm:items-end sm:px-7"
                >
                    <div className="min-w-52 flex-1">
                        <label htmlFor="filter-spmb-program" className="mb-1.5 block text-xs font-semibold text-slate-600">
                            Program Keahlian
                        </label>
                        <select
                            id="filter-spmb-program"
                            value={filterForm.data.program_keahlian_id}
                            onChange={(event) => {
                                filterForm.setData('program_keahlian_id', event.target.value);
                                filterForm.setData('konsentrasi_keahlian_id', '');
                            }}
                            className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Semua Program</option>
                            {programKeahlians.map((program) => (
                                <option key={program.id} value={program.id}>{program.nama_jurusan}</option>
                            ))}
                        </select>
                    </div>
                    <div className="min-w-52 flex-1">
                        <label htmlFor="filter-spmb-konsentrasi" className="mb-1.5 block text-xs font-semibold text-slate-600">
                            Konsentrasi Keahlian
                        </label>
                        <select
                            id="filter-spmb-konsentrasi"
                            value={filterForm.data.konsentrasi_keahlian_id}
                            onChange={(event) => filterForm.setData('konsentrasi_keahlian_id', event.target.value)}
                            disabled={!selectedFilterProgram}
                            className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-slate-100"
                        >
                            <option value="">Semua Konsentrasi</option>
                            {(selectedFilterProgram?.konsentrasi_keahlians ?? []).map((concentration) => (
                                <option key={concentration.id} value={concentration.id}>
                                    {concentration.nama_konsentrasi}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="min-w-40 flex-1">
                        <label htmlFor="filter-spmb-status" className="mb-1.5 block text-xs font-semibold text-slate-600">
                            Status Seleksi
                        </label>
                        <select
                            id="filter-spmb-status"
                            value={filterForm.data.status_seleksi}
                            onChange={(event) => filterForm.setData('status_seleksi', event.target.value)}
                            className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Semua</option>
                            <option value="pending">Pending</option>
                            <option value="diterima">Diterima</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                    </div>
                    <button
                        type="submit"
                        disabled={filterForm.processing}
                        className="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700 disabled:opacity-60"
                    >
                        Terapkan
                    </button>
                    <button
                        type="button"
                        onClick={resetFilter}
                        className="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                    >
                        Reset
                    </button>
                </form>

                <div className="w-full overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-100 text-left">
                        <thead className="bg-slate-50">
                            <tr>
                                {['No. Pendaftaran', 'Calon Siswa', 'Biodata', 'Asal Sekolah', 'Program / Konsentrasi', 'Berkas', 'Status', 'Aksi'].map((label) => (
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
                            {pendaftarans.data.length === 0 ? (
                                <tr>
                                    <td colSpan="8" className="px-5 py-12 text-center text-sm text-slate-500">
                                        Belum ada pendaftaran SPMB.
                                    </td>
                                </tr>
                            ) : pendaftarans.data.map((pendaftaran) => (
                                <tr key={pendaftaran.id} className="hover:bg-slate-50/70">
                                    <td className="whitespace-nowrap px-5 py-4 font-mono text-xs font-semibold text-slate-700 sm:px-7">
                                        {pendaftaran.no_pendaftaran}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4">
                                        <p className="text-sm font-semibold text-slate-900">
                                            {pendaftaran.user?.siswa?.nama_lengkap ?? pendaftaran.user?.name ?? '—'}
                                        </p>
                                        <p className="mt-1 text-xs text-slate-500">
                                            NIK {pendaftaran.user?.nik ?? 'belum lengkap'}
                                        </p>
                                        {pendaftaran.user?.email && (
                                            <p className="mt-1 text-xs text-slate-500">
                                                {pendaftaran.user.email}
                                            </p>
                                        )}
                                        <p className="mt-1 text-xs text-slate-500">
                                            Username {pendaftaran.user?.username ?? 'belum tersedia'}
                                        </p>
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4">
                                        <button
                                            type="button"
                                            onClick={() => setViewingPendaftaran(pendaftaran)}
                                            className="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-50"
                                        >
                                            Lihat Biodata
                                        </button>
                                    </td>
                                    <td className="max-w-56 px-5 py-4 text-sm text-slate-600">
                                        {pendaftaran.sekolah_asal ?? pendaftaran.asal_sekolah}
                                    </td>
                                    <td className="px-5 py-4 text-sm text-slate-600">
                                        <p className="font-medium text-slate-800">
                                            {pendaftaran.program_keahlian?.nama_jurusan ?? '—'}
                                        </p>
                                        <p className="mt-1 text-xs text-slate-500">
                                            {pendaftaran.konsentrasi_keahlian?.nama_konsentrasi ?? 'Konsentrasi belum dipilih'}
                                        </p>
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4">
                                        <div className="flex flex-col items-start gap-1">
                                            {pendaftaran.berkas?.length > 0 && (
                                                <a
                                                    href={route('admin.spmb.berkas-pdf', pendaftaran.id)}
                                                    className="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-50"
                                                >
                                                    Unduh Berkas PDF ({pendaftaran.berkas.length})
                                                </a>
                                            )}
                                            {pendaftaran.berkas_path && (
                                                <a
                                                    href={route('admin.spmb.berkas', pendaftaran.id)}
                                                    className="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100"
                                                >
                                                    Berkas lama
                                                </a>
                                            )}
                                            {!pendaftaran.berkas?.length && !pendaftaran.berkas_path && (
                                                <span className="text-xs text-slate-400">Belum diunggah</span>
                                            )}
                                        </div>
                                    </td>
                                    <td className="min-w-60 px-5 py-4">
                                        <div className="flex flex-col gap-2">
                                            {(pendaftaran.target_options ?? []).map((target) => (
                                                <div key={`${target.unit}-${target.no_pendaftaran}`} className="rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                                    <p className="text-xs font-semibold text-slate-800">{target.unit_label}</p>
                                                    <p className="mt-1 break-all font-mono text-[11px] text-slate-500">{target.no_pendaftaran}</p>
                                                    <div className="mt-1.5 flex flex-wrap items-center gap-2">
                                                        <SelectionBadge status={target.status_seleksi} />
                                                        {target.kelas && <span className="text-xs text-slate-500">Kelas {target.kelas}</span>}
                                                    </div>
                                                </div>
                                            ))}
                                            <span className="sr-only">Status keseluruhan: {selectionLabels[pendaftaran.status_seleksi]}</span>
                                        </div>
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-4 sm:px-7">
                                        <div className="flex flex-col items-end gap-1">
                                            {(pendaftaran.target_options ?? []).map((target) => target.status_seleksi === 'pending' ? (
                                                <div key={`${target.unit}-${target.no_pendaftaran}`} className="flex items-center justify-end gap-1">
                                                    <span className="mr-1 max-w-28 truncate text-right text-[11px] text-slate-500">
                                                        {target.unit_label}
                                                    </span>
                                                    <button
                                                        type="button"
                                                        disabled={target.unit === 'smk' && eligibleClassesFor(pendaftaran).length === 0}
                                                        title={target.unit === 'smk' && eligibleClassesFor(pendaftaran).length === 0
                                                            ? 'Belum ada kelas yang cocok pada tahun ajaran aktif maupun semester lain dalam tahun ajaran yang sama.'
                                                            : undefined}
                                                        onClick={() => openAcceptModal(pendaftaran, target)}
                                                        className="rounded-lg px-2 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-50"
                                                    >
                                                        Terima
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => setRejectingPendaftaran({ pendaftaran, target })}
                                                        className="rounded-lg px-2 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-50"
                                                    >
                                                        Tolak
                                                    </button>
                                                </div>
                                            ) : null)}
                                            <div className="flex justify-end gap-1">
                                                <button
                                                    type="button"
                                                    onClick={() => openEditModal(pendaftaran)}
                                                    className="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-50"
                                                >
                                                    Edit
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => deletePendaftaran(pendaftaran)}
                                                    className="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-50"
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <div className="border-t border-slate-100 px-5 py-4 sm:px-7">
                    <AdminPagination links={pendaftarans.links} />
                </div>
            </section>

            <AdminResourceModal
                show={Boolean(viewingPendaftaran)}
                title="Biodata Pendaftar"
                description="Data identitas yang dikirim calon siswa."
                processing={false}
                submitLabel="Tutup"
                onClose={() => setViewingPendaftaran(null)}
                onSubmit={(event) => {
                    event.preventDefault();
                    setViewingPendaftaran(null);
                }}
            >
                {viewingPendaftaran && (() => {
                    const student = viewingPendaftaran.user?.siswa;
                    const programLabels = {
                        reguler: 'Reguler · Tanpa potongan SPP program',
                        santri_internal: 'Mondok di PP Al Fiel · Bebas SPP',
                        santri_eksternal: 'Santri di luar PP Al Fiel · Potongan SPP 30%',
                    };
                    const details = [
                        ['Nama Lengkap', student?.nama_lengkap],
                        ['NIK', viewingPendaftaran.user?.nik],
                        ['NISN', viewingPendaftaran.nisn ?? student?.nisn],
                        ['Target Pendaftaran', (viewingPendaftaran.target_options ?? []).map((target) => (
                            `${target.unit_label} · ${target.no_pendaftaran} · ${selectionLabels[target.status_seleksi] ?? target.status_seleksi} · ${target.kategori_daftar_ulang === 'pondok_pesantren_al_fiel_kesugihan' ? 'Pondok Pesantren Al Fiel Kesugihan' : 'Reguler'}`
                        )).join('\n')],
                        ['Kategori Daftar Ulang', viewingPendaftaran.kategori_daftar_ulang === 'pondok_pesantren_al_fiel_kesugihan'
                            ? 'Pondok Pesantren Al Fiel Kesugihan'
                            : 'Reguler'],
                        ['No. WhatsApp Wali', student?.no_wa_wali],
                        ['Tempat, Tanggal Lahir', [viewingPendaftaran.tempat_lahir, viewingPendaftaran.tanggal_lahir?.slice(0, 10)].filter(Boolean).join(', ')],
                        ['Jenis Kelamin', viewingPendaftaran.jenis_kelamin],
                        ['Agama', viewingPendaftaran.agama],
                        ['Status Keluarga / Anak Ke', [viewingPendaftaran.status_keluarga, viewingPendaftaran.anak_ke].filter(Boolean).join(' / ')],
                        ['Alamat Murid', viewingPendaftaran.alamat_murid],
                        ['Telepon Rumah', viewingPendaftaran.telepon_rumah],
                        ['Sekolah Asal', viewingPendaftaran.sekolah_asal ?? viewingPendaftaran.asal_sekolah],
                        ['Program Keahlian', viewingPendaftaran.program_keahlian?.nama_jurusan],
                        ['Konsentrasi Keahlian', viewingPendaftaran.konsentrasi_keahlian?.nama_konsentrasi],
                        ['Status Mondok / Program', programLabels[viewingPendaftaran.tipe_program] ?? 'Reguler · Tanpa potongan SPP program'],
                        ['Kategori Beasiswa', viewingPendaftaran.kategori_beasiswa?.nama_beasiswa],
                        ['Ukuran Seragam', viewingPendaftaran.ukuran_seragam],
                        ['Nama Ayah / Pekerjaan', [viewingPendaftaran.nama_ayah, viewingPendaftaran.pekerjaan_ayah].filter(Boolean).join(' / ')],
                        ['Nama Ibu / Pekerjaan', [viewingPendaftaran.nama_ibu, viewingPendaftaran.pekerjaan_ibu].filter(Boolean).join(' / ')],
                        ['Alamat Orang Tua', viewingPendaftaran.alamat_ortu],
                        ['Telepon Orang Tua', viewingPendaftaran.telepon_ortu],
                        ['Nama Wali / Pekerjaan', [viewingPendaftaran.nama_wali, viewingPendaftaran.pekerjaan_wali].filter(Boolean).join(' / ')],
                        ['Alamat Wali', viewingPendaftaran.alamat_wali],
                        ['Telepon Wali', viewingPendaftaran.telepon_wali],
                    ];

                    return (
                        <div className="flex flex-col gap-4">
                            {fotoSiswaUrls[viewingPendaftaran.id] && (
                                <img
                                    src={fotoSiswaUrls[viewingPendaftaran.id]}
                                    alt={`Pas foto ${student?.nama_lengkap ?? 'calon siswa'}`}
                                    className="h-32 w-24 rounded-lg border border-slate-200 object-cover"
                                />
                            )}
                            {viewingPendaftaran.berkas?.length > 0 && (
                                <section>
                                    <h3 className="mb-2 text-sm font-bold text-slate-800">
                                        Dokumentasi &amp; Berkas Persyaratan Foto
                                    </h3>
                                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                        {viewingPendaftaran.berkas.map((berkas) => (
                                            <a
                                                key={berkas.id}
                                                href={berkas.url}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="overflow-hidden rounded-xl border border-slate-200 bg-white"
                                            >
                                                <img src={berkas.url} alt={berkas.caption || 'Foto berkas persyaratan'} className="h-28 w-full object-cover" />
                                                <span className="block truncate px-2 py-1.5 text-xs text-slate-600">
                                                    {berkas.caption || 'Berkas persyaratan'}
                                                </span>
                                            </a>
                                        ))}
                                    </div>
                                </section>
                            )}
                            <dl className="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                                {details.map(([label, value]) => (
                                    <div key={label} className="rounded-lg bg-slate-50 p-3">
                                        <dt className="text-xs font-semibold text-slate-500">{label}</dt>
                                        <dd className="mt-1 whitespace-pre-line text-slate-800">{value || '—'}</dd>
                                    </div>
                                ))}
                            </dl>
                        </div>
                    );
                })()}
            </AdminResourceModal>

            <AdminResourceModal
                show={Boolean(editingPendaftaran)}
                title="Edit Data Pendaftar"
                description={`Perbarui biodata ${editingPendaftaran?.no_pendaftaran ?? ''}.`}
                processing={editForm.processing}
                submitLabel="Simpan Perubahan"
                onClose={() => setEditingPendaftaran(null)}
                onSubmit={submitEdit}
                maxWidth="2xl"
                panelClassName="max-h-[90vh]"
            >
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    {renderEditField('nama_lengkap', 'Nama Lengkap')}
                    {renderEditField('nisn', 'NISN')}
                    {renderEditField('sekolah_asal', 'Asal Sekolah')}
                    {renderEditField('no_wa_wali', 'No. WhatsApp Wali')}
                    {(editingPendaftaran?.target_options ?? [{ unit: 'smk' }]).some((target) => target.unit === 'smk') && (
                        <>
                            <div>
                                <label htmlFor="spmb-edit-program" className="mb-1.5 block text-xs font-semibold text-slate-600">
                                    Program Keahlian
                                </label>
                                <select
                                    id="spmb-edit-program"
                                    value={editForm.data.program_keahlian_id}
                                    onChange={(event) => editForm.setData({
                                        ...editForm.data,
                                        program_keahlian_id: event.target.value,
                                        konsentrasi_keahlian_id: '',
                                    })}
                                    className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Pilih Program</option>
                                    {programKeahlians.map((program) => (
                                        <option key={program.id} value={program.id}>{program.nama_jurusan}</option>
                                    ))}
                                </select>
                                <InputError message={editForm.errors.program_keahlian_id} className="mt-1.5" />
                            </div>
                            <div>
                                <label htmlFor="spmb-edit-konsentrasi" className="mb-1.5 block text-xs font-semibold text-slate-600">
                                    Konsentrasi Keahlian
                                </label>
                                <select
                                    id="spmb-edit-konsentrasi"
                                    value={editForm.data.konsentrasi_keahlian_id}
                                    onChange={(event) => editForm.setData('konsentrasi_keahlian_id', event.target.value)}
                                    disabled={!editForm.data.program_keahlian_id}
                                    className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-slate-100"
                                >
                                    <option value="">Pilih Konsentrasi</option>
                                    {(programKeahlians.find(
                                        (program) => String(program.id) === String(editForm.data.program_keahlian_id),
                                    )?.konsentrasi_keahlians ?? []).map((concentration) => (
                                        <option key={concentration.id} value={concentration.id}>
                                            {concentration.nama_konsentrasi}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={editForm.errors.konsentrasi_keahlian_id} className="mt-1.5" />
                            </div>
                        </>
                    )}
                    {renderEditSelect(
                        'tipe_program',
                        'Tipe Program',
                        [
                            ['reguler', 'Reguler (Sekolah saja, tidak mondok · Tanpa potongan SPP)'],
                            ['santri_internal', 'Mondok di PP Al Fiel (Bebas SPP)'],
                            ['santri_eksternal', 'Santri di luar PP Al Fiel (Potongan SPP 30%)'],
                        ],
                        'Pilih Status Mondok / Program',
                    )}
                    {renderEditSelect(
                        'kategori_beasiswa_id',
                        'Kategori Beasiswa',
                        kategoriBeasiswas.map((kategori) => [String(kategori.id), kategori.nama_beasiswa]),
                        'Tanpa Kategori Beasiswa',
                    )}
                    {editProfileFields.map(({ field, label, type, options }) => (
                        type === 'select'
                            ? renderEditSelect(field, label, options, 'Pilih')
                            : renderEditField(field, label, type)
                    ))}
                </div>
            </AdminResourceModal>

            <AdminResourceModal
                show={Boolean(acceptingTarget)}
                title="Tetapkan penerimaan target"
                description={acceptingTarget?.target?.unit === 'smk'
                    ? `Terima di ${acceptingTarget.target.unit_label} dan pilih kelas pada tahun ajaran aktif.`
                    : `Terima target di ${acceptingTarget?.target?.unit_label ?? 'lembaga'} tanpa menetapkan kelas SMK.`}
                processing={form.processing}
                submitLabel="Terima Target"
                onClose={() => setAcceptingTarget(null)}
                onSubmit={acceptPendaftaran}
            >
                {acceptingTarget?.target?.unit === 'smk' && <div>
                    <label htmlFor="kelas-terima" className="mb-2 block text-sm font-semibold text-slate-700">
                        Kelas tujuan
                    </label>
                    <select
                        id="kelas-terima"
                        value={form.data.kelas_id}
                        onChange={(event) => form.setData('kelas_id', event.target.value)}
                        className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="">Pilih kelas</option>
                        {eligibleClassesFor(acceptingTarget?.pendaftaran).map((kelas) => (
                            <option key={kelas.id} value={kelas.id}>{kelas.nama_kelas}</option>
                        ))}
                    </select>
                    <InputError message={form.errors.kelas_id} className="mt-2" />
                    {acceptingTarget?.pendaftaran?.program_keahlian_id && eligibleClassesFor(acceptingTarget.pendaftaran).length === 0 && (
                        <p className="mt-2 text-sm text-rose-600">
                            Belum ada kelas pada tahun ajaran aktif yang sesuai. Atur Program dan Konsentrasi pada menu Kelas terlebih dahulu.
                        </p>
                    )}
                </div>}
                <div className="mt-4">
                    <label htmlFor="kategori-daftar-ulang-terima" className="mb-2 block text-sm font-semibold text-slate-700">
                        Kategori daftar ulang
                    </label>
                    <select
                        id="kategori-daftar-ulang-terima"
                        value={form.data.kategori_daftar_ulang}
                        onChange={(event) => form.setData('kategori_daftar_ulang', event.target.value)}
                        className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="reguler">Reguler</option>
                        <option value="pondok_pesantren_al_fiel_kesugihan">Pondok Pesantren Al Fiel Kesugihan</option>
                    </select>
                    <InputError message={form.errors.kategori_daftar_ulang} className="mt-2" />
                </div>
            </AdminResourceModal>

            <AdminDeleteModal
                show={Boolean(rejectingPendaftaran)}
                title="Tolak pendaftaran?"
                description={rejectingPendaftaran
                    ? `Tolak target ${rejectingPendaftaran.target.unit_label} untuk ${rejectingPendaftaran.pendaftaran.user?.siswa?.nama_lengkap ?? rejectingPendaftaran.pendaftaran.user?.name ?? 'pendaftar'}?`
                    : 'Status target seleksi akan ditandai sebagai ditolak.'}
                confirmLabel="Ya, tolak"
                processing={rejectForm.processing}
                onClose={() => setRejectingPendaftaran(null)}
                onConfirm={rejectPendaftaran}
            />
            <SpmbApplicantReportDocument
                settings={pengaturanSekolah}
                pendaftarans={printPendaftarans}
            />
        </DashboardLayout>
    );
}
