import { Link, usePage } from '@inertiajs/react';
import Dropdown from '@/Components/Dropdown';
import DashboardSidebar, { getNavigationIconName, NavigationIcon } from '@/Components/DashboardSidebar';
import formatDashboardUserName from '@/Components/formatDashboardUserName';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import { createContext, useCallback, useContext, useEffect, useLayoutEffect, useState } from 'react';

const SIDEBAR_PREFERENCE_KEY = 'siakad.dashboard.sidebar.collapsed.v2';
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

    const [isNavigationOpen, setIsNavigationOpen] = useState(false);
    const [isSidebarCollapsed, setIsSidebarCollapsed] = useState(() => {
        if (typeof window === 'undefined') {
            return true;
        }

        const preference = window.localStorage.getItem(sidebarPreferenceKey);

        return preference === null ? true : preference === 'true';
    });
    const activePageLabel = title ?? navigationItems.find((item) => item.active)?.label ?? 'Dasbor';
    const academicTerm = activeTahunAjaran?.label ?? 'Belum ditetapkan';

    useEffect(() => {
        window.localStorage.setItem(sidebarPreferenceKey, String(isSidebarCollapsed));
    }, [isSidebarCollapsed, sidebarPreferenceKey]);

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
        <div className="dashboard-theme min-h-[100dvh] bg-slate-50/80 font-sans antialiased tracking-tight text-slate-900 print:min-h-0 print:bg-white">
            <header className="sticky top-0 z-30 border-b border-slate-200/70 bg-white/80 backdrop-blur-xl print:hidden">
                <div className="flex min-h-16 w-full items-center justify-between gap-3 px-4 py-2 sm:px-6 lg:px-8">
                    <div className="flex min-w-0 flex-1 items-center gap-2 sm:gap-3">
                        {navigationItems.length > 0 && (
                            <button
                                type="button"
                                onClick={() => setIsSidebarCollapsed((collapsed) => !collapsed)}
                                aria-label={isSidebarCollapsed ? 'Perluas navigasi samping' : 'Ringkas navigasi samping'}
                                aria-expanded={!isSidebarCollapsed}
                                aria-controls="dashboard-sidebar"
                                className="hidden h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-indigo-700 transition-all duration-150 hover:border-indigo-200 hover:bg-indigo-50 active:scale-[0.98] lg:inline-flex"
                            >
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.8"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                    className={`h-5 w-5 transition-transform duration-300 ${isSidebarCollapsed ? 'rotate-180' : ''}`}
                                    aria-hidden="true"
                                >
                                    <rect x="3" y="4" width="18" height="16" rx="2" />
                                    <path d="M9 4v16M14 9l-2 3 2 3" />
                                </svg>
                            </button>
                        )}
                        <img
                            src="/yapesdai.png"
                            alt=""
                            className="h-8 w-8 shrink-0 rounded-full border border-slate-200 bg-white object-contain p-0.5 lg:hidden"
                        />
                        <div className="min-w-0 flex-1">
                            <p className="hidden truncate text-[10px] font-medium tracking-wide text-slate-500 lg:block">
                                Dasbor <span className="mx-1 text-slate-300">/</span>{activePageLabel}
                            </p>
                            <h1
                                aria-describedby={subtitle ? 'dashboard-page-subtitle' : undefined}
                                title={activePageLabel}
                                className="truncate text-sm font-semibold tracking-tight text-slate-900 sm:text-base"
                            >
                                {activePageLabel}
                            </h1>
                            {subtitle && (
                                <span id="dashboard-page-subtitle" className="sr-only">
                                    {subtitle}
                                </span>
                            )}
                        </div>
                    </div>

                    <div className="flex shrink-0 items-center gap-2 sm:gap-3">
                        {roleLabel && (
                            <span
                                aria-label="Peran aktif"
                                className="hidden max-w-[min(55vw,34rem)] overflow-x-auto whitespace-nowrap rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 lg:inline-flex"
                            >
                                {activeRoleLabel}
                            </span>
                        )}
                        <span
                            title="Tahun ajaran dan semester aktif"
                            className="hidden max-w-56 items-center gap-2 rounded-full border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-semibold text-slate-700 lg:inline-flex"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="h-4 w-4 shrink-0" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="16" rx="2" />
                                <path d="M16 3v4M8 3v4M3 10h18" />
                            </svg>
                            <span className="truncate">{academicTerm}</span>
                        </span>
                        <Dropdown>
                            <Dropdown.Trigger>
                                <button
                                    type="button"
                                    aria-label={`Menu akun ${userName}`}
                                    className="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white p-1.5 pr-3 text-left transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-brand-blue/10"
                                >
                                    {user.avatar ? (
                                        <img
                                            src={user.avatar}
                                            alt=""
                                            className="h-9 w-9 rounded-full object-cover"
                                        />
                                    ) : (
                                        <span className="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-50 font-semibold text-indigo-700">
                                            {userName.charAt(0).toUpperCase()}
                                        </span>
                                    )}
                                    <span className="hidden max-w-36 lg:block">
                                        <span className="block truncate text-xs font-semibold text-slate-800">
                                            {userName}
                                        </span>
                                    </span>
                                    <svg className="hidden h-4 w-4 text-slate-500 lg:block" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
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
            </header>

            <div className="flex w-full">
                {navigationItems.length > 0 && (
                    <DashboardSidebar
                        navigation={navigationItems}
                        isSidebarCollapsed={isSidebarCollapsed}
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
                        className="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200/70 bg-white/90 pb-[env(safe-area-inset-bottom)] backdrop-blur-xl lg:hidden print:hidden"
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
                                        item.active ? 'text-indigo-700' : 'text-slate-500 hover:text-indigo-700'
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
                                    isNavigationOpen ? 'text-indigo-700' : 'text-slate-500 hover:text-indigo-700'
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
                                                                ? 'bg-indigo-50 font-semibold text-indigo-700'
                                                                : 'text-slate-700 hover:bg-slate-50'
                                                        }`}
                                                    >
                                                        <NavigationIcon name={getNavigationIconName(item)} className="h-5 w-5 shrink-0" />
                                                        <span className="min-w-0 flex-1 truncate">{item.label}</span>
                                                        {item.badge && (
                                                            <span className="max-w-24 shrink-0 truncate rounded-full bg-indigo-50 px-2 py-1 text-[10px] font-semibold text-indigo-700">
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
