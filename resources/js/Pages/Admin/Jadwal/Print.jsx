import { Head } from '@inertiajs/react';
import { useEffect, useMemo } from 'react';

const DAYS = [
    { value: 'senin', label: 'Senin', periods: 9 },
    { value: 'selasa', label: 'Selasa', periods: 9 },
    { value: 'rabu', label: 'Rabu', periods: 9 },
    { value: 'kamis', label: 'Kamis', periods: 9 },
    { value: 'jumat', label: 'Jumat', periods: 5 },
    { value: 'sabtu', label: 'Sabtu', periods: 9 },
];

const PERIOD_TIMES = [
    '07.00-07.40',
    '07.40-08.20',
    '08.20-09.00',
    '09.00-09.40',
    '10.00-10.40',
    '10.40-11.20',
    '11.20-12.00',
    '12.30-13.10',
    '13.10-13.45',
];

const FRIDAY_PERIOD_TIMES = [
    '07.00-07.40',
    '07.40-08.20',
    '08.20-09.00',
    '09.00-09.40',
    '10.00-11.00',
];

const BREAK_SAFE_PERIOD_RANGES = {
    senin: [[2, 4], [5, 7], [8, 9]],
    selasa: [[1, 4], [5, 7], [8, 9]],
    rabu: [[1, 4], [5, 7], [8, 9]],
    kamis: [[1, 4], [5, 7], [8, 9]],
    jumat: [[1, 4], [5, 5]],
    sabtu: [[2, 4], [5, 7], [8, 9]],
};

const ABBREVIATIONS = [
    { code: 'PAIBP', abbreviation: 'PAIBP', names: ['pendidikan agama islam', 'pendidikan agama dan budi pekerti', 'paibp'] },
    { code: 'BTQ', abbreviation: 'BTQ', names: ['baca tulis', 'btq'] },
    { code: 'NAHWU', abbreviation: 'NAHWU', names: ['nahwu'] },
    { code: 'FIQIH', abbreviation: 'FIQIH', names: ['fiqih', 'fikih'] },
    { code: 'NU', abbreviation: 'NU', names: ['ke nu an', 'aswaja'] },
    { code: 'PNCSL', abbreviation: 'PNCSL', names: ['pendidikan pancasila'] },
    { code: 'BIND', abbreviation: 'B.IND', names: ['bahasa indonesia'] },
    { code: 'BING', abbreviation: 'B.ING', names: ['bahasa inggris'] },
    { code: 'BJW', abbreviation: 'B.JW', names: ['bahasa jawa'] },
    { code: 'MTK', abbreviation: 'MTK', names: ['matematika'] },
    { code: 'SJRH', abbreviation: 'SJRH', names: ['sejarah'] },
    { code: 'PJOK', abbreviation: 'PJOK', names: ['jasmani', 'pjok', 'olahraga dan kesehatan'] },
    { code: 'SRUPA', abbreviation: 'S.RUPA', names: ['seni rupa'] },
    { code: 'BK', abbreviation: 'BK', names: ['bimbingan', 'bk'] },
    { code: 'INFOR', abbreviation: 'INFOR', names: ['informatika'] },
    { code: 'KKA', abbreviation: 'KKA', names: ['koding', 'kka'] },
    { code: 'PIPAS', abbreviation: 'PIPAS', names: ['pipas', 'projek ilmu'] },
    { code: 'DDAKL', abbreviation: 'DDAKL', names: ['dasar dasar akl', 'akuntansi dan keuangan lembaga'] },
    { code: 'DDTF', abbreviation: 'DDTF', names: ['dasar dasar teknologi farmasi', 'dasar dasar teknik fabrikasi'] },
    { code: 'DDTO', abbreviation: 'DDTO', names: ['dasar dasar teknik otomotif'] },
    { code: 'AK', abbreviation: 'AK', names: ['akuntansi'] },
    { code: 'BISDIG', abbreviation: 'BISDIG', names: ['bisnis digital'] },
    { code: 'FI', abbreviation: 'FI', names: ['farmasi industri'] },
    { code: 'LFARM', abbreviation: 'L.FARM', names: ['layanan farmasi'] },
    { code: 'TKR', abbreviation: 'TKR', names: ['teknik kendaraan ringan'] },
    { code: 'TSM', abbreviation: 'TSM', names: ['teknik sepeda motor'] },
    { code: 'TLAS', abbreviation: 'T.LAS', names: ['teknik pengelasan'] },
    { code: 'KIK', abbreviation: 'KIK', names: ['kreativitas inovasi', 'kik', 'kimia industri'] },
];

