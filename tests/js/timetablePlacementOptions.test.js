import assert from 'node:assert/strict';
import test from 'node:test';
import { getTimetablePlacementOptions } from '../../resources/js/Components/Admin/timetablePlacementOptions.js';

function createPeriod(id, slotOrder, overrides = {}) {
    const formatTime = (minutes) => (
        `${String(Math.floor(minutes / 60)).padStart(2, '0')}:${String(minutes % 60).padStart(2, '0')}`
    );
    const startMinutes = (7 * 60) + ((slotOrder - 1) * 40);

    return {
        id,
        day_of_week: 'senin',
        period_number: slotOrder,
        slot_order: slotOrder,
        start_time: formatTime(startMinutes),
        end_time: formatTime(startMinutes + 40),
        slot_type: 'lesson',
        period_type: 'lesson',
        is_active: true,
        ...overrides,
    };
}

function createReview(periods, entries = [], constraints = []) {
    return {
        period_options: periods,
        run: { entries },
        constraints,
    };
}

function createTarget(overrides = {}) {
    return {
        card: {
            class_id: 10,
            teacher_id: 20,
            required_room_group_id: null,
            ...overrides,
        },
        duration_jp: 1,
        entry: null,
    };
}

test('marks a multi-period choice unavailable when any period in its span is a break', () => {
    const periods = [
        createPeriod(1, 1),
        createPeriod(2, 2, {
            slot_type: 'break',
            period_type: 'break',
            is_active: false,
        }),
        createPeriod(3, 1, { day_of_week: 'selasa' }),
        createPeriod(4, 2, { day_of_week: 'selasa' }),
    ];
    const options = getTimetablePlacementOptions(
        createReview(periods),
        { ...createTarget(), duration_jp: 2 },
    );

    assert.equal(options.find(({ period }) => period.id === 1).isAvailable, false);
    assert.match(options.find(({ period }) => period.id === 1).label, /Menabrak istirahat/);
    assert.equal(options.find(({ period }) => period.id === 3).isAvailable, true);
    assert.match(options.find(({ period }) => period.id === 3).label, /jam 1–2/);
    assert.match(options.find(({ period }) => period.id === 3).label, /07:00–08:20/);
    assert.match(options.find(({ period }) => period.id === 3).label, /Tersedia/);
});

test('checks occupied entries across their full duration and reports class and teacher conflicts', () => {
    const periods = [1, 2, 3, 4, 5].map((slotOrder) => createPeriod(slotOrder, slotOrder));
    const review = createReview(periods, [{
        id: 8,
        hari: 'senin',
        timetable_period_id: 2,
        duration_jp: 2,
        class_id: 10,
        teacher_id: 20,
        room_group_id: 3,
        room_name: 'Lab 1',
        kelas: 'X RPL',
        mata_pelajaran: 'Matematika',
    }]);
    const options = getTimetablePlacementOptions(review, {
        ...createTarget({ required_room_group_id: 3 }),
        duration_jp: 2,
    }, 'Lab 1');
    const startOne = options.find(({ period }) => period.id === 1);
    const startFour = options.find(({ period }) => period.id === 4);

    assert.equal(startOne.isAvailable, false);
    assert.ok(startOne.conflicts.some((conflict) => conflict.includes('Kelas sudah ada Matematika')));
    assert.ok(startOne.conflicts.some((conflict) => conflict.includes('Guru mengajar di X RPL')));
    assert.ok(startOne.conflicts.some((conflict) => conflict.includes('Ruang Lab 1 dipakai')));
    assert.equal(startFour.isAvailable, true);

    const movingBlockOptions = getTimetablePlacementOptions(review, {
        ...createTarget({ required_room_group_id: 3 }),
        duration_jp: 2,
        entry: { id: 8 },
    }, 'Lab 1');
    assert.equal(movingBlockOptions.find(({ period }) => period.id === 2).isAvailable, true);
});

test('enforces availability and forbidden constraints over every JP in a block', () => {
    const periods = [1, 2, 3].map((slotOrder) => createPeriod(slotOrder, slotOrder));
    const review = createReview(periods, [], [
        {
            entity_type: 'teacher',
            entity_id: 20,
            timetable_period_id: 2,
            constraint_type: 'forbidden',
        },
        {
            entity_type: 'class',
            entity_id: 10,
            timetable_period_id: 1,
            constraint_type: 'available',
        },
    ]);
    const options = getTimetablePlacementOptions(
        review,
        { ...createTarget(), duration_jp: 2 },
    );

    assert.equal(options.find(({ period }) => period.id === 1).isAvailable, false);
    assert.ok(options.find(({ period }) => period.id === 1).conflicts.some((conflict) => conflict.includes('Guru memiliki larangan')));
    assert.equal(options.find(({ period }) => period.id === 2).isAvailable, false);
    assert.equal(options.find(({ period }) => period.id === 3).isAvailable, false);
});

test('does not count another member of the same synchronized joint group as a conflict', () => {
    const period = createPeriod(1, 1);
    const review = createReview([period], [{
        id: 8,
        hari: 'senin',
        timetable_period_id: period.id,
        duration_jp: 1,
        class_id: 11,
        teacher_id: 20,
        joint_group_key: 'combined-class',
        joint_group_type: 'joint_class',
        kelas: 'X RPL 2',
        mata_pelajaran: 'Matematika',
    }]);
    const options = getTimetablePlacementOptions(review, {
        ...createTarget(),
        card: {
            ...createTarget().card,
            joint_group_key: 'combined-class',
            joint_group_type: 'joint_class',
        },
    });

    assert.equal(options[0].isAvailable, true);
});
