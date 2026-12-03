import DashboardLayout from '@/Layouts/DashboardLayout';
import roleNavigationItems from '@/Components/RoleNavigationItems';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { createPortal } from 'react-dom';
import { CertificateLayoutSheet } from './CertificateLayoutDesigner';
import './print.css';

export default function SertifikatPklPrint({
    certificates = [],
    kelasId = '',
    kelasNama = '',
    latar = {},
    tataLetak = {},
    fontKhusus = {},
}) {
    const [portalTarget, setPortalTarget] = useState(null);

    useEffect(() => {
        setPortalTarget(document.body);
    }, []);

    useEffect(() => {
        if (certificates.length === 0 || !portalTarget) {
            return undefined;
        }

        let timer;
        let cancelled = false;
        const backgroundImagesReady = Promise.all(
            Array.from(document.querySelectorAll('.certificate-sheet img')).map((image) => {
                if (image.complete) {
                    return Promise.resolve();
                }

                return new Promise((resolve) => {
                    const finish = () => resolve();
                    image.addEventListener('load', finish, { once: true });
                    image.addEventListener('error', finish, { once: true });
                });
            }),
        );

        Promise.all([document.fonts.ready, backgroundImagesReady]).then(() => {
            if (!cancelled) {
                timer = window.setTimeout(() => window.print(), 800);
            }
        });

        return () => {
            cancelled = true;
            window.clearTimeout(timer);
        };
    }, [certificates.length, portalTarget]);

    return (
        <>
            <DashboardLayout
                title="Cetak Sertifikat PKL"
                subtitle={kelasNama}
                roleLabel="Kepala Konsentrasi Keahlian"
                navigation={roleNavigationItems('guru', 'sertifikat-pkl', { isKaprogPkl: true })}
            >
                <Head title="Cetak Sertifikat PKL" />
                {fontKhusus.url && (
                    <style>{`
                        @font-face {
                            font-family: "Certificate Custom";
                            src: url("${fontKhusus.url}") format("${fontKhusus.format}");
                            font-display: swap;
                        }
                    `}</style>
                )}
                <div className="certificate-print-control">
                    <Link
                        href={route('guru.sertifikat-pkl.index', { kelas_id: kelasId })}
                        className="certificate-back-link"
                    >
                        Kembali ke daftar
                    </Link>
                    {certificates.length > 0 && (
                        <button type="button" onClick={() => window.print()} className="certificate-print-button">
                            Cetak / Simpan PDF
                        </button>
                    )}
                </div>
            </DashboardLayout>
            {portalTarget && createPortal(
                <main id="area-cetak-sertifikat" className="certificate-print-area">
                    {certificates.length === 0 ? (
                        <div className="certificate-empty-state">
                            Tidak ada data PKL lengkap yang siap dicetak pada kelas ini.
                        </div>
                    ) : certificates.map((certificate) => (
                        <div key={certificate.id} className="certificate-pair">
                            <CertificateLayoutSheet
                                side="depan"
                                certificate={certificate}
                                background={latar.depan}
                                layout={tataLetak.depan}
                            />
                            <CertificateLayoutSheet
                                side="belakang"
                                certificate={certificate}
                                background={latar.belakang}
                                layout={tataLetak.belakang}
                            />
                        </div>
                    ))}
                </main>,
                portalTarget,
            )}
        </>
    );
}
