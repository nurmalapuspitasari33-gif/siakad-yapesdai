import{r as j,j as t,H as N}from"./app-B3CrxEBp.js";const S=[{value:"senin",label:"Senin",periods:9},{value:"selasa",label:"Selasa",periods:9},{value:"rabu",label:"Rabu",periods:9},{value:"kamis",label:"Kamis",periods:9},{value:"jumat",label:"Jumat",periods:5},{value:"sabtu",label:"Sabtu",periods:9}],M=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-10.40","10.40-11.20","11.20-12.00","12.30-13.10","13.10-13.45"],I=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-11.00"],w={senin:[[2,4],[5,7],[8,9]],selasa:[[1,4],[5,7],[8,9]],rabu:[[1,4],[5,7],[8,9]],kamis:[[1,4],[5,7],[8,9]],jumat:[[1,4],[5,5]],sabtu:[[2,4],[5,7],[8,9]]},P=[{code:"PAIBP",abbreviation:"PAIBP",names:["pendidikan agama islam","pendidikan agama dan budi pekerti","paibp"]},{code:"BTQ",abbreviation:"BTQ",names:["baca tulis","btq"]},{code:"NAHWU",abbreviation:"NAHWU",names:["nahwu"]},{code:"FIQIH",abbreviation:"FIQIH",names:["fiqih","fikih"]},{code:"NU",abbreviation:"NU",names:["ke nu an","aswaja"]},{code:"PNCSL",abbreviation:"PNCSL",names:["pendidikan pancasila"]},{code:"BIND",abbreviation:"B.IND",names:["bahasa indonesia"]},{code:"BING",abbreviation:"B.ING",names:["bahasa inggris"]},{code:"BJW",abbreviation:"B.JW",names:["bahasa jawa"]},{code:"MTK",abbreviation:"MTK",names:["matematika"]},{code:"SJRH",abbreviation:"SJRH",names:["sejarah"]},{code:"PJOK",abbreviation:"PJOK",names:["jasmani","pjok","olahraga dan kesehatan"]},{code:"SRUPA",abbreviation:"S.RUPA",names:["seni rupa"]},{code:"BK",abbreviation:"BK",names:["bimbingan","bk"]},{code:"INFOR",abbreviation:"INFOR",names:["informatika"]},{code:"KKA",abbreviation:"KKA",names:["koding","kka"]},{code:"PIPAS",abbreviation:"PIPAS",names:["pipas","projek ilmu"]},{code:"DDAKL",abbreviation:"DDAKL",names:["dasar dasar akl","akuntansi dan keuangan lembaga"]},{code:"DDTF",abbreviation:"DDTF",names:["dasar dasar teknologi farmasi","dasar dasar teknik fabrikasi"]},{code:"DDTO",abbreviation:"DDTO",names:["dasar dasar teknik otomotif"]},{code:"AK",abbreviation:"AK",names:["akuntansi"]},{code:"BISDIG",abbreviation:"BISDIG",names:["bisnis digital"]},{code:"FI",abbreviation:"FI",names:["farmasi industri"]},{code:"LFARM",abbreviation:"L.FARM",names:["layanan farmasi"]},{code:"TKR",abbreviation:"TKR",names:["teknik kendaraan ringan"]},{code:"TSM",abbreviation:"TSM",names:["teknik sepeda motor"]},{code:"TLAS",abbreviation:"T.LAS",names:["teknik pengelasan"]},{code:"KIK",abbreviation:"KIK",names:["kreativitas inovasi","kik","kimia industri"]}];function u(e){return String(e??"").normalize("NFD").replace(/[\u0300-\u036f]/g,"").toLowerCase().replace(/[^a-z0-9]+/g," ").trim()}function v(e){return u(e).replace(/\s/g,"").toUpperCase()}function f(e){const a=v(e?.kode_mapel),l=u(e?.nama_mapel);return P.find(m=>v(m.code)===a||m.names.some(o=>l.includes(u(o))))?.abbreviation??e?.singkatan??e?.nama_mapel??"—"}function k(e){return String(e??"").toUpperCase()}function g(e,a,l){return`${String(e).toLowerCase()}:${a}:${l}`}function K(e){const a=String(e.hari??"").toLowerCase(),l=Number(e.jumlah_jp)||1,n=Number(e.jam_ke_mulai),m=a==="jumat"?5:9,o=n+l-1;if(!w[a]||n<1||o>m)return[];const r=[];let i=n;for(;i<=o;){const s=w[a].find(([p,d])=>i>=p&&i<=d);if(!s)return[];const c=Math.min(s[1],o);r.push({start:i,end:c,periods:Array.from({length:c-i+1},(p,d)=>i+d)}),i=c+1}return r}function T(e){const a=new Map,l=[],n=new Set;e.forEach(i=>{const s=K(i),c=String(i.hari??"").toLowerCase(),p=["senin","sabtu"].includes(c)&&Number(i.jam_ke_mulai)===1;s.length===0||p||(n.add(i.id),s.forEach(d=>{l.push({schedule:i,segment:d}),d.periods.forEach(h=>{const x=g(i.hari,i.kelas_id,h);a.set(x,[...a.get(x)??[],i])})}))});const m=new Map,o=new Set,r=new Map;return l.forEach(({schedule:i,segment:s})=>{if(s.periods.some(d=>{const h=g(i.hari,i.kelas_id,d);return(a.get(h)??[]).length>1}))return;const p=g(i.hari,i.kelas_id,s.start);m.set(p,{schedule:i,rowSpan:s.periods.length,endsDay:s.end===(String(i.hari).toLowerCase()==="jumat"?5:9)}),s.periods.forEach(d=>{const h=g(i.hari,i.kelas_id,d);r.set(h,new Set([...r.get(h)??[],i.id])),d!==s.start&&o.add(h)})}),{occupants:a,mergedStarts:m,mergedCovered:o,mergedSchedulesBySlot:r,unmappedSchedules:e.filter(i=>!n.has(i.id))}}function A(e){return t.jsx("div",{className:"schedule-cell-content",children:e.map(a=>t.jsxs("div",{className:"schedule-entry",children:[t.jsx("span",{className:"subject-abbreviation",children:f(a.mataPelajaran)}),t.jsx("strong",{className:"teacher-code",children:a.guru?.kode_guru||"—"})]},a.id))})}function b(e,a,l="",n=""){return{key:e,type:"activity",activity:a,time:l,period:n}}function E(e){const a=[],l=e.value==="jumat"?I:M,n={senin:"UPACARA/PEMBINAAN KESISWAAN&BK/APEL/PEMBINAAN KESISWAAN&BK",sabtu:"SABTU SEHAT / MUJAHADAH"},m=["senin","sabtu"].includes(e.value);for(let o=1;o<=e.periods;o+=1){const r=l[o-1];o===1&&m?a.push(b(`opening-${e.value}`,n[e.value],r,o)):a.push({key:`period-${o}`,type:"period",period:o,time:r}),o===4&&a.push(b("duha","SHOLAT DUHA / ISTIRAHAT","09.40-10.00")),o===7&&e.value!=="jumat"&&a.push(b("dzuhur","SHOLAT DZUHUR BERJAMAAH","12.00-12.30"))}return a}function y({classes:e,placeholder:a="KELAS"}){return e.length===0?t.jsx("th",{className:"class-heading",children:a}):e.map(l=>t.jsx("th",{className:"class-heading",children:l.nama_kelas},l.id))}function R(){return t.jsxs("div",{className:"print-toolbar no-print",children:[t.jsx("button",{type:"button",onClick:()=>window.print(),children:"Cetak / Simpan PDF"}),t.jsx("a",{href:route("admin.jadwal.index"),children:"Kembali"})]})}function z({classes:e,scheduleGrid:a}){const l=Math.max(e.length,1);return t.jsxs("section",{className:"print-page timetable-page",children:[t.jsxs("header",{className:"print-title",children:[t.jsxs("h1",{children:["JADWAL MATA PELAJARAN SEMESTER ",k(a.semester)]}),t.jsxs("h2",{children:["TAHUN AJARAN ",a.tahunAjaran?.nama_tahun??"—"]}),t.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),t.jsxs("table",{className:"print-table timetable",children:[t.jsxs("colgroup",{children:[t.jsx("col",{className:"day-column"}),t.jsx("col",{className:"time-column"}),t.jsx("col",{className:"period-column"}),e.map(n=>t.jsx("col",{style:{width:`calc((100% - 98px) / ${Math.max(e.length,1)})`}},n.id)),e.length===0&&t.jsx("col",{})]}),t.jsx("thead",{children:t.jsxs("tr",{children:[t.jsx("th",{children:"HARI"}),t.jsx("th",{children:"WAKTU"}),t.jsxs("th",{className:"period-heading",children:["JAM",t.jsx("br",{}),"KE-"]}),t.jsx(y,{classes:e})]})}),t.jsx("tbody",{children:S.map(n=>{const m=E(n);return m.map((o,r)=>t.jsxs("tr",{className:[r===m.length-1?"day-end":"",o.type==="activity"?`activity-row activity-${o.key}`:""].filter(Boolean).join(" "),children:[r===0&&t.jsx("th",{className:"day-name",rowSpan:m.length,children:n.label.split("").map((i,s)=>t.jsx("span",{children:i},`${i}-${s}`))}),t.jsx("td",{className:"time-cell",children:o.time}),t.jsx("td",{className:"period-cell",children:o.period}),o.type==="activity"?t.jsx("td",{className:"activity-cell",colSpan:l,children:o.activity}):(e.length?e:[{id:"empty",nama_kelas:""}]).map(i=>{const s=g(n.value,i.id,o.period);if(a.mergedCovered.has(s))return null;const c=a.mergedStarts.get(s);if(c)return t.jsx("td",{className:`subject-cell${c.endsDay?" day-end-cell":""}`,rowSpan:c.rowSpan,children:A([c.schedule])},i.id);const p=(a.occupants.get(s)??[]).filter(d=>!a.mergedSchedulesBySlot.get(s)?.has(d.id));return t.jsx("td",{className:"subject-cell",children:p.length>0&&A(p)},i.id)})]},`${n.value}-${o.key}`))})})]}),t.jsxs("footer",{className:"print-footer timetable-footer",children:[a.unmappedSchedules.length>0&&t.jsxs("p",{className:"unmapped-note",children:["Jadwal di luar kisi:"," ",a.unmappedSchedules.map(n=>`${n.hari} ${n.kelas} ${n.jam_mulai}-${n.jam_selesai} ${f(n.mataPelajaran)} ${n.guru?.kode_guru||""}`).join("; ")]}),t.jsxs("div",{className:"timetable-footer-row",children:[t.jsx("p",{className:"timetable-note",children:"NB : Melaksanakan sholat Duha 15 menit di mushola pada jam sebelum istirahat dan didampingi oleh guru mapel jam ke-4."}),t.jsxs("div",{className:"signature signature-left",children:[t.jsxs("span",{children:["Kesugihan, ",a.tanggalCetak]}),t.jsx("span",{children:"Kepala Sekolah"}),t.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})]})]})]})}function D({classes:e,guruGroups:a,totalJpPerKelas:l,totalJpKeseluruhan:n,scheduleGrid:m}){const o=Math.max(e.length,1);return t.jsxs("section",{className:"print-page assignments-page",children:[t.jsxs("header",{className:"print-title",children:[t.jsx("h1",{children:"PEMBAGIAN TUGAS MENGAJAR & DAFTAR KODE GURU"}),t.jsxs("h2",{children:["SEMESTER ",k(m.semester)," TAHUN AJARAN ",m.tahunAjaran?.nama_tahun??"—"]}),t.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),t.jsxs("table",{className:"print-table assignments-table",children:[t.jsxs("colgroup",{children:[t.jsx("col",{className:"number-column"}),t.jsx("col",{className:"teacher-column"}),t.jsx("col",{className:"code-column"}),t.jsx("col",{className:"subject-column"}),e.map(r=>t.jsx("col",{className:"class-jp-column"},r.id)),e.length===0&&t.jsx("col",{className:"class-jp-column"}),t.jsx("col",{className:"sum-column"}),t.jsx("col",{className:"teacher-total-column"})]}),t.jsx("thead",{children:t.jsxs("tr",{children:[t.jsx("th",{children:"NO"}),t.jsx("th",{children:"NAMA GURU"}),t.jsx("th",{className:"teacher-code-heading",children:"KODE"}),t.jsx("th",{children:"MATA PELAJARAN"}),t.jsx(y,{classes:e}),t.jsx("th",{children:"JML JP"}),t.jsx("th",{className:"teacher-total-heading",children:"TOTAL JP GURU"})]})}),t.jsxs("tbody",{children:[a.length===0?t.jsx("tr",{children:t.jsx("td",{colSpan:o+6,children:"Belum ada penugasan mengajar pada tahun ajaran aktif."})}):a.map((r,i)=>r.subjects.map((s,c)=>t.jsxs("tr",{children:[c===0&&t.jsxs(t.Fragment,{children:[t.jsx("td",{rowSpan:r.subjects.length,children:i+1}),t.jsx("td",{rowSpan:r.subjects.length,children:r.nama_lengkap}),t.jsx("td",{className:"teacher-code-cell",rowSpan:r.subjects.length,children:r.kode_guru||"—"})]}),t.jsx("td",{children:f(s)}),(e.length?e:[{id:"empty"}]).map(p=>t.jsx("td",{className:"numeric-cell",children:s.kelasJp[p.id]||""},p.id)),t.jsx("td",{className:"numeric-cell",children:s.totalJp}),c===0&&t.jsx("td",{className:"numeric-cell teacher-total-cell",rowSpan:r.subjects.length,children:r.totalJp})]},`${r.id}-${s.id}`))),t.jsxs("tr",{className:"total-row",children:[t.jsx("th",{colSpan:4,children:"JUMLAH"}),(e.length?e:[{id:"empty"}]).map(r=>t.jsx("th",{className:"numeric-cell",children:l[r.id]||0},r.id)),t.jsx("th",{className:"numeric-cell",children:n}),t.jsx("th",{className:"numeric-cell",children:n})]})]})]}),t.jsx("footer",{className:"print-footer assignment-footer",children:t.jsxs("div",{className:"signature",children:[t.jsxs("span",{children:["Kesugihan, ",m.tanggalCetak]}),t.jsx("span",{children:"Kepala Sekolah"}),t.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})})]})}function L({tahunAjaran:e,tanggalCetak:a,kelas:l,jadwals:n,guruGroups:m,totalJpPerKelas:o,totalJpKeseluruhan:r,preview:i=!1}){const s=j.useMemo(()=>({...T(n),tahunAjaran:e,tanggalCetak:a,semester:e?.semester}),[n,e,a]);return j.useEffect(()=>{if(!e||i||new URLSearchParams(window.location.search).get("preview")==="1")return;const c=window.setTimeout(()=>window.print(),500);return()=>window.clearTimeout(c)},[e]),t.jsxs("div",{className:"schedule-print-root print-area",children:[t.jsx(N,{title:"Cetak Jadwal Pelajaran"}),t.jsx("style",{children:`
                @page { size: A4 portrait; margin: 5mm; }
                .schedule-print-root {
                    background: #e2e8f0;
                    color: #000;
                    font-family: Arial, Helvetica, sans-serif;
                    min-height: 100vh;
                    padding: 18px;
                }
                .schedule-print-root,
                .schedule-print-root * {
                    color: #000 !important;
                    font-family: Arial, Helvetica, sans-serif !important;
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
                .print-table,
                .print-table * {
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
                    background: #eef2f6 !important;
                    font-weight: 700;
                    line-height: 1.1;
                    padding: 0.5mm 0.25mm;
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
                .subject-cell { padding: 0.35mm 0.25mm !important; }
                .schedule-cell-content { display: flex; flex-direction: column; gap: 0; }
                .schedule-entry { display: flex; flex-direction: column; line-height: 1.15; }
                .subject-abbreviation, .teacher-code { font-size: 6.5pt; line-height: 1.15; }
                .subject-abbreviation { font-weight: 400; }
                .teacher-code { font-weight: 700; }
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
                .assignments-table { font-size: 8pt; }
                .assignments-table th, .assignments-table td { padding: 0.3mm 0.2mm; }
                .number-column { width: 4%; }
                .teacher-column { width: 15%; }
                .code-column { width: 6%; }
                .subject-column { width: 13%; }
                .class-jp-column { width: ${Math.max(3,50/Math.max(l.length,1))}%; }
                .sum-column, .teacher-total-column { width: 6%; }
                .assignments-table .class-heading { font-size: 8pt; height: auto; }
                .numeric-cell { white-space: nowrap; }
                .teacher-code-heading, .teacher-code-cell,
                .teacher-total-heading, .teacher-total-cell { font-weight: 700 !important; }
                .total-row th, .total-row td {
                    background: #eef2f6 !important;
                    font-weight: 700 !important;
                }
                .assignment-footer { justify-content: flex-end; }
                @media print {
                    html, body, #app { height: auto !important; overflow: visible !important; background: #fff !important; margin: 0 !important; min-height: 0 !important; }
                    .schedule-print-root {
                        background: #fff !important;
                        color: #000 !important;
                        font-family: Arial, Helvetica, sans-serif !important;
                        height: auto !important;
                        min-height: 0 !important;
                        overflow: visible !important;
                        padding: 0 !important;
                    }
                    .schedule-print-root,
                    .schedule-print-root * {
                        color: #000 !important;
                        font-family: Arial, Helvetica, sans-serif !important;
                    }
                    .print-page {
                        display: flex !important;
                        height: auto !important;
                        min-height: 287mm !important;
                        margin: 0 !important;
                        overflow: visible !important;
                        width: 100% !important;
                        break-inside: avoid !important;
                        page-break-inside: avoid !important;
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
                    .schedule-print-root .timetable th,
                    .schedule-print-root .timetable td {
                        line-height: 1.05 !important;
                        padding: 0.5px 2px !important;
                    }
                    .timetable { table-layout: fixed !important; width: 100% !important; }
                    .day-column { width: 20px; }
                    .time-column { width: 54px; }
                    .period-column { width: 24px; }
                    .day-name { font-size: 6.5pt; white-space: nowrap; }
                    .time-cell { font-size: 6pt; white-space: nowrap; text-align: center; }
                    .period-cell { font-size: 6.5pt; text-align: center; }
                    .schedule-print-root .timetable .period-heading {
                        font-size: 6pt !important;
                        line-height: 1.05 !important;
                    }
                    .schedule-print-root .timetable .class-heading,
                    .schedule-print-root .timetable .subject-cell {
                        font-size: 6.5pt !important;
                        line-height: 1.05 !important;
                        padding: 0.5px 2px !important;
                        text-align: center !important;
                    }
                    .schedule-print-root .timetable .class-heading {
                        letter-spacing: 0 !important;
                        white-space: nowrap !important;
                        overflow-wrap: normal;
                        padding: 0.5px 2px !important;
                    }
                    .timetable tbody tr:not(.activity-row) { height: 13px !important; }
                    .timetable .activity-row { height: 9px !important; }
                    .timetable .subject-cell { padding: 0.35mm 0.25mm !important; }
                    .schedule-entry { line-height: 1.05 !important; }
                    .subject-abbreviation {
                        font-size: 5.9pt !important;
                        font-weight: 400 !important;
                        line-height: 1.05 !important;
                    }
                    .teacher-code {
                        font-size: 6.1pt !important;
                        font-weight: 700 !important;
                        line-height: 1.05 !important;
                    }
                    .activity-row td {
                        background: #eef2f6 !important;
                        font-size: 6pt !important;
                        line-height: 1.05 !important;
                        padding: 0.1mm 0.2mm !important;
                    }
                    .activity-row th { background: #eef2f6 !important; }
                    .schedule-print-root .print-table thead th {
                        background: #eef2f6 !important;
                        line-height: 1.1 !important;
                        padding: 0.5mm 0.25mm !important;
                    }
                    .schedule-print-root .timetable thead th {
                        line-height: 1.05 !important;
                        padding: 0.5px 2px !important;
                    }
                    .timetable-page .print-title {
                        margin-bottom: 4px !important;
                        line-height: 1.05 !important;
                    }
                    .timetable-page .print-title h1 { font-size: 10pt !important; }
                    .timetable-page .print-title h2 { font-size: 9.5pt !important; }
                    .timetable-page .print-footer {
                        margin-top: 4px !important;
                        padding-top: 0 !important;
                    }
                    .timetable-note,
                    .timetable-page .signature,
                    .timetable-page .signature * {
                        font-size: 6.5pt !important;
                        line-height: 1.05 !important;
                    }
                    .timetable-page .signature { gap: 1px !important; }
                    .timetable-page .signature strong { margin-top: 4px !important; }
                    .print-footer { padding-top: 1mm; }
                    .print-area * { opacity: 1 !important; visibility: visible !important; position: static !important; }
                    .print-area > .print-page { width: 100% !important; }
                    .schedule-print-root .assignments-table th,
                    .schedule-print-root .assignments-table td {
                        font-size: 8pt !important;
                        line-height: 1.05 !important;
                        padding: 0.3mm 0.2mm !important;
                    }
                    .schedule-print-root .assignments-table .class-heading {
                        font-size: 8pt !important;
                        height: auto !important;
                        line-height: 1.05 !important;
                        padding: 0.5mm 0.2mm !important;
                        white-space: normal !important;
                        overflow-wrap: normal !important;
                        word-break: normal !important;
                    }
                    .assignments-table .teacher-code-cell,
                    .assignments-table .teacher-total-cell,
                    .assignments-table .total-row th,
                    .assignments-table .total-row td { font-weight: 700 !important; }
                    .assignments-table .total-row th,
                    .assignments-table .total-row td { background: #eef2f6 !important; }
                    .assignments-table tbody tr {
                        break-inside: avoid;
                        page-break-inside: avoid;
                    }
                    .timetable-page {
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
            `}),i?null:t.jsx(R,{}),t.jsx(z,{classes:l,scheduleGrid:s}),t.jsx(D,{classes:l,guruGroups:m,totalJpPerKelas:o,totalJpKeseluruhan:r,scheduleGrid:s})]})}export{L as default};
