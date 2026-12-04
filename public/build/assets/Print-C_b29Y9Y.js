import{r as j,j as t,H as k}from"./app-DmSxMfcu.js";const S=[{value:"senin",label:"Senin",periods:9},{value:"selasa",label:"Selasa",periods:9},{value:"rabu",label:"Rabu",periods:9},{value:"kamis",label:"Kamis",periods:9},{value:"jumat",label:"Jumat",periods:5},{value:"sabtu",label:"Sabtu",periods:9}],I=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-10.40","10.40-11.20","11.20-12.00","12.30-13.10","13.10-13.45"],M=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-11.00"],A={senin:[[1,4],[5,7],[8,9]],selasa:[[1,4],[5,7],[8,9]],rabu:[[1,4],[5,7],[8,9]],kamis:[[1,4],[5,7],[8,9]],jumat:[[1,4],[5,5]],sabtu:[[1,4],[5,7],[8,9]]},E=[{code:"PAIBP",abbreviation:"PAIBP",names:["pendidikan agama islam","pendidikan agama dan budi pekerti","paibp"]},{code:"BTQ",abbreviation:"BTQ",names:["baca tulis","btq"]},{code:"NAHWU",abbreviation:"NAHWU",names:["nahwu"]},{code:"FIQIH",abbreviation:"FIQIH",names:["fiqih","fikih"]},{code:"NU",abbreviation:"NU",names:["ke nu an","aswaja"]},{code:"PNCSL",abbreviation:"PNCSL",names:["pendidikan pancasila"]},{code:"BIND",abbreviation:"B.IND",names:["bahasa indonesia"]},{code:"BING",abbreviation:"B.ING",names:["bahasa inggris"]},{code:"BJW",abbreviation:"B.JW",names:["bahasa jawa"]},{code:"MTK",abbreviation:"MTK",names:["matematika"]},{code:"SJRH",abbreviation:"SJRH",names:["sejarah"]},{code:"PJOK",abbreviation:"PJOK",names:["jasmani","pjok","olahraga dan kesehatan"]},{code:"SRUPA",abbreviation:"S.RUPA",names:["seni rupa"]},{code:"BK",abbreviation:"BK",names:["bimbingan","bk"]},{code:"INFOR",abbreviation:"INFOR",names:["informatika"]},{code:"KKA",abbreviation:"KKA",names:["koding","kka"]},{code:"PIPAS",abbreviation:"PIPAS",names:["pipas","projek ilmu"]},{code:"DDAKL",abbreviation:"DDAKL",names:["dasar dasar akl","akuntansi dan keuangan lembaga"]},{code:"DDTF",abbreviation:"DDTF",names:["dasar dasar teknologi farmasi","dasar dasar teknik fabrikasi"]},{code:"DDTO",abbreviation:"DDTO",names:["dasar dasar teknik otomotif"]},{code:"AK",abbreviation:"AK",names:["akuntansi"]},{code:"BISDIG",abbreviation:"BISDIG",names:["bisnis digital"]},{code:"FI",abbreviation:"FI",names:["farmasi industri"]},{code:"LFARM",abbreviation:"L.FARM",names:["layanan farmasi"]},{code:"TKR",abbreviation:"TKR",names:["teknik kendaraan ringan"]},{code:"TSM",abbreviation:"TSM",names:["teknik sepeda motor"]},{code:"TLAS",abbreviation:"T.LAS",names:["teknik pengelasan"]},{code:"KIK",abbreviation:"KIK",names:["kreativitas inovasi","kik","kimia industri"]}];function b(e){return String(e??"").normalize("NFD").replace(/[\u0300-\u036f]/g,"").toLowerCase().replace(/[^a-z0-9]+/g," ").trim()}function v(e){return b(e).replace(/\s/g,"").toUpperCase()}function x(e){const a=v(e?.kode_mapel),s=b(e?.nama_mapel);return E.find(l=>v(l.code)===a||l.names.some(m=>s.includes(b(m))))?.abbreviation??e?.singkatan??e?.nama_mapel??"—"}function y(e){return String(e??"").toUpperCase()}function g(e,a,s){return`${String(e).toLowerCase()}:${a}:${s}`}function K(e){const a=String(e.hari??"").toLowerCase(),s=Number(e.jumlah_jp)||1,i=Number(e.jam_ke_mulai),l=a==="jumat"?5:9,m=i+s-1;if(!A[a]||i<1||m>l)return[];const r=[];let n=i;for(;n<=m;){const o=A[a].find(([p,c])=>n>=p&&n<=c);if(!o)return[];const d=Math.min(o[1],m);r.push({start:n,end:d,periods:Array.from({length:d-n+1},(p,c)=>n+c)}),n=d+1}return r}function P(e){const a=new Map,s=[],i=new Set;e.forEach(n=>{const o=K(n),d=String(n.hari??"").toLowerCase(),p=(d==="senin"||d==="sabtu")&&Number(n.jam_ke_mulai)===1;o.length===0||p||(i.add(n.id),o.forEach(c=>{s.push({schedule:n,segment:c}),c.periods.forEach(h=>{const f=g(n.hari,n.kelas_id,h);a.set(f,[...a.get(f)??[],n])})}))});const l=new Map,m=new Set,r=new Map;return s.forEach(({schedule:n,segment:o})=>{if(o.periods.some(c=>{const h=g(n.hari,n.kelas_id,c);return(a.get(h)??[]).length>1}))return;const p=g(n.hari,n.kelas_id,o.start);l.set(p,{schedule:n,rowSpan:o.periods.length,endsDay:o.end===(String(n.hari).toLowerCase()==="jumat"?5:9)}),o.periods.forEach(c=>{const h=g(n.hari,n.kelas_id,c);r.set(h,new Set([...r.get(h)??[],n.id])),c!==o.start&&m.add(h)})}),{occupants:a,mergedStarts:l,mergedCovered:m,mergedSchedulesBySlot:r,unmappedSchedules:e.filter(n=>!i.has(n.id))}}function w(e){return t.jsx("div",{className:"schedule-cell-content",children:e.map(a=>t.jsxs("div",{className:"schedule-entry",children:[t.jsx("strong",{children:x(a.mataPelajaran)}),t.jsx("span",{children:a.guru?.kode_guru||"—"})]},a.id))})}function u(e,a,s="",i=""){return{key:e,type:"activity",activity:a,time:s,period:i}}function T(e){const a=[],s=e.value==="jumat"?M:I;for(let i=1;i<=e.periods;i+=1){const l=s[i-1];i===1&&e.value==="senin"?a.push(u("upacara","UPACARA/PEMBINAAN KESISWAAN&BK/APEL/PEMBINAAN KESISWAAN&BK",l,i)):i===1&&e.value==="sabtu"?a.push(u("sabtu-sehat","SABTU SEHAT / MUJAHADAH",l,i)):a.push({key:`period-${i}`,type:"period",period:i,time:l}),i===4&&(a.push(u("duha","SHOLAT DUHA BERJAMAAH")),a.push(u("istirahat","ISTIRAHAT","09.40-10.00"))),i===7&&e.value!=="jumat"&&a.push(u("dzuhur","SHOLAT DZUHUR BERJAMAAH","12.00-12.30")),i===5&&e.value==="jumat"&&a.push(u("literasi","LITERASI DAN PEMBINAAN WALI KELAS"))}return a}function N({classes:e,placeholder:a="KELAS"}){return e.length===0?t.jsx("th",{className:"class-heading",children:a}):e.map(s=>t.jsx("th",{className:"class-heading",children:s.nama_kelas},s.id))}function R(){return t.jsxs("div",{className:"print-toolbar no-print",children:[t.jsx("button",{type:"button",onClick:()=>window.print(),children:"Cetak / Simpan PDF"}),t.jsx("a",{href:route("admin.jadwal.index"),children:"Kembali"})]})}function D({classes:e,scheduleGrid:a}){const s=Math.max(e.length,1);return t.jsxs("section",{className:"print-page timetable-page",children:[t.jsxs("header",{className:"print-title",children:[t.jsxs("h1",{children:["JADWAL MATA PELAJARAN SEMESTER ",y(a.semester)]}),t.jsxs("h2",{children:["TAHUN AJARAN ",a.tahunAjaran?.nama_tahun??"—"]}),t.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),t.jsxs("table",{className:"print-table timetable",children:[t.jsxs("colgroup",{children:[t.jsx("col",{className:"day-column"}),t.jsx("col",{className:"time-column"}),t.jsx("col",{className:"period-column"}),e.map(i=>t.jsx("col",{style:{width:`calc((100% - 98px) / ${Math.max(e.length,1)})`}},i.id)),e.length===0&&t.jsx("col",{})]}),t.jsx("thead",{children:t.jsxs("tr",{children:[t.jsx("th",{children:"HARI"}),t.jsx("th",{children:"WAKTU"}),t.jsx("th",{children:"JAM KE-"}),t.jsx(N,{classes:e})]})}),t.jsx("tbody",{children:S.map(i=>{const l=T(i);return l.map((m,r)=>t.jsxs("tr",{className:[r===l.length-1?"day-end":"",m.type==="activity"?`activity-row activity-${m.key}`:""].filter(Boolean).join(" "),children:[r===0&&t.jsx("th",{className:"day-name",rowSpan:l.length,children:i.label.split("").map((n,o)=>t.jsx("span",{children:n},`${n}-${o}`))}),t.jsx("td",{className:"time-cell",children:m.time}),t.jsx("td",{className:"period-cell",children:m.period}),m.type==="activity"?t.jsx("td",{className:"activity-cell",colSpan:s,children:m.activity}):(e.length?e:[{id:"empty",nama_kelas:""}]).map(n=>{const o=g(i.value,n.id,m.period);if(a.mergedCovered.has(o))return null;const d=a.mergedStarts.get(o);if(d)return t.jsx("td",{className:`subject-cell${d.endsDay?" day-end-cell":""}`,rowSpan:d.rowSpan,children:w([d.schedule])},n.id);const p=(a.occupants.get(o)??[]).filter(c=>!a.mergedSchedulesBySlot.get(o)?.has(c.id));return t.jsx("td",{className:"subject-cell",children:p.length>0&&w(p)},n.id)})]},`${i.value}-${m.key}`))})})]}),t.jsxs("footer",{className:"print-footer timetable-footer",children:[a.unmappedSchedules.length>0&&t.jsxs("p",{className:"unmapped-note",children:["Jadwal di luar kisi:"," ",a.unmappedSchedules.map(i=>`${i.hari} ${i.kelas} ${i.jam_mulai}-${i.jam_selesai} ${x(i.mataPelajaran)} ${i.guru?.kode_guru||""}`).join("; ")]}),t.jsxs("div",{className:"timetable-footer-row",children:[t.jsx("p",{className:"timetable-note",children:"NB : Melaksanakan sholat Duha 15 menit di mushola pada jam sebelum istirahat dan didampingi oleh guru mapel jam ke-4."}),t.jsxs("div",{className:"signature signature-left",children:[t.jsxs("span",{children:["Kesugihan, ",a.tanggalCetak]}),t.jsx("span",{children:"Kepala Sekolah"}),t.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})]})]})]})}function L({classes:e,guruGroups:a,totalJpPerKelas:s,totalJpKeseluruhan:i,scheduleGrid:l}){const m=Math.max(e.length,1);return t.jsxs("section",{className:"print-page assignments-page",children:[t.jsxs("header",{className:"print-title",children:[t.jsx("h1",{children:"PEMBAGIAN TUGAS MENGAJAR & DAFTAR KODE GURU"}),t.jsxs("h2",{children:["SEMESTER ",y(l.semester)," TAHUN AJARAN ",l.tahunAjaran?.nama_tahun??"—"]}),t.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),t.jsxs("table",{className:"print-table assignments-table",children:[t.jsxs("colgroup",{children:[t.jsx("col",{className:"number-column"}),t.jsx("col",{className:"teacher-column"}),t.jsx("col",{className:"code-column"}),t.jsx("col",{className:"subject-column"}),e.map(r=>t.jsx("col",{className:"class-jp-column"},r.id)),e.length===0&&t.jsx("col",{className:"class-jp-column"}),t.jsx("col",{className:"sum-column"}),t.jsx("col",{className:"teacher-total-column"})]}),t.jsx("thead",{children:t.jsxs("tr",{children:[t.jsx("th",{children:"NO"}),t.jsx("th",{children:"NAMA GURU"}),t.jsx("th",{children:"KODE"}),t.jsx("th",{children:"MATA PELAJARAN"}),t.jsx(N,{classes:e}),t.jsx("th",{children:"JML JP"}),t.jsx("th",{children:"TOTAL JP GURU"})]})}),t.jsxs("tbody",{children:[a.length===0?t.jsx("tr",{children:t.jsx("td",{colSpan:m+6,children:"Belum ada penugasan mengajar pada tahun ajaran aktif."})}):a.map((r,n)=>r.subjects.map((o,d)=>t.jsxs("tr",{children:[d===0&&t.jsxs(t.Fragment,{children:[t.jsx("td",{rowSpan:r.subjects.length,children:n+1}),t.jsx("td",{rowSpan:r.subjects.length,children:r.nama_lengkap}),t.jsx("td",{rowSpan:r.subjects.length,children:r.kode_guru||"—"})]}),t.jsx("td",{children:x(o)}),(e.length?e:[{id:"empty"}]).map(p=>t.jsx("td",{className:"numeric-cell",children:o.kelasJp[p.id]||""},p.id)),t.jsx("td",{className:"numeric-cell",children:o.totalJp}),d===0&&t.jsx("td",{className:"numeric-cell",rowSpan:r.subjects.length,children:r.totalJp})]},`${r.id}-${o.id}`))),t.jsxs("tr",{className:"total-row",children:[t.jsx("th",{colSpan:4,children:"JUMLAH"}),(e.length?e:[{id:"empty"}]).map(r=>t.jsx("th",{className:"numeric-cell",children:s[r.id]||0},r.id)),t.jsx("th",{className:"numeric-cell",children:i}),t.jsx("th",{className:"numeric-cell",children:i})]})]})]}),t.jsx("footer",{className:"print-footer assignment-footer",children:t.jsxs("div",{className:"signature",children:[t.jsxs("span",{children:["Kesugihan, ",l.tanggalCetak]}),t.jsx("span",{children:"Kepala Sekolah"}),t.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})})]})}function _({tahunAjaran:e,tanggalCetak:a,kelas:s,jadwals:i,guruGroups:l,totalJpPerKelas:m,totalJpKeseluruhan:r}){const n=j.useMemo(()=>({...P(i),tahunAjaran:e,tanggalCetak:a,semester:e?.semester}),[i,e,a]);return j.useEffect(()=>{if(!e)return;const o=window.setTimeout(()=>window.print(),500);return()=>window.clearTimeout(o)},[e]),t.jsxs("div",{className:"schedule-print-root print-area",children:[t.jsx(k,{title:"Cetak Jadwal Pelajaran"}),t.jsx("style",{children:`
                @page { size: A4 portrait; margin: 6mm; }
                .schedule-print-root {
                    background: #e2e8f0;
                    color: #000;
                    font-family: Arial, Helvetica, sans-serif;
                    min-height: 100vh;
                    padding: 18px;
                }
                .print-toolbar {
                    display: flex;
                    justify-content: center;
                    gap: 10px;
                    margin: 0 auto 16px;
                }
                .print-toolbar button, .print-toolbar a {
                    background: #fff;
                    border: 1px solid #334155;
                    border-radius: 6px;
                    color: #0f172a;
                    cursor: pointer;
                    font: 600 14px Arial, Helvetica, sans-serif;
                    padding: 9px 14px;
                    text-decoration: none;
                }
                .print-page {
                    background: #fff;
                    box-sizing: border-box;
                    display: flex;
                    flex-direction: column;
                    min-height: 283mm;
                    margin: 0 auto 18px;
                    overflow: visible;
                    padding: 0;
                    width: 194mm;
                }
                .print-title {
                    flex: 0 0 auto;
                    line-height: 1.15;
                    margin: 0 0 2mm;
                    text-align: center;
                }
                .print-title h1, .print-title h2 {
                    font-size: 9pt;
                    font-weight: 700;
                    margin: 0;
                }
                .print-title h1 { font-size: 10pt; }
                .print-table {
                    border-collapse: collapse;
                    color: #000;
                    flex: 0 0 auto;
                    font-size: 6.5pt;
                    table-layout: fixed;
                    width: 100%;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
                .print-table th, .print-table td {
                    border: 1px solid #000;
                    line-height: 1.02;
                    overflow-wrap: anywhere;
                    padding: 0.2mm 0.2mm;
                    text-align: center;
                    vertical-align: middle;
                }
                .print-table thead th {
                    background: #f1f5f9 !important;
                    font-weight: 700;
                    line-height: 0.9;
                    padding-bottom: 0.1mm;
                    padding-top: 0.1mm;
                }
                .day-column { width: 5mm; }
                .time-column { width: 54px; }
                .period-column { width: 24px; }
                .timetable .class-heading { font-size: 6.5pt; }
                .day-name {
                    font-size: 6pt;
                    font-weight: 700;
                    width: 5mm;
                    border-bottom-width: 1.5px !important;
                }
                .day-name span { display: block; line-height: 1; }
                .time-cell { white-space: nowrap; }
                .period-cell { width: 7mm; }
                .subject-cell { padding: 0.15mm !important; }
                .schedule-cell-content { display: flex; flex-direction: column; gap: 0; }
                .schedule-entry { display: flex; flex-direction: column; line-height: 0.8; }
                .schedule-entry strong, .schedule-entry span { font-size: 6.5pt; }
                .schedule-entry strong { font-weight: 700; }
                .activity-row td { font-size: 6.5pt; line-height: 0.85; padding-bottom: 0.1mm; padding-top: 0.1mm; }
                .activity-cell { font-weight: 700; letter-spacing: 0.05mm; }
                .activity-duha .activity-cell, .activity-literasi .activity-cell { padding-bottom: 0.1mm; padding-top: 0.1mm; }
                .activity-istirahat .activity-cell, .activity-dzuhur .activity-cell { padding-bottom: 0.2mm; padding-top: 0.2mm; }
                .day-end th, .day-end td, .day-end-cell { border-bottom-width: 1.5px; }
                .print-footer {
                    align-items: flex-end;
                    display: flex;
                    flex: 0 0 auto;
                    justify-content: space-between;
                    margin-top: auto;
                    padding-top: 2mm;
                }
                .timetable-footer { display: block; }
                .timetable-footer-row {
                    align-items: flex-end;
                    display: flex;
                    justify-content: space-between;
                }
                .timetable-note { font-size: 6.1pt; line-height: 1.15; margin: 0; max-width: 65%; }
                .unmapped-note { font-size: 5.8pt; margin: 0 0 1mm; }
                .signature { display: flex; flex-direction: column; font-size: 6.5pt; gap: 1mm; min-width: 48mm; text-align: center; }
                .signature strong { margin-top: 6mm; text-decoration: underline; }
                .signature-left { margin-left: auto; }
                .assignments-table { font-size: 6.5pt; }
                .assignments-table th, .assignments-table td { padding: 0.35mm 0.2mm; }
                .number-column { width: 4%; }
                .teacher-column { width: 15%; }
                .code-column { width: 6%; }
                .subject-column { width: 13%; }
                .class-jp-column { width: ${Math.max(3,50/Math.max(s.length,1))}%; }
                .sum-column, .teacher-total-column { width: 6%; }
                .assignments-table .class-heading { font-size: 5.3pt; height: auto; }
                .numeric-cell { white-space: nowrap; }
                .total-row th { background: #e2e8f0 !important; font-weight: 700; }
                .assignment-footer { justify-content: flex-end; }
                @media print {
                    html, body, #app { height: auto !important; overflow: visible !important; background: #fff !important; margin: 0 !important; min-height: 0 !important; }
                    .schedule-print-root { background: #fff !important; height: auto !important; min-height: 0 !important; overflow: visible !important; padding: 0 !important; }
                    .print-page {
                        display: flex !important;
                        height: auto !important;
                        min-height: 285mm !important;
                        margin: 0 !important;
                        overflow: visible !important;
                        width: 100% !important;
                    }
                    .schedule-print-root .print-table {
                        min-width: 0 !important;
                        width: 100% !important;
                        table-layout: fixed !important;
                    }
                    .schedule-print-root .print-table th,
                    .schedule-print-root .print-table td {
                        box-sizing: border-box;
                        border: 1px solid #000 !important;
                        font-size: 6.5pt !important;
                        line-height: 1 !important;
                        padding: 0.15mm 0.2mm !important;
                        text-align: center !important;
                        vertical-align: middle !important;
                    }
                    .timetable { table-layout: fixed !important; width: 100% !important; }
                    .day-column { width: 20px; }
                    .time-column { width: 54px; }
                    .period-column { width: 24px; }
                    .day-name { font-size: 6.5pt; white-space: nowrap; }
                    .time-cell { font-size: 6pt; white-space: nowrap; text-align: center; }
                    .period-cell { font-size: 6.5pt; text-align: center; }
                    .timetable .class-heading,
                    .timetable .subject-cell {
                        font-size: 6.5pt;
                        line-height: 1.15;
                        padding: 0.15mm 0.2mm;
                        text-align: center;
                    }
                    .timetable .class-heading {
                        letter-spacing: 0 !important;
                        white-space: normal !important;
                        overflow-wrap: anywhere;
                    }
                    .timetable tbody tr:not(.activity-row) { height: 13px !important; }
                    .timetable .activity-row { height: 8px !important; }
                    .schedule-entry,
                    .schedule-entry strong,
                    .schedule-entry span {
                        font-size: 6.5pt !important;
                        line-height: 0.8 !important;
                    }
                    .activity-row td {
                        font-size: 6pt !important;
                        line-height: 1 !important;
                        padding: 0 !important;
                    }
                    .print-title { margin-bottom: 1mm; }
                    .print-footer { padding-top: 1mm; }
                    .print-area * { opacity: 1 !important; visibility: visible !important; position: static !important; }
                    .print-area > .print-page { width: 100% !important; }
                    .assignments-table th,
                    .assignments-table td {
                        font-size: 5.5pt !important;
                        line-height: 1.05 !important;
                        padding: 0.2mm 0.15mm !important;
                    }
                    .assignments-table .class-heading {
                        font-size: 4.8pt !important;
                        height: auto !important;
                        line-height: 1 !important;
                        padding: 0.5mm 0.2mm !important;
                        white-space: normal !important;
                    }
                    .assignments-table tbody tr {
                        break-inside: avoid;
                        page-break-inside: avoid;
                    }
                    .print-page {
                        break-after: page;
                        page-break-after: always;
                    }
                    .assignments-page {
                        break-before: auto;
                        break-after: auto;
                        page-break-after: auto;
                    }
                    .print-table { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                }
            `}),t.jsx(R,{}),t.jsx(D,{classes:s,scheduleGrid:n}),t.jsx(L,{classes:s,guruGroups:l,totalJpPerKelas:m,totalJpKeseluruhan:r,scheduleGrid:n})]})}export{_ as default};
