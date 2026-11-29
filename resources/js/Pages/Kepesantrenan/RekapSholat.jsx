import roleNavigationItems from '@/Components/RoleNavigationItems';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const defaultMonths = [];

export default function RekapSholat({
    tahunAjaranAktif,
    kelasOptions = [],
    selectedKelasId = '',
    months = defaultMonths,
    activeMonths = [],
    templates,
    siswas = [],
    isWaliKelas = false,
}) {
    const [selectedMonth, setSelectedMonth] = useState(String(activeMonths[0]?.bulan ?? ''));
    const monthForm = useForm({ months });
    const templateForm = useForm(templates ?? { template_akhlak: '', template_kepribadian: '' });
    const attendanceForm = useForm({
        kelas_id: selectedKelasId,
        bulan: selectedMonth,
        rekap: [],
    });

    useEffect(() => {
        monthForm.setData('months', months);
    }, [months]);

    useEffect(() => {
        setSelectedMonth(String(activeMonths[0]?.bulan ?? ''));
    }, [activeMonths]);

    useEffect(() => {
        attendanceForm.setData({
            kelas_id: selectedKelasId,
            bulan: selectedMonth,
            rekap: siswas.map((student) => {
                const record = student.rekap?.[selectedMonth] ?? {};

                return {
                    siswa_id: student.id,
                    hadir_dhuha: record.hadir_dhuha ?? 0,
                    hadir_dhuhur: record.hadir_dhuhur ?? 0,
                };
            }),
        });
    }, [selectedKelasId, selectedMonth, siswas]);

    const saveMonths = (event) => {
        event.preventDefault();
        monthForm.put(route('kepesantrenan.rekap-sholat.months.update'), { preserveScroll: true });
    };

    const saveTemplates = (event) => {
        event.preventDefault();
        templateForm.put(route('kepesantrenan.rekap-sholat.templates.update'), { preserveScroll: true });
    };

    const saveAttendance = (event) => {
        event.preventDefault();
        attendanceForm.post(route('kepesantrenan.rekap-sholat.attendance.store'), { preserveScroll: true });
    };

    const updateAttendance = (index, key, value) => {
        attendanceForm.setData('rekap', attendanceForm.data.rekap.map((row, rowIndex) => (
            rowIndex === index ? { ...row, [key]: value } : row
        )));
    };

    const calculatePreview = (student, index) => {
        const totals = activeMonths.reduce((result, month) => {
            const currentRecord = String(month.bulan) === selectedMonth
                ? attendanceForm.data.rekap[index]
                : student.rekap?.[month.bulan];

            result.targetDhuha += Number(month.target_dhuha);
            result.targetDhuhur += Number(month.target_dhuhur);
            result.presentDhuha += Number(currentRecord?.hadir_dhuha ?? 0);
            result.presentDhuhur += Number(currentRecord?.hadir_dhuhur ?? 0);

            return result;
        }, { targetDhuha: 0, targetDhuhur: 0, presentDhuha: 0, presentDhuhur: 0 });
        const percent = (present, target) => target > 0 ? Math.min(100, Math.round((present / target) * 100)) : 0;
        const dhuha = percent(totals.presentDhuha, totals.targetDhuha);
        const dhuhur = percent(totals.presentDhuhur, totals.targetDhuhur);
        const average = Math.round((dhuha + dhuhur) / 2);
        const grade = (score) => score >= 76
            ? { predikat: 'A', keterangan: 'Sangat Aktif', label: 'Sangat Baik' }
            : score >= 51
                ? { predikat: 'B', keterangan: 'Aktif', label: 'Baik' }
                : score >= 26
                    ? { predikat: 'C', keterangan: 'Cukup Aktif', label: 'Cukup Baik' }
                    : { predikat: 'D', keterangan: 'Kurang Aktif', label: 'Kurang Baik' };
        const dhuhaGrade = grade(dhuha);
        const dhuhurGrade = grade(dhuhur);
        const averageGrade = grade(average);
        const fill = (template) => (template ?? '').replaceAll('{predikat}', averageGrade.label);

        return {
            dhuhaGrade,
            dhuhurGrade,
            averageGrade,
            persentase_rata_rata: average,
            akhlak: fill(templates?.template_akhlak),
            kepribadian: fill(templates?.template_kepribadian),
        };
    };

    return (
        <DashboardLayout
            title="Rekap Sholat Kepesantrenan"
            subtitle="Atur bulan aktif, target hari efektif, template deskripsi, dan kehadiran sholat."
            roleLabel="Kaprog Kepesantrenan"
            navigation={roleNavigationItems('guru', 'rekap-sholat', { isKaprog: true, isWaliKelas })}
        >
            <Head title="Rekap Sholat Kepesantrenan" />

            <div className="flex flex-col gap-6">
                <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div className="mb-5">
                        <h2 className="text-lg font-bold text-slate-900">Bulan Aktif dan Target Hari Efektif</h2>
                        <p className="mt-1 text-sm text-slate-500">
                            {tahunAjaranAktif
                                ? `${tahunAjaranAktif.nama_tahun} · Semester ${tahunAjaranAktif.semester}`
                                : 'Tahun ajaran aktif belum ditetapkan.'}
                        </p>
                    </div>
                    <form onSubmit={saveMonths}>
                        <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                            {monthForm.data.months.map((month, index) => (
                                <div key={month.bulan} className="grid grid-cols-[1fr_auto_auto] items-center gap-3 rounded-xl border border-slate-200 p-3">
                                    <label className="flex items-center gap-2 text-sm font-semibold text-slate-800">
                                        <input
                                            type="checkbox"
                                            checked={Boolean(month.is_aktif)}
                                            onChange={(event) => monthForm.setData('months', monthForm.data.months.map((item, itemIndex) => (
                                                itemIndex === index ? { ...item, is_aktif: event.target.checked } : item
                                            )))}
                                            className="rounded border-slate-300 text-indigo-600"
                                        />
                                        {month.nama_bulan}
                                    </label>
                                    <label className="text-center text-[11px] text-slate-500">
                                        Dhuha
                                        <input
                                            type="number"
                                            min="0"
                                            max="31"
                                            aria-label={`Target Dhuha ${month.nama_bulan}`}
                                            value={month.target_dhuha}
                                            onChange={(event) => monthForm.setData('months', monthForm.data.months.map((item, itemIndex) => (
                                                itemIndex === index ? { ...item, target_dhuha: event.target.value } : item
                                            )))}
                                            className="mt-1 block w-16 rounded-lg border-slate-300 px-2 py-1 text-sm text-slate-900"
                                        />
                                    </label>
                                    <label className="text-center text-[11px] text-slate-500">
                                        Dhuhur
                                        <input
                                            type="number"
                                            min="0"
                                            max="31"
                                            aria-label={`Target Dhuhur ${month.nama_bulan}`}
                                            value={month.target_dhuhur}
                                            onChange={(event) => monthForm.setData('months', monthForm.data.months.map((item, itemIndex) => (
                                                itemIndex === index ? { ...item, target_dhuhur: event.target.value } : item
                                            )))}
                                            className="mt-1 block w-16 rounded-lg border-slate-300 px-2 py-1 text-sm text-slate-900"
                                        />
                                    </label>
                                </div>
                            ))}
                        </div>
                        {monthForm.errors.months && <p className="mt-3 text-sm text-rose-600">{monthForm.errors.months}</p>}
                        <button disabled={monthForm.processing || !tahunAjaranAktif} className="mt-5 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">
                            Simpan Bulan dan Target
                        </button>
                    </form>
                </section>

                <form onSubmit={saveTemplates} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <h2 className="text-lg font-bold text-slate-900">Template Deskripsi Global</h2>
                    <p className="mt-1 text-sm text-slate-500">Penanda <code className="rounded bg-slate-100 px-1.5 py-0.5">{'{predikat}'}</code> akan diganti otomatis dengan label capaian siswa.</p>
                    <div className="mt-5 grid gap-4 lg:grid-cols-2">
                        <label className="text-sm font-semibold text-slate-700">
                            Akhlak
                            <textarea
                                rows="4"
                                required
                                value={templateForm.data.template_akhlak}
                                onChange={(event) => templateForm.setData('template_akhlak', event.target.value)}
                                className="mt-2 block w-full rounded-xl border-slate-300 text-sm font-normal"
                            />
                            {templateForm.errors.template_akhlak && <span className="mt-1 block font-normal text-rose-600">{templateForm.errors.template_akhlak}</span>}
                        </label>
                        <label className="text-sm font-semibold text-slate-700">
                            Kepribadian
                            <textarea
                                rows="4"
                                required
                                value={templateForm.data.template_kepribadian}
                                onChange={(event) => templateForm.setData('template_kepribadian', event.target.value)}
                                className="mt-2 block w-full rounded-xl border-slate-300 text-sm font-normal"
                            />
                            {templateForm.errors.template_kepribadian && <span className="mt-1 block font-normal text-rose-600">{templateForm.errors.template_kepribadian}</span>}
                        </label>
                    </div>
                    <button disabled={templateForm.processing || !tahunAjaranAktif} className="mt-4 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">Simpan Template</button>
                </form>

                <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 className="text-lg font-bold text-slate-900">Rekap Kehadiran Sholat</h2>
                            <p className="mt-1 text-sm text-slate-500">Ringkasan predikat dihitung dari seluruh bulan aktif yang sudah diinput.</p>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <label className="text-sm font-semibold text-slate-700">
                                Kelas
                                <select
                                    value={selectedKelasId}
                                    onChange={(event) => router.get(route('kepesantrenan.rekap-sholat.index'), { kelas_id: event.target.value }, { preserveState: true, preserveScroll: true, replace: true })}
                                    className="mt-1 block w-full rounded-xl border-slate-300 text-sm"
                                >
                                    {kelasOptions.map((item) => <option key={item.id} value={item.id}>{item.nama_kelas}</option>)}
                                </select>
                            </label>
                            <label className="text-sm font-semibold text-slate-700">
                                Bulan Input
                                <select value={selectedMonth} onChange={(event) => setSelectedMonth(event.target.value)} className="mt-1 block w-full rounded-xl border-slate-300 text-sm">
                                    {activeMonths.map((month) => <option key={month.bulan} value={month.bulan}>{month.nama_bulan}</option>)}
                                </select>
                            </label>
                        </div>
                    </div>

                    {activeMonths.length === 0 ? (
                        <p className="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Belum ada bulan aktif. Aktifkan bulan dan isi target terlebih dahulu.</p>
                    ) : siswas.length === 0 ? (
                        <p className="mt-5 rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">Tidak ada siswa aktif pada kelas ini.</p>
                    ) : (
                        <form onSubmit={saveAttendance} className="mt-5">
                            <div className="overflow-x-auto">
                                <table className="min-w-[900px] divide-y divide-slate-100 text-left text-sm">
                                    <thead className="bg-slate-50 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th className="px-3 py-3">Siswa</th>
                                            <th className="px-3 py-3">NISN</th>
                                            <th className="px-3 py-3">Hadir Dhuha</th>
                                            <th className="px-3 py-3">Hadir Dhuhur</th>
                                            <th className="px-3 py-3">Predikat</th>
                                            <th className="px-3 py-3">Deskripsi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {siswas.map((student, index) => {
                                            const preview = calculatePreview(student, index);
                                            const monthTargets = activeMonths.find(
                                                (month) => String(month.bulan) === selectedMonth,
                                            );

                                            return (
                                                <tr key={student.id} className="align-top">
                                                    <td className="px-3 py-3 font-semibold text-slate-800">{student.nama_lengkap}</td>
                                                    <td className="px-3 py-3 text-slate-600">{student.nisn || '—'}</td>
                                                    <td className="px-3 py-3">
                                                        <input
                                                            type="number"
                                                            min="0"
                                                            max={monthTargets?.target_dhuha ?? 0}
                                                            value={attendanceForm.data.rekap[index]?.hadir_dhuha ?? 0}
                                                            onChange={(event) => updateAttendance(index, 'hadir_dhuha', event.target.value)}
                                                            className="w-24 rounded-lg border-slate-300 text-sm"
                                                            aria-label={`Hadir Dhuha ${student.nama_lengkap}`}
                                                        />
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        <input
                                                            type="number"
                                                            min="0"
                                                            max={monthTargets?.target_dhuhur ?? 0}
                                                            value={attendanceForm.data.rekap[index]?.hadir_dhuhur ?? 0}
                                                            onChange={(event) => updateAttendance(index, 'hadir_dhuhur', event.target.value)}
                                                            className="w-24 rounded-lg border-slate-300 text-sm"
                                                            aria-label={`Hadir Dhuhur ${student.nama_lengkap}`}
                                                        />
                                                    </td>
                                                    <td className="px-3 py-3">
                                                        <span className="block font-bold text-indigo-700">Akhlak / Kepribadian: {preview.averageGrade.predikat}</span>
                                                        <span className="mt-1 block text-xs text-slate-500">Dhuha {preview.dhuhaGrade.predikat} · Dhuhur {preview.dhuhurGrade.predikat} · Rata-rata {preview.persentase_rata_rata}%</span>
                                                    </td>
                                                    <td className="max-w-sm px-3 py-3 text-xs leading-5 text-slate-600">
                                                        <div>{preview.akhlak}</div>
                                                        <div className="mt-1">{preview.kepribadian}</div>
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>
                            {attendanceForm.errors.rekap && <p className="mt-3 text-sm text-rose-600">{attendanceForm.errors.rekap}</p>}
                            <button disabled={attendanceForm.processing} className="mt-5 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">Simpan Rekap Bulan Ini</button>
                        </form>
                    )}
                </section>
            </div>
        </DashboardLayout>
    );
}
