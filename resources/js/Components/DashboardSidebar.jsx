import { Link, usePage } from '@inertiajs/react';
import { createPortal } from 'react-dom';
import { useEffect, useMemo, useRef, useState } from 'react';

const iconNames = {
    dashboard: 'layout-grid',
    'tahun-ajaran': 'sliders-horizontal',
    kelas: 'layers',
    'mata-pelajaran': 'book-open',
    guru: 'users',
    'penugasan-rapor': 'clipboard-list',
    kepesantrenan: 'book-open',
    'tugas-mengajar': 'notebook-pen',
    'susunan-mapel-rapor': 'scroll',
    siswa: 'school',
    jadwal: 'calendar-days',
    nilai: 'pen-square',
    'nilai-pesantren': 'book-open',
    'nilai-pkl': 'briefcase',
    ujian: 'book-open-check',
    'hasil-ujian': 'bar-chart3',
    leger: 'table-properties',
    'leger-nilai': 'table-properties',
    spmb: 'file-plus',
    'spmb-cms': 'panels',
    beasiswa: 'award',
    tagihan: 'credit-card',
    laporan: 'chart-no-axes',
    'rapor-wali': 'graduation-cap',
    'rapor-pkl': 'briefcase',
    'rapor-pesantren': 'book-open',
    rapor: 'graduation-cap',
    presensi: 'clipboard-check',
    'rekap-absensi': 'user-round-check',
    'input-nilai-ekstra': 'badge-check',
    'sertifikat-pkl': 'award',
    'rekap-sholat': 'moon',
    pengaturan: 'sliders-horizontal',
    'pengaturan-akun': 'settings',
    'formulir-spmb': 'file-text',
    'tagihan-sekolah': 'wallet-cards',
};

const groupIconNames = {
    'Data Master': 'database',
    'Data Guru': 'folder-open',
    'Data Siswa': 'users-round',
    'Akademik & Ujian': 'graduation-cap',
    'Kurikulum & Jadwal': 'calendar-days',
    'SPMB & PPDB': 'file-stack',
    'Laporan & Pengaturan': 'scroll',
    Bimbingan: 'heart-handshake',
    'Bimbingan Konseling': 'heart-handshake',
    Ekstrakurikuler: 'trophy',
    'Praktik Kerja Lapangan': 'briefcase-business',
    Kepesantrenan: 'church',
};

