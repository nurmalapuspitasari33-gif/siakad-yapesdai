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
        <div
            className="certificate-front-content"
            style={{
                position: 'relative',
                width: '297mm',
                height: '210mm',
                paddingTop: '43mm',
                boxSizing: 'border-box',
                fontFamily: "'Poppins', sans-serif",
                color: '#000000',
            }}
        >
            <header className="certificate-front-heading" style={{ textAlign: 'center' }}>
                <h1
                    style={{
                        marginBottom: '2mm',
                        color: '#000000',
                        fontSize: '43pt',
                        fontWeight: 800,
                        lineHeight: 1.05,
                    }}
                >
                    SERTIFIKAT PKL
                </h1>
                <p
                    style={{
                        marginBottom: '9mm',
                        color: '#000000',
                        fontSize: '12pt',
                        fontWeight: 700,
                    }}
                >
                    No. {formatCertificateNumber(certificate.nomor_sertifikat)}
                </p>
            </header>

            <section className="certificate-recipient" style={{ marginTop: 0 }}>
                <p
                    style={{
                        marginBottom: '3mm',
                        color: '#000000',
                        fontSize: '12pt',
                        fontStyle: 'italic',
                        fontWeight: 500,
                    }}
                >
                    diberikan kepada :
                </p>
                <h2
                    style={{
                        width: '135mm',
                        margin: '0 auto',
                        borderBottom: '2px solid #000000',
                        paddingBottom: '2mm',
                        color: '#000000',
                        fontSize: '24pt',
                        fontWeight: 800,
                    }}
                >
                    {certificate.nama_siswa}
                </h2>
                <div
                    style={{
                        marginTop: '6mm',
                        marginBottom: '7mm',
                        color: '#000000',
                        fontSize: '12pt',
                        lineHeight: 1.6,
                    }}
                >
                    <p>Sekolah : SMK Al Mu&apos;allim Kesugihan</p>
                    <p>Konsentrasi Keahlian : {certificate.konsentrasi_keahlian}</p>
                </div>
                <div
                    style={{
                        color: '#000000',
                        fontSize: '12pt',
                        lineHeight: 1.65,
                    }}
                >
                    <p>
                        Telah melaksanakan Praktik Kerja Lapangan (PKL) di{' '}
                        <strong>{certificate.tempat_pkl}</strong>
                    </p>
                    <p>terhitung mulai tanggal {certificate.tanggal_mulai} sampai {certificate.tanggal_selesai}</p>
                    <p>dengan hasil <strong><em>&quot;{certificate.predikat}&quot;</em></strong></p>
                </div>
            </section>

            <footer
                style={{
                    position: 'absolute',
                    bottom: '20mm',
                    left: '44mm',
                    right: '40mm',
                    display: 'flex',
                    justifyContent: 'space-between',
                    alignItems: 'flex-start',
                    fontSize: '12pt',
                    lineHeight: 1.45,
                    color: '#000000',
                }}
            >
                <div style={{ width: '72mm', textAlign: 'left' }}>
                    <div>Kepala Sekolah</div>
                    <div style={{ height: '21mm' }} />
                    <div
                        style={{
                            fontWeight: 700,
                            borderBottom: '1.5px solid #000000',
                            paddingBottom: '2px',
                            display: 'inline-block',
                            minWidth: '64mm',
                        }}
                    >
                        Mochammad Habibulloh, M.Pd.
                    </div>
                </div>
                <div style={{ width: '72mm', textAlign: 'left' }}>
                    <div>Cilacap, {certificate.tanggal_sertifikat}</div>
                    <div>Pimpinan</div>
                    <div style={{ height: '16mm' }} />
                    <div
                        style={{
                            fontWeight: 700,
                            borderBottom: '1.5px solid #000000',
                            paddingBottom: '2px',
                            display: 'inline-block',
                            minWidth: '64mm',
                        }}
                    >
                        {certificate.nama_instruktur}
                    </div>
                </div>
            </footer>
        </div>
    );
}

