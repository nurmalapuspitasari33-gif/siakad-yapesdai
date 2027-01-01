import InputError from '@/Components/InputError';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { printThermalReceipt } from '@/Utils/thermalPrinter';

const inputClassName = 'block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-brand-blue focus:ring-brand-blue';
const sectionClassName = 'rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7';

const attendanceStatuses = [
    { value: 'H', label: 'Hadir' },
    { value: 'S', label: 'Sakit' },
    { value: 'I', label: 'Izin' },
    { value: 'A', label: 'Alpha' },
    { value: 'B', label: 'Bolos (pilih JP)' },
    { value: 'T', label: 'Terlambat' },
];

const weekdays = [
    ['senin', 'Senin'],
    ['selasa', 'Selasa'],
    ['rabu', 'Rabu'],
    ['kamis', 'Kamis'],
    ['jumat', 'Jumat'],
    ['sabtu', 'Sabtu'],
];

const teacherAbsenceReasons = ['Sakit', 'Izin', 'Dinas Luar', 'Cuti', 'Lainnya'];

function RoutineScheduleAssignments({ activeTerm, routineSchedules, guruOptions }) {
    const form = useForm({ hari: 'senin', guru_id: '' });
    const submit = (event) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, action: 'add' }));
        form.post(route('guru-piket.schedules.weekly.update'), {
            preserveScroll: true,
            onSuccess: () => form.setData('guru_id', ''),
        });
    };

    const removeTeacher = (day, guruId) => {
        router.post(route('guru-piket.schedules.weekly.update'), {
            hari: day,
            guru_id: guruId,
            action: 'remove',
        }, { preserveScroll: true });
    };

    return (
        <section className={sectionClassName}>
            <div className="mb-5">
                <h2 className="text-lg font-bold text-slate-900">Penugasan Guru Piket Mingguan</h2>
                <p className="mt-1 text-sm text-slate-600">
                    {activeTerm
                        ? `Semester ${activeTerm.semester} · ${activeTerm.nama_tahun}`
                        : 'Tahun ajaran aktif belum ditentukan.'}
                    {' '}Penugasan otomatis berlaku setiap pekan hingga akhir semester.
                </p>
            </div>
            <form onSubmit={submit} className="grid gap-4 sm:grid-cols-[1fr_1fr_auto]">
                <label className="block text-sm font-semibold text-slate-800">
                    Hari
                    <select
                        value={form.data.hari}
                        onChange={(event) => form.setData('hari', event.target.value)}
                        className={`${inputClassName} mt-2`}
                    >
                        {weekdays.map(([day, label]) => <option key={day} value={day}>{label}</option>)}
                    </select>
                    <InputError message={form.errors.hari} className="mt-2" />
                </label>
                <label className="block text-sm font-semibold text-slate-800">
                    Nama Guru
                    <select
                        value={form.data.guru_id}
                        onChange={(event) => form.setData('guru_id', event.target.value)}
                        className={`${inputClassName} mt-2`}
                    >
                        <option value="">Pilih guru</option>
                        {guruOptions.map((guru) => <option key={guru.id} value={guru.id}>{guru.nama_lengkap}</option>)}
                    </select>
                    <InputError message={form.errors.guru_id} className="mt-2" />
                </label>
                <button
                    type="submit"
                    disabled={form.processing || !activeTerm || !form.data.guru_id}
                    className="min-h-11 self-end rounded-lg bg-brand-blue px-4 text-sm font-semibold text-white hover:bg-brand-navy disabled:opacity-50"
                >
                    {form.processing ? 'Menyimpan...' : 'Tambah / Simpan'}
                </button>
            </form>
            <div className="mt-6 overflow-x-auto">
                <table className="min-w-full divide-y divide-slate-100 text-left text-sm">
                    <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th className="px-4 py-3">Hari</th>
                            <th className="px-4 py-3">Petugas Piket</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                        {weekdays.map(([day, label]) => (
                            <tr key={day}>
                                <th scope="row" className="whitespace-nowrap px-4 py-3 font-semibold text-slate-800">{label}</th>
                                <td className="px-4 py-3">
                                    <div className="flex flex-wrap gap-2">
                                        {(routineSchedules?.[day] ?? []).map((guruId) => {
                                            const guru = guruOptions.find((option) => Number(option.id) === Number(guruId));

                                            return (
                                                <span key={guruId} className="inline-flex items-center gap-2 rounded-full bg-blue-50 py-1 pl-3 pr-1 text-xs font-semibold text-brand-blue">
                                                    {guru?.nama_lengkap ?? 'Guru'}
                                                    <button
                                                        type="button"
                                                        aria-label={`Hapus ${guru?.nama_lengkap ?? 'guru'} dari jadwal ${label}`}
                                                        onClick={() => removeTeacher(day, guruId)}
                                                        className="rounded-full px-2 py-1 text-rose-700 hover:bg-rose-100"
                                                    >
                                                        ×
                                                    </button>
                                                </span>
                                            );
                                        })}
                                        {(routineSchedules?.[day] ?? []).length === 0 && (
                                            <span className="text-slate-400">Belum diatur</span>
                                        )}
                                    </div>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </section>
    );
}

function AttendanceSection({ tanggal, kelasOptions, siswasByKelas, jpOptions, canEdit = false }) {
    const [editingStudent, setEditingStudent] = useState(null);
    const [selectedClassId, setSelectedClassId] = useState(String(kelasOptions[0]?.id ?? ''));
    const siswas = siswasByKelas?.[selectedClassId] ?? [];
    const form = useForm({
        tanggal,
        kelas_id: selectedClassId,
        siswa_id: '',
        status: 'S',
        jp_ke: [],
        menit_terlambat: '',
        keterangan: '',
        catatan: '',
    });

    useEffect(() => {
        setEditingStudent(null);
        form.setData({
            tanggal,
            kelas_id: selectedClassId,
            siswa_id: '',
            status: 'S',
            jp_ke: [],
            menit_terlambat: '',
            keterangan: '',
            catatan: '',
        });
    }, [tanggal, selectedClassId]);

    const submit = (event) => {
        event.preventDefault();
        form.post(route('guru-piket.absensi.store'), {
            preserveScroll: true,
            onSuccess: () => {
                setEditingStudent(null);
                form.reset('siswa_id', 'jp_ke', 'menit_terlambat', 'keterangan', 'catatan');
                form.setData('status', 'S');
            },
        });
    };

    const editStudent = (student) => {
        setEditingStudent(student.id);
        form.setData({
            tanggal,
            kelas_id: selectedClassId,
            siswa_id: String(student.id),
            status: student.jp_ke.length > 0 ? 'B' : student.status,
            jp_ke: student.jp_ke,
            menit_terlambat: student.menit_terlambat ?? '',
            keterangan: student.keterangan ?? '',
            catatan: student.catatan ?? '',
        });
    };

    const togglePeriod = (period) => {
        const selected = form.data.jp_ke.map(Number);
        form.setData('jp_ke', selected.includes(period)
            ? selected.filter((value) => value !== period)
            : [...selected, period].sort((a, b) => a - b));
    };

    const deleteAttendance = (student) => {
        if (!student.attendance_id || !window.confirm(`Hapus catatan kehadiran ${student.nama_lengkap}?`)) {
            return;
        }

        router.delete(route('guru-piket.absensi.destroy', student.attendance_id), { preserveScroll: true });
    };

    const recordedStudents = siswas.filter((student) => student.has_attendance);

    return (
        <section className={sectionClassName}>
            <div className="mb-5">
                <h2 className="text-lg font-bold text-slate-900">Input Kehadiran Siswa</h2>
                <p className="mt-1 text-sm text-slate-600">{tanggal}</p>
            </div>
            {kelasOptions.length === 0 ? (
                <p className="rounded-xl bg-slate-50 px-4 py-6 text-sm text-slate-600">Tidak ada kelas yang dapat ditampilkan.</p>
            ) : (
                <>
                    <form onSubmit={submit} className="grid gap-4 rounded-xl bg-slate-50 p-4 md:grid-cols-2 xl:grid-cols-4">
                        <div>
                            <label htmlFor="attendance-class" className="mb-2 block text-sm font-semibold text-slate-800">Kelas</label>
                            <select
                                id="attendance-class"
                                value={selectedClassId}
                                onChange={(event) => setSelectedClassId(event.target.value)}
                                className={inputClassName}
                            >
                                {kelasOptions.map((option) => <option key={option.id} value={option.id}>{option.nama_kelas}</option>)}
                            </select>
                        </div>
                        <div>
                            <label htmlFor="attendance-student" className="mb-2 block text-sm font-semibold text-slate-800">Nama siswa</label>
                            <select id="attendance-student" value={form.data.siswa_id} onChange={(event) => form.setData('siswa_id', event.target.value)} className={inputClassName} disabled={!canEdit}>
                                <option value="">Pilih siswa</option>
                                {siswas.map((student) => <option key={student.id} value={student.id}>{student.nama_lengkap}</option>)}
                            </select>
                            <InputError message={form.errors.siswa_id} className="mt-2" />
                        </div>
                        <div>
                            <label htmlFor="attendance-status" className="mb-2 block text-sm font-semibold text-slate-800">Status</label>
                            <select id="attendance-status" value={form.data.status} onChange={(event) => form.setData('status', event.target.value)} className={inputClassName} disabled={!canEdit}>
                                {attendanceStatuses.filter(({ value }) => value !== 'H').map((status) => (
                                    <option key={status.value} value={status.value}>{status.label}</option>
                                ))}
                            </select>
                            <InputError message={form.errors.status} className="mt-2" />
                        </div>
                        {form.data.status === 'B' ? (
                            <fieldset className="xl:col-span-2" disabled={!canEdit}>
                                <legend className="mb-2 text-sm font-semibold text-slate-800">Pilih JP bolos</legend>
                                <div className="flex flex-wrap gap-2">
                                    {jpOptions.map((period) => {
                                        const checked = form.data.jp_ke.map(Number).includes(period);

                                        return (
                                            <label key={period} className={`inline-flex min-h-10 min-w-10 items-center justify-center rounded-full border px-3 text-sm font-semibold ${canEdit ? 'cursor-pointer' : 'cursor-not-allowed opacity-60'} ${checked ? 'border-orange-500 bg-orange-50 text-orange-700' : 'border-slate-300 bg-white text-slate-700'}`}>
                                                <input type="checkbox" checked={checked} onChange={() => togglePeriod(period)} className="sr-only" disabled={!canEdit} />
                                                {period}
                                            </label>
                                        );
                                    })}
                                </div>
                                <InputError message={form.errors.jp_ke} className="mt-2" />
                            </fieldset>
                        ) : form.data.status === 'T' ? (
                            <div>
                                <label htmlFor="attendance-late-minutes" className="mb-2 block text-sm font-semibold text-slate-800">Terlambat (menit)</label>
                                <input id="attendance-late-minutes" type="number" min="1" max="1440" value={form.data.menit_terlambat} onChange={(event) => form.setData('menit_terlambat', event.target.value)} className={inputClassName} disabled={!canEdit} />
                                <InputError message={form.errors.menit_terlambat} className="mt-2" />
                            </div>
                        ) : <div />}
                        <div className="xl:col-span-3">
                            <label htmlFor="attendance-note" className="mb-2 block text-sm font-semibold text-slate-800">{form.data.status === 'B' ? 'Catatan bolos' : 'Keterangan'}</label>
                            <input id="attendance-note" value={form.data.status === 'B' ? form.data.catatan : form.data.keterangan} onChange={(event) => form.setData(form.data.status === 'B' ? 'catatan' : 'keterangan', event.target.value)} className={inputClassName} placeholder="Opsional" disabled={!canEdit} />
                        </div>
                        <div className="flex items-end gap-2">
                            <button type="submit" disabled={form.processing || !canEdit} className="min-h-11 rounded-lg bg-brand-blue px-4 text-sm font-semibold text-white hover:bg-brand-navy disabled:opacity-50">
                                {form.processing ? 'Menyimpan...' : editingStudent ? 'Simpan Perubahan' : 'Simpan'}
                            </button>
                            {editingStudent && canEdit && <button type="button" onClick={() => { setEditingStudent(null); form.reset(); form.setData('status', 'S'); }} className="min-h-11 rounded-lg border border-slate-300 px-3 text-sm font-semibold text-slate-700">Batal</button>}
                        </div>
                        {form.data.status === 'B' && <p className="text-xs text-orange-700 md:col-span-2 xl:col-span-4">Status harian tetap H (atau status S/I/A yang sudah ada); rincian bolos dicatat per JP.</p>}
                    </form>
                    <div className="mt-6">
                        <h3 className="mb-3 font-bold text-slate-900">Siswa yang sudah diinput hari ini</h3>
                        {siswas.length === 0 ? (
                            <p className="rounded-xl bg-slate-50 px-4 py-6 text-sm text-slate-600">Belum ada siswa aktif pada kelas ini.</p>
                        ) : recordedStudents.length === 0 ? (
                            <p className="rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-500">Belum ada catatan kehadiran.</p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="min-w-full divide-y divide-slate-100 text-left text-sm">
                                    <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                        <tr>{['Nama Siswa', 'Status', 'Rincian', 'Aksi'].map((label) => <th key={label} className="whitespace-nowrap px-4 py-3">{label}</th>)}</tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {recordedStudents.map((student) => (
                                            <tr key={student.id}>
                                                <td className="px-4 py-3 font-medium text-slate-800">{student.nama_lengkap}</td>
                                                <td className="px-4 py-3">{student.jp_ke.length ? `${student.status} · Bolos` : student.status}</td>
                                                <td className="px-4 py-3">{student.jp_ke.length ? `JP ${student.jp_ke.join(', ')}` : student.status === 'T' ? `${student.menit_terlambat} menit` : student.keterangan || '—'}</td>
                                                <td className="px-4 py-3">
                                                    {canEdit ? (
                                                        <div className="flex gap-3">
                                                            <button type="button" onClick={() => editStudent(student)} className="font-semibold text-brand-blue hover:underline">Edit</button>
                                                            <button type="button" onClick={() => deleteAttendance(student)} className="font-semibold text-rose-700 hover:underline">Hapus</button>
                                                        </div>
                                                    ) : '—'}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </div>
                </>
            )}
        </section>
    );
}

function SuratIzinSection({
    tanggal,
    kelasOptions,
    defaultKelasId,
    siswasByKelas,
    guruOptions,
    guruBkOptionsByKelas,
    guruPiketSchedules,
    currentGuruId,
    suratIzin,
    canEdit = false,
}) {
    const [editingSurat, setEditingSurat] = useState(null);
    const [suratType, setSuratType] = useState('masuk');
    const [paperWidth, setPaperWidth] = useState(58);
    const [printError, setPrintError] = useState('');
    const [printingSuratId, setPrintingSuratId] = useState(null);
    const form = useForm({
        nomor_surat: '',
        jenis: suratType,
        tanggal,
        jam: '07:00',
        siswa_id: '',
        kelas_id: String(defaultKelasId ?? ''),
        menit_terlambat: '',
        alasan: '',
        guru_piket_id: String(currentGuruId ?? guruPiketSchedules[0]?.guru_id ?? ''),
        guru_bk_id: '',
        status_kembali: '',
    });

    useEffect(() => {
        setEditingSurat(null);
        form.reset();
        form.setData({
            nomor_surat: '',
            jenis: suratType,
            tanggal,
            jam: '07:00',
            siswa_id: '',
            kelas_id: String(defaultKelasId ?? ''),
            menit_terlambat: '',
            alasan: '',
            guru_piket_id: String(currentGuruId ?? guruPiketSchedules[0]?.guru_id ?? ''),
            guru_bk_id: '',
            status_kembali: '',
        });
    }, [tanggal, defaultKelasId]);

    const submit = (event) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => setEditingSurat(null) };

        if (editingSurat) {
            form.put(route('guru-piket.surat-izin.update', editingSurat), options);
        } else {
            form.post(route('guru-piket.surat-izin.store'), options);
        }
    };

    const editSurat = (surat) => {
        setEditingSurat(surat.id);
        setSuratType(surat.jenis);
        form.setData({
            nomor_surat: surat.nomor_surat ?? '',
            jenis: surat.jenis,
            tanggal: surat.tanggal,
            jam: surat.jam,
            siswa_id: String(surat.siswa_id),
            kelas_id: surat.kelas_id,
            menit_terlambat: surat.menit_terlambat ?? '',
            alasan: surat.alasan,
            guru_piket_id: String(surat.guru_piket_id),
            guru_bk_id: String(surat.guru_bk_id),
            status_kembali: surat.status_kembali ?? '',
        });
    };

    const siswas = siswasByKelas?.[String(form.data.kelas_id)] ?? [];
    const guruBkOptions = guruBkOptionsByKelas?.[String(form.data.kelas_id)] ?? [];
    const filteredSurat = suratIzin.filter((surat) => (
        surat.jenis === suratType && String(surat.kelas_id) === String(form.data.kelas_id)
    ));

    const handleThermalPrint = async (surat) => {
        setPrintError('');

        try {
            await printThermalReceipt(surat, Number(paperWidth));
        } catch (error) {
            setPrintError(error.message || 'Gagal menghubungkan ke printer Bluetooth.');
        }
    };

    const printReceipt = (suratId) => {
        setPrintingSuratId(suratId);
        window.setTimeout(() => {
            window.print();
            setPrintingSuratId(null);
        }, 100);
    };

    return (
        <section className={sectionClassName}>
            <style>{`
                @media print {
                    @page { size: 80mm auto; margin: 4mm; }
                    body * { visibility: hidden !important; }
                    .receipt-print-target, .receipt-print-target * { visibility: visible !important; }
                    .receipt-print-target { position: absolute; inset: 0 auto auto 0; width: 100%; }
                    .receipt-print-actions { display: none !important; }
                }
            `}</style>
            <div className="mb-5">
                <h2 className="text-lg font-bold text-slate-900">Surat Izin Masuk & Keluar</h2>
                <p className="mt-1 text-sm text-slate-600">Surat izin masuk dengan menit terlambat tersinkron sebagai status T.</p>
            </div>
            <div className="mb-5 flex flex-wrap gap-2 border-b border-slate-200">
                {[
                    ['masuk', 'Surat Izin Masuk'],
                    ['keluar', 'Surat Izin Keluar'],
                ].map(([jenis, label]) => (
                    <button
                        key={jenis}
                        type="button"
                        onClick={() => {
                            setSuratType(jenis);
                            setEditingSurat(null);
                            form.setData({
                                ...form.data,
                                jenis,
                                menit_terlambat: jenis === 'keluar' ? '' : form.data.menit_terlambat,
                            });
                        }}
                        className={`min-h-11 border-b-2 px-4 text-sm font-semibold ${suratType === jenis ? 'border-brand-blue text-brand-blue' : 'border-transparent text-slate-500 hover:text-slate-800'}`}
                    >
                        {label}
                    </button>
                ))}
            </div>
            <form onSubmit={submit} className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Nomor surat</label>
                    <input
                        value={form.data.nomor_surat}
                        readOnly
                        className={`${inputClassName} bg-slate-100`}
                        placeholder="Otomatis oleh sistem"
                    />
                    <InputError message={form.errors.nomor_surat} className="mt-2" />
                </div>
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Jam</label>
                    <input type="time" value={form.data.jam} onChange={(event) => form.setData('jam', event.target.value)} className={inputClassName} disabled={!canEdit} />
                    <InputError message={form.errors.jam} className="mt-2" />
                </div>
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Kelas</label>
                    <select
                        value={form.data.kelas_id}
                        onChange={(event) => form.setData({
                            ...form.data,
                            kelas_id: event.target.value,
                            siswa_id: '',
                            guru_bk_id: '',
                        })}
                        className={inputClassName}
                    >
                        {kelasOptions.map((option) => <option key={option.id} value={option.id}>{option.nama_kelas}</option>)}
                    </select>
                    <InputError message={form.errors.kelas_id} className="mt-2" />
                </div>
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Siswa</label>
                    <select value={form.data.siswa_id} onChange={(event) => form.setData('siswa_id', event.target.value)} className={inputClassName} disabled={!canEdit || siswas.length === 0}>
                        <option value="">Pilih siswa</option>
                        {siswas.map((student) => <option key={student.id} value={student.id}>{student.nama_lengkap}</option>)}
                    </select>
                    <InputError message={form.errors.siswa_id} className="mt-2" />
                </div>
                {form.data.jenis === 'masuk' && (
                    <div>
                        <label className="mb-2 block text-sm font-semibold text-slate-800">Terlambat (menit)</label>
                        <input type="number" min="1" max="1440" value={form.data.menit_terlambat} onChange={(event) => form.setData('menit_terlambat', event.target.value)} className={inputClassName} disabled={!canEdit} />
                        <InputError message={form.errors.menit_terlambat} className="mt-2" />
                    </div>
                )}
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Guru Piket</label>
                    <select value={form.data.guru_piket_id} onChange={(event) => form.setData('guru_piket_id', event.target.value)} className={inputClassName} disabled={!canEdit}>
                        <option value="">Pilih guru piket</option>
                        {guruPiketSchedules.map((schedule) => (
                            <option key={schedule.id} value={schedule.guru_id}>
                                {schedule.guru}
                            </option>
                        ))}
                    </select>
                    <InputError message={form.errors.guru_piket_id} className="mt-2" />
                </div>
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Guru BK</label>
                    <select value={form.data.guru_bk_id} onChange={(event) => form.setData('guru_bk_id', event.target.value)} className={inputClassName} disabled={!canEdit}>
                        <option value="">Pilih Guru BK</option>
                        {guruBkOptions.map((guru) => <option key={guru.id} value={guru.id}>{guru.name}</option>)}
                    </select>
                    <InputError message={form.errors.guru_bk_id} className="mt-2" />
                </div>
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Status kembali</label>
                    <input value={form.data.status_kembali} onChange={(event) => form.setData('status_kembali', event.target.value)} className={inputClassName} placeholder="Opsional" disabled={!canEdit} />
                    <InputError message={form.errors.status_kembali} className="mt-2" />
                </div>
                <div className="md:col-span-2 xl:col-span-3">
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Alasan</label>
                    <textarea value={form.data.alasan} onChange={(event) => form.setData('alasan', event.target.value)} className={`${inputClassName} min-h-20 py-2`} disabled={!canEdit} />
                    <InputError message={form.errors.alasan} className="mt-2" />
                </div>
                <div className="flex flex-wrap gap-3 md:col-span-2 xl:col-span-3">
                    <button type="submit" disabled={form.processing || !canEdit} className="min-h-11 rounded-lg bg-brand-blue px-4 text-sm font-semibold text-white hover:bg-brand-navy disabled:opacity-50">
                        {form.processing ? 'Menyimpan...' : editingSurat ? 'Simpan Perubahan' : 'Simpan Surat'}
                    </button>
                    {editingSurat && canEdit && (
                        <button type="button" onClick={() => { setEditingSurat(null); form.reset(); }} className="min-h-11 rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700">
                            Batal
                        </button>
                    )}
                </div>
            </form>
            <div className="mt-5 flex flex-wrap items-end gap-3">
                <div>
                    <label htmlFor="thermal-paper-width" className="mb-2 block text-sm font-semibold text-slate-800">Lebar kertas printer</label>
                    <select id="thermal-paper-width" value={paperWidth} onChange={(event) => setPaperWidth(event.target.value)} className={inputClassName}>
                        <option value="58">58 mm</option>
                        <option value="80">80 mm</option>
                    </select>
                </div>
                {printError && <p className="text-sm text-rose-700" role="alert">{printError}</p>}
            </div>
            <div className="mt-6 overflow-x-auto">
                <table className="min-w-full divide-y divide-slate-100 text-left text-sm">
                    <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>{['Siswa', 'Jenis', 'Jam', 'Terlambat', 'Guru BK', 'Aksi'].map((label) => <th key={label} className="whitespace-nowrap px-3 py-3">{label}</th>)}</tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                        {filteredSurat.length === 0 ? (
                            <tr><td colSpan="6" className="px-3 py-6 text-center text-slate-500">Belum ada surat izin pada tanggal ini.</td></tr>
                        ) : filteredSurat.map((surat) => (
                            <tr key={surat.id} className={printingSuratId === surat.id ? 'receipt-print-target' : ''}>
                                <td className="px-3 py-3 font-medium text-slate-800">{surat.siswa}</td>
                                <td className="px-3 py-3">{surat.jenis === 'masuk' ? 'Masuk' : 'Keluar'}</td>
                                <td className="px-3 py-3">{surat.jam}</td>
                                <td className="px-3 py-3">{surat.menit_terlambat ? `${surat.menit_terlambat} menit` : '—'}</td>
                                <td className="px-3 py-3">{surat.guru_bk || '—'}</td>
                                <td className="px-3 py-3">
                                    <div className="receipt-print-actions flex flex-wrap gap-2">
                                        {canEdit && <button type="button" onClick={() => editSurat(surat)} className="font-semibold text-brand-blue hover:underline">Ubah</button>}
                                        {canEdit && <button type="button" onClick={() => router.delete(route('guru-piket.surat-izin.destroy', surat.id), { preserveScroll: true })} className="font-semibold text-rose-700 hover:underline">Hapus</button>}
                                        <button type="button" onClick={() => handleThermalPrint(surat)} className="font-semibold text-emerald-700 hover:underline">Cetak Bluetooth (Direct)</button>
                                        <button type="button" onClick={() => printReceipt(surat.id)} className="font-semibold text-slate-700 hover:underline">Cetak / PDF Struk</button>
                                    </div>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </section>
    );
}

function GuruTidakHadirSection({
    tanggal,
    kelasId,
    guruOptions,
    guruTidakHadir,
    canEdit = false,
}) {
    const [editingReport, setEditingReport] = useState(null);
    const [scheduleOptions, setScheduleOptions] = useState([]);
    const [scheduleLoading, setScheduleLoading] = useState(false);
    const [scheduleError, setScheduleError] = useState('');
    const form = useForm({
        tanggal,
        guru_id: '',
        kelas_id: String(kelasId),
        jp_ke: [],
        rincian_tugas: '',
        alasan: 'Sakit',
        alasan_manual: '',
    });

    useEffect(() => {
        setEditingReport(null);
        form.setData({
            tanggal,
            guru_id: '',
            kelas_id: String(kelasId),
            jp_ke: [],
            rincian_tugas: '',
            alasan: 'Sakit',
            alasan_manual: '',
        });
    }, [tanggal, kelasId]);

    useEffect(() => {
        if (!form.data.guru_id) {
            setScheduleOptions([]);
            setScheduleError('');
            return undefined;
        }

        let active = true;
        setScheduleLoading(true);
        setScheduleError('');
        fetch(`${route('guru-piket.guru-tidak-hadir.jadwal')}?guru_id=${encodeURIComponent(form.data.guru_id)}&tanggal=${encodeURIComponent(tanggal)}`, {
            headers: { Accept: 'application/json' },
        })
            .then(async (response) => {
                const data = await response.json();
                if (!response.ok) {
                    throw new Error(data.message ?? 'Jadwal guru gagal dimuat.');
                }
                return data;
            })
            .then((data) => {
                if (active) {
                    setScheduleOptions(data.jadwals ?? []);
                    if (!editingReport) {
                        const firstClass = data.jadwals?.[0];
                        form.setData('kelas_id', String(firstClass?.kelas_id ?? ''));
                    }
                }
            })
            .catch((error) => {
                if (active) {
                    setScheduleOptions([]);
                    setScheduleError(error.message);
                }
            })
            .finally(() => {
                if (active) {
                    setScheduleLoading(false);
                }
            });

        return () => {
            active = false;
        };
    }, [tanggal, form.data.guru_id, editingReport]);

    const selectedSchedule = scheduleOptions.find((item) => String(item.kelas_id) === String(form.data.kelas_id));
    const selectedMapel = selectedSchedule?.periods.find((period) => (
        form.data.jp_ke.includes(period.jp_ke)
    ));
    const submit = (event) => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                setEditingReport(null);
                form.reset('alasan_manual');
            },
        };
        form.transform((data) => {
            const { alasan_manual: manualReason, ...payload } = data;

            return {
                ...payload,
                alasan: manualReason.trim() || data.alasan,
            };
        });

        if (editingReport) {
            form.put(route('guru-piket.guru-tidak-hadir.update', editingReport), options);
        } else {
            form.post(route('guru-piket.guru-tidak-hadir.store'), options);
        }
    };

    const editReport = (report) => {
        const isKnownReason = teacherAbsenceReasons.includes(report.alasan);
        setEditingReport(report.id);
        form.setData({
            tanggal: report.tanggal,
            guru_id: String(report.guru_id),
            kelas_id: String(report.kelas_id),
            jp_ke: String(report.jp_ke).split(',').map((period) => Number(period.trim())).filter(Number.isFinite),
            rincian_tugas: report.rincian_tugas ?? '',
            alasan: isKnownReason ? report.alasan : 'Lainnya',
            alasan_manual: isKnownReason ? '' : report.alasan,
        });
    };

    const togglePeriod = (period) => {
        const selected = form.data.jp_ke;
        if (selected.includes(period.jp_ke)) {
            form.setData('jp_ke', selected.filter((value) => value !== period.jp_ke));
            return;
        }

        const selectedSubjectId = selectedSchedule?.periods.find((item) => (
            selected.includes(item.jp_ke)
        ))?.mapel_id ?? null;

        if (selected.length && String(selectedSubjectId ?? '') !== String(period.mapel_id ?? '')) {
            return;
        }

        form.setData('jp_ke', [...selected, period.jp_ke].sort((a, b) => a - b));
    };

    return (
        <section className={sectionClassName}>
            <div className="mb-5">
                <h2 className="text-lg font-bold text-slate-900">Laporan Guru Tidak Hadir</h2>
                <p className="mt-1 text-sm text-slate-600">Jam ke dan kelas mengikuti jadwal mengajar guru pada tanggal terpilih.</p>
            </div>
            <form onSubmit={submit} className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Guru tidak hadir</label>
                    <select value={form.data.guru_id} onChange={(event) => form.setData({ ...form.data, guru_id: event.target.value, kelas_id: '', jp_ke: [] })} className={inputClassName} disabled={!canEdit}>
                        <option value="">Pilih guru</option>
                        {guruOptions.map((guru) => <option key={guru.id} value={guru.id}>{guru.nama_lengkap}</option>)}
                    </select>
                    <InputError message={form.errors.guru_id} className="mt-2" />
                </div>
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Kelas</label>
                    <select value={form.data.kelas_id} onChange={(event) => form.setData({ ...form.data, kelas_id: event.target.value, jp_ke: [] })} className={inputClassName} disabled={!canEdit || scheduleLoading || scheduleOptions.length === 0}>
                        <option value="">Pilih kelas dari jadwal</option>
                        {scheduleOptions.map((schedule) => <option key={schedule.kelas_id} value={schedule.kelas_id}>{schedule.kelas}</option>)}
                    </select>
                    <InputError message={form.errors.kelas_id} className="mt-2" />
                </div>
                <fieldset>
                    <legend className="mb-2 text-sm font-semibold text-slate-800">Jam ke</legend>
                    <div className="flex flex-wrap gap-x-3 gap-y-2">
                        <div className="flex flex-wrap gap-2">
                            {(selectedSchedule?.periods ?? []).map((period) => {
                                const checked = form.data.jp_ke.includes(period.jp_ke);
                                const selectedSubjectId = selectedSchedule.periods.find((item) => (
                                    form.data.jp_ke.includes(item.jp_ke)
                                ))?.mapel_id ?? null;
                                const disabled = form.data.jp_ke.length > 0
                                    && String(selectedSubjectId ?? '') !== String(period.mapel_id ?? '');

                                return (
                                    <label key={period.jp_ke} className={`inline-flex min-h-10 min-w-10 items-center justify-center rounded-full border px-3 text-sm font-semibold ${checked ? 'border-brand-blue bg-blue-50 text-brand-blue' : 'border-slate-300 text-slate-700'} ${disabled || !canEdit ? 'cursor-not-allowed opacity-40' : 'cursor-pointer'}`}>
                                        <input
                                            type="checkbox"
                                            checked={checked}
                                            disabled={disabled || !canEdit}
                                            onChange={() => togglePeriod(period)}
                                            className="sr-only"
                                        />
                                        JP {period.jp_ke}
                                    </label>
                                );
                            })}
                        </div>
                        {selectedSchedule?.periods?.length === 0 && <span className="text-sm text-slate-500">Tidak ada jam pada jadwal.</span>}
                    </div>
                    <InputError message={form.errors.jp_ke} className="mt-2" />
                </fieldset>
                <div>
                    <label htmlFor="absent-teacher-mapel" className="mb-2 block text-sm font-semibold text-slate-800">Mapel</label>
                    <input
                        id="absent-teacher-mapel"
                        value={selectedMapel?.mapel ?? ''}
                        readOnly
                        className={`${inputClassName} bg-slate-100`}
                        placeholder="Terisi dari jadwal"
                    />
                </div>
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Rincian tugas</label>
                    <textarea value={form.data.rincian_tugas} onChange={(event) => form.setData('rincian_tugas', event.target.value)} className={`${inputClassName} min-h-20 py-2`} disabled={!canEdit} />
                    <InputError message={form.errors.rincian_tugas} className="mt-2" />
                </div>
                <div>
                    <label htmlFor="teacher-absence-reason" className="mb-2 block text-sm font-semibold text-slate-800">Alasan tidak hadir</label>
                    <select
                        id="teacher-absence-reason"
                        value={form.data.alasan}
                        onChange={(event) => form.setData('alasan', event.target.value)}
                        className={inputClassName}
                        disabled={!canEdit}
                    >
                        {teacherAbsenceReasons.map((reason) => <option key={reason} value={reason}>{reason}</option>)}
                    </select>
                    <label htmlFor="teacher-absence-reason-manual" className="sr-only">Alasan manual</label>
                    <input
                        id="teacher-absence-reason-manual"
                        type="text"
                        value={form.data.alasan_manual}
                        onChange={(event) => form.setData('alasan_manual', event.target.value)}
                        className={`${inputClassName} mt-2`}
                        placeholder="Ketik alasan manual (opsional, menimpa pilihan di atas)..."
                        maxLength={1000}
                        disabled={!canEdit}
                    />
                    <InputError message={form.errors.alasan} className="mt-2" />
                </div>
                <div className="flex items-end">
                    <button type="submit" disabled={form.processing || scheduleLoading || !canEdit} className="min-h-11 rounded-lg bg-brand-blue px-4 text-sm font-semibold text-white hover:bg-brand-navy disabled:opacity-50">
                        {form.processing ? 'Menyimpan...' : editingReport ? 'Simpan Perubahan' : 'Simpan Laporan'}
                    </button>
                </div>
                {scheduleError && <p className="text-sm text-rose-700 md:col-span-2 xl:col-span-3" role="alert">{scheduleError}</p>}
            </form>
            <div className="mt-6 overflow-x-auto">
                <table className="min-w-full divide-y divide-slate-100 text-left text-sm">
                    <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>{['Guru', 'Jam ke', 'Kelas', 'Mapel', 'Rincian tugas', 'Alasan', 'Aksi'].map((label) => <th key={label} className="whitespace-nowrap px-3 py-3">{label}</th>)}</tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                        {guruTidakHadir.length === 0 ? (
                            <tr><td colSpan="7" className="px-3 py-6 text-center text-slate-500">Belum ada laporan pada tanggal ini.</td></tr>
                        ) : guruTidakHadir.map((report) => (
                            <tr key={report.id}>
                                <td className="px-3 py-3 font-medium text-slate-800">{report.guru}</td>
                                <td className="px-3 py-3">{report.jp_ke}</td>
                                <td className="px-3 py-3">{report.kelas}</td>
                                <td className="px-3 py-3">{report.mapel || '—'}</td>
                                <td className="px-3 py-3">{report.rincian_tugas || '—'}</td>
                                <td className="px-3 py-3">{report.alasan}</td>
                                <td className="px-3 py-3">
                                    {canEdit ? (
                                        <div className="flex gap-2">
                                            <button type="button" onClick={() => editReport(report)} className="font-semibold text-brand-blue hover:underline">Ubah</button>
                                            <button type="button" onClick={() => router.delete(route('guru-piket.guru-tidak-hadir.destroy', report.id), { preserveScroll: true })} className="font-semibold text-rose-700 hover:underline">Hapus</button>
                                        </div>
                                    ) : '—'}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </section>
    );
}

export default function GuruPiketIndex({
    tanggal,
    kelas,
    kelasOptions = [],
    siswasByKelas = {},
    guruPiketSchedules = [],
    guruOptions = [],
    guruBkOptionsByKelas = {},
    suratIzin = [],
    guruTidakHadir = [],
    canManageSchedules = false,
    canManagePiketActions = false,
    currentGuruId = null,
    jpOptions = [],
    activeTerm = null,
    routineSchedules = {},
}) {
    const { auth = {}, roleCapabilities = {}, flash = {} } = usePage().props;
    const userRole = auth?.user?.role ?? 'guru';
    const isReadOnly = userRole !== 'admin' && !canManagePiketActions;
    const [activeModule, setActiveModule] = useState(null);
    const siswas = kelas ? (siswasByKelas[String(kelas.id)] ?? []) : [];
    const navigation = roleNavigationItems(userRole, 'guru-piket', {
        isWaliKelas: roleCapabilities.is_wali_kelas,
        hasPklClass: roleCapabilities.has_rapor_pkl,
        waliKelasName: roleCapabilities.wali_kelas_name,
        hasGuruPiketSchedule: roleCapabilities.has_guru_piket_schedule,
    });

    useEffect(() => {
        if (!activeModule) {
            return undefined;
        }

        const previousOverflow = document.body.style.overflow;
        const closeOnEscape = (event) => {
            if (event.key === 'Escape') {
                setActiveModule(null);
            }
        };

        document.body.style.overflow = 'hidden';
        window.addEventListener('keydown', closeOnEscape);

        return () => {
            document.body.style.overflow = previousOverflow;
            window.removeEventListener('keydown', closeOnEscape);
        };
    }, [activeModule]);

    const recordedAttendance = siswas.filter((student) => student.has_attendance);
    const attendanceStatusCounts = recordedAttendance.reduce((counts, student) => {
        const status = student.jp_ke?.length ? 'B' : student.status;
        counts[status] = (counts[status] ?? 0) + 1;

        return counts;
    }, {});
    const attendanceStatusSummary = ['H', 'S', 'I', 'A', 'B', 'T']
        .filter((status) => attendanceStatusCounts[status])
        .map((status) => `${status} ${attendanceStatusCounts[status]}`)
        .join(' · ');
    const scheduleSummary = guruPiketSchedules.length
        ? guruPiketSchedules.map((schedule) => schedule.guru).filter(Boolean).join(', ')
        : 'Belum diatur';
    const moduleCards = [
        {
            id: 'jadwal',
            title: 'Jadwal & Penugasan Guru Piket',
            description: 'Atur jadwal rutin dan lihat petugas tanggal ini.',
            summary: scheduleSummary,
            badge: `${guruPiketSchedules.length} petugas`,
            icon: (
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className="h-6 w-6" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="16" rx="2" />
                    <path d="M16 3v4M8 3v4M3 10h18M8 14h3M8 17h7" />
                </svg>
            ),
        },
        {
            id: 'absensi',
            title: 'Input Kehadiran Siswa',
            description: kelas?.nama_kelas ?? 'Pilih kelas untuk melihat data.',
            summary: kelas
                ? `${recordedAttendance.length} catatan${attendanceStatusSummary ? ` · ${attendanceStatusSummary}` : ''}`
                : 'Kelas belum dipilih',
            badge: `${recordedAttendance.length} catatan`,
            icon: (
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className="h-6 w-6" aria-hidden="true">
                    <path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" />
                </svg>
            ),
        },
        {
            id: 'surat',
            title: 'Surat Izin Masuk & Keluar',
            description: 'Kelola surat izin siswa untuk tanggal terpilih.',
            summary: `${suratIzin.length} surat hari ini`,
            badge: `${suratIzin.length} surat`,
            icon: (
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className="h-6 w-6" aria-hidden="true">
                    <path d="M5 3h10l4 4v14H5z" />
                    <path d="M14 3v5h5M8 12h8M8 16h8" />
                </svg>
            ),
        },
        {
            id: 'guru-tidak-hadir',
            title: 'Laporan Guru Tidak Hadir',
            description: 'Catat guru, jam, kelas, dan mapel sesuai jadwal.',
            summary: `${guruTidakHadir.length} laporan hari ini`,
            badge: `${guruTidakHadir.length} laporan`,
            icon: (
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className="h-6 w-6" aria-hidden="true">
                    <circle cx="12" cy="8" r="4" />
                    <path d="M5 21a7 7 0 0 1 14 0M19 8h3M20.5 6.5v3" />
                </svg>
            ),
        },
    ];
    const activeModuleTitle = moduleCards.find((card) => card.id === activeModule)?.title;

    return (
        <DashboardLayout
            title="Guru Piket"
            subtitle="Kelola kehadiran siswa, surat izin, dan laporan guru tidak hadir."
            roleLabel={userRole === 'waka_kesiswaan' ? 'Waka Kesiswaan' : 'Guru'}
            navigation={navigation}
        >
            <Head title="Guru Piket" />
            <div className="flex flex-col gap-6">
                {flash.success && <p className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{flash.success}</p>}
                {isReadOnly && (
                    <p role="status" className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900">
                        Anda tidak bertugas piket pada tanggal ini. Fitur operasional hanya mode lihat; penugasan mingguan tetap dapat dikelola.
                    </p>
                )}
                <section className={sectionClassName}>
                    <p className="text-sm font-medium text-slate-600">
                        Tanggal operasional
                        <time dateTime={tanggal} className="ml-2 inline-flex rounded-full bg-blue-50 px-3 py-1 font-semibold text-brand-blue">
                            {new Date(`${tanggal}T00:00:00`).toLocaleDateString('id-ID', {
                                weekday: 'long',
                                day: 'numeric',
                                month: 'long',
                                year: 'numeric',
                            })}
                        </time>
                    </p>
                </section>
                <section aria-label="Modul Guru Piket" className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {moduleCards.map((card) => (
                        <button
                            key={card.id}
                            type="button"
                            onClick={() => setActiveModule(card.id)}
                            aria-haspopup="dialog"
                            className="group flex min-h-48 flex-col rounded-2xl border border-slate-200 bg-white p-5 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-lg hover:ring-2 hover:ring-blue-100 focus:outline-none focus:ring-2 focus:ring-brand-blue"
                        >
                            <span className="flex w-full items-start justify-between gap-3">
                                <span className="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-brand-blue transition group-hover:bg-brand-blue group-hover:text-white">
                                    {card.icon}
                                </span>
                                <span className="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                    {card.badge}
                                </span>
                            </span>
                            <span className="mt-4 block text-base font-bold text-slate-900">{card.title}</span>
                            <span className="mt-1 block text-sm text-slate-500">{card.description}</span>
                            <span className="mt-auto block truncate pt-4 text-sm font-semibold text-brand-blue" title={card.summary}>
                                {card.summary}
                            </span>
                        </button>
                    ))}
                </section>
                {activeModule && (
                    <div
                        className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-3 backdrop-blur-sm sm:p-6"
                        onClick={(event) => {
                            if (event.target === event.currentTarget) {
                                setActiveModule(null);
                            }
                        }}
                    >
                        <section
                            role="dialog"
                            aria-modal="true"
                            aria-labelledby="guru-piket-modal-title"
                            className="flex max-h-[85vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-white/70 bg-white shadow-2xl"
                        >
                            <header className="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-slate-200 bg-white/95 px-4 py-4 backdrop-blur sm:px-6">
                                <div className="min-w-0">
                                    <p className="text-xs font-semibold uppercase tracking-wide text-brand-blue">Guru Piket · {tanggal}</p>
                                    <h2 id="guru-piket-modal-title" className="truncate text-lg font-bold text-slate-900 sm:text-xl">
                                        {activeModuleTitle}
                                    </h2>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setActiveModule(null)}
                                    aria-label="Tutup modal"
                                    className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" className="h-5 w-5" aria-hidden="true">
                                        <path d="m6 6 12 12M18 6 6 18" />
                                    </svg>
                                </button>
                            </header>
                            <div className="min-h-0 overflow-y-auto p-4 sm:p-6">
                                {activeModule === 'jadwal' && (
                                    <div className="flex flex-col gap-6">
                                        {canManageSchedules && (
                                            <RoutineScheduleAssignments
                                                activeTerm={activeTerm}
                                                routineSchedules={routineSchedules}
                                                guruOptions={guruOptions}
                                            />
                                        )}
                                        <section className={sectionClassName}>
                                            <h2 className="mb-4 text-lg font-bold text-slate-900">Petugas Piket · {tanggal}</h2>
                                            {guruPiketSchedules.length === 0 ? (
                                                <p className="text-sm text-slate-500">Belum ada petugas piket untuk tanggal ini.</p>
                                            ) : (
                                                <ul className="flex flex-wrap gap-3">
                                                    {guruPiketSchedules.map((schedule) => (
                                                        <li key={schedule.id} className="rounded-full bg-blue-50 px-4 py-2 text-sm font-semibold text-brand-blue">
                                                            {schedule.guru}
                                                        </li>
                                                    ))}
                                                </ul>
                                            )}
                                        </section>
                                    </div>
                                )}
                                {activeModule === 'absensi' && (
                                    kelasOptions.length > 0 ? (
                                        <AttendanceSection
                                            key={`absensi-${tanggal}`}
                                            tanggal={tanggal}
                                            kelasOptions={kelasOptions}
                                            siswasByKelas={siswasByKelas}
                                            jpOptions={jpOptions}
                                            canEdit={canManagePiketActions}
                                        />
                                    ) : (
                                        <section className={sectionClassName}>
                                            <p className="text-sm text-slate-600">
                                                Anda belum memiliki kelas wali atau jadwal piket untuk tanggal ini.
                                            </p>
                                        </section>
                                    )
                                )}
                                {activeModule === 'surat' && (
                                    kelasOptions.length > 0 ? (
                                        <SuratIzinSection
                                            key={`surat-${tanggal}`}
                                            tanggal={tanggal}
                                            kelasOptions={kelasOptions}
                                            defaultKelasId={kelas?.id}
                                            siswasByKelas={siswasByKelas}
                                            guruOptions={guruOptions}
                                            guruBkOptionsByKelas={guruBkOptionsByKelas}
                                            guruPiketSchedules={guruPiketSchedules}
                                            currentGuruId={currentGuruId}
                                            suratIzin={suratIzin}
                                            canEdit={canManagePiketActions}
                                        />
                                    ) : (
                                        <section className={sectionClassName}>
                                            <p className="text-sm text-slate-600">Pilih kelas untuk melihat surat izin.</p>
                                        </section>
                                    )
                                )}
                                {activeModule === 'guru-tidak-hadir' && (
                                    kelas ? (
                                        <GuruTidakHadirSection
                                            key={`tidak-hadir-${tanggal}-${kelas.id}`}
                                            tanggal={tanggal}
                                            kelasId={kelas.id}
                                            guruOptions={guruOptions}
                                            guruTidakHadir={guruTidakHadir}
                                            canEdit={canManagePiketActions}
                                        />
                                    ) : (
                                        <section className={sectionClassName}>
                                            <p className="text-sm text-slate-600">Pilih kelas untuk melihat laporan guru tidak hadir.</p>
                                        </section>
                                    )
                                )}
                            </div>
                            </section>
                        </div>
                    )}
            </div>
        </DashboardLayout>
    );
}
