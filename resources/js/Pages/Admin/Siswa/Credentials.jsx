import { Head } from '@inertiajs/react';

export default function StudentCredentials({ credentials = [], issues = [] }) {
    return (
        <main className="print-document mx-auto min-h-screen max-w-5xl bg-white px-5 py-8 text-slate-900 print:max-w-none print:p-0">
            <Head title="Cetak Kredensial Siswa" />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-3 print:hidden">
                <div>
                    <h1 className="text-xl font-bold">Kredensial Siswa</h1>
                    <p className="mt-1 text-sm text-slate-600">
                        Kata sandi sementara hanya ditampilkan pada halaman ini dan wajib diganti saat login.
                    </p>
                </div>
                <div className="flex gap-2">
                    <button
                        type="button"
                        onClick={() => window.print()}
                        className="rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800"
                    >
                        Cetak
                    </button>
                    <button
                        type="button"
                        onClick={() => window.history.back()}
                        className="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Kembali
                    </button>
                </div>
            </div>

            {issues.length > 0 && (
                <aside
                    role="alert"
                    className="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm leading-6 text-amber-950 print:hidden"
                >
                    <h2 className="font-bold">Sebagian siswa tidak berhasil diproses</h2>
                    <ul className="mt-2 list-inside list-disc">
                        {issues.slice(0, 20).map((issue, index) => (
                            <li key={`${index}-${issue}`}>{issue}</li>
                        ))}
                    </ul>
                    {issues.length > 20 && (
                        <p className="mt-2">
                            {issues.length - 20} masalah lainnya tidak ditampilkan.
                        </p>
                    )}
                </aside>
            )}

            <section className="grid grid-cols-1 gap-4 sm:grid-cols-2 print:grid-cols-2 print:gap-3">
                {credentials.map((credential) => (
                    <article
                        key={`${credential.username}-${credential.nisn ?? credential.nis ?? credential.nama_lengkap}`}
                        className="break-inside-avoid rounded-xl border-2 border-slate-800 p-5 print:p-4"
                    >
                        <header className="border-b border-slate-300 pb-3 text-center">
                            <p className="text-xs font-bold uppercase tracking-widest text-slate-600">
                                Kartu Akses Siswa
                            </p>
                            <h2 className="mt-1 text-lg font-extrabold">{credential.nama_lengkap}</h2>
                            <p className="mt-1 text-sm text-slate-600">Kelas: {credential.kelas}</p>
                        </header>

                        <dl className="mt-4 grid grid-cols-[auto_1fr] gap-x-3 gap-y-2 text-sm">
                            <dt className="font-semibold text-slate-600">NISN / NIS</dt>
                            <dd className="font-mono">{credential.nisn || credential.nis || '—'}</dd>
                            <dt className="font-semibold text-slate-600">Username</dt>
                            <dd className="break-all font-mono font-bold">{credential.username}</dd>
                            <dt className="font-semibold text-slate-600">Password sementara</dt>
                            <dd className="break-all font-mono font-bold">{credential.password}</dd>
                        </dl>

                        <p className="mt-4 border-t border-slate-300 pt-3 text-xs leading-5 text-slate-600">
                            Simpan kredensial ini dengan aman. Password wajib diganti setelah login pertama.
                        </p>
                    </article>
                ))}
            </section>
        </main>
    );
}