function BackCertificate({ certificate }) {
    return (
        <div
            className="certificate-back-content"
            style={{
                padding: '14mm 16mm 18mm 16mm',
                fontFamily: "'Poppins', sans-serif",
                fontSize: '12pt',
                color: '#000000',
            }}
        >
            <h1
                style={{
                    marginBottom: '10mm',
                    color: '#000000',
                    fontSize: '12pt',
                    fontWeight: 700,
                    textAlign: 'center',
                }}
            >
                NILAI PRAKTIK KERJA LAPANGAN
            </h1>

            <div
                className="certificate-identity"
                style={{
                    margin: '6mm 0 12mm 12mm',
                    fontSize: '12pt',
                    lineHeight: 1.65,
                }}
            >
                <p><strong>Nama</strong><span>:</span><span>{certificate.nama_siswa}</span></p>
                <p><strong>Konsentrasi Keahlian</strong><span>:</span><span>{certificate.konsentrasi_keahlian}</span></p>
                <p><strong>Tempat PKL</strong><span>:</span><span>{certificate.tempat_pkl}</span></p>
            </div>

            <div style={{ width: '230mm', margin: '0 auto' }}>
                <table
                    className="certificate-score-table"
                    style={{
                        width: '100%',
                        margin: 0,
                        borderCollapse: 'collapse',
                        backgroundColor: 'transparent',
                        fontSize: '12pt',
                        lineHeight: 1.35,
                        color: '#000000',
                    }}
                >
                    <thead>
                        <tr>
                            <th style={{ border: '1px solid #000000', padding: '6px 10px', lineHeight: 1.35, textAlign: 'center' }}>
                                No.
                            </th>
                            <th style={{ border: '1px solid #000000', padding: '6px 10px', lineHeight: 1.35, textAlign: 'center' }}>
                                Tujuan Pembelajaran
                            </th>
                            <th style={{ border: '1px solid #000000', padding: '6px 10px', lineHeight: 1.35, textAlign: 'center' }}>
                                Skor
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {(certificate.tujuan_pembelajaran ?? []).map((objective, index) => (
                            <tr key={`${certificate.id}-${index}`}>
                                <td style={{ border: '1px solid #000000', padding: '6px 10px', lineHeight: 1.35, textAlign: 'center' }}>
                                    {index + 1}.
                                </td>
                                <td style={{ border: '1px solid #000000', padding: '6px 10px', lineHeight: 1.35 }}>
                                    {objective.tujuan}
                                </td>
                                <td
                                    style={{
                                        border: '1px solid #000000',
                                        padding: '6px 10px',
                                        lineHeight: 1.35,
                                        fontWeight: 700,
                                        textAlign: 'center',
                                    }}
                                >
                                    {objective.skor ?? '-'}
                                </td>
                            </tr>
                        ))}
                        <tr>
                            <td
                                colSpan="2"
                                style={{
                                    border: '1px solid #000000',
                                    padding: '6px 10px',
                                    lineHeight: 1.35,
                                    color: '#000000',
                                    fontWeight: 700,
                                    textAlign: 'right',
                                }}
                            >
                                Rata - Rata
                            </td>
                            <td
                                style={{
                                    border: '1px solid #000000',
                                    padding: '6px 10px',
                                    lineHeight: 1.35,
                                    fontWeight: 700,
                                    textAlign: 'center',
                                }}
                            >
                                {formatAverage(certificate.rata_rata)}
                            </td>
                        </tr>
                        <tr>
                            <td
                                colSpan="2"
                                style={{
                                    border: '1px solid #000000',
                                    padding: '6px 10px',
                                    lineHeight: 1.35,
                                    color: '#000000',
                                    fontWeight: 700,
                                    textAlign: 'right',
                                }}
                            >
                                Kriteria
                            </td>
                            <td
                                style={{
                                    border: '1px solid #000000',
                                    padding: '6px 10px',
                                    lineHeight: 1.35,
                                    fontWeight: 700,
                                    textAlign: 'center',
                                }}
                            >
                                {certificate.predikat}
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div style={{ display: 'flex', justifyContent: 'flex-end', marginTop: '14mm' }}>
                    <table
                        className="certificate-criteria-table"
                        style={{
                            width: '88mm',
                            margin: 0,
                            borderCollapse: 'collapse',
                            backgroundColor: 'transparent',
                            fontSize: '11pt',
                            color: '#000000',
                        }}
                    >
                        <thead>
                            <tr>
                                <th
                                    colSpan="2"
                                    style={{
                                        border: '1px solid #000000',
                                        padding: '4px 8px',
                                        textAlign: 'center',
                                        fontWeight: 700,
                                    }}
                                >
                                    Kriteria Penilaian
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {CRITERIA.map(([range, description]) => (
                                <tr key={range}>
                                    <td
                                        style={{
                                            width: '32mm',
                                            border: '1px solid #000000',
                                            padding: '4px 8px',
                                            textAlign: 'center',
                                        }}
                                    >
                                        {range}
                                    </td>
                                    <td
                                        style={{
                                            border: '1px solid #000000',
                                            padding: '4px 8px',
                                            textAlign: 'left',
                                        }}
                                    >
                                        {description}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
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
