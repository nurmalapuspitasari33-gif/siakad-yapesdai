import { useCallback, useEffect, useState } from 'react';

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
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');
    const [placedClassFilter, setPlacedClassFilter] = useState('');
    const [placedTeacherFilter, setPlacedTeacherFilter] = useState('');
    const [placedDayFilter, setPlacedDayFilter] = useState('');
    const [placedSort, setPlacedSort] = useState('class-day-period');
    const [placedSearch, setPlacedSearch] = useState('');
    const [noticeTone, setNoticeTone] = useState('success');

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

    const openPlacement = (card, segmentNumber, entry = null, durationJp = null) => {
        if (!review) {
            setError('Detail draft belum tersedia. Muat ulang review draft.');
            return;
        }

        const safeCard = card ?? {
            timetable_lesson_id: placementTarget?.card?.timetable_lesson_id,
            kelas: 'Kartu',
            mata_pelajaran: '',
            guru: '',
            room_names: [],
        };
        setPlacementTarget({
            card: safeCard,
            segmentNumber,
            entry,
            duration_jp: entry?.duration_jp ?? durationJp ?? 1,
        });
        setPlacementData({
            timetable_period_id: String(entry?.timetable_period_id ?? review.period_options?.[0]?.id ?? ''),
            room_name_snapshot: entry?.room_name ?? safeCard.room_names?.[0] ?? '',
        });
        setError('');
    };

    const submitPlacement = async (event) => {
        event.preventDefault();

        if (!review || !placementTarget) {
            return;
        }

        const runId = review.run.id;
        setBusyAction('move-block');
        setError('');
        setNotice('');

        try {
            const payload = await requestJson(
                route('admin.timetable.runs.blocks.move', runId),
                'PATCH',
                {
                    timetable_lesson_id: cardIdentity(placementTarget.card),
                    segment_number: placementTarget.segmentNumber,
                    timetable_period_id: Number(placementData.timetable_period_id),
                    room_name_snapshot: placementData.room_name_snapshot || null,
                },
            );
            setNotice(payload.message ?? 'Penempatan draft berhasil diperbarui.');
            setPlacementTarget(null);
            await loadRuns();
            await openReview(runId);
        } catch (requestError) {
            setError(requestError.message);
        } finally {
            setBusyAction('');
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
    const cardsById = new Map((review?.cards ?? []).map((card) => [cardIdentity(card), card]));
    const dayOrder = { senin: 1, selasa: 2, rabu: 3, kamis: 4, jumat: 5, sabtu: 6 };
    const classNamesInDisplayOrder = classLoadSummary?.classes?.length
        ? classLoadSummary.classes.map((classLoad) => classLoad.class_name)
        : [...cardsById.values()].map((card) => card.kelas);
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
                    || className(left).localeCompare(className(right), 'id');
            }
            if (placedSort === 'teacher-day-period') {
                return teacherName(left).localeCompare(teacherName(right), 'id')
                    || dayNumber(left) - dayNumber(right)
                    || periodNumber(left) - periodNumber(right)
                    || className(left).localeCompare(className(right), 'id');
            }

            return (classOrder.get(className(left)) ?? 999) - (classOrder.get(className(right)) ?? 999)
                || dayNumber(left) - dayNumber(right)
                || periodNumber(left) - periodNumber(right);
        });
    const placedClasses = [...new Set((reviewedRun?.entries ?? []).map((entry) => entry.kelas).filter(Boolean))]
        .sort((left, right) => (
            (classOrder.get(left) ?? Number.MAX_SAFE_INTEGER)
            - (classOrder.get(right) ?? Number.MAX_SAFE_INTEGER)
            || left.localeCompare(right, 'id')
        ));
    const placedTeachers = [...new Set((reviewedRun?.entries ?? []).map((entry) => entry.guru).filter(Boolean))]
        .sort((left, right) => left.localeCompare(right, 'id'));
    const periodLabel = (period) => (
        `${dayLabels[period.day_of_week] ?? period.day_of_week}, jam ${period.period_number} · ${period.start_time}–${period.end_time}`
    );
    const placementSlotOptions = (review?.period_options ?? []).map((period) => {
        if (!placementTarget) {
            return { period, conflicts: [] };
        }

        const conflicts = [];
        const conflictDetails = [];
        const targetCard = cardsById.get(cardIdentity(placementTarget.card))
            ?? placementTarget.card;
        const durationJp = Number(placementTarget.duration_jp ?? 1);
        const periodsForDay = (review.period_options ?? [])
            .filter((option) => option.day_of_week === period.day_of_week)
            .sort((left, right) => Number(left.slot_order) - Number(right.slot_order));
        const startIndex = periodsForDay.findIndex((option) => Number(option.id) === Number(period.id));
        const spanPeriods = periodsForDay.slice(startIndex, startIndex + durationJp);
        const isContiguous = startIndex >= 0
            && spanPeriods.length === durationJp
            && spanPeriods.every((option, index) => (
                index === 0
                || Number(option.slot_order) === Number(spanPeriods[index - 1].slot_order) + 1
            ));
        const spanPeriodIds = new Set(spanPeriods.map((option) => Number(option.id)));
        const occupiedEntries = (reviewedRun?.entries ?? []).filter(
            (entry) => spanPeriodIds.has(Number(entry.timetable_period_id)),
        );

        if (!isContiguous) {
            conflicts.push('Rentang');
            conflictDetails.push('Rentang slot berurutan tidak cukup');
        }

        const teacherConflicts = occupiedEntries.filter(
            (entry) => Number(entry.teacher_id) === Number(targetCard.teacher_id),
        );
        if (teacherConflicts.length) {
            conflicts.push('Guru');
            conflictDetails.push(...teacherConflicts.map((entry) => (
                `Guru ${entry.guru || targetCard.guru || '—'}${entry.mata_pelajaran ? ` menabrak ${entry.mata_pelajaran}` : ''}`
            )));
        }
        const classConflicts = occupiedEntries.filter(
            (entry) => Number(entry.class_id) === Number(targetCard.class_id),
        );
        if (classConflicts.length) {
            conflicts.push('Kelas');
            conflictDetails.push(...classConflicts.map((entry) => (
                `Kelas ${entry.kelas || targetCard.kelas || '—'}${entry.mata_pelajaran ? ` terisi ${entry.mata_pelajaran}${entry.guru ? ` oleh ${entry.guru}` : ''}` : ''}`
            )));
        }
        if (
            placementData.room_name_snapshot
            && occupiedEntries.some((entry) => entry.room_name === placementData.room_name_snapshot)
        ) {
            conflicts.push('Ruang');
        }

        return { period, conflicts: [...new Set(conflicts)], conflictDetails: [...new Set(conflictDetails)] };
    });

    return (
        <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div className="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                <div>
                    <h2 className="font-bold text-slate-900">Draft Runs · aSc Timetables</h2>
                    <p className="mt-1 text-sm text-slate-500">
                        Kandidat jadwal terisolasi per tahun ajaran dan semester; jadwal Terbit tidak diubah.
                    </p>
                </div>
                <button
                    type="button"
                    onClick={generateDraft}
                    disabled={!canMutate || isLoadingRuns || busyAction !== ''}
                    className="inline-flex min-h-10 items-center justify-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {busyAction === 'generate' ? 'Membuat draft...' : 'Generate Draft Baru'}
                </button>
            </div>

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
                                    <dl className="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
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
                                    </dl>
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
                                                            <div key={block.block_number} className="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-rose-50 px-3 py-2">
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
                                                {placementSlotOptions.map(({ period, conflicts, conflictDetails }) => (
                                                    <option key={period.id} value={period.id}>
                                                        {periodLabel(period)}{conflicts.length ? ` — Bentrok ${conflicts.join(' / ')}` : ' — Tersedia'}
                                                    </option>
                                                ))}
                                            </select>
                                            {placementSlotOptions
                                                .filter(({ period, conflicts }) => Number(period.id) === Number(placementData.timetable_period_id) && conflicts.length)
                                                .flatMap(({ conflictDetails }) => conflictDetails)
                                                .map((detail) => (
                                                    <span key={detail} className="text-xs text-rose-700">{detail}</span>
                                                ))}
                                            {(review.period_options ?? []).length === 0 && (
                                                <span className="text-xs text-rose-700">
                                                    Tidak ada opsi slot aktif pada semester ini.
                                                </span>
                                            )}
                                            {placementSlotOptions.some(({ conflicts }) => conflicts.length > 0) && (
                                                <span className="text-xs text-slate-500">
                                                    Slot dengan bentrok tetap ditampilkan agar alasan Guru/Kelas/Ruang dapat ditinjau.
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
                                            disabled={!canMutate || busyAction !== '' || !placementData.timetable_period_id}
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