function normalizeText(value) {
    return String(value ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, ' ')
        .trim();
}

function compactCode(value) {
    return normalizeText(value).replace(/\s/g, '').toUpperCase();
}

function subjectAbbreviation(subject) {
    const code = compactCode(subject?.kode_mapel);
    const name = normalizeText(subject?.nama_mapel);
    const match = ABBREVIATIONS.find((item) => (
        compactCode(item.code) === code
        || item.names.some((alias) => name.includes(normalizeText(alias)))
    ));

    return match?.abbreviation ?? subject?.singkatan ?? subject?.nama_mapel ?? '—';
}

function formatSemester(semester) {
    return String(semester ?? '').toUpperCase();
}

function scheduleKey(day, classId, period) {
    return `${String(day).toLowerCase()}:${classId}:${period}`;
}

function safeSegments(schedule) {
    const day = String(schedule.hari ?? '').toLowerCase();
    const periodCount = Number(schedule.jumlah_jp) || 1;
    const firstPeriod = Number(schedule.jam_ke_mulai);
    const maximumPeriod = day === 'jumat' ? 5 : 9;
    const lastPeriod = firstPeriod + periodCount - 1;

    if (!BREAK_SAFE_PERIOD_RANGES[day] || firstPeriod < 1 || lastPeriod > maximumPeriod) {
        return [];
    }

    const segments = [];
    let currentPeriod = firstPeriod;

    while (currentPeriod <= lastPeriod) {
        const range = BREAK_SAFE_PERIOD_RANGES[day].find(
            ([start, end]) => currentPeriod >= start && currentPeriod <= end,
        );

        if (!range) {
            return [];
        }

        const endPeriod = Math.min(range[1], lastPeriod);
        segments.push({
            start: currentPeriod,
            end: endPeriod,
            periods: Array.from(
                { length: endPeriod - currentPeriod + 1 },
                (_, index) => currentPeriod + index,
            ),
        });
        currentPeriod = endPeriod + 1;
    }

    return segments;
}

function createScheduleGrid(schedules) {
    const occupants = new Map();
    const segments = [];
    const mappedScheduleIds = new Set();

    schedules.forEach((schedule) => {
        const scheduleSegments = safeSegments(schedule);
        const day = String(schedule.hari ?? '').toLowerCase();
        const isReservedOpeningSlot = ['senin', 'sabtu'].includes(day)
            && Number(schedule.jam_ke_mulai) === 1;

        if (scheduleSegments.length === 0 || isReservedOpeningSlot) {
            return;
        }

        mappedScheduleIds.add(schedule.id);
        scheduleSegments.forEach((segment) => {
            segments.push({ schedule, segment });
            segment.periods.forEach((period) => {
                const key = scheduleKey(schedule.hari, schedule.kelas_id, period);
                occupants.set(key, [...(occupants.get(key) ?? []), schedule]);
            });
        });
    });

    const mergedStarts = new Map();
    const mergedCovered = new Set();
    const mergedSchedulesBySlot = new Map();

    segments.forEach(({ schedule, segment }) => {
        const hasConflict = segment.periods.some((period) => {
            const key = scheduleKey(schedule.hari, schedule.kelas_id, period);

            return (occupants.get(key) ?? []).length > 1;
        });

        if (hasConflict) {
            return;
        }

        const key = scheduleKey(schedule.hari, schedule.kelas_id, segment.start);
        mergedStarts.set(key, {
            schedule,
            rowSpan: segment.periods.length,
            endsDay: segment.end === (String(schedule.hari).toLowerCase() === 'jumat' ? 5 : 9),
        });
        segment.periods.forEach((period) => {
            const slotKey = scheduleKey(schedule.hari, schedule.kelas_id, period);
            mergedSchedulesBySlot.set(
                slotKey,
                new Set([...(mergedSchedulesBySlot.get(slotKey) ?? []), schedule.id]),
            );
            if (period !== segment.start) {
                mergedCovered.add(slotKey);
            }
        });
    });

    return {
        occupants,
        mergedStarts,
        mergedCovered,
        mergedSchedulesBySlot,
        unmappedSchedules: schedules.filter((schedule) => !mappedScheduleIds.has(schedule.id)),
    };
}

