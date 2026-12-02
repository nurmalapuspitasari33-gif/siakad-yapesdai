import DashboardLayout from '@/Layouts/DashboardLayout';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import { Head, Link } from '@inertiajs/react';
import { useEffect } from 'react';
import './print.css';

function formatAverage(value) {
    return value === null || value === undefined
        ? '-'
        : new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(value);
}

function CertificateFront({ certificate, background }) {
    const backgroundStyle = background
        ? { backgroundImage: `url("${background}")` }
        : undefined;

    return (
        <article className="certificate-sheet certificate-front" style={backgroundStyle}>
            <div className="certificate-watermark">SMK AL MU&apos;ALLIM<br />KESUGIHAN-CILACAP</div>
            <div className="certificate-content">
                <header className="certificate-header">
                    <div className="certificate-logos">
                        <img src="/logo.png" alt="Logo SMK Al Mu'allim" />
                        <img src="/yapesdai.png" alt="Logo YAPESDAI" />
                    </div>
                    <div className="certificate-school-heading">
                        <p>YAYASAN PENGEMBANGAN SUMBER DAYA INSANI (YAPESDAI)</p>
                        <p>SEKOLAH MENENGAH KEJURUAN</p>
                        <h1>SMK AL MU&apos;ALLIM KESUGIHAN</h1>
                        <p className="certificate-tagline">&quot;Berbasis Pesantren dan Digital&quot;</p>
                    </div>
                    <div className="certificate-vokasi-mark">
                        <strong>SMK BISA-HEBAT</strong>
                        <span>VOKASI KUAT,<br />MENGUATKAN INDONESIA</span>
                    </div>
                </header>

                <div className="certificate-front-title">
                    <h2>SERTIFIKAT PKL</h2>
                    <p>No. {certificate.nomor_sertifikat}</p>
                </div>

                <section className="certificate-recipient">
                    <p>diberikan kepada :</p>
                    <h3>{certificate.nama_siswa}</h3>
                    <p>Sekolah : SMK Al Mu&apos;allim Kesugihan</p>
                    <p>Konsentrasi Keahlian : {certificate.konsentrasi_keahlian}</p>
                    <p>Telah melaksanakan Praktik Kerja Lapangan (PKL) di {certificate.tempat_pkl}</p>
                    <p>terhitung mulai tanggal {certificate.tanggal_mulai} sampai {certificate.tanggal_selesai}</p>
                    <p>dengan hasil &quot;{certificate.predikat}&quot;</p>
                </section>

                <footer className="certificate-signatures">
                    <div>
                        <p>Kepala Sekolah</p>
                        <span className="certificate-signature-space" />
                        <strong>Mochammad Habibulloh, M.Pd.</strong>
                    </div>
                    <div>
                        <p>{certificate.tempat_terbit}, {certificate.tanggal_sertifikat}</p>
                        <p>Pimpinan</p>
                        <span className="certificate-signature-space" />
                        <strong>{certificate.nama_instruktur}</strong>
                    </div>
                </footer>
            </div>
        </article>
    );
}

function CertificateBack({ certificate, background }) {
    const backgroundStyle = background
        ? { backgroundImage: `url("${background}")` }
        : undefined;

    return (
        <article className="certificate-sheet certificate-back" style={backgroundStyle}>
            <div className="certificate-content">
                <h2 className="certificate-back-title">NILAI PRAKTIK KERJA LAPANGAN</h2>
                <div className="certificate-identity">
                    <p><strong>Nama</strong><span>:</span>{certificate.nama_siswa}</p>
                    <p><strong>Konsentrasi Keahlian</strong><span>:</span>{certificate.konsentrasi_keahlian}</p>
                    <p><strong>Tempat PKL</strong><span>:</span>{certificate.tempat_pkl}</p>
                </div>

                <table className="certificate-score-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Tujuan Pembelajaran</th>
                            <th>Skor</th>
                        </tr>
                    </thead>
                    <tbody>
                        {certificate.tujuan_pembelajaran.map((objective, index) => (
                            <tr key={`${certificate.id}-${index}`}>
                                <td>{index + 1}</td>
                                <td>{objective.tujuan}</td>
                                <td>{objective.skor ?? '-'}</td>
                            </tr>
                        ))}
                        <tr className="certificate-score-summary">
                            <td colSpan="2">Rata - Rata</td>
                            <td>{formatAverage(certificate.rata_rata)}</td>
                        </tr>
                        <tr className="certificate-score-summary">
                            <td colSpan="2">Kriteria</td>
                            <td>{certificate.predikat}</td>
                        </tr>
                    </tbody>
                </table>

                <footer className="certificate-back-footer">
                    <div className="certificate-seal">
                        <img src="/logo.png" alt="Stempel SMK Al Mu'allim" />
                        <span>SMK AL MU&apos;ALLIM<br />KESUGIHAN-CILACAP</span>
                    </div>
                    <table className="certificate-criteria-table">
                        <thead>
                            <tr><th colSpan="2">Kriteria Penilaian</th></tr>
                        </thead>
                        <tbody>
                            <tr><td>0–59</td><td>Kurang (K)</td></tr>
                            <tr><td>60–74</td><td>Cukup (C)</td></tr>
                            <tr><td>75–89</td><td>Baik (B)</td></tr>
                            <tr><td>90–100</td><td>Sangat Baik (SB)</td></tr>
                        </tbody>
                    </table>
                </footer>
            </div>
        </article>
    );
}

export default function SertifikatPklPrint({
    certificates = [],
    kelasId = '',
    kelasNama = '',
    latar = {},
}) {
    useEffect(() => {
        if (certificates.length === 0) {
            return undefined;
        }

        const timer = window.setTimeout(() => window.print(), 800);

        return () => window.clearTimeout(timer);
    }, [certificates.length]);

    return (
        <DashboardLayout
            title="Cetak Sertifikat PKL"
            subtitle={kelasNama}
            roleLabel="Kepala Konsentrasi Keahlian"
            navigation={roleNavigationItems('guru', 'sertifikat-pkl', { isKaprogPkl: true })}
        >
            <Head title="Cetak Sertifikat PKL" />
            <div className="certificate-print-control">
                <Link
                    href={route('guru.sertifikat-pkl.index', { kelas_id: kelasId })}
                    className="certificate-back-link"
                >
                    Kembali ke daftar
                </Link>
                {certificates.length > 0 && (
                    <button type="button" onClick={() => window.print()} className="certificate-print-button">
                        Cetak / Simpan PDF
                    </button>
                )}
            </div>

            <main className="certificate-print-area">
                {certificates.length === 0 ? (
                    <div className="certificate-empty-state">
                        Tidak ada data PKL lengkap yang siap dicetak pada kelas ini.
                    </div>
                ) : certificates.map((certificate) => (
                    <div key={certificate.id} className="certificate-pair">
                        <CertificateFront certificate={certificate} background={latar.depan} />
                        <CertificateBack certificate={certificate} background={latar.belakang} />
                    </div>
                ))}
            </main>
        </DashboardLayout>
    );
}
