import { Head, Link } from '@inertiajs/react';
import { useEffect } from 'react';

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
        tableLayout: 'fixed',
        marginBottom: '8px',
    },
    identityLabel: {
        padding: '1.5px 0',
        fontWeight: 400,
        verticalAlign: 'top',
        whiteSpace: 'nowrap',
    },
    identityColon: {
        width: '10px',
        padding: '1.5px 0',
        textAlign: 'center',
        verticalAlign: 'top',
    },
    identityValue: {
        padding: '1.5px 0',
        verticalAlign: 'top',
        overflowWrap: 'anywhere',
    },
    identityDate: {
        padding: '1.5px 0',
        verticalAlign: 'top',
        paddingLeft: '14px',
    },
    mainTable: {
        width: '100%',
        borderCollapse: 'collapse',
        border: '1px solid #000',
        tableLayout: 'fixed',
    },
    mainHeader: {
        border: '1px solid #000',
        padding: '5px 7px',
        lineHeight: 1.35,
        fontWeight: 700,
        textAlign: 'center',
        verticalAlign: 'middle',
    },
    mainCell: {
        border: '1px solid #000',
        padding: '5px 7px',
        lineHeight: 1.35,
        verticalAlign: 'top',
        overflowWrap: 'anywhere',
    },
    objectiveNumberCell: {
        border: '1px solid #000',
        padding: '5px 7px',
        lineHeight: 1.35,
        textAlign: 'center',
        verticalAlign: 'top',
    },
    score: {
        textAlign: 'center',
        verticalAlign: 'middle',
    },
    description: {
        textAlign: 'left',
    },
    noteCell: {
        border: '1px solid #000',
        padding: '5px 7px',
        lineHeight: 1.35,
        textAlign: 'left',
        fontWeight: 'normal',
        verticalAlign: 'top',
        height: '32px',
    },
    lowerRow: {
        display: 'flex',
        justifyContent: 'space-between',
        alignItems: 'flex-start',
        marginTop: '12px',
        gap: '8%',
    },
    absenceTable: {
        width: '38%',
        borderCollapse: 'collapse',
        border: '1px solid #000',
        tableLayout: 'fixed',
    },
    boxTable: {
        width: '54%',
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
        border: '1px solid #000',
        verticalAlign: 'middle',
    },
    absenceLabel: {
        width: '56%',
        padding: '2px 5px',
        whiteSpace: 'nowrap',
    },
    absenceValue: {
        width: '44%',
        padding: '2px 6px',
        textAlign: 'center',
        whiteSpace: 'nowrap',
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
                    .rapor-pkl-signatures {
                        margin-top: 12px !important;
                    }
                    .rapor-pkl-print-control,
                    .dashboard-theme > header,
                    #dashboard-sidebar {
                        display: none !important;
                    }
                }
                .rapor-pkl-signatures td.report-signature-parent {
                    padding-left: 24px !important;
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

            <main id="rapor-pkl-area" className="print-document report-print-document" style={styles.area}>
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
                                    <col style={{ width: '145px' }} />
                                    <col style={{ width: '10px' }} />
                                    <col style={{ width: '38%' }} />
                                    <col style={{ width: '105px' }} />
                                    <col style={{ width: '10px' }} />
                                    <col />
                                </colgroup>
                                <tbody>
                                    <tr>
                                        <td style={styles.identityLabel}>Nama Peserta Didik</td>
                                        <td style={styles.identityColon}>:</td>
                                        <td style={styles.identityValue}>{report.nama_lengkap ?? ''}</td>
                                        <td colSpan={3} style={{ padding: '1.5px 0' }} />
                                    </tr>
                                    <tr>
                                        <td style={styles.identityLabel}>NISN</td>
                                        <td style={styles.identityColon}>:</td>
                                        <td style={styles.identityValue}>{report.nisn ?? ''}</td>
                                        <td style={styles.identityLabel}>Tempat PKL</td>
                                        <td style={styles.identityColon}>:</td>
                                        <td style={styles.identityValue}>{report.tempat_pkl ?? ''}</td>
                                    </tr>
                                    <tr>
                                        <td style={styles.identityLabel}>Kelas</td>
                                        <td style={styles.identityColon}>:</td>
                                        <td style={styles.identityValue}>{report.nama_kelas ?? report.kelas ?? ''}</td>
                                        <td style={styles.identityLabel}>Tanggal PKL</td>
                                        <td style={styles.identityColon}>:</td>
                                        <td style={{ padding: '1.5px 0' }} />
                                    </tr>
                                    <tr>
                                        <td style={styles.identityLabel}>Program Keahlian</td>
                                        <td style={styles.identityColon}>:</td>
                                        <td style={styles.identityValue}>{report.program_keahlian ?? ''}</td>
                                        <td colSpan={3} style={styles.identityDate}>
                                            Mulai: {formatDate(report.tanggal_mulai)}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style={styles.identityLabel}>Konsentrasi Keahlian</td>
                                        <td style={styles.identityColon}>:</td>
                                        <td style={styles.identityValue}>{report.konsentrasi_keahlian ?? ''}</td>
                                        <td colSpan={3} style={styles.identityDate}>
                                            Selesai: {formatDate(report.tanggal_selesai)}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style={styles.identityLabel}>Nama Pembimbing</td>
                                        <td style={styles.identityColon}>:</td>
                                        <td style={styles.identityValue}>{report.nama_pembimbing ?? ''}</td>
                                        <td style={styles.identityLabel}>Nama Instruktur</td>
                                        <td style={styles.identityColon}>:</td>
                                        <td style={styles.identityValue}>{report.nama_instruktur ?? ''}</td>
                                    </tr>
                                </tbody>
                            </table>

                            <table className="report-table" style={styles.mainTable}>
                                <colgroup>
                                    <col style={{ width: '5%' }} />
                                    <col style={{ width: '39%' }} />
                                    <col style={{ width: '10%' }} />
                                    <col style={{ width: '46%' }} />
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th scope="col" colSpan={2} style={styles.mainHeader}>Tujuan Pembelajaran</th>
                                        <th scope="col" style={styles.mainHeader}>Skor</th>
                                        <th scope="col" style={styles.mainHeader}>Deskripsi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {objectives.map((objectiveData, objectiveIndex) => {
                                        const objectiveNumber = objectiveData?.nomor ?? objectiveIndex + 1;
                                        return (
                                            <tr key={objectiveNumber}>
                                                <td style={styles.objectiveNumberCell}>
                                                    {objectiveNumber}
                                                </td>
                                                <td style={styles.mainCell}>
                                                    {objectiveData?.tujuan ?? ''}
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
                                        <td colSpan={4} style={styles.noteCell}>
                                            Catatan : {report.catatan_pkl ?? ''}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                            <div style={styles.lowerRow}>
                                <table
                                    className="report-table report-data-table attendance-table"
                                    style={styles.absenceTable}
                                >
                                    <thead>
                                        <tr>
                                            <th colSpan={2} style={styles.sectionHeader}>Ketidakhadiran</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <AbsenceRow label="Sakit" value={attendance.sakit} />
                                        <AbsenceRow label="Ijin" value={attendance.izin} />
                                        <AbsenceRow label="Tanpa Keterangan" value={attendance.tanpa_keterangan} />
                                    </tbody>
                                </table>

                                <table
                                    className="report-table report-data-table teacher-notes-table"
                                    style={styles.boxTable}
                                >
                                    <thead>
                                        <tr>
                                            <th style={styles.sectionHeader}>Catatan Wali Kelas</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td className="whitespace-pre-wrap">{report.catatan_wali_kelas ?? ''}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <table
                                className="report-table report-data-table parent-response-table"
                                style={{ marginTop: '12px' }}
                            >
                                <thead>
                                    <tr>
                                        <th style={styles.sectionHeader}>Tanggapan Orang Tua/Wali</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td />
                                    </tr>
                                </tbody>
                            </table>

                            <table className="report-table report-signatures rapor-pkl-signatures">
                                <tbody>
                                    <tr>
                                        <td
                                            className="report-signature-parent"
                                            style={{ paddingLeft: '24px', textAlign: 'left', fontWeight: 'normal' }}
                                        >
                                            <p>Orang Tua/ Wali</p>
                                            <div style={{ height: '48px' }} />
                                            <div>...........................</div>
                                        </td>
                                        <td
                                            className="report-signature-teacher"
                                            style={{ textAlign: 'left', fontWeight: 'normal' }}
                                        >
                                            <div style={{ width: '245px', marginLeft: 'auto', paddingRight: '12px', textAlign: 'left', fontWeight: 'normal' }}>
                                                <p style={{ whiteSpace: 'nowrap' }}>Kesugihan, {tanggalRapor}</p>
                                                <p>Wali Kelas</p>
                                                <div style={{ height: '48px' }} />
                                                <p className="report-signature-name" style={{ fontWeight: 'normal' }}>
                                                    {report.wali_kelas ?? ''}
                                                </p>
                                                <p>NIKY. {report.wali_niky ?? ''}</p>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colSpan="2" className="report-signature-principal">
                                            <div
                                                style={{
                                                    display: 'flex',
                                                    justifyContent: 'center',
                                                    width: '100%',
                                                }}
                                            >
                                                <div
                                                    style={{
                                                        width: '220px',
                                                        marginTop: '-8px',
                                                        textAlign: 'left',
                                                        fontWeight: 'normal',
                                                    }}
                                                >
                                                    <p>Mengetahui,</p>
                                                    <p>Kepala Sekolah</p>
                                                    <div style={{ height: '48px' }} />
                                                    <p className="report-signature-name" style={{ fontWeight: 'normal' }}>
                                                        {kepalaSekolah}
                                                    </p>
                                                    <p>NIKY. {nikyKepalaSekolah}</p>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </article>
                    );
                })}
            </main>
        </>
    );
}

function AbsenceRow({ label, value }) {
    const absenceCount = Number(value ?? 0);

    return (
        <tr>
            <td style={{ ...styles.absenceCell, ...styles.absenceLabel }}>{label}</td>
            <td style={{ ...styles.absenceCell, ...styles.absenceValue }}>
                <span style={{ display: 'inline-block', width: '28px', textAlign: 'center' }}>
                    {absenceCount > 0 ? absenceCount : '—'}
                </span> Hari
            </td>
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
