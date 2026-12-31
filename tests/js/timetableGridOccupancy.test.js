import assert from 'node:assert/strict';
import test from 'node:test';
import {
    buildTimetableGridOccupancy,
    getTimetableGridPlacementAvailability,
    getTimetableGridSwapTarget,
} from '../../resources/js/Components/Admin/timetableGridOccupancy.js';

function createPeriod(id, slotOrder, overrides = {}) {
    return {
        id,
        day_of_week: 'senin',
        slot_order: slotOrder,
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

test('precomputes lesson spans across prayer breaks and excludes the moving block', () => {
    const review = createReview([
        createPeriod(1, 1),
        createPeriod(2, 2, {
            slot_type: 'break',
            period_type: 'prayer',
            is_active: false,
        }),
        createPeriod(3, 3),
    ], [{
        id: 8,
        timetable_period_id: 1,
        duration_jp: 2,
        class_id: 10,
        teacher_id: 20,
        room_name: 'Lab 1',
    }]);
    const index = buildTimetableGridOccupancy(review);
    const availability = getTimetableGridPlacementAvailability(
        index,
        { class_id: 10, teacher_id: 20 },
        1,
        2,
        'Lab 1',
        8,
    );

    assert.deepEqual(availability.periodIds, [1, 3]);
    assert.equal(availability.isAvailable, true);
});

test('finds a block spanning a break as a swap target in its continuation slot', () => {
    const index = buildTimetableGridOccupancy(createReview([
        createPeriod(1, 1),
        createPeriod(2, 2, {
            slot_type: 'break',
            period_type: 'prayer',
            is_active: false,
        }),
        createPeriod(3, 3),
    ], [{
        id: 9,
        timetable_period_id: 1,
        duration_jp: 2,
        class_id: 10,
        teacher_id: 20,
    }]));

    assert.equal(getTimetableGridSwapTarget(index, 10, 3, 8).id, 9);
});

test('looks up class, teacher, room, and blocked-slot conflicts by indexed slot', () => {
    const index = buildTimetableGridOccupancy(createReview([
        createPeriod(1, 1),
        createPeriod(2, 2),
    ], [{
        id: 9,
        timetable_period_id: 2,
        duration_jp: 1,
        class_id: 10,
        teacher_id: 21,
        room_name: 'lab 1',
    }], [{
        entity_type: 'teacher',
        entity_id: 20,
        timetable_period_id: 2,
        constraint_type: 'forbidden',
    }]));
    const availability = getTimetableGridPlacementAvailability(
        index,
        { class_id: 10, teacher_id: 20, required_room_group_id: 4 },
        2,
        1,
        'Lab 1',
    );

    assert.equal(availability.isAvailable, false);
    assert.equal(availability.conflicts.length, 3);
});

test('finds an occupied class slot as a potential swap target', () => {
    const block = { id: 9, class_id: 10, timetable_period_id: 2 };
    const index = buildTimetableGridOccupancy(createReview([
        createPeriod(2, 2),
    ], [block]));

    assert.equal(getTimetableGridSwapTarget(index, 10, 2, 8).id, 9);
    assert.equal(getTimetableGridSwapTarget(index, 10, 2, 9), null);
});
