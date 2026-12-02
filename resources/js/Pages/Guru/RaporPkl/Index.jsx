import InputError from '@/Components/InputError';
import DashboardLayout from '@/Layouts/DashboardLayout';
import PklLegerTableHeader, { PKL_LEGER_TABLE_WIDTH } from '@/Components/PklLegerTableHeader';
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

    const pasteNotes = (event, startIndex) => {
        const pastedText = event.clipboardData.getData('text/plain');
        if (!pastedText) {
            return;
        }

        event.preventDefault();
        const rows = pastedText.replace(/\r\n?/g, '\n').split('\n');
        if (rows[rows.length - 1] === '') {
            rows.pop();
        }

        const notes = form.data.catatan.map((note) => ({ ...note }));
        rows.forEach((row, rowOffset) => {
            const noteIndex = startIndex + rowOffset;
            if (notes[noteIndex]) {
                notes[noteIndex].catatan_wali_kelas = row.split('\t')[0].slice(0, MAX_WALI_CLASS_NOTE_LENGTH);
            }
        });

        form.setData('catatan', notes);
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
                            <InputError message={form.errors.catatan} />
                            <div className="overflow-x-auto border border-slate-300">
                                <table
                                    className="table-fixed border-collapse text-left text-xs"
                                    style={{ width: `${PKL_LEGER_TABLE_WIDTH}px` }}
                                    aria-label="Leger Rapor PKL"
                                >
                                    <PklLegerTableHeader />
                                    <tbody>
                                        {siswas.map((siswa, index) => {
                                            const nilai = siswa.nilai_pkl ?? {};
                                            const note = form.data.catatan[index]?.catatan_wali_kelas ?? '';
                                            const noteError = form.errors[`catatan.${index}.catatan_wali_kelas`];

                                            return (
                                                <tr key={siswa.id} className="bg-white">
                                                    <td className="sticky left-0 z-10 border-r border-b border-slate-300 bg-white px-2 py-1 text-center">{index + 1}</td>
                                                    <td className="sticky z-10 border-r border-b border-slate-300 bg-white px-2 py-1" style={{ left: '40px' }}>
                                                        <div>{siswa.nama_lengkap}</div>
                                                        <Link
                                                            href={route('walikelas.rapor-pkl.siswa.cetak', { kelas: kelas.id, siswa: siswa.id })}
                                                            target="_blank"
                                                            className="text-[10px] font-semibold text-brand-blue underline"
                                                        >
                                                            Cetak Rapor Siswa
                                                        </Link>
                                                    </td>
                                                    <td className="sticky z-10 border-r border-b border-slate-300 bg-white px-2 py-1 tabular-nums" style={{ left: '260px' }}>{siswa.nisn ?? ''}</td>
                                                    {[1, 2, 3, 4].flatMap((number) => [
                                                        <td key={`tp${number}-score`} className="border-r border-b border-slate-300 px-2 py-1 text-center tabular-nums">
                                                            {nilai[`tp${number}_skor`] ?? ''}
                                                        </td>,
                                                        <td key={`tp${number}-description`} className="border-r border-b border-slate-300 px-2 py-1">
                                                            {nilai[`tp${number}_deskripsi`] ?? ''}
                                                        </td>,
                                                    ])}
                                                    <td className="border-r border-b border-slate-300 px-2 py-1">{nilai.catatan_pkl ?? ''}</td>
                                                    <td className="border-r border-b border-slate-300 px-2 py-1">{formatDate(nilai.tanggal_mulai)}</td>
                                                    <td className="border-r border-b border-slate-300 px-2 py-1">{formatDate(nilai.tanggal_selesai)}</td>
                                                    <td className="border-r border-b border-slate-300 px-2 py-1">{nilai.tempat_pkl ?? ''}</td>
                                                    <td className="border-r border-b border-slate-300 px-2 py-1">{nilai.nama_pembimbing ?? ''}</td>
                                                    <td className="border-r border-b border-slate-300 px-2 py-1">{nilai.nama_instruktur ?? ''}</td>
                                                    <td className="border-r border-b border-slate-300 px-2 py-1 text-center">{nilai.sakit ?? 0}</td>
                                                    <td className="border-r border-b border-slate-300 px-2 py-1 text-center">{nilai.izin ?? 0}</td>
                                                    <td className="border-r border-b border-slate-300 px-2 py-1 text-center">{nilai.tanpa_keterangan ?? 0}</td>
                                                    <td className="min-w-[240px] border-r border-b border-slate-300 p-0 align-top">
                                                        <input
                                                            type="text"
                                                            maxLength={MAX_WALI_CLASS_NOTE_LENGTH}
                                                            aria-label={`Catatan Wali Kelas ${siswa.nama_lengkap}`}
                                                            aria-invalid={Boolean(noteError)}
                                                            title={noteError || undefined}
                                                            value={note}
                                                            onChange={(event) => updateNote(index, event.target.value)}
                                                            onPaste={(event) => pasteNotes(event, index)}
                                                            className="block h-9 w-full border-r border-b border-slate-300 px-2 py-1 text-xs focus:bg-blue-50 focus:outline-none"
                                                        />
                                                        <span className="block px-1 text-[10px] text-slate-500">
                                                            {note.length}/{MAX_WALI_CLASS_NOTE_LENGTH}
                                                        </span>
                                                        {noteError && <span className="block px-1 text-[10px] text-rose-700">{noteError}</span>}
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>

                            <div className="sticky bottom-0 z-10 flex flex-col gap-3 border-t border-slate-200 bg-slate-50/95 p-3 sm:flex-row sm:items-center sm:justify-between sm:rounded-xl">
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

function formatDate(value) {
    if (!value) {
        return '';
    }

    return new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}
