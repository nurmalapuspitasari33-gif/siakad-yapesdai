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

function ScheduleAssignments({ tanggal, schedules, guruOptions }) {
    const form = useForm({
        tanggal,
        assignments: schedules.map(({ guru_id, keterangan }) => ({
            guru_id: String(guru_id),
            keterangan: keterangan ?? '',
        })),
    });

    useEffect(() => {
        form.setData({
            tanggal,
            assignments: schedules.map(({ guru_id, keterangan }) => ({
                guru_id: String(guru_id),
                keterangan: keterangan ?? '',
            })),
        });
    }, [tanggal, schedules]);

    const updateAssignment = (index, field, value) => {
        const assignments = form.data.assignments.map((assignment, rowIndex) => (
            rowIndex === index ? { ...assignment, [field]: value } : assignment
        ));
        form.setData('assignments', assignments);
    };

    const addAssignment = () => {
        form.setData('assignments', [...form.data.assignments, { guru_id: '', keterangan: '' }]);
    };

    const removeAssignment = (index) => {
        form.setData('assignments', form.data.assignments.filter((_, rowIndex) => rowIndex !== index));
    };

    const submit = (event) => {
        event.preventDefault();
        form.put(route('guru-piket.schedules.update'), { preserveScroll: true });
    };

    return (
        <section className={sectionClassName}>
            <div className="mb-5">
                <h2 className="text-lg font-bold text-slate-900">Override Piket Harian</h2>
                <p className="mt-1 text-sm text-slate-600">Atur petugas khusus tanggal {tanggal}. Perubahan tanggal ini tidak mengubah jadwal rutin.</p>
            </div>
            <form onSubmit={submit} className="flex flex-col gap-4">
                {form.data.assignments.map((assignment, index) => (
                    <div key={`${index}-${assignment.guru_id}`} className="grid gap-3 rounded-xl border border-slate-200 p-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
                        <div>
                            <label className="mb-2 block text-sm font-semibold text-slate-800">Guru</label>
                            <select
                                value={assignment.guru_id}
                                onChange={(event) => updateAssignment(index, 'guru_id', event.target.value)}
                                className={inputClassName}
                            >
                                <option value="">Pilih guru</option>
                                {guruOptions.map((guru) => (
                                    <option key={guru.id} value={guru.id}>{guru.nama_lengkap}</option>
                                ))}
                            </select>
                            <InputError message={form.errors[`assignments.${index}.guru_id`]} className="mt-2" />
                        </div>
                        <div>
                            <label className="mb-2 block text-sm font-semibold text-slate-800">Keterangan</label>
                            <input
                                value={assignment.keterangan}
                                onChange={(event) => updateAssignment(index, 'keterangan', event.target.value)}
                                className={inputClassName}
                                placeholder="Opsional"
                            />
                        </div>
                        <button
                            type="button"
                            onClick={() => removeAssignment(index)}
                            className="min-h-11 self-end rounded-lg border border-rose-200 px-3 text-sm font-semibold text-rose-700 hover:bg-rose-50"
                        >
                            Hapus
                        </button>
                    </div>
                ))}
                <InputError message={form.errors.assignments} />
                <div className="flex flex-wrap gap-3">
                    <button type="button" onClick={addAssignment} className="min-h-11 rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Tambah Guru
                    </button>
                    <button type="submit" disabled={form.processing} className="min-h-11 rounded-lg bg-brand-blue px-4 text-sm font-semibold text-white hover:bg-brand-navy disabled:opacity-50">
                        {form.processing ? 'Menyimpan...' : 'Simpan Jadwal Piket'}
                    </button>
                </div>
            </form>
        </section>
    );
}

const weekdays = [
    ['senin', 'Senin'],
    ['selasa', 'Selasa'],
    ['rabu', 'Rabu'],
    ['kamis', 'Kamis'],
    ['jumat', 'Jumat'],
    ['sabtu', 'Sabtu'],
];

