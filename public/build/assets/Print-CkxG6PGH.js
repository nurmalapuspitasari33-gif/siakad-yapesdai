import{r as x,c as W,j as e,H as G}from"./app-BKeiJMI1.js";import{a as Q}from"./timetableClassSorting-CyBxGdmO.js";const g=[{value:"senin",label:"Senin",periods:9},{value:"selasa",label:"Selasa",periods:9},{value:"rabu",label:"Rabu",periods:9},{value:"kamis",label:"Kamis",periods:9},{value:"jumat",label:"Jumat",periods:5},{value:"sabtu",label:"Sabtu",periods:9}],J=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-10.40","10.40-11.20","11.20-12.00","12.30-13.10","13.10-13.45"],H=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-11.00"],X={senin:[[2,4],[5,7],[8,9]],selasa:[[1,4],[5,7],[8,9]],rabu:[[1,4],[5,7],[8,9]],kamis:[[1,4],[5,7],[8,9]],jumat:[[1,4],[5,5]],sabtu:[[2,4],[5,7],[8,9]]},q=[{code:"PAIBP",abbreviation:"PAIBP",names:["pendidikan agama islam","pendidikan agama dan budi pekerti","paibp"]},{code:"BTQ",abbreviation:"BTQ",names:["baca tulis","btq"]},{code:"NAHWU",abbreviation:"NAHWU",names:["nahwu"]},{code:"FIQIH",abbreviation:"FIQIH",names:["fiqih","fikih"]},{code:"NU",abbreviation:"NU",names:["ke nu an","aswaja"]},{code:"PNCSL",abbreviation:"PNCSL",names:["pendidikan pancasila"]},{code:"BIND",abbreviation:"B.IND",names:["bahasa indonesia"]},{code:"BING",abbreviation:"B.ING",names:["bahasa inggris"]},{code:"BJW",abbreviation:"B.JW",names:["bahasa jawa"]},{code:"MTK",abbreviation:"MTK",names:["matematika"]},{code:"SJRH",abbreviation:"SJRH",names:["sejarah"]},{code:"PJOK",abbreviation:"PJOK",names:["jasmani","pjok","olahraga dan kesehatan"]},{code:"SRUPA",abbreviation:"S.RUPA",names:["seni rupa"]},{code:"BK",abbreviation:"BK",names:["bimbingan","bk"]},{code:"INFOR",abbreviation:"INFOR",names:["informatika"]},{code:"KKA",abbreviation:"KKA",names:["koding","kka"]},{code:"PIPAS",abbreviation:"PIPAS",names:["pipas","projek ilmu"]},{code:"DDAKL",abbreviation:"DDAKL",names:["dasar dasar akl","akuntansi dan keuangan lembaga"]},{code:"DDTF",abbreviation:"DDTF",names:["dasar dasar teknologi farmasi","dasar dasar teknik fabrikasi"]},{code:"DDTO",abbreviation:"DDTO",names:["dasar dasar teknik otomotif"]},{code:"AK",abbreviation:"AK",names:["akuntansi"]},{code:"BISDIG",abbreviation:"BISDIG",names:["bisnis digital"]},{code:"FI",abbreviation:"FI",names:["farmasi industri"]},{code:"LFARM",abbreviation:"L.FARM",names:["layanan farmasi"]},{code:"TKR",abbreviation:"TKR",names:["teknik kendaraan ringan"]},{code:"TSM",abbreviation:"TSM",names:["teknik sepeda motor"]},{code:"TLAS",abbreviation:"T.LAS",names:["teknik pengelasan"]},{code:"KIK",abbreviation:"KIK",names:["kreativitas inovasi","kik","kimia industri"]}],D=[{value:"all",label:"Semua (Induk + Kode Guru)"},{value:"timetable",label:"Jadwal Induk Saja"},{value:"assignments",label:"Daftar Kode Guru Saja"},{value:"class-timetables",label:"Jadwal per Kelas"},{value:"teacher-timetables",label:"Jadwal per Guru"},{value:"all-teachers-recap",label:"Rekap Semua Guru (1 Minggu)"}];function S(t){return String(t??"").normalize("NFD").replace(/[\u0300-\u036f]/g,"").toLowerCase().replace(/[^a-z0-9]+/g," ").trim()}function C(t){return S(t).replace(/\s/g,"").toUpperCase()}function P(t){const n=C(t?.kode_mapel),s=S(t?.nama_mapel),m=q.find(d=>C(d.code)===n||d.names.some(o=>s.includes(S(o))));if(m)return m.abbreviation;const l=String(t?.singkatan??"").trim();return l?l.toUpperCase():n&&n.length<=8?n:s.split(" ").filter(Boolean).map(d=>d[0]).join("").slice(0,5).toUpperCase()||"—"}function z(t){return t==="ganjil"?"GANJIL":t==="genap"?"GENAP":"—"}function j(t,n,s){return`${String(t).toLowerCase()}:${n}:${s}`}function K(t){return t?.id!==null&&t?.id!==void 0&&Number(t.id)>=0?String(t.id):`name:${S(t?.nama_lengkap)}`}function Y(t){return Number(t.id)<0?`name:${S(t.nama_lengkap)}`:String(t.id)}function Z(t){const n=String(t.hari??"").toLowerCase(),s=Number(t.jam_ke_mulai),m=s+(Number(t.jumlah_jp)||1)-1,l=n==="jumat"?5:9,d=X[n];if(!d||s<1||m>l)return[];const o=[];let a=s;for(;a<=m;){const r=d.find(([p,c])=>a>=p&&a<=c);if(!r)return[];const i=Math.min(r[1],m);o.push({start:a,end:i,periods:Array.from({length:i-a+1},(p,c)=>a+c)}),a=i+1}return o}function R(t,n=s=>s.kelas_id){const s=new Map,m=[],l=new Set;t.forEach(r=>{const i=String(r.hari??"").toLowerCase(),p=Z(r),c=["senin","sabtu"].includes(i)&&Number(r.jam_ke_mulai)===1;!p.length||c||(l.add(r.id),p.forEach(h=>{m.push({schedule:r,segment:h}),h.periods.forEach(b=>{const v=j(i,n(r),b);s.set(v,[...s.get(v)??[],r])})}))});const d=new Map,o=new Set,a=new Map;return m.forEach(({schedule:r,segment:i})=>{if(i.periods.some(h=>(s.get(j(r.hari,n(r),h))??[]).length>1))return;const c=j(r.hari,n(r),i.start);d.set(c,{schedule:r,rowSpan:i.periods.length,endsDay:i.end===(String(r.hari).toLowerCase()==="jumat"?5:9)}),i.periods.forEach(h=>{const b=j(r.hari,n(r),h);a.set(b,new Set([...a.get(b)??[],r.id])),h!==i.start&&o.add(b)})}),{occupants:s,mergedStarts:d,mergedCovered:o,mergedSchedulesBySlot:a,unmappedSchedules:t.filter(r=>!l.has(r.id))}}function E(t,n,s="",m=""){return{key:t,type:"activity",activity:n,time:s,period:m}}function V(t,n=[]){const s=[],m=t.value==="jumat"?n.find(o=>o.day_of_week==="jumat"&&o.start_time==="10:40"&&o.end_time==="11:00"&&o.period_type==="ceremony"):null,l=t.value==="jumat"?H.map((o,a)=>m&&a===4?"10.00-10.40":o):J,d={senin:"UPACARA/PEMBINAAN KESISWAAN&BK/APEL/PEMBINAAN KESISWAAN&BK",sabtu:"SABTU SEHAT/MUJAHADAH"};for(let o=1;o<=t.periods;o+=1){const a=l[o-1];o===1&&d[t.value]?s.push(E(`opening-${t.value}`,d[t.value],a,o)):s.push({key:`period-${o}`,type:"period",period:o,time:a}),o===4&&s.push(E("duha","SHOLAT DUHA BERJAMAAH / ISTIRAHAT","09.40-10.00")),o===7&&t.value!=="jumat"&&s.push(E("dzuhur","SHOLAT DZUHUR BERJAMAAH","12.00-12.30")),o===5&&m&&s.push(E("custom-friday-ceremony",m.label||"UPACARA","10.40-11.00"))}return s}function ee({schedule:t}){return e.jsx("strong",{className:"teacher-code",children:t.guru?.kode_guru||"—"})}function B({count:t}){return e.jsxs("div",{className:"schedule-conflict-indicator",role:"alert",children:["KONFLIK",e.jsxs("span",{children:[t," jadwal"]})]})}function L({schedules:t}){return t.length>1?e.jsx(B,{count:t.length}):e.jsx("div",{className:"schedule-cell-content",children:t.map(n=>e.jsxs("div",{className:"schedule-entry",children:[e.jsx("strong",{className:"subject-abbreviation",children:P(n.mataPelajaran)}),e.jsx(ee,{schedule:n})]},n.id))})}function $({classes:t,placeholder:n="KELAS"}){return t.length?t.map(s=>{const m=s.nama_kelas.match(/^(XII|XI|X)\s+(.+)$/);return e.jsx("th",{className:"class-heading",children:m?e.jsxs(e.Fragment,{children:[e.jsx("span",{children:m[1]}),e.jsx("span",{children:m[2]})]}):s.nama_kelas},s.id)}):e.jsx("th",{className:"class-heading",children:n})}function te({classes:t,scheduleGrid:n,denseClassLayout:s}){const m=t.length||1;return e.jsx("section",{className:"print-paper timetable-paper timetable-induk",children:e.jsxs("div",{className:"paper-content timetable-content",children:[e.jsxs("header",{className:"print-title",children:[e.jsxs("h1",{children:["JADWAL MATA PELAJARAN SEMESTER ",z(n.semester)]}),e.jsxs("h2",{children:["TAHUN AJARAN ",n.tahunAjaran?.nama_tahun??"—"]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsx("div",{className:"timetable-table-scroll",children:e.jsxs("table",{className:`print-table timetable${s?" timetable-dense":""}`,children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"day-column"}),e.jsx("col",{className:"time-column"}),e.jsx("col",{className:"period-column"}),(t.length?t:[{id:"empty"}]).map(l=>e.jsx("col",{className:"class-column"},l.id))]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{className:"day-heading",children:"HARI"}),e.jsx("th",{children:"WAKTU"}),e.jsxs("th",{className:"period-heading",children:["JAM",e.jsx("br",{}),"KE-"]}),e.jsx($,{classes:t})]})}),e.jsx("tbody",{children:g.map(l=>{const d=V(l,n.customPeriodLabels);return d.map((o,a)=>e.jsxs("tr",{className:[a===d.length-1?"day-end":"",o.type==="activity"?"activity-row":""].filter(Boolean).join(" "),children:[a===0&&e.jsx("th",{className:"day-name",rowSpan:d.length,children:l.label}),e.jsx("td",{className:"time-cell",children:o.time}),e.jsx("td",{className:"period-cell",children:o.period}),o.type==="activity"?e.jsx("td",{className:"activity-cell",colSpan:m,children:o.activity}):(t.length?t:[{id:"empty"}]).map(r=>{const i=j(l.value,r.id,o.period);if(n.mergedCovered.has(i))return null;const p=n.mergedStarts.get(i);if(p)return e.jsx("td",{className:`subject-cell${p.endsDay?" day-end-cell":""}`,rowSpan:p.rowSpan,children:e.jsx(L,{schedules:[p.schedule]})},r.id);const c=(n.occupants.get(i)??[]).filter(h=>!n.mergedSchedulesBySlot.get(i)?.has(h.id));return e.jsx("td",{className:"subject-cell",children:c.length?e.jsx(L,{schedules:c}):null},r.id)})]},`${l.value}-${o.key}`))})})]})}),e.jsxs("footer",{className:"page-footer timetable-footer",children:[n.unmappedSchedules.length>0&&e.jsxs("p",{className:"unmapped-note",children:["Jadwal di luar kisi:"," ",n.unmappedSchedules.map(l=>`${l.hari} ${l.kelas} ${l.jam_mulai}-${l.jam_selesai} ${P(l.mataPelajaran)} ${l.guru?.kode_guru||""}`).join("; ")]}),e.jsxs("div",{className:"timetable-footer-row",children:[e.jsx("p",{className:"timetable-note",children:"NB: Melaksanakan sholat Duha 15 menit di mushola pada jam sebelum istirahat dan didampingi oleh guru mapel jam ke-4."}),e.jsxs("div",{className:"signature",children:[e.jsxs("span",{children:["Kesugihan, ",n.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("span",{className:"timetable-signature-spacer","aria-hidden":"true"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})]})]})]})})}function ae({classes:t,guruGroups:n,totalJpPerKelas:s,totalJpKeseluruhan:m,scheduleGrid:l,rowCount:d,assignmentFontSize:o,isSecondPage:a}){const r=t.length||1;return e.jsx("section",{className:`print-paper assignment-paper kode-guru${a?" second-print-page":""}`,children:e.jsxs("div",{className:"paper-content assignment-content",children:[e.jsxs("header",{className:"print-title",children:[e.jsx("h1",{children:"PEMBAGIAN TUGAS MENGAJAR & DAFTAR KODE GURU"}),e.jsxs("h2",{children:["SEMESTER ",z(l.semester)," ","TAHUN AJARAN ",l.tahunAjaran?.nama_tahun??"—"]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsx("div",{className:"assignment-table-scroll",children:e.jsxs("table",{className:"print-table assignments-table assignment-task-table",style:{fontSize:`${o}pt`},children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"number-column"}),e.jsx("col",{className:"teacher-column"}),e.jsx("col",{className:"code-column"}),e.jsx("col",{className:"subject-column"}),(t.length?t:[{id:"empty"}]).map(i=>e.jsx("col",{className:"class-jp-column"},i.id)),e.jsx("col",{className:"sum-column"}),e.jsx("col",{className:"teacher-total-column"})]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{className:"number-heading",children:"NO"}),e.jsx("th",{className:"teacher-name-heading",children:"NAMA GURU"}),e.jsx("th",{className:"teacher-code-heading",children:"KODE"}),e.jsx("th",{className:"assignment-subject-heading",children:"MATA PELAJARAN"}),e.jsx($,{classes:t}),e.jsxs("th",{className:"jp-total-heading assignment-two-line-heading",children:[e.jsx("span",{children:"JML"}),e.jsx("span",{children:"JP"})]}),e.jsxs("th",{className:"teacher-total-heading assignment-two-line-heading",children:[e.jsx("span",{children:"TOTAL"}),e.jsx("span",{children:"JP"})]})]})}),e.jsxs("tbody",{children:[n.length?n.map((i,p)=>i.subjects.map((c,h)=>e.jsxs("tr",{children:[h===0&&e.jsxs(e.Fragment,{children:[e.jsx("td",{className:"number-cell",rowSpan:i.subjects.length,children:p+1}),e.jsx("td",{className:"teacher-name-cell",rowSpan:i.subjects.length,children:i.nama_lengkap}),e.jsx("td",{className:"teacher-code-cell",rowSpan:i.subjects.length,children:i.kode_guru||"—"})]}),e.jsx("td",{className:"assignment-subject-cell",children:c.nama_mapel||P(c)}),(t.length?t:[{id:"empty"}]).map(b=>e.jsx("td",{className:"numeric-cell",children:c.kelasJp[b.id]||""},b.id)),e.jsx("td",{className:"numeric-cell jp-total-cell",children:c.totalJp}),h===0&&e.jsx("td",{className:"numeric-cell teacher-total-cell",rowSpan:i.subjects.length,children:i.totalJp})]},`${i.id}-${c.id}`))):e.jsx("tr",{children:e.jsx("td",{colSpan:r+6,children:"Belum ada penugasan mengajar pada tahun ajaran ini."})}),e.jsxs("tr",{className:"total-row",children:[e.jsx("th",{colSpan:4,children:"JUMLAH"}),(t.length?t:[{id:"empty"}]).map(i=>e.jsx("th",{className:"numeric-cell",children:s[i.id]||0},i.id)),e.jsx("th",{className:"numeric-cell",colSpan:2,children:m})]})]})]})}),e.jsx("footer",{className:"page-footer assignment-footer",children:e.jsxs("div",{className:"signature",children:[e.jsxs("span",{children:["Kesugihan, ",l.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("span",{className:"assignment-signature-spacer","aria-hidden":"true"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})})]})})}function ie(t,n,s,m){const l=j(n,s,m);if(t.mergedCovered.has(l))return null;const d=t.mergedStarts.get(l);return d?{schedules:[d.schedule],rowSpan:d.rowSpan}:{schedules:(t.occupants.get(l)??[]).filter(a=>!t.mergedSchedulesBySlot.get(l)?.has(a.id)),rowSpan:1}}function ne({schedule:t,teacherView:n}){return e.jsxs("div",{className:"individual-schedule-entry",children:[e.jsx("strong",{title:t.mataPelajaran?.nama_mapel,children:P(t.mataPelajaran)}),e.jsx("span",{children:n?t.kelas||"Kelas tidak diketahui":t.guru?.nama_lengkap||"Guru tidak diketahui"}),t.ruang&&e.jsxs("small",{children:["Ruang ",t.ruang]})]})}function F({schedules:t,groupId:n,teacherView:s=!1}){const m=R(t,s?l=>K(l.guru):void 0);return e.jsx("div",{className:"individual-schedule-table-wrap",children:e.jsxs("table",{className:"print-table individual-schedule-table",children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"individual-period-column"}),e.jsx("col",{className:"individual-time-column"}),g.map(l=>e.jsx("col",{className:"individual-day-column"},l.value))]}),e.jsxs("thead",{children:[e.jsxs("tr",{children:[e.jsxs("th",{className:"individual-period-heading",rowSpan:2,children:["JAM",e.jsx("br",{}),"KE-"]}),e.jsx("th",{rowSpan:2,children:"WAKTU"}),e.jsx("th",{colSpan:g.length,children:"HARI"})]}),e.jsx("tr",{children:g.map(l=>e.jsx("th",{children:l.label.toUpperCase()},l.value))})]}),e.jsx("tbody",{children:Array.from({length:9},(l,d)=>d+1).map(l=>{const d=J[l-1],o=H[l-1];return e.jsxs(x.Fragment,{children:[e.jsxs("tr",{className:"individual-period-row",children:[e.jsx("th",{className:"individual-period-cell",children:l}),e.jsx("td",{className:"individual-time-cell",children:l===5?e.jsxs(e.Fragment,{children:["10.00-10.40",e.jsx("br",{}),"Jumat 10.00-11.00"]}):d}),g.map(a=>{if(a.value==="jumat"&&!o)return e.jsx("td",{},a.value);const r=l===1?{senin:"UPACARA / PEMBINAAN",sabtu:"SABTU SEHAT / MUJAHADAH"}[a.value]:null;if(r)return e.jsx("td",{className:"individual-activity-cell",children:r},a.value);const i=ie(m,a.value,n,l);return i?e.jsx("td",{rowSpan:i.rowSpan,children:i.schedules.length>1?e.jsx(B,{count:i.schedules.length}):i.schedules.map(p=>e.jsx(ne,{schedule:p,teacherView:s},p.id))},a.value):null})]}),l===4&&e.jsxs("tr",{className:"individual-break-row",children:[e.jsx("th",{colSpan:2,children:"09.40–10.00"}),e.jsx("td",{colSpan:g.length,children:"SHOLAT DUHA BERJAMAAH / ISTIRAHAT"})]}),l===7&&e.jsxs("tr",{className:"individual-break-row",children:[e.jsx("th",{colSpan:2,children:"12.00–12.30"}),e.jsx("td",{colSpan:g.length,children:"SHOLAT DZUHUR BERJAMAAH"})]})]},`period-${l}`)})})]})})}function le({kelas:t,schedules:n,scheduleGrid:s}){return e.jsx("section",{className:"print-paper individual-schedule-sheet class-schedule-sheet",children:e.jsxs("div",{className:"paper-content individual-schedule-content",children:[e.jsxs("header",{className:"individual-schedule-heading",children:[e.jsx("h1",{children:"SMK AL MU'ALLIM KESUGIHAN"}),e.jsxs("h2",{children:["JADWAL PELAJARAN · TAHUN AJARAN ",s.tahunAjaran?.nama_tahun??"—"]}),e.jsxs("h2",{children:["SEMESTER ",z(s.semester)]}),e.jsxs("div",{className:"individual-schedule-meta",children:[e.jsx("strong",{children:t.nama_kelas}),t.wali_kelas&&e.jsxs("span",{children:["Wali Kelas: ",t.wali_kelas]})]})]}),e.jsx(F,{schedules:n,groupId:t.id})]})})}function se({classes:t,schedules:n,selectedClassId:s,scheduleGrid:m}){const l=s==="all"?t:t.filter(d=>String(d.id)===s);return l.length?l.map(d=>e.jsx(le,{kelas:d,schedules:n.filter(o=>String(o.kelas_id)===String(d.id)),scheduleGrid:m},d.id)):e.jsx("p",{className:"individual-schedule-empty",children:"Tidak ada kelas untuk ditampilkan."})}function re({teacher:t,scheduleGrid:n}){return e.jsxs("article",{className:"individual-schedule-card teacher-schedule-card",children:[e.jsxs("header",{className:"individual-schedule-heading",children:[e.jsx("h1",{children:"SMK AL MU'ALLIM KESUGIHAN"}),e.jsxs("h2",{children:["JADWAL MENGAJAR · TAHUN AJARAN ",n.tahunAjaran?.nama_tahun??"—"]}),e.jsxs("h2",{children:["SEMESTER ",z(n.semester)]}),e.jsxs("div",{className:"individual-schedule-meta",children:[e.jsx("strong",{children:t.nama_lengkap}),e.jsxs("span",{children:["Kode: ",t.kode_guru||"—"]}),e.jsxs("span",{children:["Total JP: ",t.totalJp]})]})]}),e.jsx(F,{schedules:t.schedules,groupId:t.identity,teacherView:!0})]})}function oe({teachers:t,scheduleGrid:n}){const s=x.useMemo(()=>t.filter(a=>a.schedules.length>0).sort((a,r)=>String(a.kode_guru??"").localeCompare(String(r.kode_guru??""),"id",{numeric:!0,sensitivity:"base"})||a.nama_lengkap.localeCompare(r.nama_lengkap,"id",{numeric:!0,sensitivity:"base"})),[t]),m=x.useMemo(()=>R(n?.jadwals??[],a=>K(a.guru)),[n?.jadwals]),l=(a,r,i)=>m.occupants.get(j(r,a.identity,i))??[],d=a=>[...new Set(a.map(r=>r.kelas).filter(Boolean))].join(" / ")||"—",o=(a,r)=>s.filter(i=>l(i,a,r).length===0).length;return e.jsx("section",{className:"print-paper weekly-recap-sheet",children:e.jsxs("div",{className:"paper-content weekly-recap-content",children:[e.jsxs("header",{className:"print-title weekly-recap-title",children:[e.jsx("h1",{children:"REKAP SEMUA GURU (1 MINGGU)"}),e.jsxs("h2",{children:["TAHUN AJARAN ",n.tahunAjaran?.nama_tahun??"—"]}),e.jsxs("h2",{children:["SEMESTER ",z(n.semester)]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsx("div",{className:"weekly-recap-table-wrap",children:e.jsxs("table",{className:"print-table weekly-recap-table",children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"weekly-recap-number-column"}),e.jsx("col",{className:"weekly-recap-code-column"}),e.jsx("col",{className:"weekly-recap-name-column"}),e.jsx("col",{className:"weekly-recap-total-column"}),g.flatMap(a=>Array.from({length:9},(r,i)=>e.jsx("col",{className:"weekly-recap-slot-column"},`${a.value}-${i+1}`)))]}),e.jsxs("thead",{children:[e.jsxs("tr",{children:[e.jsx("th",{rowSpan:2,children:"NO"}),e.jsx("th",{rowSpan:2,children:"KODE"}),e.jsx("th",{rowSpan:2,children:"NAMA GURU"}),e.jsx("th",{rowSpan:2,children:"TOTAL JP"}),g.map(a=>e.jsx("th",{colSpan:9,children:a.label.toUpperCase()},a.value))]}),e.jsx("tr",{children:g.flatMap(a=>Array.from({length:9},(r,i)=>e.jsx("th",{children:i+1},`${a.value}-${i+1}`)))})]}),e.jsxs("tbody",{children:[s.map((a,r)=>e.jsxs("tr",{children:[e.jsx("td",{className:"weekly-recap-number",children:r+1}),e.jsx("td",{className:"weekly-recap-code",children:a.kode_guru||"—"}),e.jsx("td",{className:"weekly-recap-name",children:a.nama_lengkap}),e.jsx("td",{className:"weekly-recap-total",children:a.totalJp}),g.flatMap(i=>Array.from({length:9},(p,c)=>{const h=c+1,v=h<=i.periods?l(a,i.value,h):[],M=v.length?d(v):"";return e.jsx("td",{className:M?"weekly-recap-filled":"weekly-recap-empty",children:M},`${a.identity}-${i.value}-${h}`)}))]},a.identity)),!s.length&&e.jsx("tr",{children:e.jsx("td",{colSpan:58,className:"weekly-recap-empty-state",children:"Tidak ada guru aktif pada jadwal."})}),e.jsxs("tr",{className:"weekly-recap-empty-row",children:[e.jsx("th",{colSpan:4,children:"GURU KOSONG"}),g.flatMap(a=>Array.from({length:9},(r,i)=>{const p=i+1,c=p<=a.periods;return e.jsx("td",{children:c?o(a.value,p):"—"},`${a.value}-${p}`)}))]})]})]})}),e.jsx("footer",{className:"page-footer weekly-recap-footer",children:e.jsxs("div",{className:"signature",children:[e.jsxs("span",{children:["Kesugihan, ",n.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})})]})})}function me({teachers:t,selectedTeacherId:n,teachersPerPage:s,scheduleGrid:m}){const l=n==="all"?t:t.filter(a=>String(a.id)===n),d=s==="2"?2:1,o=[];for(let a=0;a<l.length;a+=d)o.push(l.slice(a,a+d));return o.length?o.map((a,r)=>e.jsx("section",{className:`print-paper individual-schedule-sheet teacher-schedule-sheet ${d===2?"two-teachers-per-page":"one-teacher-per-page"}`,children:e.jsx("div",{className:"teacher-schedule-cards",children:a.map(i=>e.jsx(re,{teacher:i,scheduleGrid:m},i.identity))})},r)):e.jsx("p",{className:"individual-schedule-empty",children:"Tidak ada guru untuk ditampilkan."})}function de({mode:t,onModeChange:n,tahunAjaran:s,classes:m,teachers:l,selectedClassId:d,onSelectedClassChange:o,selectedTeacherId:a,onSelectedTeacherChange:r,teachersPerPage:i,onTeachersPerPageChange:p}){return e.jsxs("div",{className:"print-toolbar no-print",children:[e.jsxs("label",{children:[e.jsx("span",{children:"Pilihan cetak"}),e.jsx("select",{value:t,onChange:c=>n(c.target.value),children:D.map(c=>e.jsx("option",{value:c.value,children:c.label},c.value))})]}),t==="class-timetables"&&e.jsxs("label",{children:[e.jsx("span",{children:"Kelas"}),e.jsxs("select",{value:d,onChange:c=>o(c.target.value),children:[e.jsx("option",{value:"all",children:"Semua Kelas"}),m.map(c=>e.jsx("option",{value:String(c.id),children:c.nama_kelas},c.id))]})]}),t==="teacher-timetables"&&e.jsxs(e.Fragment,{children:[e.jsxs("label",{children:[e.jsx("span",{children:"Guru"}),e.jsxs("select",{value:a,onChange:c=>r(c.target.value),children:[e.jsx("option",{value:"all",children:"Semua Guru"}),l.map(c=>e.jsx("option",{value:String(c.id),children:c.nama_lengkap},c.identity))]})]}),e.jsxs("label",{children:[e.jsx("span",{children:"Guru per halaman"}),e.jsxs("select",{value:i,onChange:c=>p(c.target.value),children:[e.jsx("option",{value:"1",children:"1 guru per halaman"}),e.jsx("option",{value:"2",children:"2 guru per halaman"})]})]})]}),e.jsx("button",{type:"button",onClick:()=>window.print(),children:"Cetak / Simpan PDF"}),e.jsx("a",{href:route("admin.jadwal.index",{tahun_ajaran_id:s?.id,semester:s?.semester}),children:"Kembali"})]})}function ce(){if(typeof window>"u")return"all";const t=new URLSearchParams(window.location.search).get("mode");return D.some(n=>n.value===t)?t:"all"}function ue({tahunAjaran:t,tanggalCetak:n,kelas:s,jadwals:m,guruGroups:l,totalJpPerKelas:d,totalJpKeseluruhan:o,customPeriodLabels:a=[],preview:r=!1,draftInfo:i=null}){const[p,c]=x.useState(ce),[h,b]=x.useState("all"),[v,M]=x.useState("all"),[U,O]=x.useState("1");W(5e3,{only:["jadwals","draftInfo"]},{autoStart:!!i});const k=x.useMemo(()=>Q(s,f=>f.nama_kelas),[s]),A=x.useMemo(()=>({...R(m),jadwals:m,tahunAjaran:t,tanggalCetak:n,semester:t?.semester,customPeriodLabels:a}),[m,t,n,a]),_=x.useMemo(()=>{const f=new Map;return l.forEach(u=>{const w=Y(u);f.set(w,{...u,identity:w,schedules:[]})}),m.forEach(u=>{const w=K(u.guru);let y=f.get(w);y||(y={id:u.guru?.id??w,identity:w,nama_lengkap:u.guru?.nama_lengkap||"Guru tidak diketahui",kode_guru:u.guru?.kode_guru,schedules:[]},f.set(w,y)),y.schedules.push(u)}),Array.from(f.values()).map(u=>({...u,totalJp:u.schedules.reduce((w,y)=>w+(Number(y.jumlah_jp)||0),0)}))},[l,m]),N=k.length>12,T=l.reduce((f,u)=>f+u.subjects.length,1),I=Math.max(N?3.2:4.2,Math.min(N?5.4:7,7-Math.max(0,T-35)*.045-Math.max(0,k.length-10)*.16));return x.useEffect(()=>{if(!t||r||p==="class-timetables"||p==="teacher-timetables")return;const f=window.setTimeout(()=>window.print(),500);return()=>window.clearTimeout(f)},[p,r,t]),e.jsxs("main",{className:`jadwal-print-app mode-${p}`,style:{"--period-row-height":"4mm","--activity-row-height":"3mm","--timetable-font-size":N?"4.3pt":"6pt","--entry-font-size":N?"3.8pt":"5.4pt"},children:[e.jsx(G,{title:i?"Pratinjau Draft Jadwal":"Cetak Jadwal Pelajaran"}),e.jsx("style",{children:`
                @page { size: 215mm 330mm; margin: 4mm 5mm; }
                @page jadwal-induk { size: 215mm 330mm; margin: 4mm 5mm; }
                @page kode-guru { size: 215mm 330mm portrait; margin: 4mm 5mm; }
                @page jadwal-kelas { size: 215mm 330mm; margin: 4mm 5mm; }
                @page jadwal-guru { size: 215mm 330mm; margin: 4mm 5mm; }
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
                .timetable {
                    border: 1px solid #000000 !important;
                    border-collapse: collapse !important;
                    font-size: var(--timetable-font-size);
                }
                .timetable thead .day-heading {
                    border-left: 1px solid #000000 !important;
                    border-top: 1px solid #000000 !important;
                }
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
                .period-heading {
                    line-height: 1.05;
                    text-align: center;
                    white-space: normal;
                }
                .period-cell { text-align: center; white-space: nowrap; }
                .class-heading { font-size: var(--timetable-font-size); line-height: 1.05 !important; overflow-wrap: anywhere; }
                .timetable tbody tr:not(.activity-row) { height: var(--period-row-height); }
                .timetable tbody tr.activity-row { height: var(--activity-row-height); }
                .subject-cell { padding: 0.15mm !important; }
                .schedule-cell-content, .schedule-entry { display: flex; flex-direction: column; }
                .schedule-entry { line-height: 0.9; }
                .schedule-conflict-indicator {
                    align-items: center;
                    background: #fee2e2;
                    border: 0.4mm solid #b91c1c;
                    color: #991b1b;
                    display: flex;
                    flex-direction: column;
                    font-size: var(--entry-font-size);
                    font-weight: 800;
                    justify-content: center;
                    line-height: 1;
                    min-height: 5mm;
                    text-align: center;
                }
                .schedule-conflict-indicator span { font-size: 0.8em; }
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
                .draft-preview-banner {
                    background: #fff7ed;
                    border: 2px solid #c2410c;
                    color: #7c2d12;
                    display: flex;
                    flex-wrap: wrap;
                    gap: 6px 16px;
                    justify-content: center;
                    margin: 0 auto 16px;
                    max-width: 1400px;
                    padding: 10px 14px;
                    text-align: center;
                }
                .draft-preview-banner strong { font-weight: 800; }
                @media print {
                    .draft-preview-banner {
                        break-after: avoid;
                        font-size: 9pt;
                        margin-bottom: 4mm;
                        padding: 2mm;
                    }
                }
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
                    .assignment-footer {
                        clear: both;
                        margin-top: 6mm;
                        position: static;
                    }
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
                    .individual-schedule-sheet {
                        background: #fff;
                        margin: 0 auto;
                        max-width: 1400px;
                        width: 100%;
                    }
                    .individual-schedule-content { padding: 28px; }
                    .individual-schedule-card {
                        border: 1px solid #cbd5e1;
                        box-sizing: border-box;
                        padding: 20px;
                    }
                    .teacher-schedule-cards {
                        display: grid;
                        gap: 20px;
                    }
                    .individual-schedule-heading {
                        margin: 0 auto 18px;
                        text-align: center;
                    }
                    .individual-schedule-heading h1 {
                        font-size: 19px;
                        font-weight: 700;
                        line-height: 1.25;
                        margin: 0 0 5px;
                    }
                    .individual-schedule-heading h2 {
                        font-size: 14px;
                        font-weight: 600;
                        line-height: 1.3;
                        margin: 3px 0;
                    }
                    .individual-schedule-meta {
                        align-items: center;
                        display: flex;
                        flex-wrap: wrap;
                        font-size: 14px;
                        gap: 8px 12px;
                        justify-content: center;
                        margin-top: 10px;
                    }
                    .individual-schedule-meta > * + *::before {
                        content: '|';
                        margin-right: 12px;
                    }
                    .individual-schedule-meta strong { font-size: 17px; }
                    .individual-schedule-table-wrap { width: 100%; }
                    .individual-schedule-table {
                        table-layout: fixed;
                        width: 100%;
                    }
                    .individual-schedule-table th,
                    .individual-schedule-table td {
                        font-size: 13px;
                        line-height: 1.4;
                        overflow-wrap: break-word;
                        padding: 9px 6px;
                        text-align: center;
                        vertical-align: middle;
                        word-break: normal;
                    }
                    .individual-schedule-table thead th {
                        font-size: 13px;
                        font-weight: 700;
                    }
                    .individual-schedule-table .individual-period-heading {
                        line-height: 1.1;
                        text-align: center;
                    }
                    .individual-schedule-table .individual-period-column { width: 7%; }
                    .individual-schedule-table .individual-time-column { width: 16%; }
                    .individual-schedule-table .individual-day-column { width: 12.833%; }
                    .individual-schedule-table .individual-period-cell { white-space: nowrap; }
                    .individual-schedule-table .individual-time-cell { white-space: nowrap; }
                    .individual-schedule-table .individual-period-row { height: 120px; }
                    .individual-schedule-table .individual-break-row { height: 48px; }
                    .individual-schedule-entry {
                        align-items: center;
                        display: flex;
                        flex-direction: column;
                        gap: 4px;
                        line-height: 1.25;
                        text-align: center;
                    }
                    .individual-schedule-entry strong {
                        font-size: 14px;
                        letter-spacing: 0.02em;
                    }
                    .individual-schedule-entry span { font-size: 12px; }
                    .individual-schedule-entry small { font-size: 10px; }
                    .individual-activity-cell,
                    .individual-break-row td,
                    .individual-break-row th {
                        background: #f1f5f9;
                        font-weight: 700;
                    }
                    .individual-activity-cell {
                        font-size: 11px;
                        line-height: 1.2;
                        overflow-wrap: break-word;
                        word-break: normal;
                    }
                    .individual-schedule-empty {
                        background: #fff;
                        margin: 0 auto;
                        max-width: 1400px;
                        padding: 24px;
                        width: 100%;
                    }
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
                        min-height: 0 !important;
                        page: jadwal-induk;
                        zoom: 1;
                    }
                    .assignment-paper {
                        height: auto !important;
                        min-height: 0 !important;
                        page: kode-guru;
                        zoom: 0.95;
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
                        display: flex !important;
                        flex-direction: column !important;
                        height: auto !important;
                        overflow: visible !important;
                        width: 100% !important;
                    }
                    .assignment-content {
                        display: block !important;
                        height: auto !important;
                        min-height: 0 !important;
                    }
                    .timetable-table-scroll, .assignment-table-scroll {
                        display: flex !important;
                        flex: none !important;
                        min-height: 0;
                    }
                    .timetable, .assignments-table {
                        height: auto !important;
                        flex: none !important;
                    }
                    .assignment-table-scroll {
                        display: block !important;
                        flex: none !important;
                        min-height: 0 !important;
                    }
                    .assignment-table-scroll .assignments-table {
                        height: auto !important;
                        flex: none !important;
                    }
                    .timetable-footer, .assignment-footer { margin-top: 0; }
                    .timetable-content .page-footer {
                        display: block;
                        margin-top: 3mm;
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
                    .timetable { font-size: 7.2pt !important; }
                    .timetable col.day-column { width: 6mm !important; }
                    .timetable col.time-column { width: 18mm !important; }
                    .timetable col.period-column { width: 8mm !important; }
                    .timetable col.class-column { width: auto !important; }
                    .timetable {
                        table-layout: fixed !important;
                    }
                    .timetable th, .timetable td {
                        line-height: 1 !important;
                        padding: 0.25mm !important;
                    }
                    .timetable tbody td {
                        line-height: 1 !important;
                        padding: 0 0.25mm !important;
                    }
                    .timetable tbody tr:not(.activity-row) { height: 3.3mm !important; }
                    .timetable tbody tr.activity-row { height: 2.4mm !important; }
                    .timetable .time-cell { white-space: nowrap !important; }
                    .timetable th, .timetable td { font-size: 7.6pt !important; }
                    .timetable .period-heading {
                        line-height: 1.05 !important;
                        text-align: center !important;
                        white-space: normal !important;
                    }
                    .timetable .day-heading, .timetable .day-name {
                        transform: rotate(180deg);
                        writing-mode: vertical-rl !important;
                    }
                    .timetable .class-heading { font-size: 6pt !important; }
                    .subject-abbreviation, .teacher-code { font-size: 6.1pt !important; line-height: 1 !important; }
                    .subject-cell { padding: 0 0.25mm !important; }
                    .activity-row td {
                        font-size: 6pt !important;
                        line-height: 1 !important;
                        padding: 0 0.3mm !important;
                    }
                    .timetable-footer-row { gap: 2mm; }
                    .timetable-note {
                        align-self: flex-start !important;
                        font-size: 8pt !important;
                        line-height: 1.25 !important;
                        margin: 0 !important;
                        max-width: 72% !important;
                        padding: 0 !important;
                        vertical-align: top !important;
                    }
                    .signature { flex-basis: 44mm; font-size: 5.4pt !important; gap: 0.5mm; }
                    .timetable-footer .signature strong {
                        height: 22px;
                        margin-top: 10mm;
                    }
                    .assignments-table { font-size: ${I+1.6}pt !important; }
                    .assignments-table th, .assignments-table td {
                        font-size: ${I+1.6}pt !important;
                        line-height: 1.25 !important;
                        padding: ${T>40?"0.55mm":T>25?"0.9mm":"1.1mm"} !important;
                    }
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
                    .assignment-footer .signature strong {
                        height: auto;
                        line-height: 1.2;
                        margin-top: 12mm;
                    }
                    .assignment-footer {
                        clear: both;
                        display: flex !important;
                        flex: none !important;
                        justify-content: flex-end;
                        margin-top: 6mm !important;
                        padding-top: 0;
                        position: static !important;
                        width: 100%;
                    }
                    .assignment-footer .signature { margin-left: auto; }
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
                    .timetable-induk,
                    .timetable-induk * {
                        font-family: Arial, Helvetica, sans-serif !important;
                    }
                    .timetable-induk .print-title h1,
                    .timetable-induk .print-title h2 {
                        font-weight: 700 !important;
                    }
                    .timetable-induk .timetable thead th,
                    .timetable-induk .timetable .class-heading {
                        font-size: 7.2pt !important;
                        font-weight: 700 !important;
                    }
                    .timetable-induk .timetable {
                        box-sizing: border-box !important;
                        table-layout: fixed !important;
                        width: 100% !important;
                    }
                    .timetable-induk .timetable th,
                    .timetable-induk .timetable td {
                        box-sizing: border-box !important;
                        overflow: hidden !important;
                    }
                    .timetable-induk .timetable col.day-column { width: 5mm !important; }
                    .timetable-induk .timetable col.time-column { width: 14mm !important; }
                    .timetable-induk .timetable col.period-column { width: 7mm !important; }
                    .timetable-induk .timetable .class-heading {
                        font-size: 5.6pt !important;
                        line-height: 1.05 !important;
                        overflow-wrap: break-word !important;
                        padding: 0.8mm 0.4mm !important;
                        white-space: normal !important;
                        word-break: keep-all !important;
                    }
                    .timetable-induk .timetable .class-heading span {
                        display: block !important;
                    }
                    .timetable-induk .subject-abbreviation,
                    .timetable-induk .teacher-code {
                        font-size: 6.1pt !important;
                        font-weight: 700 !important;
                    }
                    .timetable-induk .subject-abbreviation {
                        font-size: 5.6pt !important;
                        line-height: 1.05 !important;
                        overflow: hidden !important;
                        padding: 0.4mm 0.3mm !important;
                        word-break: break-word !important;
                    }
                    .timetable-induk .subject-cell {
                        overflow: hidden !important;
                        padding: 0.4mm 0.3mm !important;
                    }
                    .timetable-induk .activity-row td {
                        font-size: 7.2pt !important;
                        font-weight: 700 !important;
                    }
                    .timetable-induk .timetable-note,
                    .timetable-induk .signature,
                    .timetable-induk .signature strong {
                        font-family: Arial, Helvetica, sans-serif !important;
                    }
                    .timetable-induk .timetable-note {
                        font-size: 9.5pt !important;
                        font-weight: 600 !important;
                        line-height: 1.3 !important;
                    }
                    .timetable-induk .signature {
                        font-size: 5.4pt !important;
                    }
                    .mode-timetable .timetable-paper { break-after: auto; page-break-after: auto; }
                    .mode-timetable .timetable-table-scroll {
                        display: block !important;
                        flex: none !important;
                        min-height: 0 !important;
                    }
                    .mode-timetable .timetable {
                        flex: none !important;
                        height: auto !important;
                    }
                    .mode-timetable .timetable-footer {
                        break-inside: avoid !important;
                        margin-top: 2mm !important;
                        page-break-inside: avoid !important;
                        position: static !important;
                    }
                    .mode-timetable .timetable-footer-row {
                        align-items: flex-start !important;
                        display: flex !important;
                        gap: 6mm !important;
                        justify-content: space-between !important;
                        position: static !important;
                    }
                    .mode-timetable .timetable-footer .signature {
                        break-inside: avoid !important;
                        page-break-inside: avoid !important;
                        position: static !important;
                    }
                    .mode-timetable .timetable-footer .signature strong {
                        height: auto !important;
                        margin-top: 0 !important;
                    }
                    .mode-timetable .timetable-signature-spacer {
                        display: block !important;
                        height: 10mm !important;
                    }
                    .mode-assignments .assignment-paper {
                        break-after: auto !important;
                        break-before: auto !important;
                        break-inside: auto !important;
                        page: kode-guru !important;
                        page-break-after: auto !important;
                        page-break-before: auto !important;
                        page-break-inside: auto !important;
                    }
                    .mode-all .second-print-page { break-before: page; page-break-before: always; }
                    .print-table { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                    .mode-class-timetables .class-schedule-sheet {
                        break-inside: avoid !important;
                        box-shadow: none !important;
                        margin: 0 !important;
                        page: jadwal-kelas;
                        page-break-inside: avoid !important;
                    }
                    .mode-class-timetables .class-schedule-sheet:not(:last-child) {
                        break-after: page;
                        page-break-after: always;
                    }
                    .mode-teacher-timetables .teacher-schedule-sheet {
                        break-inside: avoid !important;
                        box-shadow: none !important;
                        margin: 0 !important;
                        page: jadwal-guru;
                        page-break-inside: avoid !important;
                    }
                    .mode-teacher-timetables .teacher-schedule-sheet:not(:last-child) {
                        break-after: page;
                        page-break-after: always;
                    }
                    .individual-schedule-sheet,
                    .individual-schedule-sheet * {
                        color: #000000 !important;
                        opacity: 1 !important;
                        -webkit-print-color-adjust: exact;
                        print-color-adjust: exact;
                    }
                    .individual-schedule-sheet {
                        background: #fff !important;
                        border: 0 !important;
                        border-radius: 0 !important;
                        box-shadow: none !important;
                        box-sizing: border-box !important;
                        height: 325mm !important;
                        max-width: none !important;
                        overflow: visible !important;
                        padding: 0 !important;
                        width: 100% !important;
                        min-height: 325mm !important;
                        zoom: 0.94;
                    }
                    .individual-schedule-content {
                        display: flex !important;
                        flex-direction: column !important;
                        height: 100% !important;
                        padding: 4mm !important;
                    }
                    .individual-schedule-heading {
                        flex: 0 0 auto;
                        text-align: center;
                    }
                    .individual-schedule-table-wrap {
                        display: flex;
                        flex: 1 1 auto;
                        min-height: 0;
                    }
                    .individual-schedule-table { height: 100%; }
                    .teacher-schedule-cards {
                        display: grid;
                        flex: 1 1 auto;
                        gap: 4mm;
                        grid-template-rows: minmax(0, 1fr);
                        height: 100%;
                        min-height: 0;
                    }
                    .two-teachers-per-page .teacher-schedule-cards {
                        grid-template-rows: repeat(2, minmax(0, 1fr));
                    }
                    .two-teachers-per-page .individual-schedule-table thead tr { height: 5mm; }
                    .two-teachers-per-page .individual-schedule-table .individual-period-row {
                        height: 12mm !important;
                    }
                    .two-teachers-per-page .individual-schedule-table .individual-break-row {
                        height: 6mm !important;
                    }
                    .two-teachers-per-page .teacher-schedule-card { padding: 2mm !important; }
                    .two-teachers-per-page .individual-schedule-heading { margin-bottom: 1mm; }
                    .two-teachers-per-page .individual-schedule-heading h1 { font-size: 12pt; }
                    .two-teachers-per-page .individual-schedule-heading h2 { font-size: 8.5pt; }
                    .two-teachers-per-page .individual-schedule-meta {
                        font-size: 8pt;
                        gap: 1mm 3mm;
                        margin-top: 1mm;
                    }
                    .two-teachers-per-page .individual-schedule-meta strong { font-size: 10pt; }
                    .two-teachers-per-page .individual-schedule-table thead th {
                        font-size: 9pt;
                        padding: 0.6mm;
                    }
                    .two-teachers-per-page .individual-schedule-table th,
                    .two-teachers-per-page .individual-schedule-table td {
                        font-size: 9pt;
                        padding: 0.6mm;
                    }
                    .two-teachers-per-page .individual-schedule-entry { gap: 0.5mm; }
                    .two-teachers-per-page .individual-schedule-entry strong { font-size: 9.5pt; }
                    .two-teachers-per-page .individual-schedule-entry span { font-size: 7pt; }
                    .two-teachers-per-page .individual-activity-cell { font-size: 8pt; }
                    .individual-schedule-card {
                        border: 1px solid #000 !important;
                        break-inside: avoid;
                        display: flex;
                        flex-direction: column;
                        height: 100%;
                        min-height: 0;
                        padding: 3mm !important;
                    }
                    .individual-schedule-heading { margin-bottom: 3mm; }
                    .individual-schedule-heading h1 { font-size: 14pt; margin-bottom: 1mm; }
                    .individual-schedule-heading h2 { font-size: 10pt; margin: 0.5mm 0; }
                    .individual-schedule-meta { font-size: 9pt; gap: 2mm 5mm; margin-top: 2mm; }
                    .individual-schedule-meta strong { font-size: 12pt; }
                    .individual-schedule-meta {
                        align-items: center;
                        display: flex;
                        flex-wrap: wrap;
                        justify-content: center;
                    }
                    .individual-schedule-meta > * + *::before {
                        content: '|';
                        margin-right: 2mm;
                    }
                    .individual-schedule-table { font-size: 10pt; }
                    .individual-schedule-table thead tr { height: 7mm; }
                    .individual-schedule-table thead th {
                        font-size: 11pt;
                        line-height: 1.1;
                        padding: 2.2mm 1mm;
                    }
                    .individual-schedule-table .individual-period-heading {
                        line-height: 1.1;
                        text-align: center;
                    }
                    .individual-schedule-table th,
                    .individual-schedule-table td {
                        border-color: #000000 !important;
                        font-size: 10pt;
                        line-height: 1.25;
                        overflow-wrap: break-word;
                        padding: 2.2mm 1mm;
                        word-break: normal;
                    }
                    .individual-schedule-table .individual-period-row { height: 27mm !important; }
                    .individual-schedule-table .individual-break-row { height: 9mm !important; }
                    .individual-schedule-table .individual-period-column { width: 7%; }
                    .individual-schedule-table .individual-time-column { width: 16%; }
                    .individual-schedule-table .individual-day-column { width: 12.833%; }
                    .individual-schedule-entry {
                        align-items: center;
                        display: flex;
                        flex-direction: column;
                        gap: 1.2mm;
                        line-height: 1.15;
                        text-align: center;
                    }
                    .individual-schedule-entry strong { font-size: 11pt; }
                    .individual-schedule-entry span {
                        font-size: 8.5pt;
                        line-height: 1.2;
                        overflow-wrap: break-word;
                        word-break: normal;
                    }
                    .individual-schedule-entry small { font-size: 7pt; }
                    .individual-activity-cell,
                    .individual-break-row td,
                    .individual-break-row th { background: #f8f8f8 !important; }
                    .individual-activity-cell {
                        font-size: 8pt;
                        line-height: 1.1;
                        overflow-wrap: break-word;
                        word-break: normal;
                    }
                    .individual-schedule-empty { display: none !important; }
                }
                @media screen {
                    .mode-all-teachers-recap .weekly-recap-table-wrap {
                        max-width: 100%;
                        overflow: auto;
                        width: 100%;
                    }
                    .mode-all-teachers-recap .weekly-recap-table {
                        font-size: 8px;
                        min-width: 1500px;
                        table-layout: fixed;
                        width: 100%;
                    }
                    .mode-all-teachers-recap .weekly-recap-table th,
                    .mode-all-teachers-recap .weekly-recap-table td {
                        font-size: 8px;
                        line-height: 1.05;
                        padding: 2px;
                    }
                    .mode-all-teachers-recap .weekly-recap-number-column { width: 34px; }
                    .mode-all-teachers-recap .weekly-recap-code-column { width: 70px; }
                    .mode-all-teachers-recap .weekly-recap-name-column { width: 150px; }
                    .mode-all-teachers-recap .weekly-recap-total-column { width: 55px; }
                    .mode-all-teachers-recap .weekly-recap-slot-column { width: 24px; }
                    .mode-all-teachers-recap .weekly-recap-filled {
                        background: #f1f5f9;
                        color: #0f172a;
                        font-weight: 700;
                    }
                    .mode-all-teachers-recap .weekly-recap-empty {
                        background: #fff;
                    }
                    .mode-all-teachers-recap .weekly-recap-footer {
                        display: flex;
                        justify-content: flex-end;
                        margin-top: 18px;
                    }
                }
                @media print {
                    .mode-all-teachers-recap .weekly-recap-sheet {
                        page: kode-guru;
                        padding: 0 !important;
                    }
                    .mode-all-teachers-recap .weekly-recap-title {
                        margin-bottom: 2mm;
                    }
                    .mode-all-teachers-recap .weekly-recap-table-wrap {
                        overflow: visible !important;
                        width: 100% !important;
                    }
                    .mode-all-teachers-recap .weekly-recap-table {
                        font-size: 5pt !important;
                        table-layout: fixed !important;
                        width: 100% !important;
                    }
                    .mode-all-teachers-recap .weekly-recap-table th,
                    .mode-all-teachers-recap .weekly-recap-table td {
                        font-size: 5pt !important;
                        line-height: 1 !important;
                        padding: 0.15mm !important;
                    }
                    .mode-all-teachers-recap .weekly-recap-number-column { width: 6mm !important; }
                    .mode-all-teachers-recap .weekly-recap-code-column { width: 13mm !important; }
                    .mode-all-teachers-recap .weekly-recap-name-column { width: 32mm !important; }
                    .mode-all-teachers-recap .weekly-recap-total-column { width: 10mm !important; }
                    .mode-all-teachers-recap .weekly-recap-slot-column { width: auto !important; }
                    .mode-all-teachers-recap .weekly-recap-filled {
                        background: #f1f5f9 !important;
                        color: #000 !important;
                        font-weight: 700;
                        -webkit-print-color-adjust: exact;
                        print-color-adjust: exact;
                    }
                    .mode-all-teachers-recap .weekly-recap-empty {
                        background: #fff !important;
                    }
                    .mode-all-teachers-recap .weekly-recap-footer {
                        display: flex;
                        justify-content: flex-end;
                        margin-top: 3mm;
                    }
                    .mode-all-teachers-recap .weekly-recap-empty-row th,
                    .mode-all-teachers-recap .weekly-recap-empty-row td {
                        background: #fafafa !important;
                        font-weight: 700;
                    }
                }
                @media screen {
                    .assignment-task-table.assignments-table {
                        table-layout: fixed !important;
                        width: 100% !important;
                    }
                    .assignment-task-table.assignments-table col.number-column { width: 2.5% !important; }
                    .assignment-task-table.assignments-table col.teacher-column { width: 17% !important; }
                    .assignment-task-table.assignments-table col.code-column { width: 3.5% !important; }
                    .assignment-task-table.assignments-table col.subject-column { width: 18% !important; }
                    .assignment-task-table.assignments-table col.class-jp-column { width: 2.97% !important; }
                    .assignment-task-table.assignments-table col.sum-column { width: 4% !important; }
                    .assignment-task-table.assignments-table col.teacher-total-column { width: 4.5% !important; }
                    .assignment-task-table thead th {
                        text-align: center !important;
                        vertical-align: middle !important;
                    }
                    .assignment-task-table .class-heading {
                        font-size: 0.95em !important;
                        line-height: 1.1 !important;
                        padding: 1px 0.5px !important;
                        white-space: normal !important;
                        word-break: normal !important;
                        overflow-wrap: normal !important;
                    }
                    .assignment-task-table .class-heading span,
                    .assignment-task-table .assignment-two-line-heading span {
                        display: block;
                    }
                    .assignment-task-table .class-heading span {
                        white-space: nowrap !important;
                    }
                    .assignment-task-table .teacher-name-cell,
                    .assignment-task-table .assignment-subject-cell {
                        overflow-wrap: anywhere;
                        white-space: normal;
                        word-break: normal;
                    }
                    .assignment-task-table .teacher-name-cell,
                    .assignment-task-table .assignment-subject-cell,
                    .assignment-task-table .numeric-cell,
                    .assignment-task-table .teacher-code-cell,
                    .assignment-task-table .number-cell {
                        font-size: 1.08em !important;
                    }
                    .assignment-task-table .numeric-cell,
                    .assignment-task-table .teacher-code-cell,
                    .assignment-task-table .number-cell {
                        text-align: center !important;
                        vertical-align: middle !important;
                    }
                    .assignment-task-table tbody td {
                        vertical-align: middle;
                    }
                }
                @media print {
                    .assignment-task-table.assignments-table {
                        table-layout: fixed !important;
                        width: 100% !important;
                    }
                    .assignment-task-table.assignments-table col.number-column { width: 2.5% !important; }
                    .assignment-task-table.assignments-table col.teacher-column { width: 17% !important; }
                    .assignment-task-table.assignments-table col.code-column { width: 3.5% !important; }
                    .assignment-task-table.assignments-table col.subject-column { width: 18% !important; }
                    .assignment-task-table.assignments-table col.class-jp-column { width: 2.97% !important; }
                    .assignment-task-table.assignments-table col.sum-column { width: 4% !important; }
                    .assignment-task-table.assignments-table col.teacher-total-column { width: 4.5% !important; }
                    .assignment-task-table thead th {
                        text-align: center !important;
                        vertical-align: middle !important;
                    }
                    .assignment-task-table.assignments-table tbody tr {
                        height: auto !important;
                        max-height: 5.1mm !important;
                        min-height: 0 !important;
                    }
                    .assignment-task-table.assignments-table tbody td {
                        font-size: 6.2pt !important;
                        line-height: 1.07 !important;
                        padding: 0.68mm 1mm !important;
                        vertical-align: middle !important;
                    }
                    .assignment-task-table.assignments-table thead th {
                        font-size: 6pt !important;
                        line-height: 1.05 !important;
                        padding: 0.9mm 0.8mm !important;
                    }
                    .assignment-task-table .class-heading {
                        font-size: 0.95em !important;
                        line-height: 1.1 !important;
                        padding: 1px 0.5px !important;
                        white-space: normal !important;
                        word-break: normal !important;
                        overflow-wrap: normal !important;
                    }
                    .assignment-task-table .class-heading span,
                    .assignment-task-table .assignment-two-line-heading span {
                        display: block;
                    }
                    .assignment-task-table .class-heading span {
                        white-space: nowrap !important;
                    }
                    .assignment-task-table .teacher-name-cell,
                    .assignment-task-table .assignment-subject-cell {
                        overflow-wrap: anywhere;
                        white-space: normal;
                        word-break: normal;
                    }
                    .assignment-task-table .teacher-name-cell {
                        font-size: 5.2pt !important;
                        line-height: 1.02 !important;
                        overflow: hidden !important;
                        padding: 0.4mm 1mm !important;
                        text-overflow: ellipsis !important;
                        white-space: nowrap !important;
                    }
                    .assignment-task-table .assignment-subject-cell {
                        font-size: 5.2pt !important;
                        line-height: 1.02 !important;
                        overflow: visible !important;
                        overflow-wrap: break-word !important;
                        padding: 0.4mm 1mm !important;
                        text-overflow: clip !important;
                        white-space: normal !important;
                        word-break: break-word !important;
                    }
                    .assignment-task-table .numeric-cell,
                    .assignment-task-table .teacher-code-cell,
                    .assignment-task-table .number-cell {
                        font-size: 1.08em !important;
                    }
                    .assignment-task-table .numeric-cell,
                    .assignment-task-table .teacher-code-cell,
                    .assignment-task-table .number-cell {
                        text-align: center !important;
                        vertical-align: middle !important;
                    }
                    .mode-assignments .print-title {
                        margin-bottom: 3mm !important;
                    }
                    .mode-assignments .print-title h1 {
                        font-size: 10pt !important;
                    }
                    .mode-assignments .print-title h2 {
                        font-size: 9pt !important;
                    }
                    .mode-assignments .assignment-footer {
                        break-inside: avoid !important;
                        margin-top: 2mm !important;
                        page-break-inside: avoid !important;
                        page-break-before: auto !important;
                    }
                    .mode-assignments .assignment-footer .signature strong {
                        height: auto !important;
                        margin-top: 0 !important;
                    }
                    .mode-assignments .assignment-signature-spacer {
                        display: block !important;
                        height: 10mm !important;
                    }
                    .assignment-task-table tbody td {
                        vertical-align: middle;
                    }
                }
            `}),i&&e.jsxs("aside",{className:"draft-preview-banner",role:"status","aria-live":"polite",children:[e.jsx("strong",{children:i.status==="draft"?`PRATINJAU DRAFT v${i.version} · BELUM DIPUBLIKASIKAN`:`JADWAL TERBIT v${i.version}`}),e.jsxs("span",{children:[i.placed_blocks," blok terjadwal"]}),e.jsxs("span",{children:[i.unplaced_cards," kartu belum ditempatkan"]}),e.jsx("span",{children:"Data diperbarui otomatis setelah draft tersimpan."})]}),e.jsx(de,{mode:p,onModeChange:c,tahunAjaran:t,classes:k,teachers:_,selectedClassId:h,onSelectedClassChange:b,selectedTeacherId:v,onSelectedTeacherChange:M,teachersPerPage:U,onTeachersPerPageChange:O}),e.jsxs("div",{className:"paper-stack",children:[(p==="all"||p==="timetable")&&e.jsx(te,{classes:k,scheduleGrid:A,denseClassLayout:N}),(p==="all"||p==="assignments")&&e.jsx(ae,{classes:k,guruGroups:l,totalJpPerKelas:d,totalJpKeseluruhan:o,scheduleGrid:A,rowCount:T,assignmentFontSize:I,isSecondPage:p==="all"}),p==="class-timetables"&&e.jsx(se,{classes:k,schedules:m,selectedClassId:h,scheduleGrid:A}),p==="teacher-timetables"&&e.jsx(me,{teachers:_,selectedTeacherId:v,teachersPerPage:U,scheduleGrid:A}),p==="all-teachers-recap"&&e.jsx(oe,{teachers:_,scheduleGrid:A})]})]})}export{ue as default};
