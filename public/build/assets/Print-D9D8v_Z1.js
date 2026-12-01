import{r as m,j as a,H as d,L as c}from"./app-D2sCuK7w.js";function k({reports:r=[],kelasId:l="",tanggalRapor:s="",kepalaSekolah:o="",nikyKepalaSekolah:p=""}){return m.useEffect(()=>{const e=window.setTimeout(()=>window.print(),500);return()=>window.clearTimeout(e)},[]),a.jsxs(a.Fragment,{children:[a.jsx(d,{title:"Cetak Rapor PKL"}),a.jsx("style",{children:`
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
            `}),a.jsxs("div",{className:"rapor-pkl-print-control",children:[a.jsx(c,{href:route("walikelas.rapor-pkl.index",{kelas_id:l}),className:"inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-amber-400",children:"Kembali"}),a.jsx("button",{type:"button",onClick:()=>window.print(),className:"inline-flex min-h-11 items-center rounded-lg bg-brand-blue px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-navy focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2",children:"Cetak / Simpan PDF"})]}),a.jsx("main",{id:"rapor-pkl-area",className:"print-document",children:r.length===0?a.jsx("article",{className:"rapor-pkl-sheet",children:a.jsx("p",{children:"Tidak ada siswa aktif untuk dicetak pada kelas ini."})}):r.map(e=>a.jsxs("article",{className:"rapor-pkl-sheet",children:[a.jsxs("header",{className:"rapor-pkl-heading",children:[a.jsx("h1",{className:"rapor-pkl-school",children:"SMK AL MU'ALLIM KESUGIHAN"}),a.jsx("p",{className:"rapor-pkl-tagline",children:'"Berbasis Pesantren dan Digital"'}),a.jsxs("p",{className:"rapor-pkl-term",children:["RAPOR PRAKTIK KERJA LAPANGAN · Tahun Ajaran ",e.tahun_ajaran]})]}),a.jsxs("section",{className:"rapor-pkl-identities","aria-label":"Identitas peserta didik dan PKL",children:[a.jsxs("dl",{children:[a.jsx(i,{label:"Nama Peserta Didik",value:e.nama_lengkap}),a.jsx(i,{label:"NISN",value:e.nisn,number:!0}),a.jsx(i,{label:"Kelas",value:e.nama_kelas??e.kelas}),a.jsx(i,{label:"Program Keahlian",value:e.program_keahlian}),a.jsx(i,{label:"Konsentrasi Keahlian",value:e.konsentrasi_keahlian}),a.jsx(i,{label:"Nama Pembimbing",value:e.nama_pembimbing})]}),a.jsxs("dl",{children:[a.jsx(i,{label:"Tempat PKL",value:e.tempat_pkl}),a.jsx(i,{label:"Tanggal PKL",value:h(e.tanggal_mulai,e.tanggal_selesai)}),a.jsx(i,{label:"Nama Instruktur",value:e.nama_instruktur})]})]}),a.jsxs("table",{className:"rapor-pkl-table",children:[a.jsxs("colgroup",{children:[a.jsx("col",{style:{width:"8%"}}),a.jsx("col",{style:{width:"36%"}}),a.jsx("col",{style:{width:"12%"}}),a.jsx("col",{style:{width:"44%"}})]}),a.jsx("thead",{children:a.jsxs("tr",{children:[a.jsx("th",{scope:"col",children:"No"}),a.jsx("th",{scope:"col",children:"Tujuan Pembelajaran"}),a.jsx("th",{scope:"col",children:"Skor"}),a.jsx("th",{scope:"col",children:"Deskripsi"})]})}),a.jsx("tbody",{children:(e.tujuan_pembelajaran??[]).map(n=>a.jsxs("tr",{children:[a.jsx("td",{className:"rapor-pkl-score",children:n.nomor}),a.jsxs("td",{children:["Tujuan Pembelajaran ",n.nomor]}),a.jsx("td",{className:"rapor-pkl-score",children:n.skor??""}),a.jsx("td",{children:n.deskripsi??""})]},n.nomor))})]}),a.jsxs("p",{className:"rapor-pkl-note",children:[a.jsx("strong",{children:"Catatan PKL:"})," ",e.catatan_pkl??""]}),a.jsxs("div",{className:"rapor-pkl-bottom",children:[a.jsxs("section",{className:"rapor-pkl-absence",children:[a.jsx("h2",{className:"rapor-pkl-box-title",children:"Ketidakhadiran PKL"}),a.jsxs("table",{className:"rapor-pkl-table rapor-pkl-absence-table",children:[a.jsx("thead",{children:a.jsxs("tr",{children:[a.jsx("th",{scope:"col",children:"Sakit"}),a.jsx("th",{scope:"col",children:"Izin"}),a.jsx("th",{scope:"col",children:"Tanpa Keterangan"})]})}),a.jsx("tbody",{children:a.jsxs("tr",{children:[a.jsx("td",{className:"rapor-pkl-score",children:e.ketidakhadiran?.sakit??0}),a.jsx("td",{className:"rapor-pkl-score",children:e.ketidakhadiran?.izin??0}),a.jsx("td",{className:"rapor-pkl-score",children:e.ketidakhadiran?.tanpa_keterangan??0})]})})]})]}),a.jsxs("section",{className:"rapor-pkl-box",children:[a.jsx("h2",{className:"rapor-pkl-box-title",children:"Catatan Wali Kelas"}),a.jsx("p",{children:e.catatan_wali_kelas??""})]}),a.jsx("section",{className:"rapor-pkl-box",children:a.jsx("h2",{className:"rapor-pkl-box-title",children:"Tanggapan Orang Tua/Wali"})})]}),a.jsxs("footer",{className:"rapor-pkl-signatures",children:[a.jsxs("div",{children:[a.jsx("p",{children:"Orang Tua/Wali"}),a.jsx("div",{className:"rapor-pkl-signature-space"}),a.jsx("p",{children:"(               )"})]}),a.jsxs("div",{children:[a.jsx("p",{children:"Kepala Sekolah"}),a.jsx("div",{className:"rapor-pkl-signature-space"}),a.jsx("p",{className:"rapor-pkl-name",children:o}),a.jsxs("p",{children:["NIKY. ",p]})]}),a.jsxs("div",{children:[a.jsxs("p",{children:["Kesugihan, ",s]}),a.jsx("p",{children:"Wali Kelas"}),a.jsx("div",{className:"rapor-pkl-signature-space"}),a.jsx("p",{className:"rapor-pkl-name",children:e.wali_kelas??""}),a.jsxs("p",{children:["NIKY. ",e.wali_niky??""]})]})]})]},e.siswa_id))})]})}function i({label:r,value:l,number:s=!1}){return a.jsxs(a.Fragment,{children:[a.jsx("dt",{children:r}),a.jsx("dd",{children:":"}),a.jsx("dd",{className:s?"tabular-nums":"",children:l??""})]})}function t(r){return r?new Date(`${r}T00:00:00`).toLocaleDateString("id-ID",{day:"numeric",month:"long",year:"numeric"}):""}function h(r,l){return!r&&!l?"":`${t(r)} sampai ${t(l)}`}export{k as default};
