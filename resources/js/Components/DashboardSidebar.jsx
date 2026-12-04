import { Link, usePage } from '@inertiajs/react';
import { createPortal } from 'react-dom';
import { useEffect, useMemo, useRef, useState } from 'react';

const iconNames = {
    dashboard: 'dashboard',
    'tahun-ajaran': 'calendar',
    kelas: 'grid',
    'mata-pelajaran': 'book',
    guru: 'users',
    'penugasan-rapor': 'clipboard',
    kepesantrenan: 'book',
    'tugas-mengajar': 'clipboard',
    siswa: 'users',
    jadwal: 'calendar',
    nilai: 'chart',
    'nilai-pesantren': 'book',
    'nilai-pkl': 'chart',
    ujian: 'document',
    'hasil-ujian': 'chart',
    spmb: 'document',
    'spmb-cms': 'layers',
    beasiswa: 'award',
    tagihan: 'credit-card',
    laporan: 'chart',
    'rapor-wali': 'document',
    'rapor-pkl': 'document',
    'rapor-pesantren': 'document',
    rapor: 'document',
    presensi: 'calendar',
    'rekap-absensi': 'calendar',
    'input-nilai-ekstra': 'star',
    'sertifikat-pkl': 'award',
    'rekap-sholat': 'star',
    pengaturan: 'settings',
    'pengaturan-akun': 'settings',
    'formulir-spmb': 'document',
    'tagihan-sekolah': 'credit-card',
};

