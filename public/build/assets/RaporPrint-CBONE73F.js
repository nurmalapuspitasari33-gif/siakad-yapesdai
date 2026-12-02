import{r as d,j as e,H as o}from"./app-DxDOpUVY.js";function c(a){const n=String(a??"").toLowerCase();return n.includes("genap")?"2 (Dua) / Genap":n.includes("ganjil")?"1 (Satu) / Ganjil":a||"-"}function h({reports:a=[],tanggalCetak:n,kepalaSekolah:s,nikyKepalaSekolah:l}){return d.useEffect(()=>{const t=window.setTimeout(()=>window.print(),500);return()=>window.clearTimeout(t)},[]),e.jsxs(e.Fragment,{children:[e.jsx(o,{title:"Cetak Rapor Kepesantrenan"}),e.jsx("style",{children:`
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
                    font-size: 11pt;
                    line-height: 1.35;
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
                    font-size: 11pt;
                    line-height: 1.35;
                }
                .report-header {
                    margin-bottom: 16px;
                    text-align: center;
                    line-height: 1.25;
                }
                .report-title {
                    font-size: 12.5pt;
                    font-weight: 700;
                }
                .report-subtitle {
                    font-size: 11pt;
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
                    margin-bottom: 12px;
                }
                .identity-table > tbody > tr > td {
                    padding: 0;
                    vertical-align: top;
                }
                .identitas-table,
                .identitas-table tr,
                .identitas-table td {
                    border: none !important;
                    padding: 1px 0 !important;
                    margin: 0 !important;
                    line-height: 1.2 !important;
                    height: auto !important;
                }
                .identitas-table {
                    margin-bottom: 12px !important;
                }
                .identity-fields td {
                    padding: 1.5px 0;
                    line-height: 1.25;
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
                    padding: 5px 6px;
                    vertical-align: middle;
                }
                .report-table th {
                    font-weight: 700;
                    text-align: center;
                }
                .score-table,
                .development-table {
                    margin-bottom: 12px;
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
                    margin-bottom: 20px;
                }
                .description-label {
                    width: 22%;
                    padding-left: 8px !important;
                    text-align: left;
                }
                .description-text {
                    width: 78%;
                    padding: 6px 8px !important;
                    line-height: 1.35;
                    text-align: left;
                }
                .signature-area {
                    margin-top: 24px;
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
                    height: 58px;
                }
                .signature-name {
                    font-weight: 700;
                    text-decoration: underline;
                }
                .signature-principal {
                    margin-top: 16px;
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
                        font-size: 11pt !important;
                        line-height: 1.35 !important;
                    }
                    #print-area .report-title {
                        font-size: 12.5pt !important;
                        font-weight: 700 !important;
                    }
                    #print-area .report-subtitle {
                        font-size: 11pt !important;
                        font-style: italic !important;
                        font-weight: 700 !important;
                    }
                    #print-area .identity-fields td {
                        line-height: 1.25 !important;
                    }
                    #print-area .identitas-table,
                    #print-area .identitas-table tr,
                    #print-area .identitas-table td {
                        border: none !important;
                        padding: 1px 0 !important;
                        margin: 0 !important;
                        line-height: 1.2 !important;
                        height: auto !important;
                    }
                    #print-area .identitas-table {
                        margin-bottom: 12px !important;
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
            `}),e.jsx("button",{type:"button",className:"print-tools no-print",onClick:()=>window.print(),children:"Cetak / Simpan PDF"}),e.jsx("main",{id:"print-area",className:"print-document report-print-document",children:a.length===0?e.jsx("article",{className:"report-sheet",children:e.jsx("p",{children:"Tidak ada siswa aktif pada kelas ini."})}):a.map(t=>e.jsxs("article",{className:"report-sheet report-print-page",children:[e.jsxs("header",{className:"report-header",children:[e.jsx("div",{className:"report-title",children:"LAPORAN NILAI KEPESANTRENAN PESERTA DIDIK"}),e.jsx("div",{className:"report-title",children:"SMK AL MU'ALLIM KESUGIHAN"}),e.jsx("div",{className:"report-subtitle",children:'"Berbasis Pesantren dan Digital"'})]}),e.jsxs("table",{className:"identity-table identitas-table w-full border-collapse mb-3",children:[e.jsxs("colgroup",{children:[e.jsx("col",{style:{width:"58%"}}),e.jsx("col",{style:{width:"42%"}})]}),e.jsx("tbody",{children:e.jsxs("tr",{children:[e.jsx("td",{children:e.jsxs("table",{className:"identity-fields",children:[e.jsxs("colgroup",{children:[e.jsx("col",{style:{width:"135px"}}),e.jsx("col",{style:{width:"12px"}}),e.jsx("col",{})]}),e.jsxs("tbody",{children:[e.jsxs("tr",{children:[e.jsx("td",{className:"identity-label-left",children:"Nama Peserta Didik"}),e.jsx("td",{className:"identity-colon",children:":"}),e.jsx("td",{className:"identity-name",children:t.nama_lengkap})]}),e.jsxs("tr",{children:[e.jsx("td",{className:"identity-label-left",children:"NISN"}),e.jsx("td",{className:"identity-colon",children:":"}),e.jsx("td",{children:t.nisn||"-"})]}),e.jsxs("tr",{children:[e.jsx("td",{className:"identity-label-left",children:"Kelas"}),e.jsx("td",{className:"identity-colon",children:":"}),e.jsx("td",{children:t.nama_kelas})]})]})]})}),e.jsx("td",{children:e.jsxs("table",{className:"identity-fields",children:[e.jsxs("colgroup",{children:[e.jsx("col",{style:{width:"95px"}}),e.jsx("col",{style:{width:"12px"}}),e.jsx("col",{})]}),e.jsxs("tbody",{children:[e.jsxs("tr",{children:[e.jsx("td",{className:"identity-label-right",children:"Semester"}),e.jsx("td",{className:"identity-colon",children:":"}),e.jsx("td",{children:c(t.semester)})]}),e.jsxs("tr",{children:[e.jsx("td",{className:"identity-label-right",children:"Tahun Ajaran"}),e.jsx("td",{className:"identity-colon",children:":"}),e.jsx("td",{children:t.tahun_ajaran})]})]})]})})]})})]}),e.jsxs("table",{className:"report-table score-table",children:[e.jsxs("colgroup",{children:[e.jsx("col",{style:{width:"6%"}}),e.jsx("col",{style:{width:"34%"}}),e.jsx("col",{style:{width:"10%"}}),e.jsx("col",{style:{width:"12%"}}),e.jsx("col",{style:{width:"38%"}})]}),e.jsxs("thead",{children:[e.jsxs("tr",{children:[e.jsx("th",{rowSpan:"2",children:"No."}),e.jsx("th",{rowSpan:"2",children:"Mata Pelajaran"}),e.jsx("th",{rowSpan:"2",children:"KKM"}),e.jsx("th",{colSpan:"2",children:"Nilai Kepesantrenan"})]}),e.jsxs("tr",{children:[e.jsx("th",{children:"Angka"}),e.jsx("th",{children:"Huruf"})]})]}),e.jsxs("tbody",{children:[t.mata_pelajaran.map((i,r)=>e.jsxs("tr",{children:[e.jsx("td",{className:"center",children:r+1}),e.jsx("td",{className:"subject-name",children:i.nama_mapel}),e.jsx("td",{className:"center",children:i.kkm}),e.jsx("td",{className:"center",children:i.nilai??"-"}),e.jsx("td",{className:"score-word",children:i.huruf||"-"})]},`${i.nama_mapel}-${r}`)),t.mata_pelajaran.length===0&&e.jsx("tr",{children:e.jsx("td",{colSpan:"5",className:"center",children:"Belum ada mata pelajaran untuk tingkat ini."})})]})]}),e.jsxs("table",{className:"report-table development-table",children:[e.jsxs("colgroup",{children:[e.jsx("col",{style:{width:"6%"}}),e.jsx("col",{style:{width:"44%"}}),e.jsx("col",{style:{width:"12%"}}),e.jsx("col",{style:{width:"38%"}})]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{children:"No."}),e.jsx("th",{children:"Kegiatan Pengembangan Diri"}),e.jsx("th",{children:"Predikat"}),e.jsx("th",{children:"Keterangan"})]})}),e.jsx("tbody",{children:t.sholat.map((i,r)=>e.jsxs("tr",{children:[e.jsx("td",{className:"center",children:r+1}),e.jsx("td",{className:"development-name",children:i.nama}),e.jsx("td",{className:"grade",children:i.predikat}),e.jsx("td",{className:"center",children:i.keterangan})]},i.nama))})]}),e.jsxs("table",{className:"report-table description-table",children:[e.jsxs("colgroup",{children:[e.jsx("col",{style:{width:"22%"}}),e.jsx("col",{style:{width:"78%"}})]}),e.jsx("thead",{children:e.jsx("tr",{children:e.jsx("th",{colSpan:"2",children:"Akhlak dan Kepribadian"})})}),e.jsxs("tbody",{children:[e.jsxs("tr",{children:[e.jsx("td",{className:"description-label",children:"Akhlak"}),e.jsx("td",{className:"description-text",children:t.akhlak})]}),e.jsxs("tr",{children:[e.jsx("td",{className:"description-label",children:"Kepribadian"}),e.jsx("td",{className:"description-text",children:t.kepribadian})]})]})]}),e.jsxs("section",{className:"signature-area",children:[e.jsxs("div",{className:"signature-top",children:[e.jsxs("div",{className:"signature-parent",children:[e.jsx("div",{children:"Orang Tua / Wali,"}),e.jsx("div",{className:"signature-space"}),e.jsx("div",{children:"........................................"})]}),e.jsxs("div",{className:"signature-teacher",children:[e.jsx("div",{children:`Kesugihan, ${n}`}),e.jsx("div",{children:"Wali Kelas,"}),e.jsx("div",{className:"signature-space"}),e.jsx("div",{className:"signature-name",children:t.wali_kelas||"-"}),e.jsxs("div",{children:["NIKY. ",t.wali_niky||"-"]})]})]}),e.jsxs("div",{className:"signature-principal",children:[e.jsx("div",{children:"Mengetahui,"}),e.jsx("div",{children:"Kepala Sekolah"}),e.jsx("div",{className:"signature-space"}),e.jsx("div",{className:"signature-name",children:s}),e.jsxs("div",{children:["NIKY : ",l]})]})]})]},t.siswa_id))})]})}export{h as default};
