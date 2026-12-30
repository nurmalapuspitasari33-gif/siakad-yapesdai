const dayLabels = {
    senin: 'Senin',
    selasa: 'Selasa',
    rabu: 'Rabu',
    kamis: 'Kamis',
    jumat: 'Jumat',
    sabtu: 'Sabtu',
    minggu: 'Minggu',
};

function isLessonPeriod(period) {
    return period?.is_active
        && period.slot_type === 'lesson'
        && period.period_type === 'lesson';
}

function periodNumber(period) {
    return Number(period?.period_number ?? period?.slot_order ?? 0);
}

function slotDescription(period) {
    const number = periodNumber(period);

    return `${dayLabels[period.day_of_week] ?? period.day_of_week}, jam ${number}`;
}

function blockedSlotReason(period) {
    const slotType = `${period.slot_type ?? ''} ${period.period_type ?? ''}`.toLowerCase();

    if (/break|rest|istirahat|sholat|prayer/.test(slotType)) {
        return 'Menabrak istirahat';
    }

    return `Menabrak slot nonaktif (${slotDescription(period)})`;
}

function findPeriodSpan(periods, day, startPeriodId, duration) {
    const dayPeriods = periods
        .filter((period) => period.day_of_week === day)
        .sort((left, right) => Number(left.slot_order) - Number(right.slot_order));
    const startIndex = dayPeriods.findIndex((period) => Number(period.id) === Number(startPeriodId));

    return startIndex < 0 ? [] : dayPeriods.slice(startIndex, startIndex + duration);
}

function sameJointGroup(target, entry) {
    return Boolean(
        target.joint_group_key
        && target.joint_group_key === entry.joint_group_key
        && target.joint_group_type === entry.joint_group_type,
    );
}

function addUnique(reasons, reason) {
    if (!reasons.includes(reason)) {
        reasons.push(reason);
    }
}

function getResourceConstraints(constraints, entityType, entityId, periodId) {
    return constraints.filter((constraint) => (
        constraint.entity_type === entityType
        && Number(constraint.entity_id) === Number(entityId)
        && Number(constraint.timetable_period_id) === Number(periodId)
    ));
}

export function getTimetablePlacementOptions(review, target, roomName = '') {
    const periods = review?.period_options ?? [];
    const entries = review?.run?.entries ?? [];
    const constraints = review?.constraints ?? [];
    const duration = Math.max(1, Number(target?.duration_jp ?? 1));

    if (!target?.card || !periods.length) {
        return [];
    }

    return periods.map((period) => {
        const span = findPeriodSpan(periods, period.day_of_week, period.id, duration);
        const conflicts = [];
        const spanIds = new Set(span.map((spanPeriod) => Number(spanPeriod.id)));
        const contiguous = span.every((spanPeriod, index) => (
            index === 0
            || Number(spanPeriod.slot_order) === Number(span[index - 1].slot_order) + 1
        ));

        if (target.card.required_room_group_id && !roomName) {
            addUnique(conflicts, 'Pilih ruang aktif yang diwajibkan');
        }

        if (span.length !== duration) {
            addUnique(conflicts, 'Tidak tersedia cukup JP berurutan pada hari ini');
        }
        if (span.length === duration && !contiguous) {
            addUnique(conflicts, 'Rentang slot berurutan tidak cukup');
        }

        span.forEach((spanPeriod) => {
            if (!isLessonPeriod(spanPeriod)) {
                addUnique(conflicts, blockedSlotReason(spanPeriod));
            }
        });

        const targetEntryId = Number(target.entry?.id);

        entries.forEach((entry) => {
            if (
                Number(entry.id) === targetEntryId
                || sameJointGroup(target.card, entry)
            ) {
                return;
            }

            const entrySpan = findPeriodSpan(
                periods,
                entry.hari,
                entry.timetable_period_id,
                Math.max(1, Number(entry.duration_jp ?? 1)),
            );
            const overlappingPeriods = entrySpan.filter((entryPeriod) => spanIds.has(Number(entryPeriod.id)));

            if (!overlappingPeriods.length) {
                return;
            }

            overlappingPeriods.forEach((overlap) => {
                if (Number(entry.class_id) === Number(target.card.class_id ?? target.card.kelas_id)) {
                    addUnique(
                        conflicts,
                        `Kelas sudah ada ${entry.mata_pelajaran ?? 'mapel lain'} (${slotDescription(overlap)})`,
                    );
                }

                if (Number(entry.teacher_id) === Number(target.card.teacher_id ?? target.card.guru_id)) {
                    addUnique(
                        conflicts,
                        `Guru mengajar di ${entry.kelas ?? 'kelas lain'} (${entry.mata_pelajaran ?? 'mapel lain'}) pada ${slotDescription(overlap)}`,
                    );
                }

                const hasRoomConflict = roomName
                    && entry.room_name
                    && entry.room_name === roomName;

                if (hasRoomConflict) {
                    addUnique(
                        conflicts,
                        `Ruang ${roomName} dipakai di ${entry.kelas ?? 'kelas lain'} pada ${slotDescription(overlap)}`,
                    );
                }
            });
        });

        const resources = [
            { type: 'class', id: target.card.class_id ?? target.card.kelas_id, label: 'Kelas' },
            { type: 'teacher', id: target.card.teacher_id ?? target.card.guru_id, label: 'Guru' },
        ];

        if (target.card.required_room_group_id) {
            resources.push({
                type: 'room',
                id: target.card.required_room_group_id,
                label: 'Ruang',
            });
        }

        resources.forEach((resource) => {
            if (!resource.id) {
                return;
            }

            const resourceConstraints = constraints.filter((constraint) => (
                constraint.entity_type === resource.type
                && Number(constraint.entity_id) === Number(resource.id)
            ));

            span.forEach((spanPeriod) => {
                const slotConstraints = getResourceConstraints(
                    resourceConstraints,
                    resource.type,
                    resource.id,
                    spanPeriod.id,
                );

                if (slotConstraints.some((constraint) => constraint.constraint_type === 'forbidden')) {
                    addUnique(
                        conflicts,
                        `${resource.label} memiliki larangan pada ${slotDescription(spanPeriod)}`,
                    );
                }

                const availableSlots = resourceConstraints.filter(
                    (constraint) => constraint.constraint_type === 'available',
                );

                if (
                    availableSlots.length
                    && !availableSlots.some((constraint) => (
                        Number(constraint.timetable_period_id) === Number(spanPeriod.id)
                    ))
                ) {
                    addUnique(
                        conflicts,
                        `${resource.label} tidak tersedia pada ${slotDescription(spanPeriod)}`,
                    );
                }
            });
        });

        const endPeriod = span.at(-1) ?? period;
        const startNumber = periodNumber(period);
        const endNumber = periodNumber(endPeriod);
        const periodRange = duration > 1 ? `${startNumber}–${endNumber}` : `${startNumber}`;
        const timeRange = period.start_time && endPeriod.end_time
            ? ` · ${period.start_time}–${endPeriod.end_time}`
            : '';
        const status = conflicts.length ? ` — ${conflicts.join('; ')}` : ' — Tersedia';

        return {
            period,
            endPeriod,
            conflicts,
            isAvailable: conflicts.length === 0,
            label: `${dayLabels[period.day_of_week] ?? period.day_of_week}, jam ${periodRange}${timeRange}${status}`,
        };
    });
}
