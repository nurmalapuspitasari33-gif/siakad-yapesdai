import{r as x,j as e,H as z}from"./app-Cdc6l-nS.js";const I=[{value:"senin",label:"Senin",periods:9},{value:"selasa",label:"Selasa",periods:9},{value:"rabu",label:"Rabu",periods:9},{value:"kamis",label:"Kamis",periods:9},{value:"jumat",label:"Jumat",periods:5},{value:"sabtu",label:"Sabtu",periods:9}],M=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-10.40","10.40-11.20","11.20-12.00","12.30-13.10","13.10-13.45"],P=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-11.00"],E={senin:[[2,4],[5,7],[8,9]],selasa:[[1,4],[5,7],[8,9]],rabu:[[1,4],[5,7],[8,9]],kamis:[[1,4],[5,7],[8,9]],jumat:[[1,4],[5,5]],sabtu:[[2,4],[5,7],[8,9]]},K=[{code:"PAIBP",abbreviation:"PAIBP",names:["pendidikan agama islam","pendidikan agama dan budi pekerti","paibp"]},{code:"BTQ",abbreviation:"BTQ",names:["baca tulis","btq"]},{code:"NAHWU",abbreviation:"NAHWU",names:["nahwu"]},{code:"FIQIH",abbreviation:"FIQIH",names:["fiqih","fikih"]},{code:"NU",abbreviation:"NU",names:["ke nu an","aswaja"]},{code:"PNCSL",abbreviation:"PNCSL",names:["pendidikan pancasila"]},{code:"BIND",abbreviation:"B.IND",names:["bahasa indonesia"]},{code:"BING",abbreviation:"B.ING",names:["bahasa inggris"]},{code:"BJW",abbreviation:"B.JW",names:["bahasa jawa"]},{code:"MTK",abbreviation:"MTK",names:["matematika"]},{code:"SJRH",abbreviation:"SJRH",names:["sejarah"]},{code:"PJOK",abbreviation:"PJOK",names:["jasmani","pjok","olahraga dan kesehatan"]},{code:"SRUPA",abbreviation:"S.RUPA",names:["seni rupa"]},{code:"BK",abbreviation:"BK",names:["bimbingan","bk"]},{code:"INFOR",abbreviation:"INFOR",names:["informatika"]},{code:"KKA",abbreviation:"KKA",names:["koding","kka"]},{code:"PIPAS",abbreviation:"PIPAS",names:["pipas","projek ilmu"]},{code:"DDAKL",abbreviation:"DDAKL",names:["dasar dasar akl","akuntansi dan keuangan lembaga"]},{code:"DDTF",abbreviation:"DDTF",names:["dasar dasar teknologi farmasi","dasar dasar teknik fabrikasi"]},{code:"DDTO",abbreviation:"DDTO",names:["dasar dasar teknik otomotif"]},{code:"AK",abbreviation:"AK",names:["akuntansi"]},{code:"BISDIG",abbreviation:"BISDIG",names:["bisnis digital"]},{code:"FI",abbreviation:"FI",names:["farmasi industri"]},{code:"LFARM",abbreviation:"L.FARM",names:["layanan farmasi"]},{code:"TKR",abbreviation:"TKR",names:["teknik kendaraan ringan"]},{code:"TSM",abbreviation:"TSM",names:["teknik sepeda motor"]},{code:"TLAS",abbreviation:"T.LAS",names:["teknik pengelasan"]},{code:"KIK",abbreviation:"KIK",names:["kreativitas inovasi","kik","kimia industri"]}],N=[{value:"all",label:"Semua (Induk + Kode Guru)"},{value:"timetable",label:"Jadwal Induk Saja"},{value:"assignments",label:"Daftar Kode Guru Saja"}];function w(t){return String(t??"").normalize("NFD").replace(/[\u0300-\u036f]/g,"").toLowerCase().replace(/[^a-z0-9]+/g," ").trim()}function v(t){return w(t).replace(/\s/g,"").toUpperCase()}function j(t){const a=v(t?.kode_mapel),s=w(t?.nama_mapel),o=K.find(d=>v(d.code)===a||d.names.some(c=>s.includes(w(c))));if(o)return o.abbreviation;const i=String(t?.singkatan??"").trim();return i?i.toUpperCase():a&&a.length<=8?a:s.split(" ").filter(Boolean).map(d=>d[0]).join("").slice(0,5).toUpperCase()||"—"}function k(t){return t==="ganjil"?"GANJIL":t==="genap"?"GENAP":"—"}function g(t,a,s){return`${String(t).toLowerCase()}:${a}:${s}`}function T(t){const a=String(t.hari??"").toLowerCase(),s=Number(t.jam_ke_mulai),o=s+(Number(t.jumlah_jp)||1)-1,i=a==="jumat"?5:9,d=E[a];if(!d||s<1||o>i)return[];const c=[];let n=s;for(;n<=o;){const m=d.find(([p,l])=>n>=p&&n<=l);if(!m)return[];const r=Math.min(m[1],o);c.push({start:n,end:r,periods:Array.from({length:r-n+1},(p,l)=>n+l)}),n=r+1}return c}function R(t){const a=new Map,s=[],o=new Set;t.forEach(n=>{const m=String(n.hari??"").toLowerCase(),r=T(n),p=["senin","sabtu"].includes(m)&&Number(n.jam_ke_mulai)===1;!r.length||p||(o.add(n.id),r.forEach(l=>{s.push({schedule:n,segment:l}),l.periods.forEach(h=>{const b=g(m,n.kelas_id,h);a.set(b,[...a.get(b)??[],n])})}))});const i=new Map,d=new Set,c=new Map;return s.forEach(({schedule:n,segment:m})=>{if(m.periods.some(l=>(a.get(g(n.hari,n.kelas_id,l))??[]).length>1))return;const p=g(n.hari,n.kelas_id,m.start);i.set(p,{schedule:n,rowSpan:m.periods.length,endsDay:m.end===(String(n.hari).toLowerCase()==="jumat"?5:9)}),m.periods.forEach(l=>{const h=g(n.hari,n.kelas_id,l);c.set(h,new Set([...c.get(h)??[],n.id])),l!==m.start&&d.add(h)})}),{occupants:a,mergedStarts:i,mergedCovered:d,mergedSchedulesBySlot:c,unmappedSchedules:t.filter(n=>!o.has(n.id))}}function f(t,a,s="",o=""){return{key:t,type:"activity",activity:a,time:s,period:o}}function D(t){const a=[],s=t.value==="jumat"?P:M,o={senin:"UPACARA/PEMBINAAN KESISWAAN&BK/APEL/PEMBINAAN KESISWAAN&BK",sabtu:"SABTU SEHAT/MUJAHADAH"};for(let i=1;i<=t.periods;i+=1){const d=s[i-1];i===1&&o[t.value]?a.push(f(`opening-${t.value}`,o[t.value],d,i)):a.push({key:`period-${i}`,type:"period",period:i,time:d}),i===4&&a.push(f("duha","SHOLAT DUHA BERJAMAAH / ISTIRAHAT","09.40-10.00")),i===7&&t.value!=="jumat"&&a.push(f("dzuhur","SHOLAT DZUHUR BERJAMAAH","12.00-12.30"))}return a}function _({schedule:t}){return e.jsx("strong",{className:"teacher-code",children:t.guru?.kode_guru||"—"})}function y({schedules:t}){return e.jsx("div",{className:"schedule-cell-content",children:t.map(a=>e.jsxs("div",{className:"schedule-entry",children:[e.jsx("strong",{className:"subject-abbreviation",children:j(a.mataPelajaran)}),e.jsx(_,{schedule:a})]},a.id))})}function A({classes:t,placeholder:a="KELAS"}){return t.length?t.map(s=>{const o=s.nama_kelas.match(/^(XII|XI|X)\s+(.+)$/);return e.jsx("th",{className:"class-heading",children:o?e.jsxs(e.Fragment,{children:[e.jsx("span",{children:o[1]}),e.jsx("span",{children:o[2]})]}):s.nama_kelas},s.id)}):e.jsx("th",{className:"class-heading",children:a})}function L({classes:t,scheduleGrid:a,denseClassLayout:s}){const o=t.length||1;return e.jsx("section",{className:"print-paper timetable-paper",children:e.jsxs("div",{className:"paper-content timetable-content",children:[e.jsxs("header",{className:"print-title",children:[e.jsxs("h1",{children:["JADWAL MATA PELAJARAN SEMESTER ",k(a.semester)]}),e.jsxs("h2",{children:["TAHUN AJARAN ",a.tahunAjaran?.nama_tahun??"—"]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsx("div",{className:"timetable-table-scroll",children:e.jsxs("table",{className:`print-table timetable${s?" timetable-dense":""}`,children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"day-column"}),e.jsx("col",{className:"time-column"}),e.jsx("col",{className:"period-column"}),(t.length?t:[{id:"empty"}]).map(i=>e.jsx("col",{className:"class-column"},i.id))]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{className:"day-heading",children:"HARI"}),e.jsx("th",{children:"WAKTU"}),e.jsx("th",{className:"period-heading",children:"JAM KE-"}),e.jsx(A,{classes:t})]})}),e.jsx("tbody",{children:I.map(i=>{const d=D(i);return d.map((c,n)=>e.jsxs("tr",{className:[n===d.length-1?"day-end":"",c.type==="activity"?"activity-row":""].filter(Boolean).join(" "),children:[n===0&&e.jsx("th",{className:"day-name",rowSpan:d.length,children:i.label}),e.jsx("td",{className:"time-cell",children:c.time}),e.jsx("td",{className:"period-cell",children:c.period}),c.type==="activity"?e.jsx("td",{className:"activity-cell",colSpan:o,children:c.activity}):(t.length?t:[{id:"empty"}]).map(m=>{const r=g(i.value,m.id,c.period);if(a.mergedCovered.has(r))return null;const p=a.mergedStarts.get(r);if(p)return e.jsx("td",{className:`subject-cell${p.endsDay?" day-end-cell":""}`,rowSpan:p.rowSpan,children:e.jsx(y,{schedules:[p.schedule]})},m.id);const l=(a.occupants.get(r)??[]).filter(h=>!a.mergedSchedulesBySlot.get(r)?.has(h.id));return e.jsx("td",{className:"subject-cell",children:l.length?e.jsx(y,{schedules:l}):null},m.id)})]},`${i.value}-${c.key}`))})})]})}),e.jsxs("footer",{className:"page-footer timetable-footer",children:[a.unmappedSchedules.length>0&&e.jsxs("p",{className:"unmapped-note",children:["Jadwal di luar kisi:"," ",a.unmappedSchedules.map(i=>`${i.hari} ${i.kelas} ${i.jam_mulai}-${i.jam_selesai} ${j(i.mataPelajaran)} ${i.guru?.kode_guru||""}`).join("; ")]}),e.jsxs("div",{className:"timetable-footer-row",children:[e.jsx("p",{className:"timetable-note",children:"NB: Melaksanakan sholat Duha 15 menit di mushola pada jam sebelum istirahat dan didampingi oleh guru mapel jam ke-4."}),e.jsxs("div",{className:"signature",children:[e.jsxs("span",{children:["Kesugihan, ",a.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})]})]})]})})}function B({classes:t,guruGroups:a,totalJpPerKelas:s,totalJpKeseluruhan:o,scheduleGrid:i,rowCount:d,assignmentFontSize:c,isSecondPage:n}){const m=t.length||1;return e.jsx("section",{className:`print-paper assignment-paper${n?" second-print-page":""}`,children:e.jsxs("div",{className:"paper-content assignment-content",children:[e.jsxs("header",{className:"print-title",children:[e.jsx("h1",{children:"PEMBAGIAN TUGAS MENGAJAR & DAFTAR KODE GURU"}),e.jsxs("h2",{children:["SEMESTER ",k(i.semester)," ","TAHUN AJARAN ",i.tahunAjaran?.nama_tahun??"—"]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsx("div",{className:"assignment-table-scroll",children:e.jsxs("table",{className:"print-table assignments-table",style:{fontSize:`${c}pt`},children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"number-column"}),e.jsx("col",{className:"teacher-column"}),e.jsx("col",{className:"code-column"}),e.jsx("col",{className:"subject-column"}),(t.length?t:[{id:"empty"}]).map(r=>e.jsx("col",{className:"class-jp-column"},r.id)),e.jsx("col",{className:"sum-column"}),e.jsx("col",{className:"teacher-total-column"})]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{className:"number-heading",children:"NO"}),e.jsx("th",{className:"teacher-name-heading",children:"NAMA GURU"}),e.jsx("th",{className:"teacher-code-heading",children:"KODE"}),e.jsx("th",{className:"assignment-subject-heading",children:"MATA PELAJARAN"}),e.jsx(A,{classes:t}),e.jsx("th",{className:"jp-total-heading",children:"JML JP"}),e.jsx("th",{className:"teacher-total-heading",children:"TOTAL JP"})]})}),e.jsxs("tbody",{children:[a.length?a.map((r,p)=>r.subjects.map((l,h)=>e.jsxs("tr",{children:[h===0&&e.jsxs(e.Fragment,{children:[e.jsx("td",{className:"number-cell",rowSpan:r.subjects.length,children:p+1}),e.jsx("td",{className:"teacher-name-cell",rowSpan:r.subjects.length,children:r.nama_lengkap}),e.jsx("td",{className:"teacher-code-cell",rowSpan:r.subjects.length,children:r.kode_guru||"—"})]}),e.jsx("td",{className:"assignment-subject-cell",children:l.nama_mapel||j(l)}),(t.length?t:[{id:"empty"}]).map(b=>e.jsx("td",{className:"numeric-cell",children:l.kelasJp[b.id]||""},b.id)),e.jsx("td",{className:"numeric-cell jp-total-cell",children:l.totalJp}),h===0&&e.jsx("td",{className:"numeric-cell teacher-total-cell",rowSpan:r.subjects.length,children:r.totalJp})]},`${r.id}-${l.id}`))):e.jsx("tr",{children:e.jsx("td",{colSpan:m+6,children:"Belum ada penugasan mengajar pada tahun ajaran ini."})}),e.jsxs("tr",{className:"total-row",children:[e.jsx("th",{colSpan:4,children:"JUMLAH"}),(t.length?t:[{id:"empty"}]).map(r=>e.jsx("th",{className:"numeric-cell",children:s[r.id]||0},r.id)),e.jsx("th",{className:"numeric-cell",colSpan:2,children:o})]})]})]})}),e.jsx("footer",{className:"page-footer assignment-footer",children:e.jsxs("div",{className:"signature",children:[e.jsxs("span",{children:["Kesugihan, ",i.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})})]})})}function C({mode:t,onModeChange:a,tahunAjaran:s}){return e.jsxs("div",{className:"print-toolbar no-print",children:[e.jsxs("label",{children:[e.jsx("span",{children:"Pilihan cetak"}),e.jsx("select",{value:t,onChange:o=>a(o.target.value),children:N.map(o=>e.jsx("option",{value:o.value,children:o.label},o.value))})]}),e.jsx("button",{type:"button",onClick:()=>window.print(),children:"Cetak / Simpan PDF"}),e.jsx("a",{href:route("admin.jadwal.index",{tahun_ajaran_id:s?.id,semester:s?.semester}),children:"Kembali"})]})}function H(){if(typeof window>"u")return"all";const t=new URLSearchParams(window.location.search).get("mode");return N.some(a=>a.value===t)?t:"all"}function J({tahunAjaran:t,tanggalCetak:a,kelas:s,jadwals:o,guruGroups:i,totalJpPerKelas:d,totalJpKeseluruhan:c,preview:n=!1}){const[m,r]=x.useState(H),p=x.useMemo(()=>({...R(o),tahunAjaran:t,tanggalCetak:a,semester:t?.semester}),[o,t,a]),l=s.length>12,h=i.reduce((u,S)=>u+S.subjects.length,1),b=Math.max(l?3.2:4.2,Math.min(l?5.4:7,7-Math.max(0,h-35)*.045-Math.max(0,s.length-10)*.16));return x.useEffect(()=>{if(!t||n)return;const u=window.setTimeout(()=>window.print(),500);return()=>window.clearTimeout(u)},[m,n,t]),e.jsxs("main",{className:`jadwal-print-app mode-${m}`,style:{"--period-row-height":"4mm","--activity-row-height":"3mm","--timetable-font-size":l?"4.3pt":"6pt","--entry-font-size":l?"3.8pt":"5.4pt"},children:[e.jsx(z,{title:"Cetak Jadwal Pelajaran"}),e.jsx("style",{children:`
                @page { size: 215mm 330mm; margin: 4mm 5mm; }
                @page jadwal-induk { size: 215mm 330mm; margin: 4mm 5mm; }
                @page kode-guru { size: 330mm 215mm; margin: 4mm 5mm; }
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
                .paper-stack { align-items: center; display: flex; flex-direction: column; gap: 14px; max-width: 100%; overflow: visible; }
                .print-paper {
                    background: #fff;
                    border-radius: 0;
                    box-sizing: border-box;
                    box-shadow: 0 2px 12px rgb(15 23 42 / 14%);
                    flex: 0 0 auto;
                    height: auto;
                    max-width: 1400px;
                    overflow: visible;
                    padding: 6mm;
                    width: 100%;
                }
                .paper-content { display: flex; flex-direction: column; height: auto; overflow: visible; width: 100%; }
                .print-title { flex: 0 0 auto; line-height: 1.15; margin: 0 0 2mm; text-align: center; }
                .print-title h1, .print-title h2 { font-size: 9pt; font-weight: 700; margin: 0; }
                .print-title h1 { font-size: 10pt; }
                .print-table {
                    border-collapse: collapse;
                    border-radius: 0;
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
                .timetable-dense .class-heading { font-size: 4.1pt; }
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
                        overflow: visible;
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
                        overflow: visible;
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
                        box-sizing: border-box;
                        font-size: 10px;
                        line-height: 1.35;
                        min-width: 0;
                        overflow-wrap: anywhere;
                        padding: 3px 4px;
                        white-space: normal;
                    }
                    .print-table thead th {
                        font-size: 10px;
                        font-weight: 700;
                        padding: 3px 4px;
                        text-align: center;
                        white-space: normal;
                    }
                    .timetable {
                        box-sizing: border-box;
                        font-size: 10px;
                        table-layout: fixed;
                        width: 100%;
                    }
                    .timetable th, .timetable td { min-height: 30px; }
                    .timetable tbody tr:not(.activity-row), .timetable tbody tr.activity-row {
                        height: auto;
                    }
                    .timetable col.day-column { width: 2.5% !important; }
                    .timetable col.time-column { width: 7.5% !important; }
                    .timetable col.period-column { width: 4% !important; }
                    .timetable col.class-column { width: auto !important; }
                    .timetable .day-name { min-width: 0; width: auto; }
                    .timetable .day-heading, .timetable .day-name {
                        font-size: 12px;
                        text-align: center;
                        transform: rotate(180deg);
                        white-space: nowrap;
                        writing-mode: vertical-rl;
                    }
                    .timetable .time-cell, .timetable .period-cell,
                    .timetable .class-heading { font-size: 10px; }
                    .timetable .time-cell { white-space: normal; }
                    .timetable .class-heading { min-width: 0; }
                    .class-heading span { display: block; }
                    .subject-abbreviation, .teacher-code { font-size: 10px; line-height: 1.25; }
                    .activity-row td { font-size: 10px; padding: 3px 4px; }
                    .page-footer { margin-top: 18px; }
                    .timetable-note, .unmapped-note { font-size: 11px; }
                    .signature { flex-basis: 240px; font-size: 10px; }
                    .signature strong { margin-top: 28px; }
                    .assignments-table {
                        box-sizing: border-box;
                        font-size: 10px !important;
                        table-layout: fixed;
                        width: 100%;
                    }
                    .assignments-table th, .assignments-table td {
                        box-sizing: border-box;
                        font-size: 10px;
                        line-height: 1.35;
                        min-width: 0;
                        overflow-wrap: anywhere;
                        padding: 3px 4px;
                        white-space: normal;
                    }
                    .assignments-table col.number-column { width: 3.2% !important; }
                    .assignments-table col.teacher-column { width: 13.8% !important; }
                    .assignments-table col.code-column { width: 4% !important; }
                    .assignments-table col.subject-column { width: 15% !important; }
                    .assignments-table col.class-jp-column { width: auto !important; }
                    .assignments-table col.sum-column { width: 4.5% !important; }
                    .assignments-table col.teacher-total-column { width: 4.5% !important; }
                    .assignments-table .number-heading, .assignments-table .number-cell {
                        min-width: 0;
                        padding-left: 2px;
                        padding-right: 2px;
                        text-align: center;
                        white-space: nowrap;
                    }
                    .assignments-table .teacher-name-heading, .assignments-table .teacher-name-cell {
                        min-width: 0;
                        overflow-wrap: anywhere;
                        text-align: left;
                    }
                    .assignments-table .teacher-code-heading, .assignments-table .teacher-code-cell {
                        min-width: 0;
                        text-align: center;
                        white-space: normal;
                    }
                    .assignments-table .assignment-subject-heading,
                    .assignments-table .assignment-subject-cell {
                        min-width: 0;
                        overflow-wrap: anywhere;
                        text-align: left;
                    }
                    .assignments-table .jp-total-heading, .assignments-table .jp-total-cell {
                        min-width: 0;
                        text-align: center;
                    }
                    .assignments-table .teacher-total-heading, .assignments-table .teacher-total-cell {
                        min-width: 0;
                        text-align: center;
                    }
                    .assignments-table .class-heading,
                    .assignments-table .numeric-cell { min-width: 0; }
                    .assignment-footer { margin-top: 24px; }
                    .mode-all .second-print-page { break-before: auto; margin-top: 32px; page-break-before: auto; }
                    .assignments-table {
                        table-layout: fixed;
                        width: 100%;
                    }
                    .assignments-table .teacher-name-cell,
                    .assignments-table .assignment-subject-cell {
                        overflow-wrap: anywhere;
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
                        border: 0 !important;
                        border-radius: 0 !important;
                        box-shadow: none !important;
                        break-inside: auto !important;
                        box-sizing: border-box !important;
                        margin: 0 !important;
                        overflow: visible !important;
                        padding: 0.5px 2px !important;
                        width: 100% !important;
                    }
                    .timetable-paper {
                        height: auto !important;
                        page: jadwal-induk;
                        zoom: 0.9;
                    }
                    .assignment-paper {
                        height: auto !important;
                        page: kode-guru;
                        zoom: 0.9;
                    }
                    .timetable-paper, .assignment-paper,
                    .timetable-paper *, .assignment-paper * {
                        color: #000000 !important;
                        opacity: 1 !important;
                        text-shadow: none !important;
                        -webkit-print-color-adjust: exact !important;
                        print-color-adjust: exact !important;
                    }
                    .paper-content {
                        display: block !important;
                        height: auto !important;
                        overflow: visible !important;
                        width: 100% !important;
                    }
                    .timetable-content .page-footer {
                        display: block;
                        margin-top: 1mm;
                        padding-top: 0;
                    }
                    .timetable-table-scroll, .assignment-table-scroll {
                        max-width: none !important;
                        overflow: visible !important;
                        width: 100% !important;
                    }
                    .timetable, .assignments-table {
                        min-width: 0 !important;
                        width: 100% !important;
                    }
                    .print-title { margin-bottom: 1.5mm; }
                    .print-title h1 { font-size: 10pt; }
                    .print-title h2 { font-size: 9pt; }
                    .timetable { font-size: 6pt !important; }
                    .timetable col.day-column { width: 6mm !important; }
                    .timetable col.time-column { width: 18mm !important; }
                    .timetable col.period-column { width: 8mm !important; }
                    .timetable col.class-column { width: auto !important; }
                    .timetable th, .timetable td { padding: 0.2mm !important; }
                    .timetable tbody tr:not(.activity-row) { height: 4mm !important; }
                    .timetable tbody tr.activity-row { height: 3mm !important; }
                    .timetable .time-cell { white-space: nowrap !important; }
                    .timetable th, .timetable td { font-size: 6pt !important; }
                    .timetable .day-heading, .timetable .day-name {
                        transform: rotate(180deg);
                        writing-mode: vertical-rl !important;
                    }
                    .timetable .class-heading { font-size: 5.5pt !important; }
                    .subject-abbreviation, .teacher-code { font-size: 5.2pt !important; line-height: 0.9 !important; }
                    .activity-row td { font-size: 5.6pt !important; }
                    .timetable-footer-row { gap: 2mm; }
                    .timetable-note { font-size: 5.2pt !important; line-height: 1 !important; }
                    .signature { flex-basis: 44mm; font-size: 5.4pt !important; gap: 0.5mm; }
                    .timetable-footer .signature strong {
                        height: 22px;
                        margin-top: 2mm;
                    }
                    .assignments-table { font-size: ${b}pt !important; }
                    .assignments-table th, .assignments-table td { font-size: ${b}pt !important; }
                    .assignments-table th, .assignments-table td { padding: ${h>65?"0.12mm":"0.3mm"} !important; }
                    .assignments-table col.number-column { width: 7.5mm !important; }
                    .assignments-table col.teacher-column { width: 41mm !important; }
                    .assignments-table col.code-column { width: 10mm !important; }
                    .assignments-table col.subject-column { width: 38mm !important; }
                    .assignments-table col.class-jp-column { width: auto !important; }
                    .assignments-table col.sum-column,
                    .assignments-table col.teacher-total-column { width: 11mm !important; }
                    .assignments-table .number-heading,
                    .assignments-table .number-cell {
                        min-width: 7.5mm !important;
                        padding-left: 0.2mm !important;
                        padding-right: 0.2mm !important;
                        white-space: nowrap !important;
                    }
                    .assignments-table .class-heading { font-size: inherit !important; }
                    .assignments-table tbody tr { break-inside: avoid; page-break-inside: avoid; }
                    .assignment-footer .signature { font-size: 6.5pt !important; }
                    .print-paper { background: #fff !important; box-shadow: none !important; }
                    .print-table, .print-table th, .print-table td {
                        border-color: #000000 !important;
                    }
                    .print-table thead th, .activity-row td, .total-row th, .total-row td {
                        background-color: #fafafa !important;
                    }
                    .signature strong {
                        text-decoration-color: #000000 !important;
                    }
                    .mode-timetable .timetable-paper { break-after: auto; page-break-after: auto; }
                    .mode-assignments .assignment-paper { break-before: auto; page-break-before: auto; }
                    .mode-all .second-print-page { break-before: page; page-break-before: always; }
                    .print-table { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                }
            `}),e.jsx(C,{mode:m,onModeChange:r,tahunAjaran:t}),e.jsxs("div",{className:"paper-stack",children:[m!=="assignments"&&e.jsx(L,{classes:s,scheduleGrid:p,denseClassLayout:l}),m!=="timetable"&&e.jsx(B,{classes:s,guruGroups:i,totalJpPerKelas:d,totalJpKeseluruhan:c,scheduleGrid:p,rowCount:h,assignmentFontSize:b,isSecondPage:m==="all"})]})]})}export{J as default};
