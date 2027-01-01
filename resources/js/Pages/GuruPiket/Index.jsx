import InputError from '@/Components/InputError';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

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
                <h2 className="text-lg font-bold text-slate-900">Penugasan Guru Piket</h2>
                <p className="mt-1 text-sm text-slate-600">Tentukan guru yang bertugas pada {tanggal}.</p>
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

function AttendanceRow({ student, tanggal, kelasId, jpOptions }) {
    const form = useForm({
        tanggal,
        kelas_id: kelasId,
        siswa_id: student.id,
        status: student.jp_ke.length > 0 ? 'B' : student.status,
        jp_ke: student.jp_ke,
        menit_terlambat: student.menit_terlambat ?? '',
        keterangan: student.keterangan ?? '',
        catatan: student.catatan ?? '',
    });

    useEffect(() => {
        const status = student.jp_ke.length > 0 ? 'B' : student.status;
        form.setData({
            tanggal,
            kelas_id: kelasId,
            siswa_id: student.id,
            status,
            jp_ke: student.jp_ke,
            menit_terlambat: student.menit_terlambat ?? '',
            keterangan: student.keterangan ?? '',
            catatan: student.catatan ?? '',
        });
    }, [student, tanggal, kelasId]);

    const submit = (event) => {
        event.preventDefault();
        form.post(route('guru-piket.absensi.store'), { preserveScroll: true });
    };

    const togglePeriod = (period) => {
        const selected = form.data.jp_ke.map(Number);
        form.setData('jp_ke', selected.includes(period)
            ? selected.filter((value) => value !== period)
            : [...selected, period].sort((a, b) => a - b));
    };

    return (
        <form onSubmit={submit} className="grid gap-4 border-t border-slate-100 py-4 first:border-t-0 md:grid-cols-[minmax(12rem,1fr)_minmax(11rem,0.8fr)_minmax(10rem,0.6fr)_minmax(12rem,1fr)_auto] md:items-start">
            <div>
                <p className="font-semibold text-slate-900">{student.nama_lengkap}</p>
                <p className="mt-1 text-xs text-slate-500">{student.nis || student.nisn || '—'}</p>
                {form.data.status === 'B' && student.status !== 'H' && (
                    <p className="mt-1 text-xs text-amber-700">Status harian tetap {student.status}.</p>
                )}
            </div>
            <div>
                <label className="mb-2 block text-sm font-semibold text-slate-800">Status</label>
                <select
                    value={form.data.status}
                    onChange={(event) => form.setData('status', event.target.value)}
                    className={inputClassName}
                >
                    {attendanceStatuses.map((status) => (
                        <option key={status.value} value={status.value}>{status.label}</option>
                    ))}
                </select>
                <InputError message={form.errors.status} className="mt-2" />
            </div>
            {form.data.status === 'B' ? (
                <fieldset>
                    <legend className="mb-2 text-sm font-semibold text-slate-800">Jam ke</legend>
                    <div className="flex flex-wrap gap-x-3 gap-y-2">
                        {jpOptions.map((period) => (
                            <label key={period} className="inline-flex items-center gap-1.5 text-sm text-slate-700">
                                <input
                                    type="checkbox"
                                    checked={form.data.jp_ke.map(Number).includes(period)}
                                    onChange={() => togglePeriod(period)}
                                    className="rounded border-slate-300 text-brand-blue focus:ring-brand-blue"
                                />
                                {period}
                            </label>
                        ))}
                    </div>
                    <InputError message={form.errors.jp_ke} className="mt-2" />
                </fieldset>
            ) : form.data.status === 'T' ? (
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Terlambat (menit)</label>
                    <input
                        type="number"
                        min="1"
                        max="1440"
                        value={form.data.menit_terlambat}
                        onChange={(event) => form.setData('menit_terlambat', event.target.value)}
                        className={inputClassName}
                    />
                    <InputError message={form.errors.menit_terlambat} className="mt-2" />
                </div>
            ) : <div />}
            <div>
                <label className="mb-2 block text-sm font-semibold text-slate-800">
                    {form.data.status === 'B' ? 'Catatan bolos' : 'Keterangan'}
                </label>
                <input
                    value={form.data.status === 'B' ? form.data.catatan : form.data.keterangan}
                    onChange={(event) => form.setData(
                        form.data.status === 'B' ? 'catatan' : 'keterangan',
                        event.target.value,
                    )}
                    className={inputClassName}
                    placeholder="Opsional"
                />
            </div>
            <div className="flex items-end">
                <button type="submit" disabled={form.processing} className="min-h-11 w-full rounded-lg bg-brand-blue px-4 text-sm font-semibold text-white hover:bg-brand-navy disabled:opacity-50 md:w-auto">
                    {form.processing ? 'Menyimpan...' : 'Simpan'}
                </button>
            </div>
            {Object.keys(form.errors).length > 0 && (
                <p className="text-sm text-rose-700 md:col-span-5" role="alert">
                    Periksa kembali status, jam pelajaran, atau jumlah menit.
                </p>
            )}
        </form>
    );
}

