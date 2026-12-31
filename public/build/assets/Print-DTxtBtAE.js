import{r as x,c as O,j as e,H as W}from"./app-CwUl5mXg.js";import{a as G}from"./timetableClassSorting-CyBxGdmO.js";const b=[{value:"senin",label:"Senin",periods:9},{value:"selasa",label:"Selasa",periods:9},{value:"rabu",label:"Rabu",periods:9},{value:"kamis",label:"Kamis",periods:9},{value:"jumat",label:"Jumat",periods:5},{value:"sabtu",label:"Sabtu",periods:9}],L=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-10.40","10.40-11.20","11.20-12.00","12.30-13.10","13.10-13.45"],J=["07.00-07.40","07.40-08.20","08.20-09.00","09.00-09.40","10.00-11.00"],Q={senin:[[2,4],[5,7],[8,9]],selasa:[[1,4],[5,7],[8,9]],rabu:[[1,4],[5,7],[8,9]],kamis:[[1,4],[5,7],[8,9]],jumat:[[1,4],[5,5]],sabtu:[[2,4],[5,7],[8,9]]},X=[{code:"PAIBP",abbreviation:"PAIBP",names:["pendidikan agama islam","pendidikan agama dan budi pekerti","paibp"]},{code:"BTQ",abbreviation:"BTQ",names:["baca tulis","btq"]},{code:"NAHWU",abbreviation:"NAHWU",names:["nahwu"]},{code:"FIQIH",abbreviation:"FIQIH",names:["fiqih","fikih"]},{code:"NU",abbreviation:"NU",names:["ke nu an","aswaja"]},{code:"PNCSL",abbreviation:"PNCSL",names:["pendidikan pancasila"]},{code:"BIND",abbreviation:"B.IND",names:["bahasa indonesia"]},{code:"BING",abbreviation:"B.ING",names:["bahasa inggris"]},{code:"BJW",abbreviation:"B.JW",names:["bahasa jawa"]},{code:"MTK",abbreviation:"MTK",names:["matematika"]},{code:"SJRH",abbreviation:"SJRH",names:["sejarah"]},{code:"PJOK",abbreviation:"PJOK",names:["jasmani","pjok","olahraga dan kesehatan"]},{code:"SRUPA",abbreviation:"S.RUPA",names:["seni rupa"]},{code:"BK",abbreviation:"BK",names:["bimbingan","bk"]},{code:"INFOR",abbreviation:"INFOR",names:["informatika"]},{code:"KKA",abbreviation:"KKA",names:["koding","kka"]},{code:"PIPAS",abbreviation:"PIPAS",names:["pipas","projek ilmu"]},{code:"DDAKL",abbreviation:"DDAKL",names:["dasar dasar akl","akuntansi dan keuangan lembaga"]},{code:"DDTF",abbreviation:"DDTF",names:["dasar dasar teknologi farmasi","dasar dasar teknik fabrikasi"]},{code:"DDTO",abbreviation:"DDTO",names:["dasar dasar teknik otomotif"]},{code:"AK",abbreviation:"AK",names:["akuntansi"]},{code:"BISDIG",abbreviation:"BISDIG",names:["bisnis digital"]},{code:"FI",abbreviation:"FI",names:["farmasi industri"]},{code:"LFARM",abbreviation:"L.FARM",names:["layanan farmasi"]},{code:"TKR",abbreviation:"TKR",names:["teknik kendaraan ringan"]},{code:"TSM",abbreviation:"TSM",names:["teknik sepeda motor"]},{code:"TLAS",abbreviation:"T.LAS",names:["teknik pengelasan"]},{code:"KIK",abbreviation:"KIK",names:["kreativitas inovasi","kik","kimia industri"]}],H=[{value:"all",label:"Semua (Induk + Kode Guru)"},{value:"timetable",label:"Jadwal Induk Saja"},{value:"assignments",label:"Daftar Kode Guru Saja"},{value:"class-timetables",label:"Jadwal per Kelas"},{value:"teacher-timetables",label:"Jadwal per Guru"},{value:"all-teachers-recap",label:"Rekap Semua Guru (1 Minggu)"}];function z(t){return String(t??"").normalize("NFD").replace(/[\u0300-\u036f]/g,"").toLowerCase().replace(/[^a-z0-9]+/g," ").trim()}function U(t){return z(t).replace(/\s/g,"").toUpperCase()}function E(t){const n=U(t?.kode_mapel),r=z(t?.nama_mapel),d=X.find(m=>U(m.code)===n||m.names.some(c=>r.includes(z(c))));if(d)return d.abbreviation;const a=String(t?.singkatan??"").trim();return a?a.toUpperCase():n&&n.length<=8?n:r.split(" ").filter(Boolean).map(m=>m[0]).join("").slice(0,5).toUpperCase()||"—"}function M(t){return t==="ganjil"?"GANJIL":t==="genap"?"GENAP":"—"}function j(t,n,r){return`${String(t).toLowerCase()}:${n}:${r}`}function _(t){return t?.id!==null&&t?.id!==void 0&&Number(t.id)>=0?String(t.id):`name:${z(t?.nama_lengkap)}`}function q(t){return Number(t.id)<0?`name:${z(t.nama_lengkap)}`:String(t.id)}function Y(t){const n=String(t.hari??"").toLowerCase(),r=Number(t.jam_ke_mulai),d=r+(Number(t.jumlah_jp)||1)-1,a=n==="jumat"?5:9,m=Q[n];if(!m||r<1||d>a)return[];const c=[];let l=r;for(;l<=d;){const s=m.find(([p,o])=>l>=p&&l<=o);if(!s)return[];const i=Math.min(s[1],d);c.push({start:l,end:i,periods:Array.from({length:i-l+1},(p,o)=>l+o)}),l=i+1}return c}function R(t,n=r=>r.kelas_id){const r=new Map,d=[],a=new Set;t.forEach(s=>{const i=String(s.hari??"").toLowerCase(),p=Y(s),o=["senin","sabtu"].includes(i)&&Number(s.jam_ke_mulai)===1;!p.length||o||(a.add(s.id),p.forEach(h=>{d.push({schedule:s,segment:h}),h.periods.forEach(g=>{const v=j(i,n(s),g);r.set(v,[...r.get(v)??[],s])})}))});const m=new Map,c=new Set,l=new Map;return d.forEach(({schedule:s,segment:i})=>{if(i.periods.some(h=>(r.get(j(s.hari,n(s),h))??[]).length>1))return;const o=j(s.hari,n(s),i.start);m.set(o,{schedule:s,rowSpan:i.periods.length,endsDay:i.end===(String(s.hari).toLowerCase()==="jumat"?5:9)}),i.periods.forEach(h=>{const g=j(s.hari,n(s),h);l.set(g,new Set([...l.get(g)??[],s.id])),h!==i.start&&c.add(g)})}),{occupants:r,mergedStarts:m,mergedCovered:c,mergedSchedulesBySlot:l,unmappedSchedules:t.filter(s=>!a.has(s.id))}}function K(t,n,r="",d=""){return{key:t,type:"activity",activity:n,time:r,period:d}}function Z(t){const n=[],r=t.value==="jumat"?J:L,d={senin:"UPACARA/PEMBINAAN KESISWAAN&BK/APEL/PEMBINAAN KESISWAAN&BK",sabtu:"SABTU SEHAT/MUJAHADAH"};for(let a=1;a<=t.periods;a+=1){const m=r[a-1];a===1&&d[t.value]?n.push(K(`opening-${t.value}`,d[t.value],m,a)):n.push({key:`period-${a}`,type:"period",period:a,time:m}),a===4&&n.push(K("duha","SHOLAT DUHA BERJAMAAH / ISTIRAHAT","09.40-10.00")),a===7&&t.value!=="jumat"&&n.push(K("dzuhur","SHOLAT DZUHUR BERJAMAAH","12.00-12.30"))}return n}function V({schedule:t}){return e.jsx("strong",{className:"teacher-code",children:t.guru?.kode_guru||"—"})}function D({count:t}){return e.jsxs("div",{className:"schedule-conflict-indicator",role:"alert",children:["KONFLIK",e.jsxs("span",{children:[t," jadwal"]})]})}function C({schedules:t}){return t.length>1?e.jsx(D,{count:t.length}):e.jsx("div",{className:"schedule-cell-content",children:t.map(n=>e.jsxs("div",{className:"schedule-entry",children:[e.jsx("strong",{className:"subject-abbreviation",children:E(n.mataPelajaran)}),e.jsx(V,{schedule:n})]},n.id))})}function B({classes:t,placeholder:n="KELAS"}){return t.length?t.map(r=>{const d=r.nama_kelas.match(/^(XII|XI|X)\s+(.+)$/);return e.jsx("th",{className:"class-heading",children:d?e.jsxs(e.Fragment,{children:[e.jsx("span",{children:d[1]}),e.jsx("span",{children:d[2]})]}):r.nama_kelas},r.id)}):e.jsx("th",{className:"class-heading",children:n})}function ee({classes:t,scheduleGrid:n,denseClassLayout:r}){const d=t.length||1;return e.jsx("section",{className:"print-paper timetable-paper timetable-induk",children:e.jsxs("div",{className:"paper-content timetable-content",children:[e.jsxs("header",{className:"print-title",children:[e.jsxs("h1",{children:["JADWAL MATA PELAJARAN SEMESTER ",M(n.semester)]}),e.jsxs("h2",{children:["TAHUN AJARAN ",n.tahunAjaran?.nama_tahun??"—"]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsx("div",{className:"timetable-table-scroll",children:e.jsxs("table",{className:`print-table timetable${r?" timetable-dense":""}`,children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"day-column"}),e.jsx("col",{className:"time-column"}),e.jsx("col",{className:"period-column"}),(t.length?t:[{id:"empty"}]).map(a=>e.jsx("col",{className:"class-column"},a.id))]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{className:"day-heading",children:"HARI"}),e.jsx("th",{children:"WAKTU"}),e.jsxs("th",{className:"period-heading",children:["JAM",e.jsx("br",{}),"KE-"]}),e.jsx(B,{classes:t})]})}),e.jsx("tbody",{children:b.map(a=>{const m=Z(a);return m.map((c,l)=>e.jsxs("tr",{className:[l===m.length-1?"day-end":"",c.type==="activity"?"activity-row":""].filter(Boolean).join(" "),children:[l===0&&e.jsx("th",{className:"day-name",rowSpan:m.length,children:a.label}),e.jsx("td",{className:"time-cell",children:c.time}),e.jsx("td",{className:"period-cell",children:c.period}),c.type==="activity"?e.jsx("td",{className:"activity-cell",colSpan:d,children:c.activity}):(t.length?t:[{id:"empty"}]).map(s=>{const i=j(a.value,s.id,c.period);if(n.mergedCovered.has(i))return null;const p=n.mergedStarts.get(i);if(p)return e.jsx("td",{className:`subject-cell${p.endsDay?" day-end-cell":""}`,rowSpan:p.rowSpan,children:e.jsx(C,{schedules:[p.schedule]})},s.id);const o=(n.occupants.get(i)??[]).filter(h=>!n.mergedSchedulesBySlot.get(i)?.has(h.id));return e.jsx("td",{className:"subject-cell",children:o.length?e.jsx(C,{schedules:o}):null},s.id)})]},`${a.value}-${c.key}`))})})]})}),e.jsxs("footer",{className:"page-footer timetable-footer",children:[n.unmappedSchedules.length>0&&e.jsxs("p",{className:"unmapped-note",children:["Jadwal di luar kisi:"," ",n.unmappedSchedules.map(a=>`${a.hari} ${a.kelas} ${a.jam_mulai}-${a.jam_selesai} ${E(a.mataPelajaran)} ${a.guru?.kode_guru||""}`).join("; ")]}),e.jsxs("div",{className:"timetable-footer-row",children:[e.jsx("p",{className:"timetable-note",children:"NB: Melaksanakan sholat Duha 15 menit di mushola pada jam sebelum istirahat dan didampingi oleh guru mapel jam ke-4."}),e.jsxs("div",{className:"signature",children:[e.jsxs("span",{children:["Kesugihan, ",n.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("span",{className:"timetable-signature-spacer","aria-hidden":"true"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})]})]})]})})}function te({classes:t,guruGroups:n,totalJpPerKelas:r,totalJpKeseluruhan:d,scheduleGrid:a,rowCount:m,assignmentFontSize:c,isSecondPage:l}){const s=t.length||1;return e.jsx("section",{className:`print-paper assignment-paper kode-guru${l?" second-print-page":""}`,children:e.jsxs("div",{className:"paper-content assignment-content",children:[e.jsxs("header",{className:"print-title",children:[e.jsx("h1",{children:"PEMBAGIAN TUGAS MENGAJAR & DAFTAR KODE GURU"}),e.jsxs("h2",{children:["SEMESTER ",M(a.semester)," ","TAHUN AJARAN ",a.tahunAjaran?.nama_tahun??"—"]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsx("div",{className:"assignment-table-scroll",children:e.jsxs("table",{className:"print-table assignments-table assignment-task-table",style:{fontSize:`${c}pt`},children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"number-column"}),e.jsx("col",{className:"teacher-column"}),e.jsx("col",{className:"code-column"}),e.jsx("col",{className:"subject-column"}),(t.length?t:[{id:"empty"}]).map(i=>e.jsx("col",{className:"class-jp-column"},i.id)),e.jsx("col",{className:"sum-column"}),e.jsx("col",{className:"teacher-total-column"})]}),e.jsx("thead",{children:e.jsxs("tr",{children:[e.jsx("th",{className:"number-heading",children:"NO"}),e.jsx("th",{className:"teacher-name-heading",children:"NAMA GURU"}),e.jsx("th",{className:"teacher-code-heading",children:"KODE"}),e.jsx("th",{className:"assignment-subject-heading",children:"MATA PELAJARAN"}),e.jsx(B,{classes:t}),e.jsxs("th",{className:"jp-total-heading assignment-two-line-heading",children:[e.jsx("span",{children:"JML"}),e.jsx("span",{children:"JP"})]}),e.jsxs("th",{className:"teacher-total-heading assignment-two-line-heading",children:[e.jsx("span",{children:"TOTAL"}),e.jsx("span",{children:"JP"})]})]})}),e.jsxs("tbody",{children:[n.length?n.map((i,p)=>i.subjects.map((o,h)=>e.jsxs("tr",{children:[h===0&&e.jsxs(e.Fragment,{children:[e.jsx("td",{className:"number-cell",rowSpan:i.subjects.length,children:p+1}),e.jsx("td",{className:"teacher-name-cell",rowSpan:i.subjects.length,children:i.nama_lengkap}),e.jsx("td",{className:"teacher-code-cell",rowSpan:i.subjects.length,children:i.kode_guru||"—"})]}),e.jsx("td",{className:"assignment-subject-cell",children:o.nama_mapel||E(o)}),(t.length?t:[{id:"empty"}]).map(g=>e.jsx("td",{className:"numeric-cell",children:o.kelasJp[g.id]||""},g.id)),e.jsx("td",{className:"numeric-cell jp-total-cell",children:o.totalJp}),h===0&&e.jsx("td",{className:"numeric-cell teacher-total-cell",rowSpan:i.subjects.length,children:i.totalJp})]},`${i.id}-${o.id}`))):e.jsx("tr",{children:e.jsx("td",{colSpan:s+6,children:"Belum ada penugasan mengajar pada tahun ajaran ini."})}),e.jsxs("tr",{className:"total-row",children:[e.jsx("th",{colSpan:4,children:"JUMLAH"}),(t.length?t:[{id:"empty"}]).map(i=>e.jsx("th",{className:"numeric-cell",children:r[i.id]||0},i.id)),e.jsx("th",{className:"numeric-cell",colSpan:2,children:d})]})]})]})}),e.jsx("footer",{className:"page-footer assignment-footer",children:e.jsxs("div",{className:"signature",children:[e.jsxs("span",{children:["Kesugihan, ",a.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("span",{className:"assignment-signature-spacer","aria-hidden":"true"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})})]})})}function ae(t,n,r,d){const a=j(n,r,d);if(t.mergedCovered.has(a))return null;const m=t.mergedStarts.get(a);return m?{schedules:[m.schedule],rowSpan:m.rowSpan}:{schedules:(t.occupants.get(a)??[]).filter(l=>!t.mergedSchedulesBySlot.get(a)?.has(l.id)),rowSpan:1}}function ie({schedule:t,teacherView:n}){return e.jsxs("div",{className:"individual-schedule-entry",children:[e.jsx("strong",{title:t.mataPelajaran?.nama_mapel,children:E(t.mataPelajaran)}),e.jsx("span",{children:n?t.kelas||"Kelas tidak diketahui":t.guru?.nama_lengkap||"Guru tidak diketahui"}),t.ruang&&e.jsxs("small",{children:["Ruang ",t.ruang]})]})}function $({schedules:t,groupId:n,teacherView:r=!1}){const d=R(t,r?a=>_(a.guru):void 0);return e.jsx("div",{className:"individual-schedule-table-wrap",children:e.jsxs("table",{className:"print-table individual-schedule-table",children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"individual-period-column"}),e.jsx("col",{className:"individual-time-column"}),b.map(a=>e.jsx("col",{className:"individual-day-column"},a.value))]}),e.jsxs("thead",{children:[e.jsxs("tr",{children:[e.jsxs("th",{className:"individual-period-heading",rowSpan:2,children:["JAM",e.jsx("br",{}),"KE-"]}),e.jsx("th",{rowSpan:2,children:"WAKTU"}),e.jsx("th",{colSpan:b.length,children:"HARI"})]}),e.jsx("tr",{children:b.map(a=>e.jsx("th",{children:a.label.toUpperCase()},a.value))})]}),e.jsx("tbody",{children:Array.from({length:9},(a,m)=>m+1).map(a=>{const m=L[a-1],c=J[a-1];return e.jsxs(x.Fragment,{children:[e.jsxs("tr",{className:"individual-period-row",children:[e.jsx("th",{className:"individual-period-cell",children:a}),e.jsx("td",{className:"individual-time-cell",children:a===5?e.jsxs(e.Fragment,{children:["10.00-10.40",e.jsx("br",{}),"Jumat 10.00-11.00"]}):m}),b.map(l=>{if(l.value==="jumat"&&!c)return e.jsx("td",{},l.value);const s=a===1?{senin:"UPACARA / PEMBINAAN",sabtu:"SABTU SEHAT / MUJAHADAH"}[l.value]:null;if(s)return e.jsx("td",{className:"individual-activity-cell",children:s},l.value);const i=ae(d,l.value,n,a);return i?e.jsx("td",{rowSpan:i.rowSpan,children:i.schedules.length>1?e.jsx(D,{count:i.schedules.length}):i.schedules.map(p=>e.jsx(ie,{schedule:p,teacherView:r},p.id))},l.value):null})]}),a===4&&e.jsxs("tr",{className:"individual-break-row",children:[e.jsx("th",{colSpan:2,children:"09.40–10.00"}),e.jsx("td",{colSpan:b.length,children:"SHOLAT DUHA BERJAMAAH / ISTIRAHAT"})]}),a===7&&e.jsxs("tr",{className:"individual-break-row",children:[e.jsx("th",{colSpan:2,children:"12.00–12.30"}),e.jsx("td",{colSpan:b.length,children:"SHOLAT DZUHUR BERJAMAAH"})]})]},`period-${a}`)})})]})})}function ne({kelas:t,schedules:n,scheduleGrid:r}){return e.jsx("section",{className:"print-paper individual-schedule-sheet class-schedule-sheet",children:e.jsxs("div",{className:"paper-content individual-schedule-content",children:[e.jsxs("header",{className:"individual-schedule-heading",children:[e.jsx("h1",{children:"SMK AL MU'ALLIM KESUGIHAN"}),e.jsxs("h2",{children:["JADWAL PELAJARAN · TAHUN AJARAN ",r.tahunAjaran?.nama_tahun??"—"]}),e.jsxs("h2",{children:["SEMESTER ",M(r.semester)]}),e.jsxs("div",{className:"individual-schedule-meta",children:[e.jsx("strong",{children:t.nama_kelas}),t.wali_kelas&&e.jsxs("span",{children:["Wali Kelas: ",t.wali_kelas]})]})]}),e.jsx($,{schedules:n,groupId:t.id})]})})}function le({classes:t,schedules:n,selectedClassId:r,scheduleGrid:d}){const a=r==="all"?t:t.filter(m=>String(m.id)===r);return a.length?a.map(m=>e.jsx(ne,{kelas:m,schedules:n.filter(c=>String(c.kelas_id)===String(m.id)),scheduleGrid:d},m.id)):e.jsx("p",{className:"individual-schedule-empty",children:"Tidak ada kelas untuk ditampilkan."})}function se({teacher:t,scheduleGrid:n}){return e.jsxs("article",{className:"individual-schedule-card teacher-schedule-card",children:[e.jsxs("header",{className:"individual-schedule-heading",children:[e.jsx("h1",{children:"SMK AL MU'ALLIM KESUGIHAN"}),e.jsxs("h2",{children:["JADWAL MENGAJAR · TAHUN AJARAN ",n.tahunAjaran?.nama_tahun??"—"]}),e.jsxs("h2",{children:["SEMESTER ",M(n.semester)]}),e.jsxs("div",{className:"individual-schedule-meta",children:[e.jsx("strong",{children:t.nama_lengkap}),e.jsxs("span",{children:["Kode: ",t.kode_guru||"—"]}),e.jsxs("span",{children:["Total JP: ",t.totalJp]})]})]}),e.jsx($,{schedules:t.schedules,groupId:t.identity,teacherView:!0})]})}function re({teachers:t,scheduleGrid:n}){const r=x.useMemo(()=>t.filter(l=>l.schedules.length>0).sort((l,s)=>String(l.kode_guru??"").localeCompare(String(s.kode_guru??""),"id",{numeric:!0,sensitivity:"base"})||l.nama_lengkap.localeCompare(s.nama_lengkap,"id",{numeric:!0,sensitivity:"base"})),[t]),d=x.useMemo(()=>R(n?.jadwals??[],l=>_(l.guru)),[n?.jadwals]),a=(l,s,i)=>d.occupants.get(j(s,l.identity,i))??[],m=l=>[...new Set(l.map(s=>s.kelas).filter(Boolean))].join(" / ")||"—",c=(l,s)=>r.filter(i=>a(i,l,s).length===0).length;return e.jsx("section",{className:"print-paper weekly-recap-sheet",children:e.jsxs("div",{className:"paper-content weekly-recap-content",children:[e.jsxs("header",{className:"print-title weekly-recap-title",children:[e.jsx("h1",{children:"REKAP SEMUA GURU (1 MINGGU)"}),e.jsxs("h2",{children:["TAHUN AJARAN ",n.tahunAjaran?.nama_tahun??"—"]}),e.jsxs("h2",{children:["SEMESTER ",M(n.semester)]}),e.jsx("h2",{children:"SMK AL MU'ALLIM KESUGIHAN"})]}),e.jsx("div",{className:"weekly-recap-table-wrap",children:e.jsxs("table",{className:"print-table weekly-recap-table",children:[e.jsxs("colgroup",{children:[e.jsx("col",{className:"weekly-recap-number-column"}),e.jsx("col",{className:"weekly-recap-code-column"}),e.jsx("col",{className:"weekly-recap-name-column"}),e.jsx("col",{className:"weekly-recap-total-column"}),b.flatMap(l=>Array.from({length:9},(s,i)=>e.jsx("col",{className:"weekly-recap-slot-column"},`${l.value}-${i+1}`)))]}),e.jsxs("thead",{children:[e.jsxs("tr",{children:[e.jsx("th",{rowSpan:2,children:"NO"}),e.jsx("th",{rowSpan:2,children:"KODE"}),e.jsx("th",{rowSpan:2,children:"NAMA GURU"}),e.jsx("th",{rowSpan:2,children:"TOTAL JP"}),b.map(l=>e.jsx("th",{colSpan:9,children:l.label.toUpperCase()},l.value))]}),e.jsx("tr",{children:b.flatMap(l=>Array.from({length:9},(s,i)=>e.jsx("th",{children:i+1},`${l.value}-${i+1}`)))})]}),e.jsxs("tbody",{children:[r.map((l,s)=>e.jsxs("tr",{children:[e.jsx("td",{className:"weekly-recap-number",children:s+1}),e.jsx("td",{className:"weekly-recap-code",children:l.kode_guru||"—"}),e.jsx("td",{className:"weekly-recap-name",children:l.nama_lengkap}),e.jsx("td",{className:"weekly-recap-total",children:l.totalJp}),b.flatMap(i=>Array.from({length:9},(p,o)=>{const h=o+1,v=h<=i.periods?a(l,i.value,h):[],A=v.length?m(v):"";return e.jsx("td",{className:A?"weekly-recap-filled":"weekly-recap-empty",children:A},`${l.identity}-${i.value}-${h}`)}))]},l.identity)),!r.length&&e.jsx("tr",{children:e.jsx("td",{colSpan:58,className:"weekly-recap-empty-state",children:"Tidak ada guru aktif pada jadwal."})}),e.jsxs("tr",{className:"weekly-recap-empty-row",children:[e.jsx("th",{colSpan:4,children:"GURU KOSONG"}),b.flatMap(l=>Array.from({length:9},(s,i)=>{const p=i+1,o=p<=l.periods;return e.jsx("td",{children:o?c(l.value,p):"—"},`${l.value}-${p}`)}))]})]})]})}),e.jsx("footer",{className:"page-footer weekly-recap-footer",children:e.jsxs("div",{className:"signature",children:[e.jsxs("span",{children:["Kesugihan, ",n.tanggalCetak]}),e.jsx("span",{children:"Kepala Sekolah"}),e.jsx("strong",{children:"Mochammad Habibulloh, M.Pd."})]})})]})})}function oe({teachers:t,selectedTeacherId:n,teachersPerPage:r,scheduleGrid:d}){const a=n==="all"?t:t.filter(l=>String(l.id)===n),m=r==="2"?2:1,c=[];for(let l=0;l<a.length;l+=m)c.push(a.slice(l,l+m));return c.length?c.map((l,s)=>e.jsx("section",{className:`print-paper individual-schedule-sheet teacher-schedule-sheet ${m===2?"two-teachers-per-page":"one-teacher-per-page"}`,children:e.jsx("div",{className:"teacher-schedule-cards",children:l.map(i=>e.jsx(se,{teacher:i,scheduleGrid:d},i.identity))})},s)):e.jsx("p",{className:"individual-schedule-empty",children:"Tidak ada guru untuk ditampilkan."})}function me({mode:t,onModeChange:n,tahunAjaran:r,classes:d,teachers:a,selectedClassId:m,onSelectedClassChange:c,selectedTeacherId:l,onSelectedTeacherChange:s,teachersPerPage:i,onTeachersPerPageChange:p}){return e.jsxs("div",{className:"print-toolbar no-print",children:[e.jsxs("label",{children:[e.jsx("span",{children:"Pilihan cetak"}),e.jsx("select",{value:t,onChange:o=>n(o.target.value),children:H.map(o=>e.jsx("option",{value:o.value,children:o.label},o.value))})]}),t==="class-timetables"&&e.jsxs("label",{children:[e.jsx("span",{children:"Kelas"}),e.jsxs("select",{value:m,onChange:o=>c(o.target.value),children:[e.jsx("option",{value:"all",children:"Semua Kelas"}),d.map(o=>e.jsx("option",{value:String(o.id),children:o.nama_kelas},o.id))]})]}),t==="teacher-timetables"&&e.jsxs(e.Fragment,{children:[e.jsxs("label",{children:[e.jsx("span",{children:"Guru"}),e.jsxs("select",{value:l,onChange:o=>s(o.target.value),children:[e.jsx("option",{value:"all",children:"Semua Guru"}),a.map(o=>e.jsx("option",{value:String(o.id),children:o.nama_lengkap},o.identity))]})]}),e.jsxs("label",{children:[e.jsx("span",{children:"Guru per halaman"}),e.jsxs("select",{value:i,onChange:o=>p(o.target.value),children:[e.jsx("option",{value:"1",children:"1 guru per halaman"}),e.jsx("option",{value:"2",children:"2 guru per halaman"})]})]})]}),e.jsx("button",{type:"button",onClick:()=>window.print(),children:"Cetak / Simpan PDF"}),e.jsx("a",{href:route("admin.jadwal.index",{tahun_ajaran_id:r?.id,semester:r?.semester}),children:"Kembali"})]})}function de(){if(typeof window>"u")return"all";const t=new URLSearchParams(window.location.search).get("mode");return H.some(n=>n.value===t)?t:"all"}function he({tahunAjaran:t,tanggalCetak:n,kelas:r,jadwals:d,guruGroups:a,totalJpPerKelas:m,totalJpKeseluruhan:c,preview:l=!1,draftInfo:s=null}){const[i,p]=x.useState(de),[o,h]=x.useState("all"),[g,v]=x.useState("all"),[A,F]=x.useState("1");O(5e3,{only:["jadwals","draftInfo"]},{autoStart:!!s});const k=x.useMemo(()=>G(r,f=>f.nama_kelas),[r]),N=x.useMemo(()=>({...R(d),jadwals:d,tahunAjaran:t,tanggalCetak:n,semester:t?.semester}),[d,t,n]),P=x.useMemo(()=>{const f=new Map;return a.forEach(u=>{const w=q(u);f.set(w,{...u,identity:w,schedules:[]})}),d.forEach(u=>{const w=_(u.guru);let y=f.get(w);y||(y={id:u.guru?.id??w,identity:w,nama_lengkap:u.guru?.nama_lengkap||"Guru tidak diketahui",kode_guru:u.guru?.kode_guru,schedules:[]},f.set(w,y)),y.schedules.push(u)}),Array.from(f.values()).map(u=>({...u,totalJp:u.schedules.reduce((w,y)=>w+(Number(y.jumlah_jp)||0),0)}))},[a,d]),S=k.length>12,T=a.reduce((f,u)=>f+u.subjects.length,1),I=Math.max(S?3.2:4.2,Math.min(S?5.4:7,7-Math.max(0,T-35)*.045-Math.max(0,k.length-10)*.16));return x.useEffect(()=>{if(!t||l||i==="class-timetables"||i==="teacher-timetables")return;const f=window.setTimeout(()=>window.print(),500);return()=>window.clearTimeout(f)},[i,l,t]),e.jsxs("main",{className:`jadwal-print-app mode-${i}`,style:{"--period-row-height":"4mm","--activity-row-height":"3mm","--timetable-font-size":S?"4.3pt":"6pt","--entry-font-size":S?"3.8pt":"5.4pt"},children:[e.jsx(W,{title:s?"Pratinjau Draft Jadwal":"Cetak Jadwal Pelajaran"}),e.jsx("style",{children:`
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
                        height: 322mm !important;
                        min-height: 322mm !important;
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
                        height: 100% !important;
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
                        flex: 1 1 auto;
                        min-height: 0;
                    }
                    .timetable, .assignments-table {
                        height: 100% !important;
                        flex: 1 1 auto;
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
                    .timetable-footer, .assignment-footer { margin-top: auto; }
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
                        padding: 0.05mm 0.25mm !important;
                    }
                    .timetable tbody tr:not(.activity-row) { height: 3.9mm !important; }
                    .timetable tbody tr.activity-row { height: 2.9mm !important; }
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
                    .subject-cell { padding: 0.05mm 0.25mm !important; }
                    .activity-row td {
                        font-size: 6pt !important;
                        line-height: 1 !important;
                        padding: 0.05mm 0.3mm !important;
                    }
                    .timetable-footer-row { gap: 2mm; }
                    .timetable-note { font-size: 5.2pt !important; line-height: 1 !important; }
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
                        font-size: 5.4pt !important;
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
                        align-items: flex-end !important;
                        display: flex !important;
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
                        height: 12mm !important;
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
                        padding: 2px 1px !important;
                        white-space: normal !important;
                        word-break: break-word !important;
                    }
                    .assignment-task-table .class-heading span,
                    .assignment-task-table .assignment-two-line-heading span {
                        display: block;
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
                        padding: 2px 1px !important;
                        white-space: normal !important;
                        word-break: break-word !important;
                    }
                    .assignment-task-table .class-heading span,
                    .assignment-task-table .assignment-two-line-heading span {
                        display: block;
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
            `}),s&&e.jsxs("aside",{className:"draft-preview-banner",role:"status","aria-live":"polite",children:[e.jsx("strong",{children:s.status==="draft"?`PRATINJAU DRAFT v${s.version} · BELUM DIPUBLIKASIKAN`:`JADWAL TERBIT v${s.version}`}),e.jsxs("span",{children:[s.placed_blocks," blok terjadwal"]}),e.jsxs("span",{children:[s.unplaced_cards," kartu belum ditempatkan"]}),e.jsx("span",{children:"Data diperbarui otomatis setelah draft tersimpan."})]}),e.jsx(me,{mode:i,onModeChange:p,tahunAjaran:t,classes:k,teachers:P,selectedClassId:o,onSelectedClassChange:h,selectedTeacherId:g,onSelectedTeacherChange:v,teachersPerPage:A,onTeachersPerPageChange:F}),e.jsxs("div",{className:"paper-stack",children:[(i==="all"||i==="timetable")&&e.jsx(ee,{classes:k,scheduleGrid:N,denseClassLayout:S}),(i==="all"||i==="assignments")&&e.jsx(te,{classes:k,guruGroups:a,totalJpPerKelas:m,totalJpKeseluruhan:c,scheduleGrid:N,rowCount:T,assignmentFontSize:I,isSecondPage:i==="all"}),i==="class-timetables"&&e.jsx(le,{classes:k,schedules:d,selectedClassId:o,scheduleGrid:N}),i==="teacher-timetables"&&e.jsx(oe,{teachers:P,selectedTeacherId:g,teachersPerPage:A,scheduleGrid:N}),i==="all-teachers-recap"&&e.jsx(re,{teachers:P,scheduleGrid:N})]})]})}export{he as default};
