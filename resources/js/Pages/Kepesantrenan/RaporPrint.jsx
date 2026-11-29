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
                @page { size: A4 portrait; margin: 14mm 15mm; }
                body { background: #e2e8f0; color: #111827; }
                .report-sheet { position: relative; display: flex; min-height: 269mm; flex-direction: column; margin: 18px auto; max-width: 210mm; background: white; padding: 14mm 15mm; font-family: "Times New Roman", serif; font-size: 11pt; line-height: 1.35; }
                .report-watermark { position: absolute; top: 44%; left: 50%; z-index: 0; transform: translate(-50%, -50%) rotate(-24deg); color: rgba(15, 23, 42, .07); font: bold 54pt Arial, sans-serif; white-space: nowrap; pointer-events: none; }
                .report-content { position: relative; z-index: 1; display: flex; flex: 1; flex-direction: column; }
                .report-header { text-align: center; font-weight: bold; line-height: 1.35; }
                .report-subtitle { margin-top: 2px; font-style: italic; }
                .identity { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin: 22px 0 18px; }
                .identity table, .report-table { width: 100%; border-collapse: collapse; }
                .identity td { padding: 2px 3px; vertical-align: top; }
                .report-table { margin-bottom: 16px; }
                .report-table th, .report-table td { border: 1px solid #111827; padding: 5px 6px; vertical-align: middle; }
                .report-table th { text-align: center; font-weight: bold; }
                .center { text-align: center; }
                .description-table td:first-child { width: 23%; }
                .signature-area { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-top: auto; padding-top: 26px; }
                .signature-cell { min-height: 102px; display: flex; flex-direction: column; justify-content: space-between; }
                .signature-name { padding-top: 58px; font-weight: bold; text-decoration: underline; }
                .principal { grid-column: 1 / -1; width: 50%; margin: 6px auto 0; min-height: 105px; }
                .print-tools { position: fixed; top: 14px; right: 14px; z-index: 5; border: 0; border-radius: 8px; background: #1e3a8a; padding: 10px 16px; color: white; font: 600 14px Arial, sans-serif; cursor: pointer; }
                @media print {
                    body { background: white !important; }
                    .print-tools { display: none; }
                    .report-sheet { min-height: 269mm; width: auto; max-width: none; margin: 0; padding: 0; break-after: page; page-break-after: always; }
                    .report-sheet:last-child { break-after: auto; page-break-after: auto; }
                    .report-table tr { break-inside: avoid; page-break-inside: avoid; }
                }
            `}</style>
            <button type="button" className="print-tools" onClick={() => window.print()}>Cetak / Simpan PDF</button>
            {reports.length === 0 ? (
                <p className="report-sheet">Tidak ada siswa aktif pada kelas ini.</p>
            ) : reports.map((report, index) => (
                <article className="report-sheet" key={report.siswa_id}>
                    <span className="report-watermark" aria-hidden="true">KEPESANTRENAN</span>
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

                        <div className="signature-area">
                            <div className="signature-cell"><span>Orang Tua / Wali</span><span className="signature-name">&nbsp;</span></div>
                            <div className="signature-cell">
                                <span>{`Kesugihan, ${tanggalCetak}`}</span>
                                <span>Wali Kelas</span>
                                <span className="signature-name">{report.wali_kelas || ' '}</span>
                                <span>NIKY. {report.wali_niky || ''}</span>
                            </div>
                            <div className="signature-cell principal">
                                <span>Mengetahui,<br />Kepala Sekolah</span>
                                <span className="signature-name">{kepalaSekolah}</span>
                                <span>NIKY : {nikyKepalaSekolah}</span>
                            </div>
                        </div>
                    </div>
                </article>
            ))}
        </>
    );
}
