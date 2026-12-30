function isLessonPeriod(period) {
    return period?.is_active
        && period.slot_type === 'lesson'
        && period.period_type === 'lesson';
}

function isCrossableBreak(period) {
    const type = String(period?.period_type ?? '').toLowerCase();

    return period?.slot_type === 'break'
        && ['break', 'prayer', 'rest', 'istirahat', 'duha', 'dzuhur'].includes(type);
}

function periodSpan(index, startPeriodId, duration) {
    const start = index.periodPositions.get(Number(startPeriodId));
    if (!start) {
        return [];
    }

    const dayPeriods = index.periodsByDay.get(start.day);
    const span = [];
    let previousOrder = null;

    for (let periodIndex = start.index; periodIndex < dayPeriods.length; periodIndex++) {
        const period = dayPeriods[periodIndex];
        const slotOrder = Number(period.slot_order);

        if (previousOrder !== null && slotOrder !== previousOrder + 1) {
            return [];
        }

        if (isLessonPeriod(period)) {
            span.push(Number(period.id));
        } else if (isCrossableBreak(period)) {
            previousOrder = slotOrder;
            continue;
        } else {
            return [];
        }

        previousOrder = slotOrder;
        if (span.length === duration) {
            return span;
        }
    }

    return [];
}

function addOccupant(occupancy, resourceId, periodId, entry) {
    if (resourceId === null || resourceId === undefined || resourceId === '') {
        return;
    }

    const key = `${resourceId}:${periodId}`;
    let occupants = occupancy.get(key);

    if (!occupants) {
        occupants = {
            count: 0,
            entryGroups: new Map(),
            jointGroupCounts: new Map(),
        };
        occupancy.set(key, occupants);
    }

    const entryId = String(entry.id);
    if (occupants.entryGroups.has(entryId)) {
        return;
    }

    const jointGroup = entry.joint_group_key && entry.joint_group_type
        ? `${entry.joint_group_type}:${entry.joint_group_key}`
        : null;
    occupants.entryGroups.set(entryId, jointGroup);
    occupants.count++;

    if (jointGroup) {
        occupants.jointGroupCounts.set(
            jointGroup,
            (occupants.jointGroupCounts.get(jointGroup) ?? 0) + 1,
        );
    }
}

function hasConflict(occupancy, resourceId, periodId, excludedEntryId, jointGroup) {
    if (resourceId === null || resourceId === undefined || resourceId === '') {
        return false;
    }

    const occupants = occupancy.get(`${resourceId}:${periodId}`);
    if (!occupants) {
        return false;
    }

    const excludedId = excludedEntryId === null || excludedEntryId === undefined
        ? null
        : String(excludedEntryId);
    const excludesEntry = excludedId !== null && occupants.entryGroups.has(excludedId);
    const sameJointGroupCount = jointGroup
        ? occupants.jointGroupCounts.get(jointGroup) ?? 0
        : 0;
    const excludedJointGroup = excludesEntry ? occupants.entryGroups.get(excludedId) : null;
    const excludedEntryIsInJointGroup = jointGroup !== null && excludedJointGroup === jointGroup;
    const ignoredCount = sameJointGroupCount
        + (excludesEntry ? 1 : 0)
        - (excludesEntry && excludedEntryIsInJointGroup ? 1 : 0);

    return occupants.count > ignoredCount;
}

function resourceRules(constraints, entityType, entityId) {
    return constraints.get(`${entityType}:${entityId}`);
}

function violatesConstraint(constraints, entityType, entityId, periodId) {
    const rules = resourceRules(constraints, entityType, entityId);
    if (!rules) {
        return false;
    }

    return rules.forbidden.has(periodId)
        || (rules.available.size > 0 && !rules.available.has(periodId));
}

