import { useRef, useState } from 'react';

const FRONT_ELEMENTS = [
    { id: 'certificate_title', label: 'Judul Sertifikat' },
    { id: 'certificate_number', label: 'Nomor Sertifikat' },
    { id: 'given_label', label: 'Label Penerima' },
    { id: 'student_name', label: 'Nama Siswa' },
    { id: 'details', label: 'Blok Keterangan' },
    { id: 'principal_signature', label: 'TTD Kepala Sekolah' },
    { id: 'instructor_signature', label: 'TTD Pimpinan / Instruktur' },
];

const BACK_ELEMENTS = [
    { id: 'heading_identity', label: 'Judul & Identitas Siswa' },
    { id: 'score_table', label: 'Tabel Nilai' },
    { id: 'criteria_box', label: 'Kriteria Penilaian' },
];

const FONT_FAMILIES = ['Times New Roman', 'Book Antiqua', 'Georgia', 'Arial', 'Custom Font'];

const CRITERIA = [
    ['0–59', 'Kurang (K)'],
    ['60–74', 'Cukup (C)'],
    ['75–89', 'Baik (B)'],
    ['90–100', 'Sangat Baik (SB)'],
];

function average(value) {
    return value === null || value === undefined
        ? '-'
        : new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(value);
}

function cssFontFamily(fontFamily) {
    return fontFamily === 'Custom Font' ? '"Certificate Custom"' : `"${fontFamily || 'Times New Roman'}"`;
}

function blockStyle(block, editable) {
    const style = block?.style ?? {};

    return {
        left: `${block?.x ?? 0}%`,
        top: `${block?.y ?? 0}%`,
        width: `${block?.width ?? 100}%`,
        height: block?.height !== null && block?.height !== undefined
            ? `${block.height}%`
            : undefined,
        fontFamily: cssFontFamily(style.font_family),
        fontSize: editable
            ? `${((Number(style.font_size) || 12) * 0.119).toFixed(4)}cqw`
            : `${style.font_size ?? 12}pt`,
        fontWeight: style.bold ? 700 : 400,
        fontStyle: style.italic ? 'italic' : 'normal',
        textDecoration: style.underline ? 'underline' : 'none',
        color: style.color ?? '#211b12',
        textAlign: style.text_align ?? 'left',
    };
}

function FrontElementContent({ id, certificate }) {
    switch (id) {
        case 'certificate_title':
            return <h2>SERTIFIKAT PKL</h2>;
        case 'certificate_number':
            return <p>No. {certificate.nomor_sertifikat}</p>;
        case 'given_label':
            return <p>diberikan kepada :</p>;
        case 'student_name':
            return <h2>{certificate.nama_siswa}</h2>;
        case 'details':
            return (
                <>
                    <p>Sekolah : SMK Al Mu&apos;allim Kesugihan</p>
                    <p>Konsentrasi Keahlian : {certificate.konsentrasi_keahlian}</p>
                    <p>Telah melaksanakan Praktik Kerja Lapangan (PKL) di {certificate.tempat_pkl}</p>
                    <p>terhitung mulai tanggal {certificate.tanggal_mulai} sampai {certificate.tanggal_selesai}</p>
                    <p>dengan hasil &quot;{certificate.predikat}&quot;</p>
                </>
            );
        case 'principal_signature':
            return (
                <>
                    <p>Kepala Sekolah</p>
                    <span className="certificate-signature-space" />
                    <p>Mochammad Habibulloh, M.Pd.</p>
                </>
            );
        case 'instructor_signature':
            return (
                <>
                    <p>{certificate.tempat_terbit}, {certificate.tanggal_sertifikat}</p>
                    <p>Pimpinan</p>
                    <span className="certificate-signature-space" />
                    <p>{certificate.nama_instruktur}</p>
                </>
            );
        default:
            return null;
    }
}

