import { usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const ONE_SIGNAL_SDK_URL = 'https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js';
const ONE_SIGNAL_APP_ID = import.meta.env.VITE_ONESIGNAL_APP_ID;
const SDK_PROMISE_KEY = '__siakadOneSignalSdkPromise';
const INIT_PROMISE_KEY = '__siakadOneSignalInitPromise';

function loadOneSignalSdk() {
    if (window[SDK_PROMISE_KEY]) {
        return window[SDK_PROMISE_KEY];
    }

    const sdkPromise = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = ONE_SIGNAL_SDK_URL;
        script.async = true;
        script.dataset.onesignalSdk = 'true';
        script.onload = resolve;
        script.onerror = () => reject(new Error('SDK OneSignal gagal dimuat.'));
        document.head.appendChild(script);
    });

    window[SDK_PROMISE_KEY] = sdkPromise.catch((error) => {
        window[SDK_PROMISE_KEY] = null;
        throw error;
    });

    return window[SDK_PROMISE_KEY];
}

function initializeOneSignal(appId) {
    if (window[INIT_PROMISE_KEY]) {
        return window[INIT_PROMISE_KEY];
    }

    window.OneSignalDeferred = window.OneSignalDeferred || [];

    const initializationPromise = new Promise((resolve, reject) => {
        window.OneSignalDeferred.push(async (OneSignal) => {
            try {
                await OneSignal.init({
                    appId,
                    allowLocalhostAsSecureOrigin: ['localhost', '127.0.0.1'].includes(window.location.hostname),
                    serviceWorkerPath: 'OneSignalSDKWorker.js',
                    serviceWorkerParam: { scope: '/' },
                });
                resolve(OneSignal);
            } catch (error) {
                reject(error);
            }
        });

        loadOneSignalSdk().catch(reject);
    });

    window[INIT_PROMISE_KEY] = initializationPromise.catch((error) => {
        window[INIT_PROMISE_KEY] = null;
        throw error;
    });

    return window[INIT_PROMISE_KEY];
}

function getBrowserPermission() {
    if (typeof window === 'undefined' || !('Notification' in window)) {
        return 'unsupported';
    }

    return window.Notification.permission;
}

