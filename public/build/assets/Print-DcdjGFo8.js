import{r as f,j as e,H as E}from"./app-CBeiExn8.js";const K=[{value:"senin",label:"Senin",periods:9},{value:"selasa",label:"Selasa",periods:9},{value:"rabu",label:"Rabu",periods:9},{value:"kamis",label:"Kamis",periods:9},{value:"jumat",label:"Jumat",periods:5},{value:"sabtu",label:"Sabtu",periods:9}],T=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-10.40","10.40-11.20","11.20-12.00","12.30-13.10","13.10-13.45"],R=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-11.00"],$={senin:[[2,4],[5,7],[8,9]],selasa:[[1,4],[5,7],[8,9]],rabu:[[1,4],[5,7],[8,9]],kamis:[[1,4],[5,7],[8,9]],jumat:[[1,4],[5,5]],sabtu:[[2,4],[5,7],[8,9]]},D=[{code:"PAIBP",abbreviation:"PAIBP",names:["pendidikan agama islam","pendidikan agama dan budi pekerti","paibp"]},{code:"BTQ",abbreviation:"BTQ",names:["baca tulis","btq"]},{code:"NAHWU",abbreviation:"NAHWU",names:["nahwu"]},{code:"FIQIH",abbreviation:"FIQIH",names:["fiqih","fikih"]},{code:"NU",abbreviation:"NU",names:["ke nu an","aswaja"]},{code:"PNCSL",abbreviation:"PNCSL",names:["pendidikan pancasila"]},{code:"BIND",abbreviation:"B.IND",names:["bahasa indonesia"]},{code:"BING",abbreviation:"B.ING",names:["bahasa inggris"]},{code:"BJW",abbreviation:"B.JW",names:["bahasa jawa"]},{code:"MTK",abbreviation:"MTK",names:["matematika"]},{code:"SJRH",abbreviation:"SJRH",names:["sejarah"]},{code:"PJOK",abbreviation:"PJOK",names:["jasmani","pjok","olahraga dan kesehatan"]},{code:"SRUPA",abbreviation:"S.RUPA",names:["seni rupa"]},{code:"BK",abbreviation:"BK",names:["bimbingan","bk"]},{code:"INFOR",abbreviation:"INFOR",names:["informatika"]},{code:"KKA",abbreviation:"KKA",names:["koding","kka"]},{code:"PIPAS",abbreviation:"PIPAS",names:["pipas","projek ilmu"]},{code:"DDAKL",abbreviation:"DDAKL",names:["dasar dasar akl","akuntansi dan keuangan lembaga"]},{code:"DDTF",abbreviation:"DDTF",names:["dasar dasar teknologi farmasi","dasar dasar teknik fabrikasi"]},{code:"DDTO",abbreviation:"DDTO",names:["dasar dasar teknik otomotif"]},{code:"AK",abbreviation:"AK",names:["akuntansi"]},{code:"BISDIG",abbreviation:"BISDIG",names:["bisnis digital"]},{code:"FI",abbreviation:"FI",names:["farmasi industri"]},{code:"LFARM",abbreviation:"L.FARM",names:["layanan farmasi"]},{code:"TKR",abbreviation:"TKR",names:["teknik kendaraan ringan"]},{code:"TSM",abbreviation:"TSM",names:["teknik sepeda motor"]},{code:"TLAS",abbreviation:"T.LAS",names:["teknik pengelasan"]},{code:"KIK",abbreviation:"KIK",names:["kreativitas inovasi","kik","kimia industri"]}],k=[{value:"all",label:"Semua (Induk + Kode Guru)"},{value:"timetable",label:"Jadwal Induk Saja"},{value:"assignments",label:"Daftar Kode Guru Saja"}];function j(t){return String(t??"").normalize("NFD").replace(/[\u0300-\u036f]/g,"").toLowerCase().replace(/[^a-z0-9]+/g," ").trim()}function A(t){return j(t).replace(/\s/g,"").toUpperCase()}function v(t){const a=A(t?.kode_mapel),l=j(t?.nama_mapel),o=D.find(d=>A(d.code)===a||d.names.some(c=>l.includes(j(c))));if(o)return o.abbreviation;const n=String(t?.singkatan??"").trim();return n?n.toUpperCase():a&&a.length<=8?a:l.split(" ").filter(Boolean).map(d=>d[0]).join("").slice(0,5).toUpperCase()||"—"}function S(t){return t==="ganjil"?"GANJIL":t==="genap"?"GENAP":"—"}function u(t,a,l){return`${String(t).toLowerCase()}:${a}:${l}`}function _(t){const a=String(t.hari??"").toLowerCase(),l=Number(t.jam_ke_mulai),o=l+(Number(t.jumlah_jp)||1)-1,n=a==="jumat"?5:9,d=$[a];if(!d||l<1||o>n)return[];const c=[];let s=l;for(;s<=o;){const m=d.find(([r,i])=>s>=r&&s<=i);if(!m)return[];const p=Math.min(m[1],o);c.push({start:s,end:p,periods:Array.from({length:p-s+1},(r,i)=>s+i)}),s=p+1}return c}function B(t){const a=new Map,l=[],o=new Set;t.forEach(s=>{const m=String(s.hari??"").toLowerCase(),p=_(s),r=["senin","sabtu"].includes(m)&&Number(s.jam_ke_mulai)===1;!p.length||r||(o.add(s.id),p.forEach(i=>{l.push({schedule:s,segment:i}),i.periods.forEach(h=>{const b=u(m,s.kelas_id,h);a.set(b,[...a.get(b)??[],s])})}))});const n=new Map,d=new Set,c=new Map;return l.forEach(({schedule:s,segment:m})=>{if(m.periods.some(i=>(a.get(u(s.hari,s.kelas_id,i))??[]).length>1))return;const r=u(s.hari,s.kelas_id,m.start);n.set(r,{schedule:s,rowSpan:m.periods.length,endsDay:m.end===(String(s.hari).toLowerCase()==="jumat"?5:9)}),m.periods.forEach(i=>{const h=u(s.hari,s.kelas_id,i);c.set(h,new Set([...c.get(h)??[],s.id])),i!==m.start&&d.add(h)})}),{occupants:a,mergedStarts:n,mergedCovered:d,mergedSchedulesBySlot:c,unmappedSchedules:t.filter(s=>!o.has(s.id))}}function w(t,a,l="",o=""){return{key:t,type:"activity",activity:a,time:l,period:o}}function H(t){const a=[],l=t.value==="jumat"?R:T,o={senin:"UPACARA/PEMBINAAN KESISWAAN&BK/APEL/PEMBINAAN KESISWAAN&BK",sabtu:"SABTU SEHAT/MUJAHADAH"};for(let n=1;n<=t.periods;n+=1){const d=l[n-1];n===1&&o[t.value]?a.push(w(`opening-${t.value}`,o[t.value],d,n)):a.push({key:`period-${n}`,type:"period",period:n,time:d}),n===4&&a.push(w("duha","SHOLAT DUHA BERJAMAAH / ISTIRAHAT","09.40-10.00")),n===7&&t.value!=="jumat"&&a.push(w("dzuhur","SHOLAT DZUHUR BERJAMAAH","12.00-12.30"))}return a}function L({schedule:t}){return e.jsx("strong",{className:"teacher-code",children:t.guru?.kode_guru||"—"})}function N({schedules:t}){return e.jsx("div",{className:"schedule-cell-content",children:t.map(a=>e.jsxs("div",{className:"schedule-entry",children:[e.jsx("strong",{className:"subject-abbreviation",children:v(a.mataPelajaran)}),e.jsx(L,{schedule:a})]},a.id))})}function z({classes:t,placeholder:a="KELAS"}){return t.length?t.map(l=>e.jsx("th",{className:"class-heading",children:l.nama_kelas},l.id)):e.jsx("th",{className:"class-heading",children:a})}function C({classes:t,scheduleGrid:a,landscape:l}){const o=t.length||1;return e.jsx("section",{className:"print-paper timetable-paper",children:e.jsxs("div",{className:"paper-content timetable-content",children:[e.jsxs("header",{className:"print-title",children:[e.jsxs("h1",{children:["JADWAL MATA PELAJARAN SEMESTER ",S(a.semester)]}),e.jsxs("h2",{children:["TAHUN AJARAN ",a.tahunAjaran?.nama_tahun??"—"]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsx("div",{className:"overflow-x-auto timetable-table-scroll",children:e.jsxs("table",{className:`print-table timetable${l?" timetable-landscape":""}`,children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"day-column"}),e.jsx("col",{className:"time-column"}),e.jsx("col",{className:"period-column"}),(t.length?t:[{id:"empty"}]).map(n=>e.jsx("col",{style:{width:`calc((100% - 34mm) / ${o})`}},n.id))]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{className:"day-heading",children:"HARI"}),e.jsx("th",{children:"WAKTU"}),e.jsx("th",{className:"period-heading",children:"JAM KE-"}),e.jsx(z,{classes:t})]})}),e.jsx("tbody",{children:K.map(n=>{const d=H(n);return d.map((c,s)=>e.jsxs("tr",{className:[s===d.length-1?"day-end":"",c.type==="activity"?"activity-row":""].filter(Boolean).join(" "),children:[s===0&&e.jsx("th",{className:"day-name",rowSpan:d.length,children:n.label}),e.jsx("td",{className:"time-cell",children:c.time}),e.jsx("td",{className:"period-cell",children:c.period}),c.type==="activity"?e.jsx("td",{className:"activity-cell",colSpan:o,children:c.activity}):(t.length?t:[{id:"empty"}]).map(m=>{const p=u(n.value,m.id,c.period);if(a.mergedCovered.has(p))return null;const r=a.mergedStarts.get(p);if(r)return e.jsx("td",{className:`subject-cell${r.endsDay?" day-end-cell":""}`,rowSpan:r.rowSpan,children:e.jsx(N,{schedules:[r.schedule]})},m.id);const i=(a.occupants.get(p)??[]).filter(h=>!a.mergedSchedulesBySlot.get(p)?.has(h.id));return e.jsx("td",{className:"subject-cell",children:i.length?e.jsx(N,{schedules:i}):null},m.id)})]},`${n.value}-${c.key}`))})})]})}),e.jsxs("footer",{className:"page-footer timetable-footer",children:[a.unmappedSchedules.length>0&&e.jsxs("p",{className:"unmapped-note",children:["Jadwal di luar kisi:"," ",a.unmappedSchedules.map(n=>`${n.hari} ${n.kelas} ${n.jam_mulai}-${n.jam_selesai} ${v(n.mataPelajaran)} ${n.guru?.kode_guru||""}`).join("; ")]}),e.jsxs("div",{className:"timetable-footer-row",children:[e.jsx("p",{className:"timetable-note",children:"NB: Melaksanakan sholat Duha 15 menit di mushola pada jam sebelum istirahat dan didampingi oleh guru mapel jam ke-4."}),e.jsxs("div",{className:"signature",children:[e.jsxs("span",{children:["Kesugihan, ",a.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})]})]})]})})}function U({classes:t,guruGroups:a,totalJpPerKelas:l,totalJpKeseluruhan:o,scheduleGrid:n,landscape:d,rowCount:c,assignmentFontSize:s,isSecondPage:m}){const p=t.length||1;return e.jsx("section",{className:`print-paper assignment-paper${m?" second-print-page":""}`,children:e.jsxs("div",{className:"paper-content assignment-content",children:[e.jsxs("header",{className:"print-title",children:[e.jsx("h1",{children:"PEMBAGIAN TUGAS MENGAJAR & DAFTAR KODE GURU"}),e.jsxs("h2",{children:["SEMESTER ",S(n.semester)," ","TAHUN AJARAN ",n.tahunAjaran?.nama_tahun??"—"]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsx("div",{className:"overflow-x-auto assignment-table-scroll",children:e.jsxs("table",{className:"print-table assignments-table",style:{fontSize:`${s}pt`},children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"number-column"}),e.jsx("col",{className:"teacher-column"}),e.jsx("col",{className:"code-column"}),e.jsx("col",{className:"subject-column"}),(t.length?t:[{id:"empty"}]).map(r=>e.jsx("col",{className:"class-jp-column",style:{width:`calc((100% - 93mm) / ${p})`}},r.id)),e.jsx("col",{className:"sum-column"}),e.jsx("col",{className:"teacher-total-column"})]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{className:"number-heading",children:"NO"}),e.jsx("th",{className:"teacher-name-heading",children:"NAMA GURU"}),e.jsx("th",{className:"teacher-code-heading",children:"KODE"}),e.jsx("th",{className:"assignment-subject-heading",children:"MATA PELAJARAN"}),e.jsx(z,{classes:t}),e.jsx("th",{className:"jp-total-heading",children:"JML JP"}),e.jsx("th",{className:"teacher-total-heading",children:"TOTAL JP"})]})}),e.jsxs("tbody",{children:[a.length?a.map((r,i)=>r.subjects.map((h,b)=>e.jsxs("tr",{children:[b===0&&e.jsxs(e.Fragment,{children:[e.jsx("td",{className:"number-cell",rowSpan:r.subjects.length,children:i+1}),e.jsx("td",{className:"teacher-name-cell",rowSpan:r.subjects.length,children:r.nama_lengkap}),e.jsx("td",{className:"teacher-code-cell",rowSpan:r.subjects.length,children:r.kode_guru||"—"})]}),e.jsx("td",{className:"assignment-subject-cell",children:h.nama_mapel||v(h)}),(t.length?t:[{id:"empty"}]).map(g=>e.jsx("td",{className:"numeric-cell",children:h.kelasJp[g.id]||""},g.id)),e.jsx("td",{className:"numeric-cell jp-total-cell",children:h.totalJp}),b===0&&e.jsx("td",{className:"numeric-cell teacher-total-cell",rowSpan:r.subjects.length,children:r.totalJp})]},`${r.id}-${h.id}`))):e.jsx("tr",{children:e.jsx("td",{colSpan:p+6,children:"Belum ada penugasan mengajar pada tahun ajaran ini."})}),e.jsxs("tr",{className:"total-row",children:[e.jsx("th",{colSpan:4,children:"JUMLAH"}),(t.length?t:[{id:"empty"}]).map(r=>e.jsx("th",{className:"numeric-cell",children:l[r.id]||0},r.id)),e.jsx("th",{className:"numeric-cell",colSpan:2,children:o})]})]})]})}),e.jsx("footer",{className:"page-footer assignment-footer",children:e.jsxs("div",{className:"signature",children:[e.jsxs("span",{children:["Kesugihan, ",n.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})})]})})}function J({mode:t,onModeChange:a,tahunAjaran:l}){return e.jsxs("div",{className:"print-toolbar no-print",children:[e.jsxs("label",{children:[e.jsx("span",{children:"Pilihan cetak"}),e.jsx("select",{value:t,onChange:o=>a(o.target.value),children:k.map(o=>e.jsx("option",{value:o.value,children:o.label},o.value))})]}),e.jsx("button",{type:"button",onClick:()=>window.print(),children:"Cetak / Simpan PDF"}),e.jsx("a",{href:route("admin.jadwal.index",{tahun_ajaran_id:l?.id,semester:l?.semester}),children:"Kembali"})]})}function F(){if(typeof window>"u")return"all";const t=new URLSearchParams(window.location.search).get("mode");return k.some(a=>a.value===t)?t:"all"}function W({tahunAjaran:t,tanggalCetak:a,kelas:l,jadwals:o,guruGroups:n,totalJpPerKelas:d,totalJpKeseluruhan:c,preview:s=!1}){const[m,p]=f.useState(F),r=f.useMemo(()=>({...B(o),tahunAjaran:t,tanggalCetak:a,semester:t?.semester}),[o,t,a]),i=l.length>12,h=n.reduce((x,I)=>x+I.subjects.length,1),b=Math.max(i?3.2:4.2,Math.min(i?5.4:7,7-Math.max(0,h-35)*.045-Math.max(0,l.length-10)*.16)),g=i?"330mm":"215mm",y=i?"215mm":"330mm",M=i?"318mm":"203mm",P=i?"203mm":"318mm";return f.useEffect(()=>{if(!t||s)return;const x=window.setTimeout(()=>window.print(),500);return()=>window.clearTimeout(x)},[m,s,t]),e.jsxs("main",{className:`jadwal-print-app mode-${m}`,style:{"--paper-width":g,"--paper-height":y,"--content-width":M,"--content-height":P,"--period-row-height":i?"2.6mm":"4mm","--activity-row-height":i?"2.2mm":"3mm","--timetable-font-size":i?"4.3pt":"6pt","--entry-font-size":i?"3.8pt":"5.4pt"},children:[e.jsx(E,{title:"Cetak Jadwal Pelajaran"}),e.jsx("style",{children:`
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
                .assignment-subject, .assignment-subject-cell { text-align: left !important; }
                .numeric-cell { white-space: nowrap; }
                .total-row th, .total-row td { background: #eef2f6; font-weight: 700; }
                .assignment-footer { display: flex; justify-content: flex-end; }
                .mode-all .second-print-page { break-before: page; page-break-before: always; }
                .timetable-landscape .class-heading { font-size: 4.1pt; }
                .mode-assignments .assignments-table tbody tr { break-inside: avoid; page-break-inside: avoid; }
                @media screen {
                    .jadwal-print-app, .jadwal-print-app * {
                        font-family: Arial, Inter, system-ui, sans-serif;
                    }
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
                        box-sizing: border-box;
                        box-shadow: 0 2px 12px rgb(15 23 42 / 14%);
                        height: auto;
                        max-height: none;
                        max-width: 1400px;
                        min-width: 0;
                        overflow: visible;
                        padding: 14mm 12mm;
                        width: 100%;
                    }
                    .timetable-table-scroll, .assignment-table-scroll {
                        max-width: 100%;
                        overflow-x: auto;
                        width: 100%;
                    }
                    .paper-content {
                        height: auto;
                        min-height: 0;
                        overflow: visible;
                    }
                    .print-paper { border-radius: 0; }
                    .print-title { margin-bottom: 20px; }
                    .print-title h1 { font-size: 18px; font-weight: 700; line-height: 1.25; }
                    .print-title h2 { font-size: 14px; font-weight: 600; line-height: 1.3; }
                    .print-table { font-size: 12px; }
                    .print-table th, .print-table td {
                        font-size: 12px;
                        line-height: 1.35;
                        overflow-wrap: normal;
                        padding: 6px 8px;
                        white-space: normal;
                    }
                    .print-table thead th {
                        font-size: 12px;
                        font-weight: 700;
                        padding: 6px 8px;
                        text-align: center;
                        white-space: normal;
                    }
                    .timetable { font-size: 12px; min-width: 1200px; }
                    .timetable th, .timetable td { min-height: 30px; }
                    .timetable tbody tr:not(.activity-row), .timetable tbody tr.activity-row {
                        height: auto;
                    }
                    .timetable .day-column, .timetable th:first-child,
                    .timetable .day-name { min-width: 36px; width: 36px; }
                    .timetable .time-column, .timetable .time-cell,
                    .timetable thead th:nth-child(2) {
                        min-width: 96px;
                        white-space: nowrap;
                        width: 96px;
                    }
                    .timetable .time-cell {
                        min-width: 96px;
                        white-space: nowrap;
                        width: 96px;
                    }
                    .timetable .period-column, .timetable .period-cell,
                    .timetable thead th:nth-child(3) { min-width: 52px; width: 52px; }
                    .timetable .day-heading, .timetable .day-name {
                        font-size: 12px;
                        text-align: center;
                        transform: rotate(180deg);
                        white-space: nowrap;
                        writing-mode: vertical-rl;
                    }
                    .timetable .time-cell, .timetable .period-cell,
                    .timetable .class-heading { font-size: 12px; }
                    .timetable .class-heading { min-width: 72px; }
                    .subject-abbreviation, .teacher-code { font-size: 12px; line-height: 1.35; }
                    .activity-row td { font-size: 12px; padding: 6px 8px; }
                    .page-footer { margin-top: 18px; }
                    .timetable-note, .unmapped-note { font-size: 11px; }
                    .signature { flex-basis: 240px; font-size: 12px; }
                    .signature strong { margin-top: 28px; }
                    .assignments-table { font-size: 12px !important; min-width: 1400px; }
                    .assignments-table th, .assignments-table td {
                        font-size: 12px;
                        line-height: 1.35;
                        padding: 6px 8px;
                        white-space: normal;
                    }
                    .assignments-table .number-heading, .assignments-table .number-cell {
                        min-width: 36px;
                        text-align: center;
                    }
                    .assignments-table .teacher-name-heading, .assignments-table .teacher-name-cell {
                        min-width: 190px;
                        text-align: left;
                    }
                    .assignments-table .teacher-code-heading, .assignments-table .teacher-code-cell {
                        min-width: 52px;
                        text-align: center;
                        white-space: nowrap;
                    }
                    .assignments-table .assignment-subject-heading,
                    .assignments-table .assignment-subject-cell {
                        min-width: 210px;
                        overflow-wrap: anywhere;
                        text-align: left;
                    }
                    .assignments-table .jp-total-heading, .assignments-table .jp-total-cell,
                    .assignments-table .teacher-total-heading, .assignments-table .teacher-total-cell {
                        min-width: 62px;
                        text-align: center;
                    }
                    .assignments-table .class-heading,
                    .assignments-table .numeric-cell { min-width: 56px; }
                    .assignment-footer { margin-top: 24px; }
                    .mode-all .second-print-page { break-before: auto; margin-top: 32px; page-break-before: auto; }
                    .assignments-table {
                        table-layout: fixed;
                        width: 100%;
                    }
                    .assignments-table col.number-column { width: 48px !important; }
                    .assignments-table col.teacher-column { width: 210px !important; }
                    .assignments-table col.code-column { width: 64px !important; }
                    .assignments-table col.subject-column { width: 230px !important; }
                    .assignments-table col.class-jp-column { width: 76px !important; }
                    .assignments-table col.sum-column { width: 70px !important; }
                    .assignments-table col.teacher-total-column { width: 80px !important; }
                    .assignments-table .teacher-name-cell,
                    .assignments-table .assignment-subject-cell {
                        overflow-wrap: normal;
                        word-break: normal;
                    }
                    .assignments-table .teacher-name-cell { vertical-align: middle; }
                    .assignments-table .assignment-subject-cell { vertical-align: middle; }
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
                    .timetable-table-scroll, .assignment-table-scroll {
                        max-width: none !important;
                        overflow: visible !important;
                        width: 100% !important;
                    }
                    .timetable, .assignments-table {
                        width: 100% !important;
                    }
                    .print-title { margin-bottom: 1.5mm; }
                    .print-title h1 { font-size: ${i?"8pt":"10pt"}; }
                    .print-title h2 { font-size: ${i?"7pt":"9pt"}; }
                    .timetable { font-size: var(--timetable-font-size) !important; }
                    .timetable .day-column { width: 7mm; }
                    .timetable .time-column { width: 18mm; }
                    .timetable .period-column { width: 9mm; }
                    .timetable th, .timetable td { padding: ${i?"0.1mm":"0.2mm"} !important; }
                    .timetable tbody tr:not(.activity-row) { height: var(--period-row-height) !important; }
                    .timetable tbody tr.activity-row { height: var(--activity-row-height) !important; }
                    .timetable .time-cell { white-space: nowrap !important; }
                    .timetable th, .timetable td { font-size: ${i?"4.3pt":"6pt"} !important; }
                    .timetable .day-heading, .timetable .day-name {
                        transform: rotate(180deg);
                        writing-mode: vertical-rl !important;
                    }
                    .timetable .class-heading { font-size: ${i?"4.1pt":"5.5pt"} !important; }
                    .subject-abbreviation, .teacher-code { font-size: ${i?"3.8pt":"5.2pt"} !important; line-height: 0.9 !important; }
                    .activity-row td { font-size: ${i?"4pt":"5.6pt"} !important; }
                    .timetable-footer-row { gap: 3mm; }
                    .timetable-note, .signature { font-size: ${i?"4.5pt":"5.8pt"} !important; }
                    .signature { flex-basis: 48mm; }
                    .signature strong { margin-top: ${i?"3mm":"5mm"}; }
                    .assignments-table { font-size: ${b}pt !important; }
                    .assignments-table th, .assignments-table td { font-size: ${b}pt !important; }
                    .assignments-table th, .assignments-table td { padding: ${h>65?"0.12mm":"0.3mm"} !important; }
                    .assignments-table .class-heading { font-size: inherit !important; }
                    .assignments-table tbody tr { break-inside: avoid; page-break-inside: avoid; }
                    .assignment-footer .signature { font-size: ${i?"5pt":"6.5pt"} !important; }
                    .mode-timetable .timetable-paper { break-after: auto; page-break-after: auto; }
                    .mode-assignments .assignment-paper { break-before: auto; page-break-before: auto; }
                    .mode-all .second-print-page { break-before: page; page-break-before: always; }
                    .print-table { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                }
            `}),e.jsx(J,{mode:m,onModeChange:p,tahunAjaran:t}),e.jsxs("div",{className:"paper-stack",children:[m!=="assignments"&&e.jsx(C,{classes:l,scheduleGrid:r,landscape:i}),m!=="timetable"&&e.jsx(U,{classes:l,guruGroups:n,totalJpPerKelas:d,totalJpKeseluruhan:c,scheduleGrid:r,landscape:i,rowCount:h,assignmentFontSize:b,isSecondPage:m==="all"})]})]})}export{W as default};
