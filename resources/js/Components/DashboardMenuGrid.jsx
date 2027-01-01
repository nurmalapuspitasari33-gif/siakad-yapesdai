import { Link } from '@inertiajs/react';

const groupIcons = {
    'Data Master': (
        <>
            <ellipse cx="12" cy="5" rx="8" ry="3" />
            <path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3" />
        </>
    ),
    'Data Guru': (
        <>
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
        </>
    ),
    'Guru Piket & Kehadiran': (
        <>
            <rect x="4" y="4" width="16" height="17" rx="2" />
            <path d="M9 4V2h6v2M8 12l2.5 2.5L16 9" />
        </>
    ),
    'Kurikulum & Jadwal': (
        <>
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M16 3v4M8 3v4M3 10h18M8 14h3M8 17h6" />
        </>
    ),
    'Akademik & Ujian': (
        <>
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z" />
            <path d="M8 7h8M8 11h8" />
        </>
    ),
    'Data Siswa': (
        <>
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
        </>
    ),
    'SPMB & PPDB': (
        <>
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
            <path d="M14 2v6h6M8 13h8M8 17h5" />
        </>
    ),
    'Laporan & Pengaturan': (
        <>
            <path d="M4 19V5M4 19h17" />
            <path d="m7 15 4-4 3 2 5-6" />
        </>
    ),
    'Cetak Rapor & Sertifikat': (
        <>
            <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
            <path d="M6 14h12v7H6zM17 12h.01" />
        </>
    ),
    'Wali Kelas': (
        <>
            <path d="m3 10 9-7 9 7" />
            <path d="M5 9v12h14V9M9 21v-7h6v7" />
        </>
    ),
    Kesiswaan: (
        <>
            <circle cx="9" cy="8" r="4" />
            <path d="M3 21v-2a6 6 0 0 1 12 0v2M16 4.5a4 4 0 0 1 0 7.5M18 15a5 5 0 0 1 3 4v2" />
        </>
    ),
    Kepesantrenan: (
        <>
            <path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-7h6v7M3 8h18" />
        </>
    ),
};

const groupToneClasses = {
    'Data Master': 'bg-[#eef2ff] text-[#4338ca]',
    'Data Guru': 'bg-[#f0f9ff] text-[#0369a1]',
    'Data Siswa': 'bg-[#f5f3ff] text-[#6d28d9]',
    'Kurikulum & Jadwal': 'bg-[#ecfeff] text-[#0e7490]',
    'Akademik & Ujian': 'bg-[#eff6ff] text-[#1d4ed8]',
    'SPMB & PPDB': 'bg-[#fffbeb] text-[#b45309]',
    'Laporan & Pengaturan': 'bg-[#ecfdf5] text-[#047857]',
    'Wali Kelas': 'bg-[#f0fdfa] text-[#0f766e]',
    'Guru Piket & Kehadiran': 'bg-[#fff1f2] text-[#be123c]',
    Kesiswaan: 'bg-[#fff7ed] text-[#c2410c]',
    Kepesantrenan: 'bg-[#faf5ff] text-[#7e22ce]',
    'Cetak Rapor & Sertifikat': 'bg-[#eef2ff] text-[#4338ca]',
};

const groupCardToneClasses = {
    'Data Master': 'ui-card-tint-indigo',
    'Data Guru': 'ui-card-tint-amber',
    'Data Siswa': 'ui-card-tint-violet',
    'Kurikulum & Jadwal': 'ui-card-tint-sky',
    'Akademik & Ujian': 'ui-card-tint-indigo',
    'SPMB & PPDB': 'ui-card-tint-amber',
    'Laporan & Pengaturan': 'ui-card-tint-emerald',
    'Wali Kelas': 'ui-card-tint-sky',
    'Guru Piket & Kehadiran': 'ui-card-tint-rose',
    Kesiswaan: 'ui-card-tint-amber',
    Kepesantrenan: 'ui-card-tint-violet',
    'Cetak Rapor & Sertifikat': 'ui-card-tint-violet',
};

function groupNavigationItems(navigation) {
    const groups = [];
    const groupsByTitle = new Map();
    let currentGroup = null;

    navigation.forEach((item) => {
        if (item.id === 'dashboard' || item.id === 'pengaturan-akun') {
            return;
        }

        if (item.sectionTitle) {
            currentGroup = groupsByTitle.get(item.sectionTitle);

            if (!currentGroup) {
                currentGroup = {
                    title: item.sectionTitle,
                    items: [],
                };
                groupsByTitle.set(item.sectionTitle, currentGroup);
                groups.push(currentGroup);
            }
        }

        currentGroup?.items.push(item);
    });

    return groups.filter((group) => group.items.length > 0);
}

export default function DashboardMenuGrid({
    navigation = [],
    metrics = {},
    title = 'Pusat Menu Sidebar',
}) {
    const groups = groupNavigationItems(navigation);
    const gridColumns = groups.length === 5
        ? 'grid-cols-2 md:grid-cols-3 lg:grid-cols-5'
        : groups.length === 4
            ? 'grid-cols-2 md:grid-cols-2 lg:grid-cols-4'
            : groups.length === 3
                ? 'grid-cols-2 md:grid-cols-3'
                : groups.length <= 2
                    ? 'grid-cols-1 sm:grid-cols-2'
                    : 'grid-cols-2 md:grid-cols-4';

    return (
        <section className="ui-card min-w-0 p-4 sm:p-5">
            <div className="mb-3 flex items-center justify-between gap-3">
                <h2 className="text-sm font-semibold tracking-tight text-slate-900">{title}</h2>
                <span className="text-xs text-slate-500">{groups.length} grup</span>
            </div>
            <div className={`grid gap-3 ${gridColumns}`}>
                {groups.map((group) => {
                    const toneClass = groupToneClasses[group.title] ?? 'bg-[#eef2ff] text-[#4338ca]';

                    return (
                        <article
                            key={group.title}
                            className={`group flex h-full min-w-0 flex-col gap-3 p-3.5 transition-all duration-150 hover:-translate-y-0.5 hover:shadow-sm ${groupCardToneClasses[group.title] ?? 'ui-card-tint-indigo'}`}
                        >
                            <div className="flex min-w-0 items-center gap-2">
                                <span className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-xl ${toneClass}`}>
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.8"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        className="h-4 w-4"
                                        aria-hidden="true"
                                    >
                                        {groupIcons[group.title] ?? groupIcons['Laporan & Pengaturan']}
                                    </svg>
                                </span>
                                <h3 title={group.title} className="min-w-0 flex-1 break-words text-[11px] font-bold uppercase leading-snug tracking-wide text-slate-700 sm:text-xs">
                                    {group.title}
                                </h3>
                            </div>
                            {metrics[group.title] && (
                                <p className="min-h-8 text-xs leading-4 text-slate-500">
                                    {metrics[group.title]}
                                </p>
                            )}
                            <div className="flex flex-wrap gap-1.5">
                                {group.items.map((item) => (
                                    <Link
                                        key={item.id}
                                        href={item.href}
                                        title={item.label}
                                        aria-label={`Buka ${item.label}`}
                                        className="inline-flex min-h-8 max-w-full items-center rounded-full border border-indigo-100 bg-indigo-50/70 px-3 py-1 text-[10px] font-semibold text-indigo-700 transition-all duration-150 hover:border-indigo-200 hover:bg-indigo-100 active:scale-[0.98] sm:text-xs"
                                    >
                                        <span className="truncate">{item.label}</span>
                                    </Link>
                                ))}
                            </div>
                        </article>
                    );
                })}
            </div>
        </section>
    );
}
