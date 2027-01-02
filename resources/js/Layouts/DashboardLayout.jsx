import { Link, usePage } from '@inertiajs/react';
import { createPortal } from 'react-dom';
import Dropdown from '@/Components/Dropdown';
import DashboardSidebar, { getNavigationIconName, NavigationIcon } from '@/Components/DashboardSidebar';
import formatDashboardUserName from '@/Components/formatDashboardUserName';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import { createContext, useCallback, useContext, useEffect, useLayoutEffect, useRef, useState } from 'react';

const SIDEBAR_PREFERENCE_KEY = 'siakad.dashboard.sidebar.collapsed.v2';
const SIDEBAR_AUTO_HIDE_KEY = 'siakad.dashboard.sidebar.auto-hide.v1';
const MOBILE_SHORTCUT_IDS = {
    admin: ['dashboard', 'guru', 'siswa', 'jadwal'],
    guru: ['dashboard', 'jadwal', 'nilai', 'rapor-wali'],
    siswa: ['dashboard', 'jadwal', 'presensi', 'ujian'],
    waka_kesiswaan: ['dashboard', 'rekap-kehadiran', 'guru-piket', 'rapor-wali'],
    waka_kurikulum: ['dashboard', 'tugas-mengajar', 'jadwal', 'timetable-masters'],
    kepala_sekolah: ['dashboard', 'rekap-kehadiran', 'laporan', 'rapor-wali'],
};

const DashboardLayoutContext = createContext(null);

function getMobileNavigationItems(navigationItems, role) {
    const availableItems = navigationItems.filter((item) => item.id !== 'pengaturan-akun');
    const preferredIds = MOBILE_SHORTCUT_IDS[role] ?? MOBILE_SHORTCUT_IDS.guru;
    const preferredItems = preferredIds
        .map((id) => availableItems.find((item) => item.id === id))
        .filter(Boolean);
    const remainingItems = availableItems.filter((item) =>
        !preferredItems.some((preferredItem) => preferredItem.id === item.id),
    );

    return [...preferredItems, ...remainingItems].slice(0, 4);
}

function groupNavigationItems(navigationItems) {
    const groupsByTitle = new Map();

    navigationItems.forEach((item) => {
        const title = item.sectionTitle ?? 'Navigasi utama';

        if (!groupsByTitle.has(title)) {
            groupsByTitle.set(title, []);
        }

        groupsByTitle.get(title).push(item);
    });

    return [...groupsByTitle].map(([title, items]) => ({ title, items }));
}

function sameNavigation(previous = [], next = []) {
    return previous.length === next.length && previous.every((item, index) => {
        const nextItem = next[index];

        return item.id === nextItem.id
            && item.label === nextItem.label
            && item.href === nextItem.href
            && item.active === nextItem.active
            && item.sectionTitle === nextItem.sectionTitle
            && item.isRoute === nextItem.isRoute
            && item.badge === nextItem.badge;
    });
}

export function PersistentDashboardLayout({ children }) {
    const [layoutConfig, setLayoutConfig] = useState({
        title: '',
        subtitle: '',
        roleLabel: '',
        navigation: [],
    });
    const updateLayout = useCallback((nextConfig) => {
        setLayoutConfig((previousConfig) => {
            const isUnchanged = previousConfig.title === nextConfig.title
                && previousConfig.subtitle === nextConfig.subtitle
                && previousConfig.roleLabel === nextConfig.roleLabel
                && sameNavigation(previousConfig.navigation, nextConfig.navigation);

            return isUnchanged ? previousConfig : nextConfig;
        });
    }, []);

    return (
        <DashboardLayoutContext.Provider value={updateLayout}>
            <DashboardFrame {...layoutConfig}>{children}</DashboardFrame>
        </DashboardLayoutContext.Provider>
    );
}

// Page wrappers provide their current metadata while this outer frame stays mounted.
export default function DashboardLayout(props) {
    const updateLayout = useContext(DashboardLayoutContext);
    const { children, ...layoutConfig } = props;

    useLayoutEffect(() => {
        updateLayout?.(layoutConfig);
    }, [updateLayout, layoutConfig.title, layoutConfig.subtitle, layoutConfig.roleLabel, layoutConfig.navigation]);

    return updateLayout
        ? children
        : <DashboardFrame {...layoutConfig}>{children}</DashboardFrame>;
}

