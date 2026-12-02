import { Head, Link } from '@inertiajs/react';
import { useEffect } from 'react';

const learningObjectives = [
    'Menerapkan soft skill yang dibutuhkan dalam dunia kerja',
    'Menerapkan norma, POS dan K3LH yang ada pada dunia kerja',
    'Menerapkan kompetensi teknis yang sudah dipelajari di sekolah dan/atau baru dipelajari pada dunia kerja',
    'Memahami alur bisnis dunia kerja tempat PKL',
];

const baseTextStyle = {
    color: '#000',
    fontFamily: '"Times New Roman", Times, serif',
    fontSize: '11pt',
    lineHeight: 1.2,
};

const styles = {
    area: {
        ...baseTextStyle,
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        gap: '18px',
        padding: '16px',
    },
    sheet: {
        ...baseTextStyle,
        boxSizing: 'border-box',
        width: '100%',
        backgroundColor: '#fff',
        pageBreakInside: 'avoid',
        breakInside: 'avoid',
        pageBreakAfter: 'always',
        breakAfter: 'page',
    },
    heading: {
        marginBottom: '8px',
        textAlign: 'center',
    },
    school: {
        margin: 0,
        fontSize: '12.5pt',
        fontWeight: 700,
    },
    tagline: {
        margin: 0,
        fontWeight: 700,
        fontStyle: 'italic',
    },
    term: {
        margin: 0,
        fontWeight: 700,
    },
    identityTable: {
        width: '100%',
        borderCollapse: 'collapse',
        marginBottom: '6px',
        tableLayout: 'fixed',
    },
    identityColumn: {
        padding: 0,
        verticalAlign: 'top',
    },
    identityRows: {
        width: '100%',
        borderCollapse: 'collapse',
        tableLayout: 'fixed',
    },
    identityLabel: {
        padding: 0,
        fontWeight: 400,
        verticalAlign: 'top',
        whiteSpace: 'nowrap',
    },
    identityColon: {
        width: '10px',
        padding: 0,
        textAlign: 'center',
        verticalAlign: 'top',
    },
    identityValue: {
        padding: 0,
        verticalAlign: 'top',
        overflowWrap: 'anywhere',
    },
    dateValue: {
        padding: 0,
        verticalAlign: 'top',
    },
    mainTable: {
        width: '100%',
        borderCollapse: 'collapse',
        border: '1px solid #000',
        tableLayout: 'fixed',
    },
    mainHeader: {
        border: '1px solid #000',
        padding: '4px',
        fontWeight: 700,
        textAlign: 'center',
        verticalAlign: 'middle',
    },
    mainCell: {
        border: '1px solid #000',
        padding: '4px 6px',
        verticalAlign: 'top',
        overflowWrap: 'anywhere',
    },
    objective: {
        display: 'flex',
        alignItems: 'flex-start',
    },
    objectiveNumber: {
        flex: '0 0 18px',
        width: '18px',
        textAlign: 'left',
    },
    score: {
        textAlign: 'center',
    },
    description: {
        textAlign: 'left',
    },
    noteCell: {
        border: '1px solid #000',
        padding: '5px 6px',
        textAlign: 'left',
    },
    lowerRow: {
        display: 'flex',
        justifyContent: 'space-between',
        alignItems: 'flex-start',
        marginTop: '8px',
        gap: '4%',
    },
    absenceTable: {
        width: '34%',
        borderCollapse: 'collapse',
        border: '1px solid #000',
        tableLayout: 'fixed',
    },
    boxTable: {
        width: '62%',
        borderCollapse: 'collapse',
        border: '1px solid #000',
        tableLayout: 'fixed',
    },
    sectionHeader: {
        borderBottom: '1px solid #000',
        padding: '2px 4px',
        fontWeight: 700,
        textAlign: 'center',
    },
    absenceCell: {
        borderBottom: '1px solid #000',
        padding: '1px 5px',
        verticalAlign: 'middle',
    },
    absenceLabel: {
        width: '55%',
        whiteSpace: 'nowrap',
    },
    absenceColon: {
        width: '5%',
        textAlign: 'center',
    },
    absenceCount: {
        width: '16%',
        textAlign: 'center',
    },
    absenceUnit: {
        width: '24%',
        whiteSpace: 'nowrap',
    },
    homeroomContent: {
        height: '58px',
        padding: '2px 5px',
        verticalAlign: 'top',
        overflowWrap: 'anywhere',
    },
    parentResponse: {
        width: '100%',
        borderCollapse: 'collapse',
        border: '1px solid #000',
        marginTop: '8px',
        tableLayout: 'fixed',
    },
    parentContent: {
        height: '40px',
        padding: '2px 5px',
    },
    signatures: {
        marginTop: '12px',
        fontSize: '11pt',
    },
    signatureRow: {
        display: 'flex',
        justifyContent: 'space-between',
        alignItems: 'flex-start',
    },
    parentSignature: {
        width: '210px',
        paddingLeft: '20px',
    },
    teacherSignature: {
        width: '220px',
    },
    principalRow: {
        display: 'flex',
        justifyContent: 'center',
        marginTop: '-10px',
    },
    principalSignature: {
        width: '220px',
    },
    signatureLine: {
        height: '46px',
    },
    signatureText: {
        margin: 0,
    },
    printControl: {
        position: 'fixed',
        top: '16px',
        right: '16px',
        zIndex: 1,
        display: 'flex',
        alignItems: 'center',
        gap: '12px',
        fontFamily: 'Arial, sans-serif',
    },
    printButton: {
        minHeight: '44px',
        padding: '8px 16px',
        border: '1px solid #1e3a8a',
        borderRadius: '6px',
        backgroundColor: '#1e40af',
        color: '#fff',
        fontSize: '14px',
        fontWeight: 600,
        cursor: 'pointer',
    },
    backLink: {
        minHeight: '44px',
        display: 'inline-flex',
        alignItems: 'center',
        padding: '8px 16px',
        border: '1px solid #cbd5e1',
        borderRadius: '6px',
        backgroundColor: '#fff',
        color: '#1e293b',
        fontSize: '14px',
        fontWeight: 600,
        textDecoration: 'none',
    },
};