function scheduleCellContent(schedules) {
    return (
        <div className="schedule-cell-content">
            {schedules.map((schedule) => (
                <div className="schedule-entry" key={schedule.id}>
                    <span className="subject-abbreviation">
                        {subjectAbbreviation(schedule.mataPelajaran)}
                    </span>
                    <strong className="teacher-code">
                        {schedule.guru?.kode_guru || '—'}
                    </strong>
                </div>
            ))}
        </div>
    );
}

function activityRow(key, activity, time = '', period = '') {
    return { key, type: 'activity', activity, time, period };
}

function rowsForDay(day) {
    const rows = [];
    const times = day.value === 'jumat' ? FRIDAY_PERIOD_TIMES : PERIOD_TIMES;
    const openingActivities = {
        senin: 'UPACARA/PEMBINAAN KESISWAAN&BK/APEL/PEMBINAAN KESISWAAN&BK',
        sabtu: 'SABTU SEHAT / MUJAHADAH',
    };
    const hasOpeningActivity = ['senin', 'sabtu'].includes(day.value);

    for (let period = 1; period <= day.periods; period += 1) {
        const time = times[period - 1];

        if (period === 1 && hasOpeningActivity) {
            rows.push(activityRow(
                `opening-${day.value}`,
                openingActivities[day.value],
                time,
                period,
            ));
        } else {
            rows.push({ key: `period-${period}`, type: 'period', period, time });
        }

        if (period === 4) {
            rows.push(activityRow(
                'duha',
                'SHOLAT DUHA / ISTIRAHAT',
                '09.40-10.00',
            ));
        }

        if (period === 7 && day.value !== 'jumat') {
            rows.push(activityRow('dzuhur', 'SHOLAT DZUHUR BERJAMAAH', '12.00-12.30'));
        }

    }

    return rows;
}

function ClassHeaders({ classes, placeholder = 'KELAS' }) {
    if (classes.length === 0) {
        return <th className="class-heading">{placeholder}</th>;
    }

    return classes.map((kelas) => (
        <th className="class-heading" key={kelas.id}>{kelas.nama_kelas}</th>
    ));
}

function PrintToolbar() {
    return (
        <div className="print-toolbar no-print">
            <button type="button" onClick={() => window.print()}>
                Cetak / Simpan PDF
            </button>
            <a href={route('admin.jadwal.index')}>Kembali</a>
        </div>
    );
}

