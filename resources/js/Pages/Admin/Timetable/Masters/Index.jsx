import AdminNavigationItems from '@/Components/AdminNavigationItems';
import InputError from '@/Components/InputError';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const fieldClassName = 'w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100';
const buttonClassName = 'inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50';
const secondaryButtonClassName = 'inline-flex items-center justify-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50';

function Field({ label, error, children }) {
    return (
        <label className="flex flex-col gap-1.5 text-sm font-medium text-slate-700">
            <span>{label}</span>
            {children}
            <InputError message={error} />
        </label>
    );
}

function SectionHeading({ title, description, children }) {
    return (
        <div className="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
            <div>
                <h2 className="font-bold text-slate-900">{title}</h2>
                <p className="mt-1 text-sm text-slate-500">{description}</p>
            </div>
            {children}
        </div>
    );
}

function ModalShell({ title, onClose, children }) {
    const dialogRef = useRef(null);
    const onCloseRef = useRef(onClose);
    onCloseRef.current = onClose;

    useEffect(() => {
        const closeOnEscape = (event) => {
            if (event.key === 'Escape') {
                onCloseRef.current();
            }
        };

        document.addEventListener('keydown', closeOnEscape);
        const focusTimer = window.setTimeout(() => {
            dialogRef.current?.querySelector('input:not([disabled]), select:not([disabled]), textarea:not([disabled])')?.focus();
        }, 0);

        return () => {
            document.removeEventListener('keydown', closeOnEscape);
            window.clearTimeout(focusTimer);
        };
    }, []);

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"
            role="presentation"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    onClose();
                }
            }}
        >
            <section
                ref={dialogRef}
                role="dialog"
                aria-modal="true"
                aria-label={title}
                className="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white shadow-2xl"
            >
                <div className="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h3 className="font-bold text-slate-900">{title}</h3>
                    <button type="button" onClick={onClose} aria-label="Tutup modal" className="rounded-lg p-2 text-slate-500 hover:bg-slate-100">
                        <span aria-hidden="true" className="text-xl leading-none">&times;</span>
                    </button>
                </div>
                {children}
            </section>
        </div>
    );
}