export default function GuruPushNotifications() {
    const { auth = {} } = usePage().props;
    const userId = auth?.user?.id;
    const [permission, setPermission] = useState('default');
    const [oneSignal, setOneSignal] = useState(null);
    const [optedIn, setOptedIn] = useState(null);
    const [isActivating, setIsActivating] = useState(false);
    const [isRetrying, setIsRetrying] = useState(false);
    const [isDeniedNoticeDismissed, setIsDeniedNoticeDismissed] = useState(false);
    const [integrationError, setIntegrationError] = useState('');
    const optInAttempted = useRef(false);

    useEffect(() => {
        if (!userId) {
            return undefined;
        }

        let isMounted = true;
        optInAttempted.current = false;
        setOneSignal(null);
        setOptedIn(null);
        setIntegrationError('');

        if (!ONE_SIGNAL_APP_ID) {
            setIntegrationError('OneSignal belum dikonfigurasi. Tambahkan VITE_ONESIGNAL_APP_ID ke environment lalu build ulang.');

            return () => {
                isMounted = false;
            };
        }

        initializeOneSignal(ONE_SIGNAL_APP_ID)
            .then(async (sdk) => {
                await sdk.login(String(userId));

                if (isMounted) {
                    setOneSignal(() => sdk);
                }
            })
            .catch((error) => {
                console.error('Inisialisasi OneSignal gagal:', error);

                if (isMounted) {
                    setIntegrationError('Notifikasi belum dapat diinisialisasi. Periksa koneksi dan konfigurasi OneSignal, lalu muat ulang halaman.');
                }
            });

        return () => {
            isMounted = false;
        };
    }, [userId]);

    useEffect(() => {
        const updatePermission = () => {
            try {
                setPermission(getBrowserPermission());
            } catch (error) {
                console.error('Gagal membaca izin notifikasi browser:', error);
                setPermission('unsupported');
            }
        };

        updatePermission();
        window.addEventListener('focus', updatePermission);
        document.addEventListener('visibilitychange', updatePermission);

        return () => {
            window.removeEventListener('focus', updatePermission);
            document.removeEventListener('visibilitychange', updatePermission);
        };
    }, []);

    useEffect(() => {
        if (!oneSignal) {
            return undefined;
        }

        const updateSubscription = (event) => {
            const subscriptionStatus = event?.current?.optedIn ?? oneSignal.User.PushSubscription.optedIn;
            setOptedIn(typeof subscriptionStatus === 'boolean' ? subscriptionStatus : null);
        };
        const updatePermissionAndSubscription = () => {
            setPermission(getBrowserPermission());
            updateSubscription();
        };

        oneSignal.Notifications.addEventListener('permissionChange', updatePermissionAndSubscription);
        oneSignal.User.PushSubscription.addEventListener('change', updateSubscription);
        updatePermissionAndSubscription();

        return () => {
            oneSignal.Notifications.removeEventListener('permissionChange', updatePermissionAndSubscription);
            oneSignal.User.PushSubscription.removeEventListener('change', updateSubscription);
        };
    }, [oneSignal]);

    useEffect(() => {
        if (permission !== 'granted' || optedIn !== false || !oneSignal || optInAttempted.current) {
            return undefined;
        }

        let isMounted = true;
        optInAttempted.current = true;

        (async () => {
            try {
                await oneSignal.User.PushSubscription.optIn();
                const subscriptionStatus = oneSignal.User.PushSubscription.optedIn;

                if (isMounted && typeof subscriptionStatus === 'boolean') {
                    setOptedIn(subscriptionStatus);
                }
            } catch (error) {
                console.error('Pendaftaran push OneSignal gagal:', error);

                if (isMounted) {
                    setIntegrationError('Izin browser sudah aktif, tetapi perangkat belum berhasil didaftarkan untuk menerima notifikasi.');
                }
            }
        })();

        return () => {
            isMounted = false;
        };
    }, [oneSignal, optedIn, permission]);

    async function handleActivateNotifications() {
        if (!oneSignal || isActivating) {
            return;
        }

        setIsActivating(true);
        setIntegrationError('');

        try {
            const permissionRequest = oneSignal.Notifications.requestPermission();
            await permissionRequest;
            setPermission(getBrowserPermission());
        } catch (error) {
            console.error('Permintaan izin notifikasi gagal:', error);
            setIntegrationError('Permintaan izin tidak berhasil. Coba lagi atau periksa pengaturan notifikasi browser.');
        } finally {
            setIsActivating(false);
        }
    }

    async function handleRetrySubscription() {
        if (!oneSignal || isRetrying) {
            return;
        }

        setIsRetrying(true);
        setIntegrationError('');

        try {
            await oneSignal.User.PushSubscription.optIn();
            const subscriptionStatus = oneSignal.User.PushSubscription.optedIn;
            setOptedIn(typeof subscriptionStatus === 'boolean' ? subscriptionStatus : null);
        } catch (error) {
            console.error('Pendaftaran ulang push OneSignal gagal:', error);
            setIntegrationError('Perangkat belum berhasil didaftarkan. Periksa koneksi lalu coba lagi.');
        } finally {
            setIsRetrying(false);
        }
    }

    if (!userId) {
        return null;
    }

    return (
        <>
            {permission === 'default' && (
                <div
                    className="fixed inset-0 z-[9999] flex items-center justify-center overflow-y-auto bg-slate-950/75 px-4 py-8 backdrop-blur-sm"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="guru-push-modal-title"
                    aria-describedby="guru-push-modal-description"
                >
                    <section className="w-full max-w-lg rounded-3xl border border-white/60 bg-white p-6 shadow-2xl sm:p-8">
                        <div className="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-50 text-brand-blue">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" className="h-8 w-8" aria-hidden="true">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" />
                            </svg>
                        </div>
                        <div className="mt-5 text-center">
                            <h2 id="guru-push-modal-title" className="text-xl font-bold text-slate-900 sm:text-2xl">
                                Aktifkan Pengingat Nilai
                            </h2>
                            <p id="guru-push-modal-description" className="mt-3 text-sm leading-6 text-slate-600">
                                Izinkan notifikasi agar pengingat input nilai dapat dikirim ke perangkat ini. Setelah menekan tombol, pilih
                                {' '}<span className="font-semibold text-slate-800">Izinkan / Allow</span> pada pop-up browser.
                            </p>
                        </div>

                        {integrationError && (
                            <p role="alert" className="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm leading-5 text-rose-800">
                                {integrationError}
                            </p>
                        )}

                        <button
                            type="button"
                            onClick={handleActivateNotifications}
                            disabled={!oneSignal || isActivating}
                            className="mt-6 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand-blue px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-brand-navy focus:outline-none focus:ring-4 focus:ring-blue-200 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {isActivating ? 'Menunggu izin browser…' : !oneSignal ? 'Menyiapkan notifikasi…' : 'Aktifkan Notifikasi Pengingat'}
                        </button>
                        <p className="mt-3 text-center text-xs leading-5 text-slate-500">
                            Pengaturan ini hanya untuk notifikasi pada akun guru Anda di perangkat ini.
                        </p>
                    </section>
                </div>
            )}

            {permission === 'denied' && !isDeniedNoticeDismissed && (
                <div role="alert" className="mb-5 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-950 shadow-sm">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="mt-0.5 h-5 w-5 shrink-0 text-amber-700" aria-hidden="true">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M12 9v3m0 4h.01M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.1a2 2 0 0 0-3.4 0Z" />
                    </svg>
                    <div className="min-w-0 flex-1">
                        <p className="text-sm font-bold">Notifikasi browser sedang diblokir</p>
                        <p className="mt-1 text-sm leading-6 text-amber-900">
                            Klik ikon gembok atau pengaturan situs di sebelah alamat website, buka{' '}
                            <span className="font-semibold">Notifikasi</span>, ubah menjadi{' '}
                            <span className="font-semibold">Izinkan</span>, lalu muat ulang halaman ini.
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={() => setIsDeniedNoticeDismissed(true)}
                        aria-label="Tutup panduan notifikasi"
                        className="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-amber-800 transition hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-500"
                    >
                        <svg viewBox="0 0 20 20" fill="currentColor" className="h-5 w-5" aria-hidden="true">
                            <path d="M4.22 4.22a.75.75 0 0 1 1.06 0L10 8.94l4.72-4.72a.75.75 0 1 1 1.06 1.06L11.06 10l4.72 4.72a.75.75 0 0 1-1.06 1.06L10 11.06l-4.72 4.72a.75.75 0 0 1-1.06-1.06L8.94 10 4.22 5.28a.75.75 0 0 1 0-1.06Z" />
                        </svg>
                    </button>
                </div>
            )}

            {permission === 'granted' && optedIn === false && (
                <div role="status" className="mb-5 flex flex-col gap-3 rounded-2xl border border-blue-200 bg-blue-50 p-4 text-blue-950 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p className="text-sm font-bold">Izin notifikasi aktif, pendaftaran perangkat belum selesai</p>
                        <p className="mt-1 text-sm leading-5 text-blue-900">
                            Aktifkan ulang agar perangkat ini dapat menerima pengingat.
                        </p>
                        {integrationError && <p role="alert" className="mt-2 text-sm text-rose-700">{integrationError}</p>}
                    </div>
                    <button
                        type="button"
                        onClick={handleRetrySubscription}
                        disabled={!oneSignal || isRetrying}
                        className="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg bg-brand-blue px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-navy focus:outline-none focus:ring-2 focus:ring-blue-300 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {isRetrying ? 'Mengaktifkan…' : 'Coba Aktifkan'}
                    </button>
                </div>
            )}

            {permission === 'granted' && integrationError && optedIn !== false && (
                <div role="alert" className="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm leading-5 text-rose-800">
                    {integrationError}
                </div>
            )}

            {permission === 'unsupported' && (
                <div role="status" className="mb-5 rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 text-sm text-slate-700">
                    Browser ini belum mendukung notifikasi web. Anda tetap dapat menggunakan dashboard seperti biasa.
                </div>
            )}
        </>
    );
}
