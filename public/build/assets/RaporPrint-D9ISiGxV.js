import{r as m,j as e,H as h}from"./app-t2PS-lqX.js";const a={fontSize:"12pt",lineHeight:1.4,color:"#000000"},l={width:"100%",borderCollapse:"collapse",tableLayout:"fixed",...a},t={padding:"4px 8px",...a};function p(n){const r=String(n??"").toLowerCase();return r.includes("genap")?"2 (Dua) / Genap":r.includes("ganjil")?"1 (Satu) / Ganjil":n||"-"}function g({reports:n=[],tanggalCetak:r,kepalaSekolah:o,nikyKepalaSekolah:c}){return m.useEffect(()=>{const i=window.setTimeout(()=>window.print(),500);return()=>window.clearTimeout(i)},[]),e.jsxs(e.Fragment,{children:[e.jsx(h,{title:"Cetak Rapor Kepesantrenan"}),e.jsx("style",{children:`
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
            `}),e.jsx("button",{type:"button",className:"print-tools no-print",onClick:()=>window.print(),children:"Cetak / Simpan PDF"}),e.jsx("main",{id:"print-area",className:"report-print-document",style:a,children:n.length===0?e.jsx("article",{className:"report-sheet",style:a,children:e.jsx("p",{style:a,children:"Tidak ada siswa aktif pada kelas ini."})}):n.map(i=>e.jsxs("article",{className:"report-sheet report-print-page",style:a,children:[e.jsxs("header",{className:"report-header",style:{...a,marginBottom:"4mm",textAlign:"center"},children:[e.jsx("div",{className:"report-title",style:{...a,fontSize:"13pt",fontWeight:700},children:"LAPORAN NILAI KEPESANTRENAN PESERTA DIDIK"}),e.jsx("div",{className:"report-title",style:{...a,fontSize:"13pt",fontWeight:700},children:"SMK AL MU'ALLIM KESUGIHAN"}),e.jsx("div",{className:"report-subtitle",style:{...a,fontSize:"12pt",fontStyle:"italic",fontWeight:700},children:'"Berbasis Pesantren dan Digital"'})]}),e.jsxs("table",{className:"identity-table identitas-table",style:{...l,marginBottom:"4mm"},children:[e.jsxs("colgroup",{children:[e.jsx("col",{style:{width:"58%"}}),e.jsx("col",{style:{width:"42%"}})]}),e.jsx("tbody",{children:e.jsxs("tr",{children:[e.jsx("td",{style:t,children:e.jsxs("table",{className:"identity-fields",style:l,children:[e.jsxs("colgroup",{children:[e.jsx("col",{style:{width:"135px"}}),e.jsx("col",{style:{width:"12px"}}),e.jsx("col",{})]}),e.jsxs("tbody",{children:[e.jsxs("tr",{children:[e.jsx("td",{className:"identity-label-left",style:t,children:"Nama Peserta Didik"}),e.jsx("td",{className:"identity-colon",style:t,children:":"}),e.jsx("td",{className:"identity-name",style:t,children:i.nama_lengkap})]}),e.jsxs("tr",{children:[e.jsx("td",{className:"identity-label-left",style:t,children:"NISN"}),e.jsx("td",{className:"identity-colon",style:t,children:":"}),e.jsx("td",{style:t,children:i.nisn||"-"})]}),e.jsxs("tr",{children:[e.jsx("td",{className:"identity-label-left",style:t,children:"Kelas"}),e.jsx("td",{className:"identity-colon",style:t,children:":"}),e.jsx("td",{style:t,children:i.nama_kelas})]})]})]})}),e.jsx("td",{style:t,children:e.jsxs("table",{className:"identity-fields",style:l,children:[e.jsxs("colgroup",{children:[e.jsx("col",{style:{width:"95px"}}),e.jsx("col",{style:{width:"12px"}}),e.jsx("col",{})]}),e.jsxs("tbody",{children:[e.jsxs("tr",{children:[e.jsx("td",{className:"identity-label-right",style:t,children:"Semester"}),e.jsx("td",{className:"identity-colon",style:t,children:":"}),e.jsx("td",{style:t,children:p(i.semester)})]}),e.jsxs("tr",{children:[e.jsx("td",{className:"identity-label-right",style:t,children:"Tahun Ajaran"}),e.jsx("td",{className:"identity-colon",style:t,children:":"}),e.jsx("td",{style:t,children:i.tahun_ajaran})]})]})]})})]})})]}),e.jsxs("table",{className:"report-table score-table",style:{...l,marginBottom:"4mm"},children:[e.jsxs("colgroup",{children:[e.jsx("col",{style:{width:"6%"}}),e.jsx("col",{style:{width:"34%"}}),e.jsx("col",{style:{width:"10%"}}),e.jsx("col",{style:{width:"12%"}}),e.jsx("col",{style:{width:"38%"}})]}),e.jsxs("thead",{children:[e.jsxs("tr",{children:[e.jsx("th",{rowSpan:"2",style:t,children:"No."}),e.jsx("th",{rowSpan:"2",style:t,children:"Mata Pelajaran"}),e.jsx("th",{rowSpan:"2",style:t,children:"KKM"}),e.jsx("th",{colSpan:"2",style:t,children:"Nilai Kepesantrenan"})]}),e.jsxs("tr",{children:[e.jsx("th",{style:t,children:"Angka"}),e.jsx("th",{style:t,children:"Huruf"})]})]}),e.jsxs("tbody",{children:[i.mata_pelajaran.map((s,d)=>e.jsxs("tr",{children:[e.jsx("td",{className:"center",style:t,children:d+1}),e.jsx("td",{className:"subject-name",style:t,children:s.nama_mapel}),e.jsx("td",{className:"center",style:t,children:s.kkm}),e.jsx("td",{className:"center",style:t,children:s.nilai??"-"}),e.jsx("td",{className:"score-word",style:t,children:s.huruf||"-"})]},`${s.nama_mapel}-${d}`)),i.mata_pelajaran.length===0&&e.jsx("tr",{children:e.jsx("td",{colSpan:"5",className:"center",style:t,children:"Belum ada mata pelajaran untuk tingkat ini."})})]})]}),e.jsxs("table",{className:"report-table development-table",style:{...l,marginBottom:"4mm"},children:[e.jsxs("colgroup",{children:[e.jsx("col",{style:{width:"6%"}}),e.jsx("col",{style:{width:"44%"}}),e.jsx("col",{style:{width:"12%"}}),e.jsx("col",{style:{width:"38%"}})]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{style:t,children:"No."}),e.jsx("th",{style:t,children:"Kegiatan Pengembangan Diri"}),e.jsx("th",{style:t,children:"Predikat"}),e.jsx("th",{style:t,children:"Keterangan"})]})}),e.jsx("tbody",{children:i.sholat.map((s,d)=>e.jsxs("tr",{children:[e.jsx("td",{className:"center",style:t,children:d+1}),e.jsx("td",{className:"development-name",style:t,children:s.nama}),e.jsx("td",{className:"grade",style:t,children:s.predikat}),e.jsx("td",{className:"center",style:t,children:s.keterangan})]},s.nama))})]}),e.jsxs("table",{className:"report-table description-table",style:{...l,marginBottom:"4mm"},children:[e.jsxs("colgroup",{children:[e.jsx("col",{style:{width:"22%"}}),e.jsx("col",{style:{width:"78%"}})]}),e.jsx("thead",{children:e.jsx("tr",{children:e.jsx("th",{colSpan:"2",style:t,children:"Akhlak dan Kepribadian"})})}),e.jsxs("tbody",{children:[e.jsxs("tr",{children:[e.jsx("td",{className:"description-label",style:t,children:"Akhlak"}),e.jsx("td",{className:"description-text",style:t,children:i.akhlak})]}),e.jsxs("tr",{children:[e.jsx("td",{className:"description-label",style:t,children:"Kepribadian"}),e.jsx("td",{className:"description-text",style:t,children:i.kepribadian})]})]})]}),e.jsxs("section",{className:"signature-area",style:{...a,marginTop:"4mm"},children:[e.jsxs("div",{className:"signature-top",children:[e.jsxs("div",{className:"signature-parent",children:[e.jsx("div",{children:"Orang Tua / Wali,"}),e.jsx("div",{className:"signature-space",style:{height:"16mm"}}),e.jsx("div",{children:"........................................"})]}),e.jsxs("div",{className:"signature-teacher",children:[e.jsx("div",{children:`Kesugihan, ${r}`}),e.jsx("div",{children:"Wali Kelas,"}),e.jsx("div",{className:"signature-space",style:{height:"16mm"}}),e.jsx("div",{className:"signature-name",children:i.wali_kelas||"-"}),e.jsxs("div",{children:["NIKY. ",i.wali_niky||"-"]})]})]}),e.jsxs("div",{className:"signature-principal",style:{...a,marginTop:"4mm",textAlign:"center"},children:[e.jsx("div",{children:"Mengetahui,"}),e.jsx("div",{children:"Kepala Sekolah"}),e.jsx("div",{className:"signature-space",style:{height:"16mm"}}),e.jsx("div",{className:"signature-name",children:o}),e.jsxs("div",{children:["NIKY : ",c]})]})]})]},i.siswa_id))})]})}export{g as default};