function RoutineScheduleAssignments({ activeTerm, routineSchedules, guruOptions }) {
    const form = useForm({
        schedule: Object.fromEntries(weekdays.map(([day]) => [
            day,
            (routineSchedules?.[day] ?? []).map(String),
        ])),
    });

    useEffect(() => {
        form.setData('schedule', Object.fromEntries(weekdays.map(([day]) => [
            day,
            (routineSchedules?.[day] ?? []).map(String),
        ])));
    }, [routineSchedules]);

    const toggleGuru = (day, guruId) => {
        const selected = form.data.schedule[day] ?? [];
        const next = selected.includes(String(guruId))
            ? selected.filter((id) => id !== String(guruId))
            : [...selected, String(guruId)];
        form.setData('schedule', { ...form.data.schedule, [day]: next });
    };

    const submit = (event) => {
        event.preventDefault();
        form.post(route('guru-piket.schedules.generate'), { preserveScroll: true });
    };

    return (
        <section className={sectionClassName}>
            <div className="mb-5">
                <h2 className="text-lg font-bold text-slate-900">Jadwal Piket Rutin Mingguan</h2>
                <p className="mt-1 text-sm text-slate-600">
                    {activeTerm
                        ? `Semester ${activeTerm.semester} · ${activeTerm.nama_tahun}`
                        : 'Tahun ajaran aktif belum ditentukan.'}
                    {' '}Pilih satu atau beberapa guru untuk setiap hari.
                </p>
            </div>
            <form onSubmit={submit} className="flex flex-col gap-4">
                {weekdays.map(([day, label]) => (
                    <fieldset key={day} className="grid gap-3 rounded-xl border border-slate-200 p-4 sm:grid-cols-[7rem_minmax(0,1fr)]">
                        <legend className="sr-only">{label}</legend>
                        <p className="font-semibold text-slate-800">{label}</p>
                        {guruOptions.length ? (
                            <div className="flex flex-wrap gap-2">
                                {guruOptions.map((guru) => {
                                    const checked = (form.data.schedule[day] ?? []).includes(String(guru.id));

                                    return (
                                        <label key={guru.id} className={`inline-flex cursor-pointer items-center gap-2 rounded-full border px-3 py-2 text-sm ${checked ? 'border-brand-blue bg-blue-50 text-brand-blue' : 'border-slate-200 text-slate-700'}`}>
                                            <input
                                                type="checkbox"
                                                checked={checked}
                                                onChange={() => toggleGuru(day, guru.id)}
                                                className="rounded border-slate-300 text-brand-blue focus:ring-brand-blue"
                                            />
                                            {guru.nama_lengkap}
                                        </label>
                                    );
                                })}
                            </div>
                        ) : <p className="text-sm text-slate-500">Belum ada data guru.</p>}
                    </fieldset>
                ))}
                <InputError message={form.errors.schedule} />
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p className="text-xs text-slate-500">Override harian yang sudah dibuat akan dipertahankan saat generate ulang.</p>
                    <button
                        type="submit"
                        disabled={form.processing || !activeTerm}
                        className="min-h-11 rounded-lg bg-brand-blue px-4 text-sm font-semibold text-white hover:bg-brand-navy disabled:opacity-50"
                    >
                        {form.processing ? 'Menerapkan...' : 'Terapkan ke Semester / Generate'}
                    </button>
                </div>
            </form>
        </section>
    );
}

