import InputError from '@/Components/InputError';
import DashboardLayout from '@/Layouts/DashboardLayout';
import GuruInputNilaiDeadlineBadge from '@/Components/GuruInputNilaiDeadlineBadge';
import PklLegerTableHeader from '@/Components/PklLegerTableHeader';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import { Head, router, useForm } from '@inertiajs/react';
import { Fragment, useCallback, useEffect, useRef, useState } from 'react';

function makeInitialRecords(siswas, objectives) {
    return siswas.map((siswa) => {
        const nilai = siswa.nilai_pkl ?? {};

        return {
            siswa_id: siswa.id,
            skor_tujuan_pembelajaran: objectives.map((objective, index) => (
                nilai.skor_tujuan_pembelajaran?.[index] ?? nilai[`tp${index + 1}_skor`] ?? ''
            )),
            deskripsi_tujuan_pembelajaran: objectives.map((objective, index) => (
                siswa.deskripsi_tujuan_pembelajaran?.[index]
                    ?? nilai.tujuan_pembelajaran_pkl?.[index]?.deskripsi
                    ?? objective.deskripsi
                    ?? ''
            )),
            tempat_pkl: nilai.tempat_pkl ?? '',
            tanggal_mulai: nilai.tanggal_mulai ?? '',
            tanggal_selesai: nilai.tanggal_selesai ?? '',
            nama_pembimbing: nilai.nama_pembimbing ?? '',
            nama_instruktur: nilai.nama_instruktur ?? '',
            catatan_pkl: nilai.catatan_pkl ?? '',
            sakit: nilai.sakit ?? 0,
            izin: nilai.izin ?? 0,
            tanpa_keterangan: nilai.tanpa_keterangan ?? 0,
        };
    });
}

function makeSharedInputs(records) {
    const firstValue = (field, fallback = '') => (
        records.find((record) => record[field] !== '' && record[field] !== null && record[field] !== undefined)?.[field]
        ?? fallback
    );

    return {
        tanggal_mulai: firstValue('tanggal_mulai'),
        tanggal_selesai: firstValue('tanggal_selesai'),
    };
}

function applySharedInputs(records, sharedInputs) {
    return records.map((record) => ({
        ...record,
        tanggal_mulai: sharedInputs.tanggal_mulai,
        tanggal_selesai: sharedInputs.tanggal_selesai,
    }));
}

