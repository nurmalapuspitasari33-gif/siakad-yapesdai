import { Head, Link } from '@inertiajs/react';
import { useEffect } from 'react';

const programs = [
    { code: 'TKR', title: 'Teknik Kendaraan Ringan' },
    { code: 'TSM', title: 'Teknik Sepeda Motor' },
    { code: 'AK', title: 'Akuntansi' },
    { code: 'FI', title: 'Farmasi Industri' },
];

const registrationWaves = [
    { name: 'Gelombang 1', date: '1 Desember 2026 – 31 Januari 2027' },
    { name: 'Gelombang 2', date: '1 Februari – 31 Maret 2027' },
    { name: 'Gelombang 3', date: '1 April – 31 Juli 2027' },
];

const requirements = [
    'Kartu Keluarga dan NIK calon murid',
    'Akta kelahiran',
    'Ijazah atau Surat Keterangan Lulus SMP/MTs',
    'Pas foto terbaru',
    'Surat keterangan sehat; bebas buta warna untuk program terkait',
];

const registrationSteps = [
    'Buat akun dengan NIK yang tercantum pada Kartu Keluarga.',
    'Lengkapi biodata, asal sekolah, dan pilihan program keahlian.',
    'Unggah foto dokumen persyaratan yang jelas dan terbaca.',
    'Cetak bukti pendaftaran dan pantau hasil verifikasi.',
];

const fallbackImages = [
    '/images/brosur-hero.jpg',
    '/images/brosur-praktik.jpg',
    '/images/brosur-laboratorium.jpg',
];

function ArrowIcon() {
    return (
        <svg
            aria-hidden="true"
            className="h-4 w-4"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
        >
            <path strokeLinecap="round" strokeLinejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
        </svg>
    );
}

