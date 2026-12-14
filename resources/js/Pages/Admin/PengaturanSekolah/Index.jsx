import InputError from '@/Components/InputError';
import AdminNavigationItems from '@/Components/AdminNavigationItems';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

export default function PengaturanSekolahIndex() {
    const { pengaturanSekolah = {} } = usePage().props;
    const [logoInputKey, setLogoInputKey] = useState(0);
    const [logoPreview, setLogoPreview] = useState(pengaturanSekolah?.logo_cover_rapor_url ?? null);
    const logoForm = useForm({
        logo_cover_rapor: null,
    });
    const form = useForm({
        nama_sekolah: pengaturanSekolah?.nama_sekolah ?? '',
        npsn: pengaturanSekolah?.npsn ?? '',
        alamat: pengaturanSekolah?.alamat ?? '',
        tempat_rapor: pengaturanSekolah?.tempat_rapor ?? '',
        tanggal_rapor: String(pengaturanSekolah?.tanggal_rapor ?? '').slice(0, 10),
        tanggal_diterima_default: String(pengaturanSekolah?.tanggal_diterima_default ?? '').slice(0, 10),
        tanggal_ttd_identitas: String(pengaturanSekolah?.tanggal_ttd_identitas ?? '').slice(0, 10),
        terapkan_tanggal_diterima: false,
        target_tanggal_diterima: 'semua_aktif',
        timpa_tanggal_diterima: false,
        status_rilis_rapor: pengaturanSekolah?.status_rilis_rapor ?? 'otomatis',
        telepon: pengaturanSekolah?.telepon ?? '',
        email: pengaturanSekolah?.email ?? '',
        kepala_sekolah: pengaturanSekolah?.kepala_sekolah ?? '',
        niky_kepala_sekolah: pengaturanSekolah?.niky_kepala_sekolah ?? '',
        tarif_spp_reguler: pengaturanSekolah?.tarif_spp_reguler ?? '0.00',
        tarif_praktikum: pengaturanSekolah?.tarif_praktikum ?? '0.00',
        nominal_daftar_ulang_reguler: pengaturanSekolah?.nominal_daftar_ulang_reguler ?? '0.00',
        nominal_daftar_ulang_pondok: pengaturanSekolah?.nominal_daftar_ulang_pondok ?? '0.00',
    });

    useEffect(() => {
        const file = logoForm.data.logo_cover_rapor;

        if (!file) {
            setLogoPreview(pengaturanSekolah?.logo_cover_rapor_url ?? null);

            return undefined;
        }

        const previewUrl = URL.createObjectURL(file);
        setLogoPreview(previewUrl);

        return () => URL.revokeObjectURL(previewUrl);
    }, [logoForm.data.logo_cover_rapor, pengaturanSekolah?.logo_cover_rapor_url]);

    const submitSettings = (event) => {
        event.preventDefault();
        form.put(route('admin.pengaturan.update'), {
            preserveScroll: true,
        });
    };

    const submitCoverLogo = (event) => {
        event.preventDefault();
        logoForm.post(route('admin.pengaturan.logo-cover.update'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                logoForm.reset('logo_cover_rapor');
                setLogoInputKey((key) => key + 1);
            },
        });
    };

    return (
        <DashboardLayout
            title="Pengaturan Sekolah"
            subtitle="Kelola identitas sekolah yang ditampilkan pada portal publik dan rapor."
            roleLabel="Administrator"
            navigation={AdminNavigationItems('pengaturan')}
        >
            <Head title="Pengaturan Sekolah" />

            <div className="flex flex-col gap-6">
                <form onSubmit={submitSettings} className="flex flex-col gap-6">
                    {form.hasErrors && (
                        <div className="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
                            <p className="font-semibold">Pengaturan belum tersimpan. Periksa kesalahan berikut:</p>
                            <ul className="mt-2 list-inside list-disc">
                                {Object.entries(form.errors).map(([field, message]) => (
                                    <li key={field}>{message}</li>
                                ))}
                            </ul>
                        </div>
                    )}
                    <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                        <div className="mb-6">
                            <h2 className="text-lg font-bold text-slate-900">Identitas sekolah</h2>
                            <p className="mt-1 text-sm leading-6 text-slate-500">
                                Informasi ini digunakan bersama pada landing page, dasbor, dan dokumen rapor.
                            </p>
                        </div>

                        <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div className="md:col-span-2">
                            <label htmlFor="nama-sekolah" className="mb-2 block text-sm font-semibold text-slate-700">
                                Nama Sekolah
                            </label>
                            <input
                                id="nama-sekolah"
                                type="text"
                                value={form.data.nama_sekolah}
                                onChange={(event) => form.setData('nama_sekolah', event.target.value)}
                                required
                                maxLength="255"
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <InputError message={form.errors.nama_sekolah} className="mt-2" />
                        </div>

                        <div>
                            <label htmlFor="npsn" className="mb-2 block text-sm font-semibold text-slate-700">
                                NPSN
                            </label>
                            <input
                                id="npsn"
                                type="text"
                                value={form.data.npsn}
                                onChange={(event) => form.setData('npsn', event.target.value)}
                                maxLength="20"
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <InputError message={form.errors.npsn} className="mt-2" />
                        </div>

                        <div>
                            <label htmlFor="telepon-sekolah" className="mb-2 block text-sm font-semibold text-slate-700">
                                Telepon Sekolah
                            </label>
                            <input
                                id="telepon-sekolah"
                                type="tel"
                                value={form.data.telepon}
                                onChange={(event) => form.setData('telepon', event.target.value)}
                                maxLength="30"
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <InputError message={form.errors.telepon} className="mt-2" />
                        </div>

                        <div className="md:col-span-2">
                            <label htmlFor="alamat-sekolah" className="mb-2 block text-sm font-semibold text-slate-700">
                                Alamat Sekolah
                            </label>
                            <textarea
                                id="alamat-sekolah"
                                rows="3"
                                value={form.data.alamat}
                                onChange={(event) => form.setData('alamat', event.target.value)}
                                maxLength="2000"
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <InputError message={form.errors.alamat} className="mt-2" />
                        </div>

                        <div>
                            <label htmlFor="email-sekolah" className="mb-2 block text-sm font-semibold text-slate-700">
                                Email Sekolah
                            </label>
                            <input
                                id="email-sekolah"
                                type="email"
                                value={form.data.email}
                                onChange={(event) => form.setData('email', event.target.value)}
                                maxLength="255"
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <InputError message={form.errors.email} className="mt-2" />
                        </div>

                        <div>
                            <label htmlFor="kepala-sekolah" className="mb-2 block text-sm font-semibold text-slate-700">
                                Kepala Sekolah
                            </label>
                            <input
                                id="kepala-sekolah"
                                type="text"
                                value={form.data.kepala_sekolah}
                                onChange={(event) => form.setData('kepala_sekolah', event.target.value)}
                                maxLength="255"
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <InputError message={form.errors.kepala_sekolah} className="mt-2" />
                        </div>

                        <div>
                            <label htmlFor="niky-kepala-sekolah" className="mb-2 block text-sm font-semibold text-slate-700">
                                NIKY Kepala Sekolah
                            </label>
                            <input
                                id="niky-kepala-sekolah"
                                type="text"
                                value={form.data.niky_kepala_sekolah}
                                onChange={(event) => form.setData('niky_kepala_sekolah', event.target.value)}
                                maxLength="50"
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <InputError message={form.errors.niky_kepala_sekolah} className="mt-2" />
                        </div>

                        <div>
                            <label htmlFor="tempat-rapor" className="mb-2 block text-sm font-semibold text-slate-700">
                                Tempat Rapor
                            </label>
                            <input
                                id="tempat-rapor"
                                type="text"
                                value={form.data.tempat_rapor}
                                onChange={(event) => form.setData('tempat_rapor', event.target.value)}
                                maxLength="100"
                                placeholder="Contoh: Kesugihan"
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <InputError message={form.errors.tempat_rapor} className="mt-2" />
                        </div>

                        <div>
                            <label htmlFor="tanggal-rapor" className="mb-2 block text-sm font-semibold text-slate-700">
                                Tanggal Rapor
                            </label>
                            <input
                                id="tanggal-rapor"
                                type="date"
                                value={form.data.tanggal_rapor}
                                onChange={(event) => form.setData('tanggal_rapor', event.target.value)}
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <InputError message={form.errors.tanggal_rapor} className="mt-2" />
                        </div>

                        <div className="md:col-span-2 border-t border-slate-100 pt-5">
                            <h3 className="text-base font-bold text-slate-900">Tanggal Identitas Murid</h3>
                            <p className="mt-1 text-sm leading-6 text-slate-500">
                                Tanggal diterima menjadi nilai bawaan pada Identitas Murid. Tanggal tanda tangan diatur terpisah dari tanggal rapor.
                            </p>
                        </div>

                        <div>
                            <label htmlFor="tanggal-diterima-default" className="mb-2 block text-sm font-semibold text-slate-700">
                                Tanggal Diterima Siswa
                            </label>
                            <input
                                id="tanggal-diterima-default"
                                type="date"
                                value={form.data.tanggal_diterima_default}
                                onChange={(event) => form.setData('tanggal_diterima_default', event.target.value)}
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <InputError message={form.errors.tanggal_diterima_default} className="mt-2" />
                        </div>

                        <div>
                            <label htmlFor="tanggal-ttd-identitas" className="mb-2 block text-sm font-semibold text-slate-700">
                                Tanggal Tanda Tangan Identitas
                            </label>
                            <input
                                id="tanggal-ttd-identitas"
                                type="date"
                                value={form.data.tanggal_ttd_identitas}
                                onChange={(event) => form.setData('tanggal_ttd_identitas', event.target.value)}
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <InputError message={form.errors.tanggal_ttd_identitas} className="mt-2" />
                        </div>

                        <div className="md:col-span-2 flex flex-col gap-4 rounded-xl border border-slate-200 p-4">
                            <label className="flex items-start gap-3 text-sm text-slate-700">
                                <input
                                    type="checkbox"
                                    checked={form.data.terapkan_tanggal_diterima}
                                    onChange={(event) => form.setData('terapkan_tanggal_diterima', event.target.checked)}
                                    className="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                />
                                <span>
                                    <span className="block font-semibold">Terapkan tanggal diterima ke data siswa saat disimpan</span>
                                    <span className="mt-1 block text-slate-500">
                                        Jika tidak diaktifkan, tanggal hanya disimpan sebagai nilai bawaan cetak.
                                    </span>
                                </span>
                            </label>

                            {form.data.terapkan_tanggal_diterima && (
                                <div className="grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2">
                                    <div>
                                        <label htmlFor="target-tanggal-diterima" className="mb-2 block text-sm font-semibold text-slate-700">
                                            Target Siswa
                                        </label>
                                        <select
                                            id="target-tanggal-diterima"
                                            value={form.data.target_tanggal_diterima}
                                            onChange={(event) => form.setData('target_tanggal_diterima', event.target.value)}
                                            className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                            <option value="semua_aktif">Semua Siswa Aktif</option>
                                            <option value="10">Kelas X</option>
                                            <option value="11">Kelas XI</option>
                                            <option value="12">Kelas XII</option>
                                        </select>
                                        <InputError message={form.errors.target_tanggal_diterima} className="mt-2" />
                                    </div>

                                    <label className="flex items-start gap-3 self-center text-sm text-slate-700">
                                        <input
                                            type="checkbox"
                                            checked={form.data.timpa_tanggal_diterima}
                                            onChange={(event) => form.setData('timpa_tanggal_diterima', event.target.checked)}
                                            className="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                        />
                                        <span>
                                            Timpa tanggal siswa yang sudah terisi
                                            <span className="mt-1 block text-slate-500">
                                                Jika tidak dicentang, hanya tanggal yang masih kosong yang diperbarui.
                                            </span>
                                        </span>
                                    </label>
                                    <InputError message={form.errors.timpa_tanggal_diterima} className="sm:col-span-2" />
                                </div>
                            )}
                        </div>

                        <div>
                            <label htmlFor="status-rilis-rapor" className="mb-2 block text-sm font-semibold text-slate-700">
                                Kontrol Rilis Rapor
                            </label>
                            <select
                                id="status-rilis-rapor"
                                value={form.data.status_rilis_rapor}
                                onChange={(event) => form.setData('status_rilis_rapor', event.target.value)}
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="otomatis">Otomatis sesuai tanggal rapor</option>
                                <option value="buka">Buka Sekarang</option>
                                <option value="kunci">Kunci Rapor</option>
                            </select>
                            <InputError message={form.errors.status_rilis_rapor} className="mt-2" />
                        </div>

                        <div>
                            <label htmlFor="tarif-spp-reguler" className="mb-2 block text-sm font-semibold text-slate-700">
                                Tarif Dasar SPP Reguler (Rp)
                            </label>
                            <input
                                id="tarif-spp-reguler"
                                type="number"
                                min="0"
                                step="1000"
                                value={form.data.tarif_spp_reguler}
                                onChange={(event) => form.setData('tarif_spp_reguler', event.target.value)}
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <InputError message={form.errors.tarif_spp_reguler} className="mt-2" />
                        </div>

                        <div>
                            <label htmlFor="tarif-praktikum" className="mb-2 block text-sm font-semibold text-slate-700">
                                Tarif Praktikum (Rp)
                            </label>
                            <input
                                id="tarif-praktikum"
                                type="number"
                                min="0"
                                step="1000"
                                value={form.data.tarif_praktikum}
                                onChange={(event) => form.setData('tarif_praktikum', event.target.value)}
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <InputError message={form.errors.tarif_praktikum} className="mt-2" />
                        </div>

                        <div className="md:col-span-2 border-t border-slate-100 pt-5">
                            <h3 className="text-base font-bold text-slate-900">Nominal Daftar Ulang SPMB</h3>
                            <p className="mt-1 text-sm text-slate-500">
                                Nominal berlaku per target yang diterima; kategori Reguler atau Pondok dapat ditetapkan admin untuk setiap target.
                            </p>
                        </div>
                        <div>
                            <label htmlFor="nominal-daftar-ulang-reguler" className="mb-2 block text-sm font-semibold text-slate-700">
                                Reguler (Rp)
                            </label>
                            <input
                                id="nominal-daftar-ulang-reguler"
                                type="number"
                                min="0"
                                step="1"
                                value={form.data.nominal_daftar_ulang_reguler}
                                onChange={(event) => form.setData('nominal_daftar_ulang_reguler', event.target.value)}
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <InputError message={form.errors.nominal_daftar_ulang_reguler} className="mt-2" />
                        </div>
                        <div>
                            <label htmlFor="nominal-daftar-ulang-pondok" className="mb-2 block text-sm font-semibold text-slate-700">
                                Pondok Pesantren Al Fiel Kesugihan (Rp)
                            </label>
                            <input
                                id="nominal-daftar-ulang-pondok"
                                type="number"
                                min="0"
                                step="1"
                                value={form.data.nominal_daftar_ulang_pondok}
                                onChange={(event) => form.setData('nominal_daftar_ulang_pondok', event.target.value)}
                                className="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <InputError message={form.errors.nominal_daftar_ulang_pondok} className="mt-2" />
                        </div>

                    </div>

                    <div className="mt-7 flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <p className="text-xs leading-5 text-slate-500">
                            Perubahan identitas akan langsung digunakan oleh halaman publik dan cetak rapor.
                        </p>
                        {form.wasSuccessful && (
                            <p className="text-sm font-semibold text-emerald-700" role="status" aria-live="polite">
                                Pengaturan berhasil disimpan.
                            </p>
                        )}
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {form.processing ? 'Menyimpan...' : 'Simpan Pengaturan'}
                        </button>
                    </div>
                    </section>
                </form>

                <form onSubmit={submitCoverLogo}>
                    <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                        <div className="mb-6">
                            <h2 className="text-lg font-bold text-slate-900">Logo cover rapor</h2>
                            <p className="mt-1 text-sm leading-6 text-slate-500">
                                Unggah logo Tut Wuri Handayani satu kali. Logo ini otomatis digunakan semua wali kelas saat mencetak cover.
                            </p>
                        </div>

                        <div className="flex flex-col gap-5 sm:flex-row sm:items-center">
                            {logoPreview ? (
                                <img
                                    src={logoPreview}
                                    alt="Pratinjau logo cover rapor"
                                    className="h-28 w-28 rounded-lg border border-slate-200 bg-white object-contain p-2"
                                />
                            ) : (
                                <div className="flex h-28 w-28 items-center justify-center rounded-lg border border-dashed border-slate-300 text-center text-xs text-slate-500">
                                    Belum ada logo
                                </div>
                            )}
                            <div className="min-w-0 flex-1">
                                <label htmlFor="logo-cover-rapor" className="mb-2 block text-sm font-semibold text-slate-700">
                                    Pilih gambar logo
                                </label>
                                <input
                                    key={logoInputKey}
                                    id="logo-cover-rapor"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    onChange={(event) => logoForm.setData('logo_cover_rapor', event.target.files?.[0] ?? null)}
                                    className="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                                />
                                <p className="mt-2 text-xs leading-5 text-slate-500">
                                    Format PNG, JPG, atau WEBP; maksimal 2 MB.
                                </p>
                                <InputError message={logoForm.errors.logo_cover_rapor} className="mt-2" />
                            </div>
                        </div>

                        <div className="mt-7 flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                            <div className="flex flex-col gap-2">
                                {logoForm.recentlySuccessful && (
                                    <p className="text-sm font-semibold text-emerald-700" role="status" aria-live="polite">
                                        Logo cover rapor berhasil disimpan dan akan digunakan semua wali kelas.
                                    </p>
                                )}
                                {logoForm.progress && (
                                    <div className="flex items-center gap-2 text-xs text-indigo-700" role="status" aria-live="polite">
                                        <progress
                                            className="h-2 w-24 accent-indigo-600"
                                            value={logoForm.progress.percentage}
                                            max="100"
                                        />
                                        <span>Mengunggah logo {logoForm.progress.percentage}%</span>
                                    </div>
                                )}
                            </div>
                            <button
                                type="submit"
                                disabled={logoForm.processing}
                                className="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {logoForm.processing ? 'Menyimpan logo...' : 'Simpan Logo Cover Rapor'}
                            </button>
                        </div>
                    </section>
                </form>
            </div>

        </DashboardLayout>
    );
}
