import { AdminResourceModal } from '@/Components/AdminResourceModal';

export default function TemporaryCredentialsModal({ credentials = [], onClose }) {
    const closeModal = (event) => {
        event.preventDefault();
        onClose();
    };

    return (
        <AdminResourceModal
            show={credentials.length > 0}
            title="Kredensial sementara akun baru"
            description="Simpan atau sampaikan kredensial berikut dengan aman. Password hanya ditampilkan satu kali."
            processing={false}
            submitLabel="Selesai"
            onClose={onClose}
            onSubmit={closeModal}
            maxWidth="2xl"
        >
            <div className="flex flex-col gap-3">
                {credentials.map((credential, index) => (
                    <div
                        key={`${credential.username}-${index}`}
                        className="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950"
                    >
                        <p className="font-semibold">{credential.name}</p>
                        <dl className="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <div>
                                <dt className="text-xs text-amber-800">Username</dt>
                                <dd className="font-mono font-semibold">{credential.username}</dd>
                            </div>
                            <div>
                                <dt className="text-xs text-amber-800">Password sementara</dt>
                                <dd>
                                    <code className="select-all font-mono font-bold tracking-wider">
                                        {credential.password}
                                    </code>
                                </dd>
                            </div>
                        </dl>
                        <p className="mt-3 text-xs">Akun wajib mengganti password saat login pertama.</p>
                    </div>
                ))}
            </div>
        </AdminResourceModal>
    );
}
