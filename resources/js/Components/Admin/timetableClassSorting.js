const LEVEL_ORDER = { X: 0, XI: 1, XII: 2 };
const PROGRAM_ORDER = {
    AK: 0,
    AKL: 0,
    TF: 1,
    FI: 1,
    TO: 2,
    TKR: 2,
    TSM: 3,
};

function parseClassName(value) {
    const normalized = String(value ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toUpperCase()
        .replace(/\s+/g, ' ')
        .trim();
    const levelMatch = normalized.match(/^(XII|XI|X)(?:\s+|$)/);
    const level = levelMatch?.[1] ?? '';
    const remainder = level ? normalized.slice(level.length).trim() : normalized;
    const programMatch = remainder.match(/^([A-Z]+)(?:\s+|-|$)/);
    const program = programMatch?.[1] ?? '';
    const numberMatch = remainder.match(/(?:\s+|-)?(\d+)\s*$/);

    return {
        level,
        program,
        number: numberMatch ? Number(numberMatch[1]) : 0,
        normalized,
    };
}

export function compareTimetableClassNames(first, second) {
    const left = parseClassName(first);
    const right = parseClassName(second);
    const leftLevel = LEVEL_ORDER[left.level] ?? Number.MAX_SAFE_INTEGER;
    const rightLevel = LEVEL_ORDER[right.level] ?? Number.MAX_SAFE_INTEGER;
    const leftProgram = PROGRAM_ORDER[left.program] ?? Number.MAX_SAFE_INTEGER;
    const rightProgram = PROGRAM_ORDER[right.program] ?? Number.MAX_SAFE_INTEGER;

    if (leftLevel !== rightLevel) {
        return leftLevel - rightLevel;
    }
    if (leftProgram !== rightProgram) {
        return leftProgram - rightProgram;
    }
    if (left.number !== right.number) {
        return left.number - right.number;
    }

    return left.normalized.localeCompare(right.normalized, 'id', {
        numeric: true,
        sensitivity: 'base',
    });
}

export function sortTimetableClassNames(names) {
    return [...names].sort(compareTimetableClassNames);
}

export function sortTimetableClasses(classes, getName) {
    return [...classes].sort((left, right) => compareTimetableClassNames(
        getName(left),
        getName(right),
    ));
}
