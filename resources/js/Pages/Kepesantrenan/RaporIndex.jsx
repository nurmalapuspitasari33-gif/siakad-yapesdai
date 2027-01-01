import roleNavigationItems from '@/Components/RoleNavigationItems';
import AdminNavigationItems from '@/Components/AdminNavigationItems';
import ReportStudentList from '@/Components/ReportStudentList';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';

export default function RaporIndex({ kelasOptions = [], selectedKelasId = '', kelas, siswas = [], tahunAjaran, isAdmin }) {
    const indexRoute = isAdmin ? 'admin.rapor-pesantren.index' : 'walikelas.rapor-pesantren.index';
    const classPrintRoute = isAdmin ? 'admin.rapor-pesantren.kelas.cetak' : 'walikelas.rapor-pesantren.kelas.cetak';
    const studentPrintRoute = isAdmin ? 'admin.rapor-pesantren.siswa.cetak' : 'walikelas.rapor-pesantren.siswa.cetak';
    const navigation = isAdmin
        ? AdminNavigationItems('rapor-pesantren')
        : roleNavigationItems('guru', 'rapor-pesantren', { isWaliKelas: true });
    const changeClass = (event) => {
        router.get(route(indexRoute), { kelas_id: event.target.value }, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    return (
        <DashboardLayout
            title="Rapor Kepesantrenan"
            subtitle="Daftar siswa dan cetak rapor kepesantrenan per siswa atau satu kelas."
            roleLabel={isAdmin ? 'Administrator' : 'Wali Kelas'}
            navigation={navigation}
        >
            <Head title="Rapor Kepesantrenan" />

            <ReportStudentList
                key={selectedKelasId}
                students={siswas}
                classOptions={kelasOptions}
                selectedClassId={selectedKelasId}
                onClassChange={changeClass}
                classLabel="Pilih kelas"
                summary={`${kelas?.nama_kelas ?? 'Pilih kelas'} · ${
                    tahunAjaran
                        ? `${tahunAjaran.nama_tahun} · Semester ${tahunAjaran.semester}`
                        : 'Tahun ajaran aktif belum ditetapkan.'
                }`}
                classPrintLabel="Cetak Satu Kelas"
                classPrintHref={kelas ? route(classPrintRoute, kelas.id) : null}
                getStudentPrintHref={(student) => kelas
                    ? route(studentPrintRoute, { kelas: kelas.id, siswa: student.id })
                    : null}
            />
        </DashboardLayout>
    );
}