function BackElementContent({ id, certificate }) {
    switch (id) {
        case 'heading_identity':
            return (
                <>
                    <h2 className="certificate-back-heading">NILAI PRAKTIK KERJA LAPANGAN</h2>
                    <div className="certificate-identity">
                        <p><strong>Nama</strong><span>:</span>{certificate.nama_siswa}</p>
                        <p><strong>Konsentrasi Keahlian</strong><span>:</span>{certificate.konsentrasi_keahlian}</p>
                        <p><strong>Tempat PKL</strong><span>:</span>{certificate.tempat_pkl}</p>
                    </div>
                </>
            );
        case 'score_table':
            return (
                <table className="certificate-score-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Tujuan Pembelajaran</th>
                            <th>Skor</th>
                        </tr>
                    </thead>
                    <tbody>
                        {(certificate.tujuan_pembelajaran ?? []).map((objective, index) => (
                            <tr key={`${certificate.id}-${index}`}>
                                <td>{index + 1}</td>
                                <td>{objective.tujuan}</td>
                                <td>{objective.skor ?? '-'}</td>
                            </tr>
                        ))}
                        <tr className="certificate-score-summary">
                            <td colSpan="2">Rata - Rata</td>
                            <td>{average(certificate.rata_rata)}</td>
                        </tr>
                        <tr className="certificate-score-summary">
                            <td colSpan="2">Kriteria</td>
                            <td>{certificate.predikat}</td>
                        </tr>
                    </tbody>
                </table>
            );
        case 'criteria_box':
            return (
                <table className="certificate-criteria-table">
                    <thead>
                        <tr><th colSpan="2">Kriteria Penilaian</th></tr>
                    </thead>
                    <tbody>
                        {CRITERIA.map(([range, description]) => (
                            <tr key={range}><td>{range}</td><td>{description}</td></tr>
                        ))}
                    </tbody>
                </table>
            );
        default:
            return null;
    }
}

function LayoutBlock({
    side,
    element,
    certificate,
    editable,
    selected,
    onPointerDown,
    onResizePointerDown,
}) {
    const content = side === 'depan'
        ? <FrontElementContent id={element.id} certificate={certificate} />
        : <BackElementContent id={element.id} certificate={certificate} />;

    return (
        <div
            className={`certificate-layout-block${editable ? ' is-editable' : ''}${selected ? ' is-selected' : ''}`}
            data-label={editable ? element.label : undefined}
            style={blockStyle(element.layout, editable)}
            onPointerDown={editable ? (event) => onPointerDown(event, element.id, 'move') : undefined}
        >
            {content}
            {editable && selected && (
                <button
                    type="button"
                    className="certificate-resize-handle"
                    aria-label={`Ubah lebar ${element.label}`}
                    onPointerDown={(event) => onResizePointerDown(event, element.id)}
                />
            )}
        </div>
    );
}

export function CertificateLayoutSheet({
    side,
    certificate,
    background,
    layout,
    editable = false,
    selectedElement = null,
    onPointerDown,
    onResizePointerDown,
    onClearSelection,
    canvasRef,
    onPointerMove,
    onPointerUp,
}) {
    const elements = (side === 'depan' ? FRONT_ELEMENTS : BACK_ELEMENTS).map((definition) => ({
        ...definition,
        layout: layout?.[definition.id],
    }));

    return (
        <div
            ref={canvasRef}
            className={`certificate-canvas relative mx-auto aspect-[297/210] w-full max-w-4xl overflow-hidden rounded-lg border border-slate-200 bg-white shadow${editable ? ' is-designer-canvas' : ' is-print-canvas'}`}
            onPointerMove={editable ? onPointerMove : undefined}
            onPointerUp={editable ? onPointerUp : undefined}
            onPointerCancel={editable ? onPointerUp : undefined}
        >
            <article
                className={`certificate-sheet certificate-${side}`}
                onClick={editable ? (event) => {
                    if (event.target === event.currentTarget) {
                        onClearSelection();
                    }
                } : undefined}
            >
                {background && (
                    <img
                        src={background}
                        alt=""
                        aria-hidden="true"
                        draggable="false"
                        className="pointer-events-none absolute inset-0 z-0 h-full w-full select-none object-fill"
                    />
                )}
                {elements.map((element) => (
                    <LayoutBlock
                        key={element.id}
                        side={side}
                        element={element}
                        certificate={certificate}
                        editable={editable}
                        selected={selectedElement === element.id}
                        onPointerDown={onPointerDown}
                        onResizePointerDown={onResizePointerDown}
                    />
                ))}
            </article>
        </div>
    );
}

