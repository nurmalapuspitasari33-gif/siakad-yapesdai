import InputError from '@/Components/InputError';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { useForm, usePage } from '@inertiajs/react';

export default function UpdateUsernameForm() {
    const { auth } = usePage().props;
    const { data, setData, patch, errors, processing, recentlySuccessful } = useForm({
        username: auth.user.username ?? '',
    });

    const submit = (event) => {
        event.preventDefault();
        patch(route('profile.username.update'), {
            preserveScroll: true,
        });
    };

    return (
        <section>
            <header>
                <h2 className="text-lg font-bold text-slate-900">Username Login</h2>
                <p className="mt-1 text-sm leading-6 text-slate-600">
                    Mengganti username akan mengubah username yang digunakan untuk login berikutnya.
                </p>
            </header>

            <form onSubmit={submit} className="mt-6 flex flex-col gap-5">
                <div>
                    <label htmlFor="account-username" className="mb-1.5 block text-sm font-medium text-slate-700">
                        Username
                    </label>
                    <TextInput
                        id="account-username"
                        value={data.username}
                        onChange={(event) => setData('username', event.target.value.toLowerCase())}
                        minLength={3}
                        maxLength={50}
                        autoComplete="username"
                        required
                        className="block w-full"
                    />
                    <InputError message={errors.username} className="mt-2" />
                    <p className="mt-1 text-xs text-slate-500">
                        Gunakan 3–50 karakter: huruf, angka, titik, atau garis bawah.
                    </p>
                </div>

                <div className="flex items-center gap-4">
                    <PrimaryButton disabled={processing}>
                        {processing ? 'Menyimpan...' : 'Simpan Username'}
                    </PrimaryButton>
                    {recentlySuccessful && (
                        <p className="text-sm font-medium text-emerald-700">Username berhasil diperbarui.</p>
                    )}
                </div>
            </form>
        </section>
    );
}
