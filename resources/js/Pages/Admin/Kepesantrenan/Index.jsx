import AdminNavigationItems from '@/Components/AdminNavigationItems';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function KepesantrenanIndex({
    mapels = [],
    levels = [],
    levelSubjects = {},
    teachers = [],
    classes = [],
    tahunAjaranAktif,
    isKurikulumManager = false,
}) {
    const [editingMapel, setEditingMapel] = useState(null);
    const mapelForm = useForm({ nama_mapel: '', kode_mapel: '', kkm: 75, is_active: true });
    const levelForm = useForm({ tingkat: levels[0] ?? 'X', mapel_ids: levelSubjects[levels[0]] ?? [] });
    const assignmentForm = useForm({ user_id: '', kelas_id: '', mapel_pesantren_id: '' });

    const editMapel = (mapel) => {
        setEditingMapel(mapel);
        mapelForm.setData({
            nama_mapel: mapel.nama_mapel,
            kode_mapel: mapel.kode_mapel ?? '',
            kkm: mapel.kkm,
            is_active: mapel.is_active,
        });
        mapelForm.clearErrors();
    };

    const saveMapel = (event) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => {
            setEditingMapel(null);
            mapelForm.reset();
        } };

        if (editingMapel) {
            mapelForm.put(route('admin.kepesantrenan.mapel.update', editingMapel.id), options);
            return;
        }

        mapelForm.post(route('admin.kepesantrenan.mapel.store'), options);
    };

    const saveLevel = (event) => {
        event.preventDefault();
        levelForm.put(route('admin.kepesantrenan.tingkat.update'), { preserveScroll: true });
    };

    const changeLevel = (level) => {
        levelForm.setData({
            tingkat: level,
            mapel_ids: levelSubjects[level] ?? [],
        });
        levelForm.clearErrors();
    };

    const saveAssignment = (event) => {
        event.preventDefault();
        assignmentForm.post(route('admin.kepesantrenan.penugasan.store'), {
            preserveScroll: true,
            onSuccess: () => assignmentForm.reset(),
        });
    };

    const deleteMapel = (mapel) => {
        if (window.confirm(`Hapus mata pelajaran ${mapel.nama_mapel}?`)) {
            router.delete(route('admin.kepesantrenan.mapel.destroy', mapel.id), { preserveScroll: true });
        }
    };

    const deleteAssignment = (assignment) => {
        if (window.confirm('Hapus penugasan guru ini?')) {
            router.delete(route('admin.kepesantrenan.penugasan.destroy', assignment.id), { preserveScroll: true });
        }
    };

    const selectedClass = classes.find((item) => String(item.id) === assignmentForm.data.kelas_id);
    const eligibleSubjects = mapels.filter((mapel) => mapel.is_active
        && mapel.tingkat.includes(selectedClass?.tingkat));

    return (
        <DashboardLayout
            title="Rapor Kepesantrenan"
            subtitle="Atur mata pelajaran, tingkat, dan guru pengampu kepesantrenan."
            roleLabel="Administrator"
            navigation={AdminNavigationItems('kepesantrenan')}
        >
            <Head title="Pengaturan Kepesantrenan" />

            <div className="flex flex-col gap-6">
                <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div className="mb-5">
                        <h2 className="text-lg font-bold text-slate-900">Mata Pelajaran Kepesantrenan</h2>
                        <p className="mt-1 text-sm text-slate-500">Master mapel berdiri sendiri dari mata pelajaran Rapor Umum.</p>
                    </div>
                    <form onSubmit={saveMapel} className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <input
                            value={mapelForm.data.nama_mapel}
                            onChange={(event) => mapelForm.setData('nama_mapel', event.target.value)}
                            placeholder="Nama mata pelajaran"
                            aria-label="Nama mata pelajaran"
                            required
                            className="rounded-xl border-slate-300 text-sm"
                        />
                        <input
                            value={mapelForm.data.kode_mapel}
                            onChange={(event) => mapelForm.setData('kode_mapel', event.target.value)}
                            placeholder="Kode (opsional)"
                            aria-label="Kode mata pelajaran"
                            className="rounded-xl border-slate-300 text-sm"
                        />
                        <label className="flex items-center gap-2 text-sm text-slate-700">
                            KKM
                            <input
                                type="number"
                                min="0"
                                max="100"
                                value={mapelForm.data.kkm}
                                onChange={(event) => mapelForm.setData('kkm', event.target.value)}
                                required
                                className="w-24 rounded-xl border-slate-300 text-sm"
                            />
                        </label>
                        {editingMapel && (
                            <label className="flex items-center gap-2 text-sm text-slate-700">
                                <input
                                    type="checkbox"
                                    checked={mapelForm.data.is_active}
                                    onChange={(event) => mapelForm.setData('is_active', event.target.checked)}
                                    className="rounded border-slate-300 text-indigo-600"
                                />
                                Aktif
                            </label>
                        )}
                        <div className="flex gap-2 sm:col-span-2 lg:col-span-4">
                            <button disabled={mapelForm.processing} className="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
                                {editingMapel ? 'Simpan Perubahan' : 'Tambah Mapel'}
                            </button>
                            {editingMapel && (
                                <button type="button" onClick={() => { setEditingMapel(null); mapelForm.reset(); }} className="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700">
                                    Batal
                                </button>
                            )}
                        </div>
                        {mapelForm.errors.nama_mapel && <p className="text-sm text-rose-600">{mapelForm.errors.nama_mapel}</p>}
                        {mapelForm.errors.kode_mapel && <p className="text-sm text-rose-600">{mapelForm.errors.kode_mapel}</p>}
                        {mapelForm.errors.is_active && <p className="text-sm text-rose-600">{mapelForm.errors.is_active}</p>}
                    </form>

                    <div className="mt-6 overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-100 text-left text-sm">
                            <thead className="bg-slate-50 text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="px-4 py-3">Mata Pelajaran</th>
                                    <th className="px-4 py-3">Kode</th>
                                    <th className="px-4 py-3">KKM</th>
                                    <th className="px-4 py-3">Tingkat</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {mapels.map((mapel) => (
                                    <tr key={mapel.id}>
                                        <td className="px-4 py-3 font-semibold text-slate-800">{mapel.nama_mapel}</td>
                                        <td className="px-4 py-3">{mapel.kode_mapel || '—'}</td>
                                        <td className="px-4 py-3">{mapel.kkm}</td>
                                        <td className="px-4 py-3">{mapel.tingkat.join(', ') || 'Belum diatur'}</td>
                                        <td className="px-4 py-3">{mapel.is_active ? 'Aktif' : 'Nonaktif'}</td>
                                        <td className="whitespace-nowrap px-4 py-3">
                                            <button type="button" onClick={() => editMapel(mapel)} className="mr-3 font-semibold text-indigo-700">Edit</button>
                                            <button type="button" onClick={() => deleteMapel(mapel)} className="font-semibold text-rose-700">Hapus</button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section className="grid gap-6 lg:grid-cols-2">
                    <form onSubmit={saveLevel} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                        <h2 className="text-lg font-bold text-slate-900">Mapel per Tingkat</h2>
                        <p className="mt-1 text-sm text-slate-500">Pilihan tingkat berlaku untuk seluruh rombel di jenjang tersebut.</p>
                        <label className="mt-5 block text-sm font-semibold text-slate-700">
                            Tingkat Kelas
                            <select value={levelForm.data.tingkat} onChange={(event) => changeLevel(event.target.value)} className="mt-2 block w-full rounded-xl border-slate-300 text-sm">
                                {levels.map((level) => <option key={level} value={level}>Kelas {level}</option>)}
                            </select>
                        </label>
                        <div className="mt-4 flex flex-col gap-3">
                            {mapels.filter((mapel) => mapel.is_active).map((mapel) => (
                                <label key={mapel.id} className="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={levelForm.data.mapel_ids.map(Number).includes(Number(mapel.id))}
                                        onChange={(event) => levelForm.setData('mapel_ids', event.target.checked
                                            ? [...levelForm.data.mapel_ids, mapel.id]
                                            : levelForm.data.mapel_ids.filter((id) => Number(id) !== Number(mapel.id)))}
                                        className="rounded border-slate-300 text-indigo-600"
                                    />
                                    {mapel.nama_mapel}
                                </label>
                            ))}
                        </div>
                        {levelForm.errors.mapel_ids && <p className="mt-2 text-sm text-rose-600">{levelForm.errors.mapel_ids}</p>}
                        <button disabled={levelForm.processing} className="mt-5 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">Simpan Pengaturan Tingkat</button>
                    </form>

                    {!isKurikulumManager && <form onSubmit={saveAssignment} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                        <h2 className="text-lg font-bold text-slate-900">Penugasan Guru Pengampu</h2>
                        <p className="mt-1 text-sm text-slate-500">
                            {tahunAjaranAktif ? `${tahunAjaranAktif.nama_tahun} · ${tahunAjaranAktif.semester}` : 'Tahun ajaran aktif belum ditetapkan.'}
                        </p>
                        <div className="mt-5 flex flex-col gap-4">
                            <select required value={assignmentForm.data.kelas_id} onChange={(event) => {
                                assignmentForm.setData({ ...assignmentForm.data, kelas_id: event.target.value, mapel_pesantren_id: '' });
                            }} className="rounded-xl border-slate-300 text-sm">
                                <option value="">Pilih kelas</option>
                                {classes.map((item) => <option key={item.id} value={item.id}>{item.nama_kelas} · {item.tingkat}</option>)}
                            </select>
                            <select required value={assignmentForm.data.mapel_pesantren_id} onChange={(event) => assignmentForm.setData('mapel_pesantren_id', event.target.value)} className="rounded-xl border-slate-300 text-sm">
                                <option value="">Pilih mata pelajaran</option>
                                {eligibleSubjects.map((mapel) => <option key={mapel.id} value={mapel.id}>{mapel.nama_mapel}</option>)}
                            </select>
                            <select required value={assignmentForm.data.user_id} onChange={(event) => assignmentForm.setData('user_id', event.target.value)} className="rounded-xl border-slate-300 text-sm">
                                <option value="">Pilih guru</option>
                                {teachers.map((teacher) => <option key={teacher.id} value={teacher.id}>{teacher.name}</option>)}
                            </select>
                            {assignmentForm.errors.mapel_pesantren_id && <p className="text-sm text-rose-600">{assignmentForm.errors.mapel_pesantren_id}</p>}
                            {assignmentForm.errors.kelas_id && <p className="text-sm text-rose-600">{assignmentForm.errors.kelas_id}</p>}
                            <button disabled={assignmentForm.processing || !tahunAjaranAktif} className="self-start rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">Simpan Penugasan</button>
                        </div>
                        <div className="mt-6 flex flex-col gap-3">
                            {classes.flatMap((item) => item.assignments.map((assignment) => (
                                <div key={assignment.id} className="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm">
                                    <span><strong>{item.nama_kelas}</strong> · {assignment.mapel} · {assignment.guru}</span>
                                    <button type="button" onClick={() => deleteAssignment(assignment)} className="font-semibold text-rose-700">Hapus</button>
                                </div>
                            )))}
                        </div>
                    </form>}
                </section>
            </div>
        </DashboardLayout>
    );
}
