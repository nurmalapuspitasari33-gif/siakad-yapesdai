import Modal from '@/Components/Modal';
import { Link, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

function PasswordVisibilityIcon({ visible }) {
    return visible ? (
        <svg
            aria-hidden="true"
            className="h-5 w-5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            strokeWidth="1.8"
        >
            <path
                strokeLinecap="round"
                strokeLinejoin="round"
                d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.2A10.7 10.7 0 0112 5c5.2 0 8.8 4.7 9.5 7-.3 1-1 2-1.8 2.8M6.2 6.2C3.9 7.7 2.7 10 2.5 12c.5 1.8 2.5 4.8 6.6 6.4a10.7 10.7 0 005.1.4"
            />
        </svg>
    ) : (
        <svg
            aria-hidden="true"
            className="h-5 w-5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            strokeWidth="1.8"
        >
            <path
                strokeLinecap="round"
                strokeLinejoin="round"
                d="M2.5 12s3.2-7 9.5-7 9.5 7 9.5 7-3.2 7-9.5 7-9.5-7-9.5-7z"
            />
            <circle cx="12" cy="12" r="3" />
        </svg>
    );
}

function PasswordField({
    id,
    label,
    value,
    error,
    visible,
    onChange,
    onToggleVisibility,
}) {
    return (
        <div className="grid gap-2">
            <label
                htmlFor={id}
                className="text-sm font-semibold text-slate-700"
            >
                {label}
            </label>
            <div className="relative">
                <input
                    id={id}
                    type={visible ? 'text' : 'password'}
                    value={value}
                    onChange={onChange}
                    autoComplete="new-password"
                    required
                    minLength={8}
                    aria-invalid={Boolean(error)}
                    aria-describedby={error ? `${id}-error` : undefined}
                    className={`w-full rounded-xl border bg-white px-4 py-3 pr-12 text-sm text-slate-900 shadow-sm outline-none transition focus:ring-4 ${
                        error
                            ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-100'
                            : 'border-slate-200 focus:border-indigo-500 focus:ring-indigo-100'
                    }`}
                />
                <button
                    type="button"
                    onClick={onToggleVisibility}
                    aria-label={visible ? 'Sembunyikan password' : 'Tampilkan password'}
                    className="absolute inset-y-0 right-0 inline-flex items-center justify-center px-3 text-slate-500 transition hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                >
                    <PasswordVisibilityIcon visible={visible} />
                </button>
            </div>
            {error && (
                <p id={`${id}-error`} role="alert" className="text-sm text-rose-700">
                    {error}
                </p>
            )}
        </div>
    );
}

export default function RequiredPasswordChangeModal() {
    const { auth = {}, flash = {} } = usePage().props;
    const mustChangePassword = auth.user?.must_change_password === true;
    const [passwordVisible, setPasswordVisible] = useState(false);
    const [confirmationVisible, setConfirmationVisible] = useState(false);
    const [successToast, setSuccessToast] = useState(false);
    const {
        data,
        setData,
        put,
        processing,
        errors,
        clearErrors,
        reset,
    } = useForm({
        password: '',
        password_confirmation: '',
    });

    const confirmationMismatch = data.password_confirmation.length > 0
        && data.password !== data.password_confirmation;
    const passwordTooShort = data.password.length > 0 && data.password.length < 8;

    useEffect(() => {
        if (!flash.passwordChanged) {
            return undefined;
        }

        setSuccessToast(true);
        const timeout = window.setTimeout(() => setSuccessToast(false), 4500);

        return () => window.clearTimeout(timeout);
    }, [flash.passwordChanged]);

    const updatePassword = (event) => {
        event.preventDefault();

        if (confirmationMismatch || passwordTooShort) {
            return;
        }

        put(route('password.update'), {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    return (
        <>
            <Modal
                show={mustChangePassword}
                closeable={false}
                maxWidth="md"
                labelledBy="required-password-change-title"
                backdropClassName="bg-slate-900/60 backdrop-blur-sm"
                panelClassName="rounded-3xl"
            >
                <div className="grid gap-6 p-6 sm:p-8">
                    <header className="grid gap-3">
                        <div className="flex items-start justify-between gap-4">
                            <div className="grid gap-3">
                                <span className="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-700">
                                    <svg
                                        aria-hidden="true"
                                        className="h-6 w-6"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        strokeWidth="1.8"
                                    >
                                        <path
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            d="M7 10V7a5 5 0 0110 0v3m-11 0h12a2 2 0 012 2v7a2 2 0 01-2 2H6a2 2 0 01-2-2v-7a2 2 0 012-2zm5 4v3"
                                        />
                                    </svg>
                                </span>
                                <div className="grid gap-1">
                                    <h2
                                        id="required-password-change-title"
                                        className="text-xl font-bold tracking-tight text-slate-900"
                                    >
                                        Amankan Akun Anda
                                    </h2>
                                    <p className="text-sm leading-6 text-slate-600">
                                        Akun Anda masih menggunakan password sementara dari admin. Buat password baru untuk melanjutkan.
                                    </p>
                                </div>
                            </div>
                            <Link
                                href={route('logout')}
                                method="post"
                                as="button"
                                className="shrink-0 rounded-lg px-2 py-1 text-xs font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-slate-800"
                            >
                                Keluar
                            </Link>
                        </div>
                    </header>

                    <form onSubmit={updatePassword} className="grid gap-5">
                        <PasswordField
                            id="required-password"
                            label="Password Baru"
                            value={data.password}
                            error={
                                errors.password
                                ?? (passwordTooShort
                                    ? 'Password baru minimal 8 karakter.'
                                    : undefined)
                            }
                            visible={passwordVisible}
                            onChange={(event) => {
                                clearErrors('password', 'password_confirmation');
                                setData('password', event.target.value);
                            }}
                            onToggleVisibility={() => setPasswordVisible((visible) => !visible)}
                        />
                        <PasswordField
                            id="required-password-confirmation"
                            label="Konfirmasi Password Baru"
                            value={data.password_confirmation}
                            error={
                                errors.password_confirmation
                                ?? (confirmationMismatch
                                    ? 'Konfirmasi password belum cocok.'
                                    : undefined)
                            }
                            visible={confirmationVisible}
                            onChange={(event) => {
                                clearErrors('password', 'password_confirmation');
                                setData('password_confirmation', event.target.value);
                            }}
                            onToggleVisibility={() => setConfirmationVisible((visible) => !visible)}
                        />
                        <button
                            type="submit"
                            disabled={processing || passwordTooShort || confirmationMismatch}
                            className="inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-indigo-200 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {processing ? 'Menyimpan...' : 'Simpan Password Baru'}
                        </button>
                    </form>
                </div>
            </Modal>

            {successToast && (
                <div
                    role="status"
                    className="fixed bottom-5 right-5 z-[60] flex max-w-sm items-center gap-3 rounded-2xl border border-emerald-200 bg-white px-4 py-3 text-sm font-semibold text-emerald-800 shadow-xl"
                >
                    <span className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100">
                        <svg
                            aria-hidden="true"
                            className="h-4 w-4"
                            fill="none"
                            viewBox="0 0 20 20"
                            stroke="currentColor"
                            strokeWidth="2"
                        >
                            <path strokeLinecap="round" strokeLinejoin="round" d="m5 10 3 3 7-7" />
                        </svg>
                    </span>
                    Password berhasil diperbarui. Selamat datang di dasbor.
                </div>
            )}
        </>
    );
}