export default function CertificateLayoutDesigner({
    layouts,
    background,
    certificate,
    hasCustomFont,
    errors = {},
    onLayoutChange,
}) {
    const [side, setSide] = useState('depan');
    const [selectedElement, setSelectedElement] = useState(null);
    const canvasRef = useRef(null);
    const gesture = useRef(null);
    const sideLayout = layouts?.[side] ?? {};
    const selectedBlock = selectedElement ? sideLayout[selectedElement] : null;
    const selectedStyle = selectedBlock?.style ?? {};
    const layoutErrors = Object.entries(errors)
        .filter(([field]) => field.startsWith('layout_depan.') || field.startsWith('layout_belakang.'))
        .map(([, message]) => message);

    const updateBlock = (elementId, updater) => {
        const currentLayout = layouts?.[side] ?? {};
        const block = currentLayout[elementId];

        if (!block) {
            return;
        }

        onLayoutChange(side, {
            ...currentLayout,
            [elementId]: updater(block),
        });
    };

    const updateStyle = (key, value) => {
        updateBlock(selectedElement, (block) => ({
            ...block,
            style: { ...block.style, [key]: value },
        }));
    };

    const beginGesture = (event, elementId, mode) => {
        event.preventDefault();
        event.stopPropagation();

        const block = sideLayout[elementId];
        const rect = canvasRef.current?.getBoundingClientRect();

        if (!block || !rect) {
            return;
        }

        setSelectedElement(elementId);
        gesture.current = {
            pointerId: event.pointerId,
            side,
            elementId,
            mode,
            startX: event.clientX,
            startY: event.clientY,
            rect,
            x: block.x,
            y: block.y,
            width: block.width,
            height: block.height,
        };
        canvasRef.current.setPointerCapture(event.pointerId);
    };

    const moveGesture = (event) => {
        const currentGesture = gesture.current;

        if (!currentGesture || currentGesture.pointerId !== event.pointerId) {
            return;
        }

        const { rect, side: gestureSide, elementId, mode } = currentGesture;
        const currentLayout = layouts?.[gestureSide] ?? {};
        const block = currentLayout[elementId];
        const deltaX = ((event.clientX - currentGesture.startX) / rect.width) * 100;
        const deltaY = ((event.clientY - currentGesture.startY) / rect.height) * 100;

        if (!block) {
            return;
        }

        const nextBlock = mode === 'resize'
            ? { ...block, width: Math.min(100 - currentGesture.x, Math.max(8, currentGesture.width + deltaX)) }
            : {
                ...block,
                x: Math.min(100 - currentGesture.width, Math.max(0, currentGesture.x + deltaX)),
                y: Math.min(100 - currentGesture.height, Math.max(0, currentGesture.y + deltaY)),
            };

        onLayoutChange(gestureSide, {
            ...currentLayout,
            [elementId]: nextBlock,
        });
    };

    const endGesture = (event) => {
        if (gesture.current?.pointerId === event.pointerId) {
            gesture.current = null;
        }
    };

    const centerHorizontally = () => {
        if (!selectedBlock) {
            return;
        }

        updateBlock(selectedElement, (block) => ({
            ...block,
            x: (100 - block.width) / 2,
        }));
    };

    return (
        <section className="certificate-designer">
            <div className="flex flex-col gap-3 border-t border-slate-100 pt-5">
                <div>
                    <h3 className="text-base font-semibold text-slate-900">Tata letak visual</h3>
                    <p className="mt-1 text-sm text-slate-500">
                        Seret blok untuk mengatur posisi dan tarik sudut kanan bawah untuk mengubah lebarnya. Tinggi blok dapat diatur dari toolbar.
                    </p>
                    {layoutErrors.length > 0 && (
                        <ul className="mt-2 list-inside list-disc text-sm text-rose-700" role="alert">
                            {layoutErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}
                        </ul>
                    )}
                </div>

                <div className="flex flex-wrap gap-2" role="tablist" aria-label="Sisi sertifikat">
                    {[
                        ['depan', 'Sisi Depan'],
                        ['belakang', 'Sisi Belakang'],
                    ].map(([value, label]) => (
                        <button
                            key={value}
                            type="button"
                            role="tab"
                            aria-selected={side === value}
                            onClick={() => {
                                setSide(value);
                                setSelectedElement(null);
                            }}
                            className={`rounded-lg px-4 py-2 text-sm font-semibold ${
                                side === value
                                    ? 'bg-blue-700 text-white'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                            }`}
                        >
                            {label}
                        </button>
                    ))}
                </div>

                {selectedBlock && (
                    <div className="certificate-designer-toolbar" aria-label="Pemformatan blok terpilih">
                        <label className="text-xs font-medium text-slate-600">
                            Font
                            <select
                                value={selectedStyle.font_family ?? 'Times New Roman'}
                                onChange={(event) => updateStyle('font_family', event.target.value)}
                                className="block rounded-md border-slate-300 py-1 text-xs"
                            >
                                {FONT_FAMILIES.map((fontFamily) => (
                                    <option
                                        key={fontFamily}
                                        value={fontFamily}
                                        disabled={fontFamily === 'Custom Font' && !hasCustomFont}
                                    >
                                        {fontFamily}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="text-xs font-medium text-slate-600">
                            Ukuran (pt)
                            <input
                                type="number"
                                min="4"
                                max="96"
                                step="0.5"
                                value={selectedStyle.font_size ?? 12}
                                onChange={(event) => {
                                    const nextSize = Number(event.target.value);
                                    updateStyle('font_size', Math.max(4, Math.min(96, nextSize || 4)));
                                }}
                                className="block w-20 rounded-md border-slate-300 py-1 text-xs"
                            />
                        </label>
                        <label className="text-xs font-medium text-slate-600">
                            Tinggi blok (%)
                            <input
                                type="number"
                                min="4"
                                max={Math.max(4, 100 - Number(selectedBlock.y || 0))}
                                step="1"
                                value={selectedBlock.height ?? 20}
                                onChange={(event) => {
                                    const nextHeight = Number(event.target.value);
                                    updateBlock(selectedElement, (block) => ({
                                        ...block,
                                        height: Math.max(
                                            4,
                                            Math.min(100 - Number(block.y || 0), nextHeight || 4),
                                        ),
                                    }));
                                }}
                                className="block w-24 rounded-md border-slate-300 py-1 text-xs"
                            />
                        </label>
                        <button
                            type="button"
                            aria-pressed={Boolean(selectedStyle.bold)}
                            onClick={() => updateStyle('bold', !selectedStyle.bold)}
                            className="certificate-format-button font-bold"
                            title="Tebal"
                        >
                            B
                        </button>
                        <button
                            type="button"
                            aria-pressed={Boolean(selectedStyle.italic)}
                            onClick={() => updateStyle('italic', !selectedStyle.italic)}
                            className="certificate-format-button italic"
                            title="Miring"
                        >
                            I
                        </button>
                        <button
                            type="button"
                            aria-pressed={Boolean(selectedStyle.underline)}
                            onClick={() => updateStyle('underline', !selectedStyle.underline)}
                            className="certificate-format-button underline"
                            title="Garis bawah"
                        >
                            U
                        </button>
                        <label className="text-xs font-medium text-slate-600">
                            Warna
                            <input
                                type="color"
                                value={selectedStyle.color ?? '#211b12'}
                                onChange={(event) => updateStyle('color', event.target.value)}
                                className="mt-1 block h-8 w-12 cursor-pointer rounded border border-slate-300 p-0.5"
                            />
                        </label>
                        <div className="flex items-center gap-1" role="group" aria-label="Perataan teks">
                            {[
                                ['left', 'Kiri'],
                                ['center', 'Tengah'],
                                ['right', 'Kanan'],
                            ].map(([value, label]) => (
                                <button
                                    key={value}
                                    type="button"
                                    aria-label={`Rata ${label.toLowerCase()}`}
                                    aria-pressed={(selectedStyle.text_align ?? 'left') === value}
                                    onClick={() => updateStyle('text_align', value)}
                                    className="certificate-format-button"
                                >
                                    {label}
                                </button>
                            ))}
                        </div>
                        <button
                            type="button"
                            onClick={centerHorizontally}
                            className="rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-800 hover:bg-blue-100"
                        >
                            Pusatkan Horizontal (Center X)
                        </button>
                    </div>
                )}
            </div>

            <CertificateLayoutSheet
                side={side}
                certificate={certificate}
                background={background?.[side]}
                layout={sideLayout}
                editable
                selectedElement={selectedElement}
                onPointerDown={(event, elementId) => beginGesture(event, elementId, 'move')}
                onResizePointerDown={(event, elementId) => beginGesture(event, elementId, 'resize')}
                onClearSelection={() => setSelectedElement(null)}
                canvasRef={canvasRef}
                onPointerMove={moveGesture}
                onPointerUp={endGesture}
            />
        </section>
    );
}
