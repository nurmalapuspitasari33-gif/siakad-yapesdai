import { usePage } from '@inertiajs/react';
import Dropdown from '@/Components/Dropdown';
import DashboardSidebar from '@/Components/DashboardSidebar';
import formatDashboardUserName from '@/Components/formatDashboardUserName';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import { createContext, useCallback, useContext, useEffect, useLayoutEffect, useState } from 'react';

const SIDEBAR_PREFERENCE_KEY = 'siakad.dashboard.sidebar.collapsed';

const DashboardLayoutContext = createContext(null);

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
    const isKurikulumManager = user?.role !== 'admin' && roleCapabilities.can_manage_kurikulum;
    const isKurikulumAdminPage = route().current('admin.tugas-mengajar.*')
        || route().current('admin.jadwal.*')
        || route().current('admin.administrasi-kelas.*')
        || route().current('admin.timetable.master.*')
        || route().current('admin.timetable.constraints.*')
        || route().current('admin.mapel.*')
        || route().current('admin.kepesantrenan.*');
    const curriculumActiveItem = route().current('admin.tugas-mengajar.*')
        ? 'tugas-mengajar'
        : route().current('admin.jadwal.*')
            ? 'jadwal'
            : route().current('admin.administrasi-kelas.*')
                ? 'administrasi-kelas'
                : route().current('admin.timetable.master.*')
                    ? 'timetable-masters'
                    : route().current('admin.timetable.constraints.*')
                        ? 'timetable-constraints'
                        : 'susunan-mapel-rapor';
    const curriculumNavigationItems = isKurikulumManager
        ? [
            {
                id: 'tugas-mengajar',
                label: 'Pembagian Tugas Guru (Pengampu)',
                sectionTitle: 'Kurikulum & Jadwal',
                href: route('admin.tugas-mengajar.index'),
                isRoute: true,
                active: route().current('admin.tugas-mengajar.*'),
            },
            {
                id: 'jadwal',
                label: 'Penyusunan & Generate Jadwal',
                sectionTitle: 'Kurikulum & Jadwal',
                href: route('admin.jadwal.index'),
                isRoute: true,
                active: route().current('admin.jadwal.*'),
            },
            {
                id: 'timetable-masters',
                label: 'Master Penjadwalan',
                href: route('admin.timetable.master.index'),
                isRoute: true,
                active: route().current('admin.timetable.master.*'),
            },
            {
                id: 'timetable-constraints',
                label: 'Matriks & Aturan Jadwal',
                href: route('admin.timetable.constraints.index'),
                isRoute: true,
                active: route().current('admin.timetable.constraints.*'),
            },
            {
                id: 'susunan-mapel-rapor',
                label: 'Mapel, Rapor & Kokurikuler',
                sectionTitle: 'Kurikulum & Jadwal',
                href: route('admin.mapel.index', { tab: 'urutan-rapor' }),
                isRoute: true,
                active: route().current('admin.mapel.*'),
            },
            ...(user?.role === 'guru' ? [] : [{
                id: 'administrasi-kelas',
                label: 'Administrasi Kelas',
                sectionTitle: 'Laporan & Pengaturan',
                href: route('admin.administrasi-kelas.index'),
                isRoute: true,
                active: route().current('admin.administrasi-kelas.*'),
            }]),
        ]
        : [];
    const curriculumNavigationIds = new Set(curriculumNavigationItems.map((item) => item.id));
    const managerBaseNavigation = isKurikulumManager
        ? user?.role === 'guru'
            ? roleNavigationItems(
                'guru',
                isKurikulumAdminPage
                    ? curriculumActiveItem
                    : navigation.find((item) => item.active)?.id ?? 'dashboard',
                {
                    isWaliKelas: roleCapabilities.is_wali_kelas,
                    waliKelasName: roleCapabilities.wali_kelas_name,
                    hasPklClass: roleCapabilities.has_rapor_pkl,
                },
            ).map((item) => item.id === 'administrasi-kelas'
                ? {
                    ...item,
                    href: route('admin.administrasi-kelas.index'),
                    active: route().current('admin.administrasi-kelas.*')
                        || item.active,
                }
                : item)
            : []
        : navigation;
    const managerNavigation = isKurikulumManager
        ? [
            ...managerBaseNavigation.filter((item) => !curriculumNavigationIds.has(item.id)),
            ...curriculumNavigationItems,
        ]
        : navigation;
    const additionalNavigationItems = [
        ...(roleCapabilities.guru_bk && !managerNavigation.some((item) => item.id === 'rekap-absensi')
            ? [{
                id: 'rekap-absensi',
                label: 'Rekap Absensi Rapor',
                sectionTitle: 'Bimbingan Konseling',
                href: route('bk.rekap-absensi.index'),
                isRoute: true,
                active: route().current('bk.rekap-absensi.index'),
            }]
            : []),
        ...(roleCapabilities.pembina_ekstra && !managerNavigation.some((item) => item.id === 'input-nilai-ekstra')
            ? [{
                id: 'input-nilai-ekstra',
                label: 'Input Nilai Ekstra',
                sectionTitle: 'Ekstrakurikuler',
                href: route('ekstrakurikuler.input-nilai.index'),
                isRoute: true,
                active: route().current('ekstrakurikuler.input-nilai.index'),
            }]
            : []),
    ];
    const navigationItems = [...managerNavigation, ...additionalNavigationItems];
    const insertNavigationItem = (item, anchors) => {
        if (navigationItems.some((navigationItem) => navigationItem.id === item.id)) {
            return;
        }

        const anchorIndex = navigationItems.findIndex((navigationItem) => anchors.includes(navigationItem.id));
        navigationItems.splice(anchorIndex === -1 ? navigationItems.length : anchorIndex, 0, item);
    };
    const insertNavigationGroup = (items, anchors) => {
        const newItems = items.filter((item) =>
            !navigationItems.some((navigationItem) => navigationItem.id === item.id),
        );

        if (newItems.length === 0) {
            return;
        }

        const anchorIndex = navigationItems.findIndex((navigationItem) => anchors.includes(navigationItem.id));
        navigationItems.splice(anchorIndex === -1 ? navigationItems.length : anchorIndex, 0, ...newItems);
    };

    if (user?.role === 'guru' || user?.role === 'waka_kesiswaan') {
        const reportAnchors = ['rapor-wali', 'rapor-pkl', 'rapor-pesantren', 'pengaturan-akun'];
        const kepesantrenanItems = [];

        if (roleCapabilities.has_nilai_pesantren) {
            kepesantrenanItems.push({
                id: 'nilai-pesantren',
                label: 'Input Nilai Pesantren',
                href: route('guru.nilai-pesantren.index'),
                isRoute: true,
                active: route().current('guru.nilai-pesantren.index'),
            });
        }

        if (user?.is_kaprog_kepesantrenan) {
            kepesantrenanItems.push({
                id: 'rekap-sholat',
                label: 'Rekap Sholat Pesantren',
                href: route('kepesantrenan.rekap-sholat.index'),
                isRoute: true,
                active: route().current('kepesantrenan.rekap-sholat.index'),
            });
        }

        if (kepesantrenanItems.length > 0) {
            kepesantrenanItems[0].sectionTitle = 'Kepesantrenan';
            insertNavigationGroup(kepesantrenanItems, reportAnchors);
        }

        if (roleCapabilities.is_kaprog_pkl) {
            insertNavigationGroup([
                {
                    id: 'nilai-pkl',
                    label: 'Nilai PKL',
                    sectionTitle: 'Praktik Kerja Lapangan',
                    href: route('guru.nilai-pkl.index'),
                    isRoute: true,
                    active: route().current('guru.nilai-pkl.index'),
                },
                {
                    id: 'sertifikat-pkl',
                    label: 'Sertifikat PKL',
                    href: route('guru.sertifikat-pkl.index'),
                    isRoute: true,
                    active: route().current('guru.sertifikat-pkl.index')
                        || route().current('guru.sertifikat-pkl.cetak'),
                },
            ], reportAnchors);
        }

        if (roleCapabilities.is_wali_kelas) {
            insertNavigationItem({
                id: 'rapor-wali',
                label: 'Rapor Kelas Wali',
                sectionTitle: 'Wali Kelas',
                href: route('guru.rapor-wali.index'),
                isRoute: true,
                active: route().current('guru.rapor-wali.index'),
                badge: roleCapabilities.wali_kelas_name,
            }, ['rapor-pkl', 'rapor-pesantren', 'pengaturan-akun']);

            if (roleCapabilities.has_rapor_pkl) {
                insertNavigationItem({
                    id: 'rapor-pkl',
                    label: 'Rapor PKL',
                    href: route('walikelas.rapor-pkl.index'),
                    isRoute: true,
                    active: route().current('walikelas.rapor-pkl.index'),
                }, ['rapor-pesantren', 'pengaturan-akun']);
            }

            insertNavigationItem({
                id: 'rapor-pesantren',
                label: 'Rapor Kepesantrenan',
                href: route('walikelas.rapor-pesantren.index'),
                isRoute: true,
                active: route().current('walikelas.rapor-pesantren.index'),
            }, ['pengaturan-akun']);
        }
    }

    const isAdmin = user?.role === 'admin';
    const canAccessGuruPiket = isAdmin || roleCapabilities.has_guru_piket_schedule;
    const canViewAttendanceRekap = isAdmin
        || user?.role === 'waka_kesiswaan'
        || user?.role === 'kepala_sekolah'
        || roleCapabilities.is_guru_piket_today;

    if (canAccessGuruPiket && !navigationItems.some((item) => item.id === 'guru-piket')) {
        insertNavigationItem({
            id: 'guru-piket',
            label: 'Guru Piket',
            sectionTitle: 'Guru Piket & Kehadiran',
            href: route('guru-piket.index'),
            isRoute: true,
            active: route().current('guru-piket.index'),
        }, ['rekap-kehadiran', 'presensi-harian-kelas', 'rapor-wali']);
    }

    if (canViewAttendanceRekap && !navigationItems.some((item) => item.id === 'rekap-kehadiran')) {
        insertNavigationItem({
            id: 'rekap-kehadiran',
            label: 'Rekap Kehadiran',
            sectionTitle: 'Guru Piket & Kehadiran',
            href: route('rekap-kehadiran.index'),
            isRoute: true,
            active: route().current('rekap-kehadiran.index'),
        }, ['rapor-wali', 'rapor-pkl', 'rapor-pesantren', 'pengaturan-akun']);
    }

    if (user?.role === 'waka_kesiswaan' && !navigationItems.some((item) => item.id === 'rekap-kehadiran-bulanan')) {
        insertNavigationItem({
            id: 'rekap-kehadiran-bulanan',
            label: 'Rekap Bulanan',
            sectionTitle: 'Kesiswaan',
            href: route('rekap-kehadiran.bulanan'),
            isRoute: true,
            active: route().current('rekap-kehadiran.bulanan'),
        }, ['rekap-kehadiran', 'pengaturan-akun']);
    }

    const [isNavigationOpen, setIsNavigationOpen] = useState(false);
    const [isSidebarCollapsed, setIsSidebarCollapsed] = useState(() =>
        typeof window !== 'undefined'
        && window.localStorage.getItem(SIDEBAR_PREFERENCE_KEY) === 'true',
    );
    const activePageLabel = title ?? managerNavigation.find((item) => item.active)?.label ?? 'Dasbor';
    const academicTerm = activeTahunAjaran?.label ?? 'Belum ditetapkan';

    useEffect(() => {
        window.localStorage.setItem(SIDEBAR_PREFERENCE_KEY, String(isSidebarCollapsed));
    }, [isSidebarCollapsed]);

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
        <div className="dashboard-theme min-h-screen bg-slate-50 font-sans antialiased tracking-tight text-slate-900 print:min-h-0 print:bg-white">
            <header className="sticky top-0 z-40 border-b border-slate-200 bg-white print:hidden">
                <div className="flex h-16 w-full items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                    <div className="flex min-w-0 items-center gap-2 sm:gap-3">
                        {managerNavigation.length > 0 && (
                            <button
                                type="button"
                                onClick={() => setIsNavigationOpen((open) => !open)}
                                aria-label={isNavigationOpen ? 'Tutup navigasi' : 'Buka navigasi'}
                                aria-expanded={isNavigationOpen}
                                aria-controls="dashboard-sidebar"
                                className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition hover:bg-slate-100 lg:hidden"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" className="h-5 w-5" aria-hidden="true">
                                    <path d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                            </button>
                        )}
                        {managerNavigation.length > 0 && (
                            <button
                                type="button"
                                onClick={() => setIsSidebarCollapsed((collapsed) => !collapsed)}
                                aria-label={isSidebarCollapsed ? 'Perluas navigasi samping' : 'Ringkas navigasi samping'}
                                aria-expanded={!isSidebarCollapsed}
                                aria-controls="dashboard-sidebar"
                                className="hidden h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-brand-navy transition hover:border-brand-gold hover:bg-amber-50 lg:inline-flex"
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
                        <div className="min-w-0">
                            <h1
                                aria-describedby={subtitle ? 'dashboard-page-subtitle' : undefined}
                                className="truncate text-sm font-bold text-brand-navy sm:text-base"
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
                                className="hidden max-w-[min(55vw,34rem)] overflow-x-auto whitespace-nowrap rounded-full border border-blue-100 bg-blue-50 px-3 py-1 text-xs font-semibold text-brand-navy md:inline-flex"
                            >
                                {activeRoleLabel}
                            </span>
                        )}
                        <span
                            title="Tahun ajaran dan semester aktif"
                            className="hidden max-w-56 items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-brand-navy md:inline-flex"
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
                                    <span className="flex h-9 w-9 items-center justify-center rounded-full bg-blue-50 font-semibold text-brand-blue">
                                        {userName.charAt(0).toUpperCase()}
                                    </span>
                                    <span className="hidden max-w-36 sm:block">
                                        <span className="block truncate text-xs font-semibold text-slate-800">
                                            {userName}
                                        </span>
                                    </span>
                                    <svg className="h-4 w-4 text-slate-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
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
                {managerNavigation.length > 0 && (
                    <>
                        <button
                            type="button"
                            aria-label="Tutup menu navigasi"
                            aria-hidden={!isNavigationOpen}
                            tabIndex={isNavigationOpen ? 0 : -1}
                            onClick={() => setIsNavigationOpen(false)}
                            className={`fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-[2px] opacity-0 transition-opacity duration-300 ease-[cubic-bezier(0.2,0,0,1)] lg:hidden ${
                                isNavigationOpen ? 'pointer-events-auto opacity-100' : 'pointer-events-none'
                            }`}
                        />
                        <DashboardSidebar
                            navigation={navigationItems}
                            isNavigationOpen={isNavigationOpen}
                            isSidebarCollapsed={isSidebarCollapsed}
                            onClose={() => setIsNavigationOpen(false)}
                        />
                    </>
                )}

                <main className="min-w-0 flex-1 px-4 pt-5 pb-8 print:p-0 sm:px-6 sm:pt-6 lg:px-8">
                    <div className="w-full print:max-w-none">
                        {children}
                    </div>
                </main>
            </div>
        </div>
    );
}
