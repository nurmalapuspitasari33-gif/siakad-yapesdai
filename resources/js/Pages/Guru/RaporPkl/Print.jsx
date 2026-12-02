import { Head, Link } from '@inertiajs/react';
import { useEffect } from 'react';

const learningObjectives = [
    'Menerapkan soft skill yang dibutuhkan dalam dunia kerja',
    'Menerapkan norma, POS dan K3LH yang ada pada dunia kerja',
    'Menerapkan kompetensi teknis yang sudah dipelajari di sekolah dan/atau baru dipelajari pada dunia kerja',
    'Memahami alur bisnis dunia kerja tempat PKL',
];

export default function RaporPklPrint({
    reports = [],
    kelasId = '',
    tanggalRapor = '',
    kepalaSekolah = '',
    nikyKepalaSekolah = '',
}) {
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
                    margin: 12mm 15mm;
                }
                * {
                    box-sizing: border-box;
                }
                body {
                    margin: 0;
                    background: #e2e8f0;
                    color: #000000;
                    font-family: 'Times New Roman', Times, serif;
                    font-size: 11.5pt;
                    line-height: 1.25;
                }
                #rapor-pkl-area {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    gap: 18px;
                    padding: 1rem;
                }
                .rapor-pkl-sheet {
                    width: min(210mm, calc(100vw - 2rem));
                    min-height: 273mm;
                    padding: 2mm;
                    border: 1px solid #000000;
                    background: #ffffff;
                    color: #000000;
                    font-family: 'Times New Roman', Times, serif;
                    font-size: 11.5pt;
                    line-height: 1.25;
                }
                .rapor-pkl-heading {
                    margin-bottom: 3mm;
                    text-align: center;
                }
                .rapor-pkl-school {
                    margin: 0;
                    font-size: 13pt;
                    font-weight: 700;
                }
                .rapor-pkl-tagline {
                    margin: 0;
                    font-weight: 700;
                    font-style: italic;
                }
                .rapor-pkl-term {
                    margin: 0;
                    font-weight: 700;
                }
                .rapor-pkl-identities {
                    display: grid;
                    grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
                    gap: 1mm 2mm;
                    margin-bottom: 2mm;
                }
                .rapor-pkl-identities dl {
                    display: grid;
                    grid-template-columns: 42mm 3mm minmax(0, 1fr);
                    gap: 0;
                    margin: 0;
                    line-height: 1.25;
                }
                .rapor-pkl-identities dt,
                .rapor-pkl-identities dd {
                    margin: 0;
                    overflow-wrap: anywhere;
                }
                .rapor-pkl-date-values span {
                    display: block;
                }
                .rapor-pkl-table {
                    width: 100%;
                    border-collapse: collapse;
                    table-layout: fixed;
                }
                .rapor-pkl-table th,
                .rapor-pkl-table td {
                    border: 1px solid #000000;
                    padding: 1.2mm 1.5mm;
                    vertical-align: top;
                    overflow-wrap: anywhere;
                }
                .rapor-pkl-table th {
                    text-align: center;
                }
                .rapor-pkl-learning-row {
                    height: 18mm;
                }
                .rapor-pkl-objective {
                    padding-left: 1mm !important;
                }
                .rapor-pkl-objective-layout {
                    display: flex;
                    gap: 1mm;
                }
                .rapor-pkl-objective-number {
                    flex: 0 0 5mm;
                }
                .rapor-pkl-objective-text {
                    min-width: 0;
                }
                .rapor-pkl-score {
                    text-align: center;
                    font-variant-numeric: tabular-nums;
                }
                .rapor-pkl-note-cell {
                    height: 10mm;
                    vertical-align: middle !important;
                }
                .rapor-pkl-bottom {
                    display: grid;
                    grid-template-columns: 36% minmax(0, 60%);
                    justify-content: space-between;
                    gap: 3mm 4mm;
                    margin-top: 2mm;
                }
                .rapor-pkl-section-title {
                    margin: 0;
                    border-bottom: 1px solid #000000;
                    padding: 0 1mm;
                    text-align: center;
                    font-size: 11.5pt;
                    font-weight: 700;
                    line-height: 1.1;
                }
                .rapor-pkl-absence .rapor-pkl-section-title {
                    line-height: 1;
                }
                .rapor-pkl-absence {
                    border: 1px solid #000000;
                    line-height: 1.25;
                }
                .rapor-pkl-absence-table {
                    border-collapse: collapse;
                    line-height: 1.25;
                }
                .rapor-pkl-absence-table td {
                    border-top: 0;
                    border-right: 0;
                    border-bottom: 1px solid #000000;
                    border-left: 0;
                    padding: 0 1mm;
                    vertical-align: middle;
                }
                .rapor-pkl-absence-table tr:last-child td {
                    border-bottom: 0;
                }
                .rapor-pkl-absence-label {
                    width: 55%;
                    white-space: nowrap;
                }
                .rapor-pkl-absence-colon {
                    width: 3%;
                    text-align: center;
                }
                .rapor-pkl-absence-count {
                    width: 15%;
                    text-align: center;
                }
                .rapor-pkl-absence-unit {
                    width: 22%;
                    white-space: nowrap;
                }
                .rapor-pkl-box {
                    border: 1px solid #000000;
                    overflow-wrap: anywhere;
                    height: 75px;
                }
                .rapor-pkl-homeroom-note {
                    height: auto;
                    min-height: 75px;
                }
                .rapor-pkl-box-title {
                    margin: 0;
                    border-bottom: 1px solid #000000;
                    padding: 0 1mm;
                    text-align: center;
                    font-size: 11.5pt;
                    font-weight: 700;
                    line-height: 1.1;
                }
                .rapor-pkl-box-content {
                    height: calc(100% - 23px);
                    padding: 1.5mm;
                }
                .rapor-pkl-homeroom-note .rapor-pkl-box-content {
                    height: auto;
                    min-height: 52px;
                    padding: 0 1mm;
                }
                .rapor-pkl-parent-response {
                    margin-top: 3mm;
                    height: 52px;
                }
                .rapor-pkl-parent-response .rapor-pkl-box-content {
                    height: calc(100% - 23px);
                }
                .rapor-pkl-signatures {
                    position: relative;
                    min-height: 62mm;
                    margin-top: 1mm;
                }
                .rapor-pkl-signature {
                    position: absolute;
                    width: 30%;
                    text-align: left;
                }
                .rapor-pkl-signature p {
                    margin: 0;
                }
                .rapor-pkl-parent-signature {
                    top: 3mm;
                    left: 2%;
                }
                .rapor-pkl-teacher-signature {
                    top: 0;
                    right: 2%;
                }
                .rapor-pkl-principal-signature {
                    top: 32mm;
                    left: 35%;
                }
                .rapor-pkl-name {
                    overflow-wrap: anywhere;
                }
                .rapor-pkl-signature-space {
                    height: 18mm;
                }
                .rapor-pkl-signature-line {
                    margin-top: 1mm;
                }
                .rapor-pkl-print-control {
                    position: fixed;
                    right: 1rem;
                    top: 1rem;
                    z-index: 1;
                    display: inline-flex;
                    min-height: 44px;
                    align-items: center;
                    justify-content: center;
                    gap: 0.75rem;
                }
                @media (max-width: 640px) {
                    .rapor-pkl-identities,
                    .rapor-pkl-bottom {
                        grid-template-columns: minmax(0, 1fr);
                    }
                    .rapor-pkl-identities dl {
                        grid-template-columns: 38mm 3mm minmax(0, 1fr);
                    }
                }
                @media print {
                    html,
                    body,
                    #app,
                    #rapor-pkl-area,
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
                    .rapor-pkl-print-control,
                    .dashboard-theme > header,
                    #dashboard-sidebar {
                        display: none !important;
                    }
                    #rapor-pkl-area {
                        display: block !important;
                        padding: 0 !important;
                    }
                    .rapor-pkl-sheet {
                        width: 100% !important;
                        min-height: 273mm !important;
                        margin: 0 !important;
                        padding: 2mm !important;
                        box-shadow: none !important;
                        break-inside: avoid;
                        page-break-inside: avoid;
                        break-after: page;
                        page-break-after: always;
                    }
                    .rapor-pkl-sheet:last-child {
                        break-after: auto;
                        page-break-after: auto;
                    }
                    .rapor-pkl-identities {
                        grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr) !important;
                    }
                    .rapor-pkl-bottom {
                        grid-template-columns: 36% minmax(0, 60%) !important;
                    }
                    .rapor-pkl-signatures {
                        min-height: 62mm !important;
                    }
                    .rapor-pkl-table tr {
                        break-inside: avoid;
                        page-break-inside: avoid;
                    }
                }
            `}</style>

            <div className="rapor-pkl-print-control">
                <Link
                    href={route('walikelas.rapor-pkl.index', { kelas_id: kelasId })}
                    className="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-amber-400"
                >
                    Kembali
                </Link>
                <button
                    type="button"
                    onClick={() => window.print()}
                    className="inline-flex min-h-11 items-center rounded-lg bg-brand-blue px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-navy focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2"
                >
                    Cetak / Simpan PDF
                </button>
            </div>

            <main id="rapor-pkl-area" className="print-document">
                {reports.length === 0 ? (
                    <article className="rapor-pkl-sheet">
                        <p>Tidak ada siswa aktif untuk dicetak pada kelas ini.</p>
                    </article>
                ) : reports.map((report) => (
                    <article className="rapor-pkl-sheet" key={report.siswa_id}>
                        <header className="rapor-pkl-heading">
                            <h1 className="rapor-pkl-school">SMK AL MU&apos;ALLIM KESUGIHAN</h1>
                            <p className="rapor-pkl-tagline">&quot;Berbasis Pesantren dan Digital&quot;</p>
                            <p className="rapor-pkl-term">Tahun Ajaran {report.tahun_ajaran}</p>
                        </header>

                        <section className="rapor-pkl-identities" aria-label="Identitas peserta didik dan PKL">
                            <dl>
                                <Identity label="Nama Peserta Didik" value={report.nama_lengkap} />
                                <Identity label="NISN" value={report.nisn} number />
                                <Identity label="Kelas" value={report.nama_kelas ?? report.kelas} />
                                <Identity label="Program Keahlian" value={report.program_keahlian} />
                                <Identity label="Konsentrasi Keahlian" value={report.konsentrasi_keahlian} />
                                <Identity label="Nama Pembimbing" value={report.nama_pembimbing} />
                            </dl>
                            <dl>
                                <Identity label="Tempat PKL" value={report.tempat_pkl} />
                                <dt>Tanggal PKL</dt>
                                <dd>:</dd>
                                <dd className="rapor-pkl-date-values">
                                    <span>Mulai: {formatDate(report.tanggal_mulai)}</span>
                                    <span>Selesai: {formatDate(report.tanggal_selesai)}</span>
                                </dd>
                                <Identity label="Nama Instruktur" value={report.nama_instruktur} />
                            </dl>
                        </section>

                        <table className="rapor-pkl-table">
                            <colgroup>
                                <col style={{ width: '32%' }} />
                                <col style={{ width: '55px' }} />
                                <col />
                            </colgroup>
                            <thead>
                                <tr>
                                    <th scope="col">Tujuan Pembelajaran</th>
                                    <th scope="col">Skor</th>
                                    <th scope="col">Deskripsi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {(report.tujuan_pembelajaran ?? []).map((tujuan) => (
                                    <tr className="rapor-pkl-learning-row" key={tujuan.nomor}>
                                        <td className="rapor-pkl-objective">
                                            <div className="rapor-pkl-objective-layout">
                                                <span className="rapor-pkl-objective-number">{tujuan.nomor}</span>
                                                <span className="rapor-pkl-objective-text">
                                                    {learningObjectives[tujuan.nomor - 1] ?? ''}
                                                </span>
                                            </div>
                                        </td>
                                        <td className="rapor-pkl-score">{tujuan.skor ?? ''}</td>
                                        <td>{tujuan.deskripsi ?? ''}</td>
                                    </tr>
                                ))}
                                <tr>
                                    <td className="rapor-pkl-note-cell" colSpan="3">
                                        <strong>Catatan :</strong> {report.catatan_pkl ?? ''}
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <div className="rapor-pkl-bottom">
                            <section className="rapor-pkl-absence">
                                <h2 className="rapor-pkl-section-title">Ketidakhadiran</h2>
                                <table className="rapor-pkl-table rapor-pkl-absence-table">
                                    <tbody>
                                        <AbsenceRow label="Sakit" value={report.ketidakhadiran?.sakit} />
                                        <AbsenceRow label="Ijin" value={report.ketidakhadiran?.izin} />
                                        <AbsenceRow
                                            label="Tanpa Keterangan"
                                            value={report.ketidakhadiran?.tanpa_keterangan}
                                        />
                                    </tbody>
                                </table>
                            </section>

                            <section className="rapor-pkl-box rapor-pkl-homeroom-note">
                                <h2 className="rapor-pkl-box-title">Catatan Wali Kelas</h2>
                                <div className="rapor-pkl-box-content">{report.catatan_wali_kelas ?? ''}</div>
                            </section>
                        </div>

                        <section className="rapor-pkl-box rapor-pkl-parent-response">
                            <h2 className="rapor-pkl-box-title">Tanggapan Orang Tua/Wali</h2>
                            <div className="rapor-pkl-box-content" />
                        </section>

                        <footer className="rapor-pkl-signatures">
                            <div className="rapor-pkl-signature rapor-pkl-parent-signature">
                                <p>Orang Tua/ Wali</p>
                                <div className="rapor-pkl-signature-space" />
                                <p className="rapor-pkl-signature-line">...........................</p>
                            </div>
                            <div className="rapor-pkl-signature rapor-pkl-teacher-signature">
                                <p>Kesugihan, {tanggalRapor}</p>
                                <p>Wali Kelas</p>
                                <div className="rapor-pkl-signature-space" />
                                <p>{report.wali_kelas ?? ''}</p>
                                <p>NIKY. {report.wali_niky ?? ''}</p>
                            </div>
                            <div className="rapor-pkl-signature rapor-pkl-principal-signature">
                                <p>Mengetahui,</p>
                                <p>Kepala Sekolah</p>
                                <div className="rapor-pkl-signature-space" />
                                <p className="rapor-pkl-name">{kepalaSekolah}</p>
                                <p>NIKY. {nikyKepalaSekolah}</p>
                            </div>
                        </footer>
                    </article>
                ))}
            </main>
        </>
    );
}

function AbsenceRow({ label, value }) {
    const absenceCount = Number(value ?? 0);

    return (
        <tr>
            <td className="rapor-pkl-absence-label">{label}</td>
            <td className="rapor-pkl-absence-colon">:</td>
            <td className="rapor-pkl-absence-count">{absenceCount > 0 ? absenceCount : '-'}</td>
            <td className="rapor-pkl-absence-unit">Hari</td>
        </tr>
    );
}

function Identity({ label, value, number = false }) {
    return (
        <>
            <dt>{label}</dt>
            <dd>:</dd>
            <dd className={number ? 'tabular-nums' : ''}>{value ?? ''}</dd>
        </>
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
