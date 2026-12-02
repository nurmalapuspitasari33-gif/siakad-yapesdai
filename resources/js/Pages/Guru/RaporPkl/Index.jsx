import InputError from '@/Components/InputError';
import DashboardLayout from '@/Layouts/DashboardLayout';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useEffect } from 'react';

const MAX_WALI_CLASS_NOTE_LENGTH = 180;

function makeInitialNotes(siswas) {
    return siswas.map((siswa) => ({
        siswa_id: siswa.id,
        catatan_wali_kelas: siswa.nilai_pkl?.catatan_wali_kelas ?? '',
    }));
}

export default function RaporPklIndex({
    kelasOptions = [],
    selectedKelasId = '',
    kelas = null,
    siswas = [],
    tahunAjaran = null,
    namaWaliKelas = '',
}) {
    const form = useForm({
        kelas_id: selectedKelasId,
        catatan: makeInitialNotes(siswas),
    });

    useEffect(() => {
        form.setData({
            kelas_id: selectedKelasId,
            catatan: makeInitialNotes(siswas),
        });
        form.clearErrors();
    }, [siswas, selectedKelasId]);

    const changeClass = (event) => {
        router.get(route('walikelas.rapor-pkl.index'), { kelas_id: event.target.value }, {
            preserveScroll: true,
        });
    };

    const updateNote = (index, value) => {
        form.setData('catatan', form.data.catatan.map((note, noteIndex) =>
            noteIndex === index ? { ...note, catatan_wali_kelas: value } : note,
        ));
    };

    const saveNotes = (event) => {
        event.preventDefault();
        form.put(route('walikelas.rapor-pkl.store'), { preserveScroll: true });
    };

    return (
        <DashboardLayout
            title="Rapor PKL"
            subtitle="Tinjau data PKL, isi catatan wali kelas, dan cetak rapor."
            roleLabel="Wali Kelas XII"
            navigation={roleNavigationItems('guru', 'rapor-pkl', {
                isWaliKelas: true,
                hasPklClass: true,
                waliKelasName: namaWaliKelas,
            })}
        >
            <Head title="Rapor PKL" />

            <div className="flex flex-col gap-5">
                <section className="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-end sm:justify-between sm:p-7">
                    <div className="w-full sm:max-w-sm">
                        <label htmlFor="kelas-rapor-pkl" className="mb-2 block text-sm font-semibold text-slate-800">
                            Kelas XII
                        </label>
                        <select
                            id="kelas-rapor-pkl"
                            value={selectedKelasId}
                            onChange={changeClass}
                            disabled={kelasOptions.length === 0}
                            className="block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-brand-blue focus:ring-brand-blue disabled:cursor-not-allowed disabled:bg-slate-100"
                        >
                            <option value="">Pilih kelas XII</option>
                            {kelasOptions.map((option) => (
                                <option key={option.id} value={option.id}>
                                    {option.nama_kelas} · {option.nama_konsentrasi}
                                </option>
                            ))}
                        </select>
                        <InputError message={form.errors.kelas_id} className="mt-2" />
                    </div>
                    <div className="flex flex-col gap-3 text-sm text-slate-600 sm:items-end">
                        <p>
                            {tahunAjaran
                                ? `${tahunAjaran.nama_tahun} · Semester Ganjil`
                                : 'Rapor PKL hanya tersedia saat tahun ajaran aktif berada pada Semester Ganjil.'}
                        </p>
                        {kelas && (
                            <Link
                                href={route('walikelas.rapor-pkl.kelas.cetak', kelas.id)}
                                target="_blank"
                                className="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-blue px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-navy focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2"
                            >
                                Cetak Semua Rapor PKL
                            </Link>
                        )}
                    </div>
                </section>

                {kelas ? (
                    siswas.length > 0 ? (
                        <form onSubmit={saveNotes} className="flex flex-col gap-4">
                            {siswas.map((siswa, index) => {
                                const nilai = siswa.nilai_pkl ?? {};
                                const note = form.data.catatan[index]?.catatan_wali_kelas ?? '';
                                const noteError = form.errors[`catatan.${index}.catatan_wali_kelas`];
                                const noteHintId = `catatan-wali-pkl-${siswa.id}-hint`;
                                const noteErrorId = `catatan-wali-pkl-${siswa.id}-error`;

                                return (
                                    <article key={siswa.id} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                                        <header className="mb-4 flex flex-col gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-baseline sm:justify-between">
                                            <div>
                                                <h2 className="font-bold text-slate-900">{siswa.nama_lengkap}</h2>
                                                <p className="mt-1 tabular-nums text-sm text-slate-600">NISN {siswa.nisn || 'Belum diisi'}</p>
                                            </div>
                                            <Link
                                                href={route('walikelas.rapor-pkl.siswa.cetak', { kelas: kelas.id, siswa: siswa.id })}
                                                target="_blank"
                                                className="inline-flex min-h-11 items-center justify-center rounded-lg border border-brand-blue px-4 py-2 text-sm font-semibold text-brand-blue transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2"
                                            >
                                                Cetak Rapor Siswa
                                            </Link>
                                        </header>

                                        <dl className="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2 xl:grid-cols-4">
                                            <ReadOnlyValue label="Tempat PKL" value={nilai.tempat_pkl} />
                                            <ReadOnlyValue label="Tanggal PKL" value={formatDateRange(nilai.tanggal_mulai, nilai.tanggal_selesai)} />
                                            <ReadOnlyValue label="Pembimbing" value={nilai.nama_pembimbing} />
                                            <ReadOnlyValue label="Instruktur" value={nilai.nama_instruktur} />
                                        </dl>

                                        <div className="mt-5 overflow-x-auto">
                                            <table className="w-full min-w-[34rem] border-collapse text-left text-sm">
                                                <thead>
                                                    <tr className="border-b border-slate-200 text-slate-600">
                                                        <th scope="col" className="px-3 py-2 font-semibold">Tujuan</th>
                                                        { [1, 2, 3, 4].map((number) => (
                                                            <th key={number} scope="col" className="px-3 py-2 text-center font-semibold">
                                                                TP {number}
                                                            </th>
                                                        )) }
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr className="border-b border-slate-100">
                                                        <th scope="row" className="px-3 py-2 font-medium text-slate-700">Skor</th>
                                                        {[1, 2, 3, 4].map((number) => (
                                                            <td key={number} className="px-3 py-2 text-center tabular-nums text-slate-800">
                                                                {nilai[`tp${number}_skor`] ?? 'Belum diisi'}
                                                            </td>
                                                        ))}
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        <p className="mt-3 text-xs leading-5 text-slate-600">
                                            Ketidakhadiran PKL: <span className="tabular-nums">Sakit {nilai.sakit ?? 0}, Izin {nilai.izin ?? 0}, Tanpa keterangan {nilai.tanpa_keterangan ?? 0}</span>
                                        </p>

                                        <div className="mt-5">
                                            <label
                                                htmlFor={`catatan-wali-pkl-${siswa.id}`}
                                                className="mb-2 block text-sm font-semibold text-slate-800"
                                            >
                                                Catatan Wali Kelas
                                            </label>
                                            <textarea
                                                id={`catatan-wali-pkl-${siswa.id}`}
                                                rows="3"
                                                maxLength={MAX_WALI_CLASS_NOTE_LENGTH}
                                                aria-invalid={Boolean(noteError)}
                                                aria-describedby={`${noteHintId}${noteError ? ` ${noteErrorId}` : ''}`}
                                                value={note}
                                                onChange={(event) => updateNote(index, event.target.value)}
                                                className="block w-full rounded-lg border-slate-300 text-sm leading-5 focus:border-brand-blue focus:ring-brand-blue"
                                            />
                                            <p
                                                id={noteHintId}
                                                className={`mt-1 text-xs ${
                                                    note.length > MAX_WALI_CLASS_NOTE_LENGTH
                                                        ? 'text-rose-700'
                                                        : 'text-slate-600'
                                                }`}
                                            >
                                                Maksimal {MAX_WALI_CLASS_NOTE_LENGTH} karakter. {note.length}/{MAX_WALI_CLASS_NOTE_LENGTH}
                                            </p>
                                            <InputError
                                                id={noteErrorId}
                                                message={noteError}
                                                className="mt-2"
                                            />
                                        </div>
                                    </article>
                                );
                            })}

                            <div className="sticky bottom-0 z-10 flex flex-col gap-3 border-t border-slate-200 bg-slate-50/95 p-3 sm:flex-row sm:items-center sm:justify-between sm:rounded-xl">
                                <InputError message={form.errors.catatan} />
                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-blue px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-navy focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    {form.processing ? 'Menyimpan...' : 'Simpan Catatan Wali'}
                                </button>
                            </div>
                        </form>
                    ) : (
                        <p className="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-8 text-center text-sm text-slate-600">
                            Belum ada siswa aktif di kelas {kelas.nama_kelas}.
                        </p>
                    )
                ) : (
                    <section className="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-10 text-center">
                        <h2 className="font-semibold text-slate-900">Kelas XII Semester Ganjil belum tersedia</h2>
                        <p className="mx-auto mt-2 max-w-xl text-sm leading-6 text-slate-600">
                            Periksa tahun ajaran aktif, tingkat kelas, dan penugasan wali kelas. Nilai serta ketidakhadiran PKL hanya dapat diubah oleh Kaprog.
                        </p>
                    </section>
                )}
            </div>
        </DashboardLayout>
    );
}

function ReadOnlyValue({ label, value }) {
    return (
        <div>
            <dt className="text-xs font-medium text-slate-600">{label}</dt>
            <dd className="mt-1 break-words font-medium text-slate-900">{value || 'Belum diisi Kaprog'}</dd>
        </div>
    );
}

function formatDateRange(start, end) {
    if (!start && !end) {
        return null;
    }

    return `${formatDate(start)} sampai ${formatDate(end)}`;
}

function formatDate(value) {
    if (!value) {
        return 'Belum diisi';
    }

    return new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}