const groupIconNames = {
    'Data Master': 'grid',
    'Data Guru': 'users',
    'Data Siswa': 'users',
    'Akademik & Ujian': 'calendar',
    'SPMB & PPDB': 'document',
    'Laporan & Pengaturan': 'document',
    'Bimbingan Konseling': 'book',
    Ekstrakurikuler: 'star',
    'Praktik Kerja Lapangan': 'award',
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
        case 'dashboard':
            return <svg {...shared}><rect x="3" y="3" width="8" height="8" rx="2" /><rect x="13" y="3" width="8" height="5" rx="2" /><rect x="13" y="10" width="8" height="11" rx="2" /><rect x="3" y="13" width="8" height="8" rx="2" /></svg>;
        case 'calendar':
            return <svg {...shared}><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M16 3v4M8 3v4M3 10h18" /></svg>;
        case 'grid':
            return <svg {...shared}><rect x="3" y="3" width="8" height="8" rx="2" /><rect x="13" y="3" width="8" height="8" rx="2" /><rect x="3" y="13" width="8" height="8" rx="2" /><rect x="13" y="13" width="8" height="8" rx="2" /></svg>;
        case 'book':
            return <svg {...shared}><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22z" /><path d="M4 5.5v14A2.5 2.5 0 0 1 6.5 17H20M8 7h8M8 11h7" /></svg>;
        case 'users':
            return <svg {...shared}><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" /></svg>;
        case 'clipboard':
            return <svg {...shared}><rect x="5" y="5" width="14" height="16" rx="2" /><path d="M9 5V3h6v2M8 10h8M8 14h8M8 18h5" /></svg>;
        case 'chart':
            return <svg {...shared}><path d="M4 19V5M4 19h17M8 15l4-4 3 2 5-6" /><path d="M16 7h4v4" /></svg>;
        case 'document':
            return <svg {...shared}><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" /><path d="M14 2v6h6M8 13h8M8 17h8" /></svg>;
        case 'layers':
            return <svg {...shared}><path d="m12 3 9 5-9 5-9-5 9-5Z" /><path d="m3 12 9 5 9-5M3 16l9 5 9-5" /></svg>;
        case 'award':
            return <svg {...shared}><circle cx="12" cy="8" r="6" /><path d="m8.2 13-1.2 8 5-3 5 3-1.2-8" /></svg>;
        case 'credit-card':
            return <svg {...shared}><rect x="2.5" y="5" width="19" height="14" rx="2" /><path d="M2.5 10h19M7 15h3" /></svg>;
        case 'star':
            return <svg {...shared}><path d="m12 3 2.7 5.5 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z" /></svg>;
        case 'settings':
            return <svg {...shared}><path d="M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Z" /><path d="m19.4 15 .1.1 1.1.9-1 1.8-1.4-.5a8 8 0 0 1-1.5.9l-.2 1.5h-2.1l-.4-1.4a8 8 0 0 1-1.8 0l-.4 1.4H9.7l-.2-1.5a8 8 0 0 1-1.5-.9l-1.4.5-1-1.8 1.1-.9a8 8 0 0 1-.2-1.8l-1.3-.7.7-2 1.5.1a8 8 0 0 1 1.2-1.3l-.2-1.5 2-.8.8 1.3a8 8 0 0 1 1.8-.2l.7-1.3 2 .7-.1 1.5a8 8 0 0 1 1.3 1.2l1.5-.2.8 2-1.3.8a8 8 0 0 1-.3 1.8Z" /></svg>;
        case 'logout':
            return <svg {...shared}><path d="M10 17l5-5-5-5M15 12H3" /><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" /></svg>;
        default:
            return <svg {...shared}><circle cx="12" cy="12" r="8" /><path d="M12 8v8M8 12h8" /></svg>;
    }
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
    const navigationGroups = useMemo(() => visibleNavigation.reduce((groups, item) => {
        const currentGroup = groups[groups.length - 1];

        if (item.sectionTitle || !currentGroup) {
            groups.push({
                title: item.sectionTitle ?? 'Navigasi utama',
                items: [item],
            });
        } else {
            currentGroup.items.push(item);
        }

        return groups;
    }, []), [visibleNavigation]);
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
        const iconName = iconNames[item.id] ?? 'grid';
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
        <nav className="flex flex-col gap-1" aria-label="Navigasi dasbor">
            {navigationGroups.flatMap((group) => [
                ...(group.title === 'Utama' ? [] : [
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
                        className="group/item relative flex min-h-11 items-center justify-center rounded-full text-white/75 transition-colors hover:bg-white/10 hover:text-brand-gold active:scale-95"
                    >
                        <NavigationIcon name={groupIconNames[group.title] ?? 'layers'} />
                    </button>,
                ]),
                ...group.items.map((item) => (
                    <div key={item.id}>{renderNavigationItem(item)}</div>
                )),
            ])}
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
            className={`print:hidden fixed inset-y-0 left-0 z-50 flex h-screen w-[280px] max-w-[85vw] flex-col border-r border-white/10 bg-[#16336B] p-4 pb-[env(safe-area-inset-bottom)] text-white shadow-xl shadow-brand-navy/10 transition-transform duration-300 ease-[cubic-bezier(0.2,0,0,1)] ${
                isNavigationOpen ? 'translate-x-0' : '-translate-x-full pointer-events-none'
            } lg:sticky lg:top-16 lg:h-[calc(100vh-4rem)] lg:max-w-none lg:translate-x-0 lg:pointer-events-auto lg:transition-[width] lg:duration-300 lg:ease-[cubic-bezier(0.2,0,0,1)] ${
                isSidebarCollapsed
                    ? 'lg:w-[68px] lg:overflow-visible lg:p-2'
                    : 'lg:w-[260px] lg:overflow-y-auto lg:overflow-x-hidden lg:p-4'
            }`}
        >
            <div className={`mb-5 flex min-h-11 items-center justify-between gap-3 ${isSidebarCollapsed ? 'lg:justify-center' : ''}`}>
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
                        className="h-10 w-10 shrink-0 rounded-full border border-white/25 bg-white object-contain p-1"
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

            <div className="min-h-0 flex-1 overflow-y-auto overflow-x-hidden lg:overflow-visible">
                <div className={`hidden ${isSidebarCollapsed ? 'lg:block' : 'lg:hidden'}`}>
                    {renderCollapsedNavigation()}
                </div>
                <div className={`block ${isSidebarCollapsed ? 'lg:hidden' : 'lg:block'}`}>
                    {renderExpandedNavigation()}
                </div>
            </div>

            <div className={`mt-4 flex flex-col gap-1 border-t border-white/10 pt-3 ${isSidebarCollapsed ? 'lg:items-center lg:gap-1' : ''}`}>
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
                        <NavigationIcon name="logout" />
                    </span>
                    <span className={`overflow-hidden whitespace-nowrap transition-[opacity,transform] duration-200 delay-75 ${
                        isSidebarCollapsed ? 'lg:pointer-events-none lg:absolute lg:-translate-x-2 lg:opacity-0' : 'lg:translate-x-0 lg:opacity-100'
                    }`}>
                        Keluar
                    </span>
                </Link>

                <div
                    className={`mt-1 flex min-h-11 items-center gap-3 rounded-xl px-2 py-1.5 ${isSidebarCollapsed ? 'lg:justify-center' : ''}`}
                    onMouseEnter={(event) => showTooltip(event, profileTooltip)}
                    onMouseLeave={scheduleTooltipDismiss}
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
                </div>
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
                                        <NavigationIcon name={iconNames[child.id] ?? 'grid'} className="h-4 w-4 shrink-0" />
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