export default function RaporPklPrint({
    reports = [],
    kelasId = '',
    tanggalRapor = '',
    kepalaSekolah = 'Mochammad Habibulloh, M.Pd.',
    nikyKepalaSekolah = '684 002 013',
}) {
    const safeReports = Array.isArray(reports)
        ? reports.filter((report) => report !== null && typeof report === 'object' && !Array.isArray(report))
        : [];

    useEffect(() => {
        const timer = window.setTimeout(() => window.print(), 500);

        return () => window.clearTimeout(timer);
    }, []);

    return (
        <>
            <Head title="Cetak Rapor PKL" />
            <style>{`
                @page {
                    size: A4 portrait;
                    margin: 10mm 14mm;
                }
                @media print {
                    html,
                    body,
                    #app,
                    #rapor-pkl-area {
                        height: auto !important;
                        min-height: 0 !important;
                        overflow: visible !important;
                    }
                    #rapor-pkl-area {
                        display: block !important;
                        padding: 0 !important;
                    }
                    #rapor-pkl-area,
                    #rapor-pkl-area * {
                        visibility: visible !important;
                    }
                    .rapor-pkl-sheet:last-child {
                        page-break-after: auto !important;
                        break-after: auto !important;
                    }
                    .rapor-pkl-print-control,
                    .dashboard-theme > header,
                    #dashboard-sidebar {
                        display: none !important;
                    }
                }
            `}</style>

            <div className="rapor-pkl-print-control" style={styles.printControl}>
                <Link
                    href={route('walikelas.rapor-pkl.index', { kelas_id: kelasId })}
                    style={styles.backLink}
                >
                    Kembali
                </Link>
                <button
                    type="button"
                    onClick={() => window.print()}
                    style={styles.printButton}
                >
                    Cetak / Simpan PDF
                </button>
            </div>

            <main id="rapor-pkl-area" style={styles.area}>
                {safeReports.length === 0 ? (
                    <article className="rapor-pkl-sheet" style={styles.sheet}>
                        Tidak ada siswa aktif untuk dicetak pada kelas ini.
                    </article>
                ) : safeReports.map((report, index) => {
                    const objectives = Array.isArray(report.tujuan_pembelajaran)
                        ? report.tujuan_pembelajaran
                        : [];
                    const attendance = report.ketidakhadiran && typeof report.ketidakhadiran === 'object'
                        ? report.ketidakhadiran
                        : {};

                    return (
                        <article
                            className="rapor-pkl-sheet"
                            style={styles.sheet}
                            key={report.siswa_id ?? index}
                        >
                            <header style={styles.heading}>
                                <h1 style={styles.school}>SMK AL MU&apos;ALLIM KESUGIHAN</h1>
                                <p style={styles.tagline}>&quot;Berbasis Pesantren dan Digital&quot;</p>
                                <p style={styles.term}>Tahun Ajaran {report.tahun_ajaran ?? ''}</p>
                            </header>

                            <table style={styles.identityTable} aria-label="Identitas peserta didik dan PKL">
                                <colgroup>
                                    <col style={{ width: '54%' }} />
                                    <col style={{ width: '46%' }} />
                                </colgroup>
                                <tbody>
                                    <tr style={{ verticalAlign: 'top' }}>
                                        <td style={styles.identityColumn}>
                                            <IdentityTable labelWidth="135px">
                                                <IdentityRow label="Nama Peserta Didik" value={report.nama_lengkap} />
                                                <IdentityRow label="NISN" value={report.nisn} labelWidth="135px" />
                                                <IdentityRow label="Kelas" value={report.nama_kelas ?? report.kelas} labelWidth="135px" />
                                                <IdentityRow label="Program Keahlian" value={report.program_keahlian} labelWidth="135px" />
                                                <IdentityRow label="Konsentrasi Keahlian" value={report.konsentrasi_keahlian} labelWidth="135px" />
                                                <IdentityRow label="Nama Pembimbing" value={report.nama_pembimbing} labelWidth="135px" />
                                            </IdentityTable>
                                        </td>
                                        <td style={styles.identityColumn}>
                                            <IdentityTable labelWidth="95px">
                                                <IdentityRow label="Tempat PKL" value={report.tempat_pkl} labelWidth="95px" />
                                                <tr>
                                                    <td style={{ ...styles.identityLabel, width: '95px' }}>Tanggal PKL</td>
                                                    <td style={styles.identityColon}>:</td>
                                                    <td style={styles.dateValue}>
                                                        <div>Mulai: {formatDate(report.tanggal_mulai)}</div>
                                                        <div>Selesai: {formatDate(report.tanggal_selesai)}</div>
                                                    </td>
                                                </tr>
                                                <IdentityRow label="Nama Instruktur" value={report.nama_instruktur} labelWidth="95px" />
                                            </IdentityTable>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                            <table style={styles.mainTable}>
                                <colgroup>
                                    <col style={{ width: '34%' }} />
                                    <col style={{ width: '8%' }} />
                                    <col style={{ width: '58%' }} />
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th scope="col" style={styles.mainHeader}>Tujuan Pembelajaran</th>
                                        <th scope="col" style={styles.mainHeader}>Skor</th>
                                        <th scope="col" style={styles.mainHeader}>Deskripsi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {learningObjectives.map((objective, objectiveIndex) => {
                                        const objectiveNumber = objectiveIndex + 1;
                                        const objectiveData = objectives.find((item) => item?.nomor === objectiveNumber);

                                        return (
                                            <tr key={objectiveNumber}>
                                                <td style={styles.mainCell}>
                                                    <div style={styles.objective}>
                                                        <span style={styles.objectiveNumber}>{objectiveNumber}</span>
                                                        <span>{objective}</span>
                                                    </div>
                                                </td>
                                                <td style={{ ...styles.mainCell, ...styles.score }}>
                                                    {objectiveData?.skor ?? ''}
                                                </td>
                                                <td style={{ ...styles.mainCell, ...styles.description }}>
                                                    {objectiveData?.deskripsi ?? ''}
                                                </td>
                                            </tr>
                                        );
                                    })}
                                    <tr>
                                        <td colSpan={3} style={styles.noteCell}>
                                            <strong>Catatan :</strong> {report.catatan_pkl ?? ''}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                            <div style={styles.lowerRow}>
                                <table style={styles.absenceTable}>
                                    <thead>
                                        <tr>
                                            <th colSpan={4} style={styles.sectionHeader}>Ketidakhadiran</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <AbsenceRow label="Sakit" value={attendance.sakit} />
                                        <AbsenceRow label="Ijin" value={attendance.izin} />
                                        <AbsenceRow label="Tanpa Keterangan" value={attendance.tanpa_keterangan} />
                                    </tbody>
                                </table>

                                <table style={styles.boxTable}>
                                    <thead>
                                        <tr>
                                            <th style={styles.sectionHeader}>Catatan Wali Kelas</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td style={styles.homeroomContent}>{report.catatan_wali_kelas ?? ''}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <table style={styles.parentResponse}>
                                <thead>
                                    <tr>
                                        <th style={styles.sectionHeader}>Tanggapan Orang Tua/Wali</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td style={styles.parentContent} />
                                    </tr>
                                </tbody>
                            </table>

                            <footer style={styles.signatures}>
                                <div style={styles.signatureRow}>
                                    <div style={styles.parentSignature}>
                                        <p style={styles.signatureText}>Orang Tua/ Wali</p>
                                        <div style={styles.signatureLine} />
                                        <p style={styles.signatureText}>...........................</p>
                                    </div>
                                    <div style={styles.teacherSignature}>
                                        <p style={styles.signatureText}>Kesugihan, {tanggalRapor}</p>
                                        <p style={styles.signatureText}>Wali Kelas</p>
                                        <div style={styles.signatureLine} />
                                        <p style={styles.signatureText}>{report.wali_kelas ?? ''}</p>
                                        <p style={styles.signatureText}>NIKY. {report.wali_niky ?? ''}</p>
                                    </div>
                                </div>
                                <div style={styles.principalRow}>
                                    <div style={styles.principalSignature}>
                                        <p style={styles.signatureText}>Mengetahui,</p>
                                        <p style={styles.signatureText}>Kepala Sekolah</p>
                                        <div style={styles.signatureLine} />
                                        <p style={styles.signatureText}>{kepalaSekolah}</p>
                                        <p style={styles.signatureText}>NIKY. {nikyKepalaSekolah}</p>
                                    </div>
                                </div>
                            </footer>
                        </article>
                    );
                })}
            </main>
        </>
    );
}

