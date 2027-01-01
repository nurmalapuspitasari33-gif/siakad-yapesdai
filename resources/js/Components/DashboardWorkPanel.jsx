import { Link } from '@inertiajs/react';

export default function DashboardWorkPanel({
    title,
    description,
    actionHref,
    actionLabel,
    className = '',
    contentClassName = '',
    children,
}) {
    return (
        <section className={`min-w-0 overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)] ${className}`}>
            <header className="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 bg-slate-50/40 px-4 py-4 sm:px-5">
                <div className="min-w-0">
                    <h2 className="text-base font-semibold tracking-tight text-slate-900">{title}</h2>
                    {description && (
                        <p className="mt-1 text-sm leading-5 text-slate-600">{description}</p>
                    )}
                </div>
                {actionHref && actionLabel && (
                    <Link
                        href={actionHref}
                        className="inline-flex min-h-9 shrink-0 items-center rounded-full border border-indigo-100 bg-white px-3 py-1 text-xs font-semibold text-indigo-700 transition-all duration-150 hover:bg-indigo-50"
                    >
                        {actionLabel} <span aria-hidden="true">→</span>
                    </Link>
                )}
            </header>
            <div className={`p-4 sm:p-5 ${contentClassName}`}>{children}</div>
        </section>
    );
}

