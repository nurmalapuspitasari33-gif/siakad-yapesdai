import { Head } from '@inertiajs/react';
import { useEffect } from 'react';

const baseTextStyle = {
    fontSize: '12pt',
    lineHeight: 1.4,
    color: '#000000',
};

const tableStyle = {
    width: '100%',
    borderCollapse: 'collapse',
    tableLayout: 'fixed',
    ...baseTextStyle,
};

const cellStyle = {
    padding: '4px 8px',
    ...baseTextStyle,
};

function formatSemester(semester) {
    const normalizedSemester = String(semester ?? '').toLowerCase();

    if (normalizedSemester.includes('genap')) {
        return '2 (Dua) / Genap';
    }

    if (normalizedSemester.includes('ganjil')) {
        return '1 (Satu) / Ganjil';
    }

    return semester || '-';
}

export default function RaporPrint({ reports = [], tanggalCetak, kepalaSekolah, nikyKepalaSekolah }) {
    useEffect(() => {
        const timer = window.setTimeout(() => window.print(), 500);
        return () => window.clearTimeout(timer);
    }, []);

    return (
        <>
            <Head title="Cetak Rapor Kepesantrenan" />
            <style>{`
                @page {
                    size: A4 portrait;
                    margin: 15mm 18mm;
                }
                @page student-report {
                    size: A4 portrait;
                    margin: 15mm 18mm;
                }
                * {
                    box-sizing: border-box;
                }
                body {
                    margin: 0;
                    background: #e2e8f0;
                    color: #000000;
                    font-family: "Times New Roman", Times, serif;
                    font-size: 12pt;
                    line-height: 1.4;
                }
                #print-area {
                    display: flex;
                    min-height: 100vh;
                    flex-direction: column;
                    align-items: center;
                    gap: 18px;
                    overflow-x: auto;
                    padding: 18px 0;
                }
                .report-sheet {
                    width: 210mm;
                    min-width: 210mm;
                    min-height: 297mm;
                    margin: 0 auto;
                    padding: 15mm 18mm;
                    background: #ffffff;
                    color: #000000;
                    font-family: "Times New Roman", Times, serif;
                    font-size: 12pt;
                    line-height: 1.4;
                }
                .report-header {
                    margin-bottom: 4mm;
                    text-align: center;
                    line-height: 1.4;
                }
                .report-title {
                    font-size: 13pt;
                    font-weight: 700;
                }
                .report-subtitle {
                    font-size: 12pt;
                    font-style: italic;
                    font-weight: 700;
                }
                .identity-table,
                .identity-fields,
                .report-table {
                    width: 100%;
                    border-collapse: collapse;
                    table-layout: fixed;
                }
                .identity-table {
                    margin-bottom: 4mm;
                }
                .identity-table > tbody > tr > td {
                    padding: 0;
                    vertical-align: top;
                }
                .identitas-table,
                .identitas-table tr,
                .identitas-table td {
                    border: none !important;
                    margin: 0 !important;
                    height: auto !important;
                }
                .identity-fields td {
                    vertical-align: top;
                }
                .identity-label-left {
                    width: 135px;
                    white-space: nowrap;
                }
                .identity-label-right {
                    width: 95px;
                    white-space: nowrap;
                }
                .identity-colon {
                    width: 12px;
                }
                .identity-name {
                    font-weight: 700;
                    overflow-wrap: anywhere;
                }
                .report-table th,
                .report-table td {
                    border: 1px solid #000000;
                    padding: 4px 8px;
                    vertical-align: middle;
                }
                .report-table th {
                    font-weight: 700;
                    text-align: center;
                }
                .score-table,
                .development-table {
                    margin-bottom: 4mm;
                }
                .center {
                    text-align: center;
                }
                .left {
                    text-align: left;
                }
                .subject-name,
                .score-word,
                .development-name {
                    padding-left: 8px !important;
                    text-align: left;
                }
                .score-word {
                    white-space: nowrap;
                }
                .development-table thead th:nth-child(2) {
                    white-space: nowrap;
                }
                .grade {
                    font-weight: 700;
                    text-align: center;
                }
                .description-table {
                    margin-bottom: 4mm;
                }
                .description-label {
                    width: 22%;
                    padding-left: 8px !important;
                    text-align: left;
                }
                .description-text {
                    width: 78%;
                    padding: 4px 8px !important;
                    text-align: left;
                }
                .signature-area {
                    margin-top: 4mm;
                }
                .signature-top {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                }
                .signature-parent {
                    padding-left: 24px;
                }
                .signature-teacher {
                    padding-left: 60px;
                }
                .signature-space {
                    height: 16mm;
                }
                .signature-name {
                    font-weight: 700;
                    text-decoration: underline;
                }
                .signature-principal {
                    margin-top: 4mm;
                    text-align: center;
                }
                .print-tools {
                    position: fixed;
                    top: 14px;
                    right: 14px;
                    z-index: 5;
                    border: 0;
                    border-radius: 8px;
                    background: #1e3a8a;
                    padding: 10px 16px;
                    color: #ffffff;
                    font: 600 14px Arial, sans-serif;
                    cursor: pointer;
                }
                @media print {
                    html,
                    body,
                    #app,
                    #print-area,
                    .dashboard-theme,
                    .dashboard-theme main {
                        height: auto !important;
                        min-height: 0 !important;
                        overflow: visible !important;
                    }
                    body {
                        background: #ffffff !important;
                        color: #000000 !important;
                    }
                    #print-area,
                    #print-area * {
                        visibility: visible !important;
                    }
                    #print-area {
                        display: block !important;
                        position: absolute !important;
                        top: 0 !important;
                        left: 0 !important;
                        width: 100% !important;
                        height: auto !important;
                        overflow: visible !important;
                        padding: 0 !important;
                    }
                    .no-print,
                    .print-tools,
                    .dashboard-theme > header,
                    #dashboard-sidebar {
                        display: none !important;
                    }
                    #print-area,
                    #print-area * {
                        color: #000000 !important;
                        font-family: "Times New Roman", Times, serif !important;
                    }
                    #print-area .report-title {
                        font-weight: 700 !important;
                    }
                    #print-area .report-subtitle {
                        font-style: italic !important;
                        font-weight: 700 !important;
                    }
                    #print-area .identitas-table,
                    #print-area .identitas-table tr,
                    #print-area .identitas-table td {
                        border: none !important;
                        margin: 0 !important;
                        height: auto !important;
                    }
                    #print-area .report-table th,
                    #print-area .report-table td {
                        border: 1px solid #000000 !important;
                    }
                    #print-area .report-sheet {
                        display: block !important;
                        box-sizing: border-box !important;
                        width: 100% !important;
                        min-width: 0 !important;
                        min-height: 267mm !important;
                        margin: 0 !important;
                        padding: 0 !important;
                        background: #ffffff !important;
                        break-inside: avoid;
                        page-break-inside: avoid;
                        break-after: page;
                        page-break-after: always;
                    }
                    #print-area .report-sheet:last-child {
                        break-after: auto;
                        page-break-after: auto;
                    }
                    #print-area .report-table tr {
                        break-inside: avoid;
                        page-break-inside: avoid;
                    }
                }
            `}</style>
            <button type="button" className="print-tools no-print" onClick={() => window.print()}>
                Cetak / Simpan PDF
            </button>
            <main id="print-area" className="report-print-document" style={baseTextStyle}>
                {reports.length === 0 ? (
                    <article className="report-sheet" style={baseTextStyle}>
                        <p style={baseTextStyle}>Tidak ada siswa aktif pada kelas ini.</p>
                    </article>
                ) : reports.map((report) => (
                    <article className="report-sheet report-print-page" key={report.siswa_id} style={baseTextStyle}>
                        <header className="report-header" style={{ ...baseTextStyle, marginBottom: '4mm', textAlign: 'center' }}>
                            <div className="report-title" style={{ ...baseTextStyle, fontSize: '13pt', fontWeight: 700 }}>LAPORAN NILAI KEPESANTRENAN PESERTA DIDIK</div>
                            <div className="report-title" style={{ ...baseTextStyle, fontSize: '13pt', fontWeight: 700 }}>SMK AL MU&apos;ALLIM KESUGIHAN</div>
                            <div className="report-subtitle" style={{ ...baseTextStyle, fontSize: '12pt', fontStyle: 'italic', fontWeight: 700 }}>&quot;Berbasis Pesantren dan Digital&quot;</div>
                        </header>

                        <table className="identity-table identitas-table" style={{ ...tableStyle, marginBottom: '4mm' }}>
                            <colgroup>
                                <col style={{ width: '58%' }} />
                                <col style={{ width: '42%' }} />
                            </colgroup>
                            <tbody>
                                <tr>
                                    <td style={cellStyle}>
                                        <table className="identity-fields" style={tableStyle}>
                                            <colgroup>
                                                <col style={{ width: '135px' }} />
                                                <col style={{ width: '12px' }} />
                                                <col />
                                            </colgroup>
                                            <tbody>
                                                <tr>
                                                    <td className="identity-label-left" style={cellStyle}>Nama Peserta Didik</td>
                                                    <td className="identity-colon" style={cellStyle}>:</td>
                                                    <td className="identity-name" style={cellStyle}>{report.nama_lengkap}</td>
                                                </tr>
                                                <tr>
                                                    <td className="identity-label-left" style={cellStyle}>NISN</td>
                                                    <td className="identity-colon" style={cellStyle}>:</td>
                                                    <td style={cellStyle}>{report.nisn || '-'}</td>
                                                </tr>
                                                <tr>
                                                    <td className="identity-label-left" style={cellStyle}>Kelas</td>
                                                    <td className="identity-colon" style={cellStyle}>:</td>
                                                    <td style={cellStyle}>{report.nama_kelas}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                    <td style={cellStyle}>
                                        <table className="identity-fields" style={tableStyle}>
                                            <colgroup>
                                                <col style={{ width: '95px' }} />
                                                <col style={{ width: '12px' }} />
                                                <col />
                                            </colgroup>
                                            <tbody>
                                                <tr>
                                                    <td className="identity-label-right" style={cellStyle}>Semester</td>
                                                    <td className="identity-colon" style={cellStyle}>:</td>
                                                    <td style={cellStyle}>{formatSemester(report.semester)}</td>
                                                </tr>
                                                <tr>
                                                    <td className="identity-label-right" style={cellStyle}>Tahun Ajaran</td>
                                                    <td className="identity-colon" style={cellStyle}>:</td>
                                                    <td style={cellStyle}>{report.tahun_ajaran}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <table className="report-table score-table" style={{ ...tableStyle, marginBottom: '4mm' }}>
                            <colgroup>
                                <col style={{ width: '6%' }} />
                                <col style={{ width: '34%' }} />
                                <col style={{ width: '10%' }} />
                                <col style={{ width: '12%' }} />
                                <col style={{ width: '38%' }} />
                            </colgroup>
                            <thead>
                                <tr>
                                    <th rowSpan="2" style={cellStyle}>No.</th>
                                    <th rowSpan="2" style={cellStyle}>Mata Pelajaran</th>
                                    <th rowSpan="2" style={cellStyle}>KKM</th>
                                    <th colSpan="2" style={cellStyle}>Nilai Kepesantrenan</th>
                                </tr>
                                <tr>
                                    <th style={cellStyle}>Angka</th>
                                    <th style={cellStyle}>Huruf</th>
                                </tr>
                            </thead>
                            <tbody>
                                {report.mata_pelajaran.map((subject, subjectIndex) => (
                                    <tr key={`${subject.nama_mapel}-${subjectIndex}`}>
                                        <td className="center" style={cellStyle}>{subjectIndex + 1}</td>
                                        <td className="subject-name" style={cellStyle}>{subject.nama_mapel}</td>
                                        <td className="center" style={cellStyle}>{subject.kkm}</td>
                                        <td className="center" style={cellStyle}>{subject.nilai ?? '-'}</td>
                                        <td className="score-word" style={cellStyle}>{subject.huruf || '-'}</td>
                                    </tr>
                                ))}
                                {report.mata_pelajaran.length === 0 && (
                                    <tr>
                                        <td colSpan="5" className="center" style={cellStyle}>Belum ada mata pelajaran untuk tingkat ini.</td>
                                    </tr>
                                )}
                            </tbody>
                        </table>

                        <table className="report-table development-table" style={{ ...tableStyle, marginBottom: '4mm' }}>
                            <colgroup>
                                <col style={{ width: '6%' }} />
                                <col style={{ width: '44%' }} />
                                <col style={{ width: '12%' }} />
                                <col style={{ width: '38%' }} />
                            </colgroup>
                            <thead>
                                <tr>
                                    <th style={cellStyle}>No.</th>
                                    <th style={cellStyle}>Kegiatan Pengembangan Diri</th>
                                    <th style={cellStyle}>Predikat</th>
                                    <th style={cellStyle}>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                {report.sholat.map((activity, activityIndex) => (
                                    <tr key={activity.nama}>
                                        <td className="center" style={cellStyle}>{activityIndex + 1}</td>
                                        <td className="development-name" style={cellStyle}>{activity.nama}</td>
                                        <td className="grade" style={cellStyle}>{activity.predikat}</td>
                                        <td className="center" style={cellStyle}>{activity.keterangan}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>

                        <table className="report-table description-table" style={{ ...tableStyle, marginBottom: '4mm' }}>
                            <colgroup>
                                <col style={{ width: '22%' }} />
                                <col style={{ width: '78%' }} />
                            </colgroup>
                            <thead>
                                <tr><th colSpan="2" style={cellStyle}>Akhlak dan Kepribadian</th></tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td className="description-label" style={cellStyle}>Akhlak</td>
                                    <td className="description-text" style={cellStyle}>{report.akhlak}</td>
                                </tr>
                                <tr>
                                    <td className="description-label" style={cellStyle}>Kepribadian</td>
                                    <td className="description-text" style={cellStyle}>{report.kepribadian}</td>
                                </tr>
                            </tbody>
                        </table>

                        <section className="signature-area" style={{ ...baseTextStyle, marginTop: '4mm' }}>
                            <div className="signature-top">
                                <div className="signature-parent">
                                    <div>Orang Tua / Wali,</div>
                                    <div className="signature-space" style={{ height: '16mm' }} />
                                    <div>........................................</div>
                                </div>
                                <div className="signature-teacher">
                                    <div>{`Kesugihan, ${tanggalCetak}`}</div>
                                    <div>Wali Kelas,</div>
                                    <div className="signature-space" style={{ height: '16mm' }} />
                                    <div className="signature-name">{report.wali_kelas || '-'}</div>
                                    <div>NIKY. {report.wali_niky || '-'}</div>
                                </div>
                            </div>
                            <div className="signature-principal" style={{ ...baseTextStyle, marginTop: '4mm', textAlign: 'center' }}>
                                <div>Mengetahui,</div>
                                <div>Kepala Sekolah</div>
                                <div className="signature-space" style={{ height: '16mm' }} />
                                <div className="signature-name">{kepalaSekolah}</div>
                                <div>NIKY : {nikyKepalaSekolah}</div>
                            </div>
                        </section>
                    </article>
                ))}
            </main>
        </>
    );
}
