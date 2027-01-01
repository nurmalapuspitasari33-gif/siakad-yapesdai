import { Head, router, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import AdminNavigationItems from '@/Components/AdminNavigationItems';
import DashboardLayout from '@/Layouts/DashboardLayout';

const statusCycle = [null, 'available', 'avoid', 'forbidden'];
const statusLabels = {
    available: 'Tersedia',
    avoid: 'Hindari',
    forbidden: 'Terlarang',
};
const statusClasses = {
    available: 'border-emerald-300 bg-emerald-100 text-emerald-800 hover:bg-emerald-200',
    avoid: 'border-amber-300 bg-amber-100 text-amber-900 hover:bg-amber-200',
    forbidden: 'border-red-300 bg-red-100 text-red-800 hover:bg-red-200',
};
const inputClass = 'mt-1 min-h-[42px] w-full rounded-lg border-slate-300 text-base shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-slate-100 sm:min-h-[38px] sm:text-sm';
const buttonClass = 'min-h-[42px] whitespace-nowrap rounded-lg px-4 py-2 text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-50 sm:min-h-[38px]';

function termPayload(term) {
    return {
        tahun_ajaran_id: term.id,
        semester: term.semester,
    };
}

export default function TimetableConstraintsIndex({
    days,
    entityTypes,
    entities,
    entityType,
    selectedEntityId,
    selectedTeacherName,
    periods,
    constraints,
    terms,
    sourceTerms,
    term,
    rules,
    isLocked,
    permissions,
}) {
    const [statuses, setStatuses] = useState(constraints);
    const [matrixSourceTermId, setMatrixSourceTermId] = useState(sourceTerms[0]?.id ?? '');
    const [rulesSourceTermId, setRulesSourceTermId] = useState(sourceTerms[0]?.id ?? '');
    const matrixForm = useForm({});
    const rulesCopyForm = useForm({});
    const rulesForm = useForm({
        ...rules,
        ...(term ? termPayload(term) : {}),
        entity_type: entityType,
        entity_id: selectedEntityId,
    });

    useEffect(() => {
        setStatuses(constraints);
    }, [constraints, entityType, selectedEntityId, term?.id]);

    useEffect(() => {
        setMatrixSourceTermId(sourceTerms[0]?.id ?? '');
        setRulesSourceTermId(sourceTerms[0]?.id ?? '');
    }, [sourceTerms]);

    useEffect(() => {
        rulesForm.setData({
            ...rules,
            ...(term ? termPayload(term) : {}),
            entity_type: entityType,
            entity_id: selectedEntityId,
        });
    }, [rules, term?.id, entityType, selectedEntityId]);

    const periodNumbers = useMemo(
        () => [...new Set(periods.map((period) => period.period_number))].sort((a, b) => a - b),
        [periods],
    );
    const periodByDayAndNumber = useMemo(
        () => new Map(periods.map((period) => [`${period.day_of_week}|${period.period_number}`, period])),
        [periods],
    );
    const canEditMatrix = permissions.manageAvailability && term && !isLocked && selectedEntityId !== null;
    const canEditRules = permissions.manageRules && term && !isLocked;

    function visitFilters(filters) {
        router.get(route('admin.timetable.constraints.index'), filters, {
            preserveScroll: true,
            replace: true,
        });
    }

    function changeCell(periodId) {
        const currentStatus = statuses[periodId] ?? null;
        const currentIndex = statusCycle.indexOf(currentStatus);
        const nextStatus = statusCycle[(currentIndex + 1) % statusCycle.length];

        setStatuses((current) => {
            const updated = { ...current };

            if (nextStatus === null) {
                delete updated[periodId];
            } else {
                updated[periodId] = nextStatus;
            }

            return updated;
        });
    }

    function saveMatrix() {
        if (!term || selectedEntityId === null) {
            return;
        }

        matrixForm.transform(() => ({
            ...termPayload(term),
            entity_type: entityType,
            entity_id: selectedEntityId,
            constraints: periods.map((period) => ({
                timetable_period_id: period.id,
                constraint_type: statuses[period.id] ?? null,
            })),
        }));
        matrixForm.put(route('admin.timetable.constraints.update'), {
            preserveScroll: true,
            onSuccess: () => matrixForm.clearErrors(),
        });
    }

    function resetMatrix() {
        if (!term || selectedEntityId === null || !window.confirm('Reset seluruh status matriks untuk entitas ini?')) {
            return;
        }

        matrixForm.transform(() => ({
            ...termPayload(term),
            entity_type: entityType,
            entity_id: selectedEntityId,
        }));
        matrixForm.delete(route('admin.timetable.constraints.destroy'), {
            preserveScroll: true,
        });
    }

    function copyMatrix() {
        if (!term || !matrixSourceTermId) {
            return;
        }

        matrixForm.transform(() => ({
            ...termPayload(term),
            entity_type: entityType,
            entity_id: selectedEntityId,
            source_tahun_ajaran_id: matrixSourceTermId,
        }));
        matrixForm.post(route('admin.timetable.constraints.copy'), {
            preserveScroll: true,
        });
    }

    function saveRules(event) {
        event.preventDefault();
        rulesForm.put(route('admin.timetable.constraints.rules.update'), {
            preserveScroll: true,
        });
    }

    function resetRules() {
        if (!term || !window.confirm('Kembalikan batas dan bobot ke nilai awal?')) {
            return;
        }

        rulesForm.delete(route('admin.timetable.constraints.rules.destroy'), {
            preserveScroll: true,
        });
    }

    function copyRules() {
        if (!term || !rulesSourceTermId) {
            return;
        }

        rulesCopyForm.transform(() => ({
            ...termPayload(term),
            entity_type: entityType,
            entity_id: selectedEntityId,
            source_tahun_ajaran_id: rulesSourceTermId,
        }));
        rulesCopyForm.post(route('admin.timetable.constraints.rules.copy'), {
            preserveScroll: true,
        });
    }

    function updateNumber(field, value) {
        rulesForm.setData(field, value === '' ? null : Number(value));
    }

    function updateTeacherOverride(field, value) {
        rulesForm.setData('teacher_override', {
            ...rulesForm.data.teacher_override,
            [field]: value === '' ? null : Number(value),
        });
    }

    return (
        <DashboardLayout
            title="Matriks & Aturan Jadwal"
            subtitle="Atur ketersediaan waktu, batas mengajar, dan bobot aturan per semester."
            navigation={AdminNavigationItems('timetable-constraints')}
        >
            <Head title="Matriks & Aturan Jadwal" />

            <div className="space-y-6">
                <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div className="grid gap-4 md:grid-cols-3">
                        <label className="text-sm font-medium text-slate-700">
                            Tahun ajaran & semester
                            <select
                                className={inputClass}
                                value={term?.id ?? ''}
                                onChange={(event) => {
                                    const nextTerm = terms.find((option) => String(option.id) === event.target.value);
                                    if (nextTerm) {
                                        visitFilters({
                                            ...termPayload(nextTerm),
                                            entity_type: entityType,
                                        });
                                    }
                                }}
                            >
                                {terms.map((option) => (
                                    <option key={option.id} value={option.id}>
                                        {option.nama_tahun} · {option.semester}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="text-sm font-medium text-slate-700">
                            Matriks untuk
                            <select
                                className={inputClass}
                                value={entityType}
                                onChange={(event) => visitFilters({
                                    ...termPayload(term),
                                    entity_type: event.target.value,
                                })}
                                disabled={!term}
                            >
                                {Object.entries(entityTypes).map(([value, label]) => (
                                    <option key={value} value={value}>{label}</option>
                                ))}
                            </select>
                        </label>
                        <label className="text-sm font-medium text-slate-700">
                            Pilih {entityTypes[entityType]?.toLowerCase()}
                            <select
                                className={inputClass}
                                value={selectedEntityId ?? ''}
                                onChange={(event) => visitFilters({
                                    ...termPayload(term),
                                    entity_type: entityType,
                                    entity_id: event.target.value,
                                })}
                                disabled={!term || entities.length === 0}
                            >
                                {entities.map((entity) => (
                                    <option key={entity.id} value={entity.id}>
                                        {entity.label}{entity.detail ? ` · ${entity.detail}` : ''}
                                        {entity.is_active === false ? ' · nonaktif' : ''}
                                    </option>
                                ))}
                            </select>
                        </label>
                    </div>
                </section>

                {isLocked ? (
                    <div className="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        Semester telah terbit atau terkunci. Matriks dan aturan hanya dapat dilihat.
                    </div>
                ) : null}

                <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 className="text-lg font-semibold text-slate-900">Matriks time-off</h2>
                            <p className="mt-1 text-sm text-slate-600">
                                Klik sel untuk beralih antara tanpa aturan, tersedia, hindari, dan terlarang.
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2 text-xs font-medium">
                            <span className="rounded-full bg-slate-100 px-3 py-1 text-slate-700">Tanpa aturan</span>
                            <span className="rounded-full bg-emerald-100 px-3 py-1 text-emerald-800">Tersedia</span>
                            <span className="rounded-full bg-amber-100 px-3 py-1 text-amber-900">Hindari</span>
                            <span className="rounded-full bg-red-100 px-3 py-1 text-red-800">Terlarang</span>
                        </div>
                    </div>

                    {Object.values(matrixForm.errors).length > 0 ? (
                        <p className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">
                            {Object.values(matrixForm.errors)[0]}
                        </p>
                    ) : null}

                    <div className="overflow-x-auto rounded-lg border border-slate-200">
                        <table className="min-w-full divide-y divide-slate-200 text-center">
                            <thead className="bg-slate-50">
                                <tr>
                                    <th className="sticky left-0 bg-slate-50 px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        Hari
                                    </th>
                                    {periodNumbers.map((periodNumber) => (
                                        <th key={periodNumber} className="min-w-28 px-3 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                            JP {periodNumber}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {Object.entries(days)
                                    .filter(([day]) => day !== 'minggu' || periods.some((period) => period.day_of_week === day))
                                    .map(([day, dayLabel]) => (
                                        <tr key={day}>
                                            <th className="sticky left-0 whitespace-nowrap bg-white px-4 py-3 text-left text-sm font-semibold text-slate-800">
                                                {dayLabel}
                                            </th>
                                            {periodNumbers.map((periodNumber) => {
                                                const period = periodByDayAndNumber.get(`${day}|${periodNumber}`);

                                                if (!period) {
                                                    return <td key={periodNumber} className="px-3 py-2 text-slate-300">—</td>;
                                                }

                                                const status = statuses[period.id] ?? null;

                                                return (
                                                    <td key={periodNumber} className="px-2 py-2">
                                                        <button
                                                            type="button"
                                                            className={`${buttonClass} w-full border ${status ? statusClasses[status] : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100'}`}
                                                            onClick={() => changeCell(period.id)}
                                                            disabled={!canEditMatrix}
                                                            aria-label={`${dayLabel}, JP ${period.period_number}: ${statusLabels[status] ?? 'tanpa aturan'}`}
                                                            title={`${period.start_time}–${period.end_time}`}
                                                        >
                                                            <span className="block text-xs">{statusLabels[status] ?? '—'}</span>
                                                            <span className="mt-1 block text-[11px] font-normal opacity-75">
                                                                {period.start_time}–{period.end_time}
                                                            </span>
                                                        </button>
                                                    </td>
                                                );
                                            })}
                                        </tr>
                                    ))}
                                {!periodNumbers.length ? (
                                    <tr>
                                        <td colSpan={1} className="px-4 py-8 text-sm text-slate-500">
                                            Belum ada slot pelajaran aktif untuk semester ini.
                                        </td>
                                    </tr>
                                ) : null}
                                {term && entities.length === 0 ? (
                                    <tr>
                                        <td colSpan={Math.max(periodNumbers.length + 1, 1)} className="px-4 py-8 text-sm text-slate-500">
                                            Belum ada {entityTypes[entityType]?.toLowerCase()} yang dapat diatur.
                                        </td>
                                    </tr>
                                ) : null}
                            </tbody>
                        </table>
                    </div>

                    <div className="flex flex-wrap items-end justify-between gap-4">
                        <div className="flex flex-wrap items-end gap-2">
                            <label className="text-sm font-medium text-slate-700">
                                Salin matriks dari semester
                                <select
                                    className={inputClass}
                                    value={matrixSourceTermId}
                                    onChange={(event) => setMatrixSourceTermId(event.target.value)}
                                    disabled={!sourceTerms.length || !canEditMatrix}
                                >
                                    {!sourceTerms.length ? <option value="">Tidak ada semester pasangan</option> : null}
                                    {sourceTerms.map((sourceTerm) => (
                                        <option key={sourceTerm.id} value={sourceTerm.id}>
                                            {sourceTerm.nama_tahun} · {sourceTerm.semester}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <button
                                type="button"
                                className={`${buttonClass} border border-slate-300 bg-white text-slate-700 hover:bg-slate-50`}
                                onClick={copyMatrix}
                                disabled={!sourceTerms.length || !canEditMatrix || matrixForm.processing}
                            >
                                Salin matriks
                            </button>
                        </div>
                        <div className="flex gap-2">
                            <button
                                type="button"
                                className={`${buttonClass} border border-slate-300 bg-white text-slate-700 hover:bg-slate-50`}
                                onClick={resetMatrix}
                                disabled={!canEditMatrix || matrixForm.processing}
                            >
                                Reset matriks
                            </button>
                            <button
                                type="button"
                                className={`${buttonClass} bg-indigo-600 text-white hover:bg-indigo-700`}
                                onClick={saveMatrix}
                                disabled={!canEditMatrix || matrixForm.processing}
                            >
                                {matrixForm.processing ? 'Menyimpan…' : 'Simpan matriks'}
                            </button>
                        </div>
                    </div>
                    {matrixForm.errors.source_tahun_ajaran_id ? (
                        <p className="text-sm text-red-700">{matrixForm.errors.source_tahun_ajaran_id}</p>
                    ) : null}
                </section>

                <section className="space-y-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div>
                        <h2 className="text-lg font-semibold text-slate-900">Batas & bobot aturan</h2>
                        <p className="mt-1 text-sm text-slate-600">
                            Batas kosong berarti tidak dibatasi. Bobot penalti memakai skala 0–100 dan disimpan untuk pemakaian solver berikutnya.
                        </p>
                    </div>

                    <form onSubmit={saveRules} className="space-y-5">
                        <div className="grid gap-4 md:grid-cols-3">
                            <label className="text-sm font-medium text-slate-700">
                                Maksimal JP guru per hari
                                <input
                                    className={inputClass}
                                    type="number"
                                    min="1"
                                    max="24"
                                    value={rulesForm.data.max_teacher_jp_per_day ?? ''}
                                    onChange={(event) => updateNumber('max_teacher_jp_per_day', event.target.value)}
                                    disabled={!canEditRules}
                                />
                                {rulesForm.errors.max_teacher_jp_per_day ? <span className="mt-1 block text-xs text-red-700">{rulesForm.errors.max_teacher_jp_per_day}</span> : null}
                            </label>
                            <label className="text-sm font-medium text-slate-700">
                                Maksimal gap guru per hari
                                <input
                                    className={inputClass}
                                    type="number"
                                    min="0"
                                    max="12"
                                    value={rulesForm.data.max_teacher_gaps_per_day ?? ''}
                                    onChange={(event) => updateNumber('max_teacher_gaps_per_day', event.target.value)}
                                    disabled={!canEditRules}
                                />
                                {rulesForm.errors.max_teacher_gaps_per_day ? <span className="mt-1 block text-xs text-red-700">{rulesForm.errors.max_teacher_gaps_per_day}</span> : null}
                            </label>
                            <label className="text-sm font-medium text-slate-700">
                                Maksimal hari mengajar guru
                                <input
                                    className={inputClass}
                                    type="number"
                                    min="1"
                                    max="7"
                                    value={rulesForm.data.max_teacher_teaching_days ?? ''}
                                    onChange={(event) => updateNumber('max_teacher_teaching_days', event.target.value)}
                                    disabled={!canEditRules}
                                />
                                {rulesForm.errors.max_teacher_teaching_days ? <span className="mt-1 block text-xs text-red-700">{rulesForm.errors.max_teacher_teaching_days}</span> : null}
                            </label>
                            <label className="text-sm font-medium text-slate-700">
                                Penalti memotong istirahat
                                <input
                                    className={inputClass}
                                    type="number"
                                    min="0"
                                    max="100"
                                    value={rulesForm.data.break_cutting_weight}
                                    onChange={(event) => updateNumber('break_cutting_weight', event.target.value)}
                                    disabled={!canEditRules}
                                />
                                {rulesForm.errors.break_cutting_weight ? <span className="mt-1 block text-xs text-red-700">{rulesForm.errors.break_cutting_weight}</span> : null}
                            </label>
                            <label className="text-sm font-medium text-slate-700">
                                Penalti memotong blok produktif
                                <input
                                    className={inputClass}
                                    type="number"
                                    min="0"
                                    max="100"
                                    value={rulesForm.data.productive_block_weight}
                                    onChange={(event) => updateNumber('productive_block_weight', event.target.value)}
                                    disabled={!canEditRules}
                                />
                                {rulesForm.errors.productive_block_weight ? <span className="mt-1 block text-xs text-red-700">{rulesForm.errors.productive_block_weight}</span> : null}
                            </label>
                        </div>

                        {entityType === 'teacher' && rulesForm.data.teacher_override ? (
                            <div className="space-y-3 rounded-xl border border-indigo-100 bg-indigo-50/60 p-4">
                                <div>
                                    <h3 className="font-semibold text-slate-900">
                                        Override batas · {selectedTeacherName}
                                    </h3>
                                    <p className="mt-1 text-xs text-slate-600">
                                        Kosongkan untuk mengikuti batas global. Override hanya berlaku pada kartu guru di semester ini.
                                    </p>
                                </div>
                                <div className="grid gap-4 md:grid-cols-2">
                                    <label className="text-sm font-medium text-slate-700">
                                        Maksimal JP per hari untuk guru ini
                                        <input
                                            className={inputClass}
                                            type="number"
                                            min="1"
                                            max="24"
                                            value={rulesForm.data.teacher_override.max_teacher_jp_per_day ?? ''}
                                            onChange={(event) => updateTeacherOverride('max_teacher_jp_per_day', event.target.value)}
                                            disabled={!canEditRules}
                                        />
                                        {rulesForm.errors['teacher_override.max_teacher_jp_per_day'] ? (
                                            <span className="mt-1 block text-xs text-red-700">
                                                {rulesForm.errors['teacher_override.max_teacher_jp_per_day']}
                                            </span>
                                        ) : null}
                                    </label>
                                    <label className="text-sm font-medium text-slate-700">
                                        Maksimal hari mengajar untuk guru ini
                                        <input
                                            className={inputClass}
                                            type="number"
                                            min="1"
                                            max="7"
                                            value={rulesForm.data.teacher_override.max_teacher_teaching_days ?? ''}
                                            onChange={(event) => updateTeacherOverride('max_teacher_teaching_days', event.target.value)}
                                            disabled={!canEditRules}
                                        />
                                        {rulesForm.errors['teacher_override.max_teacher_teaching_days'] ? (
                                            <span className="mt-1 block text-xs text-red-700">
                                                {rulesForm.errors['teacher_override.max_teacher_teaching_days']}
                                            </span>
                                        ) : null}
                                    </label>
                                </div>
                            </div>
                        ) : entityType === 'teacher' ? (
                            <p className="text-sm text-slate-500">
                                Override per guru tersedia setelah kartu guru disinkronkan pada Master Penjadwalan.
                            </p>
                        ) : null}

                        {rulesForm.errors.term ? (
                            <p className="text-sm text-red-700">{rulesForm.errors.term}</p>
                        ) : null}

                        {permissions.manageRules ? (
                            <div className="flex flex-wrap items-end justify-between gap-4">
                                <div className="flex flex-wrap items-end gap-2">
                                    <label className="text-sm font-medium text-slate-700">
                                        Salin aturan dari semester
                                        <select
                                            className={inputClass}
                                            value={rulesSourceTermId}
                                            onChange={(event) => setRulesSourceTermId(event.target.value)}
                                            disabled={!sourceTerms.length || !canEditRules}
                                        >
                                            {!sourceTerms.length ? <option value="">Tidak ada semester pasangan</option> : null}
                                            {sourceTerms.map((sourceTerm) => (
                                                <option key={sourceTerm.id} value={sourceTerm.id}>
                                                    {sourceTerm.nama_tahun} · {sourceTerm.semester}
                                                </option>
                                            ))}
                                        </select>
                                    </label>
                                    <button
                                        type="button"
                                        className={`${buttonClass} border border-slate-300 bg-white text-slate-700 hover:bg-slate-50`}
                                        onClick={copyRules}
                                        disabled={!sourceTerms.length || !canEditRules || rulesCopyForm.processing}
                                    >
                                        Salin aturan
                                    </button>
                                </div>
                                <div className="flex gap-2">
                                    <button
                                        type="button"
                                        className={`${buttonClass} border border-slate-300 bg-white text-slate-700 hover:bg-slate-50`}
                                        onClick={resetRules}
                                        disabled={!canEditRules || rulesForm.processing}
                                    >
                                        Reset aturan
                                    </button>
                                    <button
                                        type="submit"
                                        className={`${buttonClass} bg-indigo-600 text-white hover:bg-indigo-700`}
                                        disabled={!canEditRules || rulesForm.processing}
                                    >
                                        {rulesForm.processing ? 'Menyimpan…' : 'Simpan aturan'}
                                    </button>
                                </div>
                            </div>
                        ) : (
                            <p className="text-sm text-slate-500">
                                Pengaturan batas dan bobot hanya dapat diubah admin atau waka kurikulum.
                            </p>
                        )}
                        {rulesCopyForm.errors.source_tahun_ajaran_id ? (
                            <p className="text-sm text-red-700">{rulesCopyForm.errors.source_tahun_ajaran_id}</p>
                        ) : null}
                    </form>
                </section>
            </div>
        </DashboardLayout>
    );
}
