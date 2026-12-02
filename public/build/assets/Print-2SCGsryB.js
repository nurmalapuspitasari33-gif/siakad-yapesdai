import{r as d,j as a,H as c,L as h}from"./app-DxDOpUVY.js";const k=["Menerapkan soft skill yang dibutuhkan dalam dunia kerja","Menerapkan norma, POS dan K3LH yang ada pada dunia kerja","Menerapkan kompetensi teknis yang sudah dipelajari di sekolah dan/atau baru dipelajari pada dunia kerja","Memahami alur bisnis dunia kerja tempat PKL"];function x({reports:r=[],kelasId:n="",tanggalRapor:l="",kepalaSekolah:p="",nikyKepalaSekolah:m=""}){return d.useEffect(()=>{const e=window.setTimeout(()=>window.print(),500);return()=>window.clearTimeout(e)},[]),a.jsxs(a.Fragment,{children:[a.jsx(c,{title:"Cetak Rapor PKL"}),a.jsx("style",{children:`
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
            `}),a.jsxs("div",{className:"rapor-pkl-print-control",children:[a.jsx(h,{href:route("walikelas.rapor-pkl.index",{kelas_id:n}),className:"inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-amber-400",children:"Kembali"}),a.jsx("button",{type:"button",onClick:()=>window.print(),className:"inline-flex min-h-11 items-center rounded-lg bg-brand-blue px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-navy focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2",children:"Cetak / Simpan PDF"})]}),a.jsx("main",{id:"rapor-pkl-area",className:"print-document",children:r.length===0?a.jsx("article",{className:"rapor-pkl-sheet",children:a.jsx("p",{children:"Tidak ada siswa aktif untuk dicetak pada kelas ini."})}):r.map(e=>a.jsxs("article",{className:"rapor-pkl-sheet",children:[a.jsxs("header",{className:"rapor-pkl-heading",children:[a.jsx("h1",{className:"rapor-pkl-school",children:"SMK AL MU'ALLIM KESUGIHAN"}),a.jsx("p",{className:"rapor-pkl-tagline",children:'"Berbasis Pesantren dan Digital"'}),a.jsxs("p",{className:"rapor-pkl-term",children:["Tahun Ajaran ",e.tahun_ajaran]})]}),a.jsxs("section",{className:"rapor-pkl-identities","aria-label":"Identitas peserta didik dan PKL",children:[a.jsxs("dl",{children:[a.jsx(i,{label:"Nama Peserta Didik",value:e.nama_lengkap}),a.jsx(i,{label:"NISN",value:e.nisn,number:!0}),a.jsx(i,{label:"Kelas",value:e.nama_kelas??e.kelas}),a.jsx(i,{label:"Program Keahlian",value:e.program_keahlian}),a.jsx(i,{label:"Konsentrasi Keahlian",value:e.konsentrasi_keahlian}),a.jsx(i,{label:"Nama Pembimbing",value:e.nama_pembimbing})]}),a.jsxs("dl",{children:[a.jsx(i,{label:"Tempat PKL",value:e.tempat_pkl}),a.jsx("dt",{children:"Tanggal PKL"}),a.jsx("dd",{children:":"}),a.jsxs("dd",{className:"rapor-pkl-date-values",children:[a.jsxs("span",{children:["Mulai: ",o(e.tanggal_mulai)]}),a.jsxs("span",{children:["Selesai: ",o(e.tanggal_selesai)]})]}),a.jsx(i,{label:"Nama Instruktur",value:e.nama_instruktur})]})]}),a.jsxs("table",{className:"rapor-pkl-table",children:[a.jsxs("colgroup",{children:[a.jsx("col",{style:{width:"32%"}}),a.jsx("col",{style:{width:"55px"}}),a.jsx("col",{})]}),a.jsx("thead",{children:a.jsxs("tr",{children:[a.jsx("th",{scope:"col",children:"Tujuan Pembelajaran"}),a.jsx("th",{scope:"col",children:"Skor"}),a.jsx("th",{scope:"col",children:"Deskripsi"})]})}),a.jsxs("tbody",{children:[(e.tujuan_pembelajaran??[]).map(t=>a.jsxs("tr",{className:"rapor-pkl-learning-row",children:[a.jsx("td",{className:"rapor-pkl-objective",children:a.jsxs("div",{className:"rapor-pkl-objective-layout",children:[a.jsx("span",{className:"rapor-pkl-objective-number",children:t.nomor}),a.jsx("span",{className:"rapor-pkl-objective-text",children:k[t.nomor-1]??""})]})}),a.jsx("td",{className:"rapor-pkl-score",children:t.skor??""}),a.jsx("td",{children:t.deskripsi??""})]},t.nomor)),a.jsx("tr",{children:a.jsxs("td",{className:"rapor-pkl-note-cell",colSpan:"3",children:[a.jsx("strong",{children:"Catatan :"})," ",e.catatan_pkl??""]})})]})]}),a.jsxs("div",{className:"rapor-pkl-bottom",children:[a.jsxs("section",{className:"rapor-pkl-absence",children:[a.jsx("h2",{className:"rapor-pkl-section-title",children:"Ketidakhadiran"}),a.jsx("table",{className:"rapor-pkl-table rapor-pkl-absence-table",children:a.jsxs("tbody",{children:[a.jsx(s,{label:"Sakit",value:e.ketidakhadiran?.sakit}),a.jsx(s,{label:"Ijin",value:e.ketidakhadiran?.izin}),a.jsx(s,{label:"Tanpa Keterangan",value:e.ketidakhadiran?.tanpa_keterangan})]})})]}),a.jsxs("section",{className:"rapor-pkl-box rapor-pkl-homeroom-note",children:[a.jsx("h2",{className:"rapor-pkl-box-title",children:"Catatan Wali Kelas"}),a.jsx("div",{className:"rapor-pkl-box-content",children:e.catatan_wali_kelas??""})]})]}),a.jsxs("section",{className:"rapor-pkl-box rapor-pkl-parent-response",children:[a.jsx("h2",{className:"rapor-pkl-box-title",children:"Tanggapan Orang Tua/Wali"}),a.jsx("div",{className:"rapor-pkl-box-content"})]}),a.jsxs("footer",{className:"rapor-pkl-signatures",children:[a.jsxs("div",{className:"rapor-pkl-signature rapor-pkl-parent-signature",children:[a.jsx("p",{children:"Orang Tua/ Wali"}),a.jsx("div",{className:"rapor-pkl-signature-space"}),a.jsx("p",{className:"rapor-pkl-signature-line",children:"..........................."})]}),a.jsxs("div",{className:"rapor-pkl-signature rapor-pkl-teacher-signature",children:[a.jsxs("p",{children:["Kesugihan, ",l]}),a.jsx("p",{children:"Wali Kelas"}),a.jsx("div",{className:"rapor-pkl-signature-space"}),a.jsx("p",{children:e.wali_kelas??""}),a.jsxs("p",{children:["NIKY. ",e.wali_niky??""]})]}),a.jsxs("div",{className:"rapor-pkl-signature rapor-pkl-principal-signature",children:[a.jsx("p",{children:"Mengetahui,"}),a.jsx("p",{children:"Kepala Sekolah"}),a.jsx("div",{className:"rapor-pkl-signature-space"}),a.jsx("p",{className:"rapor-pkl-name",children:p}),a.jsxs("p",{children:["NIKY. ",m]})]})]})]},e.siswa_id))})]})}function s({label:r,value:n}){const l=Number(n??0);return a.jsxs("tr",{children:[a.jsx("td",{className:"rapor-pkl-absence-label",children:r}),a.jsx("td",{className:"rapor-pkl-absence-colon",children:":"}),a.jsx("td",{className:"rapor-pkl-absence-count",children:l>0?l:"-"}),a.jsx("td",{className:"rapor-pkl-absence-unit",children:"Hari"})]})}function i({label:r,value:n,number:l=!1}){return a.jsxs(a.Fragment,{children:[a.jsx("dt",{children:r}),a.jsx("dd",{children:":"}),a.jsx("dd",{className:l?"tabular-nums":"",children:n??""})]})}function o(r){return r?new Date(`${r}T00:00:00`).toLocaleDateString("id-ID",{day:"numeric",month:"long",year:"numeric"}):""}export{x as default};
