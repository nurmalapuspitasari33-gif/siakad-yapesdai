import { Head, Link } from '@inertiajs/react';
import { useEffect } from 'react';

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
                    margin: 8mm;
                }
                * {
                    box-sizing: border-box;
                }
                body {
                    margin: 0;
                    background: #e2e8f0;
                    color: #0f172a;
                    font-family: "Times New Roman", Times, serif;
                    font-size: 12pt;
                }
                #rapor-pkl-area {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    gap: 1rem;
                    padding: 1rem;
                }
                .rapor-pkl-sheet {
                    width: min(210mm, calc(100vw - 2rem));
                    min-height: 281mm;
                    padding: 7mm;
                    background: #ffffff;
                    box-shadow: 0 1px 5px rgb(15 23 42 / 18%);
                    color: #000000;
                    font-family: "Times New Roman", Times, serif;
                    font-size: 12pt;
                    line-height: 1.15;
                }
                .rapor-pkl-heading {
                    margin-bottom: 4mm;
                    border-bottom: 2px solid #0b3b78;
                    padding-bottom: 2mm;
                    text-align: center;
                }
                .rapor-pkl-school {
                    color: #0b3b78;
                    font-size: 12pt;
                    font-weight: 700;
                }
                .rapor-pkl-tagline {
                    margin-top: 1mm;
                    font-style: italic;
                }
                .rapor-pkl-term {
                    margin-top: 1mm;
                    font-weight: 700;
                }
                .rapor-pkl-identities {
                    display: grid;
                    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
                    gap: 1mm 5mm;
                    margin-bottom: 3mm;
                }
                .rapor-pkl-identities dl {
                    display: grid;
                    grid-template-columns: 39mm 4mm minmax(0, 1fr);
                    gap: 1mm 0;
                    margin: 0;
                }
                .rapor-pkl-identities dt,
                .rapor-pkl-identities dd {
                    margin: 0;
                    overflow-wrap: anywhere;
                }
                .rapor-pkl-table {
                    width: 100%;
                    border-collapse: collapse;
                    table-layout: fixed;
                }
                .rapor-pkl-table th,
                .rapor-pkl-table td {
                    border: 1px solid #000000;
                    padding: 1.5mm 1.8mm;
                    vertical-align: top;
                    overflow-wrap: anywhere;
                }
                .rapor-pkl-table th {
                    text-align: center;
                }
                .rapor-pkl-score {
                    text-align: center;
                    font-variant-numeric: tabular-nums;
                }
                .rapor-pkl-note {
                    margin-top: 2mm;
                    min-height: 8mm;
                }
                .rapor-pkl-bottom {
                    display: grid;
                    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
                    gap: 3mm 5mm;
                    margin-top: 3mm;
                }
                .rapor-pkl-absence {
                    grid-column: 1 / -1;
                }
                .rapor-pkl-absence-table {
                    margin-top: 1mm;
                }
                .rapor-pkl-box {
                    min-height: 18mm;
                    border: 1px solid #000000;
                    padding: 1.5mm 2mm;
                    overflow-wrap: anywhere;
                }
                .rapor-pkl-box-title {
                    margin-bottom: 1mm;
                    font-weight: 700;
                }
                .rapor-pkl-signatures {
                    display: grid;
                    grid-template-columns: repeat(3, minmax(0, 1fr));
                    gap: 3mm;
                    margin-top: 5mm;
                    text-align: center;
                }
                .rapor-pkl-signature-space {
                    height: 16mm;
                }
                .rapor-pkl-name {
                    font-weight: 700;
                    text-decoration: underline;
                    overflow-wrap: anywhere;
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
                    .rapor-pkl-bottom,
                    .rapor-pkl-signatures {
                        grid-template-columns: minmax(0, 1fr);
                    }
                    .rapor-pkl-absence {
                        grid-column: auto;
                    }
                    .rapor-pkl-identities dl {
                        grid-template-columns: 34mm 4mm minmax(0, 1fr);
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
                        min-height: 281mm !important;
                        margin: 0 !important;
                        padding: 0 !important;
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
                    .rapor-pkl-school {
                        color: #000000 !important;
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
                            <p className="rapor-pkl-term">
                                RAPOR PRAKTIK KERJA LAPANGAN · Tahun Ajaran {report.tahun_ajaran}
                            </p>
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
                                <Identity
                                    label="Tanggal PKL"
                                    value={formatDateRange(report.tanggal_mulai, report.tanggal_selesai)}
                                />
                                <Identity label="Nama Instruktur" value={report.nama_instruktur} />
                            </dl>
                        </section>

                        <table className="rapor-pkl-table">
                            <colgroup>
                                <col style={{ width: '8%' }} />
                                <col style={{ width: '36%' }} />
                                <col style={{ width: '12%' }} />
                                <col style={{ width: '44%' }} />
                            </colgroup>
                            <thead>
                                <tr>
                                    <th scope="col">No</th>
                                    <th scope="col">Tujuan Pembelajaran</th>
                                    <th scope="col">Skor</th>
                                    <th scope="col">Deskripsi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {(report.tujuan_pembelajaran ?? []).map((tujuan) => (
                                    <tr key={tujuan.nomor}>
                                        <td className="rapor-pkl-score">{tujuan.nomor}</td>
                                        <td>Tujuan Pembelajaran {tujuan.nomor}</td>
                                        <td className="rapor-pkl-score">{tujuan.skor ?? ''}</td>
                                        <td>{tujuan.deskripsi ?? ''}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>

                        <p className="rapor-pkl-note"><strong>Catatan PKL:</strong> {report.catatan_pkl ?? ''}</p>

                        <div className="rapor-pkl-bottom">
                            <section className="rapor-pkl-absence">
                                <h2 className="rapor-pkl-box-title">Ketidakhadiran PKL</h2>
                                <table className="rapor-pkl-table rapor-pkl-absence-table">
                                    <thead>
                                        <tr>
                                            <th scope="col">Sakit</th>
                                            <th scope="col">Izin</th>
                                            <th scope="col">Tanpa Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td className="rapor-pkl-score">{report.ketidakhadiran?.sakit ?? 0}</td>
                                            <td className="rapor-pkl-score">{report.ketidakhadiran?.izin ?? 0}</td>
                                            <td className="rapor-pkl-score">{report.ketidakhadiran?.tanpa_keterangan ?? 0}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </section>

                            <section className="rapor-pkl-box">
                                <h2 className="rapor-pkl-box-title">Catatan Wali Kelas</h2>
                                <p>{report.catatan_wali_kelas ?? ''}</p>
                            </section>
                            <section className="rapor-pkl-box">
                                <h2 className="rapor-pkl-box-title">Tanggapan Orang Tua/Wali</h2>
                            </section>
                        </div>

                        <footer className="rapor-pkl-signatures">
                            <div>
                                <p>Orang Tua/Wali</p>
                                <div className="rapor-pkl-signature-space" />
                                <p>(&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)</p>
                            </div>
                            <div>
                                <p>Kepala Sekolah</p>
                                <div className="rapor-pkl-signature-space" />
                                <p className="rapor-pkl-name">{kepalaSekolah}</p>
                                <p>NIKY. {nikyKepalaSekolah}</p>
                            </div>
                            <div>
                                <p>Kesugihan, {tanggalRapor}</p>
                                <p>Wali Kelas</p>
                                <div className="rapor-pkl-signature-space" />
                                <p className="rapor-pkl-name">{report.wali_kelas ?? ''}</p>
                                <p>NIKY. {report.wali_niky ?? ''}</p>
                            </div>
                        </footer>
                    </article>
                ))}
            </main>
        </>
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

function formatDateRange(start, end) {
    if (!start && !end) {
        return '';
    }

    return `${formatDate(start)} sampai ${formatDate(end)}`;
}