function TimetablePage({ classes, scheduleGrid }) {
    const colspan = Math.max(classes.length, 1);

    return (
        <section className="print-page timetable-page">
            <header className="print-title">
                <h1>JADWAL MATA PELAJARAN SEMESTER {formatSemester(scheduleGrid.semester)}</h1>
                <h2>TAHUN AJARAN {scheduleGrid.tahunAjaran?.nama_tahun ?? '—'}</h2>
                <h2>SMK AL MU&apos;ALLIM KESUGIHAN</h2>
            </header>
            <table className="print-table timetable">
                <colgroup>
                    <col className="day-column" />
                    <col className="time-column" />
                    <col className="period-column" />
                    {classes.map((kelas) => (
                        <col
                            key={kelas.id}
                            style={{ width: `calc((100% - 98px) / ${Math.max(classes.length, 1)})` }}
                        />
                    ))}
                    {classes.length === 0 && <col />}
                </colgroup>
                <thead>
                    <tr>
                        <th>HARI</th>
                        <th>WAKTU</th>
                        <th className="period-heading">JAM<br />KE-</th>
                        <ClassHeaders classes={classes} />
                    </tr>
                </thead>
                <tbody>
                    {DAYS.map((day) => {
                        const rows = rowsForDay(day);

                        return rows.map((row, rowIndex) => (
                            <tr
                                key={`${day.value}-${row.key}`}
                                className={[
                                    rowIndex === rows.length - 1 ? 'day-end' : '',
                                    row.type === 'activity' ? `activity-row activity-${row.key}` : '',
                                ].filter(Boolean).join(' ')}
                            >
                                {rowIndex === 0 && (
                                    <th className="day-name" rowSpan={rows.length}>
                                        {day.label.split('').map((letter, index) => (
                                            <span key={`${letter}-${index}`}>{letter}</span>
                                        ))}
                                    </th>
                                )}
                                <td className="time-cell">{row.time}</td>
                                <td className="period-cell">{row.period}</td>
                                {row.type === 'activity' ? (
                                    <td className="activity-cell" colSpan={colspan}>
                                        {row.activity}
                                    </td>
                                ) : (
                                    (classes.length ? classes : [{ id: 'empty', nama_kelas: '' }]).map((kelas) => {
                                        const key = scheduleKey(day.value, kelas.id, row.period);

                                        if (scheduleGrid.mergedCovered.has(key)) {
                                            return null;
                                        }

                                        const merged = scheduleGrid.mergedStarts.get(key);

                                        if (merged) {
                                            return (
                                                <td
                                                    className={`subject-cell${merged.endsDay ? ' day-end-cell' : ''}`}
                                                    key={kelas.id}
                                                    rowSpan={merged.rowSpan}
                                                >
                                                    {scheduleCellContent([merged.schedule])}
                                                </td>
                                            );
                                        }

                                        const schedulesInCell = (scheduleGrid.occupants.get(key) ?? [])
                                            .filter((schedule) => !scheduleGrid.mergedSchedulesBySlot
                                                .get(key)?.has(schedule.id));

                                        return (
                                            <td className="subject-cell" key={kelas.id}>
                                                {schedulesInCell.length > 0 && scheduleCellContent(schedulesInCell)}
                                            </td>
                                        );
                                    })
                                )}
                            </tr>
                        ));
                    })}
                </tbody>
            </table>
            <footer className="print-footer timetable-footer">
                {scheduleGrid.unmappedSchedules.length > 0 && (
                    <p className="unmapped-note">
                        Jadwal di luar kisi:
                        {' '}
                        {scheduleGrid.unmappedSchedules.map((schedule) => (
                            `${schedule.hari} ${schedule.kelas} ${schedule.jam_mulai}-${schedule.jam_selesai} ${subjectAbbreviation(schedule.mataPelajaran)} ${schedule.guru?.kode_guru || ''}`
                        )).join('; ')}
                    </p>
                )}
                <div className="timetable-footer-row">
                    <p className="timetable-note">
                        NB : Melaksanakan sholat Duha 15 menit di mushola pada jam sebelum istirahat dan didampingi oleh guru mapel jam ke-4.
                    </p>
                    <div className="signature signature-left">
                        <span>Kesugihan, {scheduleGrid.tanggalCetak}</span>
                        <span>Kepala Sekolah</span>
                        <strong>Mochammad Habibulloh, M.Pd.</strong>
                    </div>
                </div>
            </footer>
        </section>
    );
}

