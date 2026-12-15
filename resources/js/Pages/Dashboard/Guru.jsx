import { AdminResourceModal } from '@/Components/AdminResourceModal';
import DashboardKpiStrip from '@/Components/DashboardKpiStrip';
import DashboardWorkPanel from '@/Components/DashboardWorkPanel';
import GuruInputNilaiDeadlineBadge from '@/Components/GuruInputNilaiDeadlineBadge';
import InputError from '@/Components/InputError';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import StudentIdentityFields, { studentIdentityDefaults } from '@/Components/StudentIdentityFields';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

const numberFormatter = new Intl.NumberFormat('id-ID');

export default function GuruDashboard({
    guru = {},
    jadwals = [],
    jadwalHariIni = [],
    hariIni = 'hari ini',
    ujiansAktif = 0,
    bankSoalAktif = 0,
    kelasWalian = [],
    hasRaporPkl = false,
    kategoriBeasiswas = [],
}) {
    const isWaliKelas = Boolean(guru?.is_wali_kelas);
    const navigation = roleNavigationItems('guru', 'dashboard', {
        isWaliKelas,
        isKaprogPkl: Boolean(guru?.is_kaprog_konsentrasi),
        hasPklClass: hasRaporPkl,
        waliKelasName: guru?.wali_kelas_nama_kelas ?? '',
    });
    const mataPelajaranCount = new Set(
        jadwals.map((jadwal) => jadwal.mapel_id ?? jadwal.mata_pelajaran).filter(Boolean),
    ).size;
    const kelasCount = new Set(
        jadwals.map((jadwal) => jadwal.kelas_id ?? jadwal.kelas).filter(Boolean),
    ).size;
    const jumlahSiswaWalian = Number(guru?.jumlah_siswa_walian ?? 0);
    const [selectedClassId, setSelectedClassId] = useState(String(kelasWalian[0]?.id ?? ''));
    const [editingStudent, setEditingStudent] = useState(null);
    const studentForm = useForm({
        nis: '',
        nama_lengkap: '',
        nik: '',
        email: '',
        no_wa_wali: '',
        ...studentIdentityDefaults(),
    });
    const selectedClass = kelasWalian.find(
        (kelas) => String(kelas.id) === String(selectedClassId),
    );
    const kpis = [
        {
            label: 'Kelas & Mapel Diampu',
            value: `${numberFormatter.format(kelasCount)} / ${numberFormatter.format(mataPelajaranCount)}`,
            detail: 'Jumlah kelas / mata pelajaran',
            icon: 'school',
            href: route('guru.jadwal.index'),
            tone: 'blue',
        },
        {
            label: 'Jadwal Mengajar Hari Ini',
            value: numberFormatter.format(jadwalHariIni.length),
            detail: `Jadwal hari ${hariIni}`,
            icon: 'calendar',
            href: route('guru.jadwal.index'),
            tone: 'gold',
        },
        {
            label: 'Ujian & Bank Soal',
            value: numberFormatter.format(ujiansAktif),
            detail: `${numberFormatter.format(bankSoalAktif)} soal pada ujian aktif`,
            icon: 'document',
            href: route('guru.ujian.index'),
            tone: 'blue',
        },
        ...(isWaliKelas ? [{
            label: 'Siswa Perwalian',
            value: numberFormatter.format(jumlahSiswaWalian),
            detail: `${numberFormatter.format(kelasWalian.length)} kelas wali aktif`,
            icon: 'users',
            href: route('guru.rapor-wali.index'),
            tone: 'green',
        }] : []),
    ];

    const openStudentEditor = (siswa) => {
        setEditingStudent(siswa);
        studentForm.setData({
            nis: siswa.nis ?? '',
            nisn: siswa.nisn ?? '',
            nama_lengkap: siswa.nama_lengkap ?? '',
            nik: siswa.nik ?? '',
            email: siswa.email ?? '',
            no_wa_wali: siswa.no_wa_wali ?? '',
            tempat_lahir: siswa.tempat_lahir ?? '',
            tanggal_lahir: siswa.tanggal_lahir ?? '',
            jenis_kelamin: siswa.jenis_kelamin ?? '',
            agama: siswa.agama ?? '',
            status_keluarga: siswa.status_keluarga ?? '',
            anak_ke: siswa.anak_ke ?? '',
            alamat_murid: siswa.alamat_murid ?? '',
            telepon_rumah: siswa.telepon_rumah ?? '',
            sekolah_asal: siswa.sekolah_asal ?? '',
            diterima_di_kelas: siswa.diterima_di_kelas ?? '',
            tanggal_diterima: siswa.tanggal_diterima ?? '',
            nama_ayah: siswa.nama_ayah ?? '',
            nama_ibu: siswa.nama_ibu ?? '',
            alamat_ortu: siswa.alamat_ortu ?? '',
            telepon_ortu: siswa.telepon_ortu ?? '',
            pekerjaan_ayah: siswa.pekerjaan_ayah ?? '',
            pekerjaan_ibu: siswa.pekerjaan_ibu ?? '',
            nama_wali: siswa.nama_wali ?? '',
            alamat_wali: siswa.alamat_wali ?? '',
            telepon_wali: siswa.telepon_wali ?? '',
            pekerjaan_wali: siswa.pekerjaan_wali ?? '',
            ukuran_seragam: siswa.ukuran_seragam ?? '',
            tipe_program: siswa.tipe_program ?? 'reguler',
            kategori_beasiswa_id: siswa.kategori_beasiswa_id ? String(siswa.kategori_beasiswa_id) : '',
            foto_siswa: null,
        });
        studentForm.clearErrors();
    };

    const closeStudentEditor = () => {
        setEditingStudent(null);
        studentForm.reset();
        studentForm.clearErrors();
    };

    const submitStudentEditor = (event) => {
        event.preventDefault();
        if (!selectedClass || !editingStudent) {
            return;
        }

        studentForm.put(
            route('guru.wali-kelas.siswa.update', {
                kelas: selectedClass.id,
                siswa: editingStudent.id,
            }),
            {
                preserveScroll: true,
                forceFormData: true,
                onSuccess: closeStudentEditor,
            },
        );
    };

    return (
        <DashboardLayout
            title="Dasbor Guru"
            subtitle="Jadwal mengajar, aktivitas penilaian, dan tugas perwalian."
            roleLabel={isWaliKelas ? 'Guru · Wali Kelas' : 'Guru'}
            navigation={navigation}
        >
            <Head title="Dasbor Guru" />

            <div className="flex flex-col gap-5">
                <DashboardKpiStrip items={kpis} />

                <div className="grid min-w-0 grid-cols-1 gap-5 xl:grid-cols-2">
                    <DashboardWorkPanel
                        title={`Jadwal mengajar hari ${hariIni}`}
                        description="Jadwal tahun ajaran aktif sesuai akun Anda."
                        actionHref={route('guru.jadwal.index')}
                        actionLabel="Jadwal lengkap"
                    >
                        {jadwalHariIni.length === 0 ? (
                            <p className="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-600">
                                Tidak ada jadwal mengajar hari ini.
                            </p>
                        ) : (
                            <ul className="flex flex-col divide-y divide-slate-100">
                                {jadwalHariIni.map((jadwal) => (
                                    <li key={jadwal.id} className="flex flex-col gap-3 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                                        <div className="min-w-0">
                                            <p className="font-semibold text-slate-900">
                                                {jadwal.jam_mulai}–{jadwal.jam_selesai} · {jadwal.mata_pelajaran}
                                            </p>
                                            <p className="mt-1 text-sm text-slate-600">
                                                {jadwal.kelas ? `Kelas ${jadwal.kelas}` : 'Kelas belum ditentukan'}
                                                {' · '}
                                                {jadwal.ruang ? `Ruang ${jadwal.ruang}` : 'Ruang belum ditentukan'}
                                            </p>
                                        </div>
                                        <div className="flex shrink-0 flex-wrap gap-2">
                                            <Link
                                                href={route('guru.nilai.index')}
                                                className="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-brand-blue transition hover:bg-blue-50"
                                            >
                                                Input Nilai
                                            </Link>
                                            <Link
                                                href={route('guru.jadwal.index', { jadwal_id: jadwal.id })}
                                                className="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-brand-blue transition hover:bg-blue-50"
                                            >
                                                Absensi
                                            </Link>
                                            <Link
                                                href={route('guru.ujian.index')}
                                                className="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-brand-blue transition hover:bg-blue-50"
                                            >
                                                Ujian
                                            </Link>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </DashboardWorkPanel>

                    <DashboardWorkPanel
                        title="Tugas akademik & perwalian"
                        description="Akses langsung ke pekerjaan yang perlu diselesaikan."
                    >
                        <div className="flex flex-col gap-2">
                            <GuruInputNilaiDeadlineBadge />
                            <Link
                                href={route('guru.nilai.index')}
                                className="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3.5 py-3 transition hover:border-blue-200 hover:bg-blue-50/60"
                            >
                                <span>
                                    <span className="block text-sm font-semibold text-slate-900">Input Nilai</span>
                                    <span className="mt-0.5 block text-xs text-slate-600">Perbarui nilai siswa pada kelas dan mapel yang diampu.</span>
                                </span>
                                <span className="text-brand-blue" aria-hidden="true">→</span>
                            </Link>
                            <Link
                                href={route('guru.hasil-ujian.index')}
                                className="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3.5 py-3 transition hover:border-blue-200 hover:bg-blue-50/60"
                            >
                                <span>
                                    <span className="block text-sm font-semibold text-slate-900">Monitoring &amp; Hasil Ujian</span>
                                    <span className="mt-0.5 block text-xs text-slate-600">Tinjau pengerjaan dan tindak lanjut penilaian.</span>
                                </span>
                                <span className="text-brand-blue" aria-hidden="true">→</span>
                            </Link>
                            <Link
                                href={route('guru.ujian.index')}
                                className="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3.5 py-3 transition hover:border-blue-200 hover:bg-blue-50/60"
                            >
                                <span>
                                    <span className="block text-sm font-semibold text-slate-900">Ujian &amp; Bank Soal</span>
                                    <span className="mt-0.5 block text-xs text-slate-600">
                                        {numberFormatter.format(ujiansAktif)} ujian aktif · {numberFormatter.format(bankSoalAktif)} soal.
                                    </span>
                                </span>
                                <span className="text-brand-blue" aria-hidden="true">→</span>
                            </Link>

                            {isWaliKelas && (
                                <div className="mt-2 border-t border-slate-100 pt-4">
                                    <div className="mb-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <h3 className="text-sm font-bold text-slate-900">Rapor kelas wali</h3>
                                            <p className="mt-0.5 text-xs text-slate-600">
                                                {numberFormatter.format(jumlahSiswaWalian)} siswa perwalian.
                                            </p>
                                        </div>
                                        <div className="flex flex-wrap gap-2">
                                            <Link
                                                href={route('guru.rapor-wali.index')}
                                                className="inline-flex min-h-11 items-center rounded-lg bg-brand-blue px-3 py-2 text-xs font-semibold text-white transition hover:bg-brand-navy focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2"
                                            >
                                                Rapor Umum
                                            </Link>
                                            <Link
                                                href={route('walikelas.rapor-pesantren.index')}
                                                className="inline-flex min-h-11 items-center rounded-lg border border-brand-blue px-3 py-2 text-xs font-semibold text-brand-blue transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2"
                                            >
                                                Rapor Kepesantrenan
                                            </Link>
                                            {hasRaporPkl && (
                                                <Link
                                                    href={route('walikelas.rapor-pkl.index')}
                                                    className="inline-flex min-h-11 items-center rounded-lg border border-amber-500 bg-amber-50 px-3 py-2 text-xs font-semibold text-brand-navy transition hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2"
                                                >
                                                    Cetak Rapor PKL
                                                </Link>
                                            )}
                                        </div>

                                        {isWaliKelas && (
                                            <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                                                <div className="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                                                    <div>
                                                        <h2 className="text-base font-bold text-slate-900">Data Siswa Perwalian</h2>
                                                        <p className="mt-1 text-sm text-slate-600">Periksa dan perbaiki data siswa pada kelas yang Anda wali.</p>
                                                    </div>
                                                    {kelasWalian.length > 1 && (
                                                        <select
                                                            value={selectedClassId}
                                                            onChange={(event) => setSelectedClassId(event.target.value)}
                                                            className="rounded-xl border-slate-300 text-sm"
                                                        >
                                                            {kelasWalian.map((kelas) => (
                                                                <option key={kelas.id} value={kelas.id}>{kelas.nama_kelas}</option>
                                                            ))}
                                                        </select>
                                                    )}
                                                </div>
                                                <div className="w-full overflow-x-auto">
                                                    <table className="min-w-full divide-y divide-slate-100 text-left">
                                                        <thead className="bg-slate-50">
                                                            <tr>
                                                                {['Nama Siswa', 'NIS', 'NISN', 'Kontak Wali', 'Aksi'].map((label) => (
                                                                    <th key={label} className="whitespace-nowrap px-5 py-3 text-xs font-semibold uppercase text-slate-500 sm:px-7">{label}</th>
                                                                ))}
                                                            </tr>
                                                        </thead>
                                                        <tbody className="divide-y divide-slate-100">
                                                            {(selectedClass?.siswas ?? []).length === 0 ? (
                                                                <tr>
                                                                    <td colSpan="5" className="px-5 py-10 text-center text-sm text-slate-500">
                                                                        Belum ada siswa aktif pada kelas ini.
                                                                    </td>
                                                                </tr>
                                                            ) : selectedClass.siswas.map((siswa) => (
                                                                <tr key={siswa.id} className="hover:bg-slate-50/70">
                                                                    <td className="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-900 sm:px-7">{siswa.nama_lengkap}</td>
                                                                    <td className="whitespace-nowrap px-5 py-4 text-sm text-slate-700">{siswa.nis || '—'}</td>
                                                                    <td className="whitespace-nowrap px-5 py-4 text-sm text-slate-700">{siswa.nisn || '—'}</td>
                                                                    <td className="whitespace-nowrap px-5 py-4 text-sm text-slate-700">{siswa.no_wa_wali || '—'}</td>
                                                                    <td className="whitespace-nowrap px-5 py-4 sm:px-7">
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => openStudentEditor(siswa)}
                                                                            className="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-50"
                                                                        >
                                                                            Edit
                                                                        </button>
                                                                    </td>
                                                                </tr>
                                                            ))}
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </section>
                                        )}
                                    </div>

                                    <AdminResourceModal
                                        show={Boolean(editingStudent)}
                                        title="Edit Data Siswa"
                                        description={selectedClass ? `Kelas ${selectedClass.nama_kelas}. Perubahan tidak memindahkan siswa ke kelas lain.` : ''}
                                        processing={studentForm.processing}
                                        submitLabel="Simpan Data"
                                        onClose={closeStudentEditor}
                                        onSubmit={submitStudentEditor}
                                        maxWidth="4xl"
                                    >
                                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                            <div>
                                                <label htmlFor="wali-nis" className="mb-2 block text-sm font-semibold text-slate-700">NIS</label>
                                                <input
                                                    id="wali-nis"
                                                    value={studentForm.data.nis}
                                                    onChange={(event) => studentForm.setData('nis', event.target.value)}
                                                    className="block w-full rounded-xl border-slate-300 text-sm"
                                                />
                                                <InputError message={studentForm.errors.nis} className="mt-2" />
                                            </div>
                                            <div>
                                                <label htmlFor="wali-nisn" className="mb-2 block text-sm font-semibold text-slate-700">NISN</label>
                                                <input
                                                    id="wali-nisn"
                                                    value={studentForm.data.nisn}
                                                    onChange={(event) => studentForm.setData('nisn', event.target.value)}
                                                    className="block w-full rounded-xl border-slate-300 text-sm"
                                                />
                                                <InputError message={studentForm.errors.nisn} className="mt-2" />
                                            </div>
                                            <div className="sm:col-span-2">
                                                <label htmlFor="wali-nama" className="mb-2 block text-sm font-semibold text-slate-700">Nama Lengkap</label>
                                                <input
                                                    id="wali-nama"
                                                    value={studentForm.data.nama_lengkap}
                                                    onChange={(event) => studentForm.setData('nama_lengkap', event.target.value)}
                                                    className="block w-full rounded-xl border-slate-300 text-sm"
                                                    required
                                                />
                                                <InputError message={studentForm.errors.nama_lengkap} className="mt-2" />
                                            </div>
                                            <div>
                                                <label htmlFor="wali-nik" className="mb-2 block text-sm font-semibold text-slate-700">NIK</label>
                                                <input
                                                    id="wali-nik"
                                                    value={studentForm.data.nik}
                                                    onChange={(event) => studentForm.setData('nik', event.target.value)}
                                                    maxLength="16"
                                                    className="block w-full rounded-xl border-slate-300 text-sm"
                                                />
                                                <InputError message={studentForm.errors.nik} className="mt-2" />
                                            </div>
                                            <div>
                                                <label htmlFor="wali-email" className="mb-2 block text-sm font-semibold text-slate-700">Email</label>
                                                <input
                                                    id="wali-email"
                                                    type="email"
                                                    value={studentForm.data.email}
                                                    onChange={(event) => studentForm.setData('email', event.target.value)}
                                                    className="block w-full rounded-xl border-slate-300 text-sm"
                                                />
                                                <InputError message={studentForm.errors.email} className="mt-2" />
                                            </div>
                                            <div className="sm:col-span-2">
                                                <label htmlFor="wali-no-wa" className="mb-2 block text-sm font-semibold text-slate-700">No. WhatsApp Wali</label>
                                                <input
                                                    id="wali-no-wa"
                                                    value={studentForm.data.no_wa_wali}
                                                    onChange={(event) => studentForm.setData('no_wa_wali', event.target.value)}
                                                    className="block w-full rounded-xl border-slate-300 text-sm"
                                                />
                                                <InputError message={studentForm.errors.no_wa_wali} className="mt-2" />
                                            </div>
                                        </div>

                                        <StudentIdentityFields
                                            form={studentForm}
                                            kategoriBeasiswas={kategoriBeasiswas}
                                            includeAdmissionFields
                                        />
                                    </AdminResourceModal>
                                    <ul className="flex flex-col gap-2">
                                        {kelasWalian.map((kelas) => (
                                            <li key={kelas.nama_kelas} className="rounded-xl bg-slate-50 px-3 py-2.5">
                                                <div className="flex items-center justify-between gap-3">
                                                    <span className="text-sm font-semibold text-slate-800">{kelas.nama_kelas}</span>
                                                    <span className="tabular-nums text-xs text-slate-600">{kelas.jumlah_siswa} siswa</span>
                                                </div>
                                                <div className="mt-2 flex items-center justify-between gap-3 text-xs">
                                                    <span className="text-slate-600">Catatan rapor terisi</span>
                                                    <span className="font-semibold text-slate-800">
                                                        {kelas.jumlah_catatan_rapor}/{kelas.jumlah_siswa}
                                                    </span>
                                                </div>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            )}
                        </div>
                    </DashboardWorkPanel>
                </div>
            </div>
        </DashboardLayout>
    );
}
