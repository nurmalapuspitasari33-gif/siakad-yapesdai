import InputError from '@/Components/InputError';
import DashboardLayout from '@/Layouts/DashboardLayout';
import PklLegerTableHeader, { PKL_LEGER_COMPACT_TABLE_WIDTH } from '@/Components/PklLegerTableHeader';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import { Head, router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const tpNumbers = [1, 2, 3, 4];
const gridPasteKeys = [
    null, null, null,
    ...tpNumbers.map((number) => `tp${number}_skor`),
    'catatan_pkl',
    'tempat_pkl',
    'nama_pembimbing',
    'nama_instruktur',
    'sakit',
    'izin',
    'tanpa_keterangan',
    null,
];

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

function makeSharedInputs(records, deskripsiDefault) {
    const firstValue = (field, fallback = '') => (
        records.find((record) => record[field] !== '' && record[field] !== null && record[field] !== undefined)?.[field]
        ?? fallback
    );

    return {
        tanggal_mulai: firstValue('tanggal_mulai'),
        tanggal_selesai: firstValue('tanggal_selesai'),
        ...Object.fromEntries(tpNumbers.map((number) => [
            `tp${number}_deskripsi`,
            firstValue(`tp${number}_deskripsi`, deskripsiDefault[number] ?? ''),
        ])),
    };
}

function applySharedInputs(records, sharedInputs) {
    return records.map((record) => ({
        ...record,
        tanggal_mulai: sharedInputs.tanggal_mulai,
        tanggal_selesai: sharedInputs.tanggal_selesai,
        ...Object.fromEntries(tpNumbers.map((number) => [
            `tp${number}_deskripsi`,
            sharedInputs[`tp${number}_deskripsi`],
        ])),
    }));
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
    const [sharedInputs, setSharedInputs] = useState(() => (
        makeSharedInputs(makeInitialRecords(siswas, deskripsiDefault), deskripsiDefault)
    ));
    const form = useForm({
        kelas_id: selectedKelasId,
        records: makeInitialRecords(siswas, deskripsiDefault),
    });
    const importForm = useForm({
        kelas_id: selectedKelasId,
        file: null,
    });

    useEffect(() => {
        const records = makeInitialRecords(siswas, deskripsiDefault);
        const nextSharedInputs = makeSharedInputs(records, deskripsiDefault);
        setSharedInputs(nextSharedInputs);
        form.setData({
            kelas_id: selectedKelasId,
            records: applySharedInputs(records, nextSharedInputs),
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

    const updateSharedInput = (key, value) => {
        const nextSharedInputs = { ...sharedInputs, [key]: value };
        setSharedInputs(nextSharedInputs);
        form.setData('records', applySharedInputs(form.data.records, nextSharedInputs));
    };

    const pasteSharedDate = (event, onChange) => {
        const pastedText = event.clipboardData.getData('text/plain');
        if (!pastedText) {
            return;
        }

        event.preventDefault();
        onChange(normalizePastedDate(pastedText.split(/\r?\n/)[0].split('\t')[0]));
    };

    const fillDefaultDescriptions = () => {
        const defaultDescriptions = Object.fromEntries(tpNumbers.map((number) => [
            `tp${number}_deskripsi`,
            deskripsiDefault[number] ?? '',
        ]));
        const nextSharedInputs = { ...sharedInputs, ...defaultDescriptions };
        setSharedInputs(nextSharedInputs);
        form.setData('records', applySharedInputs(form.data.records, nextSharedInputs));
    };

    const pasteGridValues = (event, startRow, startColumn) => {
        const pastedText = event.clipboardData.getData('text/plain');
        if (!pastedText) {
            return;
        }

        event.preventDefault();
        const rows = pastedText.replace(/\r\n?/g, '\n').split('\n');
        if (rows[rows.length - 1] === '') {
            rows.pop();
        }

        const records = form.data.records.map((record) => ({ ...record }));
        rows.forEach((row, rowOffset) => {
            const recordIndex = startRow + rowOffset;
            if (!records[recordIndex]) {
                return;
            }

            row.split('\t').forEach((value, columnOffset) => {
                const field = gridPasteKeys[startColumn + columnOffset];
                if (!field) {
                    return;
                }

                records[recordIndex][field] = field.startsWith('tanggal_')
                    ? normalizePastedDate(value)
                    : value;
            });
        });

        form.setData('records', records);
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
                            ) : (
                                <>
                                    <section className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                                        <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                                            <h2 className="font-semibold text-slate-900">Isian bersama untuk seluruh siswa</h2>
                                            <button
                                                type="button"
                                                onClick={fillDefaultDescriptions}
                                                className="inline-flex min-h-9 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                            >
                                                Isi Deskripsi Default
                                            </button>
                                        </div>
                                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            <SharedInput
                                                id="tanggal-mulai-semua-pkl"
                                                label="Tanggal Mulai PKL"
                                                type="date"
                                                value={sharedInputs.tanggal_mulai}
                                                onChange={(value) => updateSharedInput('tanggal_mulai', value)}
                                                onPasteDate={pasteSharedDate}
                                                error={form.errors['records.0.tanggal_mulai']}
                                            />
                                            <SharedInput
                                                id="tanggal-selesai-semua-pkl"
                                                label="Tanggal Selesai PKL"
                                                type="date"
                                                value={sharedInputs.tanggal_selesai}
                                                onChange={(value) => updateSharedInput('tanggal_selesai', value)}
                                                onPasteDate={pasteSharedDate}
                                                error={form.errors['records.0.tanggal_selesai']}
                                            />
                                        </div>
                                        <div className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                                            {tpNumbers.map((number) => (
                                                <SharedInput
                                                    key={number}
                                                    id={`deskripsi-bersama-tp-${number}`}
                                                    label={`Deskripsi TP ${number}`}
                                                    value={sharedInputs[`tp${number}_deskripsi`]}
                                                    onChange={(value) => updateSharedInput(`tp${number}_deskripsi`, value)}
                                                    error={form.errors[`records.0.tp${number}_deskripsi`]}
                                                />
                                            ))}
                                        </div>
                                    </section>

                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                        <InputError message={form.errors.records} />
                                        <div className="flex flex-wrap gap-2">
                                            <button
                                                type="submit"
                                                disabled={form.processing}
                                                className="inline-flex min-h-10 items-center justify-center rounded-lg bg-brand-blue px-5 py-2 text-sm font-semibold text-white transition hover:bg-brand-navy disabled:cursor-not-allowed disabled:opacity-50"
                                            >
                                                {form.processing ? 'Menyimpan...' : 'Simpan Semua'}
                                            </button>
                                        </div>
                                    </div>

                                    <div className="overflow-x-auto border border-slate-300">
                                        <table
                                            className="table-fixed border-collapse text-left text-xs"
                                            style={{ width: `${PKL_LEGER_COMPACT_TABLE_WIDTH}px` }}
                                            aria-label="Leger input nilai PKL"
                                        >
                                            <PklLegerTableHeader compact />
                                            <tbody>
                                                {form.data.records.map((record, index) => {
                                                    const siswa = siswas[index];

                                                    return (
                                                        <tr key={siswa.id} className="bg-white">
                                                            <td className="sticky left-0 z-10 border-r border-b border-slate-300 bg-white px-2 py-1 text-center">{index + 1}</td>
                                                            <td className="sticky z-10 border-r border-b border-slate-300 bg-white px-2 py-1" style={{ left: '40px' }}>{siswa.nama_lengkap}</td>
                                                            <td className="sticky z-10 border-r border-b border-slate-300 bg-white px-2 py-1 tabular-nums" style={{ left: '260px' }}>{siswa.nisn ?? ''}</td>
                                                            {tpNumbers.map((number, numberIndex) => (
                                                                <EditableCell
                                                                    key={`tp${number}-score`}
                                                                    rowIndex={index}
                                                                    columnIndex={3 + numberIndex}
                                                                    field={`tp${number}_skor`}
                                                                    type="number"
                                                                    value={record[`tp${number}_skor`]}
                                                                    error={form.errors[`records.${index}.tp${number}_skor`]}
                                                                    onChange={updateRecord}
                                                                    onPaste={pasteGridValues}
                                                                />
                                                            ))}
                                                            <EditableCell
                                                                rowIndex={index}
                                                                columnIndex={7}
                                                                field="catatan_pkl"
                                                                value={record.catatan_pkl}
                                                                error={form.errors[`records.${index}.catatan_pkl`]}
                                                                onChange={updateRecord}
                                                                onPaste={pasteGridValues}
                                                            />
                                                            {[
                                                                ['tempat_pkl'],
                                                                ['nama_pembimbing'],
                                                                ['nama_instruktur'],
                                                                ['sakit', 'number'],
                                                                ['izin', 'number'],
                                                                ['tanpa_keterangan', 'number'],
                                                            ].map(([field, type], fieldIndex) => (
                                                                <EditableCell
                                                                    key={field}
                                                                    rowIndex={index}
                                                                    columnIndex={8 + fieldIndex}
                                                                    field={field}
                                                                    type={type}
                                                                    value={record[field]}
                                                                    error={form.errors[`records.${index}.${field}`]}
                                                                    onChange={updateRecord}
                                                                    onPaste={pasteGridValues}
                                                                />
                                                            ))}
                                                            <td className="border-r border-b border-slate-300 px-2 py-1 text-slate-500">—</td>
                                                        </tr>
                                                    );
                                                })}
                                            </tbody>
                                        </table>
                                    </div>
                                </>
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

function SharedInput({ id, label, type = 'text', value, onChange, onPasteDate, error }) {
    return (
        <div>
            <label htmlFor={id} className="mb-1 block text-xs font-medium text-slate-700">{label}</label>
            <input
                id={id}
                type={type}
                maxLength={type === 'text' ? 5000 : undefined}
                value={value ?? ''}
                aria-invalid={Boolean(error)}
                title={error || undefined}
                onChange={(event) => onChange(event.target.value)}
                onPaste={type === 'date' ? (event) => onPasteDate(event, onChange) : undefined}
                className="block h-9 w-full rounded-md border border-slate-300 px-2 py-1 text-xs focus:border-brand-blue focus:bg-blue-50 focus:outline-none"
            />
            {error && <span className="mt-1 block text-xs text-rose-700">{error}</span>}
        </div>
    );
}

function EditableCell({
    rowIndex,
    columnIndex,
    field,
    type = 'text',
    value,
    error,
    onChange,
    onPaste,
}) {
    return (
        <td className="p-0 align-top">
            <input
                type={type}
                min={type === 'number' ? '0' : undefined}
                max={field.endsWith('_skor') ? '100' : undefined}
                maxLength={type === 'text' && (field.endsWith('_deskripsi') || field === 'catatan_pkl') ? 5000 : undefined}
                value={value ?? ''}
                aria-label={field.replaceAll('_', ' ')}
                aria-invalid={Boolean(error)}
                title={error || undefined}
                data-grid-row={rowIndex}
                data-grid-column={columnIndex}
                onChange={(event) => onChange(rowIndex, field, event.target.value)}
                onPaste={(event) => onPaste(event, rowIndex, columnIndex)}
                className="block h-9 w-full border-r border-b border-slate-300 px-2 py-1 text-xs focus:bg-blue-50 focus:outline-none"
            />
            {error && <span className="block max-w-[280px] px-1 text-[10px] text-rose-700">{error}</span>}
        </td>
    );
}

function normalizePastedDate(value) {
    const text = value.trim();
    if (/^\d{4}-\d{2}-\d{2}$/.test(text)) {
        return text;
    }

    const numericDate = text.match(/^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$/);
    if (numericDate) {
        const [, day, month, year] = numericDate;
        return `${year}-${month.padStart(2, '0')}-${day.padStart(2, '0')}`;
    }

    const namedDate = text.match(/^(\d{1,2})\s+([a-zA-Z]+)\s+(\d{4})$/i);
    if (namedDate) {
        const months = {
            jan: '01', januari: '01', january: '01',
            feb: '02', februari: '02', february: '02',
            mar: '03', maret: '03', march: '03',
            apr: '04', april: '04',
            mei: '05', may: '05',
            jun: '06', juni: '06', june: '06',
            jul: '07', juli: '07', july: '07',
            agu: '08', agustus: '08', aug: '08', august: '08',
            sep: '09', september: '09',
            okt: '10', oktober: '10', oct: '10', october: '10',
            nov: '11', november: '11',
            des: '12', desember: '12', dec: '12', december: '12',
        };
        const [, day, monthName, year] = namedDate;
        const month = months[monthName.toLowerCase()];
        if (month) {
            return `${year}-${month}-${day.padStart(2, '0')}`;
        }
    }

    const serialDate = Number(text);
    if (Number.isInteger(serialDate) && serialDate >= 20000 && serialDate <= 80000) {
        return new Date(Date.UTC(1899, 11, 30) + serialDate * 86400000).toISOString().slice(0, 10);
    }

    return value;
}
