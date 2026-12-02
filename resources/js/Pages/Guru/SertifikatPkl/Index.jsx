import InputError from '@/Components/InputError';
import DashboardLayout from '@/Layouts/DashboardLayout';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import CertificateLayoutDesigner from './CertificateLayoutDesigner';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';

function formatAverage(value) {
    return value === null || value === undefined
        ? '-'
        : new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(value);
}

export default function SertifikatPklIndex({
    kelasOptions = [],
    selectedKelasId = '',
    kelas = null,
    students = [],
    summary = { jumlah_siswa: 0, siap_cetak: 0 },
    settings = {},
    tahunAjaran = null,
}) {
    const [uploadKey, setUploadKey] = useState(0);
    const form = useForm({
        kelas_id: selectedKelasId,
        nomor_awal: settings.nomor_awal ?? '001',
        tempat_terbit: settings.tempat_terbit ?? 'Cilacap',
        tanggal_terbit: settings.tanggal_terbit ?? '',
        bg_sertifikat_depan: null,
        bg_sertifikat_belakang: null,
        custom_font: null,
        layout_depan: settings.layout_depan ?? {},
        layout_belakang: settings.layout_belakang ?? {},
    });
    const [frontBackgroundPreview, setFrontBackgroundPreview] = useState(settings.bg_sertifikat_depan_url ?? null);
    const [backBackgroundPreview, setBackBackgroundPreview] = useState(settings.bg_sertifikat_belakang_url ?? null);
    const [customFontPreviewUrl, setCustomFontPreviewUrl] = useState(settings.custom_font_url ?? null);

    useEffect(() => {
        const file = form.data.bg_sertifikat_depan;

        if (!file) {
            setFrontBackgroundPreview(settings.bg_sertifikat_depan_url ?? null);

            return undefined;
        }

        const previewUrl = URL.createObjectURL(file);
        setFrontBackgroundPreview(previewUrl);

        return () => URL.revokeObjectURL(previewUrl);
    }, [form.data.bg_sertifikat_depan, settings.bg_sertifikat_depan_url]);

    useEffect(() => {
        const file = form.data.bg_sertifikat_belakang;

        if (!file) {
            setBackBackgroundPreview(settings.bg_sertifikat_belakang_url ?? null);

            return undefined;
        }

        const previewUrl = URL.createObjectURL(file);
        setBackBackgroundPreview(previewUrl);

        return () => URL.revokeObjectURL(previewUrl);
    }, [form.data.bg_sertifikat_belakang, settings.bg_sertifikat_belakang_url]);

    useEffect(() => {
        const file = form.data.custom_font;

        if (!file) {
            setCustomFontPreviewUrl(settings.custom_font_url ?? null);

            return undefined;
        }

        const previewUrl = URL.createObjectURL(file);
        setCustomFontPreviewUrl(previewUrl);

        return () => URL.revokeObjectURL(previewUrl);
    }, [form.data.custom_font, settings.custom_font_url]);

    useEffect(() => {
        form.setData({
            kelas_id: selectedKelasId,
            nomor_awal: settings.nomor_awal ?? '001',
            tempat_terbit: settings.tempat_terbit ?? 'Cilacap',
            tanggal_terbit: settings.tanggal_terbit ?? '',
            bg_sertifikat_depan: null,
            bg_sertifikat_belakang: null,
            custom_font: null,
            layout_depan: settings.layout_depan ?? {},
            layout_belakang: settings.layout_belakang ?? {},
        });
        form.clearErrors();
        setUploadKey((currentKey) => currentKey + 1);
    }, [selectedKelasId, settings]);

    const changeClass = (event) => {
        router.get(route('guru.sertifikat-pkl.index'), { kelas_id: event.target.value }, {
            preserveScroll: true,
        });
    };

    const saveSettings = (event) => {
        event.preventDefault();
        form.post(route('guru.sertifikat-pkl.pengaturan.update'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => setUploadKey((currentKey) => currentKey + 1),
        });
    };

    const printAllUrl = kelas
        ? route('guru.sertifikat-pkl.cetak', { kelas_id: kelas.id, semua: true })
        : '#';

    return (
        <DashboardLayout
            title="Sertifikat PKL"
            subtitle="Kelola nomor dan latar, lalu cetak sertifikat depan-belakang siswa kelas XII."
            roleLabel="Kepala Konsentrasi Keahlian"
            navigation={roleNavigationItems('guru', 'sertifikat-pkl', { isKaprogPkl: true })}
        >
            <Head title="Sertifikat PKL" />

            <div className="space-y-6">
                <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div className="mb-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 className="text-lg font-semibold text-slate-900">Pengaturan sertifikat</h2>
                            <p className="mt-1 text-sm text-slate-500">
                                Pengaturan berlaku untuk konsentrasi keahlian pada kelas yang dipilih.
                            </p>
                        </div>
                        <label className="w-full text-sm font-medium text-slate-700 sm:max-w-xs">
                            Kelas
                            <select
                                value={selectedKelasId}
                                onChange={changeClass}
                                className="mt-1 block w-full rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                                {kelasOptions.length === 0 && <option value="">Belum ada kelas XII aktif</option>}
                                {kelasOptions.map((option) => (
                                    <option key={option.id} value={option.id}>
                                        {option.nama_kelas} — {option.nama_konsentrasi}
                                    </option>
                                ))}
                            </select>
                        </label>
                    </div>

                    {customFontPreviewUrl && (
                        <style>{`
                            @font-face {
                                font-family: "Certificate Custom";
                                src: url("${customFontPreviewUrl}") format("${
                                    form.data.custom_font?.name.toLowerCase().endsWith('.woff2')
                                        ? 'woff2'
                                        : form.data.custom_font
                                            ? 'truetype'
                                            : settings.custom_font_format
                                }");
                                font-display: swap;
                            }
                        `}</style>
                    )}

                    <form onSubmit={saveSettings} className="space-y-5">
                        <div className="grid gap-4 md:grid-cols-3">
                            <label className="text-sm font-medium text-slate-700">
                                Nomor urut awal
                                <input
                                    type="text"
                                    inputMode="numeric"
                                    maxLength={6}
                                    value={form.data.nomor_awal}
                                    onChange={(event) => form.setData('nomor_awal', event.target.value)}
                                    placeholder="001"
                                    className="mt-1 block w-full rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                                />
                                <span className="mt-1 block text-xs font-normal text-slate-500">
                                    Format: {form.data.nomor_awal || '001'}/PKL/SMK.ALM./KSG/XII/{form.data.tanggal_terbit?.slice(0, 4) || 'TAHUN'}
                                </span>
                                <InputError message={form.errors.nomor_awal} className="mt-1" />
                            </label>
                            <label className="text-sm font-medium text-slate-700">
                                Tempat terbit
                                <input
                                    type="text"
                                    value={form.data.tempat_terbit}
                                    onChange={(event) => form.setData('tempat_terbit', event.target.value)}
                                    className="mt-1 block w-full rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                                />
                                <InputError message={form.errors.tempat_terbit} className="mt-1" />
                            </label>
                            <label className="text-sm font-medium text-slate-700">
                                Tanggal terbit sertifikat
                                <input
                                    type="date"
                                    value={form.data.tanggal_terbit}
                                    onChange={(event) => form.setData('tanggal_terbit', event.target.value)}
                                    className="mt-1 block w-full rounded-xl border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                                />
                                <InputError message={form.errors.tanggal_terbit} className="mt-1" />
                            </label>
                        </div>

                        <div className="grid gap-4 md:grid-cols-2">
                            {[
                                {
                                    field: 'bg_sertifikat_depan',
                                    label: 'Latar depan (A4 landscape)',
                                    current: settings.bg_sertifikat_depan_url,
                                },
                                {
                                    field: 'bg_sertifikat_belakang',
                                    label: 'Latar belakang (A4 landscape)',
                                    current: settings.bg_sertifikat_belakang_url,
                                },
                            ].map(({ field, label, current }) => (
                                <div key={field}>
                                    <label className="block text-sm font-medium text-slate-700">
                                        {label}
                                        <input
                                            key={`${field}-${uploadKey}`}
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            onChange={(event) => form.setData(field, event.target.files?.[0] ?? null)}
                                            className="mt-1 block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-600 file:mr-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2"
                                        />
                                    </label>
                                    <InputError message={form.errors[field]} className="mt-1" />
                                    {current && (
                                        <a
                                            href={current}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="mt-2 inline-flex text-xs font-medium text-blue-700 underline"
                                        >
                                            Lihat latar tersimpan
                                        </a>
                                    )}
                                    <p className="mt-1 text-xs text-slate-500">
                                        Opsional; JPG, PNG, atau WebP, maksimal 8 MB. Jika belum diunggah, latar akan tampil putih.
                                    </p>
                                </div>
                            ))}
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-slate-700">
                                Font khusus (.ttf atau .woff2)
                                <input
                                    key={`custom-font-${uploadKey}`}
                                    type="file"
                                    accept=".ttf,.woff2,font/ttf,font/woff2"
                                    onChange={(event) => form.setData('custom_font', event.target.files?.[0] ?? null)}
                                    className="mt-1 block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-600 file:mr-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2"
                                />
                            </label>
                            <InputError message={form.errors.custom_font} className="mt-1" />
                            {settings.custom_font_url && (
                                <a
                                    href={settings.custom_font_url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="mt-2 inline-flex text-xs font-medium text-blue-700 underline"
                                >
                                    Lihat font tersimpan
                                </a>
                            )}
                            <p className="mt-1 text-xs text-slate-500">
                                Opsional; maksimal 4 MB. Font yang dipilih berlaku untuk kedua sisi.
                            </p>
                        </div>

                        <CertificateLayoutDesigner
                            layouts={{
                                depan: form.data.layout_depan,
                                belakang: form.data.layout_belakang,
                            }}
                            background={{
                                depan: frontBackgroundPreview,
                                belakang: backBackgroundPreview,
                            }}
                            certificate={{
                                id: 'preview',
                                nomor_sertifikat: `${form.data.nomor_awal || '001'}/PKL/SMK.ALM./KSG/XII/${form.data.tanggal_terbit?.slice(0, 4) || '2026'}`,
                                nama_siswa: 'Nama Siswa',
                                konsentrasi_keahlian: kelas?.nama_konsentrasi ?? 'Konsentrasi Keahlian',
                                tempat_pkl: 'Tempat PKL',
                                tanggal_mulai: '1 Juli 2026',
                                tanggal_selesai: '1 Desember 2026',
                                nama_instruktur: 'Nama Instruktur',
                                tempat_terbit: form.data.tempat_terbit || 'Cilacap',
                                tanggal_sertifikat: '20 Desember 2026',
                                tujuan_pembelajaran: [
                                    { tujuan: 'Menerapkan soft skill yang dibutuhkan dalam dunia kerja', skor: 90 },
                                    { tujuan: 'Menerapkan norma, POS dan K3LH yang ada pada dunia kerja', skor: 90 },
                                    { tujuan: 'Menerapkan kompetensi teknis di dunia kerja', skor: 90 },
                                    { tujuan: 'Memahami alur bisnis dunia kerja tempat PKL', skor: 90 },
                                ],
                                rata_rata: 90,
                                predikat: 'Sangat Baik (SB)',
                            }}
                            hasCustomFont={Boolean(customFontPreviewUrl)}
                            errors={form.errors}
                            onLayoutChange={(side, layout) => form.setData(`layout_${side}`, layout)}
                        />

                        <div className="flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <p className="text-sm text-slate-500">
                                {tahunAjaran ? `Tahun ajaran ${tahunAjaran.nama_tahun} · ${tahunAjaran.semester}` : 'Tidak ada tahun ajaran aktif ganjil.'}
                            </p>
                            <button
                                type="submit"
                                disabled={!kelas || form.processing}
                                className="inline-flex min-h-11 items-center justify-center rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {form.processing ? 'Menyimpan...' : 'Simpan Tata Letak'}
                            </button>
                        </div>
                    </form>
                </section>

                <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div className="flex flex-col gap-4 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 className="text-lg font-semibold text-slate-900">Daftar cetak sertifikat</h2>
                            <p className="mt-1 text-sm text-slate-500">
                                {kelas ? `${kelas.nama_kelas} · ${kelas.nama_konsentrasi}` : 'Pilih kelas XII untuk menampilkan siswa.'}
                            </p>
                            <div className="mt-3 flex flex-wrap gap-2 text-xs font-medium">
                                <span className="rounded-full bg-slate-100 px-3 py-1 text-slate-700">
                                    {summary.jumlah_siswa} siswa
                                </span>
                                <span className="rounded-full bg-emerald-50 px-3 py-1 text-emerald-700">
                                    {summary.siap_cetak} siap cetak
                                </span>
                            </div>
                        </div>
                        {kelas && (
                            summary.siap_cetak > 0 ? (
                                <Link
                                    href={printAllUrl}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800"
                                >
                                    Cetak Semua (Bolak-Balik)
                                </Link>
                            ) : (
                                <button
                                    type="button"
                                    disabled
                                    className="inline-flex min-h-11 cursor-not-allowed items-center justify-center rounded-xl bg-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-500"
                                >
                                    Cetak Semua (Bolak-Balik)
                                </button>
                            )
                        )}
                    </div>

                    <div className="overflow-x-auto">
                        <table className="min-w-[900px] w-full divide-y divide-slate-200 text-sm">
                            <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">
                                <tr>
                                    <th className="w-16 px-4 py-3 text-center">No.</th>
                                    <th className="px-4 py-3">Nama Siswa</th>
                                    <th className="w-48 px-4 py-3">Tempat PKL</th>
                                    <th className="w-36 px-4 py-3 text-right">Rata-Rata Skor</th>
                                    <th className="w-44 px-4 py-3">Predikat</th>
                                    <th className="w-72 px-4 py-3">Nomor Sertifikat</th>
                                    <th className="w-44 px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {students.length === 0 ? (
                                    <tr>
                                        <td colSpan="7" className="px-4 py-10 text-center text-slate-500">
                                            Belum ada siswa aktif untuk kelas ini.
                                        </td>
                                    </tr>
                                ) : students.map((student) => (
                                    <tr key={student.id} className="transition hover:bg-slate-50">
                                        <td className="px-4 py-3 text-center text-slate-500">{student.nomor}</td>
                                        <td className="px-4 py-3 font-medium text-slate-900">{student.nama_lengkap}</td>
                                        <td className="px-4 py-3 text-slate-600">{student.tempat_pkl || '-'}</td>
                                        <td className="px-4 py-3 text-right font-mono text-slate-700">{formatAverage(student.rata_rata)}</td>
                                        <td className="px-4 py-3 text-slate-700">{student.predikat || '-'}</td>
                                        <td className="px-4 py-3 font-mono text-xs text-slate-600">{student.nomor_sertifikat || '-'}</td>
                                        <td className="px-4 py-3 text-right">
                                            {student.siap_cetak ? (
                                                <Link
                                                    href={route('guru.sertifikat-pkl.cetak', {
                                                        kelas_id: kelas.id,
                                                        siswa_id: student.id,
                                                    })}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex min-h-9 items-center rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-800"
                                                >
                                                    Cetak Sertifikat
                                                </Link>
                                            ) : (
                                                <span className="inline-flex rounded-full bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-800">
                                                    Data belum lengkap
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </DashboardLayout>
    );
}
