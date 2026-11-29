import{r as l,j as e,H as o}from"./app-D0WRlQ6E.js";function c({reports:i=[],tanggalCetak:n,kepalaSekolah:s,nikyKepalaSekolah:d}){return l.useEffect(()=>{const t=window.setTimeout(()=>window.print(),500);return()=>window.clearTimeout(t)},[]),e.jsxs(e.Fragment,{children:[e.jsx(o,{title:"Cetak Rapor Kepesantrenan"}),e.jsx("style",{children:`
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
            `}),e.jsx("button",{type:"button",className:"print-tools no-print",onClick:()=>window.print(),children:"Cetak / Simpan PDF"}),e.jsx("main",{id:"print-area",className:"print-document report-print-document",children:i.length===0?e.jsx("p",{className:"report-sheet",children:"Tidak ada siswa aktif pada kelas ini."}):i.map(t=>e.jsx("article",{className:"report-sheet report-print-page",children:e.jsxs("div",{className:"report-content",children:[e.jsxs("header",{className:"report-header",children:[e.jsx("div",{children:"LAPORAN NILAI KEPESANTRENAN PESERTA DIDIK"}),e.jsx("div",{children:"SMK AL MU'ALLIM KESUGIHAN"}),e.jsx("div",{className:"report-subtitle",children:'"Berbasis Pesantren dan Digital"'})]}),e.jsxs("div",{className:"identity",children:[e.jsx("table",{children:e.jsxs("tbody",{children:[e.jsxs("tr",{children:[e.jsx("td",{children:"Nama Peserta Didik"}),e.jsx("td",{children:":"}),e.jsx("td",{children:e.jsx("strong",{children:t.nama_lengkap})})]}),e.jsxs("tr",{children:[e.jsx("td",{children:"NISN"}),e.jsx("td",{children:":"}),e.jsx("td",{children:t.nisn||"—"})]}),e.jsxs("tr",{children:[e.jsx("td",{children:"Kelas"}),e.jsx("td",{children:":"}),e.jsx("td",{children:t.nama_kelas})]})]})}),e.jsx("table",{children:e.jsxs("tbody",{children:[e.jsxs("tr",{children:[e.jsx("td",{children:"Semester"}),e.jsx("td",{children:":"}),e.jsx("td",{children:t.semester})]}),e.jsxs("tr",{children:[e.jsx("td",{children:"Tahun Ajaran"}),e.jsx("td",{children:":"}),e.jsx("td",{children:t.tahun_ajaran})]})]})})]}),e.jsxs("table",{className:"report-table",children:[e.jsxs("thead",{children:[e.jsxs("tr",{children:[e.jsx("th",{rowSpan:"2",children:"No."}),e.jsx("th",{rowSpan:"2",children:"Mata Pelajaran"}),e.jsx("th",{rowSpan:"2",children:"KKM"}),e.jsx("th",{colSpan:"2",children:"Nilai Kepesantrenan"})]}),e.jsxs("tr",{children:[e.jsx("th",{children:"Angka"}),e.jsx("th",{children:"Huruf"})]})]}),e.jsxs("tbody",{children:[t.mata_pelajaran.map((a,r)=>e.jsxs("tr",{children:[e.jsx("td",{className:"center",children:r+1}),e.jsx("td",{children:a.nama_mapel}),e.jsx("td",{className:"center",children:a.kkm}),e.jsx("td",{className:"center",children:a.nilai??"—"}),e.jsx("td",{className:"center",children:a.huruf||"—"})]},`${a.nama_mapel}-${r}`)),t.mata_pelajaran.length===0&&e.jsx("tr",{children:e.jsx("td",{colSpan:"5",className:"center",children:"Belum ada mata pelajaran untuk tingkat ini."})})]})]}),e.jsxs("table",{className:"report-table",children:[e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{children:"No."}),e.jsx("th",{children:"Kegiatan Pengembangan Diri"}),e.jsx("th",{children:"Predikat"}),e.jsx("th",{children:"Keterangan"})]})}),e.jsx("tbody",{children:t.sholat.map((a,r)=>e.jsxs("tr",{children:[e.jsx("td",{className:"center",children:r+1}),e.jsx("td",{children:a.nama}),e.jsx("td",{className:"center",children:a.predikat}),e.jsx("td",{className:"center",children:a.keterangan})]},a.nama))})]}),e.jsxs("table",{className:"report-table description-table",children:[e.jsx("thead",{children:e.jsx("tr",{children:e.jsx("th",{colSpan:"2",children:"Akhlak dan Kepribadian"})})}),e.jsxs("tbody",{children:[e.jsxs("tr",{children:[e.jsx("td",{children:"Akhlak"}),e.jsx("td",{children:t.akhlak})]}),e.jsxs("tr",{children:[e.jsx("td",{children:"Kepribadian"}),e.jsx("td",{children:t.kepribadian})]})]})]}),e.jsx("table",{className:"report-table report-signatures",children:e.jsxs("tbody",{children:[e.jsxs("tr",{children:[e.jsxs("td",{className:"report-signature-parent",children:[e.jsx("p",{children:"Orang Tua / Wali,"}),e.jsx("div",{className:"report-signature-space"}),e.jsx("div",{className:"report-signature-rule"})]}),e.jsxs("td",{className:"report-signature-teacher",children:[e.jsx("p",{children:`Kesugihan, ${n}`}),e.jsx("p",{children:"Wali Kelas,"}),e.jsx("div",{className:"report-signature-space"}),e.jsx("p",{className:"report-signature-name",children:t.wali_kelas||"—"}),e.jsxs("p",{children:["NIKY. ",t.wali_niky||"—"]})]})]}),e.jsx("tr",{children:e.jsxs("td",{colSpan:"2",className:"report-signature-principal",children:[e.jsx("p",{children:"Mengetahui,"}),e.jsx("p",{children:"Kepala Sekolah"}),e.jsx("div",{className:"report-signature-space"}),e.jsx("p",{className:"report-signature-name",children:s}),e.jsxs("p",{children:["NIKY. ",d]})]})})]})})]})},t.siswa_id))})]})}export{c as default};
