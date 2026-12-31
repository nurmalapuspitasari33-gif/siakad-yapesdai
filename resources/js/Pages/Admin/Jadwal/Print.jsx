import { Head, usePoll } from '@inertiajs/react';
import { Fragment, useEffect, useMemo, useState } from 'react';
import { sortTimetableClasses } from '@/Components/Admin/timetableClassSorting';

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

const PRINT_MODES = [
    { value: 'all', label: 'Semua (Induk + Kode Guru)' },
    { value: 'timetable', label: 'Jadwal Induk Saja' },
    { value: 'assignments', label: 'Daftar Kode Guru Saja' },
    { value: 'class-timetables', label: 'Jadwal per Kelas' },
    { value: 'teacher-timetables', label: 'Jadwal per Guru' },
    { value: 'all-teachers-recap', label: 'Rekap Semua Guru (1 Minggu)' },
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

    if (match) {
        return match.abbreviation;
    }

    const explicitAbbreviation = String(subject?.singkatan ?? '').trim();
    if (explicitAbbreviation) {
        return explicitAbbreviation.toUpperCase();
    }

    if (code && code.length <= 8) {
        return code;
    }

    return name.split(' ').filter(Boolean).map((word) => word[0]).join('').slice(0, 5).toUpperCase() || '—';
}

function formatSemester(semester) {
    if (semester === 'ganjil') {
        return 'GANJIL';
    }

    if (semester === 'genap') {
        return 'GENAP';
    }

    return '—';
}

function scheduleKey(day, classId, period) {
    return `${String(day).toLowerCase()}:${classId}:${period}`;
}

function teacherIdentity(teacher) {
    if (teacher?.id !== null && teacher?.id !== undefined && Number(teacher.id) >= 0) {
        return String(teacher.id);
    }

    return `name:${normalizeText(teacher?.nama_lengkap)}`;
}

function teacherIdentityForGroup(teacher) {
    return Number(teacher.id) < 0
        ? `name:${normalizeText(teacher.nama_lengkap)}`
        : String(teacher.id);
}

function matrixTeacherColor(teacherId) {
    const identity = String(teacherId ?? 'guru');
    const numericId = Number(teacherId);
    let hash = 0;
    for (const character of identity) {
        hash = ((hash << 5) - hash + character.charCodeAt(0)) | 0;
    }

    const hue = Number.isFinite(numericId) && numericId > 0
        ? (numericId * 137.508) % 360
        : Math.abs(hash) % 360;
    const saturation = 0.82;
    const lightness = 0.38;
    const chroma = (1 - Math.abs(2 * lightness - 1)) * saturation;
    const hueSector = hue / 60;
    const secondary = chroma * (1 - Math.abs((hueSector % 2) - 1));
    let channels;

    if (hueSector < 1) {
        channels = [chroma, secondary, 0];
    } else if (hueSector < 2) {
        channels = [secondary, chroma, 0];
    } else if (hueSector < 3) {
        channels = [0, chroma, secondary];
    } else if (hueSector < 4) {
        channels = [0, secondary, chroma];
    } else if (hueSector < 5) {
        channels = [secondary, 0, chroma];
    } else {
        channels = [chroma, 0, secondary];
    }

    const match = lightness - chroma / 2;
    const luminance = channels
        .map((channel) => {
            const srgb = channel + match;
            return srgb <= 0.04045
                ? srgb / 12.92
                : ((srgb + 0.055) / 1.055) ** 2.4;
        })
        .reduce((total, channel, index) => total + channel * [0.2126, 0.7152, 0.0722][index], 0);
    const whiteContrast = 1.05 / (luminance + 0.05);
    const darkContrast = (luminance + 0.05) / 0.05;

    return {
        backgroundColor: `hsl(${hue.toFixed(2)} 82% 38%)`,
        color: whiteContrast >= darkContrast ? '#FFFFFF' : '#111827',
    };
}

function safeSegments(schedule) {
    const day = String(schedule.hari ?? '').toLowerCase();
    const firstPeriod = Number(schedule.jam_ke_mulai);
    const lastPeriod = firstPeriod + (Number(schedule.jumlah_jp) || 1) - 1;
    const maximumPeriod = day === 'jumat' ? 5 : 9;
    const ranges = BREAK_SAFE_PERIOD_RANGES[day];

    if (!ranges || firstPeriod < 1 || lastPeriod > maximumPeriod) {
        return [];
    }

    const segments = [];
    let currentPeriod = firstPeriod;

    while (currentPeriod <= lastPeriod) {
        const range = ranges.find(([start, end]) => currentPeriod >= start && currentPeriod <= end);

        if (!range) {
            return [];
        }

        const segmentEnd = Math.min(range[1], lastPeriod);
        segments.push({
            start: currentPeriod,
            end: segmentEnd,
            periods: Array.from(
                { length: segmentEnd - currentPeriod + 1 },
                (_, index) => currentPeriod + index,
            ),
        });
        currentPeriod = segmentEnd + 1;
    }

    return segments;
}