function NavigationIcon({ name, className = 'h-5 w-5' }) {
    const shared = {
        viewBox: '0 0 24 24',
        fill: 'none',
        stroke: 'currentColor',
        strokeWidth: 1.8,
        strokeLinecap: 'round',
        strokeLinejoin: 'round',
        className,
        'aria-hidden': true,
    };

    switch (name) {
        case 'layout-grid':
            return <svg {...shared}><rect x="3" y="3" width="8" height="8" rx="1" /><rect x="13" y="3" width="8" height="5" rx="1" /><rect x="13" y="10" width="8" height="11" rx="1" /><rect x="3" y="13" width="8" height="8" rx="1" /></svg>;
        case 'calendar-days':
            return <svg {...shared}><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M16 3v4M8 3v4M3 10h18M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01M16 17h.01" /></svg>;
        case 'layers':
            return <svg {...shared}><path d="m12 3 9 5-9 5-9-5 9-5Z" /><path d="m3 12 9 5 9-5M3 16l9 5 9-5" /></svg>;
        case 'book-open':
            return <svg {...shared}><path d="M12 7v14M3 18V5a1 1 0 0 1 1-1h4a4 4 0 0 1 4 4 4 4 0 0 1 4-4h4a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-4a4 4 0 0 0-4 2 4 4 0 0 0-4-2H4a1 1 0 0 1-1-1Z" /></svg>;
        case 'users':
            return <svg {...shared}><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" /></svg>;
        case 'clipboard-list':
            return <svg {...shared}><rect x="5" y="4" width="14" height="17" rx="2" /><path d="M9 4.5V3h6v1.5M9 10h6M9 14h6M9 18h3" /><path d="M7 10h.01M7 14h.01M7 18h.01" /></svg>;
        case 'notebook-pen':
            return <svg {...shared}><path d="M4 4h13a2 2 0 0 1 2 2v8M4 4v16h9M8 8h7M8 12h5M4 8H2M4 12H2M4 16H2" /><path d="m16 20 4.5-4.5a1.4 1.4 0 0 0-2-2L14 18l-.5 3 2.5-1Z" /></svg>;
        case 'school':
            return <svg {...shared}><path d="m3 9 9-6 9 6-9 6-9-6Z" /><path d="M7 12v5c3 2.5 7 2.5 10 0v-5M21 9v7" /></svg>;
        case 'clipboard-check':
            return <svg {...shared}><rect x="5" y="5" width="14" height="16" rx="2" /><path d="M9 5V3h6v2M8 12l2.5 2.5L16 9" /></svg>;
        case 'pen-square':
            return <svg {...shared}><path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" /><path d="m18.5 2.5 3 3L12 15l-4 1 1-4 9.5-9.5Z" /></svg>;
        case 'briefcase':
            return <svg {...shared}><rect x="3" y="7" width="18" height="14" rx="2" /><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2" /></svg>;
        case 'book-open-check':
            return <svg {...shared}><path d="M12 7v14M3 18V5a1 1 0 0 1 1-1h4a4 4 0 0 1 4 4M21 12V5a1 1 0 0 0-1-1h-4a4 4 0 0 0-4 4M3 18a4 4 0 0 1 4-2h3M21 16a4 4 0 0 0-4-2h-2" /><path d="m16 19 2 2 4-4" /></svg>;
        case 'bar-chart3':
            return <svg {...shared}><path d="M3 3v18h18M18 17V9M13 17V5M8 17v-3" /></svg>;
        case 'file-plus':
            return <svg {...shared}><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M12 12v6M9 15h6" /></svg>;
        case 'panels':
            return <svg {...shared}><rect x="3" y="3" width="18" height="18" rx="2" /><path d="M3 9h18M9 21V9" /></svg>;
        case 'chart-no-axes':
            return <svg {...shared}><path d="M4 19V5M4 19h17M8 15l3-3 3 2 5-6" /></svg>;
        case 'graduation-cap':
            return <svg {...shared}><path d="m2 10 10-5 10 5-10 5-10-5Z" /><path d="M6 12v5c4 3 8 3 12 0v-5M22 10v6" /></svg>;
        case 'user-round-check':
            return <svg {...shared}><circle cx="10" cy="8" r="4" /><path d="M3 21v-2a7 7 0 0 1 12-4.9M16 19l2 2 4-4" /></svg>;
        case 'badge-check':
            return <svg {...shared}><path d="M12 3 15 5l4-.2.2 4L21 12l-1.8 3.2-.2 4-4-.2L12 21l-3-2-4 .2-.2-4L3 12l1.8-3.2.2-4 4 .2 3-2Z" /><path d="m9 12 2 2 4-4" /></svg>;
        case 'moon':
            return <svg {...shared}><path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z" /></svg>;
        case 'sliders-horizontal':
            return <svg {...shared}><path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M2 14h4M10 8h4M18 16h4" /></svg>;
        case 'settings':
            return <svg {...shared}><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z" /><path d="m19.4 15 .1.1 1.1.9-1 1.8-1.4-.5a8 8 0 0 1-1.5.9l-.2 1.5h-2.1l-.4-1.4a8 8 0 0 1-1.8 0l-.4 1.4H9.7l-.2-1.5a8 8 0 0 1-1.5-.9l-1.4.5-1-1.8 1.1-.9a8 8 0 0 1-.2-1.8l-1.3-.7.7-2 1.5.1a8 8 0 0 1 1.2-1.3l-.2-1.5 2-.8.8 1.3a8 8 0 0 1 1.8-.2l.7-1.3 2 .7-.1 1.5a8 8 0 0 1 1.3 1.2l1.5-.2.8 2-1.3.8a8 8 0 0 1-.3 1.8Z" /></svg>;
        case 'log-out':
            return <svg {...shared}><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" /></svg>;
        case 'file-text':
            return <svg {...shared}><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h8" /></svg>;
        case 'wallet-cards':
            return <svg {...shared}><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M7 5V3h12v2M3 10h18M16 15h2" /></svg>;
        case 'database':
            return <svg {...shared}><ellipse cx="12" cy="5" rx="8" ry="3" /><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3" /></svg>;
        case 'folder-open':
            return <svg {...shared}><path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v1M3 7l-1 11a2 2 0 0 0 2 2h15a2 2 0 0 0 2-2l1-8H5a2 2 0 0 0-2 2" /></svg>;
        case 'users-round':
            return <svg {...shared}><circle cx="9" cy="8" r="4" /><path d="M3 21v-2a6 6 0 0 1 12 0v2M16 4.5a4 4 0 0 1 0 7.5M18 15a5 5 0 0 1 3 4v2" /></svg>;
        case 'file-stack':
            return <svg {...shared}><path d="M8 2h8l5 5v13a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2ZM16 2v6h5M3 6v14a2 2 0 0 0 2 2M10 13h7M10 17h7" /></svg>;
        case 'scroll':
            return <svg {...shared}><path d="M8 21h12a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H7a3 3 0 0 0-3 3v12a3 3 0 0 0 3 3h1ZM8 21V6a3 3 0 0 0-6 0 2 2 0 0 0 2 2h3" /><path d="M12 8h6M12 12h6" /></svg>;
        case 'heart-handshake':
            return <svg {...shared}><path d="M20.8 8.6a5 5 0 0 0-8.8-3.3 5 5 0 0 0-8.8 3.3c0 5 8.8 10.4 8.8 10.4s2-1.2 4-3" /><path d="m14 14 2-2a2 2 0 0 1 3 0l2 2-4 4-3-1-3 1-3-3 3-3a2 2 0 0 1 3 0" /></svg>;
        case 'trophy':
            return <svg {...shared}><path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4ZM7 6H4v2a4 4 0 0 0 4 4M17 6h3v2a4 4 0 0 1-4 4" /></svg>;
        case 'briefcase-business':
            return <svg {...shared}><rect x="3" y="7" width="18" height="14" rx="2" /><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2M12 17h.01" /></svg>;
        case 'church':
            return <svg {...shared}><path d="M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6M12 2v3M10 3h4" /></svg>;
        case 'table-properties':
            return <svg {...shared}><rect x="3" y="4" width="18" height="16" rx="2" /><path d="M3 10h18M9 4v16M15 10v10M3 15h18" /></svg>;
        case 'award':
            return <svg {...shared}><circle cx="12" cy="8" r="6" /><path d="m8.2 13-1.2 8 5-3 5 3-1.2-8" /></svg>;
        case 'credit-card':
            return <svg {...shared}><rect x="2.5" y="5" width="19" height="14" rx="2" /><path d="M2.5 10h19M7 15h3" /></svg>;
        default:
            return <svg {...shared}><circle cx="12" cy="12" r="8" /><path d="M12 8v8M8 12h8" /></svg>;
    }
}

