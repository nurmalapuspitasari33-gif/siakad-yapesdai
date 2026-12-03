const CRITERIA = [
    ['0 - 59', 'Kurang (K)'],
    ['60 - 74', 'Cukup (C)'],
    ['75 - 89', 'Baik (B)'],
    ['90 - 100', 'Sangat Baik (SB)'],
];

function formatAverage(value) {
    return value === null || value === undefined
        ? '-'
        : new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(value);
}

function formatCertificateNumber(value) {
    const [number, category, school, city, grade, year] = (value ?? '').split('/');

    return `${number} / ${category} / ${school} / ${city} /${grade} /${year}`;
}

function Background({ src }) {
    if (!src) {
        return null;
    }

    return (
        <img
            src={src}
            alt=""
            aria-hidden="true"
            draggable="false"
            className="certificate-background"
        />
    );
}

function FrontCertificate({ certificate }) {
    return (
        <div className="certificate-front-content">
            <header className="certificate-front-heading">
                <h1>SERTIFIKAT PKL</h1>
                <p>No. {formatCertificateNumber(certificate.nomor_sertifikat)}</p>
            </header>

            <section className="certificate-recipient">
                <p className="certificate-given-label">diberikan kepada :</p>
                <h2>{certificate.nama_siswa}</h2>
                <div className="certificate-front-details">
                    <p>Sekolah : SMK Al Mu&apos;allim Kesugihan</p>
                    <p>Konsentrasi Keahlian : {certificate.konsentrasi_keahlian}</p>
                    <p>
                        Telah melaksanakan Praktik Kerja Lapangan (PKL) di{' '}
                        <strong>{certificate.tempat_pkl}</strong>
                    </p>
                    <p>terhitung mulai tanggal {certificate.tanggal_mulai} sampai {certificate.tanggal_selesai}</p>
                    <p>dengan hasil <strong><em>&quot;{certificate.predikat}&quot;</em></strong></p>
                </div>
            </section>

            <footer className="certificate-signatures">
                <div className="certificate-principal-signature">
                    <p>Kepala Sekolah</p>
                    <span className="certificate-signature-space" />
                    <p className="certificate-signature-name">Mochammad Habibulloh, M.Pd.</p>
                </div>
                <div className="certificate-instructor-signature">
                    <p>{certificate.tempat_terbit}, {certificate.tanggal_sertifikat}</p>
                    <p>Pimpinan</p>
                    <span className="certificate-signature-space" />
                    <p className="certificate-signature-name">{certificate.nama_instruktur}</p>
                </div>
            </footer>
        </div>
    );
}

function BackCertificate({ certificate }) {
    return (
        <div className="certificate-back-content">
            <h1>NILAI PRAKTIK KERJA LAPANGAN</h1>

            <div className="certificate-identity">
                <p><strong>Nama</strong><span>:</span><span>{certificate.nama_siswa}</span></p>
                <p><strong>Konsentrasi Keahlian</strong><span>:</span><span>{certificate.konsentrasi_keahlian}</span></p>
                <p><strong>Tempat PKL</strong><span>:</span><span>{certificate.tempat_pkl}</span></p>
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
                    {(certificate.tujuan_pembelajaran ?? []).map((objective, index) => (
                        <tr key={`${certificate.id}-${index}`}>
                            <td className="certificate-score-number">{index + 1}.</td>
                            <td>{objective.tujuan}</td>
                            <td className="certificate-score-value">{objective.skor ?? '-'}</td>
                        </tr>
                    ))}
                    <tr className="certificate-score-summary">
                        <td colSpan="2" className="certificate-summary-label">Rata - Rata</td>
                        <td className="certificate-score-value">{formatAverage(certificate.rata_rata)}</td>
                    </tr>
                    <tr className="certificate-score-summary">
                        <td colSpan="2" className="certificate-summary-label">Kriteria</td>
                        <td className="certificate-score-value">{certificate.predikat}</td>
                    </tr>
                </tbody>
            </table>

            <table className="certificate-criteria-table">
                <thead>
                    <tr><th colSpan="2">Kriteria Penilaian</th></tr>
                </thead>
                <tbody>
                    {CRITERIA.map(([range, description]) => (
                        <tr key={range}><td>{range}</td><td>{description}</td></tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

export default function CertificateSheet({ side, certificate, background }) {
    return (
        <div className="certificate-canvas">
            <article className={`certificate-sheet certificate-${side}`}>
                <Background src={background} />
                {side === 'depan'
                    ? <FrontCertificate certificate={certificate} />
                    : <BackCertificate certificate={certificate} />}
            </article>
        </div>
    );
}
