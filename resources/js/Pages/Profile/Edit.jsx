import roleNavigationItems from '@/Components/RoleNavigationItems';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, usePage } from '@inertiajs/react';
import DeleteUserForm from './Partials/DeleteUserForm';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';
import UpdateUsernameForm from './Partials/UpdateUsernameForm';

export default function Edit({
    mustVerifyEmail,
    status,
    mustChangePassword = false,
    isWaliKelas = false,
    waliKelasName = '',
    isCandidate = false,
}) {
    const { auth = {} } = usePage().props;
    const user = auth?.user ?? {};
    const roleLabels = {
        admin: 'Administrator',
        guru: 'Guru',
        siswa: 'Siswa',
    };

    return (
        <DashboardLayout
            title="Pengaturan Akun"
            subtitle="Perbarui informasi profil, kata sandi, dan keamanan akun Anda."
            roleLabel={roleLabels[user.role] ?? 'Pengguna'}
            navigation={roleNavigationItems(user.role, null, {
                isWaliKelas,
                waliKelasName,
                isCandidate,
            })}
        >
            <Head title="Pengaturan Akun" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6">
                {mustChangePassword && (
                    <div
                        role="alert"
                        className="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm leading-6 text-amber-900"
                    >
                        Kata sandi sementara wajib diganti sebelum Anda dapat menggunakan fitur lain.
                    </div>
                )}

                <section className="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] sm:p-7">
                    <UpdateProfileInformationForm
                        mustVerifyEmail={mustVerifyEmail}
                        status={status}
                    />
                </section>

                {user.role === 'siswa' && (
                    <section className="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] sm:p-7">
                        <UpdateUsernameForm />
                    </section>
                )}

                <section className="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] sm:p-7">
                    <UpdatePasswordForm />
                </section>

                {user.role !== 'admin' && (
                    <section className="rounded-2xl border border-rose-200/80 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] sm:p-7">
                        <DeleteUserForm className="max-w-xl" />
                    </section>
                )}
            </div>
        </DashboardLayout>
    );
}
