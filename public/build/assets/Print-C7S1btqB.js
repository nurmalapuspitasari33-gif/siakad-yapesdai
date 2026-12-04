import{r as j,j as e,H as S}from"./app-Cmk3NXLT.js";const k=[{value:"senin",label:"Senin",periods:9},{value:"selasa",label:"Selasa",periods:9},{value:"rabu",label:"Rabu",periods:9},{value:"kamis",label:"Kamis",periods:9},{value:"jumat",label:"Jumat",periods:5},{value:"sabtu",label:"Sabtu",periods:9}],I=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-10.40","10.40-11.20","11.20-12.00","12.30-13.10","13.10-13.45"],M=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-11.00"],A={senin:[[1,4],[5,7],[8,9]],selasa:[[1,4],[5,7],[8,9]],rabu:[[1,4],[5,7],[8,9]],kamis:[[1,4],[5,7],[8,9]],jumat:[[1,4],[5,5]],sabtu:[[1,4],[5,7],[8,9]]},E=[{code:"PAIBP",abbreviation:"PAIBP",names:["pendidikan agama islam","pendidikan agama dan budi pekerti","paibp"]},{code:"BTQ",abbreviation:"BTQ",names:["baca tulis","btq"]},{code:"NAHWU",abbreviation:"NAHWU",names:["nahwu"]},{code:"FIQIH",abbreviation:"FIQIH",names:["fiqih","fikih"]},{code:"NU",abbreviation:"NU",names:["ke nu an","aswaja"]},{code:"PNCSL",abbreviation:"PNCSL",names:["pendidikan pancasila"]},{code:"BIND",abbreviation:"B.IND",names:["bahasa indonesia"]},{code:"BING",abbreviation:"B.ING",names:["bahasa inggris"]},{code:"BJW",abbreviation:"B.JW",names:["bahasa jawa"]},{code:"MTK",abbreviation:"MTK",names:["matematika"]},{code:"SJRH",abbreviation:"SJRH",names:["sejarah"]},{code:"PJOK",abbreviation:"PJOK",names:["jasmani","pjok","olahraga dan kesehatan"]},{code:"SRUPA",abbreviation:"S.RUPA",names:["seni rupa"]},{code:"BK",abbreviation:"BK",names:["bimbingan","bk"]},{code:"INFOR",abbreviation:"INFOR",names:["informatika"]},{code:"KKA",abbreviation:"KKA",names:["koding","kka"]},{code:"PIPAS",abbreviation:"PIPAS",names:["pipas","projek ilmu"]},{code:"DDAKL",abbreviation:"DDAKL",names:["dasar dasar akl","akuntansi dan keuangan lembaga"]},{code:"DDTF",abbreviation:"DDTF",names:["dasar dasar teknologi farmasi","dasar dasar teknik fabrikasi"]},{code:"DDTO",abbreviation:"DDTO",names:["dasar dasar teknik otomotif"]},{code:"AK",abbreviation:"AK",names:["akuntansi"]},{code:"BISDIG",abbreviation:"BISDIG",names:["bisnis digital"]},{code:"FI",abbreviation:"FI",names:["farmasi industri"]},{code:"LFARM",abbreviation:"L.FARM",names:["layanan farmasi"]},{code:"TKR",abbreviation:"TKR",names:["teknik kendaraan ringan"]},{code:"TSM",abbreviation:"TSM",names:["teknik sepeda motor"]},{code:"TLAS",abbreviation:"T.LAS",names:["teknik pengelasan"]},{code:"KIK",abbreviation:"KIK",names:["kreativitas inovasi","kik","kimia industri"]}];function g(t){return String(t??"").normalize("NFD").replace(/[\u0300-\u036f]/g,"").toLowerCase().replace(/[^a-z0-9]+/g," ").trim()}function v(t){return g(t).replace(/\s/g,"").toUpperCase()}function x(t){const a=v(t?.kode_mapel),o=g(t?.nama_mapel);return E.find(l=>v(l.code)===a||l.names.some(c=>o.includes(g(c))))?.abbreviation??t?.singkatan??t?.nama_mapel??"—"}function N(t){return String(t??"").toUpperCase()}function b(t,a,o){return`${String(t).toLowerCase()}:${a}:${o}`}function K(t){const a=String(t.hari??"").toLowerCase(),o=Number(t.jumlah_jp)||1,i=Number(t.jam_ke_mulai),l=a==="jumat"?5:9,c=i+o-1;if(!A[a]||i<1||c>l)return[];const s=[];let n=i;for(;n<=c;){const r=A[a].find(([p,d])=>n>=p&&n<=d);if(!r)return[];const m=Math.min(r[1],c);s.push({start:n,end:m,periods:Array.from({length:m-n+1},(p,d)=>n+d)}),n=m+1}return s}function P(t){const a=new Map,o=[],i=new Set;t.forEach(n=>{const r=K(n),m=String(n.hari??"").toLowerCase(),p=(m==="senin"||m==="sabtu")&&Number(n.jam_ke_mulai)===1;r.length===0||p||(i.add(n.id),r.forEach(d=>{o.push({schedule:n,segment:d}),d.periods.forEach(h=>{const f=b(n.hari,n.kelas_id,h);a.set(f,[...a.get(f)??[],n])})}))});const l=new Map,c=new Set,s=new Map;return o.forEach(({schedule:n,segment:r})=>{if(r.periods.some(d=>{const h=b(n.hari,n.kelas_id,d);return(a.get(h)??[]).length>1}))return;const p=b(n.hari,n.kelas_id,r.start);l.set(p,{schedule:n,rowSpan:r.periods.length,endsDay:r.end===(String(n.hari).toLowerCase()==="jumat"?5:9)}),r.periods.forEach(d=>{const h=b(n.hari,n.kelas_id,d);s.set(h,new Set([...s.get(h)??[],n.id])),d!==r.start&&c.add(h)})}),{occupants:a,mergedStarts:l,mergedCovered:c,mergedSchedulesBySlot:s,unmappedSchedules:t.filter(n=>!i.has(n.id))}}function w(t){return e.jsx("div",{className:"schedule-cell-content",children:t.map(a=>e.jsxs("div",{className:"schedule-entry",children:[e.jsx("strong",{children:x(a.mataPelajaran)}),e.jsx("span",{children:a.guru?.kode_guru||"—"})]},a.id))})}function u(t,a,o="",i=""){return{key:t,type:"activity",activity:a,time:o,period:i}}function T(t){const a=[],o=t.value==="jumat"?M:I;for(let i=1;i<=t.periods;i+=1){const l=o[i-1];i===1&&t.value==="senin"?a.push(u("upacara","UPACARA/PEMBINAAN KESISWAAN&BK/APEL/PEMBINAAN KESISWAAN&BK",l,i)):i===1&&t.value==="sabtu"?a.push(u("sabtu-sehat","SABTU SEHAT / MUJAHADAH",l,i)):a.push({key:`period-${i}`,type:"period",period:i,time:l}),i===4&&(a.push(u("duha","SHOLAT DUHA BERJAMAAH")),a.push(u("istirahat","ISTIRAHAT","09.40-10.00"))),i===7&&t.value!=="jumat"&&a.push(u("dzuhur","SHOLAT DZUHUR BERJAMAAH","12.00-12.30")),i===5&&t.value==="jumat"&&a.push(u("literasi","LITERASI DAN PEMBINAAN WALI KELAS"))}return a}function y({classes:t,placeholder:a="KELAS"}){return t.length===0?e.jsx("th",{className:"class-heading",children:a}):t.map(o=>e.jsx("th",{className:"class-heading",children:o.nama_kelas},o.id))}function R(){return e.jsxs("div",{className:"print-toolbar no-print",children:[e.jsx("button",{type:"button",onClick:()=>window.print(),children:"Cetak / Simpan PDF"}),e.jsx("a",{href:route("admin.jadwal.index"),children:"Kembali"})]})}function D({classes:t,scheduleGrid:a}){const o=Math.max(t.length,1);return e.jsxs("section",{className:"print-page timetable-page",children:[e.jsxs("header",{className:"print-title",children:[e.jsxs("h1",{children:["JADWAL MATA PELAJARAN SEMESTER ",N(a.semester)]}),e.jsxs("h2",{children:["TAHUN AJARAN ",a.tahunAjaran?.nama_tahun??"—"]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsxs("table",{className:"print-table timetable",children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"day-column"}),e.jsx("col",{className:"time-column"}),e.jsx("col",{className:"period-column"}),t.map(i=>e.jsx("col",{style:{width:`calc((100% - 98px) / ${Math.max(t.length,1)})`}},i.id)),t.length===0&&e.jsx("col",{})]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{children:"HARI"}),e.jsx("th",{children:"WAKTU"}),e.jsx("th",{children:"JAM KE-"}),e.jsx(y,{classes:t})]})}),e.jsx("tbody",{children:k.map(i=>{const l=T(i);return l.map((c,s)=>e.jsxs("tr",{className:[s===l.length-1?"day-end":"",c.type==="activity"?`activity-row activity-${c.key}`:""].filter(Boolean).join(" "),children:[s===0&&e.jsx("th",{className:"day-name",rowSpan:l.length,children:i.label.split("").map((n,r)=>e.jsx("span",{children:n},`${n}-${r}`))}),e.jsx("td",{className:"time-cell",children:c.time}),e.jsx("td",{className:"period-cell",children:c.period}),c.type==="activity"?e.jsx("td",{className:"activity-cell",colSpan:o,children:c.activity}):(t.length?t:[{id:"empty",nama_kelas:""}]).map(n=>{const r=b(i.value,n.id,c.period);if(a.mergedCovered.has(r))return null;const m=a.mergedStarts.get(r);if(m)return e.jsx("td",{className:`subject-cell${m.endsDay?" day-end-cell":""}`,rowSpan:m.rowSpan,children:w([m.schedule])},n.id);const p=(a.occupants.get(r)??[]).filter(d=>!a.mergedSchedulesBySlot.get(r)?.has(d.id));return e.jsx("td",{className:"subject-cell",children:p.length>0&&w(p)},n.id)})]},`${i.value}-${c.key}`))})})]}),e.jsxs("footer",{className:"print-footer timetable-footer",children:[a.unmappedSchedules.length>0&&e.jsxs("p",{className:"unmapped-note",children:["Jadwal di luar kisi:"," ",a.unmappedSchedules.map(i=>`${i.hari} ${i.kelas} ${i.jam_mulai}-${i.jam_selesai} ${x(i.mataPelajaran)} ${i.guru?.kode_guru||""}`).join("; ")]}),e.jsxs("div",{className:"timetable-footer-row",children:[e.jsx("p",{className:"timetable-note",children:"NB : Melaksanakan sholat Duha 15 menit di mushola pada jam sebelum istirahat dan didampingi oleh guru mapel jam ke-4."}),e.jsxs("div",{className:"signature signature-left",children:[e.jsxs("span",{children:["Kesugihan, ",a.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})]})]})]})}function L({classes:t,guruGroups:a,totalJpPerKelas:o,totalJpKeseluruhan:i,scheduleGrid:l}){const c=Math.max(t.length,1);return e.jsxs("section",{className:"print-page assignments-page",children:[e.jsxs("header",{className:"print-title",children:[e.jsx("h1",{children:"PEMBAGIAN TUGAS MENGAJAR & DAFTAR KODE GURU"}),e.jsxs("h2",{children:["SEMESTER ",N(l.semester)," TAHUN AJARAN ",l.tahunAjaran?.nama_tahun??"—"]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsxs("table",{className:"print-table assignments-table",children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"number-column"}),e.jsx("col",{className:"teacher-column"}),e.jsx("col",{className:"code-column"}),e.jsx("col",{className:"subject-column"}),t.map(s=>e.jsx("col",{className:"class-jp-column"},s.id)),t.length===0&&e.jsx("col",{className:"class-jp-column"}),e.jsx("col",{className:"sum-column"}),e.jsx("col",{className:"teacher-total-column"})]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{children:"NO"}),e.jsx("th",{children:"NAMA GURU"}),e.jsx("th",{children:"KODE"}),e.jsx("th",{children:"MATA PELAJARAN"}),e.jsx(y,{classes:t}),e.jsx("th",{children:"JML JP"}),e.jsx("th",{children:"TOTAL JP GURU"})]})}),e.jsxs("tbody",{children:[a.length===0?e.jsx("tr",{children:e.jsx("td",{colSpan:c+6,children:"Belum ada penugasan mengajar pada tahun ajaran aktif."})}):a.map((s,n)=>s.subjects.map((r,m)=>e.jsxs("tr",{children:[m===0&&e.jsxs(e.Fragment,{children:[e.jsx("td",{rowSpan:s.subjects.length,children:n+1}),e.jsx("td",{rowSpan:s.subjects.length,children:s.nama_lengkap}),e.jsx("td",{rowSpan:s.subjects.length,children:s.kode_guru||"—"})]}),e.jsx("td",{children:x(r)}),(t.length?t:[{id:"empty"}]).map(p=>e.jsx("td",{className:"numeric-cell",children:r.kelasJp[p.id]||""},p.id)),e.jsx("td",{className:"numeric-cell",children:r.totalJp}),m===0&&e.jsx("td",{className:"numeric-cell",rowSpan:s.subjects.length,children:s.totalJp})]},`${s.id}-${r.id}`))),e.jsxs("tr",{className:"total-row",children:[e.jsx("th",{colSpan:4,children:"JUMLAH"}),(t.length?t:[{id:"empty"}]).map(s=>e.jsx("th",{className:"numeric-cell",children:o[s.id]||0},s.id)),e.jsx("th",{className:"numeric-cell",children:i}),e.jsx("th",{className:"numeric-cell",children:i})]})]})]}),e.jsx("footer",{className:"print-footer assignment-footer",children:e.jsxs("div",{className:"signature",children:[e.jsxs("span",{children:["Kesugihan, ",l.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})})]})}function _({tahunAjaran:t,tanggalCetak:a,kelas:o,jadwals:i,guruGroups:l,totalJpPerKelas:c,totalJpKeseluruhan:s}){const n=j.useMemo(()=>({...P(i),tahunAjaran:t,tanggalCetak:a,semester:t?.semester}),[i,t,a]);return j.useEffect(()=>{if(!t)return;const r=window.setTimeout(()=>window.print(),500);return()=>window.clearTimeout(r)},[t]),e.jsxs("div",{className:"schedule-print-root print-area",children:[e.jsx(S,{title:"Cetak Jadwal Pelajaran"}),e.jsx("style",{children:`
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
                    height: 283mm;
                    margin: 0 auto 18px;
                    overflow: hidden;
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
                    flex: 0 1 auto;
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
                .class-jp-column { width: ${Math.max(3,50/Math.max(o.length,1))}%; }
                .sum-column, .teacher-total-column { width: 6%; }
                .assignments-table .class-heading { font-size: 5.3pt; height: 17mm; }
                .numeric-cell { white-space: nowrap; }
                .total-row th { background: #e2e8f0 !important; font-weight: 700; }
                .assignment-footer { justify-content: flex-end; }
                @media print {
                    html, body, #app { height: auto !important; overflow: visible !important; background: #fff !important; margin: 0 !important; min-height: 0 !important; }
                    .schedule-print-root { background: #fff !important; height: auto !important; min-height: 0 !important; overflow: visible !important; padding: 0 !important; }
                    .print-page {
                        display: flex !important;
                        height: 285mm !important;
                        margin: 0 !important;
                        overflow: visible !important;
                        width: 100% !important;
                    }
                    .timetable { table-layout: fixed; width: 100%; }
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
                        padding: 1.5px 1px;
                        text-align: center;
                    }
                    .timetable tbody tr:not(.activity-row) { height: 12px; }
                    .timetable .activity-row { height: 10px; }
                    .activity-row td { font-size: 6pt; }
                    .print-title { margin-bottom: 1mm; }
                    .print-footer { padding-top: 1mm; }
                    .print-area * { opacity: 1 !important; visibility: visible !important; position: static !important; }
                    .print-area > .print-page { width: 100% !important; }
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
            `}),e.jsx(R,{}),e.jsx(D,{classes:o,scheduleGrid:n}),e.jsx(L,{classes:o,guruGroups:l,totalJpPerKelas:c,totalJpKeseluruhan:s,scheduleGrid:n})]})}export{_ as default};
