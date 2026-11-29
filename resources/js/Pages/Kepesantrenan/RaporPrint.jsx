import { Head } from '@inertiajs/react';
import { useEffect } from 'react';

export default function RaporPrint({ reports = [], tanggalCetak, kepalaSekolah, nikyKepalaSekolah }) {
    useEffect(() => {
        const timer = window.setTimeout(() => window.print(), 500);
        return () => window.clearTimeout(timer);
    }, []);

    return (
        <>
            <Head title="Cetak Rapor Kepesantrenan" />
            <style>{`
                body { background: #e2e8f0; color: #111827; }
                .report-sheet { position: relative; display: flex; min-height: 269mm; flex-direction: column; margin: 18px auto; max-width: 210mm; background: white; padding: 14mm 15mm; font-family: "Times New Roman", serif; font-size: 11pt; line-height: 1.35; }
                .report-content { position: relative; z-index: 1; display: flex; flex: 1; flex-direction: column; }
                .report-header { text-align: center; font-weight: bold; line-height: 1.35; }
                .report-subtitle { margin-top: 2px; font-style: italic; }
                .identity { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin: 14px 0 12px; }
                .identity table, .report-table { width: 100%; border-collapse: collapse; }
                .identity td { padding: 1px 3px; vertical-align: top; }
                .identity td:first-child { width: 45%; white-space: nowrap; }
                .identity td:nth-child(2) { width: 4%; }
                .report-table { margin-bottom: 12px; }
                .report-table th, .report-table td { border: 1px solid #111827; padding: 3px 6px; vertical-align: middle; }
                .report-table th { text-align: center; font-weight: bold; }
                .center { text-align: center; }
                .description-table td:first-child { width: 23%; }
                .print-tools { position: fixed; top: 14px; right: 14px; z-index: 5; border: 0; border-radius: 8px; background: #1e3a8a; padding: 10px 16px; color: white; font: 600 14px Arial, sans-serif; cursor: pointer; }
                @media print {
                    html, body, #app, #print-area, .dashboard-theme, .dashboard-theme main {
                        height: auto !important;
                        min-height: 0 !important;
                        overflow: visible !important;
                    }
                    body { background: white !important; }
                    #print-area, #print-area * { visibility: visible !important; }
                    #print-area {
                        display: block !important;
                        width: 100% !important;
                        height: auto !important;
                        overflow: visible !important;
                    }
                    .no-print, .print-tools, .dashboard-theme > header, #dashboard-sidebar { display: none !important; }
                    #print-area, #print-area * {
                        color: #000 !important;
                        font-family: Cambria, "Times New Roman", serif !important;
                        font-size: 12pt !important;
                        line-height: 1.15 !important;
                    }
                    #print-area .report-content > .report-table:not(.report-signatures) th,
                    #print-area .report-content > .report-table:not(.report-signatures) td {
                        border: 0.3mm solid #000 !important;
                        font-size: 11pt !important;
                        line-height: 1.12 !important;
                    }
                    .report-sheet {
                        display: block !important;
                        box-sizing: border-box !important;
                        width: 100% !important;
                        height: auto !important;
                        min-height: 0 !important;
                        max-height: none !important;
                        max-width: none !important;
                        margin: 0 !important;
                        padding: 0 !important;
                        overflow: visible !important;
                        break-inside: avoid;
                        page-break-inside: avoid;
                        break-after: page;
                        page-break-after: always;
                    }
                    .report-sheet:last-child { break-after: auto; page-break-after: auto; }
                    .report-table tr { break-inside: avoid; page-break-inside: avoid; }
                }
            `}</style>
            <button type="button" className="print-tools no-print" onClick={() => window.print()}>Cetak / Simpan PDF</button>
            <main id="print-area" className="print-document report-print-document">
                {reports.length === 0 ? (
                    <p className="report-sheet">Tidak ada siswa aktif pada kelas ini.</p>
                ) : reports.map((report) => (
                    <article className="report-sheet report-print-page" key={report.siswa_id}>
                        <div className="report-content">
                            <header className="report-header">
                                <div>LAPORAN NILAI KEPESANTRENAN PESERTA DIDIK</div>
                                <div>SMK AL MU&apos;ALLIM KESUGIHAN</div>
                                <div className="report-subtitle">&quot;Berbasis Pesantren dan Digital&quot;</div>
                            </header>

                            <div className="identity">
                                <table>
                                    <tbody>
                                        <tr><td>Nama Peserta Didik</td><td>:</td><td><strong>{report.nama_lengkap}</strong></td></tr>
                                        <tr><td>NISN</td><td>:</td><td>{report.nisn || '—'}</td></tr>
                                        <tr><td>Kelas</td><td>:</td><td>{report.nama_kelas}</td></tr>
                                    </tbody>
                                </table>
                                <table>
                                    <tbody>
                                        <tr><td>Semester</td><td>:</td><td>{report.semester}</td></tr>
                                        <tr><td>Tahun Ajaran</td><td>:</td><td>{report.tahun_ajaran}</td></tr>
                                    </tbody>
                                </table>
                            </div>

                            <table className="report-table">
                                <thead>
                                    <tr>
                                        <th rowSpan="2">No.</th>
                                        <th rowSpan="2">Mata Pelajaran</th>
                                        <th rowSpan="2">KKM</th>
                                        <th colSpan="2">Nilai Kepesantrenan</th>
                                    </tr>
                                    <tr><th>Angka</th><th>Huruf</th></tr>
                                </thead>
                                <tbody>
                                    {report.mata_pelajaran.map((subject, subjectIndex) => (
                                        <tr key={`${subject.nama_mapel}-${subjectIndex}`}>
                                            <td className="center">{subjectIndex + 1}</td>
                                            <td>{subject.nama_mapel}</td>
                                            <td className="center">{subject.kkm}</td>
                                            <td className="center">{subject.nilai ?? '—'}</td>
                                            <td className="center">{subject.huruf || '—'}</td>
                                        </tr>
                                    ))}
                                    {report.mata_pelajaran.length === 0 && <tr><td colSpan="5" className="center">Belum ada mata pelajaran untuk tingkat ini.</td></tr>}
                                </tbody>
                            </table>

                            <table className="report-table">
                                <thead>
                                    <tr><th>No.</th><th>Kegiatan Pengembangan Diri</th><th>Predikat</th><th>Keterangan</th></tr>
                                </thead>
                                <tbody>
                                    {report.sholat.map((activity, activityIndex) => (
                                        <tr key={activity.nama}>
                                            <td className="center">{activityIndex + 1}</td>
                                            <td>{activity.nama}</td>
                                            <td className="center">{activity.predikat}</td>
                                            <td className="center">{activity.keterangan}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>

                            <table className="report-table description-table">
                                <thead><tr><th colSpan="2">Akhlak dan Kepribadian</th></tr></thead>
                                <tbody>
                                    <tr><td>Akhlak</td><td>{report.akhlak}</td></tr>
                                    <tr><td>Kepribadian</td><td>{report.kepribadian}</td></tr>
                                </tbody>
                            </table>

                            <table className="report-table report-signatures">
                                <tbody>
                                    <tr>
                                        <td className="report-signature-parent">
                                            <p>Orang Tua / Wali,</p>
                                            <div className="report-signature-space" />
                                            <div className="report-signature-rule" />
                                        </td>
                                        <td className="report-signature-teacher">
                                            <p>{`Kesugihan, ${tanggalCetak}`}</p>
                                            <p>Wali Kelas,</p>
                                            <div className="report-signature-space" />
                                            <p className="report-signature-name">{report.wali_kelas || '—'}</p>
                                            <p>NIKY. {report.wali_niky || '—'}</p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colSpan="2" className="report-signature-principal">
                                            <p>Mengetahui,</p>
                                            <p>Kepala Sekolah</p>
                                            <div className="report-signature-space" />
                                            <p className="report-signature-name">{kepalaSekolah}</p>
                                            <p>NIKY. {nikyKepalaSekolah}</p>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </article>
                ))}
            </main>
        </>
    );
}
