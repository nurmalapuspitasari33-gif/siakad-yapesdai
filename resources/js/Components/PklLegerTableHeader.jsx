const baseHeaderCell = 'border border-slate-300 px-1 py-0.5 text-center align-middle font-semibold text-slate-800';
const headerCell = `${baseHeaderCell} bg-slate-100 leading-tight`;
const stickyHeaderCell = `${baseHeaderCell} bg-slate-50 leading-tight sticky z-20`;
const objectiveHeaderCell = `${headerCell} whitespace-normal break-words leading-snug text-center align-middle px-3 py-2.5`;
const metadataHeaderCell = `${headerCell} min-w-[200px]`;

function columnWidths(objectiveCount, compact) {
    return compact
        ? [
            40, 220, 100,
            ...Array.from({ length: objectiveCount }, () => 110),
            240, 200, 200, 200, 100, 100, 140, 240,
        ]
        : [
            48, 210, 115,
            ...Array.from({ length: objectiveCount }, () => [74, 260]).flat(),
            200, 200, 200, 200, 200, 200, 200, 200, 200, 200,
        ];
}

export function getPklLegerTableWidth(objectiveCount, compact = false) {
    return columnWidths(objectiveCount, compact).reduce((total, width) => total + width, 0);
}

export default function PklLegerTableHeader({ objectives = [], compact = false }) {
    const widths = columnWidths(objectives.length, compact);
    const dateColumnCount = compact ? 3 : 5;
    const numberWidth = compact ? 40 : 48;
    const nameWidth = compact ? 220 : 210;
    const nisnWidth = compact ? 100 : 115;

    return (
        <>
            <colgroup>
                {widths.map((width, index) => (
                    <col key={index} style={{ width: `${width}px` }} />
                ))}
            </colgroup>
            <thead className="text-xs leading-tight">
                <tr>
                    <th
                        rowSpan={compact ? 2 : 3}
                        className={compact
                            ? `${headerCell} sticky left-0 z-20`
                            : `${stickyHeaderCell} left-0 min-w-[48px] w-[48px]`}
                        style={{ width: `${numberWidth}px` }}
                    >
                        NO
                    </th>
                    <th
                        rowSpan={compact ? 2 : 3}
                        className={compact
                            ? `${headerCell} sticky z-20`
                            : `${stickyHeaderCell} border-r min-w-[210px]`}
                        style={{ left: `${numberWidth}px`, width: `${nameWidth}px` }}
                    >
                        NAMA SISWA
                    </th>
                    <th
                        rowSpan={compact ? 2 : 3}
                        className={compact
                            ? `${headerCell} sticky z-20`
                            : `${stickyHeaderCell} min-w-[115px]`}
                        style={{ left: `${numberWidth + nameWidth}px`, width: `${nisnWidth}px` }}
                    >
                        NISN
                    </th>
                    <th colSpan={objectives.length * (compact ? 1 : 2)} className={headerCell}>TUJUAN PEMBELAJARAN</th>
                    <th rowSpan={compact ? 2 : 3} className={compact ? headerCell : metadataHeaderCell}>CATATAN</th>
                    <th colSpan={dateColumnCount} className={headerCell}>DATA PKL</th>
                    <th colSpan={3} className={headerCell}>KETIDAKHADIRAN</th>
                    <th rowSpan={compact ? 2 : 3} className={compact ? headerCell : metadataHeaderCell}>CATATAN WALI KELAS</th>
                </tr>
                {compact ? (
                    <tr>
                        {objectives.map((objective, index) => (
                            <th key={`${index}-${objective.tujuan}`} className={headerCell}>NILAI TP {index + 1}</th>
                        ))}
                        <th className={headerCell}>TEMPAT PKL</th>
                        <th className={headerCell}>NAMA PEMBIMBING</th>
                        <th className={headerCell}>NAMA INSTRUKTUR</th>
                        <th className={headerCell}>SAKIT</th>
                        <th className={headerCell}>IZIN</th>
                        <th className={headerCell}>TANPA KETERANGAN</th>
                    </tr>
                ) : (
                    <>
                        <tr>
                            {objectives.map((objective, index) => (
                                <th
                                    key={`${index}-${objective.tujuan}`}
                                    colSpan={2}
                                    className={`${objectiveHeaderCell} px-3 py-2.5 text-center`}
                                    style={{
                                        whiteSpace: 'normal',
                                        wordBreak: 'break-word',
                                        overflowWrap: 'break-word',
                                        lineHeight: '1.35',
                                        verticalAlign: 'middle',
                                    }}
                                >
                                    {index + 1}. {objective.tujuan}
                                </th>
                            ))}
                            <th colSpan={2} className={headerCell}>TANGGAL PKL</th>
                            <th rowSpan={2} className={compact ? headerCell : metadataHeaderCell}>TEMPAT PKL</th>
                            <th rowSpan={2} className={compact ? headerCell : metadataHeaderCell}>NAMA PEMBIMBING</th>
                            <th rowSpan={2} className={compact ? headerCell : metadataHeaderCell}>NAMA INSTRUKTUR</th>
                            <th rowSpan={2} className={compact ? headerCell : metadataHeaderCell}>SAKIT</th>
                            <th rowSpan={2} className={compact ? headerCell : metadataHeaderCell}>IZIN</th>
                            <th rowSpan={2} className={compact ? headerCell : metadataHeaderCell}>TANPA KETERANGAN</th>
                        </tr>
                        <tr>
                            {objectives.flatMap((objective, index) => [
                                <th
                                    key={`${index}-score`}
                                    className={`${headerCell} min-w-[74px] w-[74px]`}
                                    style={{ width: '74px', minWidth: '74px' }}
                                >
                                    SKOR
                                </th>,
                                <th
                                    key={`${index}-description`}
                                    className={`${headerCell} min-w-[260px]`}
                                    style={{ width: '260px', minWidth: '260px' }}
                                >
                                    DESKRIPSI
                                </th>,
                            ])}
                            <th className={compact ? headerCell : metadataHeaderCell}>MULAI</th>
                            <th className={compact ? headerCell : metadataHeaderCell}>SELESAI</th>
                        </tr>
                    </>
                )}
            </thead>
        </>
    );
}
