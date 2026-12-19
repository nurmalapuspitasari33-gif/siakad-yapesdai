import{r as x,j as e,H as E}from"./app-D0VeQJ2D.js";const K=[{value:"senin",label:"Senin",periods:9},{value:"selasa",label:"Selasa",periods:9},{value:"rabu",label:"Rabu",periods:9},{value:"kamis",label:"Kamis",periods:9},{value:"jumat",label:"Jumat",periods:5},{value:"sabtu",label:"Sabtu",periods:9}],T=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-10.40","10.40-11.20","11.20-12.00","12.30-13.10","13.10-13.45"],R=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-11.00"],D={senin:[[2,4],[5,7],[8,9]],selasa:[[1,4],[5,7],[8,9]],rabu:[[1,4],[5,7],[8,9]],kamis:[[1,4],[5,7],[8,9]],jumat:[[1,4],[5,5]],sabtu:[[2,4],[5,7],[8,9]]},$=[{code:"PAIBP",abbreviation:"PAIBP",names:["pendidikan agama islam","pendidikan agama dan budi pekerti","paibp"]},{code:"BTQ",abbreviation:"BTQ",names:["baca tulis","btq"]},{code:"NAHWU",abbreviation:"NAHWU",names:["nahwu"]},{code:"FIQIH",abbreviation:"FIQIH",names:["fiqih","fikih"]},{code:"NU",abbreviation:"NU",names:["ke nu an","aswaja"]},{code:"PNCSL",abbreviation:"PNCSL",names:["pendidikan pancasila"]},{code:"BIND",abbreviation:"B.IND",names:["bahasa indonesia"]},{code:"BING",abbreviation:"B.ING",names:["bahasa inggris"]},{code:"BJW",abbreviation:"B.JW",names:["bahasa jawa"]},{code:"MTK",abbreviation:"MTK",names:["matematika"]},{code:"SJRH",abbreviation:"SJRH",names:["sejarah"]},{code:"PJOK",abbreviation:"PJOK",names:["jasmani","pjok","olahraga dan kesehatan"]},{code:"SRUPA",abbreviation:"S.RUPA",names:["seni rupa"]},{code:"BK",abbreviation:"BK",names:["bimbingan","bk"]},{code:"INFOR",abbreviation:"INFOR",names:["informatika"]},{code:"KKA",abbreviation:"KKA",names:["koding","kka"]},{code:"PIPAS",abbreviation:"PIPAS",names:["pipas","projek ilmu"]},{code:"DDAKL",abbreviation:"DDAKL",names:["dasar dasar akl","akuntansi dan keuangan lembaga"]},{code:"DDTF",abbreviation:"DDTF",names:["dasar dasar teknologi farmasi","dasar dasar teknik fabrikasi"]},{code:"DDTO",abbreviation:"DDTO",names:["dasar dasar teknik otomotif"]},{code:"AK",abbreviation:"AK",names:["akuntansi"]},{code:"BISDIG",abbreviation:"BISDIG",names:["bisnis digital"]},{code:"FI",abbreviation:"FI",names:["farmasi industri"]},{code:"LFARM",abbreviation:"L.FARM",names:["layanan farmasi"]},{code:"TKR",abbreviation:"TKR",names:["teknik kendaraan ringan"]},{code:"TSM",abbreviation:"TSM",names:["teknik sepeda motor"]},{code:"TLAS",abbreviation:"T.LAS",names:["teknik pengelasan"]},{code:"KIK",abbreviation:"KIK",names:["kreativitas inovasi","kik","kimia industri"]}],N=[{value:"all",label:"Semua (Induk + Kode Guru)"},{value:"timetable",label:"Jadwal Induk Saja"},{value:"assignments",label:"Daftar Kode Guru Saja"}];function j(t){return String(t??"").normalize("NFD").replace(/[\u0300-\u036f]/g,"").toLowerCase().replace(/[^a-z0-9]+/g," ").trim()}function A(t){return j(t).replace(/\s/g,"").toUpperCase()}function v(t){const a=A(t?.kode_mapel),s=j(t?.nama_mapel),l=$.find(d=>A(d.code)===a||d.names.some(c=>s.includes(j(c))));if(l)return l.abbreviation;const i=String(t?.singkatan??"").trim();return i?i.toUpperCase():a&&a.length<=8?a:s.split(" ").filter(Boolean).map(d=>d[0]).join("").slice(0,5).toUpperCase()||"—"}function S(t){return t==="ganjil"?"GANJIL":t==="genap"?"GENAP":"—"}function u(t,a,s){return`${String(t).toLowerCase()}:${a}:${s}`}function _(t){const a=String(t.hari??"").toLowerCase(),s=Number(t.jam_ke_mulai),l=s+(Number(t.jumlah_jp)||1)-1,i=a==="jumat"?5:9,d=D[a];if(!d||s<1||l>i)return[];const c=[];let r=s;for(;r<=l;){const m=d.find(([o,n])=>r>=o&&r<=n);if(!m)return[];const p=Math.min(m[1],l);c.push({start:r,end:p,periods:Array.from({length:p-r+1},(o,n)=>r+n)}),r=p+1}return c}function B(t){const a=new Map,s=[],l=new Set;t.forEach(r=>{const m=String(r.hari??"").toLowerCase(),p=_(r),o=["senin","sabtu"].includes(m)&&Number(r.jam_ke_mulai)===1;!p.length||o||(l.add(r.id),p.forEach(n=>{s.push({schedule:r,segment:n}),n.periods.forEach(h=>{const b=u(m,r.kelas_id,h);a.set(b,[...a.get(b)??[],r])})}))});const i=new Map,d=new Set,c=new Map;return s.forEach(({schedule:r,segment:m})=>{if(m.periods.some(n=>(a.get(u(r.hari,r.kelas_id,n))??[]).length>1))return;const o=u(r.hari,r.kelas_id,m.start);i.set(o,{schedule:r,rowSpan:m.periods.length,endsDay:m.end===(String(r.hari).toLowerCase()==="jumat"?5:9)}),m.periods.forEach(n=>{const h=u(r.hari,r.kelas_id,n);c.set(h,new Set([...c.get(h)??[],r.id])),n!==m.start&&d.add(h)})}),{occupants:a,mergedStarts:i,mergedCovered:d,mergedSchedulesBySlot:c,unmappedSchedules:t.filter(r=>!l.has(r.id))}}function w(t,a,s="",l=""){return{key:t,type:"activity",activity:a,time:s,period:l}}function H(t){const a=[],s=t.value==="jumat"?R:T,l={senin:"UPACARA/PEMBINAAN KESISWAAN&BK/APEL/PEMBINAAN KESISWAAN&BK",sabtu:"SABTU SEHAT/MUJAHADAH"};for(let i=1;i<=t.periods;i+=1){const d=s[i-1];i===1&&l[t.value]?a.push(w(`opening-${t.value}`,l[t.value],d,i)):a.push({key:`period-${i}`,type:"period",period:i,time:d}),i===4&&a.push(w("duha","SHOLAT DUHA BERJAMAAH / ISTIRAHAT","09.40-10.00")),i===7&&t.value!=="jumat"&&a.push(w("dzuhur","SHOLAT DZUHUR BERJAMAAH","12.00-12.30"))}return a}function L({schedule:t}){return e.jsx("strong",{className:"teacher-code",children:t.guru?.kode_guru||"—"})}function k({schedules:t}){return e.jsx("div",{className:"schedule-cell-content",children:t.map(a=>e.jsxs("div",{className:"schedule-entry",children:[e.jsx("strong",{className:"subject-abbreviation",children:v(a.mataPelajaran)}),e.jsx(L,{schedule:a})]},a.id))})}function z({classes:t,placeholder:a="KELAS"}){return t.length?t.map(s=>e.jsx("th",{className:"class-heading",children:s.nama_kelas},s.id)):e.jsx("th",{className:"class-heading",children:a})}function C({classes:t,scheduleGrid:a,landscape:s}){const l=t.length||1;return e.jsx("section",{className:"print-paper timetable-paper",children:e.jsxs("div",{className:"paper-content timetable-content",children:[e.jsxs("header",{className:"print-title",children:[e.jsxs("h1",{children:["JADWAL MATA PELAJARAN SEMESTER ",S(a.semester)]}),e.jsxs("h2",{children:["TAHUN AJARAN ",a.tahunAjaran?.nama_tahun??"—"]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsxs("table",{className:`print-table timetable${s?" timetable-landscape":""}`,children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"day-column"}),e.jsx("col",{className:"time-column"}),e.jsx("col",{className:"period-column"}),(t.length?t:[{id:"empty"}]).map(i=>e.jsx("col",{style:{width:`calc((100% - 34mm) / ${l})`}},i.id))]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{className:"day-heading",children:"HARI"}),e.jsx("th",{children:"WAKTU"}),e.jsx("th",{className:"period-heading",children:"JAM KE-"}),e.jsx(z,{classes:t})]})}),e.jsx("tbody",{children:K.map(i=>{const d=H(i);return d.map((c,r)=>e.jsxs("tr",{className:[r===d.length-1?"day-end":"",c.type==="activity"?"activity-row":""].filter(Boolean).join(" "),children:[r===0&&e.jsx("th",{className:"day-name",rowSpan:d.length,children:i.label}),e.jsx("td",{className:"time-cell",children:c.time}),e.jsx("td",{className:"period-cell",children:c.period}),c.type==="activity"?e.jsx("td",{className:"activity-cell",colSpan:l,children:c.activity}):(t.length?t:[{id:"empty"}]).map(m=>{const p=u(i.value,m.id,c.period);if(a.mergedCovered.has(p))return null;const o=a.mergedStarts.get(p);if(o)return e.jsx("td",{className:`subject-cell${o.endsDay?" day-end-cell":""}`,rowSpan:o.rowSpan,children:e.jsx(k,{schedules:[o.schedule]})},m.id);const n=(a.occupants.get(p)??[]).filter(h=>!a.mergedSchedulesBySlot.get(p)?.has(h.id));return e.jsx("td",{className:"subject-cell",children:n.length?e.jsx(k,{schedules:n}):null},m.id)})]},`${i.value}-${c.key}`))})})]}),e.jsxs("footer",{className:"page-footer timetable-footer",children:[a.unmappedSchedules.length>0&&e.jsxs("p",{className:"unmapped-note",children:["Jadwal di luar kisi:"," ",a.unmappedSchedules.map(i=>`${i.hari} ${i.kelas} ${i.jam_mulai}-${i.jam_selesai} ${v(i.mataPelajaran)} ${i.guru?.kode_guru||""}`).join("; ")]}),e.jsxs("div",{className:"timetable-footer-row",children:[e.jsx("p",{className:"timetable-note",children:"NB: Melaksanakan sholat Duha 15 menit di mushola pada jam sebelum istirahat dan didampingi oleh guru mapel jam ke-4."}),e.jsxs("div",{className:"signature",children:[e.jsxs("span",{children:["Kesugihan, ",a.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})]})]})]})})}function U({classes:t,guruGroups:a,totalJpPerKelas:s,totalJpKeseluruhan:l,scheduleGrid:i,landscape:d,rowCount:c,assignmentFontSize:r,isSecondPage:m}){const p=t.length||1;return e.jsx("section",{className:`print-paper assignment-paper${m?" second-print-page":""}`,children:e.jsxs("div",{className:"paper-content assignment-content",children:[e.jsxs("header",{className:"print-title",children:[e.jsx("h1",{children:"PEMBAGIAN TUGAS MENGAJAR & DAFTAR KODE GURU"}),e.jsxs("h2",{children:["SEMESTER ",S(i.semester)," ","TAHUN AJARAN ",i.tahunAjaran?.nama_tahun??"—"]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsxs("table",{className:"print-table assignments-table",style:{fontSize:`${r}pt`},children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"number-column"}),e.jsx("col",{className:"teacher-column"}),e.jsx("col",{className:"code-column"}),e.jsx("col",{className:"subject-column"}),(t.length?t:[{id:"empty"}]).map(o=>e.jsx("col",{style:{width:`calc((100% - 93mm) / ${p})`}},o.id)),e.jsx("col",{className:"sum-column"}),e.jsx("col",{className:"teacher-total-column"})]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{children:"NO"}),e.jsx("th",{children:"NAMA GURU"}),e.jsx("th",{children:"KODE"}),e.jsx("th",{children:"MATA PELAJARAN"}),e.jsx(z,{classes:t}),e.jsx("th",{children:"JML JP"}),e.jsx("th",{children:"TOTAL JP"})]})}),e.jsxs("tbody",{children:[a.length?a.map((o,n)=>o.subjects.map((h,b)=>e.jsxs("tr",{children:[b===0&&e.jsxs(e.Fragment,{children:[e.jsx("td",{rowSpan:o.subjects.length,children:n+1}),e.jsx("td",{rowSpan:o.subjects.length,children:o.nama_lengkap}),e.jsx("td",{className:"teacher-code-cell",rowSpan:o.subjects.length,children:o.kode_guru||"—"})]}),e.jsx("td",{className:"assignment-subject",children:h.nama_mapel||v(h)}),(t.length?t:[{id:"empty"}]).map(g=>e.jsx("td",{className:"numeric-cell",children:h.kelasJp[g.id]||""},g.id)),e.jsx("td",{className:"numeric-cell",children:h.totalJp}),b===0&&e.jsx("td",{className:"numeric-cell teacher-total-cell",rowSpan:o.subjects.length,children:o.totalJp})]},`${o.id}-${h.id}`))):e.jsx("tr",{children:e.jsx("td",{colSpan:p+6,children:"Belum ada penugasan mengajar pada tahun ajaran ini."})}),e.jsxs("tr",{className:"total-row",children:[e.jsx("th",{colSpan:4,children:"JUMLAH"}),(t.length?t:[{id:"empty"}]).map(o=>e.jsx("th",{className:"numeric-cell",children:s[o.id]||0},o.id)),e.jsx("th",{className:"numeric-cell",colSpan:2,children:l})]})]})]}),e.jsx("footer",{className:"page-footer assignment-footer",children:e.jsxs("div",{className:"signature",children:[e.jsxs("span",{children:["Kesugihan, ",i.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})})]})})}function J({mode:t,onModeChange:a,tahunAjaran:s}){return e.jsxs("div",{className:"print-toolbar no-print",children:[e.jsxs("label",{children:[e.jsx("span",{children:"Pilihan cetak"}),e.jsx("select",{value:t,onChange:l=>a(l.target.value),children:N.map(l=>e.jsx("option",{value:l.value,children:l.label},l.value))})]}),e.jsx("button",{type:"button",onClick:()=>window.print(),children:"Cetak / Simpan PDF"}),e.jsx("a",{href:route("admin.jadwal.index",{tahun_ajaran_id:s?.id,semester:s?.semester}),children:"Kembali"})]})}function F(){if(typeof window>"u")return"all";const t=new URLSearchParams(window.location.search).get("mode");return N.some(a=>a.value===t)?t:"all"}function W({tahunAjaran:t,tanggalCetak:a,kelas:s,jadwals:l,guruGroups:i,totalJpPerKelas:d,totalJpKeseluruhan:c,preview:r=!1}){const[m,p]=x.useState(F),o=x.useMemo(()=>({...B(l),tahunAjaran:t,tanggalCetak:a,semester:t?.semester}),[l,t,a]),n=s.length>12,h=i.reduce((f,I)=>f+I.subjects.length,1),b=Math.max(n?3.2:4.2,Math.min(n?5.4:7,7-Math.max(0,h-35)*.045-Math.max(0,s.length-10)*.16)),g=n?"330mm":"215mm",y=n?"215mm":"330mm",M=n?"318mm":"203mm",P=n?"203mm":"318mm";return x.useEffect(()=>{if(!t||r)return;const f=window.setTimeout(()=>window.print(),500);return()=>window.clearTimeout(f)},[m,r,t]),e.jsxs("main",{className:`jadwal-print-app mode-${m}`,style:{"--paper-width":g,"--paper-height":y,"--content-width":M,"--content-height":P,"--period-row-height":n?"2.6mm":"4mm","--activity-row-height":n?"2.2mm":"3mm","--timetable-font-size":n?"4.3pt":"6pt","--entry-font-size":n?"3.8pt":"5.4pt"},children:[e.jsx(E,{title:"Cetak Jadwal Pelajaran"}),e.jsx("style",{children:`
                @page { size: ${g} ${y}; margin: 6mm; }
                * { box-sizing: border-box; }
                html, body, #app { min-height: 100%; margin: 0; }
                body { background: #e5e7eb; color: #111827; font-family: Arial, Helvetica, sans-serif; }
                .jadwal-print-app { min-height: 100vh; padding: 16px; }
                .print-toolbar {
                    align-items: center;
                    display: flex;
                    flex-wrap: wrap;
                    gap: 10px;
                    justify-content: center;
                    margin: 0 auto 16px;
                    max-width: 100%;
                }
                .print-toolbar label { align-items: center; display: flex; flex-wrap: wrap; gap: 8px; }
                .print-toolbar select, .print-toolbar button, .print-toolbar a {
                    background: #fff;
                    border: 1px solid #334155;
                    border-radius: 6px;
                    color: #0f172a;
                    font: 600 13px Arial, Helvetica, sans-serif;
                    min-height: 36px;
                    padding: 7px 11px;
                    text-decoration: none;
                }
                .print-toolbar button { cursor: pointer; }
                .paper-stack { align-items: center; display: flex; flex-direction: column; gap: 14px; max-width: 100%; overflow-x: auto; }
                .print-paper {
                    background: #fff;
                    box-shadow: 0 2px 12px rgb(15 23 42 / 14%);
                    flex: 0 0 auto;
                    height: var(--paper-height);
                    overflow: hidden;
                    padding: 6mm;
                    width: var(--paper-width);
                }
                .paper-content { display: flex; flex-direction: column; height: 100%; overflow: hidden; width: 100%; }
                .print-title { flex: 0 0 auto; line-height: 1.15; margin: 0 0 2mm; text-align: center; }
                .print-title h1, .print-title h2 { font-size: 9pt; font-weight: 700; margin: 0; }
                .print-title h1 { font-size: 10pt; }
                .print-table {
                    border-collapse: collapse;
                    color: #000;
                    flex: 0 0 auto;
                    table-layout: fixed;
                    width: 100%;
                }
                .print-table th, .print-table td {
                    border: 1px solid #000;
                    line-height: 1;
                    overflow-wrap: anywhere;
                    padding: 0.25mm;
                    text-align: center;
                    vertical-align: middle;
                }
                .print-table thead th { background: #eef2f6; font-weight: 700; padding: 0.7mm 0.3mm; }
                .timetable { font-size: var(--timetable-font-size); }
                .day-column { width: 7mm; }
                .time-column { width: 18mm; }
                .period-column { width: 9mm; }
                .day-heading, .day-name {
                    font-weight: 700;
                    text-align: center;
                    vertical-align: middle;
                    writing-mode: vertical-rl;
                }
                .day-heading { transform: rotate(180deg); }
                .day-name { font-size: var(--timetable-font-size); transform: rotate(180deg); }
                .time-cell { font-size: var(--timetable-font-size); white-space: nowrap; }
                .period-heading, .period-cell { text-align: center; white-space: nowrap; }
                .class-heading { font-size: var(--timetable-font-size); line-height: 1.05 !important; overflow-wrap: anywhere; }
                .timetable tbody tr:not(.activity-row) { height: var(--period-row-height); }
                .timetable tbody tr.activity-row { height: var(--activity-row-height); }
                .subject-cell { padding: 0.15mm !important; }
                .schedule-cell-content, .schedule-entry { display: flex; flex-direction: column; }
                .schedule-entry { line-height: 0.9; }
                .subject-abbreviation, .teacher-code { font-size: var(--entry-font-size); line-height: 0.92; overflow-wrap: anywhere; }
                .subject-abbreviation, .teacher-code-cell, .teacher-total-cell { font-weight: 700; }
                .activity-row td { background: #eef2f6; font-weight: 700; line-height: 1 !important; padding: 0.15mm 0.3mm; }
                .day-end th, .day-end td, .day-end-cell { border-bottom-width: 1.5px; }
                .page-footer { flex: 0 0 auto; margin-top: auto; padding-top: 2mm; }
                .timetable-footer-row { align-items: flex-end; display: flex; gap: 4mm; justify-content: space-between; }
                .timetable-note { flex: 1; font-size: 6pt; line-height: 1.15; margin: 0; }
                .unmapped-note { font-size: 5pt; line-height: 1.1; margin: 0 0 1mm; }
                .signature { display: flex; flex: 0 0 52mm; flex-direction: column; font-size: 6.5pt; gap: 1mm; text-align: center; }
                .signature strong { margin-top: 6mm; text-decoration: underline; }
                .assignments-table { font-size: 6pt; }
                .assignments-table th, .assignments-table td { padding: 0.35mm 0.25mm; }
                .number-column { width: 6mm; }
                .teacher-column { width: 29mm; }
                .code-column { width: 10mm; }
                .subject-column { width: 24mm; }
                .sum-column, .teacher-total-column { width: 12mm; }
                .assignments-table .class-heading { font-size: inherit; }
                .assignment-subject { text-align: left !important; }
                .numeric-cell { white-space: nowrap; }
                .total-row th, .total-row td { background: #eef2f6; font-weight: 700; }
                .assignment-footer { display: flex; justify-content: flex-end; }
                .mode-all .second-print-page { break-before: page; page-break-before: always; }
                .timetable-landscape .class-heading { font-size: 4.1pt; }
                .mode-assignments .assignments-table tbody tr { break-inside: avoid; page-break-inside: avoid; }
                @media screen {
                    .jadwal-print-app { padding: 24px 16px 48px; }
                    .paper-stack {
                        align-items: stretch;
                        gap: 32px;
                        margin: 0 auto;
                        max-width: 1400px;
                        overflow-x: auto;
                        width: 100%;
                    }
                    .print-paper {
                        box-shadow: 0 2px 12px rgb(15 23 42 / 14%);
                        height: auto;
                        max-height: none;
                        min-width: 980px;
                        overflow: visible;
                        padding: 14mm 12mm;
                        width: 100%;
                    }
                    .paper-content {
                        height: auto;
                        min-height: 0;
                        overflow: visible;
                    }
                    .print-title { margin-bottom: 5mm; }
                    .print-title h1 { font-size: 16pt; }
                    .print-title h2 { font-size: 13pt; }
                    .print-table { font-size: 9pt; }
                    .print-table th, .print-table td {
                        line-height: 1.25;
                        overflow-wrap: normal;
                        padding: 5px 7px;
                        white-space: normal;
                    }
                    .print-table thead th {
                        padding: 8px 7px;
                        white-space: normal;
                    }
                    .timetable { font-size: 9pt; }
                    .timetable th, .timetable td { min-height: 28px; }
                    .timetable tbody tr:not(.activity-row), .timetable tbody tr.activity-row {
                        height: auto;
                    }
                    .timetable .day-column { width: 46px; }
                    .timetable .time-column { width: 82px; }
                    .timetable .period-column { width: 58px; }
                    .timetable .day-heading, .timetable .day-name {
                        font-size: 9pt;
                        transform: none;
                        writing-mode: horizontal-tb;
                    }
                    .timetable .time-cell, .timetable .period-cell,
                    .timetable .class-heading { font-size: 9pt; }
                    .subject-abbreviation, .teacher-code { font-size: 9pt; line-height: 1.15; }
                    .activity-row td { font-size: 9pt; padding: 7px; }
                    .page-footer { margin-top: 18px; }
                    .timetable-note, .unmapped-note { font-size: 8pt; }
                    .signature { flex-basis: 240px; font-size: 9pt; }
                    .signature strong { margin-top: 28px; }
                    .assignments-table {
                        font-size: 9pt !important;
                        min-width: 1120px;
                    }
                    .assignments-table th, .assignments-table td {
                        line-height: 1.2;
                        padding: 7px 6px;
                        white-space: normal;
                    }
                    .assignments-table .number-column,
                    .assignments-table th:nth-child(1) { min-width: 48px; }
                    .assignments-table th:nth-child(2) { min-width: 180px; }
                    .assignments-table th:nth-child(3) { min-width: 72px; }
                    .assignments-table th:nth-child(4) { min-width: 190px; }
                    .assignments-table th:last-child,
                    .assignments-table th:nth-last-child(2) { min-width: 78px; }
                    .assignment-subject { min-width: 190px; }
                    .assignment-footer { margin-top: 24px; }
                    .mode-all .second-print-page { break-before: auto; margin-top: 32px; page-break-before: auto; }
                }
                @media print {
                    html, body, #app { background: #fff !important; height: auto !important; min-height: 0 !important; overflow: visible !important; }
                    body * { visibility: hidden !important; }
                    .jadwal-print-app, .jadwal-print-app * { visibility: visible !important; }
                    .jadwal-print-app {
                        background: #fff !important;
                        left: 0;
                        min-height: 0 !important;
                        padding: 0 !important;
                        position: absolute;
                        top: 0;
                        width: 100%;
                    }
                    .no-print { display: none !important; }
                    .paper-stack { align-items: stretch; display: block; overflow: visible; width: 100%; }
                    .print-paper {
                        box-shadow: none !important;
                        break-inside: avoid !important;
                        height: var(--content-height) !important;
                        margin: 0 !important;
                        overflow: hidden !important;
                        padding: 0 !important;
                        width: var(--content-width) !important;
                    }
                    .print-title { margin-bottom: 1.5mm; }
                    .print-title h1 { font-size: ${n?"8pt":"10pt"}; }
                    .print-title h2 { font-size: ${n?"7pt":"9pt"}; }
                    .timetable { font-size: var(--timetable-font-size) !important; }
                    .timetable .day-column { width: 7mm; }
                    .timetable .time-column { width: 18mm; }
                    .timetable .period-column { width: 9mm; }
                    .timetable th, .timetable td { padding: ${n?"0.1mm":"0.2mm"} !important; }
                    .timetable tbody tr:not(.activity-row) { height: var(--period-row-height) !important; }
                    .timetable tbody tr.activity-row { height: var(--activity-row-height) !important; }
                    .timetable .time-cell { white-space: nowrap !important; }
                    .timetable .day-heading, .timetable .day-name {
                        transform: rotate(180deg);
                        writing-mode: vertical-rl !important;
                    }
                    .timetable .class-heading { font-size: ${n?"4.1pt":"5.5pt"} !important; }
                    .subject-abbreviation, .teacher-code { font-size: ${n?"3.8pt":"5.2pt"} !important; line-height: 0.9 !important; }
                    .activity-row td { font-size: ${n?"4pt":"5.6pt"} !important; }
                    .timetable-footer-row { gap: 3mm; }
                    .timetable-note, .signature { font-size: ${n?"4.5pt":"5.8pt"} !important; }
                    .signature { flex-basis: 48mm; }
                    .signature strong { margin-top: ${n?"3mm":"5mm"}; }
                    .assignments-table { font-size: ${b}pt !important; }
                    .assignments-table th, .assignments-table td { padding: ${h>65?"0.12mm":"0.3mm"} !important; }
                    .assignments-table .class-heading { font-size: inherit !important; }
                    .assignments-table tbody tr { break-inside: avoid; page-break-inside: avoid; }
                    .assignment-footer .signature { font-size: ${n?"5pt":"6.5pt"} !important; }
                    .mode-timetable .timetable-paper { break-after: auto; page-break-after: auto; }
                    .mode-assignments .assignment-paper { break-before: auto; page-break-before: auto; }
                    .mode-all .second-print-page { break-before: page; page-break-before: always; }
                    .print-table { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                }
            `}),e.jsx(J,{mode:m,onModeChange:p,tahunAjaran:t}),e.jsxs("div",{className:"paper-stack",children:[m!=="assignments"&&e.jsx(C,{classes:s,scheduleGrid:o,landscape:n}),m!=="timetable"&&e.jsx(U,{classes:s,guruGroups:i,totalJpPerKelas:d,totalJpKeseluruhan:c,scheduleGrid:o,landscape:n,rowCount:h,assignmentFontSize:b,isSecondPage:m==="all"})]})]})}export{W as default};
