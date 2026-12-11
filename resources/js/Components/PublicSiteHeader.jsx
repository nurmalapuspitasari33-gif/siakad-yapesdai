import { Link, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import isRegistrationStatusOpen from '@/Components/isRegistrationStatusOpen';

const baseNavigationItems = [
    { label: 'Beranda', href: '#beranda' },
    { label: 'Program Keahlian', href: '#program-keahlian' },
    { label: 'Jalur Seleksi', href: '#jalur-seleksi' },
    { label: 'Persyaratan & Biaya', href: '#persyaratan-biaya' },
    { label: 'Alur Pendaftaran', href: '#alur-pendaftaran' },
];

export default function PublicSiteHeader() {
    const { component, props } = usePage();
    const auth = props.auth ?? {};
    const unit = props.unit ?? 'smk';
    const institution = props.institution ?? {};
    const isSmk = unit === 'smk';
    const registrationIsClosed = component === 'Welcome'
        && (!isRegistrationStatusOpen(props.statistics?.registration_open) || props.canRegister === false);
    const tahunAjaranAktif = props.tahunAjaranAktif;
    const [activeSection, setActiveSection] = useState('#beranda');
    const headerRef = useRef(null);
    const scrollAnimationRef = useRef(null);
    const navigationItems = useMemo(() => (
        isSmk
            ? baseNavigationItems
            : [
                baseNavigationItems[0],
                { label: 'Program & Informasi', href: '#jalur-seleksi' },
                { label: 'Persyaratan', href: '#persyaratan-biaya' },
                { label: 'Alur Informasi', href: '#alur-pendaftaran' },
            ]
    ), [isSmk]);
    const homeHref = route('home', { unit });

    const scrollToSection = (href) => {
        const section = document.getElementById(href.slice(1));

        if (!section) {
            return;
        }

        if (scrollAnimationRef.current !== null) {
            window.cancelAnimationFrame(scrollAnimationRef.current);
        }

        const startPosition = window.scrollY;
        const headerHeight = headerRef.current?.offsetHeight ?? 0;
        const homeNavigationHeight = href === '#beranda'
            ? document.querySelector('[aria-label="Pilih unit pendidikan"]')?.offsetHeight ?? 0
            : 0;
        const targetPosition = Math.max(
            0,
            startPosition
                + section.getBoundingClientRect().top
                - headerHeight
                - homeNavigationHeight
                - 24,
        );

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            window.scrollTo(0, targetPosition);

            return;
        }

        const duration = 700;
        let startTime = null;
        const animateScroll = (timestamp) => {
            startTime ??= timestamp;
            const progress = Math.min((timestamp - startTime) / duration, 1);
            const easedProgress = progress < 0.5
                ? 4 * progress ** 3
                : 1 - ((-2 * progress + 2) ** 3) / 2;

            window.scrollTo(
                0,
                startPosition + (targetPosition - startPosition) * easedProgress,
            );

            if (progress < 1) {
                scrollAnimationRef.current = window.requestAnimationFrame(animateScroll);
            } else {
                scrollAnimationRef.current = null;
            }
        };

        scrollAnimationRef.current = window.requestAnimationFrame(animateScroll);
    };

    const handleNavigationClick = (event, href) => {
        if (component !== 'Welcome') {
            return;
        }

        event.preventDefault();
        setActiveSection(href);
        scrollToSection(href);
    };

    useEffect(() => {
        setActiveSection('#beranda');
        let animationFrame = null;

        const updateActiveSection = () => {
            animationFrame = null;
            const activationLine = window.innerHeight * 0.35;
            let nextActiveSection = navigationItems[0].href;

            navigationItems.forEach((item) => {
                const section = document.getElementById(item.href.slice(1));

                if (section && section.getBoundingClientRect().top <= activationLine) {
                    nextActiveSection = item.href;
                }
            });

            setActiveSection((currentSection) => (
                currentSection === nextActiveSection ? currentSection : nextActiveSection
            ));
        };

        const scheduleSectionUpdate = () => {
            if (animationFrame === null) {
                animationFrame = window.requestAnimationFrame(updateActiveSection);
            }
        };

        scheduleSectionUpdate();
        window.addEventListener('scroll', scheduleSectionUpdate, { passive: true });
        window.addEventListener('resize', scheduleSectionUpdate);

        return () => {
            window.removeEventListener('scroll', scheduleSectionUpdate);
            window.removeEventListener('resize', scheduleSectionUpdate);

            if (animationFrame !== null) {
                window.cancelAnimationFrame(animationFrame);
            }

            if (scrollAnimationRef.current !== null) {
                window.cancelAnimationFrame(scrollAnimationRef.current);
            }
        };
    }, [navigationItems]);

    return (
        <header ref={headerRef} className="sticky top-0 z-40 text-white shadow-lg">
            <div className="bg-[#0B3B78]">
                <div className="mx-auto flex min-h-[84px] max-w-[1220px] items-center justify-between gap-3 px-4 py-3.5 sm:min-h-[96px] sm:gap-6 sm:px-6 lg:px-8">
                    <Link href={homeHref} aria-label={`YAPESDAI — ${institution.label ?? 'Beranda'}`} className="flex min-w-0 items-center gap-3">
                        <img src="/yapesdai.png" alt="" className="h-14 w-auto shrink-0 object-contain" />
                        <span className="min-w-0">
                            <span className="block truncate font-display text-lg font-extrabold leading-tight sm:text-2xl">YAPESDAI</span>
                            <span className="block truncate text-[10px] font-medium text-brand-gold sm:text-xs">
                                Yayasan Pengembangan Sumberdaya Insani
                            </span>
                        </span>
                    </Link>
                    <div className="flex shrink-0 items-center gap-3">
                        <span className="hidden text-xs font-medium text-amber-300 sm:block">
                            {tahunAjaranAktif?.label ?? 'Tahun ajaran aktif belum ditetapkan'}
                        </span>
                        <Link href={auth.user ? route('dashboard') : route('login')} className="rounded-full border border-white/35 px-4 py-2 text-xs font-bold transition hover:border-[#FACC15] hover:text-[#FACC15]">
                            Login SIAKAD
                        </Link>
                    </div>
                </div>
            </div>
            <div className="bg-[#004A99]">
                <div className="mx-auto flex min-h-[48px] max-w-6xl flex-col items-stretch px-4 py-2 sm:h-12 sm:flex-row sm:items-center sm:justify-between sm:gap-3 sm:px-6 sm:py-0 lg:px-8">
                    <nav aria-label="Navigasi utama" className="relative flex w-full min-w-0 items-center gap-2 overflow-x-auto whitespace-nowrap overscroll-x-contain scroll-smooth no-scrollbar sm:flex-1">
                        {navigationItems.map((item) => {
                            const isActive = activeSection === item.href;

                            return (
                                <a
                                    key={item.href}
                                    href={`${homeHref}${item.href}`}
                                    onClick={(event) => handleNavigationClick(event, item.href)}
                                    aria-current={isActive ? 'location' : undefined}
                                    className={`group relative inline-flex h-12 shrink-0 items-center whitespace-nowrap px-3.5 text-sm transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-[#FACC15] ${
                                        isActive
                                            ? 'border-b-2 border-[#FACC15] font-semibold text-[#FACC15]'
                                            : 'font-medium text-white/95 hover:text-[#FACC15]'
                                    }`}
                                >
                                    {item.label}
                                    {!isActive && (
                                        <span
                                            aria-hidden="true"
                                            className="pointer-events-none absolute inset-x-3 bottom-0 h-[2px] origin-left scale-x-0 bg-[#FACC15] transition-transform duration-300 ease-out group-hover:scale-x-100"
                                        />
                                    )}
                                </a>
                            );
                        })}
                    </nav>
                    {isSmk ? (
                        <div className="mt-2 flex w-full shrink-0 items-center gap-2 sm:mt-0 sm:w-auto">
                            {auth.user ? (
                                <Link href={route('dashboard')} className="inline-flex min-h-11 flex-1 items-center justify-center rounded-full bg-white px-3 py-1.5 text-[11px] font-bold uppercase tracking-wide text-[#0B3B78] transition-colors hover:bg-amber-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-gold sm:flex-none sm:px-4 sm:text-xs">
                                    Daftar Sekarang
                                </Link>
                            ) : registrationIsClosed ? (
                                <button
                                    type="button"
                                    disabled
                                    className="inline-flex min-h-11 flex-1 items-center justify-center rounded-full bg-slate-100 px-3 py-1.5 text-[11px] font-bold uppercase tracking-wide text-slate-600 opacity-50 cursor-not-allowed pointer-events-none sm:flex-none sm:px-4 sm:text-xs"
                                >
                                    Pendaftaran Ditutup
                                </button>
                            ) : (
                                <Link href={route('register')} className="inline-flex min-h-11 flex-1 items-center justify-center rounded-full bg-white px-3 py-1.5 text-[11px] font-bold uppercase tracking-wide text-[#0B3B78] transition-colors hover:bg-amber-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-gold sm:flex-none sm:px-4 sm:text-xs">
                                    Daftar Sekarang
                                </Link>
                            )}
                            <Link
                                href={route('spmb.brochure')}
                                className="inline-flex min-h-11 flex-1 items-center justify-center rounded-full border border-white/70 px-3 py-1.5 text-[11px] font-bold uppercase tracking-wide text-white transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-gold sm:flex-none sm:px-4 sm:text-xs"
                            >
                                Lihat Brosur
                            </Link>
                        </div>
                    ) : (
                        <a
                            href={`${homeHref}#persyaratan-biaya`}
                            onClick={(event) => handleNavigationClick(event, '#persyaratan-biaya')}
                            className="mt-2 inline-flex min-h-11 w-full shrink-0 items-center justify-center rounded-full bg-white px-4 py-1.5 text-xs font-bold uppercase tracking-wide text-[#0B3B78] transition-colors hover:bg-amber-100 sm:mt-0 sm:w-auto"
                        >
                            Hubungi Kami
                        </a>
                    )}
                </div>
            </div>
        </header>
    );
}