function TeacherAssignmentPage({
    classes,
    guruGroups,
    totalJpPerKelas,
    totalJpKeseluruhan,
    scheduleGrid,
}) {
    const columnCount = Math.max(classes.length, 1);

    return (
        <section className="print-page assignments-page">
            <header className="print-title">
                <h1>PEMBAGIAN TUGAS MENGAJAR &amp; DAFTAR KODE GURU</h1>
                <h2>SEMESTER {formatSemester(scheduleGrid.semester)} TAHUN AJARAN {scheduleGrid.tahunAjaran?.nama_tahun ?? '—'}</h2>
                <h2>SMK AL MU&apos;ALLIM KESUGIHAN</h2>
            </header>
            <table className="print-table assignments-table">
                <colgroup>
                    <col className="number-column" />
                    <col className="teacher-column" />
                    <col className="code-column" />
                    <col className="subject-column" />
                    {classes.map((kelas) => <col className="class-jp-column" key={kelas.id} />)}
                    {classes.length === 0 && <col className="class-jp-column" />}
                    <col className="sum-column" />
                    <col className="teacher-total-column" />
                </colgroup>
                <thead>
                    <tr>
                        <th>NO</th>
                        <th>NAMA GURU</th>
                        <th className="teacher-code-heading">KODE</th>
                        <th>MATA PELAJARAN</th>
                        <ClassHeaders classes={classes} />
                        <th>JML JP</th>
                        <th className="teacher-total-heading">TOTAL JP GURU</th>
                    </tr>
                </thead>
                <tbody>
                    {guruGroups.length === 0 ? (
                        <tr>
                            <td colSpan={columnCount + 6}>Belum ada penugasan mengajar pada tahun ajaran aktif.</td>
                        </tr>
                    ) : guruGroups.map((guru, guruIndex) => guru.subjects.map((subject, subjectIndex) => (
                        <tr key={`${guru.id}-${subject.id}`}>
                            {subjectIndex === 0 && (
                                <>
                                    <td rowSpan={guru.subjects.length}>{guruIndex + 1}</td>
                                    <td rowSpan={guru.subjects.length}>{guru.nama_lengkap}</td>
                                    <td className="teacher-code-cell" rowSpan={guru.subjects.length}>
                                        {guru.kode_guru || '—'}
                                    </td>
                                </>
                            )}
                            <td>{subjectAbbreviation(subject)}</td>
                            {(classes.length ? classes : [{ id: 'empty' }]).map((kelas) => (
                                <td className="numeric-cell" key={kelas.id}>
                                    {subject.kelasJp[kelas.id] || ''}
                                </td>
                            ))}
                            <td className="numeric-cell">{subject.totalJp}</td>
                            {subjectIndex === 0 && (
                                <td className="numeric-cell teacher-total-cell" rowSpan={guru.subjects.length}>
                                    {guru.totalJp}
                                </td>
                            )}
                        </tr>
                    )))}
                    <tr className="total-row">
                        <th colSpan={4}>JUMLAH</th>
                        {(classes.length ? classes : [{ id: 'empty' }]).map((kelas) => (
                            <th className="numeric-cell" key={kelas.id}>
                                {totalJpPerKelas[kelas.id] || 0}
                            </th>
                        ))}
                        <th className="numeric-cell">{totalJpKeseluruhan}</th>
                        <th className="numeric-cell">{totalJpKeseluruhan}</th>
                    </tr>
                </tbody>
            </table>
            <footer className="print-footer assignment-footer">
                <div className="signature">
                    <span>Kesugihan, {scheduleGrid.tanggalCetak}</span>
                    <span>Kepala Sekolah</span>
                    <strong>Mochammad Habibulloh, M.Pd.</strong>
                </div>
            </footer>
        </section>
    );
}

export default function JadwalPrint({
    tahunAjaran,
    tanggalCetak,
    kelas,
    jadwals,
    guruGroups,
    totalJpPerKelas,
    totalJpKeseluruhan,
    preview = false,
}) {
    const scheduleGrid = useMemo(() => ({
        ...createScheduleGrid(jadwals),
        tahunAjaran,
        tanggalCetak,
        semester: tahunAjaran?.semester,
    }), [jadwals, tahunAjaran, tanggalCetak]);

    useEffect(() => {
        if (!tahunAjaran) {
            return undefined;
        }

        if (preview || new URLSearchParams(window.location.search).get('preview') === '1') {
            return undefined;
        }

        const printTimer = window.setTimeout(() => window.print(), 500);

        return () => window.clearTimeout(printTimer);
    }, [tahunAjaran]);

    return (
        <div className="schedule-print-root print-area">
            <Head title="Cetak Jadwal Pelajaran" />
            <style>{`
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
                .class-jp-column { width: ${Math.max(3, 50 / Math.max(kelas.length, 1))}%; }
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
            `}</style>
            {!preview ? <PrintToolbar /> : null}
            <TimetablePage
                classes={kelas}
                scheduleGrid={scheduleGrid}
            />
            <TeacherAssignmentPage
                classes={kelas}
                guruGroups={guruGroups}
                totalJpPerKelas={totalJpPerKelas}
                totalJpKeseluruhan={totalJpKeseluruhan}
                scheduleGrid={scheduleGrid}
            />
        </div>
    );
}
