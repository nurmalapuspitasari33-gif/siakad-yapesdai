import { AdminResourceModal } from '@/Components/AdminResourceModal';
import DashboardKpiStrip from '@/Components/DashboardKpiStrip';
import DashboardMenuGrid from '@/Components/DashboardMenuGrid';
import DashboardWorkPanel from '@/Components/DashboardWorkPanel';
import InputError from '@/Components/InputError';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import StudentIdentityFields, { studentIdentityDefaults } from '@/Components/StudentIdentityFields';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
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
    const { auth = {}, roleCapabilities = {} } = usePage().props;
    const isWaliKelas = Boolean(roleCapabilities.is_wali_kelas ?? guru?.is_wali_kelas);
    const navigation = roleNavigationItems(auth?.user?.role ?? 'guru', 'dashboard', {
        ...roleCapabilities,
        isWaliKelas,
        isKaprogPkl: Boolean(roleCapabilities.is_kaprog_pkl ?? guru?.is_kaprog_konsentrasi),
        is_kaprog_kepesantrenan: auth?.user?.is_kaprog_kepesantrenan,
        canViewRekap: roleCapabilities.can_view_rekap_kehadiran,
        canAccessGuruPiket: roleCapabilities.can_access_guru_piket,
        hasGuruPiketSchedule: roleCapabilities.has_guru_piket_schedule,
        hasPklClass: Boolean(roleCapabilities.has_rapor_pkl ?? hasRaporPkl),
        waliKelasName: roleCapabilities.wali_kelas_name ?? guru?.wali_kelas_nama_kelas ?? '',
    });
    const navigationById = new Map(navigation.map((item) => [item.id, item]));
    const visibleNavigationIds = new Set(navigationById.keys());
    const mataPelajaranCount = new Set(
        jadwals.map((jadwal) => jadwal.mapel_id ?? jadwal.mata_pelajaran).filter(Boolean),
    ).size;
    const kelasCount = new Set(
        jadwals.map((jadwal) => jadwal.kelas_id ?? jadwal.kelas).filter(Boolean),
    ).size;
    const jumlahSiswaWalian = Number(guru?.jumlah_siswa_walian ?? 0);
    const jumlahCatatanRapor = kelasWalian.reduce(
        (total, kelas) => total + Number(kelas.jumlah_catatan_rapor ?? 0),
        0,
    );
    const progresRapor = jumlahSiswaWalian > 0
        ? Math.min(100, (jumlahCatatanRapor / jumlahSiswaWalian) * 100)
        : 0;
    const menuMetrics = {
        'Akademik & Ujian': `${numberFormatter.format(kelasCount)} kelas · ${numberFormatter.format(mataPelajaranCount)} mapel`,
        'Wali Kelas': `${numberFormatter.format(jumlahSiswaWalian)} siswa · ${numberFormatter.format(jumlahCatatanRapor)} catatan rapor`,
        'Guru Piket & Kehadiran': roleCapabilities.is_guru_piket_today
            ? 'Tugas piket hari ini'
            : roleCapabilities.has_guru_piket_schedule
                ? 'Jadwal piket tersedia'
                : null,
    };
    const [selectedClassId, setSelectedClassId] = useState(String(kelasWalian[0]?.id ?? ''));
    const [isStudentListOpen, setIsStudentListOpen] = useState(false);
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
    const selectedClassStudents = selectedClass?.siswas ?? [];
    const studentsMissingGuardianContact = selectedClassStudents.filter(
        (siswa) => !String(siswa.no_wa_wali ?? '').trim(),
    ).length;
    const kpis = [
        {
            label: 'Kelas & Mapel Diampu',
            value: `${numberFormatter.format(kelasCount)} / ${numberFormatter.format(mataPelajaranCount)}`,
            detail: 'Jumlah kelas / mata pelajaran',
            icon: 'school',
            href: navigationById.get('jadwal')?.href,
            tone: 'blue',
        },
        {
            label: 'Jadwal Mengajar Hari Ini',
            value: numberFormatter.format(jadwalHariIni.length),
            detail: `Jadwal hari ${hariIni}`,
            icon: 'calendar',
            href: navigationById.get('jadwal')?.href,
            tone: 'gold',
        },
        {
            label: 'Ujian & Bank Soal',
            value: numberFormatter.format(ujiansAktif),
            detail: `${numberFormatter.format(bankSoalAktif)} soal pada ujian aktif`,
            icon: 'document',
            href: navigationById.get('ujian')?.href,
            tone: 'blue',
        },
        {
            label: 'Progres Rapor Kelas Wali',
            value: isWaliKelas
                ? `${numberFormatter.format(jumlahCatatanRapor)}/${numberFormatter.format(jumlahSiswaWalian)}`
                : '—',
            detail: isWaliKelas ? 'Siswa dengan catatan rapor terisi' : 'Belum ditugaskan sebagai wali kelas',
            progress: isWaliKelas ? {
                label: `${numberFormatter.format(jumlahCatatanRapor)} dari ${numberFormatter.format(jumlahSiswaWalian)} siswa memiliki catatan rapor`,
                value: progresRapor,
                tone: 'bg-emerald-500',
            } : null,
            icon: 'document',
            href: isWaliKelas ? navigationById.get('rapor-wali')?.href : undefined,
            tone: 'green',
        },
    ];
    const quickActions = [
        { id: 'jadwal', label: 'Jadwal Mengajar' },
        { id: 'nilai', label: 'Input Nilai' },
        {
            id: isWaliKelas ? 'rapor-wali' : 'ujian',
            label: isWaliKelas ? 'Rapor Wali' : 'Ujian & Bank Soal',
        },
    ].map((action) => ({
        ...action,
        href: navigationById.get(action.id)?.href,
    })).filter((action) => action.href);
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

        studentForm.post(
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

            <div className="flex min-w-0 flex-col gap-4">
                <section className="rounded-2xl border border-indigo-100 bg-gradient-to-r from-indigo-50/90 via-white to-teal-50/70 p-4 shadow-[0_1px_2px_rgba(15,23,42,0.04)] sm:p-5">
                    <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div className="min-w-0">
                            <span className="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-white/80 px-3 py-1 text-[11px] font-semibold text-indigo-700">
                                <span className="h-1.5 w-1.5 rounded-full bg-emerald-500" />
                                Aktivitas hari ini · {hariIni}
                            </span>
                            <h2 className="mt-2 text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">
                                Ruang kerja Guru
                            </h2>
                            <p className="mt-1 text-sm text-slate-600">
                                Pantau agenda mengajar, tugas kelas, dan progres perwalian.
                            </p>
                        </div>
                        <div className="grid grid-cols-3 gap-2 lg:min-w-[24rem]">
                            {[
                                ['Jadwal', numberFormatter.format(jadwalHariIni.length)],
                                ['Kelas diampu', numberFormatter.format(kelasCount)],
                                ['Siswa perwalian', isWaliKelas ? numberFormatter.format(jumlahSiswaWalian) : '—'],
                            ].map(([label, value]) => (
                                <div key={label} className="min-w-0 rounded-xl border border-white/90 bg-white/80 px-2.5 py-2 text-center">
                                    <p className="truncate text-[10px] font-medium text-slate-500 sm:text-xs">{label}</p>
                                    <p className="mt-0.5 text-lg font-bold tabular-nums tracking-tight text-slate-900 sm:text-xl">
                                        {value}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </div>
                    <div className="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-3">
                        {quickActions.map((action) => (
                            <Link
                                key={action.id}
                                href={action.href}
                                className="group flex min-h-11 items-center justify-between gap-3 rounded-xl border border-white/90 bg-white/80 px-3.5 py-2.5 text-sm font-semibold text-slate-700 transition-all duration-150 hover:-translate-y-0.5 hover:border-indigo-200 hover:bg-white hover:text-indigo-700 hover:shadow-sm active:scale-[0.98]"
                            >
                                <span className="truncate">{action.label}</span>
                                <span className="shrink-0 text-indigo-600 transition-transform group-hover:translate-x-0.5" aria-hidden="true">→</span>
                            </Link>
                        ))}
                    </div>
                </section>
                <DashboardKpiStrip items={kpis} compact />
                <DashboardMenuGrid
                    navigation={navigation}
                    metrics={menuMetrics}
                    title="Pusat Menu Guru"
                />

                <div className="grid min-w-0 grid-cols-1 items-stretch gap-4 xl:grid-cols-2">
                    <DashboardWorkPanel
                        title="Jadwal Mengajar Hari Ini"
                        description={`Jadwal tahun ajaran aktif · ${hariIni}.`}
                        actionHref={navigationById.get('jadwal')?.href}
                        actionLabel="Jadwal lengkap"
                        className="flex h-full flex-col"
                        contentClassName="flex flex-1 flex-col"
                    >
                        {jadwalHariIni.length === 0 ? (
                            <p className="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-600">
                                Tidak ada jadwal mengajar hari ini.
                            </p>
                        ) : (
                            <ul className="flex flex-col divide-y divide-slate-100">
                                {jadwalHariIni.map((jadwal) => (
                                    <li key={jadwal.id} className="grid min-w-0 grid-cols-[4.25rem_minmax(0,1fr)] gap-x-3 gap-y-2.5 py-3 first:pt-0 last:pb-0">
                                        <div className="flex flex-col items-center justify-center rounded-xl bg-blue-50 px-1.5 py-2 text-center">
                                            <span className="text-xs font-bold tabular-nums text-brand-navy">{jadwal.jam_mulai}</span>
                                            <span className="text-[10px] tabular-nums text-slate-500">{jadwal.jam_selesai}</span>
                                        </div>
                                        <div className="min-w-0 border-l-2 border-blue-100 py-0.5 pl-3">
                                            <p className="break-words text-sm font-semibold leading-5 text-slate-900">
                                                {jadwal.mata_pelajaran}
                                            </p>
                                            <p className="mt-1 text-xs leading-4 text-slate-600">
                                                {jadwal.kelas ? `Kelas ${jadwal.kelas}` : 'Kelas belum ditentukan'}
                                                {' · '}
                                                {jadwal.ruang ? `Ruang ${jadwal.ruang}` : 'Ruang belum ditentukan'}
                                            </p>
                                        </div>
                                        <div className="col-span-2 flex flex-wrap gap-2">
                                            {visibleNavigationIds.has('nilai') && (
                                                <Link
                                                    href={navigationById.get('nilai').href}
                                                    className="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-brand-blue transition hover:bg-blue-50"
                                                >
                                                    Input Nilai
                                                </Link>
                                            )}
                                            {navigationById.get('jadwal')?.href === route('guru.jadwal.index') && (
                                                <Link
                                                    href={route('guru.jadwal.index', { jadwal_id: jadwal.id })}
                                                    className="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-brand-blue transition hover:bg-blue-50"
                                                >
                                                    Absensi
                                                </Link>
                                            )}
                                            {visibleNavigationIds.has('ujian') && (
                                                <Link
                                                    href={navigationById.get('ujian').href}
                                                    className="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-brand-blue transition hover:bg-blue-50"
                                                >
                                                    Ujian
                                                </Link>
                                            )}
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </DashboardWorkPanel>

                    <DashboardWorkPanel
                        title="Status Wali Kelas"
                        description="Ringkasan perwalian dan progres catatan rapor."
                        className="flex h-full flex-col"
                        contentClassName="flex flex-1 flex-col"
                    >
                        <div className="flex flex-1 flex-col gap-3">
                            <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                                <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${
                                    isWaliKelas ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'
                                }`}>
                                    {isWaliKelas ? 'Wali Kelas Aktif' : 'Belum ditugaskan sebagai wali'}
                                </span>
                                {isWaliKelas && (
                                    <span className="text-xs font-semibold text-slate-700">
                                        {numberFormatter.format(kelasWalian.length)} kelas · {numberFormatter.format(jumlahSiswaWalian)} siswa
                                    </span>
                                )}
                            </div>
                            {isWaliKelas && (
                                <>
                                    <div className="rounded-xl border border-emerald-100 bg-emerald-50/60 px-3.5 py-3">
                                        <div className="flex items-center justify-between gap-3 text-sm">
                                            <span className="font-medium text-slate-700">Catatan rapor terisi</span>
                                            <span className="shrink-0 font-bold tabular-nums text-slate-900">
                                                {numberFormatter.format(jumlahCatatanRapor)} dari {numberFormatter.format(jumlahSiswaWalian)}
                                            </span>
                                        </div>
                                        <div
                                            role="img"
                                            aria-label={`${jumlahCatatanRapor} dari ${jumlahSiswaWalian} catatan rapor terisi`}
                                            className="mt-2 h-2 overflow-hidden rounded-full bg-white"
                                        >
                                            <span
                                                className="block h-full rounded-full bg-emerald-500"
                                                style={{ width: `${progresRapor}%` }}
                                            />
                                        </div>
                                    </div>
                                    <div className="grid grid-cols-2 gap-2">
                                        <Link
                                            href={route('guru.rapor-wali.index')}
                                            className="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-blue px-3 py-2 text-xs font-semibold text-white transition hover:bg-brand-navy focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2"
                                        >
                                            Rapor Umum
                                        </Link>
                                        <Link
                                            href={route('walikelas.rapor-pesantren.index')}
                                            className="inline-flex min-h-11 items-center justify-center rounded-lg border border-brand-blue px-3 py-2 text-xs font-semibold text-brand-blue transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2"
                                        >
                                            Rapor Kepesantrenan
                                        </Link>
                                    </div>
                                </>
                            )}
                            {!isWaliKelas && (
                                <p className="rounded-xl border border-dashed border-slate-200 px-3.5 py-4 text-sm text-slate-500">
                                    Tidak ada kelas perwalian yang aktif.
                                </p>
                            )}
                            {isWaliKelas && (
                                <>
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
                                </>
                            )}
                        </div>
                    </DashboardWorkPanel>
                </div>

                {isWaliKelas && (
                    <section className="w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div className="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                            <div className="min-w-0">
                                <h2 className="text-base font-bold text-slate-900">Data Siswa Perwalian</h2>
                                <p className="mt-1 text-sm text-slate-600">
                                    {numberFormatter.format(selectedClassStudents.length)} siswa · {numberFormatter.format(studentsMissingGuardianContact)} belum memiliki kontak wali
                                </p>
                            </div>
                            <div className="flex flex-col gap-2 sm:flex-row">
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
                                <button
                                    type="button"
                                    aria-expanded={isStudentListOpen}
                                    aria-controls="wali-student-list"
                                    onClick={() => setIsStudentListOpen((isOpen) => !isOpen)}
                                    className="inline-flex min-h-10 items-center justify-center rounded-xl border border-blue-100 bg-blue-50/70 px-3 py-2 text-sm font-semibold text-brand-blue transition hover:border-blue-200 hover:bg-blue-50"
                                >
                                    {isStudentListOpen
                                        ? 'Sembunyikan'
                                        : `Lihat Daftar Siswa (${numberFormatter.format(selectedClassStudents.length)})`}
                                </button>
                            </div>
                        </div>
                        <div
                            id="wali-student-list"
                            hidden={!isStudentListOpen}
                            className="max-h-[65vh] w-full overflow-auto"
                        >
                            <table className="min-w-full divide-y divide-slate-100 text-left">
                                <thead className="sticky top-0 bg-slate-50">
                                    <tr>
                                        {['Nama Siswa', 'NIS', 'NISN', 'Kontak Wali', 'Aksi'].map((label) => (
                                            <th
                                                key={label}
                                                className="whitespace-nowrap px-5 py-3 text-xs font-semibold uppercase text-slate-500 sm:px-7"
                                            >
                                                {label}
                                            </th>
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
                                            <td className="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-900 sm:px-7">
                                                {siswa.nama_lengkap}
                                            </td>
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
        </DashboardLayout>
    );
}