function createScheduleGrid(schedules, getGroupId = (schedule) => schedule.kelas_id) {
    const occupants = new Map();
    const segments = [];
    const mappedScheduleIds = new Set();

    schedules.forEach((schedule) => {
        const day = String(schedule.hari ?? '').toLowerCase();
        const scheduleSegments = safeSegments(schedule);
        const openingActivityUsesFirstPeriod = ['senin', 'sabtu'].includes(day)
            && Number(schedule.jam_ke_mulai) === 1;

        if (!scheduleSegments.length || openingActivityUsesFirstPeriod) {
            return;
        }

        mappedScheduleIds.add(schedule.id);
        scheduleSegments.forEach((segment) => {
            segments.push({ schedule, segment });
            segment.periods.forEach((period) => {
                const key = scheduleKey(day, getGroupId(schedule), period);
                occupants.set(key, [...(occupants.get(key) ?? []), schedule]);
            });
        });
    });

    const mergedStarts = new Map();
    const mergedCovered = new Set();
    const mergedSchedulesBySlot = new Map();

    segments.forEach(({ schedule, segment }) => {
        const hasConflict = segment.periods.some((period) => (
            (occupants.get(scheduleKey(schedule.hari, getGroupId(schedule), period)) ?? []).length > 1
        ));

        if (hasConflict) {
            return;
        }

        const startKey = scheduleKey(schedule.hari, getGroupId(schedule), segment.start);
        mergedStarts.set(startKey, {
            schedule,
            rowSpan: segment.periods.length,
            endsDay: segment.end === (String(schedule.hari).toLowerCase() === 'jumat' ? 5 : 9),
        });
        segment.periods.forEach((period) => {
            const key = scheduleKey(schedule.hari, getGroupId(schedule), period);
            mergedSchedulesBySlot.set(
                key,
                new Set([...(mergedSchedulesBySlot.get(key) ?? []), schedule.id]),
            );
            if (period !== segment.start) {
                mergedCovered.add(key);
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

function activityRow(key, activity, time = '', period = '') {
    return { key, type: 'activity', activity, time, period };
}

function rowsForDay(day, customPeriodLabels = []) {
    const rows = [];
    const customFridayCeremony = day.value === 'jumat'
        ? customPeriodLabels.find((period) => (
            period.day_of_week === 'jumat'
            && period.start_time === '10:40'
            && period.end_time === '11:00'
            && period.period_type === 'ceremony'
        ))
        : null;
    const times = day.value === 'jumat'
        ? FRIDAY_PERIOD_TIMES.map((time, index) => (
            customFridayCeremony && index === 4 ? '10.00-10.40' : time
        ))
        : PERIOD_TIMES;
    const openingActivities = {
        senin: 'UPACARA/PEMBINAAN KESISWAAN&BK/APEL/PEMBINAAN KESISWAAN&BK',
        sabtu: 'SABTU SEHAT/MUJAHADAH',
    };

    for (let period = 1; period <= day.periods; period += 1) {
        const time = times[period - 1];

        if (period === 1 && openingActivities[day.value]) {
            rows.push(activityRow(`opening-${day.value}`, openingActivities[day.value], time, period));
        } else {
            rows.push({ key: `period-${period}`, type: 'period', period, time });
        }

        if (period === 4) {
            rows.push(activityRow('duha', 'SHOLAT DUHA BERJAMAAH / ISTIRAHAT', '09.40-10.00'));
        }

        if (period === 7 && day.value !== 'jumat') {
            rows.push(activityRow('dzuhur', 'SHOLAT DZUHUR BERJAMAAH', '12.00-12.30'));
        }

        if (period === 5 && customFridayCeremony) {
            rows.push(activityRow(
                'custom-friday-ceremony',
                customFridayCeremony.label || 'UPACARA',
                '10.40-11.00',
            ));
        }
    }

    return rows;
}

function TeacherCode({ schedule }) {
    return <strong className="teacher-code">{schedule.guru?.kode_guru || '—'}</strong>;
}

function ScheduleConflictIndicator({ count }) {
    return (
        <div className="schedule-conflict-indicator" role="alert">
            KONFLIK
            <span>{count} jadwal</span>
        </div>
    );
}

function ScheduleCell({ schedules }) {
    if (schedules.length > 1) {
        return <ScheduleConflictIndicator count={schedules.length} />;
    }

    return (
        <div className="schedule-cell-content">
            {schedules.map((schedule) => (
                <div className="schedule-entry" key={schedule.id}>
                    <strong className="subject-abbreviation">
                        {subjectAbbreviation(schedule.mataPelajaran)}
                    </strong>
                    <TeacherCode schedule={schedule} />
                </div>
            ))}
        </div>
    );
}

function ClassHeaders({ classes, placeholder = 'KELAS' }) {
    if (!classes.length) {
        return <th className="class-heading">{placeholder}</th>;
    }

    return classes.map((kelas) => {
        const classHeader = kelas.nama_kelas.match(/^(XII|XI|X)\s+(.+)$/);

        return (
            <th className="class-heading" key={kelas.id}>
                {classHeader ? (
                    <>
                        <span>{classHeader[1]}</span>
                        <span>{classHeader[2]}</span>
                    </>
                ) : kelas.nama_kelas}
            </th>
        );
    });
}

function TimetablePage({ classes, scheduleGrid, denseClassLayout }) {
    const classColumns = classes.length || 1;

    return (
        <section className="print-paper timetable-paper timetable-induk">
            <div className="paper-content timetable-content">
                <header className="print-title">
                    <h1>JADWAL MATA PELAJARAN SEMESTER {formatSemester(scheduleGrid.semester)}</h1>
                    <h2>TAHUN AJARAN {scheduleGrid.tahunAjaran?.nama_tahun ?? '—'}</h2>
                    <h2>SMK AL MU&apos;ALLIM KESUGIHAN</h2>
                </header>
                <div className="timetable-table-scroll">
                <table
                    className={`print-table timetable${denseClassLayout ? ' timetable-dense' : ''}`}
                >
                    <colgroup>
                        <col className="day-column" />
                        <col className="time-column" />
                        <col className="period-column" />
                        {(classes.length ? classes : [{ id: 'empty' }]).map((kelas) => (
                            <col className="class-column" key={kelas.id} />
                        ))}
                    </colgroup>
                    <thead>
                        <tr>
                            <th className="day-heading">HARI</th>
                            <th>WAKTU</th>
                            <th className="period-heading">JAM<br />KE-</th>
                            <ClassHeaders classes={classes} />
                        </tr>
                    </thead>
                    <tbody>
                        {DAYS.map((day) => {
                            const rows = rowsForDay(day, scheduleGrid.customPeriodLabels);

                            return rows.map((row, rowIndex) => (
                                <tr
                                    key={`${day.value}-${row.key}`}
                                    className={[
                                        rowIndex === rows.length - 1 ? 'day-end' : '',
                                        row.type === 'activity' ? 'activity-row' : '',
                                    ].filter(Boolean).join(' ')}
                                >
                                    {rowIndex === 0 && (
                                        <th className="day-name" rowSpan={rows.length}>{day.label}</th>
                                    )}
                                    <td className="time-cell">{row.time}</td>
                                    <td className="period-cell">{row.period}</td>
                                    {row.type === 'activity' ? (
                                        <td className="activity-cell" colSpan={classColumns}>{row.activity}</td>
                                    ) : (
                                        (classes.length ? classes : [{ id: 'empty' }]).map((kelas) => {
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
                                                        <ScheduleCell schedules={[merged.schedule]} />
                                                    </td>
                                                );
                                            }

                                            const schedules = (scheduleGrid.occupants.get(key) ?? [])
                                                .filter((schedule) => !scheduleGrid.mergedSchedulesBySlot
                                                    .get(key)?.has(schedule.id));

                                            return (
                                                <td className="subject-cell" key={kelas.id}>
                                                    {schedules.length ? <ScheduleCell schedules={schedules} /> : null}
                                                </td>
                                            );
                                        })
                                    )}
                                </tr>
                            ));
                        })}
                    </tbody>
                </table>
                </div>
                <footer className="page-footer timetable-footer">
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
                            NB: Melaksanakan sholat Duha 15 menit di mushola pada jam sebelum istirahat dan didampingi oleh guru mapel jam ke-4.
                        </p>
                        <div className="signature">
                            <span>Kesugihan, {scheduleGrid.tanggalCetak}</span>
                            <span>Kepala Sekolah</span>
                            <span className="timetable-signature-spacer" aria-hidden="true" />
                            <strong>Mochammad Habibulloh, M.Pd.</strong>
                        </div>
                    </div>
                </footer>
            </div>
        </section>
    );
}

function TeacherAssignmentPage({
    classes,
    guruGroups,
    totalJpPerKelas,
    totalJpKeseluruhan,
    scheduleGrid,
    rowCount,
    assignmentFontSize,
    isSecondPage,
}) {
    const classColumns = classes.length || 1;

    return (
        <section className={`print-paper assignment-paper kode-guru${isSecondPage ? ' second-print-page' : ''}`}>
            <div className="paper-content assignment-content">
                <header className="print-title">
                    <h1>PEMBAGIAN TUGAS MENGAJAR &amp; DAFTAR KODE GURU</h1>
                    <h2>
                        SEMESTER {formatSemester(scheduleGrid.semester)}
                        {' '}TAHUN AJARAN {scheduleGrid.tahunAjaran?.nama_tahun ?? '—'}
                    </h2>
                    <h2>SMK AL MU&apos;ALLIM KESUGIHAN</h2>
                </header>
                <div className="assignment-table-scroll">
                <table
                    className="print-table assignments-table assignment-task-table"
                    style={{ fontSize: `${assignmentFontSize}pt` }}
                >
                    <colgroup>
                        <col className="number-column" />
                        <col className="teacher-column" />
                        <col className="code-column" />
                        <col className="subject-column" />
                        {(classes.length ? classes : [{ id: 'empty' }]).map((kelas) => (
                            <col
                                className="class-jp-column"
                                key={kelas.id}
                            />
                        ))}
                        <col className="sum-column" />
                        <col className="teacher-total-column" />
                    </colgroup>
                    <thead>
                        <tr>
                            <th className="number-heading">NO</th>
                            <th className="teacher-name-heading">NAMA GURU</th>
                            <th className="teacher-code-heading">KODE</th>
                            <th className="assignment-subject-heading">MATA PELAJARAN</th>
                            <ClassHeaders classes={classes} />
                            <th className="jp-total-heading assignment-two-line-heading">
                                <span>JML</span>
                                <span>JP</span>
                            </th>
                            <th className="teacher-total-heading assignment-two-line-heading">
                                <span>TOTAL</span>
                                <span>JP</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {!guruGroups.length ? (
                            <tr>
                                <td colSpan={classColumns + 6}>Belum ada penugasan mengajar pada tahun ajaran ini.</td>
                            </tr>
                        ) : guruGroups.map((guru, guruIndex) => guru.subjects.map((subject, subjectIndex) => (
                            <tr key={`${guru.id}-${subject.id}`}>
                                {subjectIndex === 0 && (
                                    <>
                                        <td className="number-cell" rowSpan={guru.subjects.length}>{guruIndex + 1}</td>
                                        <td className="teacher-name-cell" rowSpan={guru.subjects.length}>{guru.nama_lengkap}</td>
                                        <td className="teacher-code-cell" rowSpan={guru.subjects.length}>
                                            {guru.kode_guru || '—'}
                                        </td>
                                    </>
                                )}
                                <td className="assignment-subject-cell">
                                    {subject.nama_mapel || subjectAbbreviation(subject)}
                                </td>
                                {(classes.length ? classes : [{ id: 'empty' }]).map((kelas) => (
                                    <td className="numeric-cell" key={kelas.id}>{subject.kelasJp[kelas.id] || ''}</td>
                                ))}
                                <td className="numeric-cell jp-total-cell">{subject.totalJp}</td>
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
                                <th className="numeric-cell" key={kelas.id}>{totalJpPerKelas[kelas.id] || 0}</th>
                            ))}
                            <th className="numeric-cell" colSpan={2}>{totalJpKeseluruhan}</th>
                        </tr>
                    </tbody>
                </table>
                </div>
                <footer className="page-footer assignment-footer">
                    <div className="signature">
                        <span>Kesugihan, {scheduleGrid.tanggalCetak}</span>
                        <span>Kepala Sekolah</span>
                        <span className="assignment-signature-spacer" aria-hidden="true" />
                        <strong>Mochammad Habibulloh, M.Pd.</strong>
                    </div>
                </footer>
            </div>
        </section>
    );
}

function schedulesAtCell(scheduleGrid, day, groupId, period) {
    const key = scheduleKey(day, groupId, period);

    if (scheduleGrid.mergedCovered.has(key)) {
        return null;
    }

    const merged = scheduleGrid.mergedStarts.get(key);
    if (merged) {
        return { schedules: [merged.schedule], rowSpan: merged.rowSpan };
    }

    const schedules = (scheduleGrid.occupants.get(key) ?? [])
        .filter((schedule) => !scheduleGrid.mergedSchedulesBySlot.get(key)?.has(schedule.id));

    return { schedules, rowSpan: 1 };
}

function IndividualScheduleEntry({ schedule, teacherView }) {
    return (
        <div className="individual-schedule-entry">
            <strong title={schedule.mataPelajaran?.nama_mapel}>
                {subjectAbbreviation(schedule.mataPelajaran)}
            </strong>
            <span>{teacherView
                ? (schedule.kelas || 'Kelas tidak diketahui')
                : (schedule.guru?.nama_lengkap || 'Guru tidak diketahui')}
            </span>
            {schedule.ruang && <small>Ruang {schedule.ruang}</small>}
        </div>
    );
}

function IndividualScheduleTable({ schedules, groupId, teacherView = false }) {
    const scheduleGrid = createScheduleGrid(
        schedules,
        teacherView ? (schedule) => teacherIdentity(schedule.guru) : undefined,
    );

    return (
        <div className="individual-schedule-table-wrap">
            <table className="print-table individual-schedule-table">
                <colgroup>
                    <col className="individual-period-column" />
                    <col className="individual-time-column" />
                    {DAYS.map((day) => <col className="individual-day-column" key={day.value} />)}
                </colgroup>
                <thead>
                    <tr>
                        <th className="individual-period-heading" rowSpan={2}>
                            JAM<br />KE-
                        </th>
                        <th rowSpan={2}>WAKTU</th>
                        <th colSpan={DAYS.length}>HARI</th>
                    </tr>
                    <tr>
                        {DAYS.map((day) => <th key={day.value}>{day.label.toUpperCase()}</th>)}
                    </tr>
                </thead>
                <tbody>
                    {Array.from({ length: 9 }, (_, index) => index + 1).map((period) => {
                        const regularTime = PERIOD_TIMES[period - 1];
                        const fridayTime = FRIDAY_PERIOD_TIMES[period - 1];

                        return (
                            <Fragment key={`period-${period}`}>
                                <tr className="individual-period-row">
                                    <th className="individual-period-cell">{period}</th>
                                    <td className="individual-time-cell">
                                        {period === 5 ? (
                                            <>10.00-10.40<br />Jumat 10.00-11.00</>
                                        ) : regularTime}
                                    </td>
                                    {DAYS.map((day) => {
                                        if (day.value === 'jumat' && !fridayTime) {
                                            return <td key={day.value} />;
                                        }

                                        const openingActivity = period === 1
                                            ? {
                                                senin: 'UPACARA / PEMBINAAN',
                                                sabtu: 'SABTU SEHAT / MUJAHADAH',
                                            }[day.value]
                                            : null;

                                        if (openingActivity) {
                                            return (
                                                <td className="individual-activity-cell" key={day.value}>
                                                    {openingActivity}
                                                </td>
                                            );
                                        }

                                        const cell = schedulesAtCell(scheduleGrid, day.value, groupId, period);

                                        if (!cell) {
                                            return null;
                                        }

                                        return (
                                            <td key={day.value} rowSpan={cell.rowSpan}>
                                                {cell.schedules.length > 1 ? (
                                                    <ScheduleConflictIndicator count={cell.schedules.length} />
                                                ) : cell.schedules.map((schedule) => (
                                                    <IndividualScheduleEntry
                                                        key={schedule.id}
                                                        schedule={schedule}
                                                        teacherView={teacherView}
                                                    />
                                                ))}
                                            </td>
                                        );
                                    })}
                                </tr>
                                {period === 4 && (
                                    <tr className="individual-break-row">
                                        <th colSpan={2}>09.40–10.00</th>
                                        <td colSpan={DAYS.length}>SHOLAT DUHA BERJAMAAH / ISTIRAHAT</td>
                                    </tr>
                                )}
                                {period === 7 && (
                                    <tr className="individual-break-row">
                                        <th colSpan={2}>12.00–12.30</th>
                                        <td colSpan={DAYS.length}>SHOLAT DZUHUR BERJAMAAH</td>
                                    </tr>
                                )}
                            </Fragment>
                        );
                    })}
                </tbody>
            </table>
        </div>
    );
}

function ClassScheduleCard({ kelas, schedules, scheduleGrid }) {
    return (
        <section className="print-paper individual-schedule-sheet class-schedule-sheet">
            <div className="paper-content individual-schedule-content">
                <header className="individual-schedule-heading">
                    <h1>SMK AL MU&apos;ALLIM KESUGIHAN</h1>
                    <h2>JADWAL PELAJARAN · TAHUN AJARAN {scheduleGrid.tahunAjaran?.nama_tahun ?? '—'}</h2>
                    <h2>SEMESTER {formatSemester(scheduleGrid.semester)}</h2>
                    <div className="individual-schedule-meta">
                        <strong>{kelas.nama_kelas}</strong>
                        {kelas.wali_kelas && <span>Wali Kelas: {kelas.wali_kelas}</span>}
                    </div>
                </header>
                <IndividualScheduleTable schedules={schedules} groupId={kelas.id} />
            </div>
        </section>
    );
}

function ClassSchedulePages({ classes, schedules, selectedClassId, scheduleGrid }) {
    const selectedClasses = selectedClassId === 'all'
        ? classes
        : classes.filter((kelas) => String(kelas.id) === selectedClassId);

    if (!selectedClasses.length) {
        return <p className="individual-schedule-empty">Tidak ada kelas untuk ditampilkan.</p>;
    }

    return selectedClasses.map((kelas) => (
        <ClassScheduleCard
            key={kelas.id}
            kelas={kelas}
            schedules={schedules.filter((schedule) => String(schedule.kelas_id) === String(kelas.id))}
            scheduleGrid={scheduleGrid}
        />
    ));
}

function TeacherScheduleCard({ teacher, scheduleGrid }) {
    return (
        <article className="individual-schedule-card teacher-schedule-card">
            <header className="individual-schedule-heading">
                <h1>SMK AL MU&apos;ALLIM KESUGIHAN</h1>
                <h2>JADWAL MENGAJAR · TAHUN AJARAN {scheduleGrid.tahunAjaran?.nama_tahun ?? '—'}</h2>
                <h2>SEMESTER {formatSemester(scheduleGrid.semester)}</h2>
                <div className="individual-schedule-meta">
                    <strong>{teacher.nama_lengkap}</strong>
                    <span>Kode: {teacher.kode_guru || '—'}</span>
                    <span>Total JP: {teacher.totalJp}</span>
                </div>
            </header>
            <IndividualScheduleTable
                schedules={teacher.schedules}
                groupId={teacher.identity}
                teacherView
            />
        </article>
    );
}

function AllTeachersWeeklyRecap({ teachers, scheduleGrid }) {
        const activeTeachers = useMemo(() => teachers
            .filter((teacher) => teacher.schedules.length > 0)
            .sort((first, second) => (
                String(first.kode_guru ?? '').localeCompare(
                    String(second.kode_guru ?? ''),
                    'id',
                    { numeric: true, sensitivity: 'base' },
                )
                || first.nama_lengkap.localeCompare(second.nama_lengkap, 'id', {
                    numeric: true,
                    sensitivity: 'base',
                })
            )),
        [teachers]);
        const teacherGrid = useMemo(
            () => createScheduleGrid(
                scheduleGrid?.jadwals ?? [],
                (schedule) => teacherIdentity(schedule.guru),
            ),
            [scheduleGrid?.jadwals],
        );
        const slotSchedules = (teacher, day, period) => (
            teacherGrid.occupants.get(scheduleKey(day, teacher.identity, period)) ?? []
        );
        const classLabelParts = (schedules) => [...new Set(schedules
            .map((schedule) => schedule.kelas)
            .filter(Boolean))];
        const splitClassName = (className) => {
            const match = className.match(/^(XII|XI|X)\s+(.+?)(?:\s+(\d+))?$/);
            return match
                ? [match[1], match[2], match[3]].filter(Boolean)
                : [className];
        };
        const emptyTeacherCount = (day, period) => activeTeachers.filter(
            (teacher) => slotSchedules(teacher, day, period).length === 0,
        ).length;

        return (
            <section className="print-paper weekly-recap-sheet">
                <div className="paper-content weekly-recap-content">
                    <header className="print-title weekly-recap-title">
                        <h1>REKAP SEMUA GURU (1 MINGGU)</h1>
                        <h2>TAHUN AJARAN {scheduleGrid.tahunAjaran?.nama_tahun ?? '—'}</h2>
                        <h2>SEMESTER {formatSemester(scheduleGrid.semester)}</h2>
                        <h2>SMK AL MU&apos;ALLIM KESUGIHAN</h2>
                    </header>
                    <div className="weekly-recap-table-wrap">
                        <table className="print-table weekly-recap-table">
                            <colgroup>
                                <col className="weekly-recap-number-column" />
                                <col className="weekly-recap-code-column" />
                                <col className="weekly-recap-name-column" />
                                <col className="weekly-recap-total-column" />
                                {DAYS.flatMap((day) => Array.from({ length: 9 }, (_, index) => (
                                    <col key={`${day.value}-${index + 1}`} className="weekly-recap-slot-column" />
                                )))}
                            </colgroup>
                            <thead>
                                <tr>
                                    <th rowSpan={2}>NO</th>
                                    <th rowSpan={2}>KODE</th>
                                    <th rowSpan={2}>NAMA GURU</th>
                                    <th rowSpan={2}>TOTAL JP</th>
                                    {DAYS.map((day, dayIndex) => (
                                        <th
                                            key={day.value}
                                            colSpan={9}
                                            className={dayIndex > 0 ? 'weekly-recap-day-start' : ''}
                                        >
                                            {day.label.toUpperCase()}
                                        </th>
                                    ))}
                                </tr>
                                <tr>
                                    {DAYS.flatMap((day, dayIndex) => Array.from({ length: 9 }, (_, index) => (
                                        <th
                                            key={`${day.value}-${index + 1}`}
                                            className={dayIndex > 0 && index === 0 ? 'weekly-recap-day-start' : ''}
                                        >
                                            {index + 1}
                                        </th>
                                    )))}
                                </tr>
                            </thead>
                            <tbody>
                                {activeTeachers.map((teacher, index) => (
                                    <tr key={teacher.identity}>
                                        <td className="weekly-recap-number">{index + 1}</td>
                                        <td className="weekly-recap-code">{teacher.kode_guru || '—'}</td>
                                        <td className="weekly-recap-name">{teacher.nama_lengkap}</td>
                                        <td className="weekly-recap-total">{teacher.totalJp}</td>
                                        {DAYS.flatMap((day, dayIndex) => Array.from({ length: 9 }, (_, periodIndex) => {
                                            const period = periodIndex + 1;
                                            const isActive = period <= day.periods;
                                            const schedules = isActive
                                                ? slotSchedules(teacher, day.value, period)
                                                : [];
                                            const classLabels = schedules.length ? classLabelParts(schedules) : [];
                                            const colors = matrixTeacherColor(teacher.id);

                                            return (
                                                <td
                                                    key={`${teacher.identity}-${day.value}-${period}`}
                                                    className={classLabels.length ? 'weekly-recap-filled' : 'weekly-recap-empty'}
                                                    style={classLabels.length
                                                        ? {
                                                            backgroundColor: colors.backgroundColor,
                                                            color: colors.color,
                                                        }
                                                        : undefined}
                                                >
                                                    {classLabels.map((className, classIndex) => (
                                                        <span className="weekly-recap-class-label" key={`${className}-${classIndex}`}>
                                                            {splitClassName(className).map((part, partIndex) => (
                                                                <span key={`${part}-${partIndex}`}>{part}</span>
                                                            ))}
                                                        </span>
                                                    ))}
                                                </td>
                                            );
                                        }))}
                                    </tr>
                                ))}
                                {!activeTeachers.length && (
                                    <tr>
                                        <td colSpan={58} className="weekly-recap-empty-state">
                                            Tidak ada guru aktif pada jadwal.
                                        </td>
                                    </tr>
                                )}
                                <tr className="weekly-recap-empty-row">
                                    <th colSpan={4}>GURU KOSONG</th>
                                    {DAYS.flatMap((day, dayIndex) => Array.from({ length: 9 }, (_, periodIndex) => {
                                        const period = periodIndex + 1;
                                        const isActive = period <= day.periods;

                                        return (
                                            <td
                                                key={`${day.value}-${period}`}
                                                className={dayIndex > 0 && periodIndex === 0 ? 'weekly-recap-day-start' : ''}
                                            >
                                                {isActive ? emptyTeacherCount(day.value, period) : '—'}
                                            </td>
                                        );
                                    }))}
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <footer className="page-footer weekly-recap-footer">
                        <div className="signature">
                            <span>Kesugihan, {scheduleGrid.tanggalCetak}</span>
                            <span>Kepala Sekolah</span>
                            <span className="weekly-recap-signature-spacer" aria-hidden="true" />
                            <strong>Mochammad Habibulloh, M.Pd.</strong>
                        </div>
                    </footer>
                </div>
            </section>
        );
}

function TeacherSchedulePages({ teachers, selectedTeacherId, teachersPerPage, scheduleGrid }) {
    const selectedTeachers = selectedTeacherId === 'all'
        ? teachers
        : teachers.filter((teacher) => String(teacher.id) === selectedTeacherId);
    const pageSize = teachersPerPage === '2' ? 2 : 1;
    const pages = [];

    for (let index = 0; index < selectedTeachers.length; index += pageSize) {
        pages.push(selectedTeachers.slice(index, index + pageSize));
    }

    if (!pages.length) {
        return <p className="individual-schedule-empty">Tidak ada guru untuk ditampilkan.</p>;
    }

    return pages.map((page, pageIndex) => (
        <section
            className={`print-paper individual-schedule-sheet teacher-schedule-sheet ${
                pageSize === 2 ? 'two-teachers-per-page' : 'one-teacher-per-page'
            }`}
            key={pageIndex}
        >
            <div className="teacher-schedule-cards">
                {page.map((teacher) => (
                    <TeacherScheduleCard
                        key={teacher.identity}
                        teacher={teacher}
                        scheduleGrid={scheduleGrid}
                    />
                ))}
            </div>
        </section>
    ));
}

function PrintToolbar({
    mode,
    onModeChange,
    tahunAjaran,
    classes,
    teachers,
    selectedClassId,
    onSelectedClassChange,
    selectedTeacherId,
    onSelectedTeacherChange,
    teachersPerPage,
    onTeachersPerPageChange,
}) {
    return (
        <div className="print-toolbar no-print">
            <label>
                <span>Pilihan cetak</span>
                <select value={mode} onChange={(event) => onModeChange(event.target.value)}>
                    {PRINT_MODES.map((option) => (
                        <option key={option.value} value={option.value}>{option.label}</option>
                    ))}
                </select>
            </label>
            {mode === 'class-timetables' && (
                <label>
                    <span>Kelas</span>
                    <select value={selectedClassId} onChange={(event) => onSelectedClassChange(event.target.value)}>
                        <option value="all">Semua Kelas</option>
                        {classes.map((kelas) => (
                            <option key={kelas.id} value={String(kelas.id)}>{kelas.nama_kelas}</option>
                        ))}
                    </select>
                </label>
            )}
            {mode === 'teacher-timetables' && (
                <>
                    <label>
                        <span>Guru</span>
                        <select
                            value={selectedTeacherId}
                            onChange={(event) => onSelectedTeacherChange(event.target.value)}
                        >
                            <option value="all">Semua Guru</option>
                            {teachers.map((teacher) => (
                                <option key={teacher.identity} value={String(teacher.id)}>
                                    {teacher.nama_lengkap}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label>
                        <span>Guru per halaman</span>
                        <select value={teachersPerPage} onChange={(event) => onTeachersPerPageChange(event.target.value)}>
                            <option value="1">1 guru per halaman</option>
                            <option value="2">2 guru per halaman</option>
                        </select>
                    </label>
                </>
            )}
            <button type="button" onClick={() => window.print()}>Cetak / Simpan PDF</button>
            <a href={route('admin.jadwal.index', {
                tahun_ajaran_id: tahunAjaran?.id,
                semester: tahunAjaran?.semester,
            })}
            >
                Kembali
            </a>
        </div>
    );
}

function initialPrintMode() {
    if (typeof window === 'undefined') {
        return 'all';
    }

    const mode = new URLSearchParams(window.location.search).get('mode');
    return PRINT_MODES.some((option) => option.value === mode) ? mode : 'all';
}

export default function JadwalPrint({
    tahunAjaran,
    tanggalCetak,
    kelas,
    jadwals,
    guruGroups,
    totalJpPerKelas,
    totalJpKeseluruhan,
    customPeriodLabels = [],
    preview = false,
    draftInfo = null,
}) {
    const [mode, setMode] = useState(initialPrintMode);
    const [selectedClassId, setSelectedClassId] = useState('all');
    const [selectedTeacherId, setSelectedTeacherId] = useState('all');
    const [teachersPerPage, setTeachersPerPage] = useState('1');
    usePoll(5000, { only: ['jadwals', 'draftInfo'] }, { autoStart: Boolean(draftInfo) });
    const orderedClasses = useMemo(
        () => sortTimetableClasses(kelas, (item) => item.nama_kelas),
        [kelas],
    );
    const scheduleGrid = useMemo(() => ({
        ...createScheduleGrid(jadwals),
        jadwals,
        tahunAjaran,
        tanggalCetak,
        semester: tahunAjaran?.semester,
        customPeriodLabels,
    }), [jadwals, tahunAjaran, tanggalCetak, customPeriodLabels]);
    const teachers = useMemo(() => {
        const teachersByIdentity = new Map();

        guruGroups.forEach((teacher) => {
            const identity = teacherIdentityForGroup(teacher);
            teachersByIdentity.set(identity, {
                ...teacher,
                identity,
                schedules: [],
            });
        });

        jadwals.forEach((schedule) => {
            const identity = teacherIdentity(schedule.guru);
            let teacher = teachersByIdentity.get(identity);

            if (!teacher) {
                teacher = {
                    id: schedule.guru?.id ?? identity,
                    identity,
                    nama_lengkap: schedule.guru?.nama_lengkap || 'Guru tidak diketahui',
                    kode_guru: schedule.guru?.kode_guru,
                    schedules: [],
                };
                teachersByIdentity.set(identity, teacher);
            }

            teacher.schedules.push(schedule);
        });

        return Array.from(teachersByIdentity.values()).map((teacher) => ({
            ...teacher,
            totalJp: teacher.schedules.reduce(
                (total, schedule) => total + (Number(schedule.jumlah_jp) || 0),
                0,
            ),
        }));
    }, [guruGroups, jadwals]);
    const denseClassLayout = orderedClasses.length > 12;
    const assignmentRowCount = guruGroups.reduce(
        (total, guru) => total + guru.subjects.length,
        1,
    );
    const assignmentFontSize = Math.max(
        denseClassLayout ? 3.2 : 4.2,
        Math.min(
            denseClassLayout ? 5.4 : 7,
            7 - Math.max(0, assignmentRowCount - 35) * 0.045 - Math.max(0, orderedClasses.length - 10) * 0.16,
        ),
    );
    useEffect(() => {
        if (!tahunAjaran || preview || mode === 'class-timetables' || mode === 'teacher-timetables') {
            return undefined;
        }

        const printTimer = window.setTimeout(() => window.print(), 500);
        return () => window.clearTimeout(printTimer);
    }, [mode, preview, tahunAjaran]);

    return (
        <main
            className={`jadwal-print-app mode-${mode}`}
            style={{
                '--period-row-height': '4mm',
                '--activity-row-height': '3mm',
                '--timetable-font-size': denseClassLayout ? '4.3pt' : '6pt',
                '--entry-font-size': denseClassLayout ? '3.8pt' : '5.4pt',
            }}
        >
            <Head title={draftInfo ? 'Pratinjau Draft Jadwal' : 'Cetak Jadwal Pelajaran'} />
            <style>{`
                ${mode === 'all-teachers-recap'
                    ? '@page { size: 330mm 215mm; margin: 4mm 5mm; }'
                    : '@page { size: 215mm 330mm; margin: 4mm 5mm; }'}
                @page jadwal-induk { size: 215mm 330mm; margin: 4mm 5mm; }
                @page kode-guru { size: 215mm 330mm; margin: 4mm 5mm; }
                @page teacher-recap { size: 330mm 215mm; margin: 4mm 5mm; }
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
                    .draft-preview-banner { display: none !important; }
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
                    .jadwal-print-app.mode-all-teachers-recap {
                        break-after: auto !important;
                        height: auto !important;
                        margin: 0 !important;
                        max-width: 100% !important;
                        overflow: visible !important;
                        page-break-after: auto !important;
                        padding: 0 !important;
                        width: 100% !important;
                        zoom: 1 !important;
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
                    .assignments-table { font-size: ${assignmentFontSize + 1.6}pt !important; }
                    .assignments-table th, .assignments-table td {
                        font-size: ${assignmentFontSize + 1.6}pt !important;
                        line-height: 1.25 !important;
                        padding: ${
                            assignmentRowCount > 40
                                ? '0.55mm'
                                : assignmentRowCount > 25
                                    ? '0.9mm'
                                    : '1.1mm'
                        } !important;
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
                    .mode-all-teachers-recap .weekly-recap-sheet,
                    .mode-all-teachers-recap .weekly-recap-content,
                    .mode-all-teachers-recap .weekly-recap-table-wrap {
                        height: auto !important;
                        margin: 0 !important;
                        max-width: 100% !important;
                        overflow: visible !important;
                        padding: 0 !important;
                        width: 100% !important;
                        zoom: 1 !important;
                    }
                    .mode-all-teachers-recap .weekly-recap-sheet {
                        break-after: auto !important;
                        break-before: auto !important;
                        break-inside: auto !important;
                        min-height: 0 !important;
                        page-break-after: auto !important;
                        page-break-before: auto !important;
                        page-break-inside: auto !important;
                    }
                    .mode-all-teachers-recap .weekly-recap-content {
                        min-height: 0 !important;
                    }
                    .mode-all-teachers-recap .weekly-recap-table {
                        height: auto !important;
                        max-width: 100% !important;
                    }
                    .mode-all-teachers-recap .weekly-recap-title {
                        line-height: 1.15 !important;
                        margin-bottom: 2mm !important;
                    }
                    .mode-all-teachers-recap .weekly-recap-table {
                        border-collapse: collapse !important;
                        font-size: 5pt !important;
                        height: auto !important;
                        max-width: 100% !important;
                        table-layout: fixed !important;
                        width: 100% !important;
                    }
                    .mode-all-teachers-recap .weekly-recap-table th,
                    .mode-all-teachers-recap .weekly-recap-table td {
                        font-size: 5pt !important;
                        line-height: 1.05 !important;
                        padding: 0.45mm 0.4mm !important;
                    }
                    .mode-all-teachers-recap .weekly-recap-number-column { width: 6mm !important; }
                    .mode-all-teachers-recap .weekly-recap-code-column { width: 13mm !important; }
                    .mode-all-teachers-recap .weekly-recap-name-column { width: 32mm !important; }
                    .mode-all-teachers-recap .weekly-recap-total-column { width: 10mm !important; }
                    .mode-all-teachers-recap .weekly-recap-slot-column { width: auto !important; }
                    .mode-all-teachers-recap .weekly-recap-filled {
                        background: #f1f5f9;
                        color: #000;
                        font-weight: 700;
                        -webkit-print-color-adjust: exact;
                        print-color-adjust: exact;
                    }
                    .mode-all-teachers-recap .weekly-recap-empty {
                        background: #fff !important;
                    }
                    .mode-all-teachers-recap .weekly-recap-footer {
                        break-inside: avoid;
                        display: flex;
                        justify-content: flex-end;
                        margin-top: 3mm !important;
                        overflow: visible !important;
                        page-break-inside: avoid;
                        padding-top: 0;
                        position: static;
                    }
                    .mode-all-teachers-recap .weekly-recap-footer .signature {
                        flex-basis: auto;
                        font-size: 5.5pt !important;
                        gap: 0.5mm;
                        line-height: 1;
                    }
                    .mode-all-teachers-recap .weekly-recap-footer .signature strong {
                        height: auto;
                        margin-top: 0;
                        line-height: 1;
                    }
                    .mode-all-teachers-recap .weekly-recap-signature-spacer {
                        display: block;
                        height: 7mm;
                    }
                    .mode-all-teachers-recap .weekly-recap-table tbody tr {
                        height: 4.3mm !important;
                    }
                    .mode-all-teachers-recap .weekly-recap-table tbody td {
                        line-height: 1.05 !important;
                        padding: 0.2mm 0.1mm !important;
                    }
                    .mode-all-teachers-recap .weekly-recap-day-start {
                        border-left: 1.5px solid #000 !important;
                    }
                    .mode-all-teachers-recap .weekly-recap-class-label {
                        display: block;
                        font-size: 3.6pt;
                        line-height: 0.85;
                        white-space: nowrap;
                    }
                    .mode-all-teachers-recap .weekly-recap-class-label > span {
                        display: block;
                        white-space: nowrap;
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
                    .assignment-task-table thead th.class-heading {
                        font-size: 0.82em !important;
                        line-height: 1.1 !important;
                        padding: 1px 0 !important;
                        text-align: center !important;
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
                    .assignment-task-table.assignments-table thead th.class-heading {
                        font-size: 0.82em !important;
                        line-height: 1.1 !important;
                        padding: 0.9mm 0.1mm !important;
                        text-align: center !important;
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
            `}</style>
            {draftInfo && (
                <aside className="draft-preview-banner" role="status" aria-live="polite">
                    <strong>
                        {draftInfo.status === 'draft'
                            ? `PRATINJAU DRAFT v${draftInfo.version} · BELUM DIPUBLIKASIKAN`
                            : `JADWAL TERBIT v${draftInfo.version}`}
                    </strong>
                    <span>{draftInfo.placed_blocks} blok terjadwal</span>
                    <span>{draftInfo.unplaced_cards} kartu belum ditempatkan</span>
                    <span>Data diperbarui otomatis setelah draft tersimpan.</span>
                </aside>
            )}
            <PrintToolbar
                mode={mode}
                onModeChange={setMode}
                tahunAjaran={tahunAjaran}
                classes={orderedClasses}
                teachers={teachers}
                selectedClassId={selectedClassId}
                onSelectedClassChange={setSelectedClassId}
                selectedTeacherId={selectedTeacherId}
                onSelectedTeacherChange={setSelectedTeacherId}
                teachersPerPage={teachersPerPage}
                onTeachersPerPageChange={setTeachersPerPage}
            />
            <div className="paper-stack">
                {(mode === 'all' || mode === 'timetable') && (
                    <TimetablePage
                        classes={orderedClasses}
                        scheduleGrid={scheduleGrid}
                        denseClassLayout={denseClassLayout}
                    />
                )}
                {(mode === 'all' || mode === 'assignments') && (
                    <TeacherAssignmentPage
                        classes={orderedClasses}
                        guruGroups={guruGroups}
                        totalJpPerKelas={totalJpPerKelas}
                        totalJpKeseluruhan={totalJpKeseluruhan}
                        scheduleGrid={scheduleGrid}
                        rowCount={assignmentRowCount}
                        assignmentFontSize={assignmentFontSize}
                        isSecondPage={mode === 'all'}
                    />
                )}
                {mode === 'class-timetables' && (
                    <ClassSchedulePages
                        classes={orderedClasses}
                        schedules={jadwals}
                        selectedClassId={selectedClassId}
                        scheduleGrid={scheduleGrid}
                    />
                )}
                {mode === 'teacher-timetables' && (
                    <TeacherSchedulePages
                        teachers={teachers}
                        selectedTeacherId={selectedTeacherId}
                        teachersPerPage={teachersPerPage}
                        scheduleGrid={scheduleGrid}
                    />
                )}
                {mode === 'all-teachers-recap' && (
                    <AllTeachersWeeklyRecap
                        teachers={teachers}
                        scheduleGrid={scheduleGrid}
                    />
                )}
            </div>
        </main>
    );
}