function getNavigationIconName(item) {
    if (item.id === 'ujian' && item.label.toLowerCase().includes('monitoring')) {
        return 'bar-chart3';
    }

    return iconNames[item.id] ?? 'grid';
}

export default function DashboardSidebar({
    navigation = [],
    isNavigationOpen,
    isSidebarCollapsed,
    onClose,
}) {
    const { auth = {} } = usePage().props;
    const user = auth.user ?? {};
    const userName = user.name ?? 'Pengguna';
    const accountItem = navigation.find((item) => item.id === 'pengaturan-akun');
    const visibleNavigation = navigation.filter((item) => item.id !== 'pengaturan-akun');
    const navigationGroups = useMemo(() => {
        const groupsByKey = new Map();
        let currentSectionTitle = 'Navigasi utama';

        return visibleNavigation.reduce((groups, item) => {
            currentSectionTitle = item.sectionTitle ?? currentSectionTitle;
            const key = currentSectionTitle
                .toLocaleLowerCase('id-ID')
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-|-$/g, '');
            let group = groupsByKey.get(key);

            if (!group) {
                group = {
                    title: currentSectionTitle,
                    items: [],
                };
                groupsByKey.set(key, group);
                groups.push(group);
            }

            group.items.push(item);

            return groups;
        }, []);
    }, [visibleNavigation]);
    const activeGroupTitle = navigationGroups.find((group) =>
        group.items.some((item) => item.active),
    )?.title ?? null;
    const [expandedGroupTitles, setExpandedGroupTitles] = useState(() => new Set(
        activeGroupTitle ? [activeGroupTitle] : [],
    ));
    const [tooltip, setTooltip] = useState(null);
    const tooltipDismissTimeout = useRef(null);

    const cancelTooltipDismiss = () => {
        if (tooltipDismissTimeout.current) {
            window.clearTimeout(tooltipDismissTimeout.current);
            tooltipDismissTimeout.current = null;
        }
    };

    const scheduleTooltipDismiss = () => {
        cancelTooltipDismiss();
        tooltipDismissTimeout.current = window.setTimeout(() => {
            setTooltip(null);
            tooltipDismissTimeout.current = null;
        }, 250);
    };

    useEffect(() => {
        if (activeGroupTitle) {
            setExpandedGroupTitles((currentTitles) => new Set([...currentTitles, activeGroupTitle]));
        }
    }, [activeGroupTitle]);

    useEffect(() => () => {
        if (tooltipDismissTimeout.current) {
            window.clearTimeout(tooltipDismissTimeout.current);
        }
    }, []);

    const showTooltip = (event, item) => {
        if (!isSidebarCollapsed || !window.matchMedia('(min-width: 1024px)').matches) {
            return;
        }

        cancelTooltipDismiss();
        const bounds = event.currentTarget.getBoundingClientRect();
        setTooltip({
            id: item.id,
            label: item.label,
            badge: item.badge,
            children: item.children ?? [],
            top: Math.min(Math.max(bounds.top + bounds.height / 2, 24), window.innerHeight - 24),
            left: bounds.right + 8,
        });
    };

    const showGroupFlyout = (event, group) => {
        if (!isSidebarCollapsed || !window.matchMedia('(min-width: 1024px)').matches) {
            return;
        }

        cancelTooltipDismiss();
        const bounds = event.currentTarget.getBoundingClientRect();
        const flyoutHeight = Math.min(48 + group.items.length * 44, window.innerHeight - 32);
        setTooltip({
            id: `group-${group.title}`,
            label: group.title,
            children: group.items,
            flyout: true,
            top: Math.min(Math.max(bounds.top, 16), Math.max(16, window.innerHeight - flyoutHeight - 16)),
            left: bounds.right + 8,
        });
    };

    const renderNavigationItem = (item) => {
        const isActive = Boolean(item.active);
        const isAccountItem = item.id === 'pengaturan-akun';
        const iconName = getNavigationIconName(item);
        const className = `group/item relative flex min-h-11 items-center gap-3 rounded-2xl px-3 py-2.5 text-sm transition-all duration-150 active:scale-95 lg:justify-start ${
            isActive
                ? 'bg-blue-700 font-semibold text-white shadow-sm shadow-black/20'
                : 'font-medium text-white/75 hover:bg-white/10 hover:text-white'
        } ${isSidebarCollapsed ? 'lg:justify-center lg:px-0 lg:rounded-full' : ''}`;
        const content = (
            <>
                <span className={`relative flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition-colors ${
                    isActive ? 'bg-white/15 text-brand-gold' : 'text-white/75 group-hover/item:text-brand-gold'
                }`}>
                    <NavigationIcon name={iconName} />
                    {item.badge && isSidebarCollapsed && (
                        <span className="absolute right-0.5 top-0.5 hidden h-2 w-2 rounded-full bg-brand-gold ring-2 ring-[#16336B] lg:block" />
                    )}
                </span>
                <span className={`min-w-0 flex-1 overflow-hidden whitespace-nowrap transition-[opacity,transform] duration-200 delay-75 ${
                    isSidebarCollapsed ? 'lg:pointer-events-none lg:absolute lg:-translate-x-2 lg:opacity-0' : 'lg:translate-x-0 lg:opacity-100'
                }`}>
                    {item.label}
                </span>
                {item.badge && (
                    <span className={`ml-auto max-w-24 shrink-0 truncate rounded-full px-2 py-0.5 text-[10px] font-semibold transition-[opacity,transform] duration-200 delay-75 ${
                        isActive ? 'bg-white/15 text-white' : 'bg-white/10 text-brand-gold'
                    } ${isSidebarCollapsed ? 'lg:pointer-events-none lg:absolute lg:opacity-0' : 'lg:opacity-100'}`}>
                        {item.badge}
                    </span>
                )}
            </>
        );
        const linkProps = {
            href: item.href,
            onClick: onClose,
            onMouseEnter: (event) => showTooltip(event, item),
            onMouseLeave: scheduleTooltipDismiss,
            onFocus: (event) => showTooltip(event, item),
            onBlur: scheduleTooltipDismiss,
            'aria-current': isActive ? (item.isRoute ? 'page' : 'location') : undefined,
            'aria-label': isSidebarCollapsed ? item.label : undefined,
            className,
        };

        if (isAccountItem) {
            return (
                <Link
                    key={item.id}
                    {...linkProps}
                    href={route('profile.edit')}
                    prefetch
                >
                    {content}
                </Link>
            );
        }

        if (item.isRoute) {
            return (
                <Link key={item.id} {...linkProps} prefetch>
                    {content}
                </Link>
            );
        }

        return <a key={item.id} {...linkProps}>{content}</a>;
    };

    const renderCollapsedNavigation = () => (
        <nav className="flex flex-col items-center gap-1.5 py-2" aria-label="Navigasi dasbor">
            {navigationGroups.map((group) => {
                if (group.title === 'Utama' || group.items.length === 1) {
                    return (
                        <div key={group.items[0].id} className="flex min-h-11 w-11 shrink-0 items-center justify-center">
                            {group.items.map((item) => renderNavigationItem(item))}
                        </div>
                    );
                }

                return (
                    <button
                        key={`group-${group.title}`}
                        type="button"
                        aria-label={group.title}
                        aria-expanded={tooltip?.id === `group-${group.title}`}
                        onClick={(event) => {
                            if (tooltip?.id === `group-${group.title}`) {
                                cancelTooltipDismiss();
                                setTooltip(null);
                            } else {
                                showGroupFlyout(event, group);
                            }
                        }}
                        onMouseEnter={(event) => showGroupFlyout(event, group)}
                        onMouseLeave={scheduleTooltipDismiss}
                        onFocus={(event) => showGroupFlyout(event, group)}
                        onBlur={scheduleTooltipDismiss}
                        className="group/item relative flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-white/75 transition-colors hover:bg-white/10 hover:text-brand-gold active:scale-95"
                    >
                        <NavigationIcon name={groupIconNames[group.title] ?? 'layers'} />
                    </button>
                );
            })}
        </nav>
    );

    const renderExpandedNavigation = () => (
        <nav className="flex flex-col gap-2" aria-label="Navigasi dasbor">
            {navigationGroups.map((group) => {
                const isOpen = expandedGroupTitles.has(group.title);
                const isMainGroup = group.title === 'Utama';

                if (isMainGroup) {
                    return (
                        <div key={group.title}>
                            <p className="mb-1 overflow-hidden whitespace-nowrap px-3 text-xs font-semibold uppercase tracking-wider text-white/50">
                                {group.title}
                            </p>
                            {group.items.map((item) => renderNavigationItem(item))}
                        </div>
                    );
                }

                return (
                    <section key={group.title} className="border-b border-white/10 pb-2 last:border-b-0">
                        <button
                            type="button"
                            aria-expanded={isOpen}
                            onClick={() => setExpandedGroupTitles((currentTitles) => {
                                const nextTitles = new Set(currentTitles);

                                if (nextTitles.has(group.title)) {
                                    nextTitles.delete(group.title);
                                } else {
                                    nextTitles.add(group.title);
                                }

                                return nextTitles;
                            })}
                            className="flex min-h-11 w-full items-center justify-between gap-3 rounded-xl px-3 text-left text-xs font-bold uppercase tracking-wider text-brand-gold transition hover:bg-white/10"
                        >
                            <span className="min-w-0 overflow-hidden whitespace-nowrap transition-[opacity,transform] duration-200 delay-75">
                                {group.title}
                            </span>
                            <svg
                                viewBox="0 0 20 20"
                                fill="currentColor"
                                className={`h-4 w-4 shrink-0 transition-transform duration-200 ${isOpen ? 'rotate-180' : ''}`}
                                aria-hidden="true"
                            >
                                <path fillRule="evenodd" d="M5.293 7.293a1 1 0 0 1 1.414 0L10 10.586l3.293-3.293a1 1 0 1 1 1.414 1.414l-4 4a1 1 0 0 1-1.414 0l-4-4a1 1 0 0 1 0-1.414Z" clipRule="evenodd" />
                            </svg>
                        </button>
                        <div className={`grid transition-[grid-template-rows] duration-[250ms] ease-out ${isOpen ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'}`}>
                            <div className="min-h-0 overflow-hidden">
                                <div className="flex flex-col gap-1 pt-1">
                                    {group.items.map((item) => renderNavigationItem(item))}
                                </div>
                            </div>
                        </div>
                    </section>
                );
            })}
        </nav>
    );

    const profileTooltip = {
        id: 'profile',
        label: userName,
        badge: user.email,
    };

    return (
        <aside
            id="dashboard-sidebar"
            aria-label="Menu dasbor"
            className={`print:hidden fixed inset-y-0 left-0 z-50 flex h-screen min-h-0 w-[280px] max-w-[85vw] flex-col overflow-hidden border-r border-white/10 bg-[#16336B] p-4 pb-[env(safe-area-inset-bottom)] text-white shadow-xl shadow-brand-navy/10 transition-transform duration-300 ease-[cubic-bezier(0.2,0,0,1)] ${
                isNavigationOpen ? 'translate-x-0' : '-translate-x-full pointer-events-none'
            } lg:sticky lg:top-16 lg:h-[calc(100vh-4rem)] lg:max-w-none lg:translate-x-0 lg:pointer-events-auto lg:transition-[width] lg:duration-300 lg:ease-[cubic-bezier(0.2,0,0,1)] ${
                isSidebarCollapsed
                    ? 'lg:w-[68px] lg:p-2'
                    : 'lg:w-[260px] lg:p-4'
            }`}
        >
            <div className={`mb-2 flex min-h-11 shrink-0 items-center justify-between gap-3 ${isSidebarCollapsed ? 'lg:justify-center' : ''}`}>
                <Link
                    href="/"
                    prefetch
                    className="flex min-w-0 items-center gap-3 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-gold"
                    aria-label="YAPESDAI, beranda"
                    onClick={onClose}
                >
                    <img
                        src="/yapesdai.png"
                        alt=""
                        className={`shrink-0 rounded-full border border-white/25 bg-white object-contain p-1 ${
                            isSidebarCollapsed ? 'h-11 w-11' : 'h-12 w-12'
                        }`}
                    />
                    <span className={`min-w-0 overflow-hidden whitespace-nowrap transition-[opacity,transform] duration-200 delay-75 ${
                        isSidebarCollapsed ? 'lg:pointer-events-none lg:absolute lg:-translate-x-2 lg:opacity-0' : 'lg:translate-x-0 lg:opacity-100'
                    }`}>
                        <span className="block text-[13px] font-bold leading-4 text-white">YAPESDAI</span>
                        <span className="block text-xs text-brand-gold">Yayasan Pengembangan Sumberdaya Insani</span>
                    </span>
                </Link>
                <button
                    type="button"
                    aria-label="Tutup menu navigasi"
                    onClick={onClose}
                    className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-white transition hover:bg-white/10 lg:hidden"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" className="h-5 w-5" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
            </div>

            <div className="min-h-0 flex-1 overflow-y-auto overflow-x-hidden overscroll-contain no-scrollbar">
                <div className={`hidden ${isSidebarCollapsed ? 'lg:block' : 'lg:hidden'}`}>
                    {renderCollapsedNavigation()}
                </div>
                <div className={`block ${isSidebarCollapsed ? 'lg:hidden' : 'lg:block'}`}>
                    {renderExpandedNavigation()}
                </div>
            </div>

            <div className={`shrink-0 border-t border-white/10 pt-2 pb-3 ${isSidebarCollapsed ? 'flex flex-col gap-1.5 lg:items-center' : 'flex flex-col gap-1.5'}`}>
                {accountItem && renderNavigationItem(accountItem)}
                <Link
                    href={route('logout')}
                    method="post"
                    as="button"
                    onClick={onClose}
                    onMouseEnter={(event) => showTooltip(event, { id: 'logout', label: 'Keluar' })}
                    onMouseLeave={scheduleTooltipDismiss}
                    onFocus={(event) => showTooltip(event, { id: 'logout', label: 'Keluar' })}
                    onBlur={scheduleTooltipDismiss}
                    aria-label="Keluar"
                    className={`group/item relative flex min-h-11 w-full items-center gap-3 rounded-2xl px-3 py-2.5 text-left text-sm font-semibold text-rose-200 transition duration-150 hover:bg-rose-500/15 hover:text-rose-100 active:scale-95 ${
                        isSidebarCollapsed ? 'lg:justify-center lg:px-0' : ''
                    }`}
                >
                    <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-rose-200 transition-colors group-hover/item:text-rose-100">
                        <NavigationIcon name="log-out" />
                    </span>
                    <span className={`overflow-hidden whitespace-nowrap transition-[opacity,transform] duration-200 delay-75 ${
                        isSidebarCollapsed ? 'lg:pointer-events-none lg:absolute lg:-translate-x-2 lg:opacity-0' : 'lg:translate-x-0 lg:opacity-100'
                    }`}>
                        Keluar
                    </span>
                </Link>

                <Link
                    href={route('profile.edit')}
                    prefetch
                    aria-label={`Profil ${userName}`}
                    className={`group/item flex min-h-11 items-center gap-3 rounded-xl px-2 py-1.5 text-left transition-colors hover:bg-white/10 ${isSidebarCollapsed ? 'lg:justify-center' : ''}`}
                    onMouseEnter={(event) => showTooltip(event, profileTooltip)}
                    onMouseLeave={scheduleTooltipDismiss}
                    onFocus={(event) => showTooltip(event, profileTooltip)}
                    onBlur={scheduleTooltipDismiss}
                >
                    {user.avatar ? (
                        <img src={user.avatar} alt="" className="h-9 w-9 shrink-0 rounded-full border border-white/20 object-cover" />
                    ) : (
                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/10 text-xs font-bold text-brand-gold">
                            {userName.charAt(0).toUpperCase()}
                        </span>
                    )}
                    <span className={`min-w-0 overflow-hidden whitespace-nowrap transition-[opacity,transform] duration-200 delay-75 ${
                        isSidebarCollapsed ? 'lg:pointer-events-none lg:absolute lg:-translate-x-2 lg:opacity-0' : 'lg:translate-x-0 lg:opacity-100'
                    }`}>
                        <span className="block truncate text-xs font-semibold text-white">{userName}</span>
                        <span className="block truncate text-[10px] text-white/60">{user.email ?? ''}</span>
                    </span>
                </Link>
            </div>

            {isSidebarCollapsed && tooltip && typeof document !== 'undefined' && createPortal(
                <div
                    role={tooltip.flyout ? 'menu' : 'tooltip'}
                    onMouseEnter={cancelTooltipDismiss}
                    onMouseLeave={scheduleTooltipDismiss}
                    onFocus={cancelTooltipDismiss}
                    onBlur={scheduleTooltipDismiss}
                    className={`fixed z-[70] ${
                        tooltip.flyout
                            ? 'animate-dashboard-flyout-enter max-h-[calc(100vh_-_2rem)] w-60 overflow-y-auto rounded-2xl border border-white/10 bg-slate-900/95 p-2 text-white shadow-xl backdrop-blur-md'
                            : 'animate-dashboard-tooltip-enter -translate-y-1/2 whitespace-nowrap rounded-full bg-slate-900/95 px-3.5 py-1.5 text-xs font-medium text-white shadow-lg'
                    }`}
                    style={{ left: tooltip.left, top: tooltip.top }}
                >
                    {tooltip.flyout ? (
                        <>
                            <p className="px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-white/50">{tooltip.label}</p>
                            <div className="flex flex-col gap-1">
                                {tooltip.children.map((child) => (
                                    <Link
                                        key={child.id}
                                        href={child.href}
                                        prefetch
                                        role="menuitem"
                                        aria-current={child.active ? 'page' : undefined}
                                        onClick={() => {
                                            cancelTooltipDismiss();
                                            setTooltip(null);
                                            onClose?.();
                                        }}
                                        onFocus={cancelTooltipDismiss}
                                        onBlur={scheduleTooltipDismiss}
                                        className={`flex min-h-10 items-center gap-2 rounded-xl px-3 py-2 text-xs font-medium transition-colors ${
                                            child.active ? 'bg-white/15 text-white' : 'text-white/75 hover:bg-white/10 hover:text-white'
                                        }`}
                                    >
                                        <NavigationIcon name={getNavigationIconName(child)} className="h-4 w-4 shrink-0" />
                                        <span className="min-w-0 flex-1 truncate">{child.label}</span>
                                        {child.badge && <span className="max-w-16 truncate text-[10px] text-brand-gold">{child.badge}</span>}
                                    </Link>
                                ))}
                            </div>
                        </>
                    ) : (
                        <>
                            <span>{tooltip.label}</span>
                            {tooltip.badge && <span className="text-[10px] font-medium text-white/70">{tooltip.badge}</span>}
                        </>
                    )}
                </div>,
                document.body,
            )}
        </aside>
    );
}
