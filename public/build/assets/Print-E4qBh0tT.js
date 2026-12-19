import{r as x,j as e,H as z}from"./app-Dd5E5Yl6.js";const I=[{value:"senin",label:"Senin",periods:9},{value:"selasa",label:"Selasa",periods:9},{value:"rabu",label:"Rabu",periods:9},{value:"kamis",label:"Kamis",periods:9},{value:"jumat",label:"Jumat",periods:5},{value:"sabtu",label:"Sabtu",periods:9}],M=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-10.40","10.40-11.20","11.20-12.00","12.30-13.10","13.10-13.45"],P=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-11.00"],T={senin:[[2,4],[5,7],[8,9]],selasa:[[1,4],[5,7],[8,9]],rabu:[[1,4],[5,7],[8,9]],kamis:[[1,4],[5,7],[8,9]],jumat:[[1,4],[5,5]],sabtu:[[2,4],[5,7],[8,9]]},E=[{code:"PAIBP",abbreviation:"PAIBP",names:["pendidikan agama islam","pendidikan agama dan budi pekerti","paibp"]},{code:"BTQ",abbreviation:"BTQ",names:["baca tulis","btq"]},{code:"NAHWU",abbreviation:"NAHWU",names:["nahwu"]},{code:"FIQIH",abbreviation:"FIQIH",names:["fiqih","fikih"]},{code:"NU",abbreviation:"NU",names:["ke nu an","aswaja"]},{code:"PNCSL",abbreviation:"PNCSL",names:["pendidikan pancasila"]},{code:"BIND",abbreviation:"B.IND",names:["bahasa indonesia"]},{code:"BING",abbreviation:"B.ING",names:["bahasa inggris"]},{code:"BJW",abbreviation:"B.JW",names:["bahasa jawa"]},{code:"MTK",abbreviation:"MTK",names:["matematika"]},{code:"SJRH",abbreviation:"SJRH",names:["sejarah"]},{code:"PJOK",abbreviation:"PJOK",names:["jasmani","pjok","olahraga dan kesehatan"]},{code:"SRUPA",abbreviation:"S.RUPA",names:["seni rupa"]},{code:"BK",abbreviation:"BK",names:["bimbingan","bk"]},{code:"INFOR",abbreviation:"INFOR",names:["informatika"]},{code:"KKA",abbreviation:"KKA",names:["koding","kka"]},{code:"PIPAS",abbreviation:"PIPAS",names:["pipas","projek ilmu"]},{code:"DDAKL",abbreviation:"DDAKL",names:["dasar dasar akl","akuntansi dan keuangan lembaga"]},{code:"DDTF",abbreviation:"DDTF",names:["dasar dasar teknologi farmasi","dasar dasar teknik fabrikasi"]},{code:"DDTO",abbreviation:"DDTO",names:["dasar dasar teknik otomotif"]},{code:"AK",abbreviation:"AK",names:["akuntansi"]},{code:"BISDIG",abbreviation:"BISDIG",names:["bisnis digital"]},{code:"FI",abbreviation:"FI",names:["farmasi industri"]},{code:"LFARM",abbreviation:"L.FARM",names:["layanan farmasi"]},{code:"TKR",abbreviation:"TKR",names:["teknik kendaraan ringan"]},{code:"TSM",abbreviation:"TSM",names:["teknik sepeda motor"]},{code:"TLAS",abbreviation:"T.LAS",names:["teknik pengelasan"]},{code:"KIK",abbreviation:"KIK",names:["kreativitas inovasi","kik","kimia industri"]}],N=[{value:"all",label:"Semua (Induk + Kode Guru)"},{value:"timetable",label:"Jadwal Induk Saja"},{value:"assignments",label:"Daftar Kode Guru Saja"}];function w(t){return String(t??"").normalize("NFD").replace(/[\u0300-\u036f]/g,"").toLowerCase().replace(/[^a-z0-9]+/g," ").trim()}function v(t){return w(t).replace(/\s/g,"").toUpperCase()}function j(t){const a=v(t?.kode_mapel),s=w(t?.nama_mapel),n=E.find(o=>v(o.code)===a||o.names.some(p=>s.includes(w(p))));if(n)return n.abbreviation;const r=String(t?.singkatan??"").trim();return r?r.toUpperCase():a&&a.length<=8?a:s.split(" ").filter(Boolean).map(o=>o[0]).join("").slice(0,5).toUpperCase()||"—"}function A(t){return t==="ganjil"?"GANJIL":t==="genap"?"GENAP":"—"}function u(t,a,s){return`${String(t).toLowerCase()}:${a}:${s}`}function K(t){const a=String(t.hari??"").toLowerCase(),s=Number(t.jam_ke_mulai),n=s+(Number(t.jumlah_jp)||1)-1,r=a==="jumat"?5:9,o=T[a];if(!o||s<1||n>r)return[];const p=[];let i=s;for(;i<=n;){const m=o.find(([l,d])=>i>=l&&i<=d);if(!m)return[];const h=Math.min(m[1],n);p.push({start:i,end:h,periods:Array.from({length:h-i+1},(l,d)=>i+d)}),i=h+1}return p}function R(t){const a=new Map,s=[],n=new Set;t.forEach(i=>{const m=String(i.hari??"").toLowerCase(),h=K(i),l=["senin","sabtu"].includes(m)&&Number(i.jam_ke_mulai)===1;!h.length||l||(n.add(i.id),h.forEach(d=>{s.push({schedule:i,segment:d}),d.periods.forEach(c=>{const b=u(m,i.kelas_id,c);a.set(b,[...a.get(b)??[],i])})}))});const r=new Map,o=new Set,p=new Map;return s.forEach(({schedule:i,segment:m})=>{if(m.periods.some(d=>(a.get(u(i.hari,i.kelas_id,d))??[]).length>1))return;const l=u(i.hari,i.kelas_id,m.start);r.set(l,{schedule:i,rowSpan:m.periods.length,endsDay:m.end===(String(i.hari).toLowerCase()==="jumat"?5:9)}),m.periods.forEach(d=>{const c=u(i.hari,i.kelas_id,d);p.set(c,new Set([...p.get(c)??[],i.id])),d!==m.start&&o.add(c)})}),{occupants:a,mergedStarts:r,mergedCovered:o,mergedSchedulesBySlot:p,unmappedSchedules:t.filter(i=>!n.has(i.id))}}function f(t,a,s="",n=""){return{key:t,type:"activity",activity:a,time:s,period:n}}function D(t){const a=[],s=t.value==="jumat"?P:M,n={senin:"UPACARA/PEMBINAAN KESISWAAN&BK/APEL/PEMBINAAN KESISWAAN&BK",sabtu:"SABTU SEHAT/MUJAHADAH"};for(let r=1;r<=t.periods;r+=1){const o=s[r-1];r===1&&n[t.value]?a.push(f(`opening-${t.value}`,n[t.value],o,r)):a.push({key:`period-${r}`,type:"period",period:r,time:o}),r===4&&a.push(f("duha","SHOLAT DUHA BERJAMAAH / ISTIRAHAT","09.40-10.00")),r===7&&t.value!=="jumat"&&a.push(f("dzuhur","SHOLAT DZUHUR BERJAMAAH","12.00-12.30"))}return a}function _({schedule:t}){return e.jsx("strong",{className:"teacher-code",children:t.guru?.kode_guru||"—"})}function y({schedules:t}){return e.jsx("div",{className:"schedule-cell-content",children:t.map(a=>e.jsxs("div",{className:"schedule-entry",children:[e.jsx("strong",{className:"subject-abbreviation",children:j(a.mataPelajaran)}),e.jsx(_,{schedule:a})]},a.id))})}function k({classes:t,placeholder:a="KELAS"}){return t.length?t.map(s=>{const n=s.nama_kelas.match(/^(XII|XI|X)\s+(.+)$/);return e.jsx("th",{className:"class-heading",children:n?e.jsxs(e.Fragment,{children:[e.jsx("span",{children:n[1]}),e.jsx("span",{children:n[2]})]}):s.nama_kelas},s.id)}):e.jsx("th",{className:"class-heading",children:a})}function L({classes:t,scheduleGrid:a,denseClassLayout:s}){const n=t.length||1,r=Math.max(1200,176+n*72);return e.jsx("section",{className:"print-paper timetable-paper",children:e.jsxs("div",{className:"paper-content timetable-content",children:[e.jsxs("header",{className:"print-title",children:[e.jsxs("h1",{children:["JADWAL MATA PELAJARAN SEMESTER ",A(a.semester)]}),e.jsxs("h2",{children:["TAHUN AJARAN ",a.tahunAjaran?.nama_tahun??"—"]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsx("div",{className:"overflow-x-auto timetable-table-scroll",children:e.jsxs("table",{className:`print-table timetable${s?" timetable-dense":""}`,style:{minWidth:`${r}px`},children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"day-column"}),e.jsx("col",{className:"time-column"}),e.jsx("col",{className:"period-column"}),(t.length?t:[{id:"empty"}]).map(o=>e.jsx("col",{className:"class-column"},o.id))]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{className:"day-heading",children:"HARI"}),e.jsx("th",{children:"WAKTU"}),e.jsx("th",{className:"period-heading",children:"JAM KE-"}),e.jsx(k,{classes:t})]})}),e.jsx("tbody",{children:I.map(o=>{const p=D(o);return p.map((i,m)=>e.jsxs("tr",{className:[m===p.length-1?"day-end":"",i.type==="activity"?"activity-row":""].filter(Boolean).join(" "),children:[m===0&&e.jsx("th",{className:"day-name",rowSpan:p.length,children:o.label}),e.jsx("td",{className:"time-cell",children:i.time}),e.jsx("td",{className:"period-cell",children:i.period}),i.type==="activity"?e.jsx("td",{className:"activity-cell",colSpan:n,children:i.activity}):(t.length?t:[{id:"empty"}]).map(h=>{const l=u(o.value,h.id,i.period);if(a.mergedCovered.has(l))return null;const d=a.mergedStarts.get(l);if(d)return e.jsx("td",{className:`subject-cell${d.endsDay?" day-end-cell":""}`,rowSpan:d.rowSpan,children:e.jsx(y,{schedules:[d.schedule]})},h.id);const c=(a.occupants.get(l)??[]).filter(b=>!a.mergedSchedulesBySlot.get(l)?.has(b.id));return e.jsx("td",{className:"subject-cell",children:c.length?e.jsx(y,{schedules:c}):null},h.id)})]},`${o.value}-${i.key}`))})})]})}),e.jsxs("footer",{className:"page-footer timetable-footer",children:[a.unmappedSchedules.length>0&&e.jsxs("p",{className:"unmapped-note",children:["Jadwal di luar kisi:"," ",a.unmappedSchedules.map(o=>`${o.hari} ${o.kelas} ${o.jam_mulai}-${o.jam_selesai} ${j(o.mataPelajaran)} ${o.guru?.kode_guru||""}`).join("; ")]}),e.jsxs("div",{className:"timetable-footer-row",children:[e.jsx("p",{className:"timetable-note",children:"NB: Melaksanakan sholat Duha 15 menit di mushola pada jam sebelum istirahat dan didampingi oleh guru mapel jam ke-4."}),e.jsxs("div",{className:"signature",children:[e.jsxs("span",{children:["Kesugihan, ",a.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})]})]})]})})}function B({classes:t,guruGroups:a,totalJpPerKelas:s,totalJpKeseluruhan:n,scheduleGrid:r,rowCount:o,assignmentFontSize:p,isSecondPage:i}){const m=t.length||1,h=Math.max(1400,598+m*76);return e.jsx("section",{className:`print-paper assignment-paper${i?" second-print-page":""}`,children:e.jsxs("div",{className:"paper-content assignment-content",children:[e.jsxs("header",{className:"print-title",children:[e.jsx("h1",{children:"PEMBAGIAN TUGAS MENGAJAR & DAFTAR KODE GURU"}),e.jsxs("h2",{children:["SEMESTER ",A(r.semester)," ","TAHUN AJARAN ",r.tahunAjaran?.nama_tahun??"—"]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsx("div",{className:"overflow-x-auto assignment-table-scroll",children:e.jsxs("table",{className:"print-table assignments-table",style:{fontSize:`${p}pt`,minWidth:`${h}px`},children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"number-column"}),e.jsx("col",{className:"teacher-column"}),e.jsx("col",{className:"code-column"}),e.jsx("col",{className:"subject-column"}),(t.length?t:[{id:"empty"}]).map(l=>e.jsx("col",{className:"class-jp-column"},l.id)),e.jsx("col",{className:"sum-column"}),e.jsx("col",{className:"teacher-total-column"})]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{className:"number-heading",children:"NO"}),e.jsx("th",{className:"teacher-name-heading",children:"NAMA GURU"}),e.jsx("th",{className:"teacher-code-heading",children:"KODE"}),e.jsx("th",{className:"assignment-subject-heading",children:"MATA PELAJARAN"}),e.jsx(k,{classes:t}),e.jsx("th",{className:"jp-total-heading",children:"JML JP"}),e.jsx("th",{className:"teacher-total-heading",children:"TOTAL JP"})]})}),e.jsxs("tbody",{children:[a.length?a.map((l,d)=>l.subjects.map((c,b)=>e.jsxs("tr",{children:[b===0&&e.jsxs(e.Fragment,{children:[e.jsx("td",{className:"number-cell",rowSpan:l.subjects.length,children:d+1}),e.jsx("td",{className:"teacher-name-cell",rowSpan:l.subjects.length,children:l.nama_lengkap}),e.jsx("td",{className:"teacher-code-cell",rowSpan:l.subjects.length,children:l.kode_guru||"—"})]}),e.jsx("td",{className:"assignment-subject-cell",children:c.nama_mapel||j(c)}),(t.length?t:[{id:"empty"}]).map(g=>e.jsx("td",{className:"numeric-cell",children:c.kelasJp[g.id]||""},g.id)),e.jsx("td",{className:"numeric-cell jp-total-cell",children:c.totalJp}),b===0&&e.jsx("td",{className:"numeric-cell teacher-total-cell",rowSpan:l.subjects.length,children:l.totalJp})]},`${l.id}-${c.id}`))):e.jsx("tr",{children:e.jsx("td",{colSpan:m+6,children:"Belum ada penugasan mengajar pada tahun ajaran ini."})}),e.jsxs("tr",{className:"total-row",children:[e.jsx("th",{colSpan:4,children:"JUMLAH"}),(t.length?t:[{id:"empty"}]).map(l=>e.jsx("th",{className:"numeric-cell",children:s[l.id]||0},l.id)),e.jsx("th",{className:"numeric-cell",colSpan:2,children:n})]})]})]})}),e.jsx("footer",{className:"page-footer assignment-footer",children:e.jsxs("div",{className:"signature",children:[e.jsxs("span",{children:["Kesugihan, ",r.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})})]})})}function C({mode:t,onModeChange:a,tahunAjaran:s}){return e.jsxs("div",{className:"print-toolbar no-print",children:[e.jsxs("label",{children:[e.jsx("span",{children:"Pilihan cetak"}),e.jsx("select",{value:t,onChange:n=>a(n.target.value),children:N.map(n=>e.jsx("option",{value:n.value,children:n.label},n.value))})]}),e.jsx("button",{type:"button",onClick:()=>window.print(),children:"Cetak / Simpan PDF"}),e.jsx("a",{href:route("admin.jadwal.index",{tahun_ajaran_id:s?.id,semester:s?.semester}),children:"Kembali"})]})}function H(){if(typeof window>"u")return"all";const t=new URLSearchParams(window.location.search).get("mode");return N.some(a=>a.value===t)?t:"all"}function J({tahunAjaran:t,tanggalCetak:a,kelas:s,jadwals:n,guruGroups:r,totalJpPerKelas:o,totalJpKeseluruhan:p,preview:i=!1}){const[m,h]=x.useState(H),l=x.useMemo(()=>({...R(n),tahunAjaran:t,tanggalCetak:a,semester:t?.semester}),[n,t,a]),d=s.length>12,c=r.reduce((g,S)=>g+S.subjects.length,1),b=Math.max(d?3.2:4.2,Math.min(d?5.4:7,7-Math.max(0,c-35)*.045-Math.max(0,s.length-10)*.16));return x.useEffect(()=>{if(!t||i)return;const g=window.setTimeout(()=>window.print(),500);return()=>window.clearTimeout(g)},[m,i,t]),e.jsxs("main",{className:`jadwal-print-app mode-${m}`,style:{"--period-row-height":"4mm","--activity-row-height":"3mm","--timetable-font-size":d?"4.3pt":"6pt","--entry-font-size":d?"3.8pt":"5.4pt"},children:[e.jsx(z,{title:"Cetak Jadwal Pelajaran"}),e.jsx("style",{children:`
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
                .paper-stack { align-items: center; display: flex; flex-direction: column; gap: 14px; max-width: 100%; overflow-x: auto; }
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
                    .timetable { font-size: 12px; width: 100%; }
                    .timetable th, .timetable td { min-height: 30px; }
                    .timetable tbody tr:not(.activity-row), .timetable tbody tr.activity-row {
                        height: auto;
                    }
                    .timetable col.day-column { width: 32px !important; }
                    .timetable col.time-column { width: 96px !important; }
                    .timetable col.period-column { width: 48px !important; }
                    .timetable col.class-column { width: 72px !important; }
                    .timetable .day-name { min-width: 32px; width: 32px; }
                    .timetable .time-cell, .timetable thead th:nth-child(2) {
                        min-width: 96px;
                        white-space: nowrap;
                        width: 96px;
                    }
                    .timetable .period-cell, .timetable thead th:nth-child(3) {
                        min-width: 48px;
                        width: 48px;
                    }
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
                    .class-heading span { display: block; }
                    .subject-abbreviation, .teacher-code { font-size: 12px; line-height: 1.35; }
                    .activity-row td { font-size: 12px; padding: 6px 8px; }
                    .page-footer { margin-top: 18px; }
                    .timetable-note, .unmapped-note { font-size: 11px; }
                    .signature { flex-basis: 240px; font-size: 12px; }
                    .signature strong { margin-top: 28px; }
                    .assignments-table { font-size: 12px !important; width: 100%; }
                    .assignments-table th, .assignments-table td {
                        font-size: 12px;
                        line-height: 1.35;
                        padding: 6px 8px;
                        white-space: normal;
                    }
                    .assignments-table col.number-column { width: 36px !important; }
                    .assignments-table col.teacher-column { width: 190px !important; }
                    .assignments-table col.code-column { width: 52px !important; }
                    .assignments-table col.subject-column { width: 200px !important; }
                    .assignments-table col.class-jp-column { width: 76px !important; }
                    .assignments-table col.sum-column { width: 58px !important; }
                    .assignments-table col.teacher-total-column { width: 62px !important; }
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
                        min-width: 200px;
                        overflow-wrap: anywhere;
                        text-align: left;
                    }
                    .assignments-table .jp-total-heading, .assignments-table .jp-total-cell {
                        min-width: 58px;
                        text-align: center;
                    }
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
                    .assignments-table th, .assignments-table td { padding: ${c>65?"0.12mm":"0.3mm"} !important; }
                    .assignments-table col.number-column { width: 7mm !important; }
                    .assignments-table col.teacher-column { width: 42mm !important; }
                    .assignments-table col.code-column { width: 10mm !important; }
                    .assignments-table col.subject-column { width: 38mm !important; }
                    .assignments-table col.class-jp-column { width: auto !important; }
                    .assignments-table col.sum-column,
                    .assignments-table col.teacher-total-column { width: 11mm !important; }
                    .assignments-table .class-heading { font-size: inherit !important; }
                    .assignments-table tbody tr { break-inside: avoid; page-break-inside: avoid; }
                    .assignment-footer .signature { font-size: 6.5pt !important; }
                    .mode-timetable .timetable-paper { break-after: auto; page-break-after: auto; }
                    .mode-assignments .assignment-paper { break-before: auto; page-break-before: auto; }
                    .mode-all .second-print-page { break-before: page; page-break-before: always; }
                    .print-table { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                }
            `}),e.jsx(C,{mode:m,onModeChange:h,tahunAjaran:t}),e.jsxs("div",{className:"paper-stack",children:[m!=="assignments"&&e.jsx(L,{classes:s,scheduleGrid:l,denseClassLayout:d}),m!=="timetable"&&e.jsx(B,{classes:s,guruGroups:r,totalJpPerKelas:o,totalJpKeseluruhan:p,scheduleGrid:l,rowCount:c,assignmentFontSize:b,isSecondPage:m==="all"})]})]})}export{J as default};