function AttendanceSection({ kelas, tanggal, siswas, jpOptions }) {
    const [editingStudent, setEditingStudent] = useState(null);
    const form = useForm({
        tanggal,
        kelas_id: kelas.id,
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
            kelas_id: kelas.id,
            siswa_id: '',
            status: 'S',
            jp_ke: [],
            menit_terlambat: '',
            keterangan: '',
            catatan: '',
        });
    }, [tanggal, kelas.id]);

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
            kelas_id: kelas.id,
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
                <p className="mt-1 text-sm text-slate-600">{kelas.nama_kelas} · {tanggal}</p>
            </div>
            {siswas.length === 0 ? (
                <p className="rounded-xl bg-slate-50 px-4 py-6 text-sm text-slate-600">Belum ada siswa aktif pada kelas ini.</p>
            ) : (
                <>
                    <form onSubmit={submit} className="grid gap-4 rounded-xl bg-slate-50 p-4 md:grid-cols-2 xl:grid-cols-4">
                        <div>
                            <label htmlFor="attendance-student" className="mb-2 block text-sm font-semibold text-slate-800">Nama siswa</label>
                            <select id="attendance-student" value={form.data.siswa_id} onChange={(event) => form.setData('siswa_id', event.target.value)} className={inputClassName}>
                                <option value="">Pilih siswa</option>
                                {siswas.map((student) => <option key={student.id} value={student.id}>{student.nama_lengkap}</option>)}
                            </select>
                            <InputError message={form.errors.siswa_id} className="mt-2" />
                        </div>
                        <div>
                            <label htmlFor="attendance-status" className="mb-2 block text-sm font-semibold text-slate-800">Status</label>
                            <select id="attendance-status" value={form.data.status} onChange={(event) => form.setData('status', event.target.value)} className={inputClassName}>
                                {attendanceStatuses.filter(({ value }) => value !== 'H').map((status) => (
                                    <option key={status.value} value={status.value}>{status.label}</option>
                                ))}
                            </select>
                            <InputError message={form.errors.status} className="mt-2" />
                        </div>
                        {form.data.status === 'B' ? (
                            <fieldset className="xl:col-span-2">
                                <legend className="mb-2 text-sm font-semibold text-slate-800">Pilih JP bolos</legend>
                                <div className="flex flex-wrap gap-2">
                                    {jpOptions.map((period) => {
                                        const checked = form.data.jp_ke.map(Number).includes(period);

                                        return (
                                            <label key={period} className={`inline-flex min-h-10 min-w-10 cursor-pointer items-center justify-center rounded-full border px-3 text-sm font-semibold ${checked ? 'border-orange-500 bg-orange-50 text-orange-700' : 'border-slate-300 bg-white text-slate-700'}`}>
                                                <input type="checkbox" checked={checked} onChange={() => togglePeriod(period)} className="sr-only" />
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
                                <input id="attendance-late-minutes" type="number" min="1" max="1440" value={form.data.menit_terlambat} onChange={(event) => form.setData('menit_terlambat', event.target.value)} className={inputClassName} />
                                <InputError message={form.errors.menit_terlambat} className="mt-2" />
                            </div>
                        ) : <div />}
                        <div className="xl:col-span-3">
                            <label htmlFor="attendance-note" className="mb-2 block text-sm font-semibold text-slate-800">{form.data.status === 'B' ? 'Catatan bolos' : 'Keterangan'}</label>
                            <input id="attendance-note" value={form.data.status === 'B' ? form.data.catatan : form.data.keterangan} onChange={(event) => form.setData(form.data.status === 'B' ? 'catatan' : 'keterangan', event.target.value)} className={inputClassName} placeholder="Opsional" />
                        </div>
                        <div className="flex items-end gap-2">
                            <button type="submit" disabled={form.processing} className="min-h-11 rounded-lg bg-brand-blue px-4 text-sm font-semibold text-white hover:bg-brand-navy disabled:opacity-50">
                                {form.processing ? 'Menyimpan...' : editingStudent ? 'Simpan Perubahan' : 'Simpan'}
                            </button>
                            {editingStudent && <button type="button" onClick={() => { setEditingStudent(null); form.reset(); form.setData('status', 'S'); }} className="min-h-11 rounded-lg border border-slate-300 px-3 text-sm font-semibold text-slate-700">Batal</button>}
                        </div>
                        {form.data.status === 'B' && <p className="text-xs text-orange-700 md:col-span-2 xl:col-span-4">Status harian tetap H (atau status S/I/A yang sudah ada); rincian bolos dicatat per JP.</p>}
                    </form>
                    <div className="mt-6">
                        <h3 className="mb-3 font-bold text-slate-900">Siswa yang sudah diinput hari ini</h3>
                        {recordedStudents.length === 0 ? (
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
                                                    <div className="flex gap-3">
                                                        <button type="button" onClick={() => editStudent(student)} className="font-semibold text-brand-blue hover:underline">Edit</button>
                                                        <button type="button" onClick={() => deleteAttendance(student)} className="font-semibold text-rose-700 hover:underline">Hapus</button>
                                                    </div>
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
    kelas,
    tanggal,
    siswas,
    guruOptions,
    guruBkOptions,
    guruPiketSchedules,
    currentGuruId,
    suratIzin,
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
        kelas_id: kelas.id,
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
            kelas_id: kelas.id,
            menit_terlambat: '',
            alasan: '',
            guru_piket_id: String(currentGuruId ?? guruPiketSchedules[0]?.guru_id ?? ''),
            guru_bk_id: '',
            status_kembali: '',
        });
    }, [tanggal, kelas.id]);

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

    const filteredSurat = suratIzin.filter((surat) => surat.jenis === suratType);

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
                    <input value={form.data.nomor_surat} onChange={(event) => form.setData('nomor_surat', event.target.value)} className={inputClassName} />
                    <InputError message={form.errors.nomor_surat} className="mt-2" />
                </div>
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Jam</label>
                    <input type="time" value={form.data.jam} onChange={(event) => form.setData('jam', event.target.value)} className={inputClassName} />
                    <InputError message={form.errors.jam} className="mt-2" />
                </div>
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Kelas</label>
                    <input value={kelas.nama_kelas} readOnly className={`${inputClassName} bg-slate-100`} />
                </div>
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Siswa</label>
                    <select value={form.data.siswa_id} onChange={(event) => form.setData('siswa_id', event.target.value)} className={inputClassName}>
                        <option value="">Pilih siswa</option>
                        {siswas.map((student) => <option key={student.id} value={student.id}>{student.nama_lengkap}</option>)}
                    </select>
                    <InputError message={form.errors.siswa_id} className="mt-2" />
                </div>
                {form.data.jenis === 'masuk' && (
                    <div>
                        <label className="mb-2 block text-sm font-semibold text-slate-800">Terlambat (menit)</label>
                        <input type="number" min="1" max="1440" value={form.data.menit_terlambat} onChange={(event) => form.setData('menit_terlambat', event.target.value)} className={inputClassName} />
                        <InputError message={form.errors.menit_terlambat} className="mt-2" />
                    </div>
                )}
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Guru Piket</label>
                    <select value={form.data.guru_piket_id} onChange={(event) => form.setData('guru_piket_id', event.target.value)} className={inputClassName}>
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
                    <select value={form.data.guru_bk_id} onChange={(event) => form.setData('guru_bk_id', event.target.value)} className={inputClassName}>
                        <option value="">Pilih Guru BK</option>
                        {guruBkOptions.map((guru) => <option key={guru.id} value={guru.id}>{guru.name}</option>)}
                    </select>
                    <InputError message={form.errors.guru_bk_id} className="mt-2" />
                </div>
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Status kembali</label>
                    <input value={form.data.status_kembali} onChange={(event) => form.setData('status_kembali', event.target.value)} className={inputClassName} placeholder="Opsional" />
                    <InputError message={form.errors.status_kembali} className="mt-2" />
                </div>
                <div className="md:col-span-2 xl:col-span-3">
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Alasan</label>
                    <textarea value={form.data.alasan} onChange={(event) => form.setData('alasan', event.target.value)} className={`${inputClassName} min-h-20 py-2`} />
                    <InputError message={form.errors.alasan} className="mt-2" />
                </div>
                <div className="flex flex-wrap gap-3 md:col-span-2 xl:col-span-3">
                    <button type="submit" disabled={form.processing} className="min-h-11 rounded-lg bg-brand-blue px-4 text-sm font-semibold text-white hover:bg-brand-navy disabled:opacity-50">
                        {form.processing ? 'Menyimpan...' : editingSurat ? 'Simpan Perubahan' : 'Simpan Surat'}
                    </button>
                    {editingSurat && (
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
                                        <button type="button" onClick={() => editSurat(surat)} className="font-semibold text-brand-blue hover:underline">Ubah</button>
                                        <button type="button" onClick={() => router.delete(route('guru-piket.surat-izin.destroy', surat.id), { preserveScroll: true })} className="font-semibold text-rose-700 hover:underline">Hapus</button>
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
        alasan: '',
    });

    useEffect(() => {
        setEditingReport(null);
        form.setData({
            tanggal,
            guru_id: '',
            kelas_id: String(kelasId),
            jp_ke: [],
            rincian_tugas: '',
            alasan: '',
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
        const options = { preserveScroll: true, onSuccess: () => setEditingReport(null) };

        if (editingReport) {
            form.put(route('guru-piket.guru-tidak-hadir.update', editingReport), options);
        } else {
            form.post(route('guru-piket.guru-tidak-hadir.store'), options);
        }
    };

    const editReport = (report) => {
        setEditingReport(report.id);
        form.setData({
            tanggal: report.tanggal,
            guru_id: String(report.guru_id),
            kelas_id: String(report.kelas_id),
            jp_ke: String(report.jp_ke).split(',').map((period) => Number(period.trim())).filter(Number.isFinite),
            rincian_tugas: report.rincian_tugas ?? '',
            alasan: report.alasan,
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
                    <select value={form.data.guru_id} onChange={(event) => form.setData({ ...form.data, guru_id: event.target.value, kelas_id: '', jp_ke: [] })} className={inputClassName}>
                        <option value="">Pilih guru</option>
                        {guruOptions.map((guru) => <option key={guru.id} value={guru.id}>{guru.nama_lengkap}</option>)}
                    </select>
                    <InputError message={form.errors.guru_id} className="mt-2" />
                </div>
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Kelas</label>
                    <select value={form.data.kelas_id} onChange={(event) => form.setData({ ...form.data, kelas_id: event.target.value, jp_ke: [] })} className={inputClassName} disabled={scheduleLoading || scheduleOptions.length === 0}>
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
                                    <label key={period.jp_ke} className={`inline-flex min-h-10 min-w-10 items-center justify-center rounded-full border px-3 text-sm font-semibold ${checked ? 'border-brand-blue bg-blue-50 text-brand-blue' : 'border-slate-300 text-slate-700'} ${disabled ? 'cursor-not-allowed opacity-40' : 'cursor-pointer'}`}>
                                        <input
                                            type="checkbox"
                                            checked={checked}
                                            disabled={disabled}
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
                    <textarea value={form.data.rincian_tugas} onChange={(event) => form.setData('rincian_tugas', event.target.value)} className={`${inputClassName} min-h-20 py-2`} />
                    <InputError message={form.errors.rincian_tugas} className="mt-2" />
                </div>
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Alasan tidak hadir</label>
                    <input list="teacher-absence-reasons" value={form.data.alasan} onChange={(event) => form.setData('alasan', event.target.value)} className={inputClassName} placeholder="Pilih atau tulis alasan" />
                    <datalist id="teacher-absence-reasons">
                        {['Sakit', 'Izin', 'Tugas kedinasan', 'Cuti', 'Keperluan keluarga', 'Lainnya'].map((reason) => <option key={reason} value={reason} />)}
                    </datalist>
                    <InputError message={form.errors.alasan} className="mt-2" />
                </div>
                <div className="flex items-end">
                    <button type="submit" disabled={form.processing || scheduleLoading} className="min-h-11 rounded-lg bg-brand-blue px-4 text-sm font-semibold text-white hover:bg-brand-navy disabled:opacity-50">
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
                                    <div className="flex gap-2">
                                        <button type="button" onClick={() => editReport(report)} className="font-semibold text-brand-blue hover:underline">Ubah</button>
                                        <button type="button" onClick={() => router.delete(route('guru-piket.guru-tidak-hadir.destroy', report.id), { preserveScroll: true })} className="font-semibold text-rose-700 hover:underline">Hapus</button>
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

export default function GuruPiketIndex({
    tanggal,
    kelas,
    kelasOptions = [],
    siswas = [],
    guruPiketSchedules = [],
    guruOptions = [],
    guruBkOptions = [],
    suratIzin = [],
    guruTidakHadir = [],
    canManageSchedules = false,
    canManagePiketActions = false,
    canManageSelectedClass = false,
    currentGuruId = null,
    jpOptions = [],
    activeTerm = null,
    routineSchedules = {},
}) {
    const { auth = {}, roleCapabilities = {}, flash = {} } = usePage().props;
    const userRole = auth?.user?.role ?? 'guru';
    const filterForm = useForm({
        tanggal,
        kelas_id: String(kelas?.id ?? ''),
    });
    const [activeTab, setActiveTab] = useState('jadwal');
    const navigation = roleNavigationItems(userRole, 'guru-piket', {
        isWaliKelas: roleCapabilities.is_wali_kelas,
        hasPklClass: roleCapabilities.has_rapor_pkl,
        waliKelasName: roleCapabilities.wali_kelas_name,
    });

    useEffect(() => {
        filterForm.setData({
            tanggal,
            kelas_id: String(kelas?.id ?? ''),
        });
    }, [tanggal, kelas?.id]);

    const updateFilters = (field, value) => {
        const next = { ...filterForm.data, [field]: value };
        filterForm.setData(next);
        router.get(route('guru-piket.index'), next, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    };

    const tabs = [
        ['jadwal', 'Jadwal & Penugasan Guru Piket'],
        ['absensi', 'Input Kehadiran Siswa'],
        ['surat', 'Surat Izin Masuk & Keluar'],
        ['guru-tidak-hadir', 'Laporan Guru Tidak Hadir'],
    ];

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
                <section className={sectionClassName}>
                    <div className="grid gap-4 md:grid-cols-2">
                        <div>
                            <label htmlFor="guru-piket-date" className="mb-2 block text-sm font-semibold text-slate-800">Tanggal</label>
                            <input
                                id="guru-piket-date"
                                type="date"
                                value={filterForm.data.tanggal}
                                onChange={(event) => updateFilters('tanggal', event.target.value)}
                                className={inputClassName}
                            />
                        </div>
                        <div>
                            <label htmlFor="guru-piket-class" className="mb-2 block text-sm font-semibold text-slate-800">Kelas</label>
                            <select
                                id="guru-piket-class"
                                value={filterForm.data.kelas_id}
                                onChange={(event) => updateFilters('kelas_id', event.target.value)}
                                className={inputClassName}
                            >
                                <option value="">Pilih kelas</option>
                                {kelasOptions.map((option) => <option key={option.id} value={option.id}>{option.nama_kelas}</option>)}
                            </select>
                        </div>
                    </div>
                </section>
                <div role="tablist" aria-label="Modul Guru Piket" className="flex gap-2 overflow-x-auto border-b border-slate-200">
                    {tabs.map(([id, label]) => (
                        <button
                            key={id}
                            id={`guru-piket-tab-${id}`}
                            type="button"
                            role="tab"
                            aria-selected={activeTab === id}
                            aria-controls={`guru-piket-panel-${id}`}
                            onClick={() => setActiveTab(id)}
                            className={`min-h-11 shrink-0 border-b-2 px-4 text-sm font-semibold ${activeTab === id ? 'border-brand-blue text-brand-blue' : 'border-transparent text-slate-500 hover:text-slate-800'}`}
                        >
                            {label}
                        </button>
                    ))}
                </div>
                <div id={`guru-piket-panel-${activeTab}`} role="tabpanel" aria-labelledby={`guru-piket-tab-${activeTab}`}>
                    {activeTab === 'jadwal' && (
                        <div className="flex flex-col gap-6">
                            {canManageSchedules && (
                                <RoutineScheduleAssignments
                                    activeTerm={activeTerm}
                                    routineSchedules={routineSchedules}
                                    guruOptions={guruOptions}
                                />
                            )}
                            {canManageSchedules && (
                                <ScheduleAssignments
                                    tanggal={tanggal}
                                    schedules={guruPiketSchedules}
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
                                                <span className="ml-2 text-xs font-normal text-slate-500">
                                                    {schedule.is_rutin ? 'Rutin semester' : 'Override harian'}
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </section>
                        </div>
                    )}
                    {activeTab === 'absensi' && (
                        kelas && canManageSelectedClass ? (
                            <AttendanceSection key={`absensi-${tanggal}-${kelas.id}`} kelas={kelas} tanggal={tanggal} siswas={siswas} jpOptions={jpOptions} />
                        ) : (
                            <section className={sectionClassName}>
                                <p className="text-sm text-slate-600">
                                    {kelasOptions.length === 0
                                        ? 'Anda belum memiliki kelas wali atau jadwal piket untuk tanggal ini.'
                                        : 'Pilih kelas yang dapat Anda kelola untuk menginput kehadiran siswa.'}
                                </p>
                            </section>
                        )
                    )}
                    {activeTab === 'surat' && (
                        canManagePiketActions && kelas ? (
                            <SuratIzinSection
                                key={`surat-${tanggal}-${kelas.id}`}
                                kelas={kelas}
                                tanggal={tanggal}
                                siswas={siswas}
                                guruOptions={guruOptions}
                                guruBkOptions={guruBkOptions}
                                guruPiketSchedules={guruPiketSchedules}
                                currentGuruId={currentGuruId}
                                suratIzin={suratIzin}
                            />
                        ) : (
                            <section className={sectionClassName}><p className="text-sm text-slate-600">Surat izin hanya dapat dikelola petugas piket atau pengelola modul pada tanggal yang dipilih.</p></section>
                        )
                    )}
                    {activeTab === 'guru-tidak-hadir' && (
                        canManagePiketActions && kelas ? (
                            <GuruTidakHadirSection
                                key={`tidak-hadir-${tanggal}-${kelas.id}`}
                                tanggal={tanggal}
                                kelasId={kelas.id}
                                guruOptions={guruOptions}
                                guruTidakHadir={guruTidakHadir}
                            />
                        ) : (
                            <section className={sectionClassName}><p className="text-sm text-slate-600">Laporan guru tidak hadir hanya dapat dikelola petugas piket atau pengelola modul pada tanggal yang dipilih.</p></section>
                        )
                    )}
                </div>
            </div>
        </DashboardLayout>
    );
}