export default function TimetableMastersIndex({
    days,
    periodTypes,
    periodsByDay,
    periodCount,
    roomGroups,
    lessons,
    terms,
    term,
    isLocked = false,
    activeTab,
    permissions,
}) {
    const { errors: pageErrors = {} } = usePage().props;
    const [editingPeriod, setEditingPeriod] = useState(null);
    const [editingRoomGroup, setEditingRoomGroup] = useState(null);
    const [editingLesson, setEditingLesson] = useState(null);
    const [isPeriodModalOpen, setIsPeriodModalOpen] = useState(false);
    const [isRoomGroupModalOpen, setIsRoomGroupModalOpen] = useState(false);
    const [isInitializingPeriods, setIsInitializingPeriods] = useState(false);
    const periodForm = useForm({
        day_of_week: 'senin',
        slot_order: 1,
        period_number: 1,
        period_type: 'lesson',
        label: '',
        start_time: '07:00',
        end_time: '07:40',
        is_active: true,
        tahun_ajaran_id: term?.id ?? '',
        semester: term?.semester ?? '',
    });
    const roomGroupForm = useForm({
        name: '',
        room_type: 'theory',
        room_names: '',
        description: '',
        is_active: true,
        tahun_ajaran_id: term?.id ?? '',
        semester: term?.semester ?? '',
    });
    const lessonForm = useForm({
        min_block: 1,
        max_block: 1,
        split_pattern: '',
        required_room_group_id: '',
        joint_group_key: '',
        joint_group_type: '',
        tahun_ajaran_id: term?.id ?? '',
        semester: term?.semester ?? '',
    });

    const changeTerm = (termId) => {
        const selectedTerm = terms.find((option) => String(option.id) === termId);

        router.get(route('admin.timetable.master.index'), selectedTerm
            ? {
                tahun_ajaran_id: selectedTerm.id,
                semester: selectedTerm.semester,
                tab: activeTab,
            }
            : { tab: activeTab }, {
            preserveScroll: true,
            replace: true,
        });
    };

    const changeTab = (tab) => {
        router.get(route('admin.timetable.master.index'), {
            ...(term ? { tahun_ajaran_id: term.id, semester: term.semester } : {}),
            tab,
        }, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    };

    const initializeStandardPeriods = () => {
        if (!term || !window.confirm(
            `Isi 61 slot standar untuk ${term.nama_tahun} semester ${term.semester}? Semester lain dan jadwal resmi tidak akan diubah.`,
        )) {
            return;
        }

        router.post(route('admin.timetable.master.periods.initialize'), {
            tahun_ajaran_id: term.id,
            semester: term.semester,
        }, {
            preserveScroll: true,
            onStart: () => setIsInitializingPeriods(true),
            onFinish: () => setIsInitializingPeriods(false),
        });
    };

    const resetPeriodForm = () => {
        setEditingPeriod(null);
        setIsPeriodModalOpen(false);
        periodForm.reset();
        periodForm.clearErrors();
        periodForm.setData({
            day_of_week: 'senin',
            slot_order: 1,
            period_number: 1,
            period_type: 'lesson',
            label: '',
            start_time: '07:00',
            end_time: '07:40',
            is_active: true,
            tahun_ajaran_id: term?.id ?? '',
            semester: term?.semester ?? '',
        });
    };

    const editPeriod = (period) => {
        setEditingPeriod(period);
        setIsPeriodModalOpen(true);
        periodForm.clearErrors();
        periodForm.setData({
            day_of_week: period.day_of_week,
            slot_order: period.slot_order,
            period_number: period.period_number ?? '',
            period_type: period.period_type,
            label: period.label ?? '',
            start_time: period.start_time,
            end_time: period.end_time,
            is_active: period.is_active,
            tahun_ajaran_id: term.id,
            semester: term.semester,
        });
    };

    const submitPeriod = (event) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: resetPeriodForm };

        if (editingPeriod) {
            periodForm.put(route('admin.timetable.master.periods.update', editingPeriod.id), options);
            return;
        }

        periodForm.post(route('admin.timetable.master.periods.store'), options);
    };

    const deletePeriod = (period) => {
        if (!window.confirm('Hapus slot waktu ini?')) {
            return;
        }

        router.delete(route('admin.timetable.master.periods.destroy', period.id), {
            data: { tahun_ajaran_id: term.id, semester: term.semester },
            preserveScroll: true,
        });
    };

    const resetRoomGroupForm = () => {
        setEditingRoomGroup(null);
        setIsRoomGroupModalOpen(false);
        roomGroupForm.reset();
        roomGroupForm.clearErrors();
        roomGroupForm.setData({
            name: '',
            room_type: 'theory',
            room_names: '',
            description: '',
            is_active: true,
            tahun_ajaran_id: term?.id ?? '',
            semester: term?.semester ?? '',
        });
    };

    const editRoomGroup = (group) => {
        setEditingRoomGroup(group);
        setIsRoomGroupModalOpen(true);
        roomGroupForm.clearErrors();
        roomGroupForm.setData({
            name: group.name,
            room_type: group.room_type,
            room_names: (group.room_names ?? []).join('\n'),
            description: group.description ?? '',
            is_active: group.is_active,
            tahun_ajaran_id: term?.id ?? '',
            semester: term?.semester ?? '',
        });
    };

    const submitRoomGroup = (event) => {
        event.preventDefault();
        roomGroupForm.transform((data) => ({
            ...data,
            room_names: data.room_names.split(/\r?\n/).map((name) => name.trim()).filter(Boolean),
        }));
        const options = { preserveScroll: true, onSuccess: resetRoomGroupForm };

        if (editingRoomGroup) {
            roomGroupForm.put(
                route('admin.timetable.master.room-groups.update', editingRoomGroup.id),
                options,
            );
            return;
        }

        roomGroupForm.post(route('admin.timetable.master.room-groups.store'), options);
    };

    const deleteRoomGroup = (group) => {
        if (!window.confirm(`Hapus grup ruang "${group.name}"?`)) {
            return;
        }

        router.delete(route('admin.timetable.master.room-groups.destroy', group.id), {
            data: { tahun_ajaran_id: term?.id, semester: term?.semester },
            preserveScroll: true,
        });
    };

    const editLesson = (lesson) => {
        setEditingLesson(lesson);
        lessonForm.clearErrors();
        lessonForm.setData({
            min_block: lesson.min_block,
            max_block: lesson.max_block,
            split_pattern: (lesson.split_pattern ?? []).join('+'),
            required_room_group_id: lesson.required_room_group_id ?? '',
            joint_group_key: lesson.joint_group_key ?? '',
            joint_group_type: lesson.joint_group_type ?? '',
            tahun_ajaran_id: term.id,
            semester: term.semester,
        });
    };

    const openNewPeriod = () => {
        setEditingPeriod(null);
        periodForm.clearErrors();
        periodForm.setData({
            day_of_week: 'senin',
            slot_order: 1,
            period_number: 1,
            period_type: 'lesson',
            label: '',
            start_time: '07:00',
            end_time: '07:40',
            is_active: true,
            tahun_ajaran_id: term.id,
            semester: term.semester,
        });
        setIsPeriodModalOpen(true);
    };

    const openNewRoomGroup = () => {
        setEditingRoomGroup(null);
        roomGroupForm.clearErrors();
        roomGroupForm.setData({
            name: '',
            room_type: 'theory',
            room_names: '',
            description: '',
            is_active: true,
            tahun_ajaran_id: term.id,
            semester: term.semester,
        });
        setIsRoomGroupModalOpen(true);
    };

    const submitLesson = (event) => {
        event.preventDefault();

        if (!editingLesson) {
            return;
        }

        lessonForm.put(
            route('admin.timetable.master.lessons.update', editingLesson.id),
            {
                preserveScroll: true,
                onSuccess: () => setEditingLesson(null),
            },
        );
    };

    const synchronizeLessons = () => {
        if (!term || !window.confirm('Sinkronkan kartu dari Pembagian Tugas Guru untuk semester ini?')) {
            return;
        }

        router.post(route('admin.timetable.master.lessons.sync'), {
            tahun_ajaran_id: term.id,
            semester: term.semester,
        }, { preserveScroll: true });
    };

    const tabs = [
        { id: 'periods', label: 'Periods / Profil Bel' },
        { id: 'room-groups', label: 'Grup Ruang' },
        { id: 'lessons', label: 'Lesson Cards' },
    ];

    return (
        <DashboardLayout
            title="Master Penjadwalan"
            subtitle="Konfigurasi profil bel, grup ruang, dan kartu pelajaran per semester."
            roleLabel="Kurikulum"
            navigation={AdminNavigationItems('timetable-masters')}
        >
            <Head title="Master Penjadwalan" />

            <div className="flex flex-col gap-5">
                <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div className="grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(220px,360px)] sm:items-end">
                        <div>
                            <h2 className="font-bold text-slate-900">Semester kerja</h2>
                            <p className="mt-1 text-sm text-slate-500">
                                Data periode dan kartu dibatasi ke tahun akademik serta semester yang dipilih.
                            </p>
                        </div>
                        <Field label="Tahun ajaran · semester">
                            <select
                                value={term?.id ?? ''}
                                onChange={(event) => changeTerm(event.target.value)}
                                className={fieldClassName}
                            >
                                <option value="">Pilih semester</option>
                                {terms.map((option) => (
                                    <option key={option.id} value={option.id}>
                                        {option.nama_tahun} · {option.semester}{option.is_aktif ? ' · Aktif' : ''}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    </div>
                </section>

                <nav className="flex flex-wrap gap-2" aria-label="Konfigurasi penjadwalan">
                    {tabs.map((tab) => (
                        <button
                            key={tab.id}
                            type="button"
                            onClick={() => changeTab(tab.id)}
                            className={activeTab === tab.id
                                ? 'rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white'
                                : 'rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50'}
                        >
                            {tab.label}
                        </button>
                    ))}
                </nav>

                {!term ? (
                    <section className="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                        Belum ada semester aktif. Pilih semester di atas untuk melihat dan mengelola konfigurasi.
                    </section>
                ) : null}
                {[
                    pageErrors.period,
                    pageErrors.periods,
                    pageErrors.term,
                    pageErrors.room_group,
                    pageErrors.timetable_lesson,
                    pageErrors.timetable_lessons,
                ].filter(Boolean).map((message) => (
                    <p key={message} role="alert" className="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        {message}
                    </p>
                ))}

                {term && activeTab === 'periods' ? (
                    <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <SectionHeading
                            title="Periods / Profil Bel"
                            description="Atur slot jam berbeda per hari, termasuk Jumat, istirahat, ibadah, dan upacara."
                        >
                            {permissions.manageRules ? (
                                <button
                                    type="button"
                                    onClick={openNewPeriod}
                                    disabled={isLocked}
                                    title={isLocked ? 'Semester sudah terbit atau terkunci.' : undefined}
                                    className={buttonClassName}
                                >
                                    Tambah slot
                                </button>
                            ) : null}
                        </SectionHeading>
                        {periodCount === 0 && permissions.manageRules ? (
                            <div className="flex flex-col gap-3 border-b border-slate-100 bg-indigo-50 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                                <div>
                                    <p className="font-semibold text-indigo-950">Belum ada slot pada semester ini.</p>
                                    <p className="mt-1 text-sm text-indigo-800">
                                        Isi pola standar sekolah berisi 61 slot: 48 JP KBM dan 13 non-KBM.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onClick={initializeStandardPeriods}
                                    disabled={isInitializingPeriods || isLocked}
                                    title={isLocked ? 'Semester sudah terbit atau terkunci.' : undefined}
                                    className={buttonClassName}
                                >
                                    {isInitializingPeriods ? 'Mengisi pola…' : 'Isi Pola Standar (61 slot)'}
                                </button>
                            </div>
                        ) : null}
                        <div className="p-5 sm:p-7">
                            <div className="flex flex-col gap-5">
                                {Object.entries(days).map(([day, label]) => {
                                    const periods = periodsByDay?.[day] ?? [];

                                    return (
                                        <div key={day} className="overflow-hidden rounded-xl border border-slate-200">
                                            <div className="flex items-center justify-between bg-slate-50 px-4 py-3">
                                                <h3 className="font-semibold text-slate-800">{label}</h3>
                                                <span className="text-xs text-slate-500">{periods.length} slot</span>
                                            </div>
                                            {periods.length ? (
                                                <div className="divide-y divide-slate-100">
                                                    {periods.map((period) => (
                                                        <div key={period.id} className="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                                                            <div>
                                                                <p className="font-medium text-slate-800">
                                                                    {period.period_type === 'lesson'
                                                                        ? `Jam ke-${period.period_number}`
                                                                        : (period.label || periodTypes[period.period_type])}
                                                                    <span className="ml-2 text-sm font-normal text-slate-500">{period.start_time}–{period.end_time}</span>
                                                                </p>
                                                                <p className="mt-0.5 text-xs text-slate-500">
                                                                    Slot {period.slot_order} · {period.is_active ? 'Aktif' : 'Nonaktif'}
                                                                </p>
                                                            </div>
                                                            {permissions.manageRules ? (
                                                                <div className="flex gap-2">
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => editPeriod(period)}
                                                                        disabled={isLocked}
                                                                        title={isLocked ? 'Semester sudah terbit atau terkunci.' : undefined}
                                                                        className={`${secondaryButtonClassName} disabled:cursor-not-allowed disabled:opacity-50`}
                                                                    >
                                                                        Ubah
                                                                    </button>
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => deletePeriod(period)}
                                                                        disabled={isLocked}
                                                                        title={isLocked ? 'Semester sudah terbit atau terkunci.' : undefined}
                                                                        className="rounded-xl border border-red-200 px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-50"
                                                                    >
                                                                        Hapus
                                                                    </button>
                                                                </div>
                                                            ) : null}
                                                        </div>
                                                    ))}
                                                </div>
                                            ) : <p className="px-4 py-5 text-sm text-slate-500">Belum ada slot.</p>}
                                        </div>
                                    );
                                })}
                            </div>
                        </div>
                    </section>
                ) : null}

                {term && activeTab === 'room-groups' ? (
                    <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <SectionHeading
                            title="Grup Ruang"
                            description="Kelompokkan ruang teori, laboratorium, atau bengkel untuk kebutuhan kartu pelajaran."
                        >
                            {permissions.manageRules ? (
                                <button type="button" onClick={openNewRoomGroup} className={buttonClassName}>Tambah grup ruang</button>
                            ) : null}
                        </SectionHeading>
                        <div className="p-5 sm:p-7">
                            <div className="grid content-start gap-3 sm:grid-cols-2">
                                {roomGroups.length ? roomGroups.map((group) => (
                                    <article key={group.id} className="flex flex-col gap-3 rounded-xl border border-slate-200 p-4">
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <h3 className="font-semibold text-slate-900">{group.name}</h3>
                                                <p className="mt-1 text-xs text-slate-500">
                                                    {({ theory: 'Teori', lab: 'Laboratorium', workshop: 'Bengkel', other: 'Lainnya' })[group.room_type]} · {group.is_active ? 'Aktif' : 'Nonaktif'}
                                                </p>
                                            </div>
                                            {permissions.manageRules ? (
                                                <div className="flex gap-2">
                                                    <button type="button" onClick={() => editRoomGroup(group)} className="text-sm font-semibold text-indigo-700">Ubah</button>
                                                    <button type="button" onClick={() => deleteRoomGroup(group)} className="text-sm font-semibold text-red-700">Hapus</button>
                                                </div>
                                            ) : null}
                                        </div>
                                        <ul className="flex flex-wrap gap-2">
                                            {group.room_names.map((name) => (
                                                <li key={name} className="rounded-lg bg-slate-100 px-2.5 py-1 text-xs text-slate-700">{name}</li>
                                            ))}
                                        </ul>
                                        {group.description ? <p className="text-sm text-slate-600">{group.description}</p> : null}
                                    </article>
                                )) : (
                                    <p className="text-sm text-slate-500">Belum ada grup ruang.</p>
                                )}
                            </div>
                        </div>
                    </section>
                ) : null}

                {term && activeTab === 'lessons' ? (
                    <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <SectionHeading
                            title="Lesson Cards"
                            description="Kartu disinkronkan dari Pembagian Tugas Guru dan tetap terpisah untuk setiap semester."
                        >
                            {permissions.manageCards ? (
                                <button type="button" onClick={synchronizeLessons} className={buttonClassName}>
                                    Sinkronkan dari tugas mengajar
                                </button>
                            ) : null}
                        </SectionHeading>

                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-slate-100 text-left">
                                <thead className="bg-slate-50">
                                    <tr>
                                        {['Kelas / Mapel', 'Guru', 'JP', 'Pola blok', 'Ruang', 'Validasi JP', permissions.manageCards ? 'Aksi' : null].filter(Boolean).map((heading) => (
                                            <th key={heading} className="whitespace-nowrap px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">{heading}</th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {lessons.map((lesson) => (
                                        <tr key={lesson.id}>
                                            <td className="px-4 py-4">
                                                <p className="font-semibold text-slate-800">{lesson.kelas ?? 'Kelas tidak tersedia'}</p>
                                                <p className="mt-1 text-sm text-slate-500">{lesson.mata_pelajaran ?? 'Mapel tidak tersedia'}</p>
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-4 text-sm text-slate-700">{lesson.guru ?? 'Guru tidak tersedia'}</td>
                                            <td className="whitespace-nowrap px-4 py-4 text-sm font-semibold text-slate-800">{lesson.total_jp}</td>
                                            <td className="whitespace-nowrap px-4 py-4 text-sm text-slate-700">{lesson.split_pattern.join(' + ') || 'Belum diatur'}</td>
                                            <td className="whitespace-nowrap px-4 py-4 text-sm text-slate-700">{lesson.required_room_group ?? '—'}</td>
                                            <td className="whitespace-nowrap px-4 py-4">
                                                <span className={lesson.validation_status === 'valid'
                                                    ? 'rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700'
                                                    : lesson.validation_status === 'mismatch'
                                                        ? 'rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700'
                                                        : 'rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700'}>
                                                    {lesson.validation_status === 'valid'
                                                        ? `Sesuai tugas (${lesson.expected_jp} JP)`
                                                        : lesson.validation_status === 'mismatch'
                                                            ? `Berbeda · tugas ${lesson.expected_jp} JP`
                                                            : lesson.validation_status === 'legacy' ? 'Kartu historis' : 'Belum terhubung'}
                                                </span>
                                            </td>
                                            {permissions.manageCards ? (
                                                <td className="whitespace-nowrap px-4 py-4">
                                                    <button type="button" onClick={() => editLesson(lesson)} className="text-sm font-semibold text-indigo-700 hover:text-indigo-900">Atur kartu</button>
                                                </td>
                                            ) : null}
                                        </tr>
                                    ))}
                                    {!lessons.length ? (
                                        <tr>
                                            <td colSpan={permissions.manageCards ? 7 : 6} className="px-4 py-10 text-center text-sm text-slate-500">
                                                Belum ada kartu. Sinkronkan dari Pembagian Tugas Guru untuk membuat kartu semester ini.
                                            </td>
                                        </tr>
                                    ) : null}
                                </tbody>
                            </table>
                        </div>
                    </section>
                ) : null}
            </div>
            {isPeriodModalOpen && (
                <ModalShell title={editingPeriod ? 'Ubah slot waktu' : 'Tambah slot waktu'} onClose={resetPeriodForm}>
                    <form id="period-settings-form" name="period-settings" onSubmit={submitPeriod} className="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                        {(pageErrors.message || pageErrors.error) && <p role="alert" className="sm:col-span-2 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{pageErrors.message || pageErrors.error}</p>}
                        {pageErrors.period && <p role="alert" className="sm:col-span-2 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{pageErrors.period}</p>}
                        <Field label="Hari" error={periodForm.errors.day_of_week}>
                            <select id="period-day-of-week" name="day_of_week" value={periodForm.data.day_of_week} onChange={(event) => periodForm.setData('day_of_week', event.target.value)} className={fieldClassName}>
                                {Object.entries(days).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
                            </select>
                        </Field>
                        <Field label="Urutan slot" error={periodForm.errors.slot_order}>
                            <input id="period-slot-order" name="slot_order" type="number" min="1" max="100" value={periodForm.data.slot_order} onChange={(event) => periodForm.setData('slot_order', event.target.value)} className={fieldClassName} />
                        </Field>
                        <Field label="Jenis slot" error={periodForm.errors.period_type}>
                            <select id="period-period-type" name="period_type" value={periodForm.data.period_type} onChange={(event) => periodForm.setData('period_type', event.target.value)} className={fieldClassName}>
                                {Object.entries(periodTypes).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
                            </select>
                        </Field>
                        {periodForm.data.period_type === 'lesson' ? (
                            <Field label="Nomor jam pelajaran" error={periodForm.errors.period_number}>
                                <input id="period-number" name="period_number" type="number" min="1" max="30" value={periodForm.data.period_number} onChange={(event) => periodForm.setData('period_number', event.target.value)} className={fieldClassName} />
                            </Field>
                        ) : null}
                        {periodForm.data.period_type !== 'lesson' ? (
                            <Field label="Label / Keterangan (opsional)" error={periodForm.errors.label}>
                                <input
                                    id="period-label"
                                    name="label"
                                    value={periodForm.data.label}
                                    onChange={(event) => periodForm.setData('label', event.target.value)}
                                    className={fieldClassName}
                                    placeholder="Literasi / Pembinaan Wali Kelas"
                                />
                            </Field>
                        ) : null}
                        <Field label="Mulai" error={periodForm.errors.start_time}>
                            <input id="period-start-time" name="start_time" type="time" value={periodForm.data.start_time} onChange={(event) => periodForm.setData('start_time', event.target.value)} className={fieldClassName} />
                        </Field>
                        <Field label="Selesai" error={periodForm.errors.end_time}>
                            <input id="period-end-time" name="end_time" type="time" value={periodForm.data.end_time} onChange={(event) => periodForm.setData('end_time', event.target.value)} className={fieldClassName} />
                        </Field>
                        <Field label="Status" error={periodForm.errors.is_active}>
                            <select id="period-is-active" name="is_active" value={periodForm.data.is_active ? '1' : '0'} onChange={(event) => periodForm.setData('is_active', event.target.value === '1')} className={fieldClassName}>
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </Field>
                        <div className="flex items-end gap-2 sm:col-span-2">
                            <button
                                type="submit"
                                disabled={periodForm.processing || isLocked}
                                title={isLocked ? 'Semester sudah terbit atau terkunci.' : undefined}
                                className={buttonClassName}
                            >
                                {periodForm.processing ? 'Menyimpan…' : 'Simpan slot'}
                            </button>
                            <button type="button" onClick={resetPeriodForm} className={secondaryButtonClassName}>Batal</button>
                        </div>
                    </form>
                </ModalShell>
            )}
            {isRoomGroupModalOpen && (
                <ModalShell title={editingRoomGroup ? 'Ubah grup ruang' : 'Tambah grup ruang'} onClose={resetRoomGroupForm}>
                    <form id="room-group-settings-form" name="room-group-settings" onSubmit={submitRoomGroup} className="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                        {(pageErrors.message || pageErrors.error) && <p role="alert" className="sm:col-span-2 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{pageErrors.message || pageErrors.error}</p>}
                        {pageErrors.room_group && <p role="alert" className="sm:col-span-2 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{pageErrors.room_group}</p>}
                        <Field label="Nama grup" error={roomGroupForm.errors.name}>
                            <input id="room-group-name" name="name" value={roomGroupForm.data.name} onChange={(event) => roomGroupForm.setData('name', event.target.value)} className={fieldClassName} />
                        </Field>
                        <Field label="Jenis ruang" error={roomGroupForm.errors.room_type}>
                            <select id="room-group-type" name="room_type" value={roomGroupForm.data.room_type} onChange={(event) => roomGroupForm.setData('room_type', event.target.value)} className={fieldClassName}>
                                <option value="theory">Teori</option>
                                <option value="lab">Laboratorium</option>
                                <option value="workshop">Bengkel</option>
                                <option value="other">Lainnya</option>
                            </select>
                        </Field>
                        <Field label="Daftar nama ruang (satu per baris)" error={roomGroupForm.errors.room_names}>
                            <textarea id="room-group-names" name="room_names" rows="4" value={roomGroupForm.data.room_names} onChange={(event) => roomGroupForm.setData('room_names', event.target.value)} className={fieldClassName} />
                        </Field>
                        <Field label="Keterangan" error={roomGroupForm.errors.description}>
                            <textarea id="room-group-description" name="description" rows="4" value={roomGroupForm.data.description} onChange={(event) => roomGroupForm.setData('description', event.target.value)} className={fieldClassName} />
                        </Field>
                        <Field label="Status" error={roomGroupForm.errors.is_active}>
                            <select id="room-group-is-active" name="is_active" value={roomGroupForm.data.is_active ? '1' : '0'} onChange={(event) => roomGroupForm.setData('is_active', event.target.value === '1')} className={fieldClassName}>
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </Field>
                        <div className="flex items-end gap-2 sm:col-span-2">
                            <button type="submit" disabled={roomGroupForm.processing} className={buttonClassName}>{roomGroupForm.processing ? 'Menyimpan…' : 'Simpan grup'}</button>
                            <button type="button" onClick={resetRoomGroupForm} className={secondaryButtonClassName}>Batal</button>
                        </div>
                    </form>
                </ModalShell>
            )}
            {editingLesson && permissions.manageCards && (
                <ModalShell title={`Atur kartu: ${editingLesson.kelas} · ${editingLesson.mata_pelajaran} · ${editingLesson.guru}`} onClose={() => setEditingLesson(null)}>
                    <form id="lesson-card-settings-form" name="lesson-card-settings" onSubmit={submitLesson} className="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3 sm:p-6">
                        <div className="sm:col-span-2 lg:col-span-3">
                            <p className="text-sm text-slate-500">Total JP: {editingLesson.total_jp} per minggu.</p>
                        </div>
                        {(pageErrors.message || pageErrors.error) && <p role="alert" className="sm:col-span-2 lg:col-span-3 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{pageErrors.message || pageErrors.error}</p>}
                        {pageErrors.timetable_lesson && <p role="alert" className="sm:col-span-2 lg:col-span-3 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{pageErrors.timetable_lesson}</p>}
                        <Field label="Blok minimum" error={lessonForm.errors.min_block}>
                            <input id="lesson-min-block" name="min_block" type="number" min="1" max={editingLesson.total_jp} value={lessonForm.data.min_block} onChange={(event) => lessonForm.setData('min_block', event.target.value)} className={fieldClassName} />
                        </Field>
                        <Field label="Blok maksimum" error={lessonForm.errors.max_block}>
                            <input id="lesson-max-block" name="max_block" type="number" min="1" max={editingLesson.total_jp} value={lessonForm.data.max_block} onChange={(event) => lessonForm.setData('max_block', event.target.value)} className={fieldClassName} />
                        </Field>
                        <Field label="Pola split (contoh: 2+2)" error={lessonForm.errors.split_pattern}>
                            <input id="lesson-split-pattern" name="split_pattern" value={lessonForm.data.split_pattern} onChange={(event) => lessonForm.setData('split_pattern', event.target.value)} className={fieldClassName} placeholder="2+2" />
                        </Field>
                        <Field label="Kebutuhan grup ruang" error={lessonForm.errors.required_room_group_id}>
                            <select id="lesson-required-room-group" name="required_room_group_id" value={lessonForm.data.required_room_group_id} onChange={(event) => lessonForm.setData('required_room_group_id', event.target.value)} className={fieldClassName}>
                                <option value="">Tidak ditentukan</option>
                                {roomGroups.filter((group) => group.is_active).map((group) => <option key={group.id} value={group.id}>{group.name}</option>)}
                            </select>
                        </Field>
                        <Field label="Jenis kelas gabungan" error={lessonForm.errors.joint_group_type}>
                            <select id="lesson-joint-group-type" name="joint_group_type" value={lessonForm.data.joint_group_type} onChange={(event) => lessonForm.setData('joint_group_type', event.target.value)} className={fieldClassName}>
                                <option value="">Tidak ada</option>
                                <option value="joint_class">Kelas gabungan</option>
                                <option value="team_teaching">Team teaching</option>
                            </select>
                        </Field>
                        <Field label="Kode grup gabungan" error={lessonForm.errors.joint_group_key}>
                            <input id="lesson-joint-group-key" name="joint_group_key" value={lessonForm.data.joint_group_key} onChange={(event) => lessonForm.setData('joint_group_key', event.target.value)} className={fieldClassName} placeholder="Contoh: XI-TKR-A" />
                        </Field>
                        <div className="flex items-end gap-2 sm:col-span-2 lg:col-span-3">
                            <button type="submit" disabled={lessonForm.processing} className={buttonClassName}>{lessonForm.processing ? 'Menyimpan…' : 'Simpan kartu'}</button>
                            <button type="button" onClick={() => setEditingLesson(null)} className={secondaryButtonClassName}>Batal</button>
                        </div>
                    </form>
                </ModalShell>
            )}
        </DashboardLayout>
    );
}
