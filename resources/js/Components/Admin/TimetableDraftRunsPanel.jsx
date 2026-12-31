import { memo, useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { getTimetablePlacementOptions } from './timetablePlacementOptions';
import {
    buildTimetableGridOccupancy,
    getTimetableGridPlacementAvailability,
    getTimetableGridSwapTarget,
} from './timetableGridOccupancy';
import {
    compareTimetableClassNames,
    sortTimetableClasses,
    sortTimetableClassNames,
} from './timetableClassSorting';

const dayLabels = {
    senin: 'Senin',
    selasa: 'Selasa',
    rabu: 'Rabu',
    kamis: 'Kamis',
    jumat: 'Jumat',
    sabtu: 'Sabtu',
    minggu: 'Minggu',
};

const reasonLabels = {
    deferred_1jp: 'Ditunda (1 JP) — siap ditempatkan otomatis/manual.',
    invalid_split_pattern: 'Pola pembagian JP tidak valid.',
    joint_group_split_mismatch: 'Pola blok kelompok joint tidak sama.',
    joint_group_members_are_incompatible: 'Anggota kelompok joint tidak kompatibel.',
    joint_group_room_requirements_are_incompatible: 'Kebutuhan ruang kelompok joint tidak kompatibel.',
    required_room_group_unavailable: 'Kelompok ruang yang diwajibkan tidak aktif atau tidak tersedia.',
    required_room_group_has_no_rooms: 'Kelompok ruang yang diwajibkan belum memiliki nama ruang.',
    no_contiguous_lesson_slot: 'Tidak ada rentang slot pelajaran berurutan yang cukup.',
    forbidden_or_unavailable_slot: 'Slot dilarang atau tidak termasuk waktu tersedia.',
    no_room_candidate: 'Tidak ada ruang yang sesuai.',
    search_limit_reached: 'Batas pencarian tercapai; kartu dapat dicoba ditempatkan manual.',
    teacher_conflict: 'Bentrok dengan jadwal guru.',
    class_conflict: 'Bentrok dengan jadwal kelas.',
    room_conflict: 'Ruang sudah digunakan pada slot tersebut.',
    multiple_resource_conflicts: 'Semua kandidat slot berbenturan dengan guru, kelas, atau ruang.',
    resource_conflict: 'Bentrok dengan guru, kelas, atau ruang lain.',
};

const verificationItems = [
    ['class_conflicts', 'Konflik kelas'],
    ['teacher_conflicts', 'Konflik guru'],
    ['room_conflicts', 'Konflik ruang'],
    ['blocked_slot_violations', 'Pelanggaran slot'],
    ['target_jp_violations', 'Pelanggaran target JP'],
    ['unplaced_count', 'Kartu belum lengkap'],
];

const warningLabels = {
    same_lesson_card_day: 'Blok lesson card yang sama berada di hari yang sama',
    teacher_consecutive_jp: 'Guru mengajar minimal 5 JP berurutan',
    class_subject_daily_jp: 'Kelas dan mapel menumpuk minimal 5 JP sehari',
    class_teacher_daily_jp: 'Kelas dan guru menumpuk minimal 5 JP sehari',
};

async function requestJson(url, method = 'GET', body = null, signal) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    if (method !== 'GET' && method !== 'HEAD') {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        if (!csrfToken) {
            throw new Error('Token keamanan tidak tersedia. Muat ulang halaman sebelum mencoba lagi.');
        }

        headers['X-CSRF-TOKEN'] = csrfToken;
    }

    if (body !== null) {
        headers['Content-Type'] = 'application/json';
    }

    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers,
        body: body === null ? undefined : JSON.stringify(body),
        signal,
    });

    if (response.status === 204) {
        return {};
    }

    let payload = {};

    try {
        payload = await response.json();
    } catch {
        if (!response.ok) {
            throw new Error(`Permintaan draft gagal (HTTP ${response.status}).`);
        }
    }

    if (!response.ok) {
        const validationMessage = Object.values(payload.errors ?? {})
            .flat()
            .find((message) => typeof message === 'string');

        throw new Error(validationMessage ?? payload.message ?? 'Permintaan draft gagal diproses.');
    }

    return payload;
}

function termUrlParameters(term) {
    return {
        tahun_ajaran_id: term.id,
        semester: term.semester,
    };
}

function cardIdentity(card) {
    return Number(card.timetable_lesson_id ?? card.id);
}

function subjectColor(code = '') {
    let hash = 0;
    for (const character of String(code || 'mapel')) {
        hash = ((hash << 5) - hash + character.charCodeAt(0)) | 0;
    }

    return `hsl(${Math.abs(hash) % 360} 75% 88%)`;
}