function AttendanceSection({ kelas, tanggal, siswas, jpOptions }) {
    return (
        <section className={sectionClassName}>
            <div className="mb-3">
                <h2 className="text-lg font-bold text-slate-900">Kehadiran Siswa</h2>
                <p className="mt-1 text-sm text-slate-600">{kelas.nama_kelas} · {tanggal}</p>
            </div>
            {siswas.length === 0 ? (
                <p className="rounded-xl bg-slate-50 px-4 py-6 text-sm text-slate-600">Belum ada siswa aktif pada kelas ini.</p>
            ) : (
                <div>
                    {siswas.map((student) => (
                        <AttendanceRow
                            key={`${kelas.id}-${student.id}`}
                            student={student}
                            tanggal={tanggal}
                            kelasId={kelas.id}
                            jpOptions={jpOptions}
                        />
                    ))}
                </div>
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
    const form = useForm({
        nomor_surat: '',
        jenis: 'masuk',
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
            jenis: 'masuk',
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

    return (
        <section className={sectionClassName}>
            <div className="mb-5">
                <h2 className="text-lg font-bold text-slate-900">Surat Izin Masuk & Keluar</h2>
                <p className="mt-1 text-sm text-slate-600">Surat izin masuk dengan menit terlambat tersinkron sebagai status T.</p>
            </div>
            <form onSubmit={submit} className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Jenis surat</label>
                    <select
                        value={form.data.jenis}
                        onChange={(event) => {
                            form.setData('jenis', event.target.value);
                            if (event.target.value === 'keluar') {
                                form.setData('menit_terlambat', '');
                            }
                        }}
                        className={inputClassName}
                    >
                        <option value="masuk">Izin Masuk</option>
                        <option value="keluar">Izin Keluar</option>
                    </select>
                    <InputError message={form.errors.jenis} className="mt-2" />
                </div>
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
            <div className="mt-6 overflow-x-auto">
                <table className="min-w-full divide-y divide-slate-100 text-left text-sm">
                    <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>{['Siswa', 'Jenis', 'Jam', 'Terlambat', 'Guru BK', 'Aksi'].map((label) => <th key={label} className="whitespace-nowrap px-3 py-3">{label}</th>)}</tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                        {suratIzin.length === 0 ? (
                            <tr><td colSpan="6" className="px-3 py-6 text-center text-slate-500">Belum ada surat izin pada tanggal ini.</td></tr>
                        ) : suratIzin.map((surat) => (
                            <tr key={surat.id}>
                                <td className="px-3 py-3 font-medium text-slate-800">{surat.siswa}</td>
                                <td className="px-3 py-3">{surat.jenis === 'masuk' ? 'Masuk' : 'Keluar'}</td>
                                <td className="px-3 py-3">{surat.jam}</td>
                                <td className="px-3 py-3">{surat.menit_terlambat ? `${surat.menit_terlambat} menit` : '—'}</td>
                                <td className="px-3 py-3">{surat.guru_bk || '—'}</td>
                                <td className="px-3 py-3">
                                    <div className="flex gap-2">
                                        <button type="button" onClick={() => editSurat(surat)} className="font-semibold text-brand-blue hover:underline">Ubah</button>
                                        <button type="button" onClick={() => router.delete(route('guru-piket.surat-izin.destroy', surat.id), { preserveScroll: true })} className="font-semibold text-rose-700 hover:underline">Hapus</button>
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
        form.setData('jp_ke', selected.includes(period)
            ? selected.filter((value) => value !== period)
            : [...selected, period].sort((a, b) => a - b));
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
                        {(selectedSchedule?.periods ?? []).map((period) => (
                            <label key={period} className="inline-flex items-center gap-1.5 text-sm text-slate-700">
                                <input type="checkbox" checked={form.data.jp_ke.includes(period)} onChange={() => togglePeriod(period)} className="rounded border-slate-300 text-brand-blue focus:ring-brand-blue" />
                                {period}
                            </label>
                        ))}
                        {selectedSchedule?.periods?.length === 0 && <span className="text-sm text-slate-500">Tidak ada jam pada jadwal.</span>}
                    </div>
                    <InputError message={form.errors.jp_ke} className="mt-2" />
                </fieldset>
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Rincian tugas</label>
                    <textarea value={form.data.rincian_tugas} onChange={(event) => form.setData('rincian_tugas', event.target.value)} className={`${inputClassName} min-h-20 py-2`} />
                    <InputError message={form.errors.rincian_tugas} className="mt-2" />
                </div>
                <div>
                    <label className="mb-2 block text-sm font-semibold text-slate-800">Alasan tidak hadir</label>
                    <textarea value={form.data.alasan} onChange={(event) => form.setData('alasan', event.target.value)} className={`${inputClassName} min-h-20 py-2`} />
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
                        <tr>{['Guru', 'Jam ke', 'Kelas', 'Rincian tugas', 'Alasan', 'Aksi'].map((label) => <th key={label} className="whitespace-nowrap px-3 py-3">{label}</th>)}</tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                        {guruTidakHadir.length === 0 ? (
                            <tr><td colSpan="6" className="px-3 py-6 text-center text-slate-500">Belum ada laporan pada tanggal ini.</td></tr>
                        ) : guruTidakHadir.map((report) => (
                            <tr key={report.id}>
                                <td className="px-3 py-3 font-medium text-slate-800">{report.guru}</td>
                                <td className="px-3 py-3">{report.jp_ke}</td>
                                <td className="px-3 py-3">{report.kelas}</td>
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
}) {
    const { auth = {}, roleCapabilities = {}, flash = {} } = usePage().props;
    const userRole = auth?.user?.role ?? 'guru';
    const filterForm = useForm({
        tanggal,
        kelas_id: String(kelas?.id ?? ''),
    });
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
            preserveState: false,
            replace: true,
        });
    };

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
                {canManageSchedules && (
                    <ScheduleAssignments
                        tanggal={tanggal}
                        schedules={guruPiketSchedules}
                        guruOptions={guruOptions}
                    />
                )}
                {kelas && canManageSelectedClass ? (
                    <AttendanceSection kelas={kelas} tanggal={tanggal} siswas={siswas} jpOptions={jpOptions} />
                ) : (
                    <section className={sectionClassName}>
                        <p className="text-sm text-slate-600">
                            {kelasOptions.length === 0
                                ? 'Anda belum memiliki kelas wali atau jadwal piket untuk tanggal ini.'
                                : 'Pilih kelas untuk melihat dan memperbarui kehadiran siswa.'}
                        </p>
                    </section>
                )}
                {canManagePiketActions && kelas && (
                    <>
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
                        <GuruTidakHadirSection
                            key={`tidak-hadir-${tanggal}-${kelas.id}`}
                            tanggal={tanggal}
                            kelasId={kelas.id}
                            guruOptions={guruOptions}
                            guruTidakHadir={guruTidakHadir}
                        />
                    </>
                )}
            </div>
        </DashboardLayout>
    );
}
