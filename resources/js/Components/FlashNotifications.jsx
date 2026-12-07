import { usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

export default function FlashNotifications() {
    const { flash = {} } = usePage().props;
    const nextNotificationId = useRef(0);
    const [notification, setNotification] = useState(null);

    useEffect(() => {
        const type = flash.error ? 'error' : flash.success ? 'success' : null;
        const message = flash.error || flash.success;

        if (!type || !message) {
            return;
        }

        nextNotificationId.current += 1;
        setNotification({
            id: nextNotificationId.current,
            type,
            message,
        });
    }, [flash.error, flash.success]);

    useEffect(() => {
        if (!notification || notification.type === 'error') {
            return undefined;
        }

        const timeout = window.setTimeout(() => {
            setNotification((currentNotification) => (
                currentNotification?.id === notification.id ? null : currentNotification
            ));
        }, 5000);

        return () => window.clearTimeout(timeout);
    }, [notification]);

    if (!notification) {
        return null;
    }

    const isError = notification.type === 'error';

    return (
        <div className="pointer-events-none fixed inset-x-4 bottom-4 z-[70] flex justify-end sm:inset-x-auto sm:right-6 sm:bottom-6">
            <div
                role={isError ? 'alert' : 'status'}
                aria-live={isError ? 'assertive' : 'polite'}
                aria-atomic="true"
                className={`pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-2xl border bg-white px-4 py-3.5 text-sm shadow-xl ${
                    isError
                        ? 'border-rose-200 text-rose-800'
                        : 'border-emerald-200 text-emerald-800'
                }`}
            >
                <span
                    className={`mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full ${
                        isError ? 'bg-rose-100' : 'bg-emerald-100'
                    }`}
                >
                    {isError ? (
                        <svg
                            aria-hidden="true"
                            className="h-4 w-4"
                            fill="none"
                            viewBox="0 0 20 20"
                            stroke="currentColor"
                            strokeWidth="2"
                        >
                            <path strokeLinecap="round" strokeLinejoin="round" d="M6 6l8 8M14 6l-8 8" />
                        </svg>
                    ) : (
                        <svg
                            aria-hidden="true"
                            className="h-4 w-4"
                            fill="none"
                            viewBox="0 0 20 20"
                            stroke="currentColor"
                            strokeWidth="2"
                        >
                            <path strokeLinecap="round" strokeLinejoin="round" d="m5 10 3 3 7-7" />
                        </svg>
                    )}
                </span>
                <p className="min-w-0 flex-1 pt-1 font-semibold">{notification.message}</p>
                <button
                    type="button"
                    aria-label="Tutup notifikasi"
                    onClick={() => setNotification(null)}
                    className="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                >
                    <svg aria-hidden="true" className="h-4 w-4" fill="none" viewBox="0 0 20 20" stroke="currentColor" strokeWidth="2">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M6 6l8 8M14 6l-8 8" />
                    </svg>
                </button>
            </div>
        </div>
    );
}
