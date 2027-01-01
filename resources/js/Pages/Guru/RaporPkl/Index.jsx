import InputError from '@/Components/InputError';
import AdminNavigationItems from '@/Components/AdminNavigationItems';
import DashboardLayout from '@/Layouts/DashboardLayout';
import PklLegerTableHeader, { getPklLegerTableWidth } from '@/Components/PklLegerTableHeader';
import ReportStudentList from '@/Components/ReportStudentList';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useEffect } from 'react';

const MAX_WALI_CLASS_NOTE_LENGTH = 180;

function formatAttendanceCount(value) {
    const count = Number(value);

    return Number.isFinite(count) && count > 0 ? count : '—';
}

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
    tujuanPembelajaran = [],
    namaWaliKelas = '',
    canEdit = true,
    isAdmin = false,
}) {
    const form = useForm({
        kelas_id: selectedKelasId,
        catatan: makeInitialNotes(siswas),
    });
    const isGenap = tahunAjaran?.semester === 'genap';

    useEffect(() => {
        form.setData({
            kelas_id: selectedKelasId,
            catatan: makeInitialNotes(siswas),
        });
        form.clearErrors();
    }, [siswas, selectedKelasId]);

    const changeClass = (event) => {
        router.get(route(isAdmin ? 'admin.rapor-pkl.index' : 'walikelas.rapor-pkl.index'), { kelas_id: event.target.value }, {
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
            title={isAdmin ? 'Cetak Rapor PKL' : 'Rapor PKL'}
            subtitle={isAdmin
                ? 'Tinjau dan cetak rapor PKL siswa kelas XII tanpa mengubah catatan wali kelas.'
                : 'Tinjau data PKL, isi catatan wali kelas, dan cetak rapor.'}
            roleLabel={isAdmin ? 'Administrator' : 'Wali Kelas XII'}
            navigation={isAdmin
                ? AdminNavigationItems('rapor-pkl')
                : roleNavigationItems('guru', 'rapor-pkl', {
                    isWaliKelas: true,
                    hasPklClass: true,
                    waliKelasName: namaWaliKelas,
                })}
        >
            <Head title={isAdmin ? 'Cetak Rapor PKL' : 'Rapor PKL'} />

            <div className="flex flex-col gap-5">
                {isGenap ? (
                    <section className="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-10 text-center">
                        <p className="mx-auto max-w-2xl text-sm leading-6 text-slate-600">
                            PKL dilaksanakan satu kali pada Semester Ganjil kelas XII. Pada Semester Genap, kelas XII menggunakan Rapor Kelas reguler.
                        </p>
                    </section>
                ) : (
                    <ReportStudentList
                    key={selectedKelasId}
                    students={siswas.map((siswa) => ({
                        ...siswa,
                        status_nilai_lengkap: siswa.status_nilai_lengkap === true,
                    }))}
                    classOptions={kelasOptions}
                    selectedClassId={selectedKelasId}
                    onClassChange={changeClass}
                    classLabel="Kelas XII"
                    summary={`${kelas?.nama_kelas ?? 'Pilih kelas'} · ${
                        tahunAjaran
                            ? `${tahunAjaran.nama_tahun} · Semester Ganjil`
                            : 'Tahun ajaran aktif belum ditetapkan.'
                    }`}
                    classPrintLabel="Cetak Semua Rapor PKL"
                    classPrintHref={kelas
                        ? route(isAdmin ? 'admin.rapor-pkl.kelas.cetak' : 'walikelas.rapor-pkl.kelas.cetak', kelas.id)
                        : null}
                    getStudentPrintHref={(student) => kelas
                        ? route(isAdmin ? 'admin.rapor-pkl.siswa.cetak' : 'walikelas.rapor-pkl.siswa.cetak', {
                            kelas: kelas.id,
                            siswa: student.id,
                        })
                        : null}
                    confirmIncompletePrint={isAdmin}
                        />
                )}
                {canEdit && !isGenap && (
                <>
                <InputError message={form.errors.kelas_id} />

                {kelas ? (
                    siswas.length > 0 ? (
                        <form onSubmit={saveNotes} className="flex flex-col gap-4">
                            <section className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                                <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <h2 className="font-semibold text-slate-900">Ringkasan PKL Bersama</h2>
                                    <p className="text-xs text-slate-600">
                                        {formatDate(siswas.find((siswa) => siswa.nilai_pkl?.tanggal_mulai)?.nilai_pkl?.tanggal_mulai)}
                                        {' - '}
                                        {formatDate(siswas.find((siswa) => siswa.nilai_pkl?.tanggal_selesai)?.nilai_pkl?.tanggal_selesai)}
                                    </p>
                                </div>
                                <div className="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-3">
                                    {tujuanPembelajaran.map((objective, index) => (
                                        <article key={index} className="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs">
                                            <h3 className="font-semibold text-slate-800">
                                                TP {index + 1}: <span className="font-normal break-words">{objective.tujuan}</span>
                                            </h3>
                                            <p className="mt-1 whitespace-pre-wrap break-words text-slate-600">
                                                {objective.deskripsi || 'Belum ada deskripsi.'}
                                            </p>
                                        </article>
                                    ))}
                                </div>
                            </section>
                            <InputError message={form.errors.catatan} />
                            <div className="overflow-x-auto border border-slate-300">
                                <table
                                    className="table-fixed border-collapse text-left text-xs"
                                    style={{ width: `${getPklLegerTableWidth(tujuanPembelajaran.length, true)}px` }}
                                    aria-label="Leger Rapor PKL"
                                >
                                    <PklLegerTableHeader compact objectives={tujuanPembelajaran} />
                                    <tbody>
                                        {siswas.map((siswa, index) => {
                                            const nilai = siswa.nilai_pkl ?? {};
                                            const note = form.data.catatan[index]?.catatan_wali_kelas ?? '';
                                            const noteError = form.errors[`catatan.${index}.catatan_wali_kelas`];

                                            return (
                                                <tr key={siswa.id} className="bg-white">
                                                    <td className="sticky left-0 z-10 border-r border-b border-slate-300 bg-white px-1 py-0 text-center">{index + 1}</td>
                                                    <td className="sticky z-10 border-r border-b border-slate-300 bg-white px-1 py-0 whitespace-nowrap" style={{ left: '40px' }}>
                                                        <div>{siswa.nama_lengkap}</div>
                                                        <Link
                                                            href={route(isAdmin ? 'admin.rapor-pkl.siswa.cetak' : 'walikelas.rapor-pkl.siswa.cetak', {
                                                                kelas: kelas.id,
                                                                siswa: siswa.id,
                                                            })}
                                                            target="_blank"
                                                            className="text-[10px] font-semibold text-brand-blue underline"
                                                        >
                                                            Cetak Rapor Siswa
                                                        </Link>
                                                    </td>
                                                    <td className="sticky z-10 border-r border-b border-slate-300 bg-white px-1 py-0 tabular-nums" style={{ left: '260px' }}>{siswa.nisn ?? ''}</td>
                                                    {tujuanPembelajaran.map((objective, objectiveIndex) => (
                                                        <td key={`tp${objectiveIndex + 1}-score`} className="border-r border-b border-slate-300 px-1 py-0 text-center tabular-nums">
                                                            {nilai.skor_tujuan_pembelajaran?.[objectiveIndex] ?? nilai[`tp${objectiveIndex + 1}_skor`] ?? ''}
                                                        </td>
                                                    ))}
                                                    <ReadOnlyCell value={nilai.catatan_pkl} />
                                                    <ReadOnlyCell value={nilai.tempat_pkl} />
                                                    <ReadOnlyCell value={nilai.nama_pembimbing} />
                                                    <ReadOnlyCell value={nilai.nama_instruktur} />
                                                    <ReadOnlyCell value={formatAttendanceCount(nilai.sakit)} centered />
                                                    <ReadOnlyCell value={formatAttendanceCount(nilai.izin)} centered />
                                                    <ReadOnlyCell value={formatAttendanceCount(nilai.tanpa_keterangan)} centered />
                                                    <td className="min-w-[240px] border-r border-b border-slate-300 p-0 align-top">
                                                        <textarea
                                                            rows={2}
                                                            maxLength={MAX_WALI_CLASS_NOTE_LENGTH}
                                                            aria-label={`Catatan Wali Kelas ${siswa.nama_lengkap}`}
                                                            aria-invalid={Boolean(noteError)}
                                                            title={noteError || undefined}
                                                            value={note}
                                                            onChange={(event) => updateNote(index, event.target.value)}
                                                            onPaste={(event) => pasteNotes(event, index)}
                                                            className="block min-h-12 w-full resize-y border-r border-b border-slate-300 px-2 py-1 text-xs leading-4 focus:bg-blue-50 focus:outline-none"
                                                        />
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
                        <h2 className="font-semibold text-slate-900">Kelas XII belum tersedia</h2>
                        <p className="mx-auto mt-2 max-w-xl text-sm leading-6 text-slate-600">
                            Periksa tahun ajaran aktif, tingkat kelas, dan penugasan wali kelas. Nilai serta ketidakhadiran PKL hanya dapat diubah oleh Kaprog.
                        </p>
                    </section>
                )}
                </>
                )}
            </div>
        </DashboardLayout>
    );
}

function ReadOnlyCell({ value, centered = false }) {
    const text = value === null || value === undefined ? '' : String(value);

    return (
        <td
            className={`border-r border-b border-slate-300 px-1 py-0 ${centered ? 'text-center' : ''}`}
            title={text}
        >
            <div className="truncate">{text}</div>
        </td>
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
