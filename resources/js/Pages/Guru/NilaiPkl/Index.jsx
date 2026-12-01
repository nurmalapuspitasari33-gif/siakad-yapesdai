import InputError from '@/Components/InputError';
import DashboardLayout from '@/Layouts/DashboardLayout';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import { Head, router, useForm } from '@inertiajs/react';
import { useEffect } from 'react';

const tpNumbers = [1, 2, 3, 4];

function makeInitialRecords(siswas, deskripsiDefault) {
    return siswas.map((siswa) => {
        const nilai = siswa.nilai_pkl ?? {};

        return {
            siswa_id: siswa.id,
            tempat_pkl: nilai.tempat_pkl ?? '',
            tanggal_mulai: nilai.tanggal_mulai ?? '',
            tanggal_selesai: nilai.tanggal_selesai ?? '',
            nama_pembimbing: nilai.nama_pembimbing ?? '',
            nama_instruktur: nilai.nama_instruktur ?? '',
            ...Object.fromEntries(tpNumbers.flatMap((number) => [
                [`tp${number}_skor`, nilai[`tp${number}_skor`] ?? ''],
                [`tp${number}_deskripsi`, nilai[`tp${number}_deskripsi`] || deskripsiDefault[number] || ''],
            ])),
            catatan_pkl: nilai.catatan_pkl ?? '',
            sakit: nilai.sakit ?? 0,
            izin: nilai.izin ?? 0,
            tanpa_keterangan: nilai.tanpa_keterangan ?? 0,
        };
    });
}