export default function Brochure({ brochureImages = [] }) {
    const homeHref = route('home');
    const images = fallbackImages.map((fallbackImage, index) => brochureImages[index] || fallbackImage);

    useEffect(() => {
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (prefersReducedMotion || !('IntersectionObserver' in window)) {
            return undefined;
        }

        const revealElements = document.querySelectorAll('[data-brochure-reveal]');

        if (revealElements.length === 0) {
            return undefined;
        }

        document.documentElement.classList.add('brochure-motion-ready', 'brochure-smooth-scroll');

        const observer = new IntersectionObserver((entries, currentObserver) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    currentObserver.unobserve(entry.target);
                }
            });
        }, {
            rootMargin: '0px 0px -48px 0px',
            threshold: 0.12,
        });

        revealElements.forEach((element) => observer.observe(element));

        return () => {
            observer.disconnect();
            document.documentElement.classList.remove('brochure-motion-ready', 'brochure-smooth-scroll');
        };
    }, []);

    return (
        <>
            <Head title="Brosur SPMB 2027/2028 | SMK Al Mu'allim Kesugihan">
                <meta
                    name="description"
                    content="Informasi program keahlian, jadwal, persyaratan, dan alur SPMB SMK Al Mu'allim Kesugihan tahun ajaran 2027/2028."
                />
            </Head>

            <div
                className="brochure-page min-h-screen bg-white font-public text-[#1d1d1f]"
                style={{ fontFamily: '"SF Pro Text", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif' }}
            >
                <header className="sticky top-0 z-30 border-b border-[#e2e2e5] bg-white/90 backdrop-blur-md">
                    <div className="mx-auto flex h-16 max-w-[1440px] items-center justify-between gap-4 px-5 sm:px-8">
                        <Link href={homeHref} className="flex min-w-0 items-center gap-3">
                            <img src="/yapesdai.png" alt="" className="h-10 w-auto shrink-0 object-contain" />
                            <span className="min-w-0">
                                <span className="block truncate text-sm font-semibold tracking-tight">YAPESDAI</span>
                                <span className="hidden truncate text-xs text-[#707070] sm:block">SMK Al Mu'allim Kesugihan</span>
                            </span>
                        </Link>
                        <nav aria-label="Navigasi brosur" className="hidden items-center gap-7 text-sm text-[#474747] md:flex">
                            <a href="#program" className="transition-colors hover:text-[#0066cc]">Program</a>
                            <a href="#jadwal" className="transition-colors hover:text-[#0066cc]">Jadwal</a>
                            <a href="#persyaratan" className="transition-colors hover:text-[#0066cc]">Persyaratan</a>
                        </nav>
                        <Link
                            href={homeHref}
                            className="inline-flex min-h-10 shrink-0 items-center justify-center rounded-full bg-[#0071e3] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#005bb5] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0071e3] focus-visible:ring-offset-2 sm:text-sm"
                        >
                            Portal SPMB
                        </Link>
                    </div>
                </header>

                <main>
                    <section
                        aria-labelledby="brochure-hero-title"
                        className="relative isolate flex min-h-[680px] items-end overflow-hidden bg-[#17191d] py-16 text-white sm:min-h-[760px] sm:py-20 lg:min-h-[calc(100svh-64px)]"
                    >
                        <img
                            src={images[0]}
                            alt=""
                            className="brochure-hero-image absolute inset-0 h-full w-full object-cover object-center"
                        />
                        <div className="absolute inset-0 bg-gradient-to-t from-black/85 via-black/35 to-black/10" />
                        <div className="absolute inset-0 bg-gradient-to-r from-black/35 via-transparent to-transparent" />
                        <div className="relative mx-auto w-full max-w-[1440px] px-5 sm:px-8">
                            <div className="max-w-4xl pb-3 sm:pb-6">
                                <p className="text-xs font-semibold uppercase tracking-[0.18em] text-white/80 sm:text-sm">
                                    Penerimaan Murid Baru · Tahun Ajaran 2027/2028
                                </p>
                                <h1
                                    id="brochure-hero-title"
                                    className="mt-5 max-w-4xl text-5xl font-semibold leading-[1.02] tracking-[-0.045em] sm:text-6xl lg:text-7xl"
                                    style={{ fontFamily: '"SF Pro Display", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif' }}
                                >
                                    Belajar keahlian. Bangun masa depan.
                                </h1>
                                <p className="mt-5 max-w-2xl text-base leading-7 text-white/85 sm:text-lg sm:leading-8">
                                    Temukan bidang yang kamu minati dan mulai perjalanan menuju masa depan yang lebih siap.
                                </p>
                                <div className="mt-8 flex flex-wrap items-center gap-x-6 gap-y-4">
                                    <Link
                                        href={`${homeHref}#alur-pendaftaran`}
                                        className="inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-[#1d1d1f] transition-colors hover:bg-[#e8e8ed] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-black"
                                    >
                                        Daftar Sekarang <ArrowIcon />
                                    </Link>
                                    <a
                                        href="#program"
                                        className="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-white transition-opacity hover:opacity-75 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                                    >
                                        Jelajahi program <span aria-hidden="true">↓</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="program" data-brochure-reveal className="scroll-mt-24 bg-white px-5 py-20 sm:px-8 sm:py-24 lg:py-32">
                        <div className="mx-auto grid max-w-[1440px] items-center gap-12 lg:grid-cols-[0.85fr_1.15fr] lg:gap-20">
                            <div>
                                <p className="text-xs font-semibold uppercase tracking-[0.16em] text-[#707070]">
                                    SMK Al Mu'allim Kesugihan
                                </p>
                                <h2
                                    className="mt-4 text-4xl font-semibold leading-[1.06] tracking-[-0.04em] sm:text-5xl lg:text-6xl"
                                    style={{ fontFamily: '"SF Pro Display", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif' }}
                                >
                                    Pilih bidang yang membuatmu berkembang.
                                </h2>
                                <p className="mt-5 max-w-xl text-base leading-7 text-[#515154] sm:text-lg sm:leading-8">
                                    Empat konsentrasi keahlian untuk mendalami bidang sesuai minat, bakat, dan rencana masa depan.
                                </p>
                                <div className="mt-9 grid border-t border-[#d2d2d7] sm:grid-cols-2 sm:gap-x-8">
                                    {programs.map((program) => (
                                        <article key={program.code} className="flex min-h-20 items-center gap-4 border-b border-[#d2d2d7] py-4">
                                            <span className="text-xs font-semibold tracking-[0.12em] text-[#707070]">{program.code}</span>
                                            <h3 className="text-base font-semibold leading-6 tracking-tight">{program.title}</h3>
                                        </article>
                                    ))}
                                </div>
                            </div>
                            <figure className="overflow-hidden rounded-[28px] bg-[#f5f5f7] sm:rounded-[36px]">
                                <img src={images[1]} alt="" loading="lazy" className="aspect-[4/3] h-full w-full object-cover" />
                            </figure>
                        </div>
                    </section>

                    <section data-brochure-reveal className="bg-[#f5f5f7] px-5 py-20 sm:px-8 sm:py-24 lg:py-32">
                        <div className="mx-auto grid max-w-[1440px] items-center gap-10 lg:grid-cols-2 lg:gap-16">
                            <figure className="order-2 overflow-hidden rounded-[28px] bg-white lg:order-1 sm:rounded-[36px]">
                                <img src={images[2]} alt="" loading="lazy" className="aspect-[4/3] h-full w-full object-cover" />
                            </figure>
                            <div className="order-1 lg:order-2">
                                <p className="text-xs font-semibold uppercase tracking-[0.16em] text-[#707070]">
                                    Penerimaan murid baru
                                </p>
                                <h2
                                    className="mt-4 text-4xl font-semibold leading-[1.06] tracking-[-0.04em] sm:text-5xl lg:text-6xl"
                                    style={{ fontFamily: '"SF Pro Display", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif' }}
                                >
                                    Pengalaman belajar yang dekat dengan dunia nyata.
                                </h2>
                                <p className="mt-5 max-w-xl text-base leading-7 text-[#515154] sm:text-lg sm:leading-8">
                                    Siapkan diri untuk belajar, berlatih, dan bertumbuh bersama lingkungan yang mendukung pilihan keahlianmu.
                                </p>
                                <a
                                    href="#jadwal"
                                    className="mt-7 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-[#0066cc] transition-colors hover:text-[#004c99] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0071e3]"
                                >
                                    Lihat jadwal penerimaan <span aria-hidden="true">›</span>
                                </a>
                            </div>
                        </div>
                    </section>

                    <section id="jadwal" data-brochure-reveal className="scroll-mt-24 bg-white px-5 py-20 sm:px-8 sm:py-24 lg:py-32">
                        <div className="mx-auto grid max-w-[1440px] gap-10 lg:grid-cols-[0.8fr_1.2fr] lg:gap-20">
                            <div>
                                <p className="text-xs font-semibold uppercase tracking-[0.16em] text-[#707070]">
                                    Tahun ajaran 2027/2028
                                </p>
                                <h2
                                    className="mt-4 text-4xl font-semibold leading-[1.06] tracking-[-0.04em] sm:text-5xl lg:text-6xl"
                                    style={{ fontFamily: '"SF Pro Display", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif' }}
                                >
                                    Rencanakan langkahmu.
                                </h2>
                                <p className="mt-5 max-w-lg text-base leading-7 text-[#515154] sm:text-lg sm:leading-8">
                                    Pilih waktu pendaftaran yang sesuai dan siapkan dokumen sejak awal.
                                </p>
                            </div>
                            <div className="border-t border-[#d2d2d7]">
                                {registrationWaves.map((wave, index) => (
                                    <article key={wave.name} className="grid gap-3 border-b border-[#d2d2d7] py-6 sm:grid-cols-[120px_1fr] sm:items-center sm:py-8">
                                        <p className="text-sm font-semibold text-[#707070]">{wave.name}</p>
                                        <p className="text-xl font-semibold leading-snug tracking-tight sm:text-2xl">
                                            <span className="sr-only">Tahap {index + 1}: </span>{wave.date}
                                        </p>
                                    </article>
                                ))}
                            </div>
                        </div>
                    </section>

                    <section id="persyaratan" data-brochure-reveal className="scroll-mt-24 bg-[#f5f5f7] px-5 py-20 sm:px-8 sm:py-24 lg:py-32">
                        <div className="mx-auto grid max-w-[1440px] gap-12 lg:grid-cols-2 lg:gap-20">
                            <div>
                                <p className="text-xs font-semibold uppercase tracking-[0.16em] text-[#707070]">
                                    Sebelum mendaftar
                                </p>
                                <h2
                                    className="mt-4 text-4xl font-semibold leading-[1.06] tracking-[-0.04em] sm:text-5xl lg:text-6xl"
                                    style={{ fontFamily: '"SF Pro Display", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif' }}
                                >
                                    Persiapkan dokumenmu.
                                </h2>
                                <p className="mt-5 max-w-xl text-base leading-7 text-[#515154] sm:text-lg sm:leading-8">
                                    Pastikan data dan dokumen terbaca jelas agar proses verifikasi berjalan lancar.
                                </p>
                            </div>
                            <ul className="divide-y divide-[#d2d2d7] border-y border-[#d2d2d7]">
                                {requirements.map((requirement, index) => (
                                    <li key={requirement} className="flex items-start gap-5 py-5 sm:py-6">
                                        <span className="mt-0.5 w-7 shrink-0 text-sm font-semibold text-[#707070]">
                                            {String(index + 1).padStart(2, '0')}
                                        </span>
                                        <span className="text-base font-medium leading-7 text-[#333336]">{requirement}</span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </section>

                    <section id="alur-pendaftaran" data-brochure-reveal className="scroll-mt-24 bg-white px-5 py-20 sm:px-8 sm:py-24 lg:py-32">
                        <div className="mx-auto max-w-[1440px]">
                            <div className="max-w-3xl">
                                <p className="text-xs font-semibold uppercase tracking-[0.16em] text-[#707070]">
                                    Pendaftaran daring
                                </p>
                                <h2
                                    className="mt-4 text-4xl font-semibold leading-[1.06] tracking-[-0.04em] sm:text-5xl lg:text-6xl"
                                    style={{ fontFamily: '"SF Pro Display", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif' }}
                                >
                                    Empat langkah menuju awal yang baru.
                                </h2>
                            </div>
                            <ol className="mt-10 grid gap-x-8 border-t border-[#d2d2d7] sm:grid-cols-2 lg:grid-cols-4">
                                {registrationSteps.map((step, index) => (
                                    <li key={step} className="border-b border-[#d2d2d7] py-6 sm:py-8">
                                        <span className="text-sm font-semibold text-[#0071e3]">{String(index + 1).padStart(2, '0')}</span>
                                        <p className="mt-4 text-base font-semibold leading-7 tracking-tight text-[#1d1d1f]">{step}</p>
                                    </li>
                                ))}
                            </ol>
                        </div>
                    </section>

                    <section data-brochure-reveal className="bg-[#1d1d1f] px-5 py-20 text-center text-white sm:px-8 sm:py-24 lg:py-28">
                        <div className="mx-auto max-w-3xl">
                            <p className="text-xs font-semibold uppercase tracking-[0.16em] text-white/65">
                                SMK Al Mu'allim Kesugihan
                            </p>
                            <h2
                                className="mt-4 text-4xl font-semibold leading-[1.06] tracking-[-0.04em] sm:text-5xl lg:text-6xl"
                                style={{ fontFamily: '"SF Pro Display", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif' }}
                            >
                                Masa depanmu dimulai dari sini.
                            </h2>
                            <p className="mx-auto mt-5 max-w-xl text-base leading-7 text-white/75 sm:text-lg sm:leading-8">
                                Buka portal SPMB untuk mulai mendaftar dan mendapatkan informasi lebih lanjut.
                            </p>
                            <Link
                                href={homeHref}
                                className="mt-8 inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-[#1d1d1f] transition-colors hover:bg-[#e8e8ed] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#1d1d1f]"
                            >
                                Buka Portal SPMB <ArrowIcon />
                            </Link>
                        </div>
                    </section>
                </main>

                <footer className="border-t border-[#e2e2e5] bg-white px-5 py-6 text-center text-xs text-[#707070] sm:px-8">
                    © 2027 YAPESDAI · SMK Al Mu'allim Kesugihan
                </footer>
            </div>
        </>
    );
}
