import AdminNavigationItems from '@/Components/AdminNavigationItems';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';

const attendanceStatuses = [
    { value: 'H', label: 'Hadir' },
    { value: 'S', label: 'Sakit' },
    { value: 'I', label: 'Izin' },
    { value: 'A', label: 'Alfa' },
];

function localDateString() {
    const date = new Date();
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

function normalizeAttendance(presensi, siswas) {
    return Object.fromEntries(siswas.map((siswa) => {
        const saved = presensi?.[siswa.id];

        return [
            siswa.id,
            {
                status: saved?.status ?? 'H',
                keterangan: saved?.keterangan ?? '',
            },
        ];
    }));
}

export default function PresensiHarianKelasIndex({
    isAdmin = false,
    kelasOptions = [],
    kelas = null,
    siswas = [],
    presensi = {},
    tanggal = '',
    tahunAjaran = null,
}) {
    const [selectedDate, setSelectedDate] = useState(tanggal || localDateString());
    const [attendance, setAttendance] = useState(() => normalizeAttendance(presensi, siswas));
    const [saving, setSaving] = useState(false);
    const [errorMessage, setErrorMessage] = useState('');
    const [successMessage, setSuccessMessage] = useState('');
    const classOptions = useMemo(
        () => (Array.isArray(kelasOptions) ? kelasOptions : []),
        [kelasOptions],
    );
    const students = useMemo(
        () => (Array.isArray(siswas) ? siswas : []),
        [siswas],
    );

    useEffect(() => {
        setSelectedDate(tanggal || localDateString());
    }, [tanggal]);

    useEffect(() => {
        setAttendance(normalizeAttendance(presensi, students));
    }, [presensi, students]);

    const indexRoute = isAdmin
        ? 'admin.presensi-harian-kelas.index'
        : 'guru.presensi-harian-kelas.index';
    const storeRoute = isAdmin
        ? 'admin.presensi-harian-kelas.store'
        : 'guru.presensi-harian-kelas.store';

    const reload = (nextFilters) => {
        router.get(route(indexRoute), nextFilters, {
            preserveScroll: true,
            replace: true,
        });
    };

    const changeDate = (event) => {
        const nextDate = event.target.value;
        setSelectedDate(nextDate);
        setErrorMessage('');
        setSuccessMessage('');
        reload({
            kelas_id: kelas?.id,
            tanggal: nextDate,
        });
    };

    const changeClass = (event) => {
        setErrorMessage('');
        setSuccessMessage('');
        reload({
            kelas_id: event.target.value,
            tanggal: selectedDate,
        });
    };

    const updateStatus = (studentId, status) => {
        setAttendance((current) => ({
            ...current,
            [studentId]: {
                status,
                keterangan: status === 'H' ? '' : (current[studentId]?.keterangan ?? ''),
            },
        }));
        setSuccessMessage('');
    };

    const updateNote = (studentId, keterangan) => {
        setAttendance((current) => ({
            ...current,
            [studentId]: {
                status: current[studentId]?.status ?? 'H',
                keterangan,
            },
        }));
        setSuccessMessage('');
    };

    const setAllPresent = () => {
        setAttendance(Object.fromEntries(students.map((siswa) => [
            siswa.id,
            { status: 'H', keterangan: '' },
        ])));
        setSuccessMessage('');
    };

    const saveAttendance = async (event) => {
        event.preventDefault();
        if (!kelas?.id || !selectedDate || students.length === 0) {
            return;
        }

        setSaving(true);
        setErrorMessage('');
        setSuccessMessage('');

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
            const response = await fetch(route(storeRoute), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    kelas_id: kelas.id,
                    tanggal: selectedDate,
                    presensi: students.map((siswa) => ({
                        siswa_id: siswa.id,
                        status: attendance[siswa.id]?.status ?? 'H',
                        keterangan: attendance[siswa.id]?.keterangan?.trim() || null,
                    })),
                }),
            });
            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message ?? 'Presensi harian kelas gagal disimpan.');
            }

            setSuccessMessage(data.message ?? 'Presensi harian kelas berhasil disimpan.');
        } catch (error) {
            setErrorMessage(error.message ?? 'Presensi harian kelas gagal disimpan.');
        } finally {
            setSaving(false);
        }
    };

    const navigation = isAdmin
        ? AdminNavigationItems('administrasi-kelas')
        : roleNavigationItems('guru', 'presensi-harian-kelas', {
            isWaliKelas: true,
            waliKelasName: kelas?.wali_kelas?.nama_lengkap ?? '',
        });

    return (
        <DashboardLayout
            title="Presensi Harian Kelas"
            subtitle="Catat kehadiran harian siswa pada kelas binaan."
            roleLabel={isAdmin ? 'Administrator' : 'Wali Kelas'}
            navigation={navigation}
        >
            <Head title="Presensi Harian Kelas" />

            <div className="space-y-6">
                <section className="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div className="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                        <div>
                            <p className="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">
                                Presensi harian
                            </p>
                            <h2 className="mt-1 text-lg font-bold text-slate-900">
                                {kelas?.nama_kelas ?? 'Kelas belum dipilih'}
                            </h2>
                            <p className="mt-1 text-sm text-slate-500">
                                {tahunAjaran
                                    ? `${tahunAjaran.nama_tahun} · ${tahunAjaran.semester}`
                                    : 'Tahun ajaran belum tersedia'}
                            </p>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            {isAdmin && (
                                <label className="block text-sm font-semibold text-slate-700">
                                    Pilih kelas
                                    <select
                                        value={kelas?.id ?? ''}
                                        onChange={changeClass}
                                        className="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        {classOptions.map((option) => (
                                            <option key={option.id} value={option.id}>
                                                {option.nama_kelas}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                            )}
                            <label className="block text-sm font-semibold text-slate-700">
                                Tanggal
                                <input
                                    type="date"
                                    required
                                    value={selectedDate}
                                    onChange={changeDate}
                                    className="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </label>
                        </div>
                    </div>
                </section>

                <form onSubmit={saveAttendance} className="space-y-5">
                    {errorMessage && (
                        <p role="alert" className="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
                            {errorMessage}
                        </p>
                    )}
                    {successMessage && (
                        <p role="status" className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                            {successMessage}
                        </p>
                    )}

                    <section className="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                        <div className="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                            <div>
                                <h3 className="text-sm font-bold text-slate-900">Daftar siswa aktif</h3>
                                <p className="mt-1 text-xs text-slate-500">
                                    Status default adalah Hadir jika belum ada catatan pada tanggal ini.
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={setAllPresent}
                                disabled={students.length === 0 || saving}
                                className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-100 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                Set Semua Hadir
                            </button>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-slate-100 text-left">
                                <thead className="bg-slate-50">
                                    <tr>
                                        <th className="w-14 px-4 py-3 text-center text-xs font-semibold uppercase text-slate-500">No.</th>
                                        <th className="px-4 py-3 text-xs font-semibold uppercase text-slate-500">Siswa</th>
                                        <th className="px-4 py-3 text-xs font-semibold uppercase text-slate-500">Status</th>
                                        <th className="px-4 py-3 text-xs font-semibold uppercase text-slate-500">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {students.map((siswa, index) => {
                                        const studentAttendance = attendance[siswa.id] ?? {
                                            status: 'H',
                                            keterangan: '',
                                        };

                                        return (
                                            <tr key={siswa.id}>
                                                <td className="px-4 py-3 text-center text-sm text-slate-500">{index + 1}</td>
                                                <td className="px-4 py-3">
                                                    <p className="text-sm font-semibold text-slate-800">{siswa.nama_lengkap}</p>
                                                    <p className="text-xs text-slate-500">NISN: {siswa.nisn || '—'}</p>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <div className="flex flex-wrap gap-2">
                                                        {attendanceStatuses.map((status) => (
                                                            <button
                                                                key={status.value}
                                                                type="button"
                                                                aria-label={`${status.label} untuk ${siswa.nama_lengkap}`}
                                                                aria-pressed={studentAttendance.status === status.value}
                                                                onClick={() => updateStatus(siswa.id, status.value)}
                                                                className={`rounded-lg px-3 py-1.5 text-xs font-bold transition ${
                                                                    studentAttendance.status === status.value
                                                                        ? 'bg-indigo-700 text-white'
                                                                        : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                                                                }`}
                                                            >
                                                                {status.value}
                                                            </button>
                                                        ))}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <input
                                                        type="text"
                                                        maxLength="255"
                                                        value={studentAttendance.keterangan}
                                                        disabled={studentAttendance.status === 'H'}
                                                        onChange={(event) => updateNote(siswa.id, event.target.value)}
                                                        placeholder="Opsional"
                                                        className="w-full min-w-56 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-slate-100"
                                                    />
                                                </td>
                                            </tr>
                                        );
                                    })}
                                    {students.length === 0 && (
                                        <tr>
                                            <td colSpan="4" className="px-4 py-10 text-center text-sm text-slate-500">
                                                Belum ada siswa aktif pada kelas ini.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <div className="flex justify-end">
                        <button
                            type="submit"
                            disabled={saving || students.length === 0 || !kelas?.id}
                            className="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {saving ? 'Menyimpan...' : 'Simpan Presensi Harian'}
                        </button>
                    </div>
                </form>
            </div>
        </DashboardLayout>
    );
}