function teacherColor(teacherId) {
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

function isMatrixLessonPeriod(period) {
    return period?.is_active
        && period.slot_type === 'lesson'
        && period.period_type === 'lesson';
}

function isCrossableMatrixBreak(period) {
    const type = String(period?.period_type ?? '').toLowerCase();

    return period?.slot_type === 'break'
        && ['break', 'prayer', 'rest', 'istirahat', 'duha', 'dzuhur'].includes(type);
}

function splitEntryIntoSegments(matrixPeriods, startIndex, duration) {
    const startPeriod = matrixPeriods[startIndex];
    if (!startPeriod) {
        return [];
    }

    const segments = [];
    let segment = [];
    let activePeriodCount = 0;
    let previousPeriod = null;

    for (let index = startIndex; index < matrixPeriods.length; index += 1) {
        const period = matrixPeriods[index];
        if (
            period.day_of_week !== startPeriod.day_of_week
            || (
                previousPeriod
                && Number(period.slot_order) !== Number(previousPeriod.slot_order) + 1
            )
        ) {
            break;
        }

        if (isMatrixLessonPeriod(period)) {
            segment.push(period);
            activePeriodCount += 1;
            if (activePeriodCount === Number(duration)) {
                break;
            }
        } else if (isCrossableMatrixBreak(period)) {
            if (segment.length) {
                segments.push(segment);
                segment = [];
            }
        } else {
            break;
        }

        previousPeriod = period;
    }

    if (segment.length) {
        segments.push(segment);
    }

    return segments;
}

function placementOptionsForReview(review, target, roomName = '') {
    const nextOrderByDay = new Map();
    const periods = (review?.period_options ?? [])
        .filter((period) => {
            const type = String(period.period_type ?? '').toLowerCase();

            return !(period.slot_type === 'break'
                && ['break', 'prayer', 'rest', 'istirahat', 'duha', 'dzuhur'].includes(type));
        })
        .map((period) => {
            const nextOrder = (nextOrderByDay.get(period.day_of_week) ?? 0) + 1;
            nextOrderByDay.set(period.day_of_week, nextOrder);

            return {
                ...period,
                slot_order: nextOrder,
            };
        });

    return getTimetablePlacementOptions(
        { ...review, period_options: periods },
        target,
        roomName,
    );
}

function blockKey(entry) {
    return `${Number(entry.timetable_lesson_id)}:${Number(entry.segment_number)}`;
}

function updateReviewBlocks(review, blocks, runPayload = null) {
    if (!review?.run || !blocks?.length) {
        return review;
    }

    const updates = new Map(blocks.map((block) => [blockKey(block), block]));
    const appliedKeys = new Set();
    const entries = (review.run.entries ?? []).map((entry) => {
        const key = blockKey(entry);
        const updatedBlock = updates.get(key);
        if (!updatedBlock) {
            return entry;
        }

        appliedKeys.add(key);

        return { ...entry, ...updatedBlock };
    });

    updates.forEach((block, key) => {
        if (!appliedKeys.has(key)) {
            entries.push(block);
        }
    });

    const nextRun = {
        ...review.run,
        entries,
    };
    if (runPayload?.entries_count !== undefined) {
        nextRun.entries_count = runPayload.entries_count;
    }
    if (runPayload?.diagnostics) {
        const diagnostics = { ...nextRun.diagnostics };
        const summary = runPayload.diagnostics.summary;
        if (summary) {
            diagnostics.summary = { ...diagnostics.summary, ...summary };
        }
        diagnostics.schedule_metrics_stale = runPayload.diagnostics.schedule_metrics_stale ?? true;
        nextRun.diagnostics = diagnostics;
    }

    const resolvedIds = new Set((runPayload?.resolved_card_ids ?? []).map(Number));
    const updatedReports = (nextRun.diagnostics?.unplaced_cards ?? [])
        .filter((report) => !resolvedIds.has(Number(report.timetable_lesson_id ?? report.id)))
        .flatMap((report) => {
            const updatedSegments = new Set(blocks
                .filter((block) => Number(block.timetable_lesson_id) === Number(report.timetable_lesson_id ?? report.id))
                .map((block) => Number(block.segment_number)));
            if (!updatedSegments.size) {
                return report;
            }

            const remainingBlocks = (report.blocks ?? [])
                .filter((block) => !updatedSegments.has(Number(block.block_number)));
            if (!remainingBlocks.length) {
                return [];
            }

            return {
                ...report,
                blocks: remainingBlocks,
                reason: remainingBlocks[0]?.reason ?? report.reason,
            };
        });
    if (nextRun.diagnostics) {
        nextRun.diagnostics = {
            ...nextRun.diagnostics,
            unplaced_cards: updatedReports,
        };
    }

    return {
        ...review,
        run: nextRun,
    };
}

function createLocalEntry(card, period, endPeriod, block, previousEntry = null) {
    return {
        ...previousEntry,
        id: previousEntry?.id ?? `optimistic-${block.timetable_lesson_id}-${block.segment_number}`,
        timetable_lesson_id: Number(block.timetable_lesson_id),
        timetable_period_id: Number(period.id),
        segment_number: Number(block.segment_number),
        teacher_id: Number(card.teacher_id ?? card.guru_id),
        class_id: Number(card.class_id ?? card.kelas_id),
        joint_group_key: card.joint_group_key,
        joint_group_type: card.joint_group_type,
        kelas: card.kelas,
        guru: card.guru,
        kode_guru: card.kode_guru,
        mata_pelajaran: card.mata_pelajaran,
        kode_mapel: card.kode_mapel,
        hari: period.day_of_week,
        period_number: period.period_number ?? period.slot_order,
        jam_mulai: period.start_time,
        jam_selesai: endPeriod?.end_time ?? period.end_time,
        duration_jp: Number(block.duration_jp),
        room_group_id: card.required_room_group_id ?? previousEntry?.room_group_id ?? null,
        room_group: card.required_room_group ?? previousEntry?.room_group ?? null,
        room_name: block.room_name_snapshot ?? '',
        is_locked: false,
    };
}

const TimetableMatrixRow = memo(function TimetableMatrixRow({
    classItem,
    matrixPeriods,
    rowEntries,
    cardsById,
    gridHover,
    canMutate,
    onDragStart,
    onDragEnd,
    onCellDragOver,
    onCellDragLeave,
    onCellDrop,
    onFocusEntry,
}) {
    const entriesByPeriod = new Map(
        rowEntries.map((entry) => [Number(entry.timetable_period_id), entry]),
    );
    const periodIndexById = new Map(
        matrixPeriods.map((period, index) => [Number(period.id), index]),
    );
    const continuationsByPeriod = new Map();
    rowEntries.forEach((entry) => {
        const startIndex = periodIndexById.get(Number(entry.timetable_period_id));
        if (startIndex === undefined) {
            return;
        }

        splitEntryIntoSegments(matrixPeriods, startIndex, entry.duration_jp)
            .slice(1)
            .forEach((segment, index) => {
                continuationsByPeriod.set(Number(segment[0].id), {
                    entry,
                    periods: segment,
                    segmentIndex: index + 1,
                });

            });
    });

    const cells = [];
    let periodIndex = 0;
    while (periodIndex < matrixPeriods.length) {
        const period = matrixPeriods[periodIndex];
        const continuation = continuationsByPeriod.get(Number(period.id));
        const entry = entriesByPeriod.get(Number(period.id)) ?? continuation?.entry;
        if (entry) {
            const segments = splitEntryIntoSegments(
                matrixPeriods,
                periodIndexById.get(Number(entry.timetable_period_id)),
                entry.duration_jp,
            );
            const segmentPeriods = continuation?.periods ?? segments[0] ?? [period];
            const span = segmentPeriods.length;

            const card = cardsById.get(Number(entry.timetable_lesson_id));
            const colors = teacherColor(
                entry.teacher_id
                    ?? card?.teacher_id
                    ?? card?.guru_id
                    ?? entry.kode_guru
                    ?? entry.guru,
            );
            const isHovered = Number(gridHover?.periodId) === Number(period.id);
            const statusClass = isHovered
                ? (gridHover.allowed
                    ? 'bg-emerald-100 ring-2 ring-inset ring-emerald-500'
                    : 'bg-rose-100 ring-2 ring-inset ring-rose-500')
                : '';
            cells.push(
                <td
                    key={`entry-${entry.id}-segment-${continuation?.segmentIndex ?? 0}`}
                    colSpan={span}
                    onDragOver={(event) => onCellDragOver(event, classItem.id, period.id)}
                    onDragLeave={() => onCellDragLeave(classItem.id, period.id)}
                    onDrop={(event) => onCellDrop(event, classItem.id, period)}
                    className={`border-b border-r border-slate-200 p-0.5 ${statusClass}`}
                >
                    <button
                        type="button"
                        draggable={canMutate && !entry.is_locked}
                        onDragStart={(event) => onDragStart(
                            event,
                            card,
                            entry.segment_number,
                            entry,
                            entry.duration_jp,
                        )}
                        onDragEnd={onDragEnd}
                        onMouseEnter={() => onFocusEntry(entry)}
                        onFocus={() => onFocusEntry(entry)}
                        onClick={() => onFocusEntry(entry)}
                        title={`${entry.mata_pelajaran || 'Mapel'}${entry.kode_mapel ? ` (${entry.kode_mapel})` : ''} · ${entry.kode_guru ? `${entry.kode_guru} · ` : ''}${entry.guru} · ${entry.jam_mulai?.slice(0, 5)}–${entry.jam_selesai?.slice(0, 5)}${continuation ? ' · Lanjutan blok' : ''}`}
                        className={`flex h-9 min-h-9 w-full flex-col items-center justify-center rounded px-0.5 py-0.5 font-semibold text-slate-900 ${
                            entry.is_locked ? 'cursor-not-allowed opacity-75' : 'cursor-grab active:cursor-grabbing'
                        }`}
                        style={colors}
                    >
                        <span className="break-words text-[8px] leading-[1.05]">
                            {entry.mata_pelajaran || 'Mapel'}{continuation ? ' · Lanjutan' : ''}
                        </span>
                        <span className="text-[7px] font-medium">
                            {entry.duration_jp} JP · {entry.kode_guru || '—'}
                        </span>
                    </button>
                </td>,
            );
            periodIndex += span;
            continue;
        }

        const isLessonSlot = period.is_active
            && period.slot_type === 'lesson'
            && period.period_type === 'lesson';
        const isHovered = Number(gridHover?.periodId) === Number(period.id);
        const statusClass = isHovered
            ? (gridHover.allowed
                ? 'bg-emerald-100 ring-2 ring-inset ring-emerald-500'
                : 'bg-rose-100 ring-2 ring-inset ring-rose-500')
            : '';
        cells.push(
            <td
                key={`slot-${classItem.id}-${period.id}`}
                onDragOver={(event) => onCellDragOver(event, classItem.id, period.id)}
                onDragLeave={() => onCellDragLeave(classItem.id, period.id)}
                onDrop={(event) => onCellDrop(event, classItem.id, period)}
                title={isLessonSlot ? 'Slot aktif; lepaskan blok untuk memindahkan atau menukar.' : 'Slot non-pelajaran'}
                className={`h-9 min-h-9 border-b border-r border-slate-200 transition-colors ${statusClass} ${
                    isLessonSlot ? 'bg-white' : 'bg-slate-200 text-slate-500'
                }`}
            >
                {isLessonSlot ? '' : <span aria-label="Slot non-pelajaran">X</span>}
            </td>,
        );
        periodIndex += 1;
    }

    return (
        <tr>
            <th className="sticky left-0 z-10 border-b border-r border-slate-200 bg-white px-2 py-1 text-left font-semibold text-slate-800">
                {classItem.name}
            </th>
            {cells}
        </tr>
    );
});

function TimetableMatrixTable({
    matrixRows,
    matrixPeriods,
    matrixDayGroups,
    matrixEntriesByClass,
    cardsById,
    gridHover,
    canMutate,
    onDragStart,
    onDragEnd,
    onCellDragOver,
    onCellDragLeave,
    onCellDrop,
    onFocusEntry,
    maxHeightClass,
}) {
    return (
        <div className={`${maxHeightClass} overflow-auto rounded-xl border border-slate-200 bg-white`}>
            <table className="w-max table-fixed border-separate border-spacing-0 text-center text-xs">
                <colgroup>
                    <col className="w-28" />
                    {matrixPeriods.map((period) => (
                        <col key={period.id} className="w-[72px]" />
                    ))}
                </colgroup>
                <thead className="sticky top-0 z-20 bg-slate-100">
                    <tr>
                        <th rowSpan={2} className="sticky left-0 top-0 z-40 border-b border-r border-slate-200 bg-slate-100 px-2 py-1 text-left font-semibold text-slate-700">
                            Kelas
                        </th>
                        {matrixDayGroups.map((group) => (
                            <th
                                key={group.day}
                                colSpan={group.count}
                                className="border-b border-r border-slate-200 px-1 py-1 font-semibold text-slate-700"
                            >
                                {dayLabels[group.day] ?? group.day}
                            </th>
                        ))}
                    </tr>
                    <tr>
                        {matrixPeriods.map((period) => (
                            <th
                                key={period.id}
                                className={`border-b border-r border-slate-200 px-0.5 py-0.5 font-medium ${
                                    !period.is_active || period.slot_type !== 'lesson' || period.period_type !== 'lesson'
                                        ? 'bg-slate-200 text-slate-500'
                                        : 'bg-slate-50 text-slate-700'
                                }`}
                            >
                                <span className="block text-[9px]">{period.is_active && period.slot_type === 'lesson' ? `Jam ${period.period_number}` : 'X'}</span>
                                <span className="block text-[8px] font-normal text-slate-500">
                                    {period.start_time}–{period.end_time}
                                </span>
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {matrixRows.map((classItem) => (
                        <TimetableMatrixRow
                            key={classItem.id}
                            classItem={classItem}
                            matrixPeriods={matrixPeriods}
                            rowEntries={matrixEntriesByClass.get(Number(classItem.id)) ?? []}
                            cardsById={cardsById}
                            gridHover={Number(gridHover?.classId) === Number(classItem.id) ? gridHover : null}
                            canMutate={canMutate}
                            onDragStart={onDragStart}
                            onDragEnd={onDragEnd}
                            onCellDragOver={onCellDragOver}
                            onCellDragLeave={onCellDragLeave}
                            onCellDrop={onCellDrop}
                            onFocusEntry={onFocusEntry}
                        />
                    ))}
                    {!matrixRows.length && (
                        <tr>
                            <td colSpan={matrixPeriods.length + 1} className="px-4 py-8 text-slate-500">
                                Tidak ada kelas untuk filter ini.
                            </td>
                        </tr>
                    )}
                </tbody>
            </table>
        </div>
    );
}

export default function TimetableDraftRunsPanel({ term, isTermFilterPending = false }) {
    const [runList, setRunList] = useState(null);
    const [review, setReview] = useState(null);
    const [selectedRunId, setSelectedRunId] = useState(null);
    const [placementTarget, setPlacementTarget] = useState(null);
    const [placementData, setPlacementData] = useState({
        timetable_period_id: '',
        room_name_snapshot: '',
    });
    const [isLoadingRuns, setIsLoadingRuns] = useState(false);
    const [isLoadingReview, setIsLoadingReview] = useState(false);
    const [busyAction, setBusyAction] = useState('');
    const [localSolverProgress, setLocalSolverProgress] = useState('');
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');
    const [placedClassFilter, setPlacedClassFilter] = useState('');
    const [placedTeacherFilter, setPlacedTeacherFilter] = useState('');
    const [placedDayFilter, setPlacedDayFilter] = useState('');
    const [placedSort, setPlacedSort] = useState('class-day-period');
    const [placedSearch, setPlacedSearch] = useState('');
    const [noticeTone, setNoticeTone] = useState('success');
    const [gridView, setGridView] = useState('all');
    const [gridClassFilter, setGridClassFilter] = useState('');
    const [gridTeacherFilter, setGridTeacherFilter] = useState('');
    const [inlineMatrixDay, setInlineMatrixDay] = useState('senin');
    const [draggedBlock, setDraggedBlock] = useState(null);
    const [gridHover, setGridHover] = useState(null);
    const [focusedGridEntry, setFocusedGridEntry] = useState(null);
    const [isMasterDataOpen, setIsMasterDataOpen] = useState(false);
    const [isMatrixFocusOpen, setIsMatrixFocusOpen] = useState(false);
    const [masterDataType, setMasterDataType] = useState('teachers');
    const [masterEntityId, setMasterEntityId] = useState('');
    const [availabilitySaving, setAvailabilitySaving] = useState(false);
    const gridOccupancy = useMemo(() => buildTimetableGridOccupancy(review), [review]);
    const dragStateRef = useRef({ draggedBlock, gridOccupancy, busyAction });
    const lastGridHoverKeyRef = useRef(null);
    dragStateRef.current = { draggedBlock, gridOccupancy, busyAction };

    const loadRuns = useCallback(async (signal) => {
        if (!term?.id || !term?.semester) {
            setRunList(null);
            return;
        }

        setIsLoadingRuns(true);

        try {
            const payload = await requestJson(
                route('admin.timetable.runs.index', termUrlParameters(term)),
                'GET',
                null,
                signal,
            );
            setRunList(payload);
        } catch (requestError) {
            if (requestError.name !== 'AbortError') {
                setError(requestError.message);
            }
        } finally {
            setIsLoadingRuns(false);
        }
    }, [term?.id, term?.semester]);

    useEffect(() => {
        const controller = new AbortController();
        setRunList(null);
        setReview(null);
        setSelectedRunId(null);
        setPlacementTarget(null);
        setError('');
        setNotice('');
        setLocalSolverProgress('');
        loadRuns(controller.signal);

        return () => controller.abort();
    }, [loadRuns]);

    const openReview = async (runId) => {
        setSelectedRunId(runId);
        setReview(null);
        setPlacementTarget(null);
        setIsLoadingReview(true);
        setError('');

        try {
            const payload = await requestJson(route('admin.timetable.runs.show', runId));
            setReview(payload);
        } catch (requestError) {
            setError(requestError.message);
        } finally {
            setIsLoadingReview(false);
        }
    };

    const runMutation = async (action, url, method, body = null) => {
        setBusyAction(action);
        setError('');
        setNotice('');
        setLocalSolverProgress('');

        try {
            const payload = await requestJson(url, method, body);
            setNotice(payload.message ?? 'Draft berhasil diperbarui.');
            await loadRuns();

            if (payload.run?.id) {
                await openReview(payload.run.id);
            } else if (method === 'DELETE') {
                setSelectedRunId(null);
                setReview(null);
                setPlacementTarget(null);
            }
        } catch (requestError) {
            setError(requestError.message);
        } finally {
            setBusyAction('');
        }
    };

    const generateDraft = () => {
        if (!term) {
            return;
        }

        runMutation(
            'generate',
            route('admin.timetable.runs.generate'),
            'POST',
            termUrlParameters(term),
        );
    };

    const generateViaLocalSolver = async () => {
        if (!term || busyAction !== '') {
            return;
        }

        setBusyAction('local-solver');
        setError('');
        setNotice('');
        setLocalSolverProgress('Mengambil snapshot jadwal...');

        try {
            const { snapshot } = await requestJson(
                route('admin.timetable.runs.solver.snapshot', termUrlParameters(term)),
            );
            setLocalSolverProgress('Solver lokal sedang menyusun jadwal...');

            let response;
            try {
                response = await fetch('http://127.0.0.1:8000/solve', {
                    method: 'POST',
                    mode: 'cors',
                    credentials: 'omit',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(snapshot),
                });
            } catch {
                throw new Error(
                    'Solver lokal tidak dapat dihubungi atau diblokir browser. Jalankan solver/Start_Solver.bat di laptop dan izinkan koneksi lokal.',
                );
            }

            let result;
            try {
                result = await response.json();
            } catch {
                throw new Error('Solver lokal mengirim respons yang tidak valid.');
            }

            if (!response.ok) {
                const detail = Array.isArray(result.detail)
                    ? result.detail.map((item) => item.msg).join(' ')
                    : result.detail;
                throw new Error(detail || `Solver lokal gagal (HTTP ${response.status}).`);
            }

            const summary = result.summary ?? {};
            if (result.status === 'INFEASIBLE') {
                throw new Error(
                    `Solver tidak menemukan jadwal yang memenuhi semua aturan. ${summary.message ?? ''}`.trim(),
                );
            }
            if (!['OPTIMAL', 'FEASIBLE'].includes(result.status)) {
                throw new Error(
                    summary.message
                        ?? 'Solver belum menemukan jadwal. Periksa kapasitas slot dan batas waktu solver.',
                );
            }

            setLocalSolverProgress('Memvalidasi dan menyimpan draft di server...');
            const saved = await requestJson(
                route('admin.timetable.runs.solver.store'),
                'POST',
                {
                    ...termUrlParameters(term),
                    placements: (result.placements ?? []).map((placement) => ({
                        unit_id: placement.unit_id,
                        block_index: placement.block_index,
                        start_period_id: placement.start_period_id,
                        room_name: placement.room_name ?? null,
                    })),
                    solver: {
                        status: result.status,
                        wall_time_seconds: summary.wall_time_seconds ?? 0,
                        max_seconds: summary.max_seconds ?? 30,
                        objective_value: summary.objective_value ?? 0,
                        penalties: summary.penalties ?? {},
                    },
                },
            );

            await loadRuns();
            await openReview(saved.run.id);
            setNotice(
                `Draft solver lokal tersimpan (${result.status}); ${summary.placed_jp ?? 0} JP ditempatkan.`,
            );
            setLocalSolverProgress('Draft solver lokal berhasil disimpan.');
        } catch (requestError) {
            setError(requestError.message);
            setLocalSolverProgress('');
        } finally {
            setBusyAction('');
        }
    };

    const cloneDraft = (runId) => {
        runMutation(
            `clone-${runId}`,
            route('admin.timetable.runs.clone', runId),
            'POST',
        );
    };

    const deleteDraft = (runId) => {
        if (!window.confirm('Hapus draft ini beserta seluruh penempatannya?')) {
            return;
        }

        runMutation(
            `delete-${runId}`,
            route('admin.timetable.runs.destroy', runId),
            'DELETE',
        );
    };

    const publishDraft = (run) => {
        const verification = review?.verification;
        const hardViolationCount = verification
            ? Number(verification.class_conflicts)
                + Number(verification.teacher_conflicts)
                + Number(verification.room_conflicts)
                + Number(verification.blocked_slot_violations)
                + Number(verification.target_jp_violations)
            : null;

        if (verification === null || verification === undefined) {
            setError('Verifikasi draft belum dimuat. Buka kembali review sebelum menerapkan jadwal.');
            return;
        }

        if (hardViolationCount > 0) {
            setError('Jadwal belum dapat diterapkan karena masih memiliki konflik atau pelanggaran hard constraint.');
            return;
        }

        const unplacedCount = verification.unplaced_count
            ?? run.diagnostics?.summary?.unplaced_cards
            ?? 0;
        const warning = unplacedCount > 0
            ? `\n\nPeringatan: masih ada ${unplacedCount} kartu belum lengkap.`
            : '';

        if (!window.confirm(`Terapkan Draft v${run.version} sebagai jadwal resmi?${warning}`)) {
            return;
        }

        runMutation(
            `publish-${run.id}`,
            route('admin.timetable.runs.publish', run.id),
            'POST',
        );
    };

    const unpublishDraft = (run) => {
        if (!window.confirm(
            `Buka kunci jadwal resmi Draft v${run.version}? Jadwal akan kembali berstatus draft dan semester dapat direvisi.`,
        )) {
            return;
        }

        runMutation(
            `unpublish-${run.id}`,
            route('admin.timetable.runs.unpublish', run.id),
            'POST',
        );
    };

    const regenerateDraft = (runId) => {
        runMutation(
            `regenerate-${runId}`,
            route('admin.timetable.runs.regenerate', runId),
            'POST',
        );
    };

    const autoPlaceUnplaced = async (runId) => {
        setBusyAction(`auto-place-${runId}`);
        setError('');
        setNotice('');
        setNoticeTone('success');

        try {
            const payload = await requestJson(
                route('admin.timetable.runs.auto-place-unplaced', runId),
                'POST',
            );
            setNotice(payload.message);
            setNoticeTone(Number(payload.placed_now) > 0 ? 'success' : 'warning');
            await loadRuns();
            await openReview(runId);
        } catch (requestError) {
            setError(requestError.message);
        } finally {
            setBusyAction('');
        }
    };

    const toggleCardLock = (entry) => {
        runMutation(
            `lock-${entry.timetable_lesson_id}`,
            route('admin.timetable.runs.cards.lock', {
                scheduleRun: review.run.id,
                timetableLesson: entry.timetable_lesson_id,
            }),
            'PATCH',
            { is_locked: !entry.is_locked },
        );
    };

    const openPlacement = async (card, segmentNumber, entry = null, durationJp = null) => {
        if (!review) {
            setError('Detail draft belum tersedia. Muat ulang review draft.');
            return;
        }

        setIsLoadingReview(true);
        setError('');

        try {
            const latestReview = await requestJson(route('admin.timetable.runs.show', review.run.id));
            const safeCard = latestReview.cards.find(
                (latestCard) => cardIdentity(latestCard) === cardIdentity(card ?? {}),
            ) ?? card ?? {
                timetable_lesson_id: placementTarget?.card?.timetable_lesson_id,
                kelas: 'Kartu',
                mata_pelajaran: '',
                guru: '',
                room_names: [],
            };
            const latestEntry = entry
                ? latestReview.run.entries.find((runEntry) => Number(runEntry.id) === Number(entry.id)) ?? null
                : null;
            const target = {
                card: safeCard,
                segmentNumber,
                entry: latestEntry,
                duration_jp: latestEntry?.duration_jp ?? durationJp ?? 1,
            };
            const roomName = latestEntry?.room_name ?? safeCard.room_names?.[0] ?? '';
            const options = placementOptionsForReview(latestReview, target, roomName);
            const preferredPeriodId = latestEntry?.timetable_period_id
                ?? options.find((option) => option.isAvailable)?.period.id
                ?? '';

            setReview(latestReview);
            setPlacementTarget(target);
            setPlacementData({
                timetable_period_id: String(preferredPeriodId),
                room_name_snapshot: roomName,
            });
        } catch (requestError) {
            setError(requestError.message);
        } finally {
            setIsLoadingReview(false);
        }
    };

    const persistBlockMutation = useCallback(async ({
        card,
        entry = null,
        segmentNumber,
        durationJp,
        periodId,
        roomName = '',
        swapEntry = null,
    }) => {
        if (!review || busyAction) {
            return false;
        }

        const period = gridOccupancy.periodById.get(Number(periodId));
        const span = gridOccupancy.spans.get(`${periodId}:${durationJp}`) ?? [];
        const endPeriod = gridOccupancy.periodById.get(span.at(-1)) ?? period;
        if (!period || span.length !== Number(durationJp)) {
            setError('Slot tujuan sudah tidak tersedia. Muat ulang draft lalu coba kembali.');
            return false;
        }

        const movingEntry = entry ?? (review.run.entries ?? []).find((item) => (
            Number(item.timetable_lesson_id) === cardIdentity(card)
            && Number(item.segment_number) === Number(segmentNumber)
        ));
        const block = {
            timetable_lesson_id: cardIdentity(card),
            segment_number: Number(segmentNumber),
            duration_jp: Number(durationJp),
            room_name_snapshot: roomName || movingEntry?.room_name || '',
        };
        const optimisticBlocks = [
            createLocalEntry(card, period, endPeriod, block, movingEntry),
        ];
        const requestBody = {
            timetable_lesson_id: block.timetable_lesson_id,
            segment_number: block.segment_number,
            timetable_period_id: Number(period.id),
            room_name_snapshot: block.room_name_snapshot || null,
        };

        if (swapEntry && movingEntry) {
            const oldPeriod = gridOccupancy.periodById.get(Number(movingEntry.timetable_period_id));
            const swapCard = (review.cards ?? []).find(
                (item) => cardIdentity(item) === Number(swapEntry.timetable_lesson_id),
            );
            const swapSpan = oldPeriod
                ? gridOccupancy.spans.get(`${oldPeriod.id}:${Number(swapEntry.duration_jp)}`) ?? []
                : [];
            const swapEndPeriod = gridOccupancy.periodById.get(swapSpan.at(-1)) ?? oldPeriod;

            if (!swapCard || !oldPeriod || swapSpan.length !== Number(swapEntry.duration_jp)) {
                setError('Blok tujuan tidak lagi tersedia untuk ditukar. Muat ulang draft lalu coba kembali.');
                return false;
            }

            optimisticBlocks.push(createLocalEntry(
                swapCard,
                oldPeriod,
                swapEndPeriod,
                {
                    timetable_lesson_id: Number(swapEntry.timetable_lesson_id),
                    segment_number: Number(swapEntry.segment_number),
                    duration_jp: Number(swapEntry.duration_jp),
                    room_name_snapshot: swapEntry.room_name ?? '',
                },
                swapEntry,
            ));
            requestBody.swap_timetable_lesson_id = Number(swapEntry.timetable_lesson_id);
            requestBody.swap_segment_number = Number(swapEntry.segment_number);
        }

        if (
            movingEntry
            && !swapEntry
            && Number(movingEntry.timetable_period_id) === Number(period.id)
            && (movingEntry.room_name ?? '') === block.room_name_snapshot
        ) {
            return true;
        }

        const previousReview = review;
        setReview(updateReviewBlocks(previousReview, optimisticBlocks));
        dragStateRef.current = {
            ...dragStateRef.current,
            busyAction: 'move-block',
        };
        setBusyAction('move-block');
        setError('');
        setNotice('');

        try {
            const payload = await requestJson(
                route('admin.timetable.runs.blocks.move', review.run.id),
                'PATCH',
                requestBody,
            );
            if (!Array.isArray(payload.blocks) || payload.blocks.length === 0) {
                throw new Error('Server tidak mengembalikan blok jadwal terbaru.');
            }

            const runPayload = {
                ...payload.run,
                resolved_card_ids: payload.resolved_card_ids,
            };
            setReview((current) => updateReviewBlocks(current, payload.blocks, runPayload));
            setRunList((current) => {
                if (!current || !payload.run?.id) {
                    return current;
                }

                return {
                    ...current,
                    runs: current.runs.map((run) => (
                        Number(run.id) === Number(payload.run.id)
                            ? {
                                ...run,
                                entries_count: payload.run.entries_count,
                                diagnostics: {
                                    ...run.diagnostics,
                                    ...payload.run.diagnostics,
                                    summary: {
                                        ...run.diagnostics?.summary,
                                        ...payload.run.diagnostics?.summary,
                                    },
                                },
                            }
                            : run
                    )),
                };
            });
            setNotice(payload.message ?? 'Blok tersimpan pada draft.');
            return true;
        } catch (requestError) {
            setReview(previousReview);
            setError(requestError.message);
            return false;
        } finally {
            dragStateRef.current = {
                ...dragStateRef.current,
                draggedBlock: null,
                busyAction: '',
            };
            lastGridHoverKeyRef.current = null;
            setBusyAction('');
            setDraggedBlock(null);
            setGridHover(null);
        }
    }, [busyAction, gridOccupancy, review]);

    const submitPlacement = async (event) => {
        event.preventDefault();

        if (!review || !placementTarget) {
            return;
        }

        const selectedOption = placementOptionsForReview(
            review,
            placementTarget,
            placementData.room_name_snapshot,
        ).find(({ period }) => Number(period.id) === Number(placementData.timetable_period_id));

        if (!selectedOption?.isAvailable) {
            setError('Pilih slot mulai yang tersedia untuk seluruh durasi blok.');
            return;
        }

        const success = await persistBlockMutation({
            card: placementTarget.card,
            entry: placementTarget.entry,
            segmentNumber: placementTarget.segmentNumber,
            durationJp: placementTarget.duration_jp,
            periodId: placementData.timetable_period_id,
            roomName: placementData.room_name_snapshot,
        });
        if (success) {
            setPlacementTarget(null);
        }
    };

    const gridDropAvailability = useCallback((block, periodId) => (
        getTimetableGridPlacementAvailability(
            gridOccupancy,
            block?.card,
            Number(periodId),
            Number(block?.duration_jp ?? 1),
            block?.room_name_snapshot ?? '',
            block?.entry_id,
        )
    ), [gridOccupancy]);

    const handleGridDragStart = useCallback((event, card, segmentNumber, entry = null, durationJp = null) => {
        const block = {
            timetable_lesson_id: cardIdentity(card),
            segment_number: Number(segmentNumber),
            duration_jp: Number(entry?.duration_jp ?? durationJp ?? 1),
            room_name_snapshot: entry?.room_name ?? card?.room_names?.[0] ?? '',
            entry_id: entry?.id ?? null,
        };
        const nextDraggedBlock = { card, ...block, entry };
        dragStateRef.current = {
            ...dragStateRef.current,
            draggedBlock: nextDraggedBlock,
        };
        lastGridHoverKeyRef.current = null;
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('application/json', JSON.stringify(block));
        setDraggedBlock(nextDraggedBlock);
    }, []);

    const handleGridDragEnd = useCallback(() => {
        dragStateRef.current = {
            ...dragStateRef.current,
            draggedBlock: null,
        };
        lastGridHoverKeyRef.current = null;
        setDraggedBlock(null);
        setGridHover(null);
    }, []);

    const handleCellDragOver = useCallback((event, rowClassId, periodId) => {
        const {
            draggedBlock: activeDraggedBlock,
            gridOccupancy: occupancy,
            busyAction: activeAction,
        } = dragStateRef.current;
        if (
            !activeDraggedBlock
            || activeAction
            || Number(activeDraggedBlock.card?.class_id ?? activeDraggedBlock.card?.kelas_id) !== Number(rowClassId)
        ) {
            return;
        }

        event.preventDefault();
        const hoverKey = `${Number(rowClassId)}:${Number(periodId)}`;
        if (lastGridHoverKeyRef.current === hoverKey) {
            return;
        }

        const availability = getTimetableGridPlacementAvailability(
            occupancy,
            activeDraggedBlock.card,
            Number(periodId),
            Number(activeDraggedBlock.duration_jp ?? 1),
            activeDraggedBlock.room_name_snapshot ?? '',
            activeDraggedBlock.entry_id,
        );
        const swapTarget = getTimetableGridSwapTarget(
            occupancy,
            rowClassId,
            periodId,
            activeDraggedBlock.entry_id,
        );
        const allowed = availability.isAvailable || Boolean(activeDraggedBlock.entry_id && swapTarget);

        lastGridHoverKeyRef.current = hoverKey;
        setGridHover((current) => (
            current
            && Number(current.periodId) === Number(periodId)
            && Number(current.classId) === Number(rowClassId)
            && current.allowed === allowed
                ? current
                : { periodId, classId: rowClassId, allowed }
        ));
    }, []);

    const handleCellDragLeave = useCallback((rowClassId, periodId) => {
        const hoverKey = `${Number(rowClassId)}:${Number(periodId)}`;
        if (lastGridHoverKeyRef.current === hoverKey) {
            lastGridHoverKeyRef.current = null;
        }
        setGridHover((current) => (
            current
            && Number(current.periodId) === Number(periodId)
            && Number(current.classId) === Number(rowClassId)
                ? null
                : current
        ));
    }, []);

    const handleGridDropRequest = useCallback(async (event, rowClassId, period) => {
        event.preventDefault();
        let dragData = draggedBlock;
        try {
            dragData = { ...dragData, ...JSON.parse(event.dataTransfer.getData('application/json')) };
        } catch {
            dragData = draggedBlock;
        }

        const cardId = Number(dragData?.timetable_lesson_id);
        const card = (review?.cards ?? []).find((item) => cardIdentity(item) === cardId);
        if (!dragData || !card || Number(card.class_id ?? card.kelas_id) !== Number(rowClassId)) {
            setError('Pindahkan kartu ke baris kelas yang sama.');
            setDraggedBlock(null);
            return;
        }

        const movingEntry = (review?.run?.entries ?? []).find((entry) => (
            Number(entry.id) === Number(dragData.entry_id)
            || (
                Number(entry.timetable_lesson_id) === cardId
                && Number(entry.segment_number) === Number(dragData.segment_number)
            )
        ));
        const swapEntry = getTimetableGridSwapTarget(
            gridOccupancy,
            rowClassId,
            period.id,
            dragData.entry_id,
        );
        const availability = gridDropAvailability({
            card,
            ...dragData,
            entry_id: dragData.entry_id,
        }, period.id);
        const canAttemptSwap = Boolean(dragData.entry_id && swapEntry);
        if (!availability.isAvailable && !canAttemptSwap) {
            setError(availability.conflicts[0] ?? 'Slot tidak tersedia untuk seluruh rentang blok.');
            setDraggedBlock(null);
            return;
        }

        await persistBlockMutation({
            card,
            entry: movingEntry,
            segmentNumber: dragData.segment_number,
            durationJp: dragData.duration_jp,
            periodId: period.id,
            roomName: dragData.room_name_snapshot,
            swapEntry: canAttemptSwap ? swapEntry : null,
        });
    }, [
        draggedBlock,
        gridDropAvailability,
        gridOccupancy,
        persistBlockMutation,
        review,
    ]);
    const gridDropHandlerRef = useRef(handleGridDropRequest);
    gridDropHandlerRef.current = handleGridDropRequest;
    const handleGridDrop = useCallback((...args) => gridDropHandlerRef.current(...args), []);

    const saveMasterAvailability = async (entityType, entityId, periodId) => {
        if (!canMutate || availabilitySaving) {
            return;
        }

        const periodOptions = (review?.period_options ?? []).filter((period) => (
            period.is_active
            && period.slot_type === 'lesson'
            && period.period_type === 'lesson'
        ));
        const currentConstraints = new Map((review?.constraints ?? [])
            .filter((constraint) => (
                constraint.entity_type === entityType
                && Number(constraint.entity_id) === Number(entityId)
            ))
            .map((constraint) => [Number(constraint.timetable_period_id), constraint.constraint_type]));
        const current = currentConstraints.get(Number(periodId));
        currentConstraints.set(Number(periodId), current === 'forbidden' ? null : 'forbidden');

        setAvailabilitySaving(true);
        setError('');
        try {
            await requestJson(route('admin.timetable.constraints.update'), 'PUT', {
                tahun_ajaran_id: term.id,
                semester: term.semester,
                entity_type: entityType,
                entity_id: Number(entityId),
                constraints: periodOptions.map((period) => ({
                    timetable_period_id: Number(period.id),
                    constraint_type: currentConstraints.get(Number(period.id)) ?? null,
                })),
            });
            const payload = await requestJson(route('admin.timetable.runs.show', review.run.id));
            setReview(payload);
            setNotice('Waktu kosong tersimpan. Slot merah ditandai sebagai terlarang.');
        } catch (requestError) {
            setError(requestError.message);
        } finally {
            setAvailabilitySaving(false);
        }
    };

    const isLocked = Boolean(runList?.term?.is_locked);
    const canMutate = Boolean(runList?.can_manage) && !isLocked && !isTermFilterPending;
    const reviewedRun = review?.run;
    const verification = review?.verification;
    const hardViolationCount = verification
        ? Number(verification.class_conflicts)
            + Number(verification.teacher_conflicts)
            + Number(verification.room_conflicts)
            + Number(verification.blocked_slot_violations)
            + Number(verification.target_jp_violations)
        : null;
    const canApplyReviewedRun = Boolean(
        canMutate
        && reviewedRun?.status === 'draft'
        && verification
        && hardViolationCount === 0,
    );
    const summary = reviewedRun?.diagnostics?.summary ?? {};
    const unplacedCards = reviewedRun?.diagnostics?.unplaced_cards ?? [];
    const classLoadSummary = review?.class_load_summary;
    const cardsById = useMemo(
        () => new Map((review?.cards ?? []).map((card) => [cardIdentity(card), card])),
        [review?.cards],
    );
    const dayOrder = { senin: 1, selasa: 2, rabu: 3, kamis: 4, jumat: 5, sabtu: 6 };
    const classNamesInDisplayOrder = sortTimetableClassNames(
        classLoadSummary?.classes?.length
            ? classLoadSummary.classes.map((classLoad) => classLoad.class_name)
            : [...cardsById.values()].map((card) => card.kelas),
    );
    const classOrder = new Map(classNamesInDisplayOrder
        .filter((name, index, names) => name && names.indexOf(name) === index)
        .map((name, index) => [name, index]));
    const placedEntriesFiltered = (reviewedRun?.entries ?? [])
        .filter((entry) => (
            (!placedClassFilter || entry.kelas === placedClassFilter)
            && (!placedTeacherFilter || entry.guru === placedTeacherFilter)
            && (!placedDayFilter || entry.hari === placedDayFilter)
            && (
                !placedSearch
                || [entry.kelas, entry.guru, entry.mata_pelajaran]
                    .filter(Boolean)
                    .some((value) => value.toLowerCase().includes(placedSearch.toLowerCase()))
            )
        ))
        .sort((left, right) => {
            const className = (entry) => entry.kelas ?? '';
            const teacherName = (entry) => entry.guru ?? '';
            const periodNumber = (entry) => Number(entry.period_number ?? 0);
            const dayNumber = (entry) => dayOrder[entry.hari] ?? 99;

            if (placedSort === 'day-period-class') {
                return dayNumber(left) - dayNumber(right)
                    || periodNumber(left) - periodNumber(right)
                    || compareTimetableClassNames(className(left), className(right));
            }
            if (placedSort === 'teacher-day-period') {
                return teacherName(left).localeCompare(teacherName(right), 'id')
                    || dayNumber(left) - dayNumber(right)
                    || periodNumber(left) - periodNumber(right)
                    || compareTimetableClassNames(className(left), className(right));
            }

            return (classOrder.get(className(left)) ?? 999) - (classOrder.get(className(right)) ?? 999)
                || dayNumber(left) - dayNumber(right)
                || periodNumber(left) - periodNumber(right);
        });
    const placedClasses = sortTimetableClassNames(
        [...new Set((reviewedRun?.entries ?? []).map((entry) => entry.kelas).filter(Boolean))],
    );
    const placedTeachers = [...new Set((reviewedRun?.entries ?? []).map((entry) => entry.guru).filter(Boolean))]
        .sort((left, right) => left.localeCompare(right, 'id'));
    const placementSlotOptions = placementTarget
        ? placementOptionsForReview(review, placementTarget, placementData.room_name_snapshot)
        : [];
    const selectedPlacementOption = placementSlotOptions.find(
        ({ period }) => Number(period.id) === Number(placementData.timetable_period_id),
    );
    const matrixPeriods = review?.period_options ?? [];
    const masterClasses = review?.master_data?.classes ?? [];
    const masterTeachers = review?.master_data?.teachers ?? [];
    const masterSubjects = review?.master_data?.subjects ?? [];
    const masterRooms = review?.master_data?.rooms ?? [];
    const sortedMasterClasses = useMemo(
        () => sortTimetableClasses(masterClasses, (classItem) => classItem.name),
        [masterClasses],
    );
    const matrixRows = useMemo(() => sortTimetableClasses(
        sortedMasterClasses.filter((classItem) => (
            gridView !== 'class' || !gridClassFilter || String(classItem.id) === String(gridClassFilter)
        )),
        (classItem) => classItem.name,
    ), [gridClassFilter, gridView, sortedMasterClasses]);
    const matrixTeacherOptions = masterTeachers;
    const masterLists = {
        teachers: masterTeachers,
        classes: masterClasses,
        subjects: masterSubjects,
        rooms: masterRooms,
    };
    const matrixDayGroups = matrixPeriods.reduce((groups, period, index) => {
        const previous = groups[groups.length - 1];
        if (previous?.day === period.day_of_week) {
            previous.count += 1;
        } else {
            groups.push({ day: period.day_of_week, count: 1, startIndex: index });
        }

        return groups;
    }, []);
    const inlineMatrixPeriods = inlineMatrixDay === 'all'
        ? matrixPeriods
        : matrixPeriods.filter((period) => period.day_of_week === inlineMatrixDay);
    const inlineMatrixDayGroups = inlineMatrixPeriods.reduce((groups, period, index) => {
        const previous = groups[groups.length - 1];
        if (previous?.day === period.day_of_week) {
            previous.count += 1;
        } else {
            groups.push({ day: period.day_of_week, count: 1, startIndex: index });
        }

        return groups;
    }, []);
    const previousMatrixEntriesByClassRef = useRef(new Map());
    const matrixEntriesByClass = useMemo(() => {
        const previousEntriesByClass = previousMatrixEntriesByClassRef.current;
        const entriesByClass = new Map();
        const entries = reviewedRun?.entries ?? [];

        matrixRows.forEach((classItem) => {
            const classId = Number(classItem.id);
            const nextEntries = entries.filter((entry) => (
                Number(entry.class_id) === Number(classItem.id)
                && (gridView !== 'teacher'
                    || !gridTeacherFilter
                    || Number(entry.teacher_id) === Number(gridTeacherFilter))
            ));
            const previousEntries = previousEntriesByClass.get(classId);
            const entriesAreUnchanged = previousEntries
                && previousEntries.length === nextEntries.length
                && previousEntries.every((entry, index) => entry === nextEntries[index]);

            entriesByClass.set(classId, entriesAreUnchanged ? previousEntries : nextEntries);
        });

        previousMatrixEntriesByClassRef.current = entriesByClass;

        return entriesByClass;
    }, [gridTeacherFilter, gridView, matrixRows, reviewedRun?.entries]);

    return (
        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div className="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                <div>
                    <h2 className="font-bold text-slate-900">Draft Runs · aSc Timetables</h2>
                    <p className="mt-1 text-sm text-slate-500">
                        Kandidat jadwal terisolasi per tahun ajaran dan semester; jadwal Terbit tidak diubah.
                    </p>
                </div>
                <div className="flex flex-wrap gap-2">
                    {reviewedRun && (
                        <button
                            type="button"
                            onClick={() => setIsMatrixFocusOpen(true)}
                            className="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
                        >
                            Mode Fokus
                        </button>
                    )}
                    {reviewedRun && (
                        <>
                            <button
                                type="button"
                                onClick={() => setIsMasterDataOpen(true)}
                                disabled={busyAction !== ''}
                                className="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                            >
                                Master Data
                            </button>
                            <button
                                type="button"
                                onClick={() => document.getElementById('draft-verification')?.scrollIntoView({ behavior: 'smooth', block: 'center' })}
                                className="inline-flex min-h-10 items-center justify-center rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100"
                            >
                                Verifikasi
                            </button>
                            <button
                                type="button"
                                onClick={async () => {
                                    try {
                                        const latest = await requestJson(route('admin.timetable.runs.show', reviewedRun.id));
                                        setReview(latest);
                                        setNotice('Draft tersimpan otomatis dan verifikasi telah diperbarui.');
                                        setError('');
                                    } catch (requestError) {
                                        setError(requestError.message);
                                    }
                                }}
                                disabled={!canMutate || busyAction !== ''}
                                className="inline-flex min-h-10 items-center justify-center rounded-xl border border-indigo-300 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-800 hover:bg-indigo-100 disabled:opacity-50"
                            >
                                Simpan Draft
                            </button>
                            <a
                                href={route('admin.timetable.runs.preview', reviewedRun.id)}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Pratinjau Cetak
                            </a>
                        </>
                    )}
                    <button
                        type="button"
                        onClick={generateDraft}
                        disabled={!canMutate || isLoadingRuns || busyAction !== ''}
                        className="inline-flex min-h-10 items-center justify-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {busyAction === 'generate' ? 'Membuat draft...' : 'Generate Draft Baru'}
                    </button>
                    <button
                        type="button"
                        onClick={generateViaLocalSolver}
                        disabled={!canMutate || isLoadingRuns || busyAction !== ''}
                        className="inline-flex min-h-10 items-center justify-center rounded-xl border border-violet-300 bg-violet-50 px-4 py-2 text-sm font-semibold text-violet-800 transition hover:bg-violet-100 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {busyAction === 'local-solver' ? 'Solver lokal...' : 'Generate via Solver Lokal'}
                    </button>
                </div>
            </div>

            {localSolverProgress && (
                <p className="border-b border-violet-100 bg-violet-50 px-5 py-3 text-sm text-violet-800 sm:px-7" role="status">
                    {localSolverProgress}
                </p>
            )}
            {isLocked && (
                <p className="border-b border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-900 sm:px-7" role="status">
                    Semester sudah Terbit atau terkunci. Semua perubahan draft dinonaktifkan.
                </p>
            )}
            {isTermFilterPending && (
                <p className="border-b border-slate-100 bg-slate-50 px-5 py-3 text-sm text-slate-600 sm:px-7" role="status">
                    Terapkan pilihan tahun ajaran dan semester terlebih dahulu.
                </p>
            )}
            {error && (
                <p className="border-b border-rose-100 bg-rose-50 px-5 py-3 text-sm text-rose-700 sm:px-7" role="alert">
                    {error}
                </p>
            )}
            {notice && (
                <p className={`border-b px-5 py-3 text-sm sm:px-7 ${
                    noticeTone === 'warning'
                        ? 'border-amber-200 bg-amber-50 text-amber-900'
                        : 'border-emerald-100 bg-emerald-50 text-emerald-800'
                }`} role="status">
                    {notice}
                </p>
            )}

            <div className="space-y-4 p-5 sm:p-7">
                {runList?.published_run && (
                    <div className="flex flex-col gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p className="text-sm font-semibold text-emerald-900">
                                Jadwal resmi · Draft v{runList.published_run.version}
                            </p>
                            <p className="mt-1 text-xs text-emerald-800">
                                Terbit {runList.published_run.published_at
                                    ? new Date(runList.published_run.published_at).toLocaleString('id-ID')
                                    : '—'}
                            </p>
                        </div>
                        {runList.can_unpublish && (
                            <button
                                type="button"
                                onClick={() => unpublishDraft(runList.published_run)}
                                disabled={busyAction !== ''}
                                className="rounded-lg border border-amber-300 bg-white px-3 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-100 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {busyAction === `unpublish-${runList.published_run.id}` ? 'Membuka kunci...' : 'Buka Kunci / Unpublish'}
                            </button>
                        )}
                    </div>
                )}
                {!term ? (
                    <p className="text-sm text-slate-600">Pilih tahun ajaran dan semester untuk melihat draft.</p>
                ) : isLoadingRuns && !runList ? (
                    <p className="animate-pulse text-sm text-slate-500">Memuat daftar draft...</p>
                ) : runList?.runs?.length ? (
                    <div className="grid grid-cols-1 gap-4 xl:grid-cols-2">
                        {runList.runs.map((run) => {
                            const runSummary = run.diagnostics?.summary ?? {};
                            const isSelected = selectedRunId === run.id;

                            return (
                                <article
                                    key={run.id}
                                    className={`rounded-xl border p-4 ${isSelected ? 'border-indigo-300 bg-indigo-50/40' : 'border-slate-200 bg-white'}`}
                                >
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <h3 className="font-semibold text-slate-900">
                                                Draft v{run.version}
                                            </h3>
                                            <p className="mt-1 text-xs text-slate-500">
                                                {run.created_at ? new Date(run.created_at).toLocaleString('id-ID') : 'Waktu tidak tersedia'}
                                            </p>
                                        </div>
                                        <span className="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">
                                            Draft
                                        </span>
                                    </div>
                                    <dl className="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4 lg:grid-cols-6">
                                        <div>
                                            <dt className="text-xs text-slate-500">Skor</dt>
                                            <dd className="font-semibold text-slate-800">
                                                {run.score === null ? '—' : Number(run.score).toLocaleString('id-ID')}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-xs text-slate-500">Blok terpasang</dt>
                                            <dd className="font-semibold text-slate-800">
                                                {runSummary.placed_blocks ?? run.entries_count}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-xs text-slate-500">Kartu gagal</dt>
                                            <dd className="font-semibold text-slate-800">
                                                {runSummary.unplaced_cards ?? run.diagnostics?.unplaced_cards?.length ?? 0}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-xs text-slate-500">Arah skor</dt>
                                            <dd className="font-semibold text-slate-800">Lebih rendah lebih baik</dd>
                                        </div>
                                        <div>
                                            <dt className="text-xs text-slate-500">Percobaan</dt>
                                            <dd className="font-semibold text-slate-800">{run.diagnostics?.attempts ?? '—'}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-xs text-slate-500">Durasi generate</dt>
                                            <dd className="font-semibold text-slate-800">
                                                {run.diagnostics?.duration_ms === undefined
                                                    ? '—'
                                                    : `${(Number(run.diagnostics.duration_ms) / 1000).toFixed(1)} dtk`}
                                            </dd>
                                        </div>
                                    </dl>
                                    {Object.keys(run.diagnostics?.soft_warnings ?? {}).length > 0 && (
                                        <div className="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                                            <p className="font-semibold">Peringatan beban (tidak memblokir)</p>
                                            <ul className="mt-1 list-inside list-disc">
                                                {Object.entries(run.diagnostics.soft_warnings).map(([key, count]) => (
                                                    <li key={key}>{warningLabels[key] ?? key}: {count}</li>
                                                ))}
                                            </ul>
                                        </div>
                                    )}
                                    {Object.keys(runSummary.penalties ?? {}).length > 0 && (
                                        <details className="mt-3 text-xs text-slate-600">
                                            <summary className="cursor-pointer font-semibold">Rincian penalti</summary>
                                            <div className="mt-2 flex flex-wrap gap-2">
                                                {Object.entries(runSummary.penalties).map(([name, value]) => (
                                                    <span key={name} className="rounded-lg bg-slate-100 px-2 py-1">
                                                        {name.replaceAll('_', ' ')}: {value}
                                                    </span>
                                                ))}
                                            </div>
                                        </details>
                                    )}
                                    <div className="mt-4 flex flex-wrap gap-2">
                                        <button
                                            type="button"
                                            onClick={() => openReview(run.id)}
                                            disabled={busyAction !== ''}
                                            className="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
                                        >
                                            Buka / Review Draft
                                        </button>
                                        <a
                                            href={route('admin.timetable.runs.preview', run.id)}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-800 hover:bg-indigo-100"
                                        >
                                            Preview Draft
                                        </a>
                                        <button
                                            type="button"
                                            onClick={() => cloneDraft(run.id)}
                                            disabled={!canMutate || busyAction !== ''}
                                            className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            {busyAction === `clone-${run.id}` ? 'Meng-clone...' : 'Clone Draft'}
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => openReview(run.id)}
                                            disabled={busyAction !== ''}
                                            className="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            Verifikasi sebelum diterapkan
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => deleteDraft(run.id)}
                                            disabled={!canMutate || busyAction !== ''}
                                            className="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            {busyAction === `delete-${run.id}` ? 'Menghapus...' : 'Hapus Draft'}
                                        </button>
                                    </div>
                                </article>
                            );
                        })}
                    </div>
                ) : (
                    <p className="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">
                        Belum ada draft untuk {runList?.term?.nama_tahun ?? term?.nama_tahun} Semester {term?.semester}.
                    </p>
                )}
            </div>

            {selectedRunId !== null && (
                <div className="border-t border-slate-200 bg-slate-50/70 p-5 sm:p-7">
                    {isLoadingReview ? (
                        <p className="animate-pulse text-sm text-slate-500">Memuat detail draft...</p>
                    ) : reviewedRun ? (
                        <div className="space-y-6">
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h3 className="text-lg font-bold text-slate-900">
                                        Review Draft v{reviewedRun.version}
                                    </h3>
                                    <p className="mt-1 text-sm text-slate-600">
                                        Skor penalti {Number(reviewedRun.score ?? 0).toLocaleString('id-ID')} · {summary.placed_blocks ?? reviewedRun.entries.length} blok terpasang · {unplacedCards.length} kartu belum lengkap
                                    </p>
                                    <p className="mt-1 text-xs text-slate-500">
                                        {reviewedRun.diagnostics?.attempts ?? '—'} percobaan · {reviewedRun.diagnostics?.duration_ms === undefined
                                            ? 'durasi tidak tersedia'
                                            : `${(Number(reviewedRun.diagnostics.duration_ms) / 1000).toFixed(1)} detik generate`}
                                    </p>
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        onClick={() => regenerateDraft(reviewedRun.id)}
                                        disabled={!canMutate || busyAction !== ''}
                                        className="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        {busyAction === `regenerate-${reviewedRun.id}` ? 'Generate ulang...' : 'Generate Ulang · Pertahankan Kunci'}
                                    </button>
                                    {unplacedCards.length > 0 ? (
                                        <button
                                            type="button"
                                            onClick={() => autoPlaceUnplaced(reviewedRun.id)}
                                            disabled={!canMutate || busyAction !== ''}
                                            className="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            {busyAction === `auto-place-${reviewedRun.id}` ? 'Memproses...' : 'Tempatkan Sisa Otomatis'}
                                        </button>
                                    ) : null}
                                    {reviewedRun.status === 'draft' && (
                                        <button
                                            type="button"
                                            onClick={() => publishDraft(reviewedRun)}
                                            disabled={!canApplyReviewedRun || busyAction !== ''}
                                            className="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            {busyAction === `publish-${reviewedRun.id}`
                                                ? 'Menerapkan...'
                                                : 'Terapkan ke Jadwal Resmi'}
                                        </button>
                                    )}
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setSelectedRunId(null);
                                            setReview(null);
                                            setPlacementTarget(null);
                                        }}
                                        className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-white"
                                    >
                                        Tutup Review
                                    </button>
                                </div>
                                {Object.keys(reviewedRun.diagnostics?.soft_warnings ?? {}).length > 0 && (
                                    <div className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                                        <p className="font-semibold">Peringatan beban (tidak memblokir)</p>
                                        <ul className="mt-1 list-inside list-disc">
                                            {Object.entries(reviewedRun.diagnostics.soft_warnings).map(([key, count]) => (
                                                <li key={key}>{warningLabels[key] ?? key}: {count}</li>
                                            ))}
                                        </ul>
                                    </div>
                                )}
                            </div>

                            <section className={`rounded-xl border p-4 ${
                                hardViolationCount > 0
                                    ? 'border-rose-200 bg-rose-50'
                                    : verification
                                        ? 'border-emerald-200 bg-emerald-50'
                                        : 'border-slate-200 bg-white'
                            }`} aria-live="polite">
                                <h4 className="font-semibold text-slate-900">Verifikasi sebelum diterapkan</h4>
                                {verification ? (
                                    <>
                                        <dl className="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
                                            {verificationItems.map(([key, label]) => (
                                                <div key={key} className="rounded-lg bg-white/80 px-3 py-2">
                                                    <dt className="text-xs text-slate-600">{label}</dt>
                                                    <dd className={`mt-1 text-lg font-bold ${
                                                        Number(verification[key]) > 0
                                                            ? 'text-rose-700'
                                                            : 'text-emerald-700'
                                                    }`}>
                                                        {Number(verification[key] ?? 0).toLocaleString('id-ID')}
                                                    </dd>
                                                </div>
                                            ))}
                                        </dl>
                                        <p className="mt-3 text-sm text-slate-700" role="status">
                                            {hardViolationCount > 0
                                                ? 'Tombol penerapan dikunci sampai semua hard conflict dan pelanggaran diperbaiki.'
                                                : 'Hard constraint lolos. Kartu belum lengkap tetap ditampilkan sebagai peringatan.'}
                                        </p>
                                    </>
                                ) : (
                                    <p className="mt-2 text-sm text-slate-600">Hasil verifikasi belum tersedia.</p>
                                )}
                            </section>

                            {classLoadSummary ? (
                                <details className="rounded-xl border border-slate-200 bg-white">
                                    <summary className="cursor-pointer px-4 py-3 text-sm font-semibold text-slate-900">
                                        Rekap beban JP per kelas · {classLoadSummary.available_slots_per_week} slot tersedia/minggu
                                    </summary>
                                    <div className="overflow-x-auto border-t border-slate-100">
                                        <table className="min-w-full divide-y divide-slate-200 text-left text-sm">
                                            <thead className="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                                <tr>
                                                    <th className="px-4 py-3">Kelas</th>
                                                    <th className="px-4 py-3">JP ditugaskan</th>
                                                    <th className="px-4 py-3">JP terjadwal</th>
                                                    <th className="px-4 py-3">Slot tersedia/minggu</th>
                                                    <th className="px-4 py-3">Selisih target - slot</th>
                                                    <th className="px-4 py-3">Indikator</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-slate-100">
                                                {classLoadSummary.classes.map((classLoad) => (
                                                    <tr key={classLoad.class_id}>
                                                        <td className="whitespace-nowrap px-4 py-3 font-medium text-slate-900">{classLoad.class_name}</td>
                                                        <td className="px-4 py-3 text-slate-700">{classLoad.assigned_jp}</td>
                                                        <td className="px-4 py-3 text-slate-700">{classLoad.scheduled_jp}</td>
                                                        <td className="px-4 py-3 text-slate-700">{classLoad.available_slots}</td>
                                                        <td className="px-4 py-3 text-slate-700">{classLoad.difference > 0 ? '+' : ''}{classLoad.difference}</td>
                                                        <td className="px-4 py-3">
                                                            <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${
                                                                classLoad.status === 'pas'
                                                                    ? 'bg-emerald-100 text-emerald-800'
                                                                    : classLoad.status === 'kelebihan'
                                                                        ? 'bg-rose-100 text-rose-800'
                                                                        : 'bg-amber-100 text-amber-900'
                                                            }`}>
                                                                {classLoad.status}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                ))}
                                                {!classLoadSummary.classes.length ? (
                                                    <tr>
                                                        <td colSpan={6} className="px-4 py-6 text-center text-slate-500">
                                                            Belum ada kelas pada semester ini.
                                                        </td>
                                                    </tr>
                                                ) : null}
                                            </tbody>
                                        </table>
                                    </div>
                                </details>
                            ) : null}

                            <section className="space-y-3">
                                <div className="flex flex-wrap items-end justify-between gap-3">
                                    <div>
                                        <h4 className="font-semibold text-slate-900">Matriks Jadwal Interaktif</h4>
                                        <p className="mt-1 text-xs text-slate-500">
                                            Seret blok ke slot lain pada kelas yang sama. Server akan memvalidasi guru, kelas, ruang, dan rentang JP sebelum menyimpan.
                                        </p>
                                    </div>
                                    <div className="flex flex-wrap gap-2">
                                        <label className="sr-only" htmlFor="timetable-grid-view">Filter tampilan</label>
                                        <select
                                            id="timetable-grid-view"
                                            value={gridView}
                                            onChange={(event) => setGridView(event.target.value)}
                                            className="rounded-lg border-slate-300 text-xs"
                                        >
                                            <option value="all">Semua Kelas</option>
                                            <option value="class">Per Kelas</option>
                                            <option value="teacher">Per Guru</option>
                                        </select>
                                        {gridView === 'class' && (
                                            <select
                                                aria-label="Pilih kelas"
                                                value={gridClassFilter}
                                                onChange={(event) => setGridClassFilter(event.target.value)}
                                                className="rounded-lg border-slate-300 text-xs"
                                            >
                                                <option value="">Pilih kelas</option>
                                                {sortedMasterClasses.map((classItem) => (
                                                    <option key={classItem.id} value={classItem.id}>{classItem.name}</option>
                                                ))}
                                            </select>
                                        )}
                                        {gridView === 'teacher' && (
                                            <select
                                                aria-label="Pilih guru"
                                                value={gridTeacherFilter}
                                                onChange={(event) => setGridTeacherFilter(event.target.value)}
                                                className="rounded-lg border-slate-300 text-xs"
                                            >
                                                <option value="">Pilih guru</option>
                                                {matrixTeacherOptions.map((teacher) => (
                                                    <option key={teacher.id} value={teacher.id}>{teacher.name}</option>
                                                ))}
                                            </select>
                                        )}
                                    </div>
                                </div>
                                <div className="flex flex-wrap items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 p-2">
                                    <span className="px-1 text-[11px] font-semibold uppercase tracking-wide text-slate-500">Hari inline</span>
                                    {[
                                        ['senin', 'Senin'],
                                        ['selasa', 'Selasa'],
                                        ['rabu', 'Rabu'],
                                        ['kamis', 'Kamis'],
                                        ['jumat', 'Jumat'],
                                        ['sabtu', 'Sabtu'],
                                        ['all', 'Semua Hari'],
                                    ].map(([value, label]) => (
                                        <button
                                            key={value}
                                            type="button"
                                            onClick={() => setInlineMatrixDay(value)}
                                            className={`rounded-lg px-2.5 py-1.5 text-xs font-semibold transition ${
                                                inlineMatrixDay === value
                                                    ? 'bg-indigo-600 text-white'
                                                    : 'bg-white text-slate-600 hover:bg-indigo-50 hover:text-indigo-700'
                                            }`}
                                        >
                                            {label}
                                        </button>
                                    ))}
                                </div>
                                <TimetableMatrixTable
                                    matrixRows={matrixRows}
                                    matrixPeriods={inlineMatrixPeriods}
                                    matrixDayGroups={inlineMatrixDayGroups}
                                    matrixEntriesByClass={matrixEntriesByClass}
                                    cardsById={cardsById}
                                    gridHover={gridHover}
                                    canMutate={canMutate}
                                    onDragStart={handleGridDragStart}
                                    onDragEnd={handleGridDragEnd}
                                    onCellDragOver={handleCellDragOver}
                                    onCellDragLeave={handleCellDragLeave}
                                    onCellDrop={handleGridDrop}
                                    onFocusEntry={setFocusedGridEntry}
                                    maxHeightClass={inlineMatrixDay === 'all' ? 'max-h-[62vh]' : 'max-h-[55vh]'}
                                />
                                <div className="sticky bottom-0 z-20 min-h-16 rounded-xl border border-indigo-200 bg-slate-900 px-4 py-3 text-white shadow-lg" aria-live="polite">
                                    {focusedGridEntry ? (
                                        <div className="flex flex-wrap items-center gap-x-5 gap-y-1 text-xs">
                                            <strong className="text-sm">{focusedGridEntry.mata_pelajaran || 'Mapel'}</strong>
                                            <span>{focusedGridEntry.kelas}</span>
                                            <span>{focusedGridEntry.kode_guru ? `${focusedGridEntry.kode_guru} · ` : ''}{focusedGridEntry.guru}</span>
                                            <span>{focusedGridEntry.room_name || 'Tanpa ruang khusus'}</span>
                                            <span>{dayLabels[focusedGridEntry.hari] ?? focusedGridEntry.hari} · Jam {focusedGridEntry.period_number} · {focusedGridEntry.jam_mulai?.slice(0, 5)}–{focusedGridEntry.jam_selesai?.slice(0, 5)}</span>
                                        </div>
                                    ) : (
                                        <p className="text-xs text-slate-200">Arahkan atau pilih blok jadwal untuk melihat detailnya.</p>
                                    )}
                                </div>
                            </section>

                            {isMatrixFocusOpen && (
                                <div
                                    className="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/70 p-3"
                                    role="dialog"
                                    aria-modal="true"
                                    aria-labelledby="timetable-matrix-focus-title"
                                    onMouseDown={(event) => {
                                        if (event.target === event.currentTarget) {
                                            setIsMatrixFocusOpen(false);
                                        }
                                    }}
                                >
                                    <div className="flex max-h-[calc(100vh-24px)] w-[calc(100vw-24px)] flex-col gap-3 rounded-2xl bg-slate-100 p-3 shadow-2xl">
                                        <div className="flex items-center justify-between gap-3">
                                            <div>
                                                <h4 id="timetable-matrix-focus-title" className="font-semibold text-slate-900">Matriks Jadwal · Mode Fokus</h4>
                                                <p className="text-xs text-slate-500">Geser tabel ke samping atau ke bawah. Header kelas dan jam tetap terlihat.</p>
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() => setIsMatrixFocusOpen(false)}
                                                className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                            >
                                                Tutup
                                            </button>
                                        </div>
                                        <TimetableMatrixTable
                                            matrixRows={matrixRows}
                                            matrixPeriods={matrixPeriods}
                                            matrixDayGroups={matrixDayGroups}
                                            matrixEntriesByClass={matrixEntriesByClass}
                                            cardsById={cardsById}
                                            gridHover={gridHover}
                                            canMutate={canMutate}
                                            onDragStart={handleGridDragStart}
                                            onDragEnd={handleGridDragEnd}
                                            onCellDragOver={handleCellDragOver}
                                            onCellDragLeave={handleCellDragLeave}
                                            onCellDrop={handleGridDrop}
                                            onFocusEntry={setFocusedGridEntry}
                                            maxHeightClass="max-h-[calc(100vh-112px)]"
                                        />
                                    </div>
                                </div>
                            )}

                            <section className="space-y-3">
                                <h4 className="font-semibold text-slate-900">Unplaced Cards Report</h4>
                                {unplacedCards.length ? (
                                    <div className="grid grid-cols-1 gap-3 xl:grid-cols-2">
                                        {unplacedCards.map((report) => {
                                            const lessonId = Number(report.timetable_lesson_id ?? report.id);
                                            const card = cardsById.get(lessonId);

                                            return (
                                                <article key={lessonId} className="rounded-xl border border-rose-200 bg-white p-4">
                                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                                        <div>
                                                            <h5 className="font-semibold text-slate-900">
                                                                {report.class_name} · {report.subject_name}
                                                            </h5>
                                                            <p className="text-xs text-slate-500">{report.teacher_name}</p>
                                                        </div>
                                                        <span className="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-800">
                                                            Belum lengkap
                                                        </span>
                                                    </div>
                                                    <p className="mt-3 text-sm text-rose-800">
                                                        {reasonLabels[report.reason] ?? 'Kartu belum dapat ditempatkan.'}
                                                    </p>
                                                    <div className="mt-3 flex flex-col gap-2">
                                                        {(report.blocks ?? []).map((block) => (
                                                            <div
                                                                key={block.block_number}
                                                                draggable={canMutate && Boolean(card)}
                                                                onDragStart={(event) => {
                                                                    if (card) {
                                                                        handleGridDragStart(event, card, block.block_number, null, block.duration_jp);
                                                                    }
                                                                }}
                                                                onDragEnd={() => {
                                                                    setDraggedBlock(null);
                                                                    setGridHover(null);
                                                                }}
                                                                className="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-rose-50 px-3 py-2"
                                                            >
                                                                <span className="text-xs text-slate-700">
                                                                    Blok {block.block_number} · {block.duration_jp} JP — {reasonLabels[block.reason] ?? reasonLabels[report.reason]}
                                                                </span>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => openPlacement(card ?? {
                                                                        timetable_lesson_id: lessonId,
                                                                        kelas: report.class_name,
                                                                        mata_pelajaran: report.subject_name,
                                                                        guru: report.teacher_name,
                                                                        room_names: [],
                                                                    }, block.block_number, null, block.duration_jp)}
                                                                    disabled={!canMutate || busyAction !== ''}
                                                                    className="rounded-lg border border-indigo-200 bg-white px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50 disabled:cursor-not-allowed disabled:opacity-50"
                                                                >
                                                                    Tempatkan
                                                                </button>
                                                            </div>
                                                        ))}
                                                        {!report.blocks?.length && (
                                                            <p className="text-xs text-slate-500">
                                                                Perbaiki konfigurasi kartu pada Master Penjadwalan sebelum menempatkannya.
                                                            </p>
                                                        )}
                                                    </div>
                                                </article>
                                            );
                                        })}
                                    </div>
                                ) : (
                                    <p className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                                        Semua kartu pada draft ini sudah terpasang.
                                    </p>
                                )}
                            </section>

                            <section className="space-y-3">
                                <h4 className="font-semibold text-slate-900">Kartu Terpasang</h4>
                                <div className="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-2 xl:grid-cols-5">
                                    <label className="flex flex-col gap-1 text-xs font-semibold text-slate-600">
                                        Filter Kelas
                                        <select value={placedClassFilter} onChange={(event) => setPlacedClassFilter(event.target.value)} className="rounded-lg border-slate-300 text-sm font-normal">
                                            <option value="">Semua Kelas</option>
                                            {placedClasses.map((name) => <option key={name} value={name}>{name}</option>)}
                                        </select>
                                    </label>
                                    <label className="flex flex-col gap-1 text-xs font-semibold text-slate-600">
                                        Filter Guru
                                        <select value={placedTeacherFilter} onChange={(event) => setPlacedTeacherFilter(event.target.value)} className="rounded-lg border-slate-300 text-sm font-normal">
                                            <option value="">Semua Guru</option>
                                            {placedTeachers.map((name) => <option key={name} value={name}>{name}</option>)}
                                        </select>
                                    </label>
                                    <label className="flex flex-col gap-1 text-xs font-semibold text-slate-600">
                                        Filter Hari
                                        <select value={placedDayFilter} onChange={(event) => setPlacedDayFilter(event.target.value)} className="rounded-lg border-slate-300 text-sm font-normal">
                                            <option value="">Semua Hari</option>
                                            {['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'].map((day) => (
                                                <option key={day} value={day}>{dayLabels[day]}</option>
                                            ))}
                                        </select>
                                    </label>
                                    <label className="flex flex-col gap-1 text-xs font-semibold text-slate-600">
                                        Urutkan
                                        <select value={placedSort} onChange={(event) => setPlacedSort(event.target.value)} className="rounded-lg border-slate-300 text-sm font-normal">
                                            <option value="class-day-period">Kelas → Hari → Jam</option>
                                            <option value="day-period-class">Hari → Jam → Kelas</option>
                                            <option value="teacher-day-period">Guru → Hari → Jam</option>
                                        </select>
                                    </label>
                                    <label className="flex flex-col gap-1 text-xs font-semibold text-slate-600">
                                        Cari
                                        <input value={placedSearch} onChange={(event) => setPlacedSearch(event.target.value)} placeholder="Mapel/guru/kelas" className="rounded-lg border-slate-300 text-sm font-normal" />
                                    </label>
                                </div>
                                {placedEntriesFiltered.length ? (
                                    <div className="grid grid-cols-1 gap-3 xl:grid-cols-2">
                                        {placedEntriesFiltered.map((entry) => (
                                            <article key={entry.id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4">
                                                <div>
                                                    <p className="font-semibold text-slate-900">
                                                        {entry.kelas} · {entry.mata_pelajaran}
                                                    </p>
                                                    <p className="mt-1 text-xs text-slate-600">
                                                        {entry.guru} · Blok {entry.segment_number} ({entry.duration_jp} JP)
                                                    </p>
                                                    <p className="text-xs text-slate-500">
                                                        {dayLabels[entry.hari] ?? entry.hari}, jam {entry.period_number} · {entry.jam_mulai?.slice(0, 5)}–{entry.jam_selesai?.slice(0, 5)}
                                                        {entry.room_name ? ` · ${entry.room_name}` : ''}
                                                    </p>
                                                </div>
                                                <div className="flex flex-wrap gap-2">
                                                    {entry.segment_number === 1 ? (
                                                        <button
                                                            type="button"
                                                            onClick={() => toggleCardLock(entry)}
                                                            disabled={!canMutate || busyAction !== ''}
                                                            className={`rounded-lg border px-3 py-2 text-xs font-semibold disabled:cursor-not-allowed disabled:opacity-50 ${
                                                                entry.is_locked
                                                                    ? 'border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100'
                                                                    : 'border-slate-300 text-slate-700 hover:bg-slate-50'
                                                            }`}
                                                        >
                                                            {entry.is_locked ? 'Lepas kunci kartu' : 'Kunci kartu'}
                                                        </button>
                                                    ) : null}
                                                    <button
                                                        type="button"
                                                        onClick={() => openPlacement(cardsById.get(Number(entry.timetable_lesson_id)), entry.segment_number, entry, entry.duration_jp)}
                                                        disabled={!canMutate || busyAction !== '' || entry.is_locked}
                                                        className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                                                    >
                                                        {entry.is_locked ? 'Terkunci' : 'Pindahkan'}
                                                    </button>
                                                </div>
                                            </article>
                                        ))}
                                    </div>
                                ) : (
                                    <p className="text-sm text-slate-500">
                                        {(reviewedRun?.entries ?? []).length
                                            ? 'Tidak ada kartu yang cocok dengan filter atau pencarian.'
                                            : 'Belum ada blok yang terpasang.'}
                                    </p>
                                )}
                            </section>

                            {isMasterDataOpen && (
                                <div
                                    className="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/50 p-4"
                                    role="dialog"
                                    aria-modal="true"
                                    aria-labelledby="timetable-master-data-title"
                                    onMouseDown={(event) => {
                                        if (event.target === event.currentTarget) {
                                            setIsMasterDataOpen(false);
                                        }
                                    }}
                                >
                                    <div className="max-h-[90vh] w-full max-w-6xl overflow-hidden rounded-2xl bg-white shadow-2xl">
                                        <div className="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 px-5 py-4">
                                            <div>
                                                <h4 id="timetable-master-data-title" className="font-bold text-slate-900">Master Data · aSc</h4>
                                                <p className="mt-1 text-xs text-slate-500">Ringkasan entitas draft dan akses cepat ke editor master yang sudah tersedia.</p>
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() => setIsMasterDataOpen(false)}
                                                className="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                            >
                                                Tutup
                                            </button>
                                        </div>
                                        <div className="grid max-h-[calc(90vh-76px)] grid-cols-1 overflow-y-auto md:grid-cols-[170px_1fr]">
                                            <nav className="flex gap-2 overflow-x-auto border-b border-slate-200 bg-slate-50 p-3 md:flex-col md:border-b-0 md:border-r">
                                                {[
                                                    ['teachers', 'Guru'],
                                                    ['classes', 'Kelas'],
                                                    ['subjects', 'Mata Pelajaran'],
                                                    ['rooms', 'Ruang'],
                                                ].map(([type, label]) => (
                                                    <button
                                                        key={type}
                                                        type="button"
                                                        onClick={() => {
                                                            setMasterDataType(type);
                                                            setMasterEntityId('');
                                                        }}
                                                        className={`rounded-lg px-3 py-2 text-left text-xs font-semibold ${
                                                            masterDataType === type
                                                                ? 'bg-indigo-100 text-indigo-800'
                                                                : 'text-slate-600 hover:bg-white'
                                                        }`}
                                                    >
                                                        {label}
                                                    </button>
                                                ))}
                                                <div className="mt-auto hidden border-t border-slate-200 pt-3 md:block">
                                                    <a
                                                        href={route('admin.timetable.master.index')}
                                                        className="block rounded-lg px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-50"
                                                    >
                                                        Pelajaran / Lesson Cards
                                                    </a>
                                                    <a
                                                        href={route('admin.timetable.constraints.index', {
                                                            tahun_ajaran_id: term?.id,
                                                            semester: term?.semester,
                                                        })}
                                                        className="block rounded-lg px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-50"
                                                    >
                                                        Waktu Kosong & Pembatasan
                                                    </a>
                                                </div>
                                            </nav>
                                            <div className="space-y-4 p-4 sm:p-5">
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <h5 className="font-semibold text-slate-900">
                                                        {masterDataType === 'teachers' ? 'Guru' : masterDataType === 'classes' ? 'Kelas' : masterDataType === 'subjects' ? 'Mata Pelajaran' : 'Ruang'}
                                                    </h5>
                                                    <div className="flex flex-wrap gap-2">
                                                        {masterDataType === 'teachers' && (
                                                            <a href={route('admin.guru.index')} className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Kelola Guru</a>
                                                        )}
                                                        {masterDataType === 'classes' && (
                                                            <a href={route('admin.kelas.index')} className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Kelola Kelas</a>
                                                        )}
                                                        {masterDataType === 'subjects' && (
                                                            <a href={route('admin.mapel.index')} className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Kelola Mata Pelajaran</a>
                                                        )}
                                                        {masterDataType === 'rooms' && (
                                                            <a href={route('admin.timetable.master.index')} className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Kelola Ruang</a>
                                                        )}
                                                    </div>
                                                </div>
                                                <div className="overflow-x-auto rounded-lg border border-slate-200">
                                                    <table className="w-full min-w-[460px] text-left text-xs">
                                                        <thead className="bg-slate-50 text-slate-600">
                                                            <tr>
                                                                <th className="px-3 py-2">Nama</th>
                                                                <th className="px-3 py-2">Kode</th>
                                                                <th className="px-3 py-2 text-right">Jumlah JP</th>
                                                                <th className="px-3 py-2">Indikator</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            {(masterLists[masterDataType] ?? []).map((item) => (
                                                                <tr
                                                                    key={item.id}
                                                                    onClick={() => setMasterEntityId(String(item.id))}
                                                                    className={`cursor-pointer border-t border-slate-100 ${
                                                                        String(masterEntityId || (masterLists[masterDataType]?.[0]?.id ?? '')) === String(item.id)
                                                                            ? 'bg-indigo-50'
                                                                            : 'hover:bg-slate-50'
                                                                    }`}
                                                                >
                                                                    <td className="px-3 py-2 font-medium text-slate-800">{item.name}</td>
                                                                    <td className="px-3 py-2 text-slate-600">{item.code || '—'}</td>
                                                                    <td className="px-3 py-2 text-right text-slate-600">{item.jp ?? 0}</td>
                                                                    <td className="px-3 py-2">
                                                                        <span className="inline-block h-3 w-3 rounded-sm border border-slate-300" style={{ backgroundColor: masterDataType === 'teachers' ? teacherColor(item.id).backgroundColor : subjectColor(item.code || item.name) }} />
                                                                    </td>
                                                                </tr>
                                                            ))}
                                                            {!(masterLists[masterDataType] ?? []).length && (
                                                                <tr><td colSpan={4} className="px-3 py-6 text-center text-slate-500">Belum ada data untuk filter semester ini.</td></tr>
                                                            )}
                                                        </tbody>
                                                    </table>
                                                </div>
                                                {masterDataType !== 'subjects' && (masterLists[masterDataType] ?? []).length > 0 && (
                                                    <div>
                                                        <div className="mb-2 flex flex-wrap items-center justify-between gap-2">
                                                            <div>
                                                                <p className="text-sm font-semibold text-slate-800">Waktu Kosong</p>
                                                                <p className="text-[11px] text-slate-500">Klik slot untuk memblokir atau membuka slot. Hijau tersedia, merah terlarang.</p>
                                                            </div>
                                                            {availabilitySaving && <span className="text-xs text-indigo-700">Menyimpan...</span>}
                                                        </div>
                                                        {(() => {
                                                            const entity = (masterLists[masterDataType] ?? []).find((item) => (
                                                                Number(item.id) === Number(masterEntityId || masterLists[masterDataType]?.[0]?.id)
                                                            ));
                                                            const entityType = masterDataType === 'teachers'
                                                                ? 'teacher'
                                                                : masterDataType === 'classes' ? 'class' : 'room';
                                                            const existing = new Map((review?.constraints ?? [])
                                                                .filter((constraint) => (
                                                                    constraint.entity_type === entityType
                                                                    && Number(constraint.entity_id) === Number(entity?.id)
                                                                ))
                                                                .map((constraint) => [
                                                                    Number(constraint.timetable_period_id),
                                                                    constraint.constraint_type,
                                                                ]));

                                                            return (
                                                                <div className="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-6">
                                                                    {matrixPeriods
                                                                        .filter((period) => (
                                                                            period.is_active
                                                                            && period.slot_type === 'lesson'
                                                                            && period.period_type === 'lesson'
                                                                        ))
                                                                        .map((period) => {
                                                                            const constraint = existing.get(Number(period.id));
                                                                            const blocked = constraint === 'forbidden';
                                                                            return (
                                                                                <button
                                                                                    key={period.id}
                                                                                    type="button"
                                                                                    onClick={() => saveMasterAvailability(entityType, entity?.id, period.id)}
                                                                                    disabled={!canMutate || availabilitySaving || !entity}
                                                                                    title={`${dayLabels[period.day_of_week] ?? period.day_of_week} Jam ${period.period_number} · ${blocked ? 'Terlarang' : constraint === 'avoid' ? 'Hindari' : 'Tersedia'}`}
                                                                                    className={`rounded-md border px-2 py-1.5 text-[10px] font-semibold disabled:cursor-not-allowed disabled:opacity-60 ${
                                                                                        blocked
                                                                                            ? 'border-rose-300 bg-rose-100 text-rose-800'
                                                                                            : constraint === 'avoid'
                                                                                                ? 'border-amber-300 bg-amber-100 text-amber-800'
                                                                                                : 'border-emerald-300 bg-emerald-100 text-emerald-800'
                                                                                    }`}
                                                                                >
                                                                                    {dayLabels[period.day_of_week]?.slice(0, 3)} · {period.period_number}
                                                                                </button>
                                                                            );
                                                                        })}
                                                                </div>
                                                            );
                                                        })()}
                                                    </div>
                                                )}
                                                {masterDataType === 'subjects' && (
                                                    <p className="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                                                        Pembatasan waktu saat ini dikelola pada level guru, kelas, dan ruang. Untuk pola kartu/blok pelajaran, gunakan Master Penjadwalan.
                                                    </p>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            )}

                            {placementTarget && (
                                <div
                                    className="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/50 p-4"
                                    role="dialog"
                                    aria-modal="true"
                                    aria-labelledby="manual-placement-title"
                                    onMouseDown={(event) => {
                                        if (event.target === event.currentTarget) {
                                            setPlacementTarget(null);
                                        }
                                    }}
                                >
                                <form
                                    onSubmit={submitPlacement}
                                    className="max-h-[90vh] w-full max-w-2xl overflow-y-auto space-y-4 rounded-2xl border border-indigo-200 bg-white p-4 shadow-2xl sm:p-6"
                                >
                                    <div>
                                        <h4 id="manual-placement-title" className="font-semibold text-slate-900">
                                            {placementTarget.entry ? 'Pindahkan' : 'Tempatkan'} Blok {placementTarget.segmentNumber}
                                        </h4>
                                        <p className="mt-1 text-sm text-slate-600">
                                            {placementTarget.card.kelas ?? 'Kartu'} · {placementTarget.card.mata_pelajaran ?? ''} · {placementTarget.card.guru ?? ''}
                                        </p>
                                    </div>
                                    {error && (
                                        <p className="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700" role="alert">
                                            {error}
                                        </p>
                                    )}
                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <label className="flex flex-col gap-1.5 text-sm font-medium text-slate-700">
                                            Slot mulai
                                            <select
                                                required
                                                value={placementData.timetable_period_id}
                                                onChange={(event) => setPlacementData((current) => ({
                                                    ...current,
                                                    timetable_period_id: event.target.value,
                                                }))}
                                                className="rounded-xl border-slate-300 text-sm"
                                            >
                                                <option value="">Pilih slot</option>
                                                {placementSlotOptions.map(({ period, isAvailable, label }) => (
                                                    <option key={period.id} value={period.id} disabled={!isAvailable}>
                                                        {label}
                                                    </option>
                                                ))}
                                            </select>
                                            {(selectedPlacementOption?.conflicts ?? []).map((detail) => (
                                                    <span key={detail} className="text-xs text-rose-700">{detail}</span>
                                            ))}
                                            {(review.period_options ?? []).length === 0 && (
                                                <span className="text-xs text-rose-700">
                                                    Tidak ada opsi slot pada semester ini.
                                                </span>
                                            )}
                                        </label>
                                        <label className="flex flex-col gap-1.5 text-sm font-medium text-slate-700">
                                            Ruang
                                            <select
                                                value={placementData.room_name_snapshot}
                                                onChange={(event) => setPlacementData((current) => ({
                                                    ...current,
                                                    room_name_snapshot: event.target.value,
                                                }))}
                                                disabled={!placementTarget.card.required_room_group_id}
                                                className="rounded-xl border-slate-300 text-sm disabled:bg-slate-100"
                                            >
                                                {!placementTarget.card.required_room_group_id ? (
                                                    <option value="">Tidak perlu ruang khusus</option>
                                                )                                                 : (placementTarget.card.room_names ?? []).map((roomName) => (
                                                    <option key={roomName} value={roomName}>{roomName}</option>
                                                ))}
                                            </select>
                                        </label>
                                    </div>
                                    {placementTarget.card.required_room_group_id && !(placementTarget.card.room_names ?? []).length && (
                                        <p className="text-sm text-rose-700" role="alert">
                                            Grup ruang tidak memiliki ruang aktif. Perbaiki melalui Master Penjadwalan.
                                        </p>
                                    )}
                                    <div className="flex flex-wrap gap-2">
                                        <button
                                            type="submit"
                                            disabled={!canMutate
                                                || isLoadingReview
                                                || busyAction !== ''
                                                || !placementData.timetable_period_id
                                                || !selectedPlacementOption?.isAvailable}
                                            className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            {busyAction === 'move-block' ? 'Menyimpan...' : 'Simpan Penempatan'}
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setPlacementTarget(null)}
                                            className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                                        >
                                            Batal
                                        </button>
                                    </div>
                                </form>
                                </div>
                            )}
                        </div>
                    ) : null}
                </div>
            )}
        </section>
    );
}