export default function NilaiPklIndex({
    kelasOptions = [],
    selectedKelasId = '',
    kelas = null,
    siswas = [],
    tahunAjaran = null,
    deskripsiDefault = {},
    konsentrasiDitugaskan = [],
}) {
    const form = useForm({
        kelas_id: selectedKelasId,
        records: makeInitialRecords(siswas, deskripsiDefault),
    });
    const importForm = useForm({
        kelas_id: selectedKelasId,
        file: null,
    });

    useEffect(() => {
        form.setData({
            kelas_id: selectedKelasId,
            records: makeInitialRecords(siswas, deskripsiDefault),
        });
        form.clearErrors();
        importForm.setData({ kelas_id: selectedKelasId, file: null });
        importForm.clearErrors();
    }, [siswas, selectedKelasId, deskripsiDefault]);

    const changeClass = (event) => {
        router.get(route('guru.nilai-pkl.index'), { kelas_id: event.target.value }, {
            preserveScroll: true,
        });
    };

    const updateRecord = (recordIndex, key, value) => {
        form.setData('records', form.data.records.map((record, index) =>
            index === recordIndex ? { ...record, [key]: value } : record,
        ));
    };

    const saveRecords = (event) => {
        event.preventDefault();
        form.post(route('guru.nilai-pkl.store'), { preserveScroll: true });
    };

    const importLeger = (event) => {
        event.preventDefault();
        importForm.post(route('guru.nilai-pkl.import'), {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <DashboardLayout
            title="Nilai PKL"
            subtitle="Input nilai, data tempat PKL, dan ketidakhadiran siswa kelas XII."
            roleLabel="Kepala Konsentrasi Keahlian"
            navigation={roleNavigationItems('guru', 'nilai-pkl', { isKaprogPkl: true })}
        >
            <Head title="Nilai PKL" />

            <div className="flex flex-col gap-5">
                <section className="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-end sm:justify-between sm:p-7">
                    <div className="w-full sm:max-w-sm">
                        <label htmlFor="kelas-nilai-pkl" className="mb-2 block text-sm font-semibold text-slate-800">
                            Kelas XII
                        </label>
                        <select
                            id="kelas-nilai-pkl"
                            value={selectedKelasId}
                            onChange={changeClass}
                            disabled={kelasOptions.length === 0}
                            className="block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-brand-blue focus:ring-brand-blue disabled:cursor-not-allowed disabled:bg-slate-100"
                        >
                            <option value="">Pilih kelas yang diampu</option>
                            {kelasOptions.map((option) => (
                                <option key={option.id} value={option.id}>
                                    {option.nama_kelas} · {option.nama_konsentrasi}
                                </option>
                            ))}
                        </select>
                        <InputError message={form.errors.kelas_id} className="mt-2" />
                    </div>
                    <div className="text-sm text-slate-600">
                        <p>{tahunAjaran ? `${tahunAjaran.nama_tahun} · Semester Ganjil` : 'Tahun ajaran aktif belum ditetapkan untuk Semester Ganjil.'}</p>
                        <p className="mt-1">Konsentrasi: {konsentrasiDitugaskan.join(', ') || 'Belum ada penugasan'}</p>
                    </div>
                </section>

                {kelas ? (
                    <>
                        <section className="rounded-2xl border border-amber-200 bg-amber-50/70 p-5 sm:p-6">
                            <div className="mb-4">
                                <h2 className="font-bold text-slate-900">Import leger PKL</h2>
                                <p className="mt-1 text-sm leading-6 text-slate-700">
                                    Pilih file Excel dengan sheet LEGER, header pada baris 7, dan data mulai baris 8. Siswa dicocokkan berdasarkan NISN atau nama unik di kelas terpilih.
                                </p>
                            </div>
                            <a
                                href={route('guru.nilai-pkl.template')}
                                className="mb-4 inline-flex min-h-11 items-center justify-center rounded-lg border border-brand-blue bg-white px-4 py-2.5 text-sm font-semibold text-brand-blue transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2"
                            >
                                Unduh template LEGER PKL
                            </a>
                            <form onSubmit={importLeger} className="flex flex-col gap-3 sm:flex-row sm:items-end">
                                <input type="hidden" value={selectedKelasId} readOnly />
                                <div className="min-w-0 flex-1">
                                    <label htmlFor="leger-pkl-file" className="mb-2 block text-sm font-semibold text-slate-800">
                                        File LEGER PKL (.xlsx)
                                    </label>
                                    <input
                                        id="leger-pkl-file"
                                        type="file"
                                        accept=".xlsx"
                                        required
                                        onChange={(event) => importForm.setData('file', event.target.files?.[0] ?? null)}
                                        className="block min-h-11 w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-700 file:mr-3 file:min-h-11 file:border-0 file:bg-slate-100 file:px-3 file:text-sm file:font-semibold file:text-slate-800"
                                    />
                                    <InputError message={importForm.errors.file} className="mt-2" />
                                    {importForm.progress && (
                                        <progress
                                            className="mt-2 h-2 w-full accent-brand-blue"
                                            value={importForm.progress.percentage}
                                            max="100"
                                        >
                                            {importForm.progress.percentage}%
                                        </progress>
                                    )}
                                </div>
                                <button
                                    type="submit"
                                    disabled={importForm.processing || !importForm.data.file}
                                    className="inline-flex min-h-11 items-center justify-center rounded-lg border border-brand-blue bg-white px-4 py-2.5 text-sm font-semibold text-brand-blue transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    {importForm.processing ? 'Mengimpor...' : 'Import Excel'}
                                </button>
                            </form>
                        </section>

                        <form onSubmit={saveRecords} className="flex flex-col gap-4">
                            {siswas.length === 0 ? (
                                <p className="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-8 text-center text-sm text-slate-600">
                                    Belum ada siswa aktif di kelas {kelas.nama_kelas}.
                                </p>
                            ) : form.data.records.map((record, index) => {
                                const siswa = siswas[index];

                                return (
                                    <section key={siswa.id} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                                        <div className="mb-5 flex flex-col gap-1 border-b border-slate-100 pb-4 sm:flex-row sm:items-baseline sm:justify-between">
                                            <h2 className="font-bold text-slate-900">{siswa.nama_lengkap}</h2>
                                            <p className="tabular-nums text-sm text-slate-600">NISN {siswa.nisn || 'Belum diisi'}</p>
                                        </div>

                                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                            <Field
                                                id={`tempat-pkl-${siswa.id}`}
                                                label="Tempat PKL"
                                                value={record.tempat_pkl}
                                                onChange={(value) => updateRecord(index, 'tempat_pkl', value)}
                                                error={form.errors[`records.${index}.tempat_pkl`]}
                                            />
                                            <Field
                                                id={`nama-pembimbing-${siswa.id}`}
                                                label="Nama Pembimbing"
                                                value={record.nama_pembimbing}
                                                onChange={(value) => updateRecord(index, 'nama_pembimbing', value)}
                                                error={form.errors[`records.${index}.nama_pembimbing`]}
                                            />
                                            <Field
                                                id={`nama-instruktur-${siswa.id}`}
                                                label="Nama Instruktur"
                                                value={record.nama_instruktur}
                                                onChange={(value) => updateRecord(index, 'nama_instruktur', value)}
                                                error={form.errors[`records.${index}.nama_instruktur`]}
                                            />
                                            <Field
                                                id={`tanggal-mulai-${siswa.id}`}
                                                label="Tanggal Mulai"
                                                type="date"
                                                value={record.tanggal_mulai}
                                                onChange={(value) => updateRecord(index, 'tanggal_mulai', value)}
                                                error={form.errors[`records.${index}.tanggal_mulai`]}
                                            />
                                            <Field
                                                id={`tanggal-selesai-${siswa.id}`}
                                                label="Tanggal Selesai"
                                                type="date"
                                                value={record.tanggal_selesai}
                                                onChange={(value) => updateRecord(index, 'tanggal_selesai', value)}
                                                error={form.errors[`records.${index}.tanggal_selesai`]}
                                            />
                                        </div>

                                        <div className="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-2">
                                            {tpNumbers.map((number) => (
                                                <div key={number} className="rounded-xl border border-slate-200 p-4">
                                                    <h3 className="mb-3 text-sm font-semibold text-brand-navy">
                                                        Tujuan Pembelajaran {number}
                                                    </h3>
                                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-[7rem_minmax(0,1fr)]">
                                                        <div>
                                                            <label
                                                                htmlFor={`tp${number}-skor-${siswa.id}`}
                                                                className="mb-2 block text-sm font-medium text-slate-700"
                                                            >
                                                                Skor
                                                            </label>
                                                            <input
                                                                id={`tp${number}-skor-${siswa.id}`}
                                                                type="number"
                                                                min="0"
                                                                max="100"
                                                                value={record[`tp${number}_skor`]}
                                                                onChange={(event) => updateRecord(index, `tp${number}_skor`, event.target.value)}
                                                                className="block min-h-11 w-full rounded-lg border-slate-300 text-sm tabular-nums focus:border-brand-blue focus:ring-brand-blue"
                                                            />
                                                            <InputError message={form.errors[`records.${index}.tp${number}_skor`]} className="mt-2" />
                                                        </div>
                                                        <div>
                                                            <label
                                                                htmlFor={`tp${number}-deskripsi-${siswa.id}`}
                                                                className="mb-2 block text-sm font-medium text-slate-700"
                                                            >
                                                                Deskripsi
                                                            </label>
                                                            <textarea
                                                                id={`tp${number}-deskripsi-${siswa.id}`}
                                                                rows="3"
                                                                maxLength="5000"
                                                                value={record[`tp${number}_deskripsi`]}
                                                                onChange={(event) => updateRecord(index, `tp${number}_deskripsi`, event.target.value)}
                                                                className="block w-full rounded-lg border-slate-300 text-sm leading-5 focus:border-brand-blue focus:ring-brand-blue"
                                                            />
                                                            <InputError message={form.errors[`records.${index}.tp${number}_deskripsi`]} className="mt-2" />
                                                        </div>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>

                                        <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                            <div>
                                                <label htmlFor={`catatan-pkl-${siswa.id}`} className="mb-2 block text-sm font-semibold text-slate-800">
                                                    Catatan PKL
                                                </label>
                                                <textarea
                                                    id={`catatan-pkl-${siswa.id}`}
                                                    rows="3"
                                                    maxLength="5000"
                                                    value={record.catatan_pkl}
                                                    onChange={(event) => updateRecord(index, 'catatan_pkl', event.target.value)}
                                                    className="block w-full rounded-lg border-slate-300 text-sm leading-5 focus:border-brand-blue focus:ring-brand-blue"
                                                />
                                                <InputError message={form.errors[`records.${index}.catatan_pkl`]} className="mt-2" />
                                            </div>
                                            <fieldset>
                                                <legend className="mb-2 text-sm font-semibold text-slate-800">Ketidakhadiran PKL</legend>
                                                <div className="grid grid-cols-3 gap-3">
                                                    {[
                                                        ['sakit', 'Sakit'],
                                                        ['izin', 'Izin'],
                                                        ['tanpa_keterangan', 'Tanpa keterangan'],
                                                    ].map(([key, label]) => (
                                                        <div key={key}>
                                                            <label
                                                                htmlFor={`${key}-pkl-${siswa.id}`}
                                                                className="mb-2 block min-h-10 text-sm text-slate-700"
                                                            >
                                                                {label}
                                                            </label>
                                                            <input
                                                                id={`${key}-pkl-${siswa.id}`}
                                                                type="number"
                                                                min="0"
                                                                max="365"
                                                                value={record[key]}
                                                                onChange={(event) => updateRecord(index, key, event.target.value)}
                                                                className="block min-h-11 w-full rounded-lg border-slate-300 text-sm tabular-nums focus:border-brand-blue focus:ring-brand-blue"
                                                            />
                                                            <InputError message={form.errors[`records.${index}.${key}`]} className="mt-2" />
                                                        </div>
                                                    ))}
                                                </div>
                                            </fieldset>
                                        </div>
                                    </section>
                                );
                            })}

                            {siswas.length > 0 && (
                                <div className="sticky bottom-0 z-10 flex flex-col gap-3 border-t border-slate-200 bg-slate-50/95 p-3 sm:flex-row sm:items-center sm:justify-between sm:rounded-xl">
                                    <InputError message={form.errors.records} />
                                    <button
                                        type="submit"
                                        disabled={form.processing}
                                        className="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-blue px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-navy focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        {form.processing ? 'Menyimpan...' : 'Simpan Nilai PKL'}
                                    </button>
                                </div>
                            )}
                        </form>
                    </>
                ) : (
                    <section className="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-10 text-center">
                        <h2 className="font-semibold text-slate-900">Kelas PKL belum tersedia</h2>
                        <p className="mx-auto mt-2 max-w-xl text-sm leading-6 text-slate-600">
                            {tahunAjaran?.semester === 'genap'
                                ? 'Input rapor PKL hanya dibuka pada Semester Ganjil.'
                                : 'Pilih kelas XII pada konsentrasi yang ditugaskan, atau minta Admin memeriksa tahun ajaran aktif dan data kelas.'}
                        </p>
                    </section>
                )}
            </div>
        </DashboardLayout>
    );
}

function Field({ id, label, type = 'text', value, onChange, error }) {
    return (
        <div>
            <label htmlFor={id} className="mb-2 block text-sm font-medium text-slate-700">{label}</label>
            <input
                id={id}
                type={type}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-brand-blue focus:ring-brand-blue"
            />
            <InputError message={error} className="mt-2" />
        </div>
    );
}