function DashboardFrame({
    title,
    subtitle,
    roleLabel,
    navigation = [],
    children,
}) {
    const {
        auth = {},
        activeTahunAjaran = null,
        roleCapabilities = {},
    } = usePage().props;
    const activeRoleLabel = Array.isArray(roleCapabilities.role_labels)
        && roleCapabilities.role_labels.length > 0
        ? roleCapabilities.role_labels.join(' · ')
        : roleLabel;
    const user = auth?.user;
    const userName = formatDashboardUserName(user);
    const sidebarPreferenceKey = `${SIDEBAR_PREFERENCE_KEY}.${user?.id ?? 'default'}`;
    const activeItem = navigation.find((item) => item.active)?.id ?? null;
    const canViewRekap = roleCapabilities.can_view_rekap_kehadiran;
    const isCandidate = navigation.some((item) =>
        item.id === 'spmb' && item.label === 'Formulir SPMB',
    );
    const navigationItems = roleNavigationItems(user?.role ?? 'guru', activeItem, {
        ...roleCapabilities,
        canViewRekap,
        canAccessGuruPiket: roleCapabilities.can_access_guru_piket,
        hasGuruPiketSchedule: roleCapabilities.has_guru_piket_schedule,
        hasPklClass: roleCapabilities.has_rapor_pkl,
        isCandidate,
        is_kaprog_kepesantrenan: user?.is_kaprog_kepesantrenan,
        isWaliKelas: roleCapabilities.is_wali_kelas,
        waliKelasName: roleCapabilities.wali_kelas_name,
    });
    const mobileNavigationItems = getMobileNavigationItems(navigationItems, user?.role);
    const mobileShortcutIds = new Set(mobileNavigationItems.map((item) => item.id));
    const mobileMenuGroups = groupNavigationItems(
        navigationItems.filter((item) =>
            item.id !== 'pengaturan-akun' && !mobileShortcutIds.has(item.id),
        ),
    );
    const moduleGroups = groupNavigationItems(navigationItems.filter((item) => item.id !== 'pengaturan-akun'));
    const activeModuleTitle = moduleGroups.find((group) =>
        group.items.some((item) => item.active),
    )?.title ?? moduleGroups[0]?.title ?? null;

    const [isNavigationOpen, setIsNavigationOpen] = useState(false);
    const [activeModule, setActiveModule] = useState(activeModuleTitle);
    const [isTopbarCompact, setIsTopbarCompact] = useState(() =>
        typeof window !== 'undefined' && window.scrollY > 40,
    );
    const [hoveredModuleDropdown, setHoveredModuleDropdown] = useState(null);
    const [isAutoHideEnabled, setIsAutoHideEnabled] = useState(() =>
        typeof window !== 'undefined' && window.localStorage.getItem(SIDEBAR_AUTO_HIDE_KEY) === 'true',
    );
    const [isCommandSearchOpen, setIsCommandSearchOpen] = useState(false);
    const [commandSearch, setCommandSearch] = useState('');
    const desktopCommandSearchRef = useRef(null);
    const mobileCommandSearchRef = useRef(null);
    const moduleDropdownCloseTimeoutRef = useRef(null);
    const [isSidebarCollapsed, setIsSidebarCollapsed] = useState(() => {
        if (typeof window === 'undefined') {
            return true;
        }

        const preference = window.localStorage.getItem(sidebarPreferenceKey);

        return preference === null ? true : preference === 'true';
    });
    const activePageLabel = title ?? navigationItems.find((item) => item.active)?.label ?? 'Dasbor';
    const academicTerm = activeTahunAjaran?.label ?? 'Belum ditetapkan';
    const activeModuleGroup = moduleGroups.find((group) => group.title === activeModule)
        ?? moduleGroups.find((group) => group.title === activeModuleTitle)
        ?? moduleGroups[0];
    const contextualNavigation = activeModuleGroup?.items ?? navigationItems;
    const commandResults = commandSearch.trim()
        ? navigationItems
            .filter((item) => item.id !== 'pengaturan-akun')
            .filter((item) => `${item.label} ${item.sectionTitle ?? ''}`.toLocaleLowerCase('id-ID')
                .includes(commandSearch.trim().toLocaleLowerCase('id-ID')))
            .slice(0, 8)
        : navigationItems
            .filter((item) => item.id !== 'pengaturan-akun')
            .filter((item) => item.active)
            .slice(0, 4);

    const cancelModuleDropdownClose = () => {
        if (moduleDropdownCloseTimeoutRef.current !== null) {
            window.clearTimeout(moduleDropdownCloseTimeoutRef.current);
            moduleDropdownCloseTimeoutRef.current = null;
        }
    };

    const scheduleModuleDropdownClose = () => {
        cancelModuleDropdownClose();
        moduleDropdownCloseTimeoutRef.current = window.setTimeout(() => {
            setHoveredModuleDropdown(null);
            moduleDropdownCloseTimeoutRef.current = null;
        }, 150);
    };

    const openModuleDropdown = (event, group) => {
        if (group.items.length < 2) {
            setHoveredModuleDropdown(null);
            return;
        }

        cancelModuleDropdownClose();
        const bounds = event.currentTarget.getBoundingClientRect();
        const dropdownWidth = 300;
        const top = bounds.bottom + 8;

        setHoveredModuleDropdown({
            title: group.title,
            items: group.items,
            top,
            left: Math.min(Math.max(bounds.left, 12), Math.max(12, window.innerWidth - dropdownWidth - 12)),
            maxHeight: Math.max(120, window.innerHeight - top - 12),
        });
    };

    useEffect(() => {
        window.localStorage.setItem(sidebarPreferenceKey, String(isSidebarCollapsed));
    }, [isSidebarCollapsed, sidebarPreferenceKey]);

    useEffect(() => {
        setActiveModule(activeModuleTitle);
    }, [activeModuleTitle]);

    useEffect(() => {
        window.localStorage.setItem(SIDEBAR_AUTO_HIDE_KEY, String(isAutoHideEnabled));
    }, [isAutoHideEnabled]);

    useEffect(() => {
        let previousScrollY = window.scrollY;
        let latestScrollY = previousScrollY;
        let downwardScrollDistance = 0;
        let animationFrameId = null;

        const updateFromScroll = () => {
            latestScrollY = window.scrollY;

            if (animationFrameId !== null) {
                return;
            }

            animationFrameId = window.requestAnimationFrame(() => {
                animationFrameId = null;
                const scrollY = latestScrollY;
                const scrollDelta = scrollY - previousScrollY;

                if (scrollDelta > 0) {
                    downwardScrollDistance += scrollDelta;
                } else if (scrollDelta < 0) {
                    downwardScrollDistance = 0;
                }

                setIsTopbarCompact((isCompact) => {
                    if (isCompact) {
                        return scrollY > 16;
                    }

                    return scrollY > 40;
                });
                setHoveredModuleDropdown(null);

                if (
                    isAutoHideEnabled
                    && scrollY > 48
                    && downwardScrollDistance > 8
                    && window.matchMedia('(min-width: 1024px)').matches
                ) {
                    setIsSidebarCollapsed(true);
                    downwardScrollDistance = 0;
                }

                previousScrollY = scrollY;
            });
        };

        window.addEventListener('scroll', updateFromScroll, { passive: true });

        return () => {
            window.removeEventListener('scroll', updateFromScroll);

            if (animationFrameId !== null) {
                window.cancelAnimationFrame(animationFrameId);
            }
        };
    }, [isAutoHideEnabled]);

    useEffect(() => () => {
        cancelModuleDropdownClose();
    }, []);

    useEffect(() => {
        if (isCommandSearchOpen) {
            const input = window.matchMedia('(min-width: 1024px)').matches
                ? desktopCommandSearchRef.current
                : mobileCommandSearchRef.current;
            input?.focus();
        }
    }, [isCommandSearchOpen]);

    useEffect(() => {
        const openCommandSearch = (event) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                setIsCommandSearchOpen(true);
            }

            if (event.key === 'Escape') {
                setIsCommandSearchOpen(false);
                cancelModuleDropdownClose();
                setHoveredModuleDropdown(null);
            }
        };

        document.addEventListener('keydown', openCommandSearch);

        return () => document.removeEventListener('keydown', openCommandSearch);
    }, []);

    useEffect(() => {
        if (!isNavigationOpen) {
            return undefined;
        }

        const previousOverflow = document.body.style.overflow;
        const closeOnEscape = (event) => {
            if (event.key === 'Escape') {
                setIsNavigationOpen(false);
            }
        };
        const closeOnDesktopResize = () => {
            if (window.matchMedia('(min-width: 1024px)').matches) {
                setIsNavigationOpen(false);
            }
        };

        document.body.style.overflow = 'hidden';
        document.addEventListener('keydown', closeOnEscape);
        window.addEventListener('resize', closeOnDesktopResize);

        return () => {
            document.body.style.overflow = previousOverflow;
            document.removeEventListener('keydown', closeOnEscape);
            window.removeEventListener('resize', closeOnDesktopResize);
        };
    }, [isNavigationOpen]);

    return (
        <div className="dashboard-theme min-h-[100dvh] bg-[#F4F7FB] font-sans antialiased tracking-tight text-slate-900 print:min-h-0 print:bg-white">
            <header className="sticky top-0 z-30 print:hidden lg:h-32">
                <div
                    className={`relative z-30 mx-auto mt-3 w-[calc(100%-1.5rem)] rounded-2xl border border-slate-200/80 bg-white/90 shadow-sm backdrop-blur-xl transition-all duration-300 ease-out lg:absolute lg:top-3 ${
                        isTopbarCompact
                            ? 'lg:left-1/2 lg:right-auto lg:mx-0 lg:w-fit lg:max-w-[680px] lg:-translate-x-1/2 lg:rounded-full lg:bg-white/95 lg:px-3 lg:py-1.5 lg:shadow-lg'
                            : 'lg:inset-x-0'
                    }`}
                >
                    <div className={`flex min-h-14 items-center justify-between gap-3 px-3 py-2 sm:px-4 ${
                        isTopbarCompact ? 'lg:min-h-10 lg:gap-2 lg:px-0 lg:py-0' : ''
                    }`}>
                        <div className="flex min-w-0 items-center gap-2.5 sm:gap-3">
                            <img
                                src="/yapesdai.png"
                                alt=""
                                className={`h-8 w-8 shrink-0 rounded-full border border-slate-200 bg-white object-contain p-0.5 ${
                                    isTopbarCompact ? 'lg:h-7 lg:w-7' : ''
                                }`}
                            />
                            <div className="min-w-0">
                                <p className={`hidden truncate text-xs font-bold tracking-wide text-[#0F274A] ${isTopbarCompact ? '' : 'lg:block'}`}>YAPESDAI</p>
                                <p className={`hidden truncate text-[10px] text-slate-500 ${isTopbarCompact ? '' : 'lg:block'}`}>Siakad SMK Al Mu'allim</p>
                                <h1
                                    aria-describedby={subtitle ? 'dashboard-page-subtitle' : undefined}
                                    title={activePageLabel}
                                    className="max-w-[42vw] truncate text-sm font-semibold tracking-tight text-[#0F274A] sm:text-base lg:hidden"
                                >
                                    {activePageLabel}
                                </h1>
                                {subtitle && <span id="dashboard-page-subtitle" className="sr-only">{subtitle}</span>}
                            </div>
                        </div>

                        {navigationItems.length > 0 && (
                            <div className={`relative hidden min-w-0 flex-1 lg:block ${
                                isTopbarCompact ? 'lg:max-w-72' : 'lg:max-w-xl'
                            }`}>
                                <label className="flex h-10 items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/80 px-3 text-slate-400 transition focus-within:border-blue-800 focus-within:ring-4 focus-within:ring-blue-800/20">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="h-4 w-4 shrink-0" aria-hidden="true">
                                        <circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" />
                                    </svg>
                                    <input
                                        ref={desktopCommandSearchRef}
                                        type="search"
                                        value={commandSearch}
                                        onChange={(event) => setCommandSearch(event.target.value)}
                                        onFocus={() => setIsCommandSearchOpen(true)}
                                        onKeyDown={(event) => {
                                            if (event.key === 'Escape') {
                                                setIsCommandSearchOpen(false);
                                            }
                                        }}
                                        placeholder="Cari menu..."
                                        aria-label="Cari dan buka menu"
                                        className="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm text-slate-700 outline-none placeholder:text-slate-400 focus:ring-0"
                                    />
                                    <kbd className={`rounded-md border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-medium text-slate-500 ${
                                        isTopbarCompact ? 'hidden lg:inline' : 'hidden xl:inline'
                                    }`}>Ctrl K</kbd>
                                </label>
                                {isCommandSearchOpen && (
                                    <div className="absolute inset-x-0 top-12 z-50 overflow-hidden rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl">
                                        {commandResults.length > 0 ? commandResults.map((item) => (
                                            <Link
                                                key={item.id}
                                                href={item.href}
                                                prefetch
                                                onClick={() => {
                                                    setIsCommandSearchOpen(false);
                                                    setCommandSearch('');
                                                }}
                                                className={`flex min-h-10 items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm ${
                                                    item.active ? 'bg-blue-50 font-semibold text-[#0F274A]' : 'text-slate-700 hover:bg-slate-50'
                                                }`}
                                            >
                                                <span className="truncate">{item.label}</span>
                                                <span className="shrink-0 text-[10px] text-slate-400">{item.sectionTitle}</span>
                                            </Link>
                                        )) : (
                                            <p className="px-3 py-4 text-center text-sm text-slate-500">Menu tidak ditemukan.</p>
                                        )}
                                    </div>
                                )}
                            </div>
                        )}

                        <div className="flex shrink-0 items-center gap-2 sm:gap-3">
                            {navigationItems.length > 0 && isTopbarCompact && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setIsTopbarCompact(false);

                                        if (isSidebarCollapsed) {
                                            setIsSidebarCollapsed(false);
                                        }
                                    }}
                                    aria-label="Buka modul dan menu samping"
                                    className="hidden h-9 w-9 items-center justify-center rounded-full text-[#0F274A] transition hover:bg-blue-50 lg:inline-flex"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" className="h-5 w-5" aria-hidden="true">
                                        <path d="M4 6h16M4 12h16M4 18h16" />
                                    </svg>
                                </button>
                            )}
                            {navigationItems.length > 0 && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setIsCommandSearchOpen((open) => !open);
                                        setCommandSearch('');
                                    }}
                                    aria-label="Cari menu (Ctrl+K)"
                                    className="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-blue-800 hover:bg-blue-50 lg:hidden"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="h-5 w-5" aria-hidden="true">
                                        <circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" />
                                    </svg>
                                </button>
                            )}
                        {roleLabel && !isTopbarCompact && (
                            <span
                                aria-label="Peran aktif"
                                className="hidden max-w-[min(30vw,20rem)] truncate whitespace-nowrap rounded-full border border-blue-200/80 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-[#0F274A] lg:inline-flex"
                            >
                                {activeRoleLabel}
                            </span>
                        )}
                        {!isTopbarCompact && <span
                            title="Tahun ajaran dan semester aktif"
                            className="hidden max-w-56 items-center gap-2 rounded-full border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-semibold text-slate-700 lg:inline-flex"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="h-4 w-4 shrink-0" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="16" rx="2" />
                                <path d="M16 3v4M8 3v4M3 10h18" />
                            </svg>
                            <span className="truncate">{academicTerm}</span>
                        </span>}
                        <Dropdown>
                            <Dropdown.Trigger>
                                <button
                                    type="button"
                                    aria-label={`Menu akun ${userName}`}
                                    className={`inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white p-1.5 pr-3 text-left transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-brand-blue/10 ${
                                        isTopbarCompact ? 'lg:pr-1.5' : ''
                                    }`}
                                >
                                    {user.avatar ? (
                                        <img
                                            src={user.avatar}
                                            alt=""
                                            className={`h-9 w-9 rounded-full object-cover ${isTopbarCompact ? 'lg:h-8 lg:w-8' : ''}`}
                                        />
                                    ) : (
                                        <span className={`flex h-9 w-9 items-center justify-center rounded-full bg-blue-50 font-semibold text-blue-800 ${isTopbarCompact ? 'lg:h-8 lg:w-8' : ''}`}>
                                            {userName.charAt(0).toUpperCase()}
                                        </span>
                                    )}
                                    <span className={`hidden max-w-36 ${isTopbarCompact ? '' : 'lg:block'}`}>
                                        <span className="block truncate text-xs font-semibold text-slate-800">
                                            {userName}
                                        </span>
                                    </span>
                                    <svg className={`hidden h-4 w-4 text-slate-500 ${isTopbarCompact ? '' : 'lg:block'}`} viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fillRule="evenodd" d="M5.293 7.293a1 1 0 0 1 1.414 0L10 10.586l3.293-3.293a1 1 0 1 1 1.414 1.414l-4 4a1 1 0 0 1-1.414 0l-4-4a1 1 0 0 1 0-1.414Z" clipRule="evenodd" />
                                    </svg>
                                </button>
                            </Dropdown.Trigger>
                            <Dropdown.Content contentClasses="py-1 bg-white/95 backdrop-blur-xl">
                                <Dropdown.Link href={route('profile.edit')} prefetch>
                                    Pengaturan Akun
                                </Dropdown.Link>
                                <Dropdown.Link href={route('logout')} method="post" as="button">
                                    Keluar
                                </Dropdown.Link>
                            </Dropdown.Content>
                        </Dropdown>
                    </div>
                </div>
                    {navigationItems.length > 0 && (
                        <nav
                            aria-label="Modul utama"
                            aria-hidden={isTopbarCompact}
                            className={`no-scrollbar hidden flex-nowrap gap-1.5 overflow-x-auto border-t border-slate-100 px-3 py-2 sm:px-4 transition-all duration-300 ease-out lg:flex ${
                                isTopbarCompact
                                    ? 'lg:pointer-events-none lg:max-h-0 lg:overflow-hidden lg:border-t-0 lg:py-0 lg:opacity-0'
                                    : 'lg:max-h-14 lg:opacity-100'
                            }`}
                        >
                            {moduleGroups.map((group) => {
                                const isActive = group.title === activeModuleGroup?.title;

                                return (
                                    <button
                                        key={group.title}
                                        type="button"
                                        onClick={() => setActiveModule(group.title)}
                                        onMouseEnter={(event) => openModuleDropdown(event, group)}
                                        onMouseLeave={scheduleModuleDropdownClose}
                                        onFocus={(event) => openModuleDropdown(event, group)}
                                        onBlur={scheduleModuleDropdownClose}
                                        aria-pressed={isActive}
                                        aria-haspopup={group.items.length > 1 ? 'menu' : undefined}
                                        tabIndex={isTopbarCompact ? -1 : 0}
                                        className={`relative flex min-h-9 shrink-0 items-center gap-2 rounded-xl px-3 text-xs font-semibold transition ${
                                            isActive
                                                ? 'bg-blue-50 text-[#0F274A] after:absolute after:inset-x-3 after:bottom-0 after:h-0.5 after:rounded-full after:bg-amber-400'
                                                : 'text-slate-500 hover:bg-slate-50 hover:text-blue-800'
                                        }`}
                                    >
                                        <NavigationIcon name={getNavigationIconName(group.items[0])} className="h-4 w-4 shrink-0" />
                                        <span>{group.title}</span>
                                    </button>
                                );
                            })}
                        </nav>
                    )}
                    {isCommandSearchOpen && (
                        <div className="border-t border-slate-100 px-3 py-3 lg:hidden">
                            <label className="flex h-11 items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 focus-within:border-blue-800 focus-within:ring-4 focus-within:ring-blue-800/20">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="h-4 w-4 shrink-0 text-blue-800" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" />
                                </svg>
                                <input
                                    ref={mobileCommandSearchRef}
                                    type="search"
                                    value={commandSearch}
                                    onChange={(event) => setCommandSearch(event.target.value)}
                                    placeholder="Cari menu..."
                                    aria-label="Cari dan buka menu"
                                    className="min-w-0 flex-1 border-0 bg-transparent p-0 text-base text-slate-700 outline-none placeholder:text-slate-400 focus:ring-0"
                                />
                            </label>
                            <div className="mt-2 max-h-56 overflow-y-auto">
                                {commandResults.length > 0 ? commandResults.map((item) => (
                                    <Link
                                        key={item.id}
                                        href={item.href}
                                        prefetch
                                        onClick={() => {
                                            setIsCommandSearchOpen(false);
                                            setCommandSearch('');
                                        }}
                                        className="flex min-h-11 items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-blue-50"
                                    >
                                        <span className="truncate">{item.label}</span>
                                        <span className="shrink-0 text-[10px] text-slate-400">{item.sectionTitle}</span>
                                    </Link>
                                )) : (
                                    <p className="px-3 py-4 text-center text-sm text-slate-500">Menu tidak ditemukan.</p>
                                )}
                            </div>
                        </div>
                    )}
                </div>
            </header>

            {hoveredModuleDropdown && typeof document !== 'undefined' && createPortal(
                <div
                    role="menu"
                    aria-label={`Menu ${hoveredModuleDropdown.title}`}
                    onMouseEnter={cancelModuleDropdownClose}
                    onMouseLeave={scheduleModuleDropdownClose}
                    className="fixed z-50 w-72 min-w-[240px] max-w-[calc(100vw-1.5rem)] overflow-y-auto rounded-2xl border border-slate-200/80 bg-white/95 p-2 text-slate-700 shadow-xl backdrop-blur-xl print:hidden"
                    style={{
                        left: hoveredModuleDropdown.left,
                        top: hoveredModuleDropdown.top,
                        maxHeight: hoveredModuleDropdown.maxHeight,
                    }}
                >
                    <p className="px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                        {hoveredModuleDropdown.title}
                    </p>
                    <div className="flex flex-col gap-1">
                        {hoveredModuleDropdown.items.map((item) => (
                            <Link
                                key={item.id}
                                href={item.href}
                                prefetch
                                role="menuitem"
                                aria-current={item.active ? 'page' : undefined}
                                onClick={() => {
                                    cancelModuleDropdownClose();
                                    setHoveredModuleDropdown(null);
                                }}
                                className={`relative flex min-h-10 items-center gap-2 rounded-xl px-3 py-2 text-sm transition-colors ${
                                    item.active
                                        ? "before:absolute before:inset-y-2 before:left-0 before:w-0.5 before:rounded-full before:bg-amber-400 before:content-[''] bg-blue-50 font-semibold text-[#0F274A]"
                                        : 'text-slate-600 hover:bg-blue-50 hover:text-[#0F274A]'
                                }`}
                            >
                                <NavigationIcon name={getNavigationIconName(item)} className="h-4 w-4 shrink-0" />
                                <span className="min-w-0 flex-1 truncate">{item.label}</span>
                                {item.badge && (
                                    <span className="max-w-24 shrink-0 truncate rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-800">
                                        {item.badge}
                                    </span>
                                )}
                            </Link>
                        ))}
                    </div>
                </div>,
                document.body,
            )}

            <div className="flex w-full">
                {navigationItems.length > 0 && (
                    <DashboardSidebar
                        navigation={contextualNavigation}
                        isSidebarCollapsed={isSidebarCollapsed}
                        onToggleCollapsed={() => setIsSidebarCollapsed((collapsed) => !collapsed)}
                        isAutoHideEnabled={isAutoHideEnabled}
                        onAutoHideChange={setIsAutoHideEnabled}
                    />
                )}

                <main className="min-w-0 flex-1 px-4 pt-5 pb-24 print:p-0 sm:px-6 sm:pt-6 lg:px-8 lg:pb-8">
                    <div className="w-full print:max-w-none">
                        {children}
                    </div>
                </main>
            </div>

            {navigationItems.length > 0 && (
                <>
                    <nav
                        aria-label="Navigasi utama mobile"
                        className="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200/80 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-xl lg:hidden print:hidden"
                    >
                        <div className="grid grid-cols-5">
                            {mobileNavigationItems.map((item) => (
                                <Link
                                    key={item.id}
                                    href={item.href}
                                    prefetch
                                    aria-current={item.active ? 'page' : undefined}
                                    title={item.label}
                                    className={`flex min-h-14 min-w-0 flex-col items-center justify-center gap-1 px-1 py-2 text-[10px] font-medium transition-all duration-150 active:scale-[0.98] ${
                                        item.active ? 'text-blue-800' : 'text-slate-500 hover:text-blue-800'
                                    }`}
                                >
                                    <NavigationIcon
                                        name={getNavigationIconName(item)}
                                        className={`h-5 w-5 shrink-0 ${item.active ? 'stroke-[2.1]' : ''}`}
                                    />
                                    <span className="max-w-full truncate leading-3">
                                        {item.id === 'rapor-wali' ? 'Wali Kelas' : item.label}
                                    </span>
                                </Link>
                            ))}
                            <button
                                type="button"
                                onClick={() => setIsNavigationOpen((open) => !open)}
                                aria-expanded={isNavigationOpen}
                                aria-controls="dashboard-mobile-menu"
                                className={`flex min-h-14 min-w-0 flex-col items-center justify-center gap-1 px-1 py-2 text-[10px] font-medium transition-all duration-150 active:scale-[0.98] ${
                                    isNavigationOpen ? 'text-blue-800' : 'text-slate-500 hover:text-blue-800'
                                }`}
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" className="h-5 w-5" aria-hidden="true">
                                    <circle cx="5" cy="6" r="1" /><circle cx="5" cy="12" r="1" /><circle cx="5" cy="18" r="1" />
                                    <path d="M10 6h9M10 12h9M10 18h9" />
                                </svg>
                                <span>Menu</span>
                            </button>
                        </div>
                    </nav>

                    {isNavigationOpen && (
                        <div className="fixed inset-0 z-50 lg:hidden print:hidden">
                            <button
                                type="button"
                                aria-label="Tutup menu"
                                onClick={() => setIsNavigationOpen(false)}
                                className="absolute inset-0 bg-slate-950/30 backdrop-blur-sm"
                            />
                            <section
                                id="dashboard-mobile-menu"
                                role="dialog"
                                aria-modal="true"
                                aria-labelledby="dashboard-mobile-menu-title"
                                className="animate-mobile-menu-enter absolute inset-x-0 bottom-0 flex max-h-[85dvh] flex-col rounded-t-3xl border border-slate-200/80 bg-white/95 px-4 pt-3 pb-[calc(env(safe-area-inset-bottom)+1rem)] shadow-2xl backdrop-blur-xl"
                            >
                                <div className="mx-auto mb-3 h-1 w-10 shrink-0 rounded-full bg-slate-300" />
                                <div className="mb-3 flex items-center justify-between gap-4 border-b border-slate-100 pb-3">
                                    <div className="min-w-0">
                                        <h2 id="dashboard-mobile-menu-title" className="font-semibold tracking-tight text-slate-900">
                                            Menu
                                        </h2>
                                        <p className="truncate text-xs text-slate-500">{activeRoleLabel ?? 'Navigasi aplikasi'}</p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => setIsNavigationOpen(false)}
                                        aria-label="Tutup menu"
                                        className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50"
                                    >
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" className="h-5 w-5" aria-hidden="true">
                                            <path d="m6 6 12 12M18 6 6 18" />
                                        </svg>
                                    </button>
                                </div>
                                <div className="min-h-0 space-y-5 overflow-y-auto overscroll-contain pb-2">
                                    {mobileMenuGroups.map((group) => (
                                        <section key={group.title}>
                                            <h3 className="mb-2 px-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-400">
                                                {group.title}
                                            </h3>
                                            <div className="grid grid-cols-1 gap-1 sm:grid-cols-2">
                                                {group.items.map((item) => (
                                                    <Link
                                                        key={item.id}
                                                        href={item.href}
                                                        prefetch
                                                        aria-current={item.active ? 'page' : undefined}
                                                        title={item.label}
                                                        onClick={() => setIsNavigationOpen(false)}
                                                        className={`flex min-h-12 items-center gap-3 rounded-xl px-3 py-2 text-sm transition-all duration-150 active:scale-[0.98] ${
                                                            item.active
                                                                ? 'bg-blue-50 font-semibold text-blue-800'
                                                                : 'text-slate-700 hover:bg-slate-50'
                                                        }`}
                                                    >
                                                        <NavigationIcon name={getNavigationIconName(item)} className="h-5 w-5 shrink-0" />
                                                        <span className="min-w-0 flex-1 truncate">{item.label}</span>
                                                        {item.badge && (
                                                            <span className="max-w-24 shrink-0 truncate rounded-full bg-blue-50 px-2 py-1 text-[10px] font-semibold text-blue-800">
                                                                {item.badge}
                                                            </span>
                                                        )}
                                                    </Link>
                                                ))}
                                            </div>
                                        </section>
                                    ))}
                                </div>
                            </section>
                        </div>
                    )}
                </>
            )}
        </div>
    );
}
