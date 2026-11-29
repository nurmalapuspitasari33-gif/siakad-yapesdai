import{r as l,j as e,H as h}from"./app-Cx_zOWg5.js";function o({reports:n=[],tanggalCetak:r,kepalaSekolah:s,nikyKepalaSekolah:d}){return l.useEffect(()=>{const a=window.setTimeout(()=>window.print(),500);return()=>window.clearTimeout(a)},[]),e.jsxs(e.Fragment,{children:[e.jsx(h,{title:"Cetak Rapor Kepesantrenan"}),e.jsx("style",{children:`
                @page kepesantrenan { size: A4 portrait; margin: 14mm 15mm; }
                @page { size: A4 portrait; margin: 14mm 15mm; }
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
                .report-table th, .report-table td { border: 1px solid #111827; padding: 5px 6px; vertical-align: middle; }
                .report-table th { text-align: center; font-weight: bold; }
                .center { text-align: center; }
                .description-table td:first-child { width: 23%; }
                .signature-area { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-top: auto; padding-top: 26px; }
                .signature-cell { min-height: 102px; display: grid; grid-template-rows: auto 1fr auto auto; }
                .signature-name { font-weight: bold; text-decoration: underline; }
                .principal { grid-column: 1 / -1; width: 50%; margin: 6px auto 0; min-height: 105px; }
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
                        position: static !important;
                        width: 100% !important;
                        height: auto !important;
                        overflow: visible !important;
                        page: kepesantrenan;
                    }
                    .no-print, .print-tools, header, #dashboard-sidebar { display: none !important; }
                    #print-area, #print-area * {
                        color: #111827 !important;
                        font-family: "Times New Roman", serif !important;
                        font-size: 11pt !important;
                        line-height: 1.15 !important;
                    }
                    .report-sheet {
                        display: flex !important;
                        box-sizing: border-box !important;
                        width: 180mm !important;
                        height: 269mm !important;
                        min-height: 0 !important;
                        max-height: 269mm !important;
                        max-width: 180mm !important;
                        margin: 0 !important;
                        padding: 0 !important;
                        overflow: hidden !important;
                        break-inside: avoid;
                        page-break-inside: avoid;
                        break-after: page;
                        page-break-after: always;
                    }
                    .report-sheet:last-child { break-after: auto; page-break-after: auto; }
                    .report-table tr { break-inside: avoid; page-break-inside: avoid; }
                }
            `}),e.jsx("button",{type:"button",className:"print-tools no-print",onClick:()=>window.print(),children:"Cetak / Simpan PDF"}),e.jsx("main",{id:"print-area",className:"print-document",children:n.length===0?e.jsx("p",{className:"report-sheet",children:"Tidak ada siswa aktif pada kelas ini."}):n.map(a=>e.jsx("article",{className:"report-sheet",children:e.jsxs("div",{className:"report-content",children:[e.jsxs("header",{className:"report-header",children:[e.jsx("div",{children:"LAPORAN NILAI KEPESANTRENAN PESERTA DIDIK"}),e.jsx("div",{children:"SMK AL MU'ALLIM KESUGIHAN"}),e.jsx("div",{className:"report-subtitle",children:'"Berbasis Pesantren dan Digital"'})]}),e.jsxs("div",{className:"identity",children:[e.jsx("table",{children:e.jsxs("tbody",{children:[e.jsxs("tr",{children:[e.jsx("td",{children:"Nama Peserta Didik"}),e.jsx("td",{children:":"}),e.jsx("td",{children:e.jsx("strong",{children:a.nama_lengkap})})]}),e.jsxs("tr",{children:[e.jsx("td",{children:"NISN"}),e.jsx("td",{children:":"}),e.jsx("td",{children:a.nisn||"—"})]}),e.jsxs("tr",{children:[e.jsx("td",{children:"Kelas"}),e.jsx("td",{children:":"}),e.jsx("td",{children:a.nama_kelas})]})]})}),e.jsx("table",{children:e.jsxs("tbody",{children:[e.jsxs("tr",{children:[e.jsx("td",{children:"Semester"}),e.jsx("td",{children:":"}),e.jsx("td",{children:a.semester})]}),e.jsxs("tr",{children:[e.jsx("td",{children:"Tahun Ajaran"}),e.jsx("td",{children:":"}),e.jsx("td",{children:a.tahun_ajaran})]})]})})]}),e.jsxs("table",{className:"report-table",children:[e.jsxs("thead",{children:[e.jsxs("tr",{children:[e.jsx("th",{rowSpan:"2",children:"No."}),e.jsx("th",{rowSpan:"2",children:"Mata Pelajaran"}),e.jsx("th",{rowSpan:"2",children:"KKM"}),e.jsx("th",{colSpan:"2",children:"Nilai Kepesantrenan"})]}),e.jsxs("tr",{children:[e.jsx("th",{children:"Angka"}),e.jsx("th",{children:"Huruf"})]})]}),e.jsxs("tbody",{children:[a.mata_pelajaran.map((i,t)=>e.jsxs("tr",{children:[e.jsx("td",{className:"center",children:t+1}),e.jsx("td",{children:i.nama_mapel}),e.jsx("td",{className:"center",children:i.kkm}),e.jsx("td",{className:"center",children:i.nilai??"—"}),e.jsx("td",{className:"center",children:i.huruf||"—"})]},`${i.nama_mapel}-${t}`)),a.mata_pelajaran.length===0&&e.jsx("tr",{children:e.jsx("td",{colSpan:"5",className:"center",children:"Belum ada mata pelajaran untuk tingkat ini."})})]})]}),e.jsxs("table",{className:"report-table",children:[e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{children:"No."}),e.jsx("th",{children:"Kegiatan Pengembangan Diri"}),e.jsx("th",{children:"Predikat"}),e.jsx("th",{children:"Keterangan"})]})}),e.jsx("tbody",{children:a.sholat.map((i,t)=>e.jsxs("tr",{children:[e.jsx("td",{className:"center",children:t+1}),e.jsx("td",{children:i.nama}),e.jsx("td",{className:"center",children:i.predikat}),e.jsx("td",{className:"center",children:i.keterangan})]},i.nama))})]}),e.jsxs("table",{className:"report-table description-table",children:[e.jsx("thead",{children:e.jsx("tr",{children:e.jsx("th",{colSpan:"2",children:"Akhlak dan Kepribadian"})})}),e.jsxs("tbody",{children:[e.jsxs("tr",{children:[e.jsx("td",{children:"Akhlak"}),e.jsx("td",{children:a.akhlak})]}),e.jsxs("tr",{children:[e.jsx("td",{children:"Kepribadian"}),e.jsx("td",{children:a.kepribadian})]})]})]}),e.jsxs("div",{className:"signature-area",children:[e.jsxs("div",{className:"signature-cell",children:[e.jsx("span",{children:"Orang Tua / Wali"}),e.jsx("span",{"aria-hidden":"true"}),e.jsx("span",{className:"signature-name",children:"..........................."}),e.jsx("span",{"aria-hidden":"true"})]}),e.jsxs("div",{className:"signature-cell",children:[e.jsx("span",{children:`Kesugihan, ${r}`}),e.jsx("span",{children:"Wali Kelas"}),e.jsx("span",{className:"signature-name",children:a.wali_kelas||" "}),e.jsxs("span",{children:["NIKY. ",a.wali_niky||""]})]}),e.jsxs("div",{className:"signature-cell principal",children:[e.jsxs("span",{children:["Mengetahui,",e.jsx("br",{}),"Kepala Sekolah"]}),e.jsx("span",{className:"signature-name",children:s}),e.jsxs("span",{children:["NIKY : ",d]})]})]})]})},a.siswa_id))})]})}export{o as default};