export default function NilaiPklIndex({
    kelasOptions = [],
    selectedKelasId = '',
    kelas = null,
    siswas = [],
    tahunAjaran = null,
    tujuanPembelajaran = [],
    tujuanPembelajaranDefault = [],
    konsentrasiDitugaskan = [],
}) {
    const [sharedInputs, setSharedInputs] = useState(() => (
        makeSharedInputs(makeInitialRecords(siswas, tujuanPembelajaran))
    ));
    const form = useForm({
        kelas_id: selectedKelasId,
        tujuan_pembelajaran: tujuanPembelajaran,
        records: makeInitialRecords(siswas, tujuanPembelajaran),
    });
    const tableScrollRef = useRef(null);
    const [tableScrollBounds, setTableScrollBounds] = useState({
        canScrollLeft: false,
        canScrollRight: false,
    });
    const importForm = useForm({
        kelas_id: selectedKelasId,
        file: null,
    });

    const updateTableScrollBounds = useCallback(() => {
        const tableScroll = tableScrollRef.current;

        if (!tableScroll) {
            return;
        }

        const nextBounds = {
            canScrollLeft: tableScroll.scrollLeft > 0,
            canScrollRight: tableScroll.scrollLeft + tableScroll.clientWidth < tableScroll.scrollWidth - 1,
        };

        setTableScrollBounds((currentBounds) => (
            currentBounds.canScrollLeft === nextBounds.canScrollLeft
                && currentBounds.canScrollRight === nextBounds.canScrollRight
                ? currentBounds
                : nextBounds
        ));
    }, []);

    useEffect(() => {
        const objectives = tujuanPembelajaran.map((objective) => ({ ...objective }));
        const records = makeInitialRecords(siswas, objectives);
        const nextSharedInputs = makeSharedInputs(records);
        setSharedInputs(nextSharedInputs);
        form.setData({
            kelas_id: selectedKelasId,
            tujuan_pembelajaran: objectives,
            records: applySharedInputs(records, nextSharedInputs),
        });
        form.clearErrors();
        importForm.setData({ kelas_id: selectedKelasId, file: null });
        importForm.clearErrors();
    }, [siswas, selectedKelasId, tujuanPembelajaran]);

    useEffect(() => {
        updateTableScrollBounds();
        window.addEventListener('resize', updateTableScrollBounds);

        return () => window.removeEventListener('resize', updateTableScrollBounds);
    }, [selectedKelasId, siswas.length, form.data.tujuan_pembelajaran.length, updateTableScrollBounds]);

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

    const updateObjective = (index, key, value) => {
        const objectives = form.data.tujuan_pembelajaran.map((objective, objectiveIndex) =>
            objectiveIndex === index ? { ...objective, [key]: value } : objective,
        );
        const records = key === 'deskripsi'
            ? form.data.records.map((record) => ({
                ...record,
                deskripsi_tujuan_pembelajaran: record.deskripsi_tujuan_pembelajaran.map((description, descriptionIndex) => (
                    descriptionIndex === index ? value : description
                )),
            }))
            : form.data.records;

        form.setData({ ...form.data, tujuan_pembelajaran: objectives, records });
    };

    const addObjective = () => {
        const objectives = [...form.data.tujuan_pembelajaran, { tujuan: '', deskripsi: '' }];
        const records = form.data.records.map((record) => ({
            ...record,
            skor_tujuan_pembelajaran: [...record.skor_tujuan_pembelajaran, ''],
            deskripsi_tujuan_pembelajaran: [...record.deskripsi_tujuan_pembelajaran, ''],
        }));
        form.setData({ ...form.data, tujuan_pembelajaran: objectives, records });
    };

    const removeObjective = (objectiveIndex) => {
        if (form.data.tujuan_pembelajaran.length <= 1) {
            return;
        }

        const objectives = form.data.tujuan_pembelajaran.filter((_, index) => index !== objectiveIndex);
        const records = form.data.records.map((record) => ({
            ...record,
            skor_tujuan_pembelajaran: record.skor_tujuan_pembelajaran.filter((_, index) => index !== objectiveIndex),
            deskripsi_tujuan_pembelajaran: record.deskripsi_tujuan_pembelajaran.filter((_, index) => index !== objectiveIndex),
        }));
        form.setData({ ...form.data, tujuan_pembelajaran: objectives, records });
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
        const objectives = form.data.tujuan_pembelajaran.map((objective, index) => ({
            ...objective,
            deskripsi: tujuanPembelajaranDefault[index]?.deskripsi ?? '',
        }));
        const records = form.data.records.map((record) => ({
            ...record,
            deskripsi_tujuan_pembelajaran: objectives.map((objective) => objective.deskripsi),
        }));

        form.setData({ ...form.data, tujuan_pembelajaran: objectives, records });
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

        const records = form.data.records.map((record) => ({
            ...record,
            skor_tujuan_pembelajaran: [...record.skor_tujuan_pembelajaran],
            deskripsi_tujuan_pembelajaran: [...record.deskripsi_tujuan_pembelajaran],
        }));
        const gridPasteKeys = [
            null, null, null,
            ...form.data.tujuan_pembelajaran.flatMap((_, index) => [`skor:${index}`, `deskripsi:${index}`]),
            'catatan_pkl',
            'tanggal_mulai',
            'tanggal_selesai',
            'tempat_pkl',
            'nama_pembimbing',
            'nama_instruktur',
            'sakit',
            'izin',
            'tanpa_keterangan',
            null,
        ];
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

                if (field.startsWith('skor:')) {
                    records[recordIndex].skor_tujuan_pembelajaran[Number(field.slice(5))] = value;
                } else if (field.startsWith('deskripsi:')) {
                    records[recordIndex].deskripsi_tujuan_pembelajaran[Number(field.slice(10))] = value;
                } else {
                    records[recordIndex][field] = value;
                }
            });
        });

        form.setData('records', records);
    };

    const saveRecords = (event) => {
        event.preventDefault();
        form.post(route('guru.nilai-pkl.store'), { preserveScroll: true });
    };

    const scrollTableHorizontally = (direction) => {
        const tableScroll = tableScrollRef.current;

        if (!tableScroll) {
            return;
        }

        tableScroll.scrollBy({
            left: direction * Math.max(tableScroll.clientWidth * 0.7, 180),
            behavior: 'smooth',
        });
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
                <GuruInputNilaiDeadlineBadge />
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
                                    Pilih file Excel dengan sheet LEGER, tiga baris header, dan data mulai baris 4. Jumlah kolom TP mengikuti pengaturan konsentrasi yang dipilih.
                                </p>
                            </div>
                            <a
                                href={route('guru.nilai-pkl.template', { kelas_id: selectedKelasId })}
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
                                        <div className="mt-4 flex flex-wrap items-center justify-between gap-2">
                                            <h3 className="text-sm font-semibold text-slate-800">Tujuan Pembelajaran dan Deskripsi</h3>
                                            <button
                                                type="button"
                                                onClick={addObjective}
                                                className="inline-flex min-h-8 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                            >
                                                Tambah Tujuan Pembelajaran
                                            </button>
                                        </div>
                                        <div className="mt-2 grid grid-cols-1 gap-3 xl:grid-cols-2">
                                            {form.data.tujuan_pembelajaran.map((objective, index) => (
                                                <article key={index} className="rounded-lg border border-slate-200 bg-slate-50/60 p-3">
                                                    <div className="mb-2 flex items-center justify-between gap-2">
                                                        <h4 className="text-xs font-semibold text-slate-800">Tujuan Pembelajaran {index + 1}</h4>
                                                        <button
                                                            type="button"
                                                            onClick={() => removeObjective(index)}
                                                            disabled={form.data.tujuan_pembelajaran.length <= 1}
                                                            className="text-xs font-semibold text-rose-700 disabled:cursor-not-allowed disabled:opacity-40"
                                                        >
                                                            Hapus
                                                        </button>
                                                    </div>
                                                    <SharedInput
                                                        id={`tujuan-pembelajaran-${index}`}
                                                        label="Tujuan Pembelajaran"
                                                        value={objective.tujuan}
                                                        maxLength={1000}
                                                        onChange={(value) => updateObjective(index, 'tujuan', value)}
                                                        error={form.errors[`tujuan_pembelajaran.${index}.tujuan`]}
                                                    />
                                                    <SharedTextarea
                                                        id={`deskripsi-tujuan-pembelajaran-${index}`}
                                                        label="Deskripsi"
                                                        value={objective.deskripsi}
                                                        onChange={(value) => updateObjective(index, 'deskripsi', value)}
                                                        error={form.errors[`tujuan_pembelajaran.${index}.deskripsi`]}
                                                    />
                                                </article>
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

                                    <div className="sticky top-16 z-30 flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white/95 px-3 py-2 shadow-sm backdrop-blur">
                                        <p className="text-xs text-slate-600">
                                            Geser tabel untuk melihat kolom lainnya.
                                        </p>
                                        <div className="flex shrink-0 gap-2">
                                            <button
                                                type="button"
                                                onClick={() => scrollTableHorizontally(-1)}
                                                disabled={!tableScrollBounds.canScrollLeft}
                                                aria-label="Geser tabel nilai ke kiri"
                                                className="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-brand-blue bg-brand-blue px-3 text-sm font-semibold text-white transition hover:bg-brand-navy disabled:cursor-not-allowed disabled:border-blue-200 disabled:bg-blue-100 disabled:text-blue-300"
                                            >
                                                <span className="flex h-7 w-7 items-center justify-center rounded-full border border-white/70 bg-white/10">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="h-4 w-4" aria-hidden="true">
                                                        <path d="M19 12H5m7 7-7-7 7-7" />
                                                    </svg>
                                                </span>
                                                <span>Kiri</span>
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => scrollTableHorizontally(1)}
                                                disabled={!tableScrollBounds.canScrollRight}
                                                aria-label="Geser tabel nilai ke kanan"
                                                className="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-brand-blue bg-brand-blue px-3 text-sm font-semibold text-white transition hover:bg-brand-navy disabled:cursor-not-allowed disabled:border-blue-200 disabled:bg-blue-100 disabled:text-blue-300"
                                            >
                                                <span>Kanan</span>
                                                <span className="flex h-7 w-7 items-center justify-center rounded-full border border-white/70 bg-white/10">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="h-4 w-4" aria-hidden="true">
                                                        <path d="M5 12h14m-7-7 7 7-7 7" />
                                                    </svg>
                                                </span>
                                            </button>
                                        </div>
                                    </div>

                                    <div
                                        ref={tableScrollRef}
                                        onScroll={updateTableScrollBounds}
                                        className="w-full overflow-x-auto rounded-lg border border-slate-300"
                                    >
                                        <table
                                            className="border-collapse text-left text-xs"
                                            style={{ width: 'max-content', minWidth: '100%', borderCollapse: 'collapse' }}
                                            aria-label="Leger input nilai PKL"
                                        >
                                            <PklLegerTableHeader objectives={form.data.tujuan_pembelajaran} />
                                            <tbody>
                                                {form.data.records.map((record, index) => {
                                                    const siswa = siswas[index];
                                                    const nilai = siswa.nilai_pkl ?? {};

                                                    return (
                                                        <tr key={siswa.id} className="bg-white">
                                                            <td className="sticky left-0 z-10 min-w-[48px] w-[48px] border-r border-b border-slate-300 bg-white px-1 py-0 text-center">{index + 1}</td>
                                                            <td className="sticky left-[48px] z-10 min-w-[210px] border-r border-b border-slate-300 bg-white px-1 py-0 whitespace-nowrap">{siswa.nama_lengkap}</td>
                                                            <td className="sticky left-[258px] z-10 min-w-[115px] border-r border-b border-slate-300 bg-white px-1 py-0 tabular-nums">{siswa.nisn ?? ''}</td>
                                                            {form.data.tujuan_pembelajaran.map((objective, objectiveIndex) => (
                                                                <Fragment key={`tp${objectiveIndex + 1}`}>
                                                                    <EditableCell
                                                                        rowIndex={index}
                                                                        columnIndex={3 + objectiveIndex * 2}
                                                                        field={`skor_tujuan_pembelajaran.${objectiveIndex}`}
                                                                        type="number"
                                                                        cellClassName="min-w-[74px] w-[74px]"
                                                                        cellStyle={{ width: '74px', minWidth: '74px' }}
                                                                        inputStyle={{ width: '56px', paddingLeft: '4px', paddingRight: '4px', textAlign: 'center' }}
                                                                        value={record.skor_tujuan_pembelajaran[objectiveIndex]}
                                                                        error={form.errors[`records.${index}.skor_tujuan_pembelajaran.${objectiveIndex}`]}
                                                                        onChange={updateRecord}
                                                                        onPaste={pasteGridValues}
                                                                        onArrayChange={(recordIndex, value) => {
                                                                            const nextRecords = form.data.records.map((item, itemIndex) => itemIndex === recordIndex
                                                                                ? {
                                                                                    ...item,
                                                                                    skor_tujuan_pembelajaran: item.skor_tujuan_pembelajaran.map((score, scoreIndex) => scoreIndex === objectiveIndex ? value : score),
                                                                                }
                                                                                : item);
                                                                            form.setData('records', nextRecords);
                                                                        }}
                                                                    />
                                                                    <EditableCell
                                                                        rowIndex={index}
                                                                        columnIndex={4 + objectiveIndex * 2}
                                                                        field={`deskripsi_tujuan_pembelajaran.${objectiveIndex}`}
                                                                        type="textarea"
                                                                        cellClassName="min-w-[260px]"
                                                                        cellStyle={{ width: '260px', minWidth: '260px' }}
                                                                        value={record.deskripsi_tujuan_pembelajaran[objectiveIndex]}
                                                                        error={form.errors[`records.${index}.deskripsi_tujuan_pembelajaran.${objectiveIndex}`]}
                                                                        onChange={updateRecord}
                                                                        onPaste={pasteGridValues}
                                                                        onArrayChange={(recordIndex, value) => {
                                                                            const nextRecords = form.data.records.map((item, itemIndex) => itemIndex === recordIndex
                                                                                ? {
                                                                                    ...item,
                                                                                    deskripsi_tujuan_pembelajaran: item.deskripsi_tujuan_pembelajaran.map((description, descriptionIndex) => descriptionIndex === objectiveIndex ? value : description),
                                                                                }
                                                                                : item);
                                                                            form.setData('records', nextRecords);
                                                                        }}
                                                                    />
                                                                </Fragment>
                                                            ))}
                                                            <EditableCell
                                                                rowIndex={index}
                                                                columnIndex={3 + form.data.tujuan_pembelajaran.length * 2}
                                                                field="catatan_pkl"
                                                                cellClassName="min-w-[200px]"
                                                                value={record.catatan_pkl}
                                                                error={form.errors[`records.${index}.catatan_pkl`]}
                                                                onChange={updateRecord}
                                                                onPaste={pasteGridValues}
                                                            />
                                                            {[
                                                                ['tanggal_mulai', 'date'],
                                                                ['tanggal_selesai', 'date'],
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
                                                                    columnIndex={4 + form.data.tujuan_pembelajaran.length * 2 + fieldIndex}
                                                                    field={field}
                                                                    type={type}
                                                                    cellClassName="min-w-[200px]"
                                                                    value={record[field]}
                                                                    error={form.errors[`records.${index}.${field}`]}
                                                                    onChange={updateRecord}
                                                                    onPaste={pasteGridValues}
                                                                />
                                                            ))}
                                                            <td className="min-w-[200px] border-r border-b border-slate-300 px-2 py-1 text-slate-700">
                                                                {nilai.catatan_wali_kelas ?? ''}
                                                            </td>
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

function SharedInput({ id, label, type = 'text', value, maxLength = 5000, onChange, onPasteDate, error }) {
    return (
        <div>
            <label htmlFor={id} className="mb-1 block text-xs font-medium text-slate-700">{label}</label>
            <input
                id={id}
                type={type}
                maxLength={type === 'text' ? maxLength : undefined}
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

function SharedTextarea({ id, label, value, onChange, error }) {
    return (
        <div className="mt-2">
            <label htmlFor={id} className="mb-1 block text-xs font-medium text-slate-700">{label}</label>
            <textarea
                id={id}
                maxLength={5000}
                rows={2}
                value={value ?? ''}
                aria-invalid={Boolean(error)}
                title={error || undefined}
                onChange={(event) => onChange(event.target.value)}
                className="block min-h-16 w-full resize-y rounded-md border border-slate-300 px-2 py-1 text-xs focus:border-brand-blue focus:bg-blue-50 focus:outline-none"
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
    cellClassName = '',
    cellStyle,
    inputStyle,
    onChange,
    onPaste,
    onArrayChange,
}) {
    return (
        <td className={`p-0 align-top ${cellClassName}`} style={cellStyle}>
            {type === 'textarea' ? (
                <textarea
                    rows={3}
                    maxLength={5000}
                    style={inputStyle}
                    value={value ?? ''}
                    aria-label={field.replaceAll('_', ' ')}
                    aria-invalid={Boolean(error)}
                    title={error || undefined}
                    data-grid-row={rowIndex}
                    data-grid-column={columnIndex}
                    onChange={(event) => {
                        if (onArrayChange) {
                            onArrayChange(rowIndex, event.target.value);
                        } else {
                            onChange(rowIndex, field, event.target.value);
                        }
                    }}
                    onPaste={(event) => onPaste(event, rowIndex, columnIndex)}
                    className="block w-full resize-none border-r border-b border-slate-300 p-2 text-xs leading-relaxed focus:bg-blue-50 focus:outline-none"
                />
            ) : (
                <input
                    type={type}
                    style={inputStyle}
                    min={type === 'number' ? '0' : undefined}
                    max={field.endsWith('_skor') || field.startsWith('skor_tujuan_pembelajaran.') ? '100' : undefined}
                    maxLength={type === 'text' && (field.endsWith('_deskripsi') || field.startsWith('deskripsi_tujuan_pembelajaran.') || field === 'catatan_pkl') ? 5000 : undefined}
                    value={value ?? ''}
                    aria-label={field.replaceAll('_', ' ')}
                    aria-invalid={Boolean(error)}
                    title={error || undefined}
                    data-grid-row={rowIndex}
                    data-grid-column={columnIndex}
                    onChange={(event) => {
                        if (onArrayChange) {
                            onArrayChange(rowIndex, event.target.value);
                        } else {
                            onChange(rowIndex, field, event.target.value);
                        }
                    }}
                    onPaste={(event) => onPaste(event, rowIndex, columnIndex)}
                    className="block h-10 w-full border-r border-b border-slate-300 px-1 py-1 text-xs focus:bg-blue-50 focus:outline-none"
                />
            )}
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