export function buildTimetableGridOccupancy(review) {
    const periods = review?.period_options ?? [];
    const entries = review?.run?.entries ?? [];
    const periodsByDay = new Map();
    const periodPositions = new Map();
    const periodById = new Map();
    const lessonPeriodCountsByDay = new Map();

    periods.forEach((period) => {
        const dayPeriods = periodsByDay.get(period.day_of_week) ?? [];
        dayPeriods.push(period);
        periodsByDay.set(period.day_of_week, dayPeriods);
        periodById.set(Number(period.id), period);
    });

    periodsByDay.forEach((dayPeriods) => {
        dayPeriods.sort((left, right) => Number(left.slot_order) - Number(right.slot_order));
        lessonPeriodCountsByDay.set(
            dayPeriods[0]?.day_of_week,
            dayPeriods.filter(isLessonPeriod).length,
        );
        dayPeriods.forEach((period, index) => {
            periodPositions.set(Number(period.id), {
                day: period.day_of_week,
                index,
            });
        });
    });

    const index = {
        periodsByDay,
        periodPositions,
        periodById,
        spans: new Map(),
        classes: new Map(),
        teachers: new Map(),
        rooms: new Map(),
        entriesByClassPeriod: new Map(),
        constraints: new Map(),
    };

    periods.forEach((period) => {
        if (!isLessonPeriod(period)) {
            return;
        }

        const lessonPeriodCount = lessonPeriodCountsByDay.get(period.day_of_week) ?? 0;

        for (let duration = 1; duration <= lessonPeriodCount; duration++) {
            const span = periodSpan(index, period.id, duration);
            if (span.length === duration) {
                index.spans.set(`${period.id}:${duration}`, span);
            }
        }
    });

    entries.forEach((entry) => {
        const duration = Math.max(1, Number(entry.duration_jp ?? 1));
        const span = index.spans.get(`${entry.timetable_period_id}:${duration}`)
            ?? [Number(entry.timetable_period_id)];
        const classId = entry.class_id ?? entry.kelas_id;
        const teacherId = entry.teacher_id ?? entry.guru_id;
        const jointGroup = entry.joint_group_key && entry.joint_group_type
            ? `${entry.joint_group_type}:${entry.joint_group_key}`
            : null;

        span.forEach((periodId) => {
            addOccupant(index.classes, classId, periodId, entry);
            addOccupant(index.teachers, teacherId, periodId, entry);
            addOccupant(index.rooms, String(entry.room_name ?? '').trim().toLowerCase(), periodId, entry);
        });

        const classPeriodKey = `${classId}:${entry.timetable_period_id}`;
        const entriesAtClassPeriod = index.entriesByClassPeriod.get(classPeriodKey) ?? [];
        entriesAtClassPeriod.push({ ...entry, jointGroup });
        index.entriesByClassPeriod.set(classPeriodKey, entriesAtClassPeriod);
    });

    (review?.constraints ?? []).forEach((constraint) => {
        const key = `${constraint.entity_type}:${constraint.entity_id}`;
        let rules = index.constraints.get(key);

        if (!rules) {
            rules = { available: new Set(), forbidden: new Set() };
            index.constraints.set(key, rules);
        }

        if (constraint.constraint_type === 'available') {
            rules.available.add(Number(constraint.timetable_period_id));
        } else if (constraint.constraint_type === 'forbidden') {
            rules.forbidden.add(Number(constraint.timetable_period_id));
        }
    });

    return index;
}

export function getTimetableGridPlacementAvailability(
    index,
    card,
    startPeriodId,
    duration,
    roomName = '',
    excludedEntryId = null,
) {
    const periodIds = index?.spans.get(`${startPeriodId}:${duration}`) ?? [];
    const conflicts = [];

    if (periodIds.length !== duration) {
        return { isAvailable: false, conflicts: ['Tidak tersedia rentang JP yang valid.'], periodIds: [] };
    }
    if (card?.required_room_group_id && !roomName) {
        conflicts.push('Pilih ruang aktif yang diwajibkan.');
    }

    const classId = card?.class_id ?? card?.kelas_id;
    const teacherId = card?.teacher_id ?? card?.guru_id;
    const jointGroup = card?.joint_group_key && card?.joint_group_type
        ? `${card.joint_group_type}:${card.joint_group_key}`
        : null;

    periodIds.forEach((periodId) => {
        if (hasConflict(index.classes, classId, periodId, excludedEntryId, jointGroup)) {
            conflicts.push('Kelas sudah terisi pada slot tujuan.');
        }
        if (hasConflict(index.teachers, teacherId, periodId, excludedEntryId, jointGroup)) {
            conflicts.push('Guru sudah mengajar pada slot tujuan.');
        }
        if (roomName && hasConflict(index.rooms, roomName.trim().toLowerCase(), periodId, excludedEntryId, jointGroup)) {
            conflicts.push('Ruang sudah digunakan pada slot tujuan.');
        }
        if (violatesConstraint(index.constraints, 'class', classId, periodId)) {
            conflicts.push('Kelas memiliki pembatasan waktu pada slot tujuan.');
        }
        if (violatesConstraint(index.constraints, 'teacher', teacherId, periodId)) {
            conflicts.push('Guru memiliki pembatasan waktu pada slot tujuan.');
        }
        if (
            card?.required_room_group_id
            && violatesConstraint(index.constraints, 'room', card.required_room_group_id, periodId)
        ) {
            conflicts.push('Ruang memiliki pembatasan waktu pada slot tujuan.');
        }
    });

    return {
        isAvailable: conflicts.length === 0,
        conflicts: [...new Set(conflicts)],
        periodIds,
    };
}

export function getTimetableGridSwapTarget(index, classId, periodId, excludedEntryId = null) {
    return (index?.entriesByClassPeriod.get(`${classId}:${periodId}`) ?? [])
        .find((entry) => String(entry.id) !== String(excludedEntryId)) ?? null;
}
