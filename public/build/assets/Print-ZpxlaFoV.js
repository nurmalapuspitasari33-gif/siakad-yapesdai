import{r as j,j as e,H as w}from"./app-CA_40NkM.js";const y=[{value:"senin",label:"Senin",periods:9},{value:"selasa",label:"Selasa",periods:9},{value:"rabu",label:"Rabu",periods:9},{value:"kamis",label:"Kamis",periods:9},{value:"jumat",label:"Jumat",periods:5},{value:"sabtu",label:"Sabtu",periods:9}],I=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-10.40","10.40-11.20","11.20-12.00","12.30-13.10","13.10-13.45"],E=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-11.00"],A={senin:[[1,4],[5,7],[8,9]],selasa:[[1,4],[5,7],[8,9]],rabu:[[1,4],[5,7],[8,9]],kamis:[[1,4],[5,7],[8,9]],jumat:[[1,4],[5,5]],sabtu:[[1,4],[5,7],[8,9]]},M=[{code:"PAIBP",abbreviation:"PAIBP",names:["pendidikan agama islam","pendidikan agama dan budi pekerti"]},{code:"BTQ",abbreviation:"BTQ",names:["baca tulis al quran","baca tulis qur an"]},{code:"NAHWU",abbreviation:"NAHWU",names:["nahwu"]},{code:"FIQIH",abbreviation:"FIQIH",names:["fiqih","fikih"]},{code:"NU",abbreviation:"NU",names:["ke nu an","aswaja"]},{code:"PNCSL",abbreviation:"PNCSL",names:["pendidikan pancasila"]},{code:"BIND",abbreviation:"B.IND",names:["bahasa indonesia"]},{code:"BING",abbreviation:"B.ING",names:["bahasa inggris"]},{code:"BJW",abbreviation:"B.JW",names:["bahasa jawa"]},{code:"MTK",abbreviation:"MTK",names:["matematika"]},{code:"SJRH",abbreviation:"SJRH",names:["sejarah"]},{code:"PJOK",abbreviation:"PJOK",names:["pendidikan jasmani","olahraga dan kesehatan"]},{code:"SRUPA",abbreviation:"S.RUPA",names:["seni rupa"]},{code:"BK",abbreviation:"BK",names:["bimbingan konseling","bimbingan dan konseling"]},{code:"INFOR",abbreviation:"INFOR",names:["informatika"]},{code:"KKA",abbreviation:"KKA",names:["koding dan kecerdasan artifisial"]},{code:"PIPAS",abbreviation:"PIPAS",names:["pipas","projek ilmu pengetahuan alam dan sosial"]},{code:"DDAKL",abbreviation:"DDAKL",names:["dasar dasar akuntansi dan keuangan lembaga"]},{code:"DDTF",abbreviation:"DDTF",names:["dasar dasar teknik fabrikasi"]},{code:"DDTO",abbreviation:"DDTO",names:["dasar dasar teknik otomotif"]},{code:"AK",abbreviation:"AK",names:["akuntansi"]},{code:"BISDIG",abbreviation:"BISDIG",names:["bisnis digital"]},{code:"FI",abbreviation:"FI",names:["farmasi industri"]},{code:"LFARM",abbreviation:"L.FARM",names:["layanan farmasi"]},{code:"TKR",abbreviation:"TKR",names:["teknik kendaraan ringan"]},{code:"TSM",abbreviation:"TSM",names:["teknik sepeda motor"]},{code:"TLAS",abbreviation:"T.LAS",names:["teknik pengelasan"]},{code:"KIK",abbreviation:"KIK",names:["kimia industri"]}];function g(a){return String(a??"").normalize("NFD").replace(/[\u0300-\u036f]/g,"").toLowerCase().replace(/[^a-z0-9]+/g," ").trim()}function N(a){return g(a).replace(/\s/g,"").toUpperCase()}function f(a){const t=N(a?.kode_mapel),o=g(a?.nama_mapel);return M.find(l=>N(l.code)===t||l.names.some(c=>o.includes(g(c))))?.abbreviation??a?.singkatan??a?.nama_mapel??"—"}function v(a){return String(a??"").toUpperCase()}function b(a,t,o){return`${String(a).toLowerCase()}:${t}:${o}`}function K(a){const t=String(a.hari??"").toLowerCase(),o=Number(a.jumlah_jp)||1,n=Number(a.jam_ke_mulai),l=t==="jumat"?5:9,c=n+o-1;if(!A[t]||n<1||c>l)return[];const s=[];let i=n;for(;i<=c;){const r=A[t].find(([p,m])=>i>=p&&i<=m);if(!r)return[];const d=Math.min(r[1],c);s.push({start:i,end:d,periods:Array.from({length:d-i+1},(p,m)=>i+m)}),i=d+1}return s}function P(a){const t=new Map,o=[],n=new Set;a.forEach(i=>{const r=K(i),d=String(i.hari??"").toLowerCase(),p=(d==="senin"||d==="sabtu")&&Number(i.jam_ke_mulai)===1;r.length===0||p||(n.add(i.id),r.forEach(m=>{o.push({schedule:i,segment:m}),m.periods.forEach(h=>{const x=b(i.hari,i.kelas_id,h);t.set(x,[...t.get(x)??[],i])})}))});const l=new Map,c=new Set,s=new Map;return o.forEach(({schedule:i,segment:r})=>{if(r.periods.some(m=>{const h=b(i.hari,i.kelas_id,m);return(t.get(h)??[]).length>1}))return;const p=b(i.hari,i.kelas_id,r.start);l.set(p,{schedule:i,rowSpan:r.periods.length,endsDay:r.end===(String(i.hari).toLowerCase()==="jumat"?5:9)}),r.periods.forEach(m=>{const h=b(i.hari,i.kelas_id,m);s.set(h,new Set([...s.get(h)??[],i.id])),m!==r.start&&c.add(h)})}),{occupants:t,mergedStarts:l,mergedCovered:c,mergedSchedulesBySlot:s,unmappedSchedules:a.filter(i=>!n.has(i.id))}}function S(a){return e.jsx("div",{className:"schedule-cell-content",children:a.map(t=>e.jsxs("div",{className:"schedule-entry",children:[e.jsx("strong",{children:f(t.mataPelajaran)}),e.jsx("span",{children:t.guru?.kode_guru||"—"})]},t.id))})}function u(a,t,o="",n=""){return{key:a,type:"activity",activity:t,time:o,period:n}}function T(a){const t=[],o=a.value==="jumat"?E:I;for(let n=1;n<=a.periods;n+=1){const l=o[n-1];n===1&&a.value==="senin"?t.push(u("upacara","UPACARA/PEMBINAAN KESISWAAN&BK/APEL/PEMBINAAN KESISWAAN&BK",l,n)):n===1&&a.value==="sabtu"?t.push(u("sabtu-sehat","SABTU SEHAT / MUJAHADAH",l,n)):t.push({key:`period-${n}`,type:"period",period:n,time:l}),n===4&&(t.push(u("duha","SHOLAT DUHA BERJAMAAH")),t.push(u("istirahat","ISTIRAHAT","09.40-10.00"))),n===7&&a.value!=="jumat"&&t.push(u("dzuhur","SHOLAT DZUHUR BERJAMAAH","12.00-12.30")),n===5&&a.value==="jumat"&&t.push(u("literasi","LITERASI DAN PEMBINAAN WALI KELAS"))}return t}function k({classes:a,placeholder:t="KELAS"}){return a.length===0?e.jsx("th",{className:"class-heading",children:t}):a.map(o=>e.jsx("th",{className:"class-heading",children:o.nama_kelas},o.id))}function R(){return e.jsxs("div",{className:"print-toolbar",children:[e.jsx("button",{type:"button",onClick:()=>window.print(),children:"Cetak / Simpan PDF"}),e.jsx("a",{href:route("admin.jadwal.index"),children:"Kembali"})]})}function D({classes:a,scheduleGrid:t}){const o=Math.max(a.length,1);return e.jsxs("section",{className:"print-page timetable-page",children:[e.jsxs("header",{className:"print-title",children:[e.jsxs("h1",{children:["JADWAL MATA PELAJARAN SEMESTER ",v(t.semester)]}),e.jsxs("h2",{children:["TAHUN AJARAN ",t.tahunAjaran?.nama_tahun??"—"]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsxs("table",{className:"print-table timetable",children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"day-column"}),e.jsx("col",{className:"time-column"}),e.jsx("col",{className:"period-column"}),a.map(n=>e.jsx("col",{},n.id)),a.length===0&&e.jsx("col",{})]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{children:"HARI"}),e.jsx("th",{children:"WAKTU"}),e.jsx("th",{children:"JAM KE-"}),e.jsx(k,{classes:a})]})}),e.jsx("tbody",{children:y.map(n=>{const l=T(n);return l.map((c,s)=>e.jsxs("tr",{className:[s===l.length-1?"day-end":"",c.type==="activity"?`activity-row activity-${c.key}`:""].filter(Boolean).join(" "),children:[s===0&&e.jsx("th",{className:"day-name",rowSpan:l.length,children:n.label.split("").map((i,r)=>e.jsx("span",{children:i},`${i}-${r}`))}),e.jsx("td",{className:"time-cell",children:c.time}),e.jsx("td",{className:"period-cell",children:c.period}),c.type==="activity"?e.jsx("td",{className:"activity-cell",colSpan:o,children:c.activity}):(a.length?a:[{id:"empty",nama_kelas:""}]).map(i=>{const r=b(n.value,i.id,c.period);if(t.mergedCovered.has(r))return null;const d=t.mergedStarts.get(r);if(d)return e.jsx("td",{className:`subject-cell${d.endsDay?" day-end-cell":""}`,rowSpan:d.rowSpan,children:S([d.schedule])},i.id);const p=(t.occupants.get(r)??[]).filter(m=>!t.mergedSchedulesBySlot.get(r)?.has(m.id));return e.jsx("td",{className:"subject-cell",children:p.length>0&&S(p)},i.id)})]},`${n.value}-${c.key}`))})})]}),e.jsxs("footer",{className:"print-footer timetable-footer",children:[t.unmappedSchedules.length>0&&e.jsxs("p",{className:"unmapped-note",children:["Jadwal di luar kisi:"," ",t.unmappedSchedules.map(n=>`${n.hari} ${n.kelas} ${n.jam_mulai}-${n.jam_selesai} ${f(n.mataPelajaran)} ${n.guru?.kode_guru||""}`).join("; ")]}),e.jsxs("div",{className:"timetable-footer-row",children:[e.jsx("p",{className:"timetable-note",children:"NB : Melaksanakan sholat Duha 15 menit di mushola pada jam sebelum istirahat dan didampingi oleh guru mapel jam ke-4."}),e.jsxs("div",{className:"signature signature-left",children:[e.jsxs("span",{children:["Kesugihan, ",t.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})]})]})]})}function L({classes:a,guruGroups:t,totalJpPerKelas:o,totalJpKeseluruhan:n,scheduleGrid:l}){const c=Math.max(a.length,1);return e.jsxs("section",{className:"print-page assignments-page",children:[e.jsxs("header",{className:"print-title",children:[e.jsx("h1",{children:"PEMBAGIAN TUGAS MENGAJAR & DAFTAR KODE GURU"}),e.jsxs("h2",{children:["SEMESTER ",v(l.semester)," TAHUN AJARAN ",l.tahunAjaran?.nama_tahun??"—"]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsxs("table",{className:"print-table assignments-table",children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"number-column"}),e.jsx("col",{className:"teacher-column"}),e.jsx("col",{className:"code-column"}),e.jsx("col",{className:"subject-column"}),a.map(s=>e.jsx("col",{className:"class-jp-column"},s.id)),a.length===0&&e.jsx("col",{className:"class-jp-column"}),e.jsx("col",{className:"sum-column"}),e.jsx("col",{className:"teacher-total-column"})]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{children:"NO"}),e.jsx("th",{children:"NAMA GURU"}),e.jsx("th",{children:"KODE"}),e.jsx("th",{children:"MATA PELAJARAN"}),e.jsx(k,{classes:a}),e.jsx("th",{children:"JML JP"}),e.jsx("th",{children:"TOTAL JP GURU"})]})}),e.jsxs("tbody",{children:[t.length===0?e.jsx("tr",{children:e.jsx("td",{colSpan:c+6,children:"Belum ada penugasan mengajar pada tahun ajaran aktif."})}):t.map((s,i)=>s.subjects.map((r,d)=>e.jsxs("tr",{children:[d===0&&e.jsxs(e.Fragment,{children:[e.jsx("td",{rowSpan:s.subjects.length,children:i+1}),e.jsx("td",{rowSpan:s.subjects.length,children:s.nama_lengkap}),e.jsx("td",{rowSpan:s.subjects.length,children:s.kode_guru||"—"})]}),e.jsx("td",{children:f(r)}),(a.length?a:[{id:"empty"}]).map(p=>e.jsx("td",{className:"numeric-cell",children:r.kelasJp[p.id]||""},p.id)),e.jsx("td",{className:"numeric-cell",children:r.totalJp}),d===0&&e.jsx("td",{className:"numeric-cell",rowSpan:s.subjects.length,children:s.totalJp})]},`${s.id}-${r.id}`))),e.jsxs("tr",{className:"total-row",children:[e.jsx("th",{colSpan:4,children:"JUMLAH"}),(a.length?a:[{id:"empty"}]).map(s=>e.jsx("th",{className:"numeric-cell",children:o[s.id]||0},s.id)),e.jsx("th",{className:"numeric-cell",children:n}),e.jsx("th",{className:"numeric-cell",children:n})]})]})]}),e.jsx("footer",{className:"print-footer assignment-footer",children:e.jsxs("div",{className:"signature",children:[e.jsxs("span",{children:["Kesugihan, ",l.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})})]})}function _({tahunAjaran:a,tanggalCetak:t,kelas:o,jadwals:n,guruGroups:l,totalJpPerKelas:c,totalJpKeseluruhan:s}){const i=j.useMemo(()=>({...P(n),tahunAjaran:a,tanggalCetak:t,semester:a?.semester}),[n,a,t]);return j.useEffect(()=>{if(!a)return;const r=window.setTimeout(()=>window.print(),500);return()=>window.clearTimeout(r)},[a]),e.jsxs("div",{className:"schedule-print-root",children:[e.jsx(w,{title:"Cetak Jadwal Pelajaran"}),e.jsx("style",{children:`
                @page { size: A4 portrait; margin: 7mm 8mm; }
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
                .time-column { width: 15mm; }
                .period-column { width: 7mm; }
                .timetable .class-heading { font-size: 5.7pt; }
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
                    html, body, #app { background: #fff !important; margin: 0 !important; min-height: 0 !important; }
                    .schedule-print-root { background: #fff !important; min-height: 0; padding: 0; }
                    .print-toolbar { display: none !important; }
                    .print-page {
                        break-after: page;
                        height: 283mm;
                        margin: 0;
                        overflow: hidden;
                        page-break-after: always;
                        width: 194mm;
                    }
                    .assignments-page {
                        break-before: page;
                        break-after: auto;
                        page-break-after: auto;
                        page-break-before: always;
                    }
                    .print-table { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                }
            `}),e.jsx(R,{}),e.jsx(D,{classes:o,scheduleGrid:i}),e.jsx(L,{classes:o,guruGroups:l,totalJpPerKelas:c,totalJpKeseluruhan:s,scheduleGrid:i})]})}export{_ as default};
