import AdminNavigationItems from '@/Components/AdminNavigationItems';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, Link } from '@inertiajs/react';

export default function KepesantrenanIndex() {
    return (
        <DashboardLayout
            title="Rapor Kepesantrenan"
            subtitle="Pengaturan kepesantrenan sekarang dikelola terintegrasi pada Pembagian Tugas Guru."
            roleLabel="Administrator"
            navigation={AdminNavigationItems('kepesantrenan')}
        >
            <Head title="Rapor Kepesantrenan" />

            <section className="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm">
                <h2 className="text-lg font-bold text-slate-900">Pengaturan Dipindahkan</h2>
                <p className="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                    Mata pelajaran kepesantrenan, mapel per tingkat, dan penugasan guru pengampu
                    dikelola di menu Pembagian Tugas Guru. Jadwal otomatis membaca penugasan tersebut
                    secara langsung.
                </p>
                <Link
                    href={route('admin.tugas-mengajar.index')}
                    className="mt-5 inline-flex rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white"
                >
                    Buka Pembagian Tugas Guru
                </Link>
            </section>
        </DashboardLayout>
    );
}
