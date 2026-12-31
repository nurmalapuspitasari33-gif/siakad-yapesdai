import assert from 'node:assert/strict';
import test from 'node:test';
import {
    compareTimetableClassNames,
    sortTimetableClassNames,
} from '../../resources/js/Components/Admin/timetableClassSorting.js';

test('orders classes by level, program, and natural number', () => {
    const names = [
        'XI TSM',
        'XII TSM 2',
        'X TO 4',
        'XI TKR 2',
        'XII AK',
        'X TO 1',
        'XI AK',
        'X TF',
        'X AKL',
        'XII TKR 1',
        'XI FI',
        'XII TSM 1',
        'XI TKR 1',
        'X TO 3',
        'X TO 2',
        'XII FI',
        'XII TKR 2',
    ];

    assert.deepEqual(sortTimetableClassNames(names), [
        'X AKL',
        'X TF',
        'X TO 1',
        'X TO 2',
        'X TO 3',
        'X TO 4',
        'XI AK',
        'XI FI',
        'XI TKR 1',
        'XI TKR 2',
        'XI TSM',
        'XII AK',
        'XII FI',
        'XII TKR 1',
        'XII TKR 2',
        'XII TSM 1',
        'XII TSM 2',
    ]);
});

test('keeps aliases and unknown future classes deterministic', () => {
    assert.ok(compareTimetableClassNames('X AKL', 'X TF') < 0);
    assert.ok(compareTimetableClassNames('X AK', 'X TF') < 0);
    assert.ok(compareTimetableClassNames('X TKR 10', 'X TKR 2') > 0);
    assert.ok(compareTimetableClassNames('X NEW 2', 'X NEW 10') < 0);
});
