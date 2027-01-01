import { Link } from '@inertiajs/react';

const iconGraphics = {
    users: (
        <>
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
        </>
    ),
    school: (
        <>
            <path d="m3 10 9-7 9 7" />
            <path d="M5 9v12h14V9M9 21v-7h6v7M3 21h18" />
        </>
    ),
    document: (
        <>
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
            <path d="M14 2v6h6M8 13h8M8 17h8" />
        </>
    ),
    wallet: (
        <>
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M3 9h18M16 15h.01M7 5V3h10v2" />
        </>
    ),
    calendar: (
        <>
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M16 3v4M8 3v4M3 10h18" />
        </>
    ),
    book: (
        <>
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z" />
            <path d="M8 7h8M8 11h8" />
        </>
    ),
    check: (
        <>
            <circle cx="12" cy="12" r="9" />
            <path d="m8 12 2.5 2.5L16 9" />
        </>
    ),
    chart: (
        <>
            <path d="M4 19V5M4 19h17" />
            <path d="m7 15 4-4 3 2 5-6" />
        </>
    ),
};

const toneStyles = {
    blue: 'bg-indigo-50 text-indigo-700 group-hover:bg-indigo-600 group-hover:text-white',
    gold: 'bg-amber-50 text-amber-700 group-hover:bg-amber-500 group-hover:text-white',
    green: 'bg-emerald-50 text-emerald-700 group-hover:bg-emerald-600 group-hover:text-white',
};

export default function DashboardKpiStrip({ items = [], compact = false }) {
    return (
        <section
            aria-label="Ringkasan cepat"
            className={`grid min-w-0 gap-3 ${
                compact
                    ? `grid-cols-2 ${items.length === 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-4'}`
                    : `grid-cols-1 sm:grid-cols-2 ${items.length === 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-4'}`
            }`}
        >
                {items.map((item) => {
                    const Wrapper = item.href ? Link : 'div';

                    return (
                    <Wrapper
                        key={item.label}
                        {...(item.href ? { href: item.href } : {})}
                        className={`group flex h-full min-h-[112px] min-w-0 items-center gap-3 rounded-2xl border border-slate-200/70 bg-white p-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] sm:p-4 ${
                            item.href ? 'transition-all duration-150 hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-indigo-500/20' : ''
                        }`}
                    >
                    <span className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-xl transition ${
                        item.ring ? 'bg-amber-50 text-amber-600' : (toneStyles[item.tone] ?? toneStyles.blue)
                    }`}>
                        {item.ring ? (
                            <span className="relative h-9 w-9" role="img" aria-label={item.ring.label}>
                                <svg viewBox="0 0 36 36" className="-rotate-90">
                                    <circle
                                        cx="18"
                                        cy="18"
                                        r="14"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="4"
                                        className="text-amber-100"
                                    />
                                    <circle
                                        cx="18"
                                        cy="18"
                                        r="14"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="4"
                                        strokeDasharray="87.96"
                                        strokeDashoffset={87.96 * (1 - Math.max(0, Math.min(100, item.ring.value)) / 100)}
                                        strokeLinecap="round"
                                        className={item.ring.tone ?? 'text-amber-500'}
                                    />
                                </svg>
                                <span className="absolute inset-0 flex items-center justify-center text-[9px] font-bold text-slate-700" aria-hidden="true">
                                    {Math.round(Math.max(0, Math.min(100, item.ring.value)))}%
                                </span>
                            </span>
                        ) : (
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="1.8"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                                className="h-5 w-5"
                                aria-hidden="true"
                            >
                                {iconGraphics[item.icon] ?? iconGraphics.document}
                            </svg>
                        )}
                    </span>
                    <span className="min-w-0 flex-1">
                        <span className="block truncate text-xs font-semibold text-slate-600">
                            {item.label}
                        </span>
                        <span className={`mt-0.5 block truncate font-bold text-slate-950 ${
                            item.details ? 'text-2xl leading-7' : 'text-lg leading-6'
                        }`}>
                            {item.value}
                        </span>
                        {item.details ? (
                            <span className="mt-2 grid grid-cols-3 gap-1.5">
                                {item.details.map((detail) => (
                                    <span key={detail.label} className="min-w-0 rounded-lg bg-slate-50 px-1.5 py-1 text-center">
                                        <span className="block truncate text-[10px] leading-3 text-slate-500">
                                            {detail.label}
                                        </span>
                                        <span className="block text-xs font-bold leading-4 text-slate-900">
                                            {detail.value}
                                        </span>
                                    </span>
                                ))}
                            </span>
                        ) : null}
                        {item.progress ? (
                            <span
                                role="img"
                                aria-label={item.progress.label}
                                className="mt-2 flex h-1 w-full overflow-hidden rounded-full bg-slate-100"
                            >
                                {item.progress.segments
                                    ? item.progress.segments.map((segment) => (
                                        <span
                                            key={segment.label}
                                            className={`h-full ${segment.tone}`}
                                            style={{ width: `${Math.max(0, Math.min(100, segment.value))}%` }}
                                        />
                                    ))
                                    : (
                                        <span
                                            className={`h-full rounded-full ${item.progress.tone ?? 'bg-indigo-600'}`}
                                            style={{ width: `${Math.max(0, Math.min(100, item.progress.value))}%` }}
                                        />
                                    )}
                            </span>
                        ) : null}
                        {item.detail ? (
                            <span className="mt-1 block truncate text-xs leading-4 text-slate-600">
                                {item.detail}
                            </span>
                        ) : null}
                    </span>
                    {item.href ? (
                        <span className="shrink-0 text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-indigo-600" aria-hidden="true">
                            →
                        </span>
                    ) : null}
                </Wrapper>
                );
            })}
        </section>
    );
}