function IdentityTable({ children, labelWidth }) {
    return (
        <table style={styles.identityRows}>
            <colgroup>
                <col style={{ width: labelWidth }} />
                <col style={{ width: '10px' }} />
                <col />
            </colgroup>
            <tbody>{children}</tbody>
        </table>
    );
}

function IdentityRow({ label, value, labelWidth = '135px' }) {
    return (
        <tr>
            <td style={{ ...styles.identityLabel, width: labelWidth }}>{label}</td>
            <td style={styles.identityColon}>:</td>
            <td style={styles.identityValue}>{value ?? ''}</td>
        </tr>
    );
}

function AbsenceRow({ label, value }) {
    const absenceCount = Number(value ?? 0);

    return (
        <tr>
            <td style={{ ...styles.absenceCell, ...styles.absenceLabel }}>{label}</td>
            <td style={{ ...styles.absenceCell, ...styles.absenceColon }}>:</td>
            <td style={{ ...styles.absenceCell, ...styles.absenceCount }}>
                {absenceCount > 0 ? absenceCount : '-'}
            </td>
            <td style={{ ...styles.absenceCell, ...styles.absenceUnit }}>Hari</td>
        </tr>
    );
}

function formatDate(value) {
    if (!value) {
        return '';
    }

    return new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}
